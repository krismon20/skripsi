<?php

namespace App\Http\Controllers;

use App\Models\Barista;
use App\Models\DetailPenjualan;
use App\Models\Lokasi;
use App\Models\Produk;
use App\Models\TransaksiPenjualan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Import data dari file Excel yang SAMA PERSIS dengan format yang sudah dipakai
 * selama ini: Data_Gabungan_Bersih.xlsx (sheet "Data_Gabungan") dan
 * Data_Pengeluaran_Operasional.xlsx (sheet "Data Pengeluaran").
 *
 * Tidak perlu template baru — tinggal update file bulanan yang sudah ada,
 * lalu upload ulang di sini. Baik data lama maupun baru akan di-upsert
 * (aman diupload berkali-kali, tidak akan dobel).
 *
 * Membutuhkan package: composer require phpoffice/phpspreadsheet
 */
class ImportController extends Controller
{
    /** Fallback harga & kategori kalau sheet Master_Produk tidak ditemukan di file upload. */
    private const PRODUK_FALLBACK = [
        'Sanger'          => ['id' => 'SGR', 'kategori' => 'Kopi',     'harga' => 8000],
        'Coklat'          => ['id' => 'CK',  'kategori' => 'Non-Kopi', 'harga' => 12000],
        'Gula Aren'       => ['id' => 'GA',  'kategori' => 'Kopi',     'harga' => 12000],
        'Americano'       => ['id' => 'AM',  'kategori' => 'Kopi',     'harga' => 12000],
        'Americano Lemon' => ['id' => 'AL',  'kategori' => 'Kopi',     'harga' => 10000],
        'Macha'           => ['id' => 'MC',  'kategori' => 'Non-Kopi', 'harga' => 12000],
        'Teh'             => ['id' => 'T',   'kategori' => 'Non-Kopi', 'harga' => 4000],
    ];

    private const BULAN_NAMA = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /** Kolom tetap (bukan item pengeluaran) pada sheet "Data Pengeluaran". */
    private const KOLOM_TETAP_PENGELUARAN = ['id_pengeluaran', 'Tanggal', 'Bulan', 'No_Bulan', 'Tahun', 'Total Pengeluaran', 'TOTAL'];

    public function index()
    {
        return view('import');
    }

    /** Unduh template Excel (struktur identik file produksi, header + 1 contoh baris). */
    public function downloadTemplate(string $jenis)
    {
        $map = [
            'penjualan' => 'Template_Data_Gabungan_Bersih.xlsx',
            'pengeluaran' => 'Template_Data_Pengeluaran_Operasional.xlsx',
        ];

        abort_unless(isset($map[$jenis]), 404);

        $path = storage_path('app/templates/' . $map[$jenis]);
        abort_unless(file_exists($path), 404, 'Template belum diletakkan di storage/app/templates/.');

        return response()->download($path, $map[$jenis]);
    }

    // ========================================================================
    // IMPORT DATA_GABUNGAN_BERSIH.XLSX (sheet "Data_Gabungan", format wide)
    // ========================================================================
    public function storePenjualan(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:20480']);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());

        $sheet = $spreadsheet->sheetNameExists('Data_Gabungan')
            ? $spreadsheet->getSheetByName('Data_Gabungan')
            : $spreadsheet->getSheet(0);

        $rows = $sheet->toArray(null, true, true, false); // index numerik, header di rows[0]
        $header = array_map(fn ($h) => trim((string) $h), $rows[0]);

        // Kolom tetap wajib ada
        $wajib = ['id_transaksi', 'Tanggal', 'id_barista', 'Nama_Barista', 'id_lokasi', 'Lokasi',
            'Total_Cup_Bawa', 'Total_Cup_Laku', 'Total_Omset'];
        $idx = [];
        foreach ($wajib as $nama) {
            $pos = array_search($nama, $header, true);
            if ($pos === false) {
                return back()->with('import_error',
                    "Format file tidak sesuai: kolom '{$nama}' tidak ditemukan pada sheet Data_Gabungan.");
            }
            $idx[$nama] = $pos;
        }

        // Deteksi kolom produk otomatis dari suffix _Bawa / _Laku
        $bawaIdx = $lakuIdx = [];
        foreach ($header as $pos => $nama) {
            if (str_ends_with($nama, '_Bawa') && !str_starts_with($nama, 'Total')) {
                $bawaIdx[substr($nama, 0, -5)] = $pos;
            } elseif (str_ends_with($nama, '_Laku') && !str_starts_with($nama, 'Total')) {
                $lakuIdx[substr($nama, 0, -5)] = $pos;
            }
        }
        $daftarProduk = array_intersect_key($bawaIdx, $lakuIdx); // hanya produk yg punya pasangan Bawa+Laku

        // Peta nama produk -> [id, kategori, harga], diambil dari sheet Master_Produk jika ada
        $produkMap = $this->bacaMasterProduk($spreadsheet) ?: self::PRODUK_FALLBACK;

        $transaksiBaru = 0;
        $transaksiDiperbarui = 0;
        $detailDiproses = 0;
        $lokasiBaru = [];
        $baristaBaru = [];
        $produkBaru = [];
        $barisDilewati = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $no => $row) {
                if ($no === 0) continue; // header

                $idTransaksi = trim((string) ($row[$idx['id_transaksi']] ?? ''));
                if ($idTransaksi === '') continue; // baris kosong di akhir sheet

                $tanggal = $this->parseTanggal($row[$idx['Tanggal']]);
                if (!$tanggal) {
                    $barisDilewati[] = "Baris " . ($no + 1) . " ({$idTransaksi}): tanggal tidak terbaca";
                    continue;
                }

                $namaLokasi = trim((string) ($row[$idx['Lokasi']] ?? ''));
                $idLokasiSheet = trim((string) ($row[$idx['id_lokasi']] ?? ''));
                if ($namaLokasi === '') {
                    $barisDilewati[] = "Baris " . ($no + 1) . " ({$idTransaksi}): nama lokasi kosong";
                    continue;
                }
                $lokasi = $this->cariAtauBuatLokasi($idLokasiSheet, $namaLokasi, $lokasiBaru);

                $namaBarista = trim((string) ($row[$idx['Nama_Barista']] ?? ''));
                $idBaristaSheet = trim((string) ($row[$idx['id_barista']] ?? ''));
                if ($namaBarista === '') {
                    $barisDilewati[] = "Baris " . ($no + 1) . " ({$idTransaksi}): nama barista kosong";
                    continue;
                }
                $barista = $this->cariAtauBuatBarista($idBaristaSheet, $namaBarista, $baristaBaru);

                $existing = TransaksiPenjualan::find($idTransaksi);

                TransaksiPenjualan::updateOrCreate(
                    ['id_transaksi' => $idTransaksi],
                    [
                        'tanggal' => $tanggal->format('Y-m-d'),
                        'bulan' => self::BULAN_NAMA[$tanggal->month],
                        'no_bulan' => $tanggal->month,
                        'tahun' => $tanggal->year,
                        'id_barista' => $barista->id_barista,
                        'id_lokasi' => $lokasi->id_lokasi,
                        'total_cup_bawa' => (int) ($row[$idx['Total_Cup_Bawa']] ?? 0),
                        'total_cup_laku' => (int) ($row[$idx['Total_Cup_Laku']] ?? 0),
                        'total_omset' => (float) ($row[$idx['Total_Omset']] ?? 0),
                    ]
                );
                $existing ? $transaksiDiperbarui++ : $transaksiBaru++;

                foreach ($daftarProduk as $namaProduk => $posBawa) {
                    $bawa = (int) ($row[$posBawa] ?? 0);
                    $laku = (int) ($row[$lakuIdx[$namaProduk]] ?? 0);
                    if ($bawa === 0 && $laku === 0) continue; // tidak dijual di lokasi ini, lewati

                    $produk = $this->cariAtauBuatProduk($namaProduk, $produkMap, $produkBaru);

                    DetailPenjualan::updateOrCreate(
                        ['id_transaksi' => $idTransaksi, 'id_produk' => $produk->id_produk],
                        ['jumlah_bawa' => $bawa, 'jumlah_laku' => $laku]
                    );
                    $detailDiproses++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('import_error', 'Import gagal, tidak ada data yang tersimpan. Pesan error: ' . $e->getMessage());
        }

        $this->bersihkanCacheDashboard();

        return back()->with('import_success', [
            'judul' => 'Data Penjualan (Data_Gabungan_Bersih.xlsx)',
            'transaksi_baru' => $transaksiBaru,
            'transaksi_diperbarui' => $transaksiDiperbarui,
            'detail_diproses' => $detailDiproses,
            'lokasi_baru' => $lokasiBaru,
            'barista_baru' => $baristaBaru,
            'produk_baru' => $produkBaru,
            'baris_dilewati' => $barisDilewati,
        ]);
    }

    // ========================================================================
    // IMPORT DATA_PENGELUARAN_OPERASIONAL.XLSX (sheet "Data Pengeluaran", format wide)
    // Baris 1 = kategori per kolom, Baris 2 = nama item per kolom, Baris 3+ = data per tanggal.
    // ========================================================================
    public function storePengeluaran(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,xls|max:20480']);

        $spreadsheet = IOFactory::load($request->file('file')->getRealPath());

        $sheet = $spreadsheet->sheetNameExists('Data Pengeluaran')
            ? $spreadsheet->getSheetByName('Data Pengeluaran')
            : $spreadsheet->getSheet(0);

        $rows = $sheet->toArray(null, true, true, false);
        if (count($rows) < 3) {
            return back()->with('import_error', 'Format file tidak sesuai: sheet "Data Pengeluaran" harus punya baris kategori, baris nama item, lalu data.');
        }

        $kategoriRow = array_map(fn ($v) => trim((string) $v), $rows[0]);
        $namaItemRow = array_map(fn ($v) => trim((string) $v), $rows[1]);

        $idPengeluaranPos = array_search('id_pengeluaran', $namaItemRow, true);
        $tanggalPos = array_search('Tanggal', $namaItemRow, true);
        if ($idPengeluaranPos === false || $tanggalPos === false) {
            return back()->with('import_error', 'Format file tidak sesuai: kolom id_pengeluaran / Tanggal tidak ditemukan.');
        }

        // Kolom item = semua kolom yang bukan kolom tetap
        $kolomItem = [];
        foreach ($namaItemRow as $pos => $nama) {
            if ($nama === '' || in_array($nama, self::KOLOM_TETAP_PENGELUARAN, true)) {
                continue;
            }
            $kolomItem[$pos] = ['kategori' => $kategoriRow[$pos] ?? 'Lain-lain', 'nama_item' => $nama];
        }

        $dibuat = 0;
        $dilewatiDuplikat = 0;
        $barisDilewati = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $no => $row) {
                if ($no < 2) continue; // baris 0 = kategori, baris 1 = nama item

                $idPengeluaran = trim((string) ($row[$idPengeluaranPos] ?? ''));
                $tanggal = $this->parseTanggal($row[$tanggalPos] ?? null);

                if ($idPengeluaran === '' || !$tanggal) {
                    continue; // baris kosong di akhir sheet
                }

                foreach ($kolomItem as $pos => $info) {
                    $nilai = $row[$pos] ?? null;
                    if ($nilai === null || $nilai === '' || (float) $nilai <= 0) {
                        continue; // item ini tidak ada pengeluaran di tanggal tsb
                    }

                    $sudahAda = DB::table('pengeluaran_operasional')
                        ->where('tanggal', $tanggal->format('Y-m-d'))
                        ->where('kategori_pengeluaran', $info['kategori'])
                        ->where('nama_item', $info['nama_item'])
                        ->where('jumlah_pengeluaran', (float) $nilai)
                        ->exists();

                    if ($sudahAda) {
                        $dilewatiDuplikat++;
                        continue;
                    }

                    DB::table('pengeluaran_operasional')->insert([
                        'id_pengeluaran' => $idPengeluaran,
                        'tanggal' => $tanggal->format('Y-m-d'),
                        'kategori_pengeluaran' => $info['kategori'],
                        'nama_item' => $info['nama_item'],
                        'jumlah_pengeluaran' => (float) $nilai,
                    ]);
                    $dibuat++;
                }
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('import_error', 'Import gagal, tidak ada data yang tersimpan. Pesan error: ' . $e->getMessage());
        }

        $this->bersihkanCacheDashboard();

        return back()->with('import_success', [
            'judul' => 'Data Pengeluaran Operasional',
            'pengeluaran_baru' => $dibuat,
            'pengeluaran_duplikat_dilewati' => $dilewatiDuplikat,
            'baris_dilewati' => $barisDilewati,
        ]);
    }

    // ========================================================================
    // HELPERS
    // ========================================================================

    /** Baca sheet Master_Produk (kalau ada di file) -> ['Nama Produk' => ['id'=>,'kategori'=>,'harga'=>]] */
    private function bacaMasterProduk($spreadsheet): array
    {
        if (!$spreadsheet->sheetNameExists('Master_Produk')) {
            return [];
        }
        $rows = $spreadsheet->getSheetByName('Master_Produk')->toArray(null, true, true, false);
        $header = array_map(fn ($h) => trim((string) $h), $rows[0]);

        $posNama = array_search('nama_produk', $header, true);
        $posId = array_search('id_Produk', $header, true) ?: array_search('id_produk', $header, true);
        $posKategori = array_search('kategori', $header, true);
        $posHarga = array_search('harga_satuan', $header, true);

        if ($posNama === false || $posId === false) {
            return [];
        }

        $map = [];
        foreach ($rows as $no => $row) {
            if ($no === 0) continue;
            $nama = trim((string) ($row[$posNama] ?? ''));
            if ($nama === '') continue;
            $map[$nama] = [
                'id' => trim((string) $row[$posId]),
                'kategori' => $posKategori !== false ? trim((string) ($row[$posKategori] ?? '')) : null,
                'harga' => $posHarga !== false ? (float) ($row[$posHarga] ?? 0) : 0,
            ];
        }
        return $map;
    }

    private function cariAtauBuatLokasi(string $idSheet, string $nama, array &$lokasiBaru)
    {
        if ($idSheet !== '') {
            return Lokasi::updateOrCreate(['id_lokasi' => $idSheet], ['nama_lokasi' => $nama]);
        }
        $lokasi = Lokasi::firstOrNew(['nama_lokasi' => $nama]);
        if (!$lokasi->exists) {
            $lokasi->id_lokasi = $this->generateKodeSingkat($nama, Lokasi::class, 'id_lokasi');
            $lokasi->save();
            $lokasiBaru[] = $nama;
        }
        return $lokasi;
    }

    private function cariAtauBuatBarista(string $idSheet, string $nama, array &$baristaBaru)
    {
        if ($idSheet !== '') {
            return Barista::updateOrCreate(['id_barista' => $idSheet], ['nama_barista' => $nama]);
        }
        $barista = Barista::firstOrNew(['nama_barista' => $nama]);
        if (!$barista->exists) {
            $barista->id_barista = $this->generateKodeSekuensial('BAR', Barista::class, 'id_barista', 3);
            $barista->save();
            $baristaBaru[] = $nama;
        }
        return $barista;
    }

    private function cariAtauBuatProduk(string $nama, array $produkMap, array &$produkBaru)
    {
        $produk = Produk::where('nama_produk', $nama)->first();
        if ($produk) {
            return $produk;
        }

        $info = $produkMap[$nama] ?? null;
        $produk = new Produk();
        $produk->id_produk = $info['id'] ?? $this->generateKodeSingkat($nama, Produk::class, 'id_produk');
        $produk->nama_produk = $nama;
        $produk->kategori = $info['kategori'] ?? null;
        $produk->harga_satuan = $info['harga'] ?? 0;
        $produk->save();

        if (!$info) {
            $produkBaru[] = $nama . ' (harga Rp 0, harap lengkapi manual)';
        }
        return $produk;
    }

    /** Parse tanggal dari sel Excel (bisa berupa serial number ataupun teks/datetime). */
    private function parseTanggal($nilai): ?Carbon
    {
        if (empty($nilai)) {
            return null;
        }
        if ($nilai instanceof \DateTimeInterface) {
            return Carbon::instance($nilai);
        }
        if (is_numeric($nilai)) {
            try {
                return Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($nilai));
            } catch (\Throwable $e) {
                return null;
            }
        }
        try {
            return Carbon::parse($nilai);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function generateKodeSingkat(string $nama, string $modelClass, string $kolomId): string
    {
        $kata = preg_split('/\s+/', preg_replace('/[^A-Za-z\s]/', ' ', $nama));
        $inisial = strtoupper(implode('', array_map(fn ($k) => $k[0] ?? '', array_slice($kata, 0, 3))));
        $kode = $inisial ?: 'XXX';
        $i = 1;
        while ($modelClass::where($kolomId, $kode)->exists()) {
            $kode = $inisial . $i;
            $i++;
        }
        return $kode;
    }

    private function generateKodeSekuensial(string $prefix, string $modelClass, string $kolomId, int $panjangAngka = 4): string
    {
        $maxKode = $modelClass::where($kolomId, 'like', $prefix . '%')->max($kolomId);
        $angka = $maxKode ? ((int) substr($maxKode, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad((string) $angka, $panjangAngka, '0', STR_PAD_LEFT);
    }

    /**
     * Dipanggil setelah import penjualan ATAU pengeluaran berhasil. Menghapus SEMUA cache
     * data + narasi AI (keenam Informasi Strategis + dashboard ringkasan) supaya halaman
     * menampilkan hasil terbaru dan narasi AI di-generate ulang — TAPI hanya sekali saat ini,
     * karena narasi AI di-cache selamanya (Cache::rememberForever) di masing-masing controller
     * dan hanya di-invalidate lewat method ini. Dengan begitu API Groq hanya terpanggil saat
     * benar-benar ada data baru, bukan berdasar waktu (mis. tiap 6 jam) seperti sebelumnya.
     */
    private function bersihkanCacheDashboard(): void
    {
        foreach ([
            'dashboard-ringkasan-v2',
            'informasi1-lokasi', 'informasi1-narasi-ai',
            'informasi2-rasio', 'informasi2-narasi-ai',
            'informasi3-barista', 'informasi3-narasi-ai',
            'informasi4-klaster', 'informasi4-narasi-ai',
            'informasi5-produkmix', 'informasi5-narasi-ai',
            'informasi6-labarugi', 'informasi6-narasi-ai',
        ] as $key) {
            Cache::forget($key);
        }
    }
}
