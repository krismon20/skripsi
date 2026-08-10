<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'Dashboard') — PT. Sanger</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2.2.0"></script>
<style>
  :root{
    --sidebar-w: 240px;
    --navbar-h: 56px;
    --card-bg: #ffffff;
    --card-border: #e3e6e8;
    --text-muted: #7a7f85;
    --green: #2e7d32;
    --red: #c0392b;
    --brand: #093D31;
  }
  * { box-sizing: border-box; }
  html, body { margin:0; padding:0; height:100%; font-family:-apple-system,"Segoe UI",Roboto,Arial,sans-serif; background:#f4f5f7; }

  .app-shell { display:flex; height:100vh; overflow:hidden; }

  /* ---------------- SIDEBAR ---------------- */
  .sidebar {
    width: var(--sidebar-w); flex-shrink:0; height:100vh;
    background: var(--brand); color:#fff;
    display:flex; flex-direction:column; overflow-y:auto;
  }
  .sidebar .brand {
    padding:18px 16px; font-weight:800; font-size:16px;
    border-bottom:1px solid rgba(255,255,255,.15);
    display:flex; align-items:center; gap:8px;
  }
  .sidebar .brand img {
    max-width: 100%;
    height: auto;
    display: block;
  }
  .sidebar nav { padding:10px 0; flex:1; }
  .sidebar .group-label {
    padding:14px 16px 6px; font-size:10.5px; letter-spacing:.06em;
    text-transform:uppercase; color:rgba(255,255,255,.55); font-weight:700;
  }
  .sidebar a {
    display:flex; align-items:center; gap:10px;
    padding:9px 16px; color:rgba(255,255,255,.85);
    text-decoration:none; font-size:13.5px; border-left:3px solid transparent;
  }
  .sidebar a .num {
    display:inline-flex; align-items:center; justify-content:center;
    width:18px; height:18px; border-radius:5px; background:rgba(255,255,255,.15);
    font-size:10.5px; font-weight:700; flex-shrink:0;
  }
  .sidebar a:hover { background:rgba(255,255,255,.08); color:#fff; }
  .sidebar a.active {
    background:rgba(255,255,255,.14); color:#fff; font-weight:700;
    border-left:3px solid #4FC3F7;
  }
  .sidebar .foot { padding:12px 16px; font-size:11px; color:rgba(255,255,255,.5); border-top:1px solid rgba(255,255,255,.15); }

  /* ---------------- MAIN / NAVBAR ---------------- */
  .main { flex:1; min-width:0; display:flex; flex-direction:column; height:100vh; }
  .navbar {
    height: var(--navbar-h); flex-shrink:0; background:#fff;
    border-bottom:1px solid var(--card-border);
    display:flex; align-items:center; justify-content:space-between;
    padding:0 20px;
  }
  .navbar .title { font-size:15.5px; font-weight:700; color:#2c3e50; }
  .navbar .breadcrumb { font-size:11.5px; color:var(--text-muted); margin-top:2px; }
  .navbar .period {
    font-size:12px; color:var(--brand); background:#eaf1f7; font-weight:600;
    padding:5px 10px; border-radius:6px;
  }
  .navbar-right { display:flex; align-items:center; gap:10px; }
  .navbar-user { font-size:12.5px; color:var(--text-muted); }
  .btn-logout {
    font-size:12.5px; font-weight:600; color:#fff; background:var(--red);
    border:none; padding:6px 12px; border-radius:6px; cursor:pointer;
  }
  .btn-logout:hover { opacity:.9; }

  .content { flex:1; min-height:0; }
  .content.scroll { overflow-y:auto; padding:18px; }
  .content.locked { overflow:hidden; }

  /* ---------------- Reusable panel / card styles (dipakai di semua halaman) ---------------- */
  .panel {
    background:var(--card-bg); border:1px solid var(--card-border); border-radius:10px;
    padding:14px 16px; margin-bottom:16px;
  }
  .panel h3 { margin:0 0 10px; font-size:13.5px; font-weight:700; color:#34495e; }
  table.data-table { width:100%; border-collapse:collapse; font-size:12.5px; }
  table.data-table th, table.data-table td { padding:7px 10px; border-bottom:1px solid #eee; text-align:left; }
  table.data-table th { background:#f7f8f9; font-weight:700; color:#4a4f55; }
  .badge { display:inline-block; padding:2px 9px; border-radius:20px; font-size:11px; font-weight:700; }
  .badge.green  { background:#eaf6ec; color:var(--green); }
  .badge.yellow { background:#fbf3e0; color:#9a7d0a; }
  .badge.red    { background:#fbe9e7; color:var(--red); }

  .stat-strip { display:flex; gap:14px; margin-bottom:16px; flex-wrap:wrap; }
  .stat-box {
    flex:1; min-width:180px; background:#fff; border:1px solid var(--card-border);
    border-radius:10px; padding:14px 16px; text-align:center;
  }
  .stat-box .angka { font-size:26px; font-weight:800; color:var(--green); }
  .stat-box .label { font-size:11.5px; color:var(--text-muted); margin-top:2px; }
  .trend.naik { color:var(--green); } .trend.turun { color:var(--red); }

  /* ---------------- AI Narasi (Groq Narrative Agent) ---------------- */
  .ai-narasi {
    background: linear-gradient(135deg, #f3f8fc, #ffffff);
    border: 1px solid #cfe3f2; border-left: 4px solid #1F4E79;
    border-radius: 10px; padding: 14px 18px; margin-bottom: 16px;
  }
  .ai-narasi .ai-label {
    display:inline-flex; align-items:center; gap:6px; font-size:11px; font-weight:700;
    color:#1F4E79; text-transform:uppercase; letter-spacing:.04em; margin-bottom:8px;
  }
  .ai-narasi p { margin:0 0 10px; font-size:13px; line-height:1.6; color:#2c3e50; }
  .ai-narasi ul { margin:0; padding-left:18px; font-size:12.5px; color:#34495e; }
  .ai-narasi ul li { margin-bottom:4px; }
  .ai-narasi .sumber-note { font-size:10.5px; color:#9aa5ab; margin-top:8px; font-style:italic; }
</style>
@stack('styles')
</head>
<body>
<div class="app-shell">

  <aside class="sidebar">
    <div class="brand">
      <img src="{{ asset('images/sanger-logo.png') }}" alt="PT. Sanger">
    </div>
    <nav>
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
        🏠 Dashboard
      </a>
      <a href="{{ route('import.index') }}" class="{{ request()->routeIs('import.*') ? 'active' : '' }}">
        ⬆️ Import Data
      </a>

      <div class="group-label">Informasi Strategis</div>
      <a href="{{ route('informasi1') }}" class="{{ request()->routeIs('informasi1') ? 'active' : '' }}">
        <span class="num">1</span> Volume Penjualan per Lokasi
      </a>
      <a href="{{ route('informasi2') }}" class="{{ request()->routeIs('informasi2') ? 'active' : '' }}">
        <span class="num">2</span> Efisiensi Stok Produk
      </a>
      <a href="{{ route('informasi3') }}" class="{{ request()->routeIs('informasi3') ? 'active' : '' }}">
        <span class="num">3</span> Produktivitas Barista
      </a>
      <a href="{{ route('informasi4') }}" class="{{ request()->routeIs('informasi4') ? 'active' : '' }}">
        <span class="num">4</span> Klaster Produk-Lokasi
      </a>
      <a href="{{ route('informasi5') }}" class="{{ request()->routeIs('informasi5') ? 'active' : '' }}">
        <span class="num">5</span> Kontribusi Pendapatan
      </a>
      <a href="{{ route('informasi6') }}" class="{{ request()->routeIs('informasi6') ? 'active' : '' }}">
        <span class="num">6</span> Laba Rugi Operasional
      </a>
    </nav>
    <div class="foot">Data periode: Feb–Apr 2026</div>
  </aside>

  <div class="main">
    <header class="navbar">
      <div>
        <div class="title">@yield('title', 'Dashboard')</div>
        <div class="breadcrumb">@yield('breadcrumb', 'PT. Sanger / Dashboard')</div>
      </div>
      <div class="navbar-right">
        <div class="period">Periode data: Februari – April 2026</div>
        @auth
          <span class="navbar-user">{{ auth()->user()->name }}</span>
          <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn-logout">Keluar</button>
          </form>
        @endauth
      </div>
    </header>

    <main class="content @yield('content-mode', 'scroll')">
      @yield('content')
    </main>
  </div>

</div>
@stack('scripts')
</body>
</html>