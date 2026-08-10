@extends('layouts.app')

@section('title', 'Import Data')
@section('breadcrumb', 'PT. Sanger / Import Data')

@push('styles')
<style>
  .import-grid { display:grid; grid-template-columns: 1fr 1fr; gap:16px; }
  .import-card { border:1px solid #e3e6e8; border-radius:10px; padding:18px; background:#fff; }
  .import-card h3 { margin:0 0 6px; font-size:14.5px; }
  .import-card p.desc { color:#7a7f85; font-size:12.5px; margin:0 0 14px; }
  .import-card input[type=file] { display:block; margin-bottom:12px; font-size:12.5px; width:100%; }
  .btn { display:inline-block; background:#1F4E79; color:#fff; border:none; padding:9px 16px;
         border-radius:6px; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; }
  .btn.secondary { background:#eef2f5; color:#1F4E79; }
  .btn + .btn { margin-left:8px; }
  .alert { border-radius:8px; padding:12px 16px; font-size:13px; margin-bottom:16px; }
  .alert.success { background:#eaf6ec; color:#2e7d32; border:1px solid #c8e6c9; }
  .alert.error { background:#fbe9e7; color:#c0392b; border:1px solid #ffccbc; }
  .alert ul { margin:6px 0 0; padding-left:18px; }
  .alert .warn-list { color:#9a7d0a; }
</style>
@endpush

@section('content')

@if (session('import_error'))
  <div class="alert error">{{ session('import_error') }}</div>
@endif

@if (session('import_success'))
  @php $r = session('import_success'); @endphp
  <div class="alert success">
    <strong>Import berhasil{{ isset($r['judul']) ? ' — ' . $r['judul'] : '' }}.</strong>
    <ul>
      @if(isset($r['transaksi_baru']))
        <li>{{ $r['transaksi_baru'] }} transaksi baru, {{ $r['transaksi_diperbarui'] }} transaksi diperbarui, {{ $r['detail_diproses'] }} baris detail produk diproses.</li>
      @endif
      @if(isset($r['pengeluaran_baru']))
        <li>{{ $r['pengeluaran_baru'] }} catatan pengeluaran baru ditambahkan ({{ $r['pengeluaran_duplikat_dilewati'] }} baris duplikat dilewati).</li>
      @endif
      @if(!empty($r['lokasi_baru']))
        <li>Lokasi baru otomatis dibuat: {{ implode(', ', $r['lokasi_baru']) }}</li>
      @endif
      @if(!empty($r['barista_baru']))
        <li>Barista baru otomatis dibuat: {{ implode(', ', $r['barista_baru']) }}</li>
      @endif
      @if(!empty($r['produk_baru']))
        <li class="warn-list">Produk baru otomatis dibuat: {{ implode(', ', $r['produk_baru']) }}</li>
      @endif
    </ul>
    @if(!empty($r['baris_dilewati']))
      <div style="margin-top:10px;">
        <strong>Baris yang dilewati:</strong>
        <ul class="warn-list">
          @foreach ($r['baris_dilewati'] as $pesan)
            <li>{{ $pesan }}</li>
          @endforeach
        </ul>
      </div>
    @endif
  </div>
@endif

<div class="import-grid">

  <div class="import-card">
    <h3>1. Import Data Penjualan</h3>
    <p class="desc">
      Upload file <b>Data_Gabungan_Bersih.xlsx</b> (sheet <b>"Data_Gabungan"</b>) — format yang sama persis dengan
      yang sudah kamu pakai selama ini, satu baris per transaksi lengkap dengan kolom per-produk.
      Lokasi/barista/produk baru (kalau id-nya dikosongkan) akan otomatis dibuat. File boleh diupload berkali-kali;
      data lama otomatis diperbarui berdasarkan <b>id_transaksi</b>, tidak akan dobel.
    </p>
    <form action="{{ route('import.penjualan') }}" method="POST" enctype="multipart/form-data">
      @csrf
      <input type="file" name="file" accept=".xlsx,.xls" required>
      <button type="submit" class="btn">Upload &amp; Import</button>
      <a href="{{ route('import.template', 'penjualan') }}" class="btn secondary">Unduh Template</a>
    </form>
  </div>

  <div class="import-card">
    <h3>2. Import Data Pengeluaran Operasional</h3>
    <p class="desc">
      Upload file <b>Data_Pengeluaran_Operasional.xlsx</b> (sheet <b>"Data Pengeluaran"</b>) — format matriks
      per tanggal x per item pengeluaran, sama seperti file yang sudah ada. Baris/kolom yang identik dengan
      data yang sudah tersimpan otomatis dilewati (anti duplikat).
    </p>
    <form action="{{ route('import.pengeluaran') }}" method="POST" enctype="multipart/form-data">
      @csrf
      <input type="file" name="file" accept=".xlsx,.xls" required>
      <button type="submit" class="btn">Upload &amp; Import</button>
      <a href="{{ route('import.template', 'pengeluaran') }}" class="btn secondary">Unduh Template</a>
    </form>
  </div>

</div>
@endsection
