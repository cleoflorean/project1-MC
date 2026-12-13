<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Ulang Kata Sandi | Tani Harvest</title>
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
            margin-bottom: 1.2rem;
        }
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #4a5568;
            font-size: 0.875rem;
        }
        .input-wrap {
            position: relative;
        }
        .form-input {
            width: 100%;
            padding: 0.875rem 2.75rem 0.875rem 1rem;
            border: 1px solid #cbd5e0;
            border-radius: 10px;
            font-size: 0.95rem;
            color: #2d3748;
            box-sizing: border-box;
            background: #ffffff;
            transition: all 0.2s;
            font-family: inherit;
        }
        .form-input[readonly] {
            background: #f8fafc;
            color: #64748b;
            padding-right: 1rem;
        }
        .form-input:focus {
            outline: none;
            border-color: #2e7d32;
            box-shadow: 0 0 0 3px rgba(46, 125, 50, 0.15);
        }
        .toggle-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 4px;
            font-size: 0.95rem;
        }
        .toggle-pw:hover {
            color: #475569;
        }
        .hint {
            display: block;
            margin-top: 0.35rem;
            font-size: 0.78rem;
            color: #94a3b8;
        }
        .btn-primary {
            width: 100%;
            margin-top: 0.5rem;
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
        .form-footer {
            margin-top: 1.5rem;
            text-align: center;
            font-size: 0.88rem;
            color: #718096;
        }
        .form-footer a {
            color: #2e7d32;
            text-decoration: none;
            font-weight: 600;
        }
        .form-footer a:hover {
            text-decoration: underline;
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
    </style>
</head>
<body>

    <main class="reset-card">
        <div class="card-header">
            <div class="icon-badge">
                <i class="fas fa-key"></i>
            </div>
            <h2>Buat Kata Sandi Baru</h2>
            <p>Silakan masukkan kata sandi baru untuk akun Tani Harvest Anda.</p>
        </div>

        @if($errors->any())
            <div class="alert-error">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i> {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.update') }}" method="POST">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="form-group">
                <label class="form-label" for="email">Alamat Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-input"
                    value="{{ old('email', $email) }}"
                    {{ !empty($email) ? 'readonly' : '' }}
                    required
                >
            </div>

            <div class="form-group">
                <label class="form-label" for="password">Kata Sandi Baru</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-input"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        required
                        autofocus
                    >
                    <button type="button" class="toggle-pw" onclick="togglePassword('password', this)" aria-label="Tampilkan kata sandi">
                        <i class="far fa-eye"></i>
                    </button>
                </div>
                <span class="hint">Gunakan minimal 8 karakter.</span>
            </div>

            <div class="form-group">
                <label class="form-label" for="password_confirmation">Konfirmasi Kata Sandi Baru</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        class="form-input"
                        placeholder="Ulangi kata sandi baru"
                        minlength="8"
                        required
                    >
                    <button type="button" class="toggle-pw" onclick="togglePassword('password_confirmation', this)" aria-label="Tampilkan konfirmasi kata sandi">
                        <i class="far fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fas fa-check-circle"></i> Simpan Kata Sandi Baru
            </button>

            <div class="form-footer">
                Tautan kedaluwarsa? <a href="{{ route('lupa-sandi') }}">Minta tautan baru</a>
            </div>
        </form>
    </main>

    <script>
        function togglePassword(inputId, btn) {
            const input = document.getElementById(inputId);
            const icon = btn.querySelector('i');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>

</body>
</html>
