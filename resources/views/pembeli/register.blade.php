<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Tani Harvest</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.default.min.css">
    <link rel="stylesheet" href="{{ asset('css/region-select.css') }}">
    <style>
        :root { --leaf-900:#166534; --leaf-700:#2e7d32; --leaf-800:#1b5e20; --harvest:#f0b429; --soft:#f5f7f5; --ink:#1c2a21; --muted:#5d6b61; --line:#dbe2db; --danger:#b42318; }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body { margin: 0; background: var(--soft); color: var(--ink); font-family: 'Plus Jakarta Sans', sans-serif; line-height: 1.55; }
        h1, h2, h3, legend { font-family: 'Bricolage Grotesque', 'Plus Jakarta Sans', sans-serif; }
        .brand { display: inline-flex; align-items: center; gap: .65rem; font-weight: 700; color: var(--leaf-900); text-decoration: none; }

        .content { max-width: 760px; margin: 0 auto; padding: 2rem 1.25rem 3rem; }
        .content-head { text-align: center; margin-bottom: 1.75rem; }
        h1 { font-size: 2rem; line-height: 1.2; margin: 1.25rem 0 .4rem; }
        .content-head p { margin: 0; color: var(--muted); font-size: .93rem; }

        .route { display: grid; grid-template-columns: repeat(3, 1fr); list-style: none; margin: 0 0 1.5rem; padding: 0; }
        .route li { position: relative; }
        .route li:not(:last-child)::after { content: ''; position: absolute; top: 15px; left: calc(50% + 22px); width: calc(100% - 44px); border-top: 2px dashed #c3cfc3; }
        .route a { display: flex; flex-direction: column; align-items: center; gap: .35rem; color: var(--ink); text-decoration: none; font-weight: 600; font-size: .82rem; }
        .stop { width: 32px; height: 32px; display: grid; place-items: center; background: #fff; border: 2px solid #c3cfc3; border-radius: 50%; }
        .route li.done .stop { background: var(--leaf-700); border-color: var(--leaf-700); color: #fff; }
        .route li.done::after { border-top: 2px solid var(--leaf-700); }

        .alert { background: #fef3f2; border: 1px solid #fecdca; color: var(--danger); padding: 1rem 1.25rem; border-radius: 10px; margin-bottom: 1.25rem; font-size: .9rem; }
        .alert ul { margin: .35rem 0 0; padding-left: 1.1rem; }

        /* Tiap bagian formulir */
        fieldset { margin: 0 0 1.25rem; padding: 1.75rem; min-width: 0; background: #fff; border: 1px solid var(--line); border-radius: 14px; scroll-margin-top: 1rem; }
        legend { float: left; width: 100%; padding: 0; margin: 0; font-size: 1.15rem; font-weight: 700; }
        .section-note { clear: both; margin: 0 0 1.25rem; padding-top: .15rem; font-size: .85rem; color: var(--muted); }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.1rem 1rem; align-items: start; }
        .full { grid-column: 1 / -1; }

        .label { display: block; margin-bottom: .4rem; font-weight: 600; font-size: .85rem; }
        .input, select.region-select { display: block; width: 100%; height: 48px; padding: 0 .9rem; border: 1px solid var(--line); border-radius: 8px; background: #fff; color: var(--ink); font: inherit; font-size: 1rem; -webkit-appearance: none; appearance: none; }
        textarea.input { height: auto; padding: .75rem .9rem; resize: vertical; }
        .input::placeholder { color: #8b978e; font-size: .92rem; }
        .input:focus, select.region-select:focus { outline: none; border-color: var(--leaf-700); box-shadow: 0 0 0 3px rgba(46,125,50,.18); }
        .input.is-invalid, select.region-select.is-invalid { border-color: var(--danger); }
        .ts-wrapper.region-select { width: 100%; }
        .ts-wrapper.single .ts-control { min-height: 48px; padding: .5rem .9rem; border: 1px solid var(--line); border-radius: 8px; font-size: 1rem; color: var(--ink); }
        .ts-wrapper.single.focus .ts-control { border-color: var(--leaf-700); box-shadow: 0 0 0 3px rgba(46,125,50,.18); }
        .ts-wrapper.is-invalid .ts-control { border-color: var(--danger); }
        .ts-dropdown.region-select { height: auto; padding: 0; border: 1px solid var(--line); border-radius: 8px; }
        .error { display: block; margin-top: .35rem; font-size: .8rem; color: var(--danger); }

        .password { position: relative; }
        .password .input { padding-right: 5rem; }
        .toggle { position: absolute; right: .35rem; top: 50%; transform: translateY(-50%); border: 0; background: none; color: var(--leaf-700); font: inherit; font-size: .8rem; font-weight: 600; cursor: pointer; padding: .5rem; }

        .choices { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; }
        .choice { display: flex; align-items: center; gap: .5rem; height: 48px; padding: 0 .8rem; border: 1px solid var(--line); border-radius: 8px; font-size: .9rem; cursor: pointer; }
        .choice input { accent-color: var(--leaf-700); margin: 0; }
        .choice:has(input:checked) { border-color: var(--leaf-700); background: #eef7ee; font-weight: 600; }

        .actions { margin-top: 1.5rem; }
        .submit {
            width: 100%;
            padding: .95rem;
            border: 0;
            border-radius: 8px;
            background: var(--leaf-700);
            color: #fff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }
        .submit:hover { background: var(--leaf-800); }
        .submit:disabled { opacity: .7; cursor: wait; }
        .submit:focus-visible, .toggle:focus-visible, .route a:focus-visible { outline: 3px solid var(--harvest); outline-offset: 2px; }
        .login { text-align: center; margin: 1.25rem 0 0; font-size: .9rem; color: var(--muted); }
        .login a { color: var(--leaf-700); font-weight: 700; }

        @media (max-width: 620px) {
            .content { padding: 1.25rem 1rem 2rem; }
            h1 { font-size: 1.55rem; }
            .route a { font-size: .74rem; }
            fieldset { padding: 1.25rem 1rem; }
            .grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
</head>
<body>
<main class="content">
    <header class="content-head">
        <a class="brand" href="{{ route('beranda') }}">
            <img src="{{ asset('images/logo.jpeg') }}" alt="Tani Harvest Logo" style="height: 40px; width: auto; margin-right: 12px; object-fit: contain;">
            Tani Harvest
        </a>
        <h1>Buat akun Tani Harvest</h1>
        <p>Pilih peran dan lengkapi data Anda. Semua kolom wajib diisi.</p>
    </header>

    <nav aria-label="Tahapan pengisian">
        <ol class="route">
            <li data-step="akun"><a href="#akun"><span class="stop">1</span>Akun</a></li>
            <li data-step="diri"><a href="#diri"><span class="stop">2</span>Data diri</a></li>
            <li data-step="alamat"><a href="#alamat"><span class="stop">3</span>Alamat</a></li>
        </ol>
    </nav>

    @if ($errors->any())
        <div class="alert" role="alert">
            <strong>Pendaftaran belum terkirim. Periksa kembali data berikut.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('register') }}" method="POST" id="registerForm">
        @csrf

        <fieldset id="akun">
            <legend>Akun</legend>
            <p class="section-note">Pilih peran Anda sebagai pembeli atau petani, lalu buat detail masuk.</p>
            <div class="grid">
                <div class="full" role="radiogroup" aria-labelledby="role-label">
                    <span class="label" id="role-label">Daftar sebagai</span>
                    <div class="choices">
                        <label class="choice">
                            <input type="radio" name="role" value="pembeli" {{ old('role', 'pembeli') === 'pembeli' ? 'checked' : '' }} required>
                            Sebagai Pembeli
                        </label>
                        <label class="choice">
                            <input type="radio" name="role" value="petani" {{ old('role') === 'petani' ? 'checked' : '' }} required>
                            Sebagai Petani
                        </label>
                    </div>
                    @error('role') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="input @error('username') is-invalid @enderror" required autocomplete="username" placeholder="Masukkan username" value="{{ old('username') }}">
                    @error('username') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="email">Alamat email</label>
                    <input type="email" id="email" name="email" class="input @error('email') is-invalid @enderror" required autocomplete="email" placeholder="contoh@email.com" value="{{ old('email') }}">
                    @error('email') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="password">Kata sandi</label>
                    <div class="password">
                        <input type="password" id="password" name="password" class="input @error('password') is-invalid @enderror" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter">
                        <button type="button" class="toggle" data-target="password">Lihat</button>
                    </div>
                    @error('password') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="password_confirmation">Konfirmasi kata sandi</label>
                    <div class="password">
                        <input type="password" id="password_confirmation" name="password_confirmation" class="input" required autocomplete="new-password" placeholder="Ketik ulang kata sandi">
                        <button type="button" class="toggle" data-target="password_confirmation">Lihat</button>
                    </div>
                </div>
            </div>
        </fieldset>

        <fieldset id="diri">
            <legend>Data diri</legend>
            <p class="section-note">Isi nama lengkap Anda beserta nomor WhatsApp yang aktif.</p>
            <div class="grid">
                <div>
                    <label class="label" for="NamaLengkap">Nama lengkap</label>
                    <input type="text" id="NamaLengkap" name="NamaLengkap" class="input @error('NamaLengkap') is-invalid @enderror" required autocomplete="name" placeholder="Masukkan nama lengkap" value="{{ old('NamaLengkap') }}">
                    @error('NamaLengkap') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="NoWhatsApp">Nomor Telepon (WhatsApp)</label>
                    <input type="tel" id="NoWhatsApp" name="NoWhatsApp" class="input @error('NoWhatsApp') is-invalid @enderror" required autocomplete="tel" placeholder="08xxxxxxxxxx" value="{{ old('NoWhatsApp') }}">
                    @error('NoWhatsApp') <span class="error">{{ $message }}</span> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset id="alamat">
            <legend>Alamat</legend>
            <p class="section-note">Lengkapi alamat domisili atau pengiriman Anda dengan benar.</p>
            <div class="grid">
                <div>
                    <label class="label" for="province_id">Provinsi</label>
                    <select id="province_id" name="province_id" class="region-select @error('province_id') is-invalid @enderror" data-old="{{ old('province_id') }}" required>
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach ($provinces as $province)
                            <option value="{{ $province->id }}" {{ old('province_id') == $province->id ? 'selected' : '' }}>
                                {{ $province->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('province_id') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="regency_id">Kabupaten / Kota</label>
                    <select id="regency_id" name="regency_id" class="region-select @error('regency_id') is-invalid @enderror" data-url="{{ route('wilayah.regencies', ['province_id' => '__ID__']) }}" data-old="{{ old('regency_id') }}" required disabled>
                        <option value="">-- Pilih Kabupaten/Kota --</option>
                    </select>
                    @error('regency_id') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="district_id">Kecamatan</label>
                    <select id="district_id" name="district_id" class="region-select @error('district_id') is-invalid @enderror" data-url="{{ route('wilayah.districts', ['regency_id' => '__ID__']) }}" data-old="{{ old('district_id') }}" required disabled>
                        <option value="">-- Pilih Kecamatan --</option>
                    </select>
                    @error('district_id') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="label" for="village_id">Kelurahan / Desa</label>
                    <select id="village_id" name="village_id" class="region-select @error('village_id') is-invalid @enderror" data-url="{{ route('wilayah.villages', ['district_id' => '__ID__']) }}" data-old="{{ old('village_id') }}" required disabled>
                        <option value="">-- Pilih Kelurahan/Desa --</option>
                    </select>
                    @error('village_id') <span class="error">{{ $message }}</span> @enderror
                </div>
                <div class="full">
                    <label class="label" for="Alamat">Alamat lengkap (Jalan / RT / RW / Patokan)</label>
                    <textarea id="Alamat" name="Alamat" class="input @error('Alamat') is-invalid @enderror" required rows="3" autocomplete="street-address" placeholder="Contoh: Jl. Mawar No. 12, RT 01/RW 02">{{ old('Alamat') }}</textarea>
                    @error('Alamat') <span class="error">{{ $message }}</span> @enderror
                </div>
            </div>
        </fieldset>

        <div class="actions">
            <button type="submit" id="btnSubmit" class="submit">Daftar sekarang</button>
            <p class="login">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
        </div>
    </form>
</main>

<script>
    (function () {
        const form = document.getElementById('registerForm');
        const password = document.getElementById('password');
        const confirmation = document.getElementById('password_confirmation');
        const button = document.getElementById('btnSubmit');

        // Tandai tahap yang sudah lengkap pada tahapan
        function updateRoute() {
            confirmation.setCustomValidity(
                confirmation.value && confirmation.value !== password.value ? 'Konfirmasi kata sandi tidak sama.' : ''
            );
            form.querySelectorAll('fieldset').forEach(function (section) {
                const complete = Array.from(section.querySelectorAll('input, select, textarea'))
                    .every(function (field) { return field.validity.valid; });
                document.querySelector('[data-step="' + section.id + '"]').classList.toggle('done', complete);
            });
        }

        // Tampilkan atau sembunyikan kata sandi
        document.querySelectorAll('.toggle').forEach(function (toggle) {
            toggle.addEventListener('click', function () {
                const input = document.getElementById(toggle.dataset.target);
                const hidden = input.type === 'password';
                input.type = hidden ? 'text' : 'password';
                toggle.textContent = hidden ? 'Tutup' : 'Lihat';
            });
        });

        form.addEventListener('input', updateRoute);
        form.addEventListener('change', updateRoute);

        // Cegah pengiriman ganda saat pendaftaran diproses
        form.addEventListener('submit', function () {
            button.disabled = true;
            button.textContent = 'Mengirim...';
        });
        window.addEventListener('pageshow', function () {
            button.disabled = false;
            button.textContent = 'Daftar sekarang';
            updateRoute();
        });
    })();
</script>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script src="{{ asset('js/region-select.js') }}"></script>
</body>
</html>
