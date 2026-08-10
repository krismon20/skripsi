<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Narrative Agent tunggal yang menghasilkan narasi/interpretasi bisnis berbahasa
 * Indonesia untuk KEENAM Informasi Strategis PT. Sanger menggunakan Groq API.
 *
 * Desain (sesuai BAB 3 - arsitektur agent tunggal):
 * - Satu agent, satu format prompt (system instruction sama), hanya konten data
 *   dan fokus analisis yang berbeda per jenis visualisasi (informasi 1-6).
 * - Prompt meminta output JSON terstruktur (response_format: json_object) supaya
 *   mudah di-parse dan tidak rapuh terhadap format teks bebas.
 * - Kalau API key belum diisi, request gagal, response tidak valid, atau terjadi
 *   error apa pun, service ini SELALU mengembalikan narasi fallback (statis,
 *   berbasis aturan sederhana / rule-based) supaya tampilan web tidak pernah
 *   rusak/kosong hanya karena Groq API sedang bermasalah atau kuota habis.
 *
 * Setup: tambahkan di file .env:
 *   GROQ_API_KEY=isi-dengan-api-key-dari-console.groq.com
 *   GROQ_MODEL=llama-3.3-70b-versatile   (opsional, default sudah llama-3.3-70b-versatile)
 */
class NarrativeAgentService
{
    private ?string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = env('GROQ_API_KEY');
        $this->model = env('GROQ_MODEL', 'llama-3.3-70b-versatile');
    }

    // ========================================================================
    // INFORMASI 1: Volume Penjualan Harian per Lokasi
    // ========================================================================

    /** @return array{narasi: string, rekomendasi_aksi: array<int,string>, sumber: string} */
    public function narasiLokasi(array $data): array
    {
        $hasil = $this->panggilGroq($this->promptLokasi($data));
        return $hasil ?? $this->fallbackLokasi($data);
    }

    private function promptLokasi(array $data): string
    {
        $tabel = collect($data['tabelLokasi'] ?? [])->map(fn ($r) => [
            'lokasi' => $r['lokasi'],
            'per_bulan' => array_combine($data['bulanList'], $r['nilai']),
        ])->values()->all();

        $json = json_encode($tabel, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return "Berikut rata-rata volume penjualan harian (cup per hari) per lokasi keliling usaha kopi "
            . "PT. Sanger periode Februari-April 2026:\n\n{$json}\n\n"
            . $this->skemaJson('lokasi mana yang volume penjualannya tertinggi/terendah, dan lokasi mana yang tren-nya naik/turun paling signifikan antar bulan');
    }

    private function fallbackLokasi(array $data): array
    {
        $tabel = collect($data['tabelLokasi'] ?? []);
        if ($tabel->isEmpty()) {
            return $this->fallbackKosong();
        }

        $terbaik = $tabel->sortByDesc(fn ($r) => end($r['nilai']))->first();
        $terendah = $tabel->sortBy(fn ($r) => end($r['nilai']))->first();

        return [
            'narasi' => "Lokasi {$terbaik['lokasi']} mencatatkan volume penjualan harian tertinggi pada bulan "
                . "terakhir periode ini, sementara lokasi {$terendah['lokasi']} mencatatkan volume terendah. "
                . "Perbedaan ini dapat menjadi dasar evaluasi penempatan barista dan alokasi stok antar lokasi.",
            'rekomendasi_aksi' => [
                "Pertimbangkan menambah alokasi stok/barista di {$terbaik['lokasi']} pada jam-jam ramai.",
                "Evaluasi penyebab rendahnya volume di {$terendah['lokasi']}, misalnya jam operasional atau titik mangkal.",
                "Pantau tren bulanan tiap lokasi secara berkala untuk mendeteksi pergeseran pola pelanggan.",
            ],
            'sumber' => 'fallback',
        ];
    }

    // ========================================================================
    // INFORMASI 2: Rasio Penjualan Produk (Cup Laku / Cup Bawa)
    // ========================================================================

    public function narasiRasio(array $data): array
    {
        $hasil = $this->panggilGroq($this->promptRasio($data));
        return $hasil ?? $this->fallbackRasio($data);
    }

    private function promptRasio(array $data): string
    {
        $tabel = collect($data['bulanList'])->map(fn ($bulan, $i) => [
            'bulan' => $bulan,
            'total_cup_bawa' => $data['cupBawa'][$i] ?? 0,
            'total_cup_laku' => $data['cupLaku'][$i] ?? 0,
            'rasio_persen' => $data['rasioPenjualan'][$i] ?? 0,
        ])->values()->all();

        $json = json_encode($tabel, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return "Berikut data total cup dibawa, cup laku terjual, dan rasio penjualan (efisiensi stok) usaha kopi "
            . "PT. Sanger per bulan selama Februari-April 2026:\n\n{$json}\n\n"
            . $this->skemaJson('apakah efisiensi penjualan (rasio cup laku terhadap cup dibawa) membaik atau memburuk antar bulan, dan apa dampaknya terhadap potensi food waste/kehabisan stok');
    }

    private function fallbackRasio(array $data): array
    {
        $rasio = $data['rasioPenjualan'] ?? [];
        $bulan = $data['bulanList'] ?? [];
        if (empty($rasio) || empty($bulan)) {
            return $this->fallbackKosong();
        }

        $awal = $rasio[0];
        $akhir = end($rasio);
        $arah = $akhir >= $awal ? 'membaik' : 'menurun';
        $bulanAkhir = end($bulan);

        return [
            'narasi' => "Rasio penjualan (cup laku dibanding cup dibawa) {$arah} dari {$awal}% pada bulan "
                . "{$bulan[0]} menjadi {$akhir}% pada bulan {$bulanAkhir}. Rasio yang tinggi menunjukkan alokasi "
                . "stok yang dibawa sudah cukup efisien, sedangkan rasio rendah menandakan potensi kelebihan stok "
                . "yang tidak terjual (food waste).",
            'rekomendasi_aksi' => [
                "Pertahankan pola alokasi stok pada bulan dengan rasio tertinggi sebagai acuan.",
                "Investigasi penyebab bulan dengan rasio terendah, misalnya cuaca, lokasi, atau varian produk tertentu.",
                "Gunakan hasil klasterisasi K-Means (Informasi 4) untuk menyesuaikan kuantitas stok per produk-lokasi.",
            ],
            'sumber' => 'fallback',
        ];
    }

    // ========================================================================
    // INFORMASI 3: Produktivitas Barista (Omset per Hari Kerja)
    // ========================================================================

    public function narasiProduktivitas(array $data): array
    {
        $hasil = $this->panggilGroq($this->promptProduktivitas($data));
        return $hasil ?? $this->fallbackProduktivitas($data);
    }

    private function promptProduktivitas(array $data): string
    {
        $ringkas = collect($data['produktivitas'] ?? [])->map(fn ($p) => [
            'nama' => $p['nama'],
            'omset_per_hari_kerja_april' => $p['april'],
            'pertumbuhan_persen' => $p['pertumbuhan'],
        ])->values()->all();

        $json = json_encode($ringkas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return "Berikut produktivitas (omset per hari kerja) masing-masing barista tim inti PT. Sanger, termasuk "
            . "baris 'Rata-rata Tim Inti' sebagai acuan, periode Februari-April 2026:\n\n{$json}\n\n"
            . $this->skemaJson('siapa barista paling produktif dan siapa yang produktivitasnya menurun, serta bagaimana tren rata-rata tim secara keseluruhan');
    }

    private function fallbackProduktivitas(array $data): array
    {
        $produktivitas = collect($data['produktivitas'] ?? []);
        if ($produktivitas->isEmpty()) {
            return $this->fallbackKosong();
        }

        $tim = $produktivitas->get('Tim Inti');
        $individu = $produktivitas->except('Tim Inti');
        $terbaik = $individu->sortByDesc('april')->first();
        $terendah = $individu->sortBy('april')->first();

        $trendTim = $tim ? ($tim['trend'] === 'naik' ? 'meningkat' : 'menurun') : 'stabil';

        return [
            'narasi' => "Produktivitas rata-rata tim inti {$trendTim} dibanding bulan sebelumnya. "
                . ($terbaik ? "{$terbaik['nama']} mencatatkan produktivitas tertinggi (Rp " . number_format($terbaik['april'], 0, ',', '.') . "/hari), " : '')
                . ($terendah ? "sementara {$terendah['nama']} mencatatkan produktivitas terendah di antara tim inti." : ''),
            'rekomendasi_aksi' => [
                $terbaik ? "Jadikan pola kerja {$terbaik['nama']} sebagai referensi pelatihan barista lain." : "Identifikasi barista dengan produktivitas tertinggi sebagai referensi pelatihan.",
                $terendah ? "Evaluasi kendala {$terendah['nama']}, misalnya lokasi tugas atau jam kerja." : "Evaluasi barista dengan produktivitas terendah.",
                "Pantau tren produktivitas tim inti tiap bulan untuk mendeteksi kebutuhan pelatihan lebih awal.",
            ],
            'sumber' => 'fallback',
        ];
    }

    // ========================================================================
    // INFORMASI 4: Klasterisasi K-Means Produk-Lokasi (Efisiensi Stok)
    // ========================================================================

    public function narasiKlaster($ringkasanKlaster): array
    {
        $hasil = $this->panggilGroq($this->promptKlaster($ringkasanKlaster));
        return $hasil ?? $this->fallbackKlaster($ringkasanKlaster);
    }

    private function promptKlaster($ringkasanKlaster): string
    {
        $ringkas = collect($ringkasanKlaster)->map(fn ($k) => [
            'kategori' => $k['nama_kategori'],
            'jumlah_kombinasi' => $k['jumlah_kombinasi'],
            'rata_rata_rasio_persen' => $k['rata_rasio'],
            'produk_dominan' => collect($k['produk'])->take(3)->pluck('nama_produk')->all(),
        ])->values()->all();

        $json = json_encode($ringkas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return "Berikut adalah hasil klasterisasi K-Means (K=3) terhadap rasio penjualan (cup laku / cup bawa) "
            . "dari 42 kombinasi produk-lokasi pada usaha kopi keliling PT. Sanger periode Februari-April 2026:\n\n{$json}\n\n"
            . $this->skemaJson("apa arti hasil klaster ini bagi bisnis, produk mana yang paling efisien dan mana yang perlu perhatian");
    }

    private function fallbackKlaster($ringkasanKlaster): array
    {
        $tinggi = collect($ringkasanKlaster)->firstWhere('nama_kategori', 'Prioritas Tinggi');
        $kurangi = collect($ringkasanKlaster)->firstWhere('nama_kategori', 'Kurangi Stok');

        $produkTinggi = $tinggi ? collect($tinggi['produk'])->pluck('nama_produk')->take(2)->implode(' dan ') : '-';
        $produkKurangi = $kurangi ? collect($kurangi['produk'])->pluck('nama_produk')->take(2)->implode(' dan ') : '-';

        return [
            'narasi' => "Berdasarkan hasil klasterisasi, produk seperti {$produkTinggi} menunjukkan tingkat efisiensi "
                . "penjualan tertinggi dan disarankan untuk ditambah stoknya. Sebaliknya, produk seperti {$produkKurangi} "
                . "berada pada kategori efisiensi rendah dan berpotensi mengalami kelebihan stok, sehingga perlu "
                . "dievaluasi jumlah yang dibawa pada kunjungan berikutnya.",
            'rekomendasi_aksi' => [
                "Prioritaskan stok untuk produk pada kategori 'Prioritas Tinggi'.",
                "Evaluasi ulang jumlah bawa untuk produk pada kategori 'Kurangi Stok' agar tidak terjadi sisa berlebih.",
                "Pantau kembali kategori 'Standar' secara berkala untuk melihat potensi pergeseran tren penjualan.",
            ],
            'sumber' => 'fallback',
        ];
    }

    // ========================================================================
    // INFORMASI 5: Kontribusi Pendapatan per Varian Produk (Product Mix)
    // ========================================================================

    public function narasiProdukMix(array $data): array
    {
        $hasil = $this->panggilGroq($this->promptProdukMix($data));
        return $hasil ?? $this->fallbackProdukMix($data);
    }

    private function promptProdukMix(array $data): string
    {
        $tabel = collect($data['tabelMix'] ?? [])->map(fn ($r) => [
            'produk' => $r['produk'],
            'kontribusi_persen_per_bulan' => array_combine($data['bulanList'], $r['persen']),
        ])->values()->all();

        $json = json_encode($tabel, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return "Berikut kontribusi tiap varian produk terhadap total omset PT. Sanger (dalam persen) per bulan "
            . "selama Februari-April 2026:\n\n{$json}\n\n"
            . $this->skemaJson('varian produk mana yang paling mendominasi pendapatan, dan varian mana yang kontribusinya naik/turun signifikan antar bulan');
    }

    private function fallbackProdukMix(array $data): array
    {
        $tabel = collect($data['tabelMix'] ?? []);
        if ($tabel->isEmpty()) {
            return $this->fallbackKosong();
        }

        $dominan = $tabel->sortByDesc(fn ($r) => end($r['persen']))->first();
        $terkecil = $tabel->sortBy(fn ($r) => end($r['persen']))->first();

        return [
            'narasi' => "Varian {$dominan['produk']} merupakan penyumbang pendapatan terbesar dengan kontribusi "
                . round(end($dominan['persen'])) . "% dari total omset pada bulan terakhir periode ini. "
                . "Sebaliknya, varian {$terkecil['produk']} memberikan kontribusi paling kecil, sehingga perannya "
                . "terhadap omset keseluruhan relatif terbatas.",
            'rekomendasi_aksi' => [
                "Jadikan {$dominan['produk']} sebagai produk andalan yang selalu tersedia di semua lokasi.",
                "Evaluasi apakah {$terkecil['produk']} perlu dipertahankan, dipromosikan, atau dikurangi variannya.",
                "Gunakan data kontribusi ini bersama hasil klasterisasi (Informasi 4) untuk menentukan komposisi produk optimal per lokasi.",
            ],
            'sumber' => 'fallback',
        ];
    }

    // ========================================================================
    // INFORMASI 6: Laba Rugi Operasional
    // ========================================================================

    public function narasiLabaRugi(array $data): array
    {
        $hasil = $this->panggilGroq($this->promptLabaRugi($data));
        return $hasil ?? $this->fallbackLabaRugi($data);
    }

    private function promptLabaRugi(array $data): string
    {
        $tabel = collect($data['bulanList'] ?? [])->map(fn ($bulan) => [
            'bulan' => $bulan,
            'omset' => $data['labaRugiData'][$bulan]['omset'] ?? 0,
            'pengeluaran' => $data['labaRugiData'][$bulan]['pengeluaran'] ?? 0,
            'laba' => $data['labaRugiData'][$bulan]['laba'] ?? 0,
            'margin' => $data['labaRugiData'][$bulan]['margin'] ?? '0%',
        ])->values()->all();

        $rincian = collect($data['rincianKategori'] ?? [])->take(5)->map(fn ($r) => [
            'kategori' => $r->kategori_pengeluaran,
            'total' => $r->total,
        ])->values()->all();

        $json = json_encode(['per_bulan' => $tabel, 'kategori_pengeluaran_terbesar' => $rincian], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return "Berikut data laba rugi operasional PT. Sanger per bulan beserta rincian kategori pengeluaran "
            . "terbesar selama Februari-April 2026:\n\n{$json}\n\n"
            . $this->skemaJson('bagaimana tren laba dan margin keuntungan antar bulan, dan kategori pengeluaran mana yang paling membebani operasional');
    }

    private function fallbackLabaRugi(array $data): array
    {
        $bulanList = $data['bulanList'] ?? [];
        if (empty($bulanList)) {
            return $this->fallbackKosong();
        }

        $bulanAkhir = end($bulanList);
        $lr = $data['labaRugiData'][$bulanAkhir] ?? null;
        $kategoriTerbesar = collect($data['rincianKategori'] ?? [])->first();

        $trend = $lr && $lr['trend'] === 'naik' ? 'meningkat' : 'menurun';

        return [
            'narasi' => "Laba operasional pada bulan {$bulanAkhir} {$trend} dibanding bulan sebelumnya, dengan "
                . "margin keuntungan sebesar " . ($lr['margin'] ?? '-') . ". "
                . ($kategoriTerbesar ? "Kategori pengeluaran terbesar adalah {$kategoriTerbesar->kategori_pengeluaran}, yang perlu terus dipantau agar tidak menggerus margin." : ''),
            'rekomendasi_aksi' => [
                "Pantau kategori pengeluaran dengan porsi terbesar secara berkala untuk menjaga margin.",
                "Bandingkan tren laba antar bulan untuk mendeteksi penurunan sejak dini.",
                "Kaitkan hasil laba rugi ini dengan Informasi 4 dan 5 untuk melihat produk/lokasi mana yang paling berkontribusi terhadap profitabilitas.",
            ],
            'sumber' => 'fallback',
        ];
    }

    // ========================================================================
    // Bagian bersama (shared): pemanggilan Groq API, skema prompt, dan fallback umum
    // ========================================================================

    /**
     * Satu titik pemanggilan Groq API (endpoint chat/completions, kompatibel format OpenAI)
     * yang dipakai oleh keenam jenis narasi di atas. Mengembalikan null (bukan melempar
     * exception) kalau API key kosong, request gagal, atau respons tidak sesuai skema —
     * supaya pemanggil tinggal fallback ke rule-based.
     */
    private function panggilGroq(string $userPrompt): ?array
    {
        if (empty($this->apiKey)) {
            Log::info('GROQ_API_KEY belum diisi, menggunakan narasi fallback.');
            return null;
        }

        try {
            $response = Http::timeout(20)
                ->withToken($this->apiKey)
                ->post('https://api.groq.com/openai/v1/chat/completions', [
                    'model' => $this->model,
                    'temperature' => 0.4,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Kamu adalah asisten analisis bisnis untuk usaha kopi keliling PT. Sanger. '
                                . 'Balas HANYA dengan JSON valid sesuai skema yang diberikan pada prompt, dalam '
                                . 'Bahasa Indonesia, tanpa markdown, tanpa teks tambahan di luar JSON.',
                        ],
                        [
                            'role' => 'user',
                            'content' => $userPrompt,
                        ],
                    ],
                ]);

            if (!$response->successful()) {
                Log::warning('Groq API gagal: HTTP ' . $response->status() . ' — ' . $response->body());
                return null;
            }

            $teks = data_get($response->json(), 'choices.0.message.content');
            if (!$teks) {
                Log::warning('Groq API: respons tidak berisi teks yang diharapkan.');
                return null;
            }

            // Jaga-jaga kalau model tetap membungkus jawaban dengan ```json ... ```
            $bersih = trim(preg_replace('/^```json\s*|```\s*$/m', '', $teks));
            $data = json_decode($bersih, true);

            if (!is_array($data) || empty($data['narasi'])) {
                Log::warning('Groq API: JSON tidak sesuai skema yang diharapkan.');
                return null;
            }

            return [
                'narasi' => $data['narasi'],
                'rekomendasi_aksi' => $data['rekomendasi_aksi'] ?? [],
                'sumber' => 'groq',
            ];
        } catch (\Throwable $e) {
            Log::error('Groq API error: ' . $e->getMessage());
            return null;
        }
    }

    /** Potongan instruksi skema JSON yang dipakai berulang di semua prompt. */
    private function skemaJson(string $fokus): string
    {
        return "Tuliskan interpretasi bisnis singkat dalam Bahasa Indonesia untuk pemilik/manajerial PT. Sanger, "
            . "fokus pada {$fokus}. Balas dalam format JSON PERSIS seperti skema berikut (jangan tambahkan field lain, "
            . "jangan gunakan markdown):\n"
            . "{\n"
            . "  \"narasi\": \"1-2 paragraf singkat berisi interpretasi bisnis\",\n"
            . "  \"rekomendasi_aksi\": [\"rekomendasi aksi konkret 1\", \"rekomendasi aksi konkret 2\", \"rekomendasi aksi konkret 3\"]\n"
            . "}";
    }

    /** Fallback generik kalau data yang dikirim kosong (mis. belum ada data ter-import). */
    private function fallbackKosong(): array
    {
        return [
            'narasi' => 'Data belum mencukupi untuk menghasilkan narasi. Silakan lengkapi data transaksi terlebih dahulu melalui menu Import Data.',
            'rekomendasi_aksi' => [],
            'sumber' => 'fallback',
        ];
    }
}
