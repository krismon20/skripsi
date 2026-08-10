@extends('layouts.app')

@section('title', 'Informasi Strategis 2: Rasio Penjualan Produk (Cup Laku / Cup Bawa)')
@section('breadcrumb', 'PT. Sanger / Informasi Strategis / 2. Rasio Penjualan Produk (Cup Laku / Cup Bawa)')

@section('content')

<div class="ai-narasi">
  <div class="ai-label">✨ Insight AI (Groq)</div>
  <p>{{ $narasiAI['narasi'] }}</p>
  @if(!empty($narasiAI['rekomendasi_aksi']))
    <ul>
      @foreach ($narasiAI['rekomendasi_aksi'] as $rekom)
        <li>{{ $rekom }}</li>
      @endforeach
    </ul>
  @endif
  @if(($narasiAI['sumber'] ?? '') === 'fallback')
    <div class="sumber-note">Catatan: narasi di atas adalah teks cadangan bawaan sistem (Groq API belum aktif/tidak tersedia saat halaman ini dimuat).</div>
  @endif
</div>

<div class="panel">
  <h3>Informasi Strategis 2: Rasio Penjualan Produk (Cup Laku / Cup Bawa)</h3>
  <div style="position:relative; height:420px;">
    <canvas id="chartRasioBesar"></canvas>
  </div>
</div>

<div class="panel">
  <h3>Tabel Rincian Volume dan Rasio Penjualan</h3>
  <table class="data-table">
    <thead>
      <tr><th>Bulan</th><th>Total Cup Bawa</th><th>Total Cup Laku</th><th>Rasio Penjualan</th></tr>
    </thead>
    <tbody>
      @foreach ($bulanList as $i => $bulan)
        <tr>
          <td>{{ $bulan }}</td>
          <td>{{ number_format($cupBawa[$i]) }}</td>
          <td>{{ number_format($cupLaku[$i]) }}</td>
          <td><span class="badge {{ $rasioPenjualan[$i] >= 85 ? 'green' : ($rasioPenjualan[$i] >= 75 ? 'yellow' : 'red') }}">{{ $rasioPenjualan[$i] }}%</span></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection

@push('scripts')
<script>
Chart.register(ChartDataLabels);
new Chart(document.getElementById('chartRasioBesar'), {
  type: 'bar',
  data: {
    labels: @json($bulanList),
    datasets: [
      {
        type: 'bar', 
        label: 'Total Cup Bawa', 
        data: @json($cupBawa),
        backgroundColor: 'rgba(189,189,189,0.45)', 
        borderColor: '#9e9e9e', 
        borderWidth: 1,
        // Dihapus: grouped: false, dan disamakan ukuran bar-nya
        barPercentage: 0.8, 
        categoryPercentage: 0.8, 
        order: 1, 
        yAxisID: 'y',
        datalabels: { anchor: 'end', align: 'top', color: '#757575', font: { size: 11 } },
      },
      {
        type: 'bar', 
        label: 'Total Cup Laku', 
        data: @json($cupLaku),
        backgroundColor: 'rgba(33,150,243,0.75)', 
        borderColor: '#1565c0', 
        borderWidth: 1,
        // Dihapus: grouped: false, dan disamakan ukuran bar-nya
        barPercentage: 0.8, 
        categoryPercentage: 0.8, 
        order: 2, 
        yAxisID: 'y',
        datalabels: { anchor: 'end', align: 'top', color: '#1565c0', font: { weight: 'bold', size: 11 } },
      },
      {
        type: 'line', 
        label: 'Rasio Penjualan (%)', 
        data: @json($rasioPenjualan),
        borderColor: '#2e7d32', 
        backgroundColor: '#2e7d32', 
        yAxisID: 'y1', 
        tension: 0.3, 
        order: 3,
        datalabels: { color: '#2e7d32', align: 'bottom', font: { weight: 'bold' }, formatter: v => v + '%' },
      },
    ],
  },
  options: {
    responsive: true, 
    maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' } },
    scales: {
      y: { position: 'left', title: { display: true, text: 'Total Volume Produk (Cup)' } },
      y1: { position: 'right', min: 70, max: 95, grid: { drawOnChartArea: false }, title: { display: true, text: 'Rasio Penjualan (%)' } },
    },
  },
});
</script>
@endpush