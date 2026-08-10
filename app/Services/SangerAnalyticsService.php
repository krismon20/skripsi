<?php

namespace App\Services;

use App\Models\TransaksiPenjualan;
use App\Models\DetailPenjualan;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SangerAnalyticsService
{
    public const TAHUN_AKTIF = 2026;
    public const BULAN_AKTIF = [2, 3, 4];
    public const BULAN_NAMA  = [2 => 'Februari', 3 => 'Maret', 4 => 'April'];

    public const TIM_INTI = ['Deden', 'M. Acep', 'Mang Asep', 'Nasya', 'Rumah'];

    public const WARNA_LOKASI = [
        'Perumahan Permata Cimahi' => '#4CAF50',
        'BRI Cabang Cimahi'        => '#2196F3',
        'Jln Gatot Subroto Cimahi' => '#FF9800',
        'Jalan Veledrome'          => '#9C27B0',
        'Jalan Pasar Atas No.41'   => '#00BCD4',
        'Jalan Sangkuriang'        => '#E91E63',
    ];

    public const WARNA_PRODUK = [
        'Sanger'          => '#1F4E79',
        'Gula Aren'       => '#2A7B9B',
        'Americano'       => '#95A5A6',
        'Macha'           => '#BFC9CA',
        'Coklat'          => '#D35400',
        'Americano Lemon' => '#E5E8E8',
        'Teh'             => '#F2F4F4',
    ];

    // ========================================================================
    // INFORMASI 1: Rata-Rata Penjualan Harian per Lokasi
    // ========================================================================
    public function rataRataLokasi(): array
    {
        $rows = TransaksiPenjualan::join('lokasi', 'transaksi_penjualan.id_lokasi', '=', 'lokasi.id_lokasi')
            ->selectRaw('
                lokasi.nama_lokasi,
                transaksi_penjualan.no_bulan,
                SUM(transaksi_penjualan.total_cup_laku) as total_cup,
                COUNT(DISTINCT transaksi_penjualan.tanggal) as hari_operasional
            ')
            ->whereIn('transaksi_penjualan.no_bulan', self::BULAN_AKTIF)
            ->where('transaksi_penjualan.tahun', self::TAHUN_AKTIF)
            ->groupBy('lokasi.nama_lokasi', 'transaksi_penjualan.no_bulan')
            ->get();

        $lokasiList = $rows->pluck('nama_lokasi')->unique()->values();

        $tabel = [];
        $datasets = $lokasiList->map(function ($lokasi) use ($rows, &$tabel) {
            $data = collect(self::BULAN_AKTIF)->map(function ($bulan) use ($rows, $lokasi) {
                $r = $rows->first(fn ($x) => $x->nama_lokasi === $lokasi && $x->no_bulan == $bulan);
                return ($r && $r->hari_operasional > 0) ? round($r->total_cup / $r->hari_operasional, 1) : 0;
            })->values()->all();

            $tabel[] = ['lokasi' => $lokasi, 'nilai' => $data];

            return [
                'label' => $lokasi,
                'data' => $data,
                'backgroundColor' => self::WARNA_LOKASI[$lokasi] ?? '#607D8B',
            ];
        })->values()->all();

        return [
            'bulanList' => array_values(self::BULAN_NAMA),
            'datasetsLokasi' => $datasets,
            'tabelLokasi' => $tabel,
        ];
    }

    // ========================================================================
    // INFORMASI 2: Rasio Penjualan Produk (Cup Bawa vs Cup Laku)
    // ========================================================================
    public function rasioProduk(): array
    {
        $rows = TransaksiPenjualan::selectRaw('
                no_bulan,
                SUM(total_cup_bawa) as total_bawa,
                SUM(total_cup_laku) as total_laku
            ')
            ->whereIn('no_bulan', self::BULAN_AKTIF)
            ->where('tahun', self::TAHUN_AKTIF)
            ->groupBy('no_bulan')
            ->get();

        $cupBawa = $cupLaku = $rasio = [];

        foreach (self::BULAN_AKTIF as $bulan) {
            $r = $rows->firstWhere('no_bulan', $bulan);
            $cupBawa[] = (int) ($r->total_bawa ?? 0);
            $cupLaku[] = (int) ($r->total_laku ?? 0);
            $rasio[] = ($r && $r->total_bawa > 0) ? round(($r->total_laku / $r->total_bawa) * 100, 2) : 0;
        }

        return [
            'bulanList' => array_values(self::BULAN_NAMA),
            'cupBawa' => $cupBawa,
            'cupLaku' => $cupLaku,
            'rasioPenjualan' => $rasio,
        ];
    }

    // ========================================================================
    // INFORMASI 3: Produktivitas Barista (Omset per Hari Kerja) - Tim Inti
    // ========================================================================
    public function produktivitasBarista(): array
    {
        $rows = TransaksiPenjualan::join('barista', 'transaksi_penjualan.id_barista', '=', 'barista.id_barista')
            ->selectRaw('
                barista.nama_barista,
                transaksi_penjualan.no_bulan,
                SUM(transaksi_penjualan.total_omset) as total_omset,
                COUNT(DISTINCT transaksi_penjualan.tanggal) as hari_kerja
            ')
            ->whereIn('transaksi_penjualan.no_bulan', self::BULAN_AKTIF)
            ->where('transaksi_penjualan.tahun', self::TAHUN_AKTIF)
            ->whereIn('barista.nama_barista', self::TIM_INTI)
            ->groupBy('barista.nama_barista', 'transaksi_penjualan.no_bulan')
            ->get();

        $produktivitas = [];
        $rataRataTim = array_fill_keys(self::BULAN_AKTIF, 0.0);

        foreach (self::TIM_INTI as $nama) {
            $prodPerBulan = [];
            foreach (self::BULAN_AKTIF as $bulan) {
                $r = $rows->first(fn ($x) => $x->nama_barista === $nama && $x->no_bulan == $bulan);
                $prod = ($r && $r->hari_kerja > 0) ? $r->total_omset / $r->hari_kerja : 0;
                $prodPerBulan[$bulan] = $prod;
                $rataRataTim[$bulan] += $prod;
            }

            [$bulanIni, $bulanLalu] = array_slice(self::BULAN_AKTIF, -2);
            $pertumbuhan = $this->hitungPertumbuhan($prodPerBulan[$bulanIni], $prodPerBulan[$bulanLalu]);

            $produktivitas[$nama] = [
                'nama' => $nama,
                'per_bulan' => array_values($prodPerBulan),
                'april' => round(end($prodPerBulan)),
                'pertumbuhan' => $pertumbuhan,
                'trend' => $pertumbuhan >= 0 ? 'naik' : 'turun',
                'subtitle' => "Produktivitas {$nama} di bulan " . self::BULAN_NAMA[$bulanIni],
            ];
        }

        $jumlahTim = count(self::TIM_INTI);
        foreach ($rataRataTim as $bulan => $total) {
            $rataRataTim[$bulan] = $total / $jumlahTim;
        }

        [$bulanIni, $bulanLalu] = array_slice(self::BULAN_AKTIF, -2);
        $pertumbuhanTim = $this->hitungPertumbuhan($rataRataTim[$bulanIni], $rataRataTim[$bulanLalu]);
        $terbaik = collect($produktivitas)->sortByDesc('april')->first();

        $produktivitas['Tim Inti'] = [
            'nama' => 'Rata-rata Tim Inti',
            'per_bulan' => array_values($rataRataTim),
            'april' => round($rataRataTim[$bulanIni]),
            'pertumbuhan' => $pertumbuhanTim,
            'trend' => $pertumbuhanTim >= 0 ? 'naik' : 'turun',
            'subtitle' => 'Barista Produktif : ' . $terbaik['nama']
                . ' (Rp ' . number_format($terbaik['april'], 0, ',', '.') . '/Hari)',
        ];

        return [
            'bulanList' => array_values(self::BULAN_NAMA),
            'produktivitas' => $produktivitas,
        ];
    }

    // ========================================================================
    // INFORMASI 4: Klasterisasi Stok dengan K-Means (K=3, murni PHP)
    // ========================================================================
    public function klasterStok(): array
    {
        $kombinasi = DetailPenjualan::join('transaksi_penjualan', 'detail_penjualan.id_transaksi', '=', 'transaksi_penjualan.id_transaksi')
            ->join('produk', 'detail_penjualan.id_produk', '=', 'produk.id_produk')
            ->join('lokasi', 'transaksi_penjualan.id_lokasi', '=', 'lokasi.id_lokasi')
            ->selectRaw('
                lokasi.id_lokasi, lokasi.nama_lokasi,
                produk.id_produk, produk.nama_produk,
                SUM(detail_penjualan.jumlah_bawa) as total_bawa,
                SUM(detail_penjualan.jumlah_laku) as total_laku
            ')
            ->whereIn('transaksi_penjualan.no_bulan', self::BULAN_AKTIF)
            ->where('transaksi_penjualan.tahun', self::TAHUN_AKTIF)
            ->groupBy('lokasi.id_lokasi', 'lokasi.nama_lokasi', 'produk.id_produk', 'produk.nama_produk')
            ->get()
            ->map(function ($row) {
                $row->rasio = $row->total_bawa > 0 ? $row->total_laku / $row->total_bawa : 0;
                $row->cluster = null;
                return $row;
            });

        if ($kombinasi->isEmpty()) {
            return ['ringkasan' => collect(), 'iterasi' => 0, 'detail' => collect()];
        }

        [$clusterOf, $centroids, $iterasi] = $this->kMeans($kombinasi->pluck('rasio')->all(), k: 3, maxIterations: 20);

        foreach ($kombinasi as $i => $row) {
            $row->cluster = $clusterOf[$i];
        }

        $urutanCentroid = collect($centroids)->sortBy(fn ($v) => $v)->keys()->values();

        $labelKategori = [
            $urutanCentroid[0] => ['nama' => 'Kurangi Stok', 'warna' => 'red', 'aksi' => 'Disarankan KURANGI alokasi stok pada lokasi terkait'],
            $urutanCentroid[1] => ['nama' => 'Standar', 'warna' => 'yellow', 'aksi' => 'Kondisi NORMAL — pertahankan jumlah stok saat ini'],
            $urutanCentroid[2] => ['nama' => 'Prioritas Tinggi', 'warna' => 'green', 'aksi' => 'Disarankan NAIKKAN alokasi stok pada lokasi terkait'],
        ];

        $totalKombinasi = $kombinasi->count();
        $ringkasan = collect();

        foreach ([0, 1, 2] as $k) {
            $anggota = $kombinasi->where('cluster', $k);
            $label = $labelKategori[$k];

            $produkDalamKlaster = $anggota->groupBy('nama_produk')
                ->map(fn ($items, $nama) => [
                    'nama_produk' => $nama,
                    'jumlah_lokasi' => $items->count(),
                    'rata_rasio' => round($items->avg('rasio') * 100),
                ])
                ->sortByDesc('jumlah_lokasi')
                ->values();

            $ringkasan->push([
                'nama_kategori' => $label['nama'],
                'warna' => $label['warna'],
                'aksi' => $label['aksi'],
                'jumlah_kombinasi' => $anggota->count(),
                'total_kombinasi' => $totalKombinasi,
                'rata_rasio' => $anggota->count() > 0 ? round($anggota->avg('rasio') * 100) : 0,
                'produk' => $produkDalamKlaster,
            ]);
        }

        $urutanTampil = ['Prioritas Tinggi', 'Standar', 'Kurangi Stok'];
        $ringkasan = $ringkasan->sortBy(fn ($item) => array_search($item['nama_kategori'], $urutanTampil))->values();

        // Detail per-baris untuk ditampilkan sebagai tabel lengkap 42 kombinasi
        $detail = $kombinasi->map(fn ($row) => [
            'lokasi' => $row->nama_lokasi,
            'produk' => $row->nama_produk,
            'bawa' => $row->total_bawa,
            'laku' => $row->total_laku,
            'rasio' => round($row->rasio * 100, 1),
            'kategori' => $labelKategori[$row->cluster]['nama'],
            'warna' => $labelKategori[$row->cluster]['warna'],
        ])->sortByDesc('rasio')->values();

        return ['ringkasan' => $ringkasan, 'iterasi' => $iterasi, 'detail' => $detail];
    }

    /**
     * Implementasi K-Means 1 dimensi murni PHP (tanpa library eksternal).
     * @return array{0: array<int,int>, 1: array<int,float>, 2: int} [clusterOf, centroids, iterasi]
     */
    private function kMeans(array $values, int $k, int $maxIterations): array
    {
        $sorted = collect($values)->sort()->values();
        $n = $sorted->count();

        $centroids = [
            0 => $sorted->first(),
            1 => $sorted->get(intdiv($n, 2)),
            2 => $sorted->last(),
        ];

        $clusterOf = array_fill(0, count($values), 0);
        $iterasi = 0;

        for ($iterasi = 0; $iterasi < $maxIterations; $iterasi++) {
            $adaPerubahan = false;

            foreach ($values as $i => $v) {
                $jarak = array_map(fn ($c) => abs($v - $c), $centroids);
                $terdekat = array_keys($jarak, min($jarak))[0];

                if ($clusterOf[$i] !== $terdekat) {
                    $adaPerubahan = true;
                }
                $clusterOf[$i] = $terdekat;
            }

            foreach (range(0, $k - 1) as $c) {
                $anggota = array_filter($values, fn ($_, $i) => $clusterOf[$i] === $c, ARRAY_FILTER_USE_BOTH);
                if (count($anggota) > 0) {
                    $centroids[$c] = array_sum($anggota) / count($anggota);
                }
            }

            if (!$adaPerubahan && $iterasi > 0) {
                break;
            }
        }

        return [$clusterOf, $centroids, $iterasi + 1];
    }

    // ========================================================================
    // INFORMASI 5: Kontribusi Omset per Varian Produk (Product Mix)
    // ========================================================================
    public function produkMix(): array
    {
        $rows = DetailPenjualan::join('transaksi_penjualan', 'detail_penjualan.id_transaksi', '=', 'transaksi_penjualan.id_transaksi')
            ->join('produk', 'detail_penjualan.id_produk', '=', 'produk.id_produk')
            ->selectRaw('
                transaksi_penjualan.no_bulan,
                produk.nama_produk,
                SUM(detail_penjualan.jumlah_laku) as total_cup,
                (SUM(detail_penjualan.jumlah_laku) * produk.harga_satuan) as estimasi_omset
            ')
            ->whereIn('transaksi_penjualan.no_bulan', self::BULAN_AKTIF)
            ->where('transaksi_penjualan.tahun', self::TAHUN_AKTIF)
            ->groupBy('transaksi_penjualan.no_bulan', 'produk.id_produk', 'produk.nama_produk', 'produk.harga_satuan')
            ->get();

        $totalPerBulan = array_fill_keys(self::BULAN_AKTIF, 0.0);
        foreach ($rows as $row) {
            $totalPerBulan[$row->no_bulan] += $row->estimasi_omset;
        }

        $tabel = [];
        $datasets = collect(array_keys(self::WARNA_PRODUK))->map(function ($varian) use ($rows, $totalPerBulan, &$tabel) {
            $persenPerBulan = [];
            $omsetPerBulan = [];
            foreach (self::BULAN_AKTIF as $bulan) {
                $r = $rows->first(fn ($x) => $x->nama_produk === $varian && $x->no_bulan == $bulan);
                $omsetPerBulan[] = $r->estimasi_omset ?? 0;
                if (!$r || $totalPerBulan[$bulan] <= 0) {
                    $persenPerBulan[] = 0;
                } else {
                    $persenPerBulan[] = round(($r->estimasi_omset / $totalPerBulan[$bulan]) * 100, 1);
                }
            }

            $tabel[] = ['produk' => $varian, 'persen' => $persenPerBulan, 'omset' => $omsetPerBulan];

            return [
                'label' => $varian,
                'data' => $persenPerBulan,
                'backgroundColor' => self::WARNA_PRODUK[$varian],
                'borderWidth' => 1,
                'borderColor' => '#ffffff',
            ];
        })->values()->all();

        return [
            'bulanList' => array_values(self::BULAN_NAMA),
            'datasetsMix' => $datasets,
            'tabelMix' => $tabel,
        ];
    }

    // ========================================================================
    // INFORMASI 6: Laba / Rugi Operasional per Bulan
    // ========================================================================
    public function labaRugi(): array
    {
        $omsetPerBulan = TransaksiPenjualan::selectRaw('no_bulan, SUM(total_omset) as total_omset')
            ->whereIn('no_bulan', self::BULAN_AKTIF)
            ->where('tahun', self::TAHUN_AKTIF)
            ->groupBy('no_bulan')
            ->get()
            ->keyBy('no_bulan');

        $pengeluaranPerBulan = DB::table('pengeluaran_operasional')
            ->whereBetween('tanggal', [
                Carbon::create(self::TAHUN_AKTIF, min(self::BULAN_AKTIF), 1)->startOfMonth(),
                Carbon::create(self::TAHUN_AKTIF, max(self::BULAN_AKTIF), 1)->endOfMonth(),
            ])
            ->get()
            ->groupBy(fn ($row) => Carbon::parse($row->tanggal)->month)
            ->map(fn ($group) => $group->sum('jumlah_pengeluaran'));

        $hasil = [];
        $labaSebelumnya = null;

        foreach (self::BULAN_AKTIF as $bulan) {
            $omset = (float) ($omsetPerBulan[$bulan]->total_omset ?? 0);
            $pengeluaran = (float) ($pengeluaranPerBulan[$bulan] ?? 0);
            $laba = $omset - $pengeluaran;
            $margin = $omset > 0 ? round(($laba / $omset) * 100, 2) : 0;
            $pertumbuhan = $this->hitungPertumbuhan($laba, $labaSebelumnya);

            $namaBulan = self::BULAN_NAMA[$bulan];
            $hasil[$namaBulan] = [
                'omset' => $omset,
                'pengeluaran' => $pengeluaran,
                'periode_teks' => "Laba Operasional : {$namaBulan}",
                'nominal_format' => 'Rp ' . number_format($laba, 0, ',', '.'),
                'laba' => $laba,
                'nilai_juta' => round($laba / 1_000_000, 2) . ' Jt',
                'margin' => $margin . '%',
                'pertumbuhan' => $pertumbuhan,
                'trend' => $pertumbuhan >= 0 ? 'naik' : 'turun',
            ];

            $labaSebelumnya = $laba;
        }

        $hasil['Default'] = end($hasil);

        // Rincian pengeluaran per kategori (untuk tabel detail Informasi 6)
        $rincianKategori = DB::table('pengeluaran_operasional')
            ->whereBetween('tanggal', [
                Carbon::create(self::TAHUN_AKTIF, min(self::BULAN_AKTIF), 1)->startOfMonth(),
                Carbon::create(self::TAHUN_AKTIF, max(self::BULAN_AKTIF), 1)->endOfMonth(),
            ])
            ->selectRaw('kategori_pengeluaran, SUM(jumlah_pengeluaran) as total')
            ->groupBy('kategori_pengeluaran')
            ->orderByDesc('total')
            ->get();

        return [
            'bulanList' => array_values(self::BULAN_NAMA),
            'labaRugiData' => $hasil,
            'rincianKategori' => $rincianKategori,
        ];
    }

    /** Hitung persentase pertumbuhan antara dua nilai, aman terhadap pembagian nol/null. */
    private function hitungPertumbuhan(float $sekarang, ?float $sebelumnya): float
    {
        if ($sebelumnya === null || $sebelumnya == 0) {
            return 0;
        }
        return round((($sekarang - $sebelumnya) / abs($sebelumnya)) * 100, 2);
    }
}
