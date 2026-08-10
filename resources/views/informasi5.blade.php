@extends('layouts.app')

@section('title', 'Informasi Strategis 5: Kontribusi Pendapatan Produk')
@section('breadcrumb', 'PT. Sanger / Informasi Strategis / 5. Kontribusi Pendapatan Produk')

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
  <h3>Informasi Strategis 5: Kontribusi Pendapatan Produk</h3>
  <div style="position:relative; height:420px;">
    <canvas id="chartMixBesar"></canvas>
  </div>
</div>

<div class="panel">
  <h3>Tabel Kontribusi Produk per Bulan</h3>
  <table class="data-table">
    <thead>
      <tr>
        <th>Produk</th>
        @foreach ($bulanList as $bulan)<th>{{ $bulan }} (%)</th>@endforeach
        @foreach ($bulanList as $bulan)<th>{{ $bulan }} (Estimasi Omset)</th>@endforeach
      </tr>
    </thead>
    <tbody>
      @foreach ($tabelMix as $row)
        <tr>
          <td>{{ $row['produk'] }}</td>
          @foreach ($row['persen'] as $p)<td>{{ $p }}%</td>@endforeach
          @foreach ($row['omset'] as $o)<td>Rp {{ number_format($o, 0, ',', '.') }}</td>@endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection

@push('scripts')
<script>
Chart.register(ChartDataLabels);
new Chart(document.getElementById('chartMixBesar'), {
  type: 'bar',
  data: { labels: @json($bulanList), datasets: @json($datasetsMix) },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'right', title: { display: true, text: 'Varian Produk' } },
      datalabels: { color: '#fff', font: { weight: 'bold' }, formatter: (v) => v >= 4 ? v + '%' : '' },
    },
    scales: {
      x: { stacked: true },
      y: { stacked: true, min: 0, max: 100, title: { display: true, text: 'Proporsi Kontribusi Omset (%)' }, ticks: { callback: v => v + '%' } },
    },
  },
});
</script>
@endpush
