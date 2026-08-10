{{--
    Simpan sebagai: resources/views/partials/informasi4.blade.php
    Lalu panggil di dashboard.blade.php dengan:
        @include('partials.informasi4')
--}}

<div class="space-y-4">
    @foreach ($ringkasanKlaster4 as $klaster)
        @php
            $warnaMap = [
                'green'  => ['bg' => '#eef6ee', 'border' => '#2e7d32', 'text' => '#2e7d32'],
                'yellow' => ['bg' => '#fdf6e3', 'border' => '#b28704', 'text' => '#b28704'],
                'red'    => ['bg' => '#fbeaea', 'border' => '#c62828', 'text' => '#c62828'],
            ];
            $w = $warnaMap[$klaster['warna']];
        @endphp

        <div style="background:{{ $w['bg'] }}; border-left:6px solid {{ $w['border'] }}; border-radius:10px; padding:20px 24px;">

            <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                <div style="font-size:2.5rem; font-weight:800; color:{{ $w['text'] }}; line-height:1;">
                    {{ $klaster['jumlah_kombinasi'] }}
                </div>
                <div style="font-size:0.8rem; color:#6b6b6b;">
                    rata-rata rasio {{ $klaster['rata_rasio'] }}%
                </div>
            </div>

            <div style="font-size:1.15rem; font-weight:700; color:{{ $w['text'] }}; margin-top:6px;">
                {{ $klaster['nama_kategori'] }}
            </div>

            <div style="font-size:0.85rem; color:#555; margin-top:2px;">
                dari {{ $klaster['total_kombinasi'] }} kombinasi Lokasi &times; Produk
            </div>

            <div style="font-size:0.85rem; color:#777; font-style:italic; margin-top:2px;">
                {{ $klaster['aksi'] }}
            </div>

            <div style="font-size:0.85rem; font-weight:600; color:#333; margin-top:14px; margin-bottom:8px;">
                Produk dalam klaster ini:
            </div>

            <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:8px 16px;">
                @foreach ($klaster['produk'] as $p)
                    <div style="display:flex; align-items:center; gap:6px; font-size:0.85rem;">
                        <span style="width:8px; height:8px; border-radius:50%; background:{{ $w['border'] }}; display:inline-block;"></span>
                        <span>
                            <strong>{{ $p['nama_produk'] }}</strong>
                            ({{ $p['jumlah_lokasi'] }} lok, {{ $p['rata_rasio'] }}%)
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- opsional: info jumlah iterasi konvergensi, untuk transparansi metodologi --}}
    <p style="font-size:0.75rem; color:#999; text-align:right;">
        Konvergen pada iterasi ke-{{ $iterasiKlaster4 }}
    </p>
</div>