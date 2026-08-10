@extends('layouts.app')

@section('title', 'Informasi Strategis 1: Volume Penjualan Harian per Lokasi')
@section('breadcrumb', 'PT. Sanger / Informasi Strategis / 1. Volume Penjualan per Lokasi')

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
  <h3>Informasi Strategis 1: Volume Penjualan Harian per Lokasi</h3>
  <div style="position:relative; height:420px;">
    <canvas id="chartLokasiBesar"></canvas>
  </div>
</div>

<div class="panel">
  <h3>Tabel Rata-Rata Penjualan Harian per Lokasi (Cup/Hari)</h3>
  <table class="data-table">
    <thead>
      <tr>
        <th>Lokasi</th>
        @foreach ($bulanList as $bulan)
          <th>{{ $bulan }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @foreach ($tabelLokasi as $row)
        <tr>
          <td>{{ $row['lokasi'] }}</td>
          @foreach ($row['nilai'] as $v)
            <td>{{ number_format($v, 1) }}</td>
          @endforeach
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection

@push('scripts')
<script>
Chart.register(ChartDataLabels);
new Chart(document.getElementById('chartLokasiBesar'), {
  type: 'bar',
  data: { labels: @json($bulanList), datasets: @json($datasetsLokasi) },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'right' },
      datalabels: { anchor: 'end', align: 'end', font: { size: 10, weight: 'bold' }, color: '#333' },
      title: { display: false },
    },
    scales: {
      y: { title: { display: true, text: 'Rata-rata Penjualan Harian (Cup)' } },
    },
  },
});
</script>
@endpush
