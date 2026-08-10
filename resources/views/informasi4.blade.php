@extends('layouts.app')

@section('title', 'Informasi Strategis 4: Klaster Produk-Lokasi (K-Means)')
@section('breadcrumb', 'PT. Sanger / Informasi Strategis / 4. Klaster Produk-Lokasi')

@section('content')
<h3 style="margin:0 0 12px; font-size:14.5px; font-weight:700; color:#34495e;">Informasi Strategis 4: Klasterisasi K-Means Produk-Lokasi (Efisiensi Stok)</h3>
<div class="stat-strip">
  @foreach ($ringkasan as $k)
    <div class="stat-box" style="text-align:left;">
      <div style="display:flex; justify-content:space-between; align-items:baseline;">
        <span class="angka" style="font-size:26px;">{{ $k['jumlah_kombinasi'] }}</span>
        <span class="badge {{ $k['warna'] }}">{{ $k['nama_kategori'] }}</span>
      </div>
      <div class="label">dari {{ $k['total_kombinasi'] }} kombinasi Lokasi × Produk · rata-rata rasio {{ $k['rata_rasio'] }}%</div>
      <div style="font-style:italic; font-size:11.5px; color:#555; margin-top:6px;">{{ $k['aksi'] }}</div>
    </div>
  @endforeach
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
  <h3>Detail 42 Kombinasi Produk-Lokasi (hasil K-Means, K=3, {{ $iterasi }} iterasi)</h3>
  <table class="data-table">
    <thead>
      <tr><th>Lokasi</th><th>Produk</th><th>Cup Bawa</th><th>Cup Laku</th><th>Rasio</th><th>Kategori</th></tr>
    </thead>
    <tbody>
      @foreach ($detail as $row)
        <tr>
          <td>{{ $row['lokasi'] }}</td>
          <td>{{ $row['produk'] }}</td>
          <td>{{ number_format($row['bawa']) }}</td>
          <td>{{ number_format($row['laku']) }}</td>
          <td>{{ $row['rasio'] }}%</td>
          <td><span class="badge {{ $row['warna'] }}">{{ $row['kategori'] }}</span></td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection
