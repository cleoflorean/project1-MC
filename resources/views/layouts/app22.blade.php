{{-- LAYOUT UTAMA (PEMBELI & PETANI) --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tani Harvest - Platform Komoditas')</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome (Icons) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://api.fontshare.com">
    <link rel="preconnect" href="https://cdn.fontshare.com" crossorigin>
    <link href="https://api.fontshare.com/v2/css?f[]=satoshi@1&f[]=cabinet-grotesk@1&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="{{ asset('pembeli.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tani-pembeli.css') }}">

    <style>
        body {
            margin: 0;
            font-family: 'Satoshi', system-ui, sans-serif;
            background-color: #f6f7f4;
        }
        a {
            color: inherit;
            text-decoration: none;
        }
        a:hover {
            opacity: .92;
        }
        h1, h2, h3 {
            font-family: 'Cabinet Grotesk', 'Satoshi', system-ui, sans-serif;
        }
    </style>
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100 th-body">

    <!-- NAVBAR FLOATING PILL -->
    <div class="th-nav-wrap">
        <nav class="navbar navbar-expand-lg th-navbar">
            <div class="container-fluid px-1">
                <!-- Logo Tani Harvest -->
                <a class="navbar-brand th-brand" href="{{ url('/') }}">
                    <img src="{{ asset('images/logo.jpeg') }}" alt="Tani Harvest Logo" class="th-brand-logo">
                    <span>Tani Harvest</span>
                </a>

                <!-- Tombol Hamburger Mobile -->
                <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <!-- Menu Navigation -->
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav mx-auto mb-2 mb-lg-0 gap-1 gap-lg-2 align-items-lg-center">
                        @guest
                            <li class="nav-item">
                                <a href="#cara-kerja" class="nav-link th-nav-link">Cara kerja</a>
                            </li>
                            <li class="nav-item">
                                <a href="#peran" class="nav-link th-nav-link">Untuk siapa</a>
                            </li>
                            <li class="nav-item">
                                <a href="{{ route('kurir.landing') }}" class="nav-link th-nav-link">Untuk kurir</a>
                            </li>
                        @endguest

                        @auth
                            @if(strtolower(auth()->user()->role) === 'pembeli')
                                <li class="nav-item">
                                    <a href="{{ route('pembeli') }}" class="nav-link th-nav-link {{ request()->routeIs('pembeli') ? 'active' : '' }}">
                                        Dashboard
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('permintaan.index') }}" class="nav-link th-nav-link {{ request()->routeIs('permintaan.index') || request()->routeIs('permintaan.penawaran') || request()->routeIs('pembeli.penawaran.foto') ? 'active' : '' }}">
                                        Permintaan Saya
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('pembeli.riwayat') }}" class="nav-link th-nav-link {{ request()->routeIs('pembeli.riwayat') ? 'active' : '' }}">
                                        Riwayat Transaksi
                                    </a>
                                </li>
                            @endif

                            @if(strtolower(auth()->user()->role) === 'petani')
                                <li class="nav-item">
                                    <a href="{{ route('petani.dashboard') }}" class="nav-link th-nav-link {{ request()->routeIs('petani.dashboard') ? 'active' : '' }}">
                                        Beranda Petani
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('petani.permintaan.index') }}" class="nav-link th-nav-link {{ request()->routeIs('petani.permintaan.index') ? 'active' : '' }}">
                                        Cari Permintaan
                                    </a>
                                </li>
                            @endif
                        @endauth
                    </ul>

                    <!-- Bagian Kanan: Tombol Masuk/Daftar atau Dropdown Profil -->
                    <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                        @guest
                            <a href="{{ route('login') }}" class="th-btn th-btn-outline th-btn-sm">Masuk</a>
                            <a href="{{ route('register') }}" class="th-btn th-btn-primary th-btn-sm">Daftar</a>
                        @else
                            @php
                                $navProfile = auth()->user()->profile;
                                $navFoto = $navProfile && !empty($navProfile->FotoProfil) && file_exists(public_path($navProfile->FotoProfil))
                                    ? asset($navProfile->FotoProfil)
                                    : null;
                            @endphp
                            @include('partials.notifikasi-bell')
                            <div class="dropdown">
                                <a class="nav-link dropdown-toggle th-user-btn" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <span class="th-avatar">
                                        @if($navFoto)
                                            <img src="{{ $navFoto }}" alt="{{ auth()->user()->username }}">
                                        @else
                                            {{ strtoupper(substr(auth()->user()->username ?? 'U', 0, 1)) }}
                                        @endif
                                    </span>
                                    <span>{{ auth()->user()->username }}</span>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end th-dropdown-menu mt-2">
                                    <li>
                                        <a class="dropdown-item" href="{{ route('profil') }}">
                                            <i class="fas fa-user-circle me-2 text-secondary"></i> Profil
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('logout') }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="dropdown-item text-danger">
                                                <i class="fas fa-sign-out-alt me-2"></i> Keluar
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        @endguest
                    </div>
                </div>
            </div>
        </nav>
    </div>

    <!-- CONTENT -->
    <main class="flex-grow-1">
        @yield('content')
    </main>

    <!-- SIMPEL FOOTER -->
    <footer class="th-footer">
        <div class="th-container">
            <div class="th-footer-brand">Tani Harvest</div>
            <p class="mb-0 mt-1" style="font-size: 0.82rem;">&copy; {{ date('Y') }} Tani Harvest. Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
