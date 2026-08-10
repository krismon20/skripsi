@extends('layouts.app')

@section('title', 'Informasi Strategis 6: Laba Rugi Operasional')
@section('breadcrumb', 'PT. Sanger / Informasi Strategis / 6. Laba Rugi Operasional')

@section('content')
@php $laba = $labaRugiData['Default']; @endphp

<div class="stat-strip">
  <div class="stat-box">
    <div class="angka">{{ $laba['nilai_juta'] }}</div>
    <div class="label">{{ $laba['periode_teks'] }}</div>
  </div>
  <div class="stat-box">
    <div class="angka">{{ $laba['margin'] }}</div>
    <div class="label">Margin Keuntungan</div>
  </div>
  <div class="stat-box">
    <div class="angka trend {{ $laba['trend'] }}">{{ $laba['trend'] === 'naik' ? '▲' : '▼' }} {{ abs($laba['pertumbuhan']) }}%</div>
    <div class="label">Pertumbuhan dibanding bulan sebelumnya</div>
  </div>
</div>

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
  <h3>Informasi Strategis 6: Laba Rugi Operasional</h3>
  <div style="position:relative; height:340px;">
    <canvas id="chartLabaRugi"></canvas>
  </div>
</div>

<div class="panel">
  <h3>Tabel Rincian Laba Rugi</h3>
  <table class="data-table">
    <thead>
      <tr><th>Bulan</th><th>Omset</th><th>Beban Operasional</th><th>Laba/Rugi</th><th>Margin</th></tr>
    </thead>
    <tbody>
      @foreach ($bulanList as $bulan)
        @php $b = $labaRugiData[$bulan]; @endphp
        <tr>
          <td>{{ $bulan }}</td>
          <td>Rp {{ number_format($b['omset'], 0, ',', '.') }}</td>
          <td>Rp {{ number_format($b['pengeluaran'], 0, ',', '.') }}</td>
          <td>{{ $b['nominal_format'] }}</td>
          <td>{{ $b['margin'] }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>

<div class="panel">
  <h3>Rincian Beban Operasional per Kategori (Feb–Apr 2026)</h3>
  <table class="data-table">
    <thead><tr><th>Kategori Pengeluaran</th><th>Total</th></tr></thead>
    <tbody>
      @foreach ($rincianKategori as $r)
        <tr><td>{{ $r->kategori_pengeluaran }}</td><td>Rp {{ number_format($r->total, 0, ',', '.') }}</td></tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection

@push('scripts')
<script>
const bulanList = @json($bulanList);
const labaRugiData = @json($labaRugiData);
const labaValues = bulanList.map(b => labaRugiData[b].laba);
const omsetValues = bulanList.map(b => labaRugiData[b].omset);
const pengeluaranValues = bulanList.map(b => labaRugiData[b].pengeluaran);

new Chart(document.getElementById('chartLabaRugi'), {
  type: 'bar',
  data: {
    labels: bulanList,
    datasets: [
      { label: 'Omset', data: omsetValues, backgroundColor: '#90caf9' },
      { label: 'Beban Operasional', data: pengeluaranValues, backgroundColor: '#ef9a9a' },
      { type: 'line', label: 'Laba Bersih', data: labaValues, borderColor: '#2e7d32', backgroundColor: '#2e7d32', tension: 0.3 },
    ],
  },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: { legend: { position: 'bottom' } },
    scales: { y: { title: { display: true, text: 'Rupiah' } } },
  },
});
</script>
@endpush
