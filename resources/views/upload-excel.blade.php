<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Data Penjualan - PT Sanger</title>
    <style>
        body { 
            font-family: -apple-system, "Segoe UI", Roboto, Arial, sans-serif; 
            background: #f4f5f7; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            margin: 0; 
        }
        .upload-card { 
            background: #ffffff; 
            padding: 30px; 
            border-radius: 12px; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.05); 
            width: 100%; 
            max-width: 450px; 
            border: 1px solid #e3e6e8;
        }
        .upload-card h2 { 
            margin-top: 0; 
            color: #2c3e50; 
            font-size: 20px; 
        }
        .btn-submit { 
            background: #2e7d32; 
            color: #fff; 
            border: none; 
            padding: 12px 15px; 
            border-radius: 8px; 
            cursor: pointer; 
            width: 100%; 
            font-weight: bold; 
            font-size: 15px;
            margin-top: 20px; 
            transition: 0.2s;
        }
        .btn-submit:hover { background: #246428; }
        .alert-success { background: #eaf6ec; color: #2e7d32; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 600;}
        .alert-error { background: #fbe9e7; color: #c0392b; padding: 12px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; }
        .back-link { display: block; text-align: center; margin-top: 20px; color: #7a7f85; text-decoration: none; font-size: 13.5px; font-weight: 600; }
        .back-link:hover { color: #2c3e50; }
    </style>
</head>
<body>

    <div class="upload-card">
        <h2>📦 Upload Data Excel</h2>
        <p style="color: #7a7f85; font-size: 14px; margin-bottom: 25px;">Masukkan data penjualan terbaru PT Sanger untuk memperbarui grafik visualisasi di dashboard.</p>

        {{-- Menampilkan Notifikasi Berhasil/Gagal --}}
        @if(session('success'))
            <div class="alert-success">✅ {{ session('success') }}</div>
        @endif

        @if(session('error'))
            <div class="alert-error">❌ {{ session('error') }}</div>
        @endif

        {{-- Form Upload --}}
        <form action="{{ route('upload.proses') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div>
                <label style="display: block; font-weight: 600; margin-bottom: 8px; font-size: 14px; color: #4b5563;">Pilih File (.xlsx / .csv)</label>
                <input type="file" name="file_excel" accept=".xlsx, .xls, .csv" required 
                       style="width: 95%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc;">
            </div>
            
            <button type="submit" class="btn-submit">Mulai Import Data</button>
        </form>

        <a href="{{ url('/dashboard') }}" class="back-link">← Kembali ke Dashboard</a>
    </div>

</body>
</html>