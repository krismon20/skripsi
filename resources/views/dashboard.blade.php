@extends('layouts.app')

@section('title', 'Dashboard')
@section('breadcrumb', 'PT. Sanger / Dashboard')
@section('content-mode', 'locked')

@push('styles')
<style>
  .dash-grid {
    display:grid; grid-template-columns: 1.15fr 1fr 0.95fr; grid-template-rows: 1fr 1fr;
    gap:14px; height:100%; padding:14px;
  }
  .dash-panel {
    background:#fff; border:1px solid #e3e6e8; border-radius:10px; padding:10px 14px;
    display:flex; flex-direction:column; min-height:0; overflow:hidden;
  }
  .dash-panel h3 { margin:2px 0 6px; font-size:12.5px; font-weight:700; color:#34495e; text-align:center; line-height:1.3; }
  .chart-wrap { position:relative; flex:1; min-height:0; }

  .stat-card { justify-content:center; align-items:center; text-align:center; gap:4px; }
  .stat-card .periode { color:#7a7f85; font-size:12px; }
  .stat-card .angka { font-size:clamp(24px,3.2vw,40px); font-weight:800; }
  .stat-card .angka.green { color:#2e7d32; }
  .stat-card .subjudul { font-weight:700; font-size:13.5px; }
  .stat-card .subjudul.green { color:#2e7d32; }
  .stat-card .keterangan { color:#7a7f85; font-size:12px; }
  .stat-card .pertumbuhan { font-weight:700; font-size:13px; }
  .stat-card .pertumbuhan.naik { color:#2e7d32; }
  .stat-card .pertumbuhan.turun { color:#c0392b; }

  .klaster-panel { overflow-y:auto; gap:8px; }
  .klaster-item { border-radius:8px; padding:8px 10px; font-size:11.5px; }
  .klaster-item.green  { background:#eaf6ec; border-left:4px solid #2e7d32; }
  .klaster-item.yellow { background:#fbf3e0; border-left:4px solid #b7950b; }
  .klaster-item.red    { background:#fbe9e7; border-left:4px solid #c0392b; }
  .klaster-item .top-row { display:flex; justify-content:space-between; align-items:baseline; }
  .klaster-item .count { font-size:22px; font-weight:800; }
  .klaster-item .rasio-avg { color:#7a7f85; font-size:10.5px; }
  .klaster-item .nama-kategori { font-weight:700; font-size:13px; margin:2px 0; }
  .klaster-item.green .nama-kategori  { color:#2e7d32; }
  .klaster-item.yellow .nama-kategori { color:#9a7d0a; }
  .klaster-item.red .nama-kategori    { color:#c0392b; }
  .klaster-item .dari { color:#7a7f85; font-size:10.5px; }
  .klaster-item .aksi { font-style:italic; color:#555; font-size:10.5px; margin:3px 0 5px; }
  .produk-list { display:flex; flex-wrap:wrap; gap:4px 14px; font-size:10.5px; }
  .dot { display:inline-block; width:6px; height:6px; border-radius:50%; margin-right:4px; }
  .dot.green{background:#2e7d32;} .dot.yellow{background:#b7950b;} .dot.red{background:#c0392b;}

  a.see-more { font-size:10.5px; color:#1F4E79; text-decoration:none; font-weight:600; }
</style>
@endpush

@section('content')
<div class="dash-grid">

  {{-- 1. Rata-rata Penjualan Harian per Lokasi --}}
  <div class="dash-panel">
    <h3>Volume Penjualan per Lokasi
      <a href="{{ route('informasi1') }}" class="see-more">Detail →</a>
    </h3>
    <div class="chart-wrap"><canvas id="chartLokasi"></canvas></div>
  </div>

  {{-- 2. Rasio Penjualan Produk --}}
  <div class="dash-panel">
    <h3>Rasio Penjualan Produk (Cup Laku / Cup Bawa)
      <a href="{{ route('informasi2') }}" class="see-more">Detail →</a>
    </h3>
    <div class="chart-wrap"><canvas id="chartRasio"></canvas></div>
  </div>

  {{-- 3. Kartu Produktivitas Barista (Tim Inti) --}}
  @php $tim = $produktivitas['Tim Inti']; @endphp
  <div class="dash-panel stat-card">
    <h3 style="text-align:left; width:100%;"> Produktivitas Barista</h3>
    <div class="periode">Periode : Februari - April 2026</div>
    <div class="angka green">Rp {{ number_format($tim['april'], 0, ',', '.') }}</div>
    <div class="subjudul green">Rata-rata Produktivitas Omset : April</div>
    <div class="keterangan">{{ $tim['subtitle'] }}</div>
    <div class="pertumbuhan {{ $tim['trend'] }}">
      {{ $tim['trend'] === 'naik' ? '▲' : '▼' }} {{ abs($tim['pertumbuhan']) }}% dibanding bulan sebelumnya
    </div>
    <a href="{{ route('informasi3') }}" class="see-more">Detail →</a>
  </div>

  {{-- 4. Klasterisasi K-Means --}}
  <div class="dash-panel klaster-panel">
    <h3 style="text-align:left;">Rekomendasi Kelompok Produk Berdasarkan Lokasi</h3>
    @foreach ($ringkasanKlaster4 as $klaster)
      <div class="klaster-item {{ $klaster['warna'] }}">
        <div class="top-row">
          <span class="count">{{ $klaster['jumlah_kombinasi'] }}</span>
          <span class="rasio-avg">rata-rata rasio {{ $klaster['rata_rasio'] }}%</span>
        </div>
        <div class="nama-kategori">{{ $klaster['nama_kategori'] }}</div>
        <div class="dari">dari {{ $klaster['total_kombinasi'] }} kombinasi Lokasi × Produk</div>
        <div class="aksi">{{ $klaster['aksi'] }}</div>
        <div class="produk-list">
          @foreach ($klaster['produk'] as $p)
            <span><span class="dot {{ $klaster['warna'] }}"></span><b>{{ $p['nama_produk'] }}</b> ({{ $p['jumlah_lokasi'] }} lok, {{ $p['rata_rasio'] }}%)</span>
          @endforeach
        </div>
      </div>
    @endforeach
    <a href="{{ route('informasi4') }}" class="see-more">Lihat 42 kombinasi lengkap →</a>
  </div>

  {{-- 5. Kontribusi Omset per Varian Produk --}}
  <div class="dash-panel">
    <h3>Kontribusi Pendapatan Produk
      <a href="{{ route('informasi5') }}" class="see-more">Detail →</a>
    </h3>
    <div class="chart-wrap"><canvas id="chartMix"></canvas></div>
  </div>

  {{-- 6. Kartu Laba Rugi Operasional --}}
  @php $laba = $labaRugiData['Default']; @endphp
  <div class="dash-panel stat-card">
    <h3 style="text-align:left; width:100%;">Laba Rugi Operasional</h3>
    <div class="periode">Periode : Februari - April 2026</div>
    <div class="angka green">{{ $laba['nilai_juta'] }}</div>
    <div class="subjudul green">{{ $laba['periode_teks'] }}</div>
    <div class="keterangan">Margin Keuntungan : {{ $laba['margin'] }}</div>
    <div class="pertumbuhan {{ $laba['trend'] }}">
      {{ $laba['trend'] === 'naik' ? '▲' : '▼' }} {{ abs($laba['pertumbuhan']) }}% dibanding bulan sebelumnya
    </div>
    <a href="{{ route('informasi6') }}" class="see-more">Detail →</a>
  </div>

</div>
@endsection

@push('scripts')
<script>
Chart.register(ChartDataLabels);
const bulanList = @json($bulanList);

new Chart(document.getElementById('chartLokasi'), {
  type: 'bar',
  data: { labels: bulanList, datasets: @json($datasetsLokasi) },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'right', labels: { boxWidth: 10, font: { size: 9.5 } } },
      datalabels: { anchor: 'end', align: 'end', font: { size: 8.5, weight: 'bold' }, color: '#333' },
    },
    scales: {
      y: { title: { display: true, text: 'Rata-rata Penjualan Harian', font: { size: 10 } }, ticks: { font: { size: 9 } } },
      x: { ticks: { font: { size: 10 } } },
    },
  },
});

new Chart(document.getElementById('chartRasio'), {
  type: 'bar',
  data: {
    labels: bulanList,
    datasets: [
      {
        type: 'bar', label: 'Total Cup Bawa', data: @json($cupBawa),
        backgroundColor: 'rgba(189,189,189,0.45)', borderColor: '#9e9e9e', borderWidth: 1,
        barPercentage: 0.8, categoryPercentage: 0.8, order: 1, yAxisID: 'y',
        datalabels: { anchor: 'end', align: 'top', color: '#757575', font: { size: 8.5 } },
      },
      {
        type: 'bar', label: 'Total Cup Laku', data: @json($cupLaku),
        backgroundColor: 'rgba(33,150,243,0.75)', borderColor: '#1565c0', borderWidth: 1,
        barPercentage: 0.8, categoryPercentage: 0.8, order: 2, yAxisID: 'y',
        datalabels: { anchor: 'end', align: 'top', color: '#1565c0', font: { weight: 'bold', size: 8.5 } },
      },
      {
        type: 'line', label: 'Rasio Penjualan (%)', data: @json($rasioPenjualan),
        borderColor: '#2e7d32', backgroundColor: '#2e7d32', yAxisID: 'y1', tension: 0.3, order: 3,
        datalabels: { color: '#2e7d32', align: 'bottom', font: { weight: 'bold', size: 10 }, formatter: v => v + '%' },
      },
    ],
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 9 } } },
    },
    scales: {
      y: { position: 'left', title: { display: true, text: 'Total Volume Produk (Cup)', font: { size: 9.5 } }, ticks: { font: { size: 9 } } },
      y1: { position: 'right', min: 70, max: 95, grid: { drawOnChartArea: false }, title: { display: true, text: 'Rasio Penjualan (%)', font: { size: 9.5 } }, ticks: { font: { size: 9 } } },
      x: { ticks: { font: { size: 10 } } },
    },
  },
});

new Chart(document.getElementById('chartMix'), {
  type: 'bar',
  data: { labels: bulanList, datasets: @json($datasetsMix) },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'right', labels: { boxWidth: 10, font: { size: 8.5 } }, title: { display: true, text: 'Varian Produk', font: { size: 9 } } },
      datalabels: { color: '#fff', font: { size: 8.5, weight: 'bold' }, formatter: (v) => v >= 4 ? v + '%' : '' },
    },
    scales: {
      x: { stacked: true, ticks: { font: { size: 10 } } },
      y: { stacked: true, min: 0, max: 100, title: { display: true, text: 'Proporsi Kontribusi Omset (%)', font: { size: 9.5 } }, ticks: { font: { size: 9 }, callback: v => v + '%' } },
    },
  },
});
</script>
@endpush