@extends('layouts.app')
    <!-- Inject Custom CSS -->
    @push('styles')
    <style>
        /* Reset bawaan guest layout agar card kita tampil penuh */
        .min-h-screen { min-height: 100vh !important; }
        
        .login-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: #f4f6f9; /* Latar belakang abu-abu lembut */
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            width: 100%;
            position: absolute;
            top: 0;
            left: 0;
            z-index: 50;
        }

        .login-card {
            background: #ffffff;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.05);
            width: 100%;
            max-width: 400px;
            border: 1px solid #e3e6e8;
        }

        .login-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .login-header h2 {
            color: #2c3e50;
            margin: 0;
            font-size: 24px;
            font-weight: 800;
        }

        .login-header p {
            color: #7a7f85;
            font-size: 14px;
            margin-top: 5px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #34495e;
            font-weight: 600;
            font-size: 13.5px;
        }

        .form-control {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            font-size: 14px;
            color: #333;
            transition: all 0.3s ease;
            box-sizing: border-box;
            background-color: #fcfcfc;
        }

        .form-control:focus {
            border-color: #2e7d32;
            background-color: #fff;
            outline: none;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.15);
        }

        .btn-submit {
            width: 100%;
            padding: 12px;
            background: #2e7d32; /* Hijau tema PT. Sanger */
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s ease, transform 0.1s ease;
            margin-top: 10px;
        }

        .btn-submit:hover {
            background: #1b5e20;
        }

        .btn-submit:active {
            transform: scale(0.98);
        }

        .error-msg {
            color: #c0392b;
            font-size: 12px;
            margin-top: 6px;
            display: block;
            font-weight: 500;
        }

        /* Styling untuk Session Status */
        .status-msg {
            background: #eaf6ec;
            color: #2e7d32;
            padding: 10px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #c8e6c9;
        }
    </style>
    @endpush

    <div class="login-wrapper">
        <div class="login-card">
            
            <div class="login-header">
                <h2>Welcome Back</h2>
                <p>Silakan masuk ke Dashboard PT. Sanger</p>
            </div>

            <!-- Session Status -->
            @if (session('status'))
                <div class="status-msg">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <!-- Email Address -->
                <div class="form-group">
                    <label for="email">Alamat Email</label>
                    <input id="email" type="email" class="form-control" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="Masukkan email anda">
                    
                    @error('email')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Password -->
                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" type="password" class="form-control" name="password" required autocomplete="current-password" placeholder="Masukkan password">
                    
                    @error('password')
                        <span class="error-msg">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Tombol Login -->
                <button type="submit" class="btn-submit">
                    Log In
                </button>
            </form>

        </div>
    </div>