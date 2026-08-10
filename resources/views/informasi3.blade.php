@extends('layouts.app')

@section('title', 'Informasi Strategis 3: Produktivitas Barista')
@section('breadcrumb', 'PT. Sanger / Informasi Strategis / 3. Produktivitas Barista')

@section('content')
@php $tim = $produktivitas['Tim Inti']; @endphp

<div class="stat-strip">
  <div class="stat-box">
    <div class="angka">Rp {{ number_format($tim['april'], 0, ',', '.') }}</div>
    <div class="label">Rata-rata Produktivitas Tim Inti — April</div>
  </div>
  <div class="stat-box">
    <div class="angka trend {{ $tim['trend'] }}">{{ $tim['trend'] === 'naik' ? '▲' : '▼' }} {{ abs($tim['pertumbuhan']) }}%</div>
    <div class="label">Pertumbuhan dibanding bulan sebelumnya</div>
  </div>
  <div class="stat-box">
    <div class="angka" style="font-size:16px;">{{ $tim['subtitle'] }}</div>
    <div class="label">Barista paling produktif bulan April</div>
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
  <h3>Informasi Strategis 3: Produktivitas Barista</h3>
  <div style="position:relative; height:380px;">
    <canvas id="chartBarista"></canvas>
  </div>
</div>

<div class="panel">
  <h3>Tabel Produktivitas Barista (Rp/Hari Kerja)</h3>
  <table class="data-table">
    <thead>
      <tr>
        <th>Barista</th>
        @foreach ($bulanList as $bulan)<th>{{ $bulan }}</th>@endforeach
        <th>Pertumbuhan</th>
      </tr>
    </thead>
    <tbody>
      @foreach ($produktivitas as $nama => $p)
        <tr @if($nama === 'Tim Inti') style="font-weight:700; background:#f7f8f9;" @endif>
          <td>{{ $p['nama'] }}</td>
          @foreach ($p['per_bulan'] as $v)
            <td>Rp {{ number_format($v, 0, ',', '.') }}</td>
          @endforeach
          <td><span class="trend {{ $p['trend'] }}">{{ $p['trend'] === 'naik' ? '▲' : '▼' }} {{ abs($p['pertumbuhan']) }}%</span></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection

@push('scripts')
<script>
Chart.register(ChartDataLabels);
const dataBarista = @json($produktivitas);
const bulanList = @json($bulanList);
const warna = ['#4CAF50','#2196F3','#FF9800','#9C27B0','#00BCD4','#607D8B'];

const datasets = Object.values(dataBarista).map((b, i) => ({
  label: b.nama,
  data: b.per_bulan,
  backgroundColor: warna[i % warna.length],
}));

new Chart(document.getElementById('chartBarista'), {
  type: 'bar',
  data: { labels: bulanList, datasets },
  options: {
    responsive: true, maintainAspectRatio: false,
    plugins: {
      legend: { position: 'right' },
      datalabels: { display: false },
    },
    scales: { y: { title: { display: true, text: 'Omset per Hari Kerja (Rp)' } } },
  },
});
</script>
@endpush
