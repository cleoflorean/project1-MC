<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi | Tani Harvest</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');

        body {
            background-color: #f4f7f5;
            background-image:
                radial-gradient(at 0% 0%, rgba(46, 125, 50, 0.05) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(46, 125, 50, 0.05) 0px, transparent 50%);
            margin: 0;
            padding: 3rem 1rem;
            font-family: 'Plus Jakarta Sans', sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            color: #2d3748;
            box-sizing: border-box;
        }
        .reset-card {
            width: 100%;
            max-width: 450px;
            background: #ffffff;
            padding: 2.75rem 2.5rem;
            border-radius: 16px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 10px 25px -5px rgba(46, 125, 50, 0.1);
            border: 1px solid rgba(46, 125, 50, 0.1);
            box-sizing: border-box;
        }
        .icon-badge {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #2e7d32;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin: 0 auto 1.25rem auto;
        }
        .card-header {
            text-align: center;
            margin-bottom: 1.75rem;
        }
        .card-header h2 {
            color: #1a202c;
            font-size: 1.55rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
        }
        .card-header p {
            color: #718096;
            font-size: 0.9rem;
            line-height: 1.55;
            margin: 0;
        }
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #4a5568;
            font-size: 0.875rem;
        }
        .form-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1px solid #cbd5e0;
            border-radius: 10px;
            font-size: 0.95rem;
            color: #2d3748;
            box-sizing: border-box;
            background: #ffffff;
            transition: all 0.2s;
            font-family: inherit;
        }
        .form-input:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.15);
        }
        .btn-primary {
            width: 100%;
            padding: 0.875rem;
            background: #2e7d32;
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-primary:hover {
            background: #1b5e20;
        }
        .btn-secondary {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            width: 100%;
            margin-top: 0.75rem;
            padding: 0.825rem;
            background: #f8fafc;
            color: #475569;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            box-sizing: border-box;
            transition: all 0.2s;
        }
        .btn-secondary:hover {
            background: #f1f5f9;
            color: #1e293b;
        }
        .alert-error {
            background: #fff5f5;
            color: #c53030;
            padding: 0.95rem 1rem;
            border-radius: 10px;
            border: 1px solid #fed7d7;
            margin-bottom: 1.35rem;
            font-size: 0.88rem;
            line-height: 1.5;
        }
        .alert-success {
            background: #f0fff4;
            color: #276749;
            padding: 0.95rem 1rem;
            border-radius: 10px;
            border: 1px solid #c6f6d5;
            margin-bottom: 1.35rem;
            font-size: 0.88rem;
            line-height: 1.5;
        }
        .info-note {
            margin-top: 1.35rem;
            padding: 0.75rem 1rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            font-size: 0.8rem;
            color: #64748b;
            line-height: 1.5;
            text-align: center;
        }
    </style>
</head>
<body>

    <main class="reset-card">
        <div class="card-header">
            <div class="icon-badge">
                <i class="fas fa-envelope-open-text"></i>
            </div>
            <h2>Lupa Kata Sandi</h2>
            <p>Masukkan alamat email akun Tani Harvest Anda. Kami akan mengirimkan tautan pemulihan yang berlaku selama <strong>30 menit</strong>.</p>
        </div>

        @if(session('success'))
            <div class="alert-success">
                <i class="fas fa-check-circle" style="margin-right: 6px;"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="alert-error">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="alert-error">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('lupa-sandi.kirim') }}" method="POST">
            @csrf

            <div class="form-group">
                <label class="form-label" for="email">Alamat Email Terdaftar</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-input"
                    placeholder="contoh@email.com"
                    value="{{ old('email') }}"
                    required
                    autofocus
                >
            </div>

            <button type="submit" class="btn-primary">
                <i class="fas fa-paper-plane"></i> Kirim Tautan Pemulihan
            </button>

            <a href="{{ route('login') }}" class="btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Halaman Masuk
            </a>
        </form>

        <div class="info-note">
            <i class="fas fa-clock" style="margin-right: 4px;"></i>
            Tautan pemulihan otomatis kedaluwarsa setelah 30 menit atau setelah digunakan satu kali.
        </div>
    </main>

</body>
</html>
