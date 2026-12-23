<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Kurir Logistik - Tani Harvest')</title>

    <!-- Fonts — sama dengan landing page -->
    <link rel="preconnect" href="https://api.fontshare.com">
    <link rel="preconnect" href="https://cdn.fontshare.com" crossorigin>
    <link href="https://api.fontshare.com/v2/css?f[]=satoshi@1&f[]=cabinet-grotesk@1&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome (tetap untuk ikon fungsional) -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">

    <style>
        /* ===== DESIGN TOKENS (sama persis dengan landing page) ===== */
        :root {
            --green: #166534;
            --green-60: #d1fae5;
            --green-text: #166534;
            --ink: #14201a;
            --muted: #55625a;
            --line: #e3e8e2;
            --bg: #f6f7f4;
            --amber: #f5b94a;
            --amber-dark: #b45309;
            --amber-text: #92400e;
            --amber-50: #fbefdc;
            --card-radius: 28px;
            --radius-sm: 16px;
        }

        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--ink);
            font-family: 'Satoshi', system-ui, sans-serif;
            font-size: 16px;
            line-height: 1.55;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        h1, h2, h3, h4, h5, h6, .brand-text, .num {
            font-family: 'Cabinet Grotesk', 'Satoshi', system-ui, sans-serif;
        }

        a { color: inherit; text-decoration: none; }
        a:hover { opacity: .88; }
        a:focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }

        /* ===== NAVIGASI (gaya landing page) ===== */
        .nav-outer {
            position: sticky; top: 0; z-index: 1000;
            padding: 16px 24px 0;
        }
        .nav-bar {
            max-width: 1120px; margin: 0 auto;
            background: #fff; border: 1px solid var(--line);
            border-radius: var(--card-radius);
            padding: 10px 10px 10px 20px;
            display: flex; flex-wrap: wrap;
            align-items: center; justify-content: space-between;
            gap: 12px;
        }
        .brand-link {
            display: flex; align-items: center; gap: 10px;
            font-weight: 800; font-size: 22px;
            letter-spacing: -.02em; color: var(--green);
        }
        .brand-link img { height: 40px; width: auto; object-fit: contain; }
        .brand-tag {
            font-family: 'Satoshi', sans-serif;
            font-size: 13px; font-weight: 700;
            color: var(--green-text); background: var(--amber);
            padding: 3px 10px; border-radius: 999px;
        }
        .nav-info {
            display: flex; align-items: center; gap: 16px;
            font-size: 15px;
        }
        .nav-username {
            font-weight: 700; color: var(--ink);
        }
        .nav-role {
            font-size: 12px; font-weight: 700;
            color: var(--amber-text); background: var(--amber-50);
            padding: 3px 10px; border-radius: 999px;
        }

        /* Tombol gaya landing page */
        .btn-th {
            display: inline-flex; align-items: center; justify-content: center;
            gap: 8px; min-height: 44px; padding: 0 22px;
            border-radius: 999px; font-weight: 700; font-size: 15px;
            border: none; cursor: pointer; transition: opacity .15s;
        }
        .btn-th:hover { opacity: .88; }
        .btn-th-green { background: var(--green); color: #fff; }
        .btn-th-amber { background: var(--amber); color: var(--ink); }
        .btn-th-outline { border: 1px solid var(--line); background: #fff; color: var(--ink); }
        .btn-th-danger { background: #fee2e2; color: #991b1b; }
        .btn-th-danger:hover { background: #fecaca; }

        /* ===== CARD SYSTEM ===== */
        .card-th {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: var(--card-radius);
            padding: 28px;
        }
        .card-th-sm {
            border-radius: 20px;
            padding: 20px;
        }
        .card-th-bg {
            background: var(--bg);
        }
        .card-th-dark {
            background: var(--ink);
            border-color: transparent;
            color: #fff;
        }

        /* ===== STAT CARD ===== */
        .stat-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: var(--card-radius);
            padding: 24px 28px;
            display: flex; align-items: center;
            justify-content: space-between; gap: 16px;
        }
        .stat-label {
            font-size: 14px; font-weight: 600;
            color: var(--muted); text-transform: uppercase;
            letter-spacing: .03em;
        }
        .stat-value {
            font-family: 'Cabinet Grotesk', sans-serif;
            font-size: 40px; font-weight: 800;
            line-height: 1; letter-spacing: -.03em;
            color: var(--ink);
        }
        .stat-icon {
            display: flex; align-items: center; justify-content: center;
            width: 52px; height: 52px; border-radius: 16px;
            flex-shrink: 0;
        }
        .stat-icon.green { background: var(--green-60); color: var(--green-text); }
        .stat-icon.amber { background: var(--amber-50); color: var(--amber-text); }
        .stat-icon.dark  { background: var(--ink); color: #fff; }

        /* ===== SECTION KICKER ===== */
        .kicker {
            font-size: 14px; font-weight: 700;
            color: var(--green-text);
        }

        /* ===== TABS ===== */
        .tab-bar {
            display: flex; gap: 6px; overflow-x: auto;
            padding-bottom: 2px; margin-bottom: 24px;
        }
        .tab-bar .nav-link {
            display: inline-flex; align-items: center; gap: 8px;
            padding: 10px 20px; border-radius: 999px;
            font-weight: 700; font-size: 15px;
            color: var(--muted); background: transparent;
            border: 1px solid transparent;
            white-space: nowrap; transition: all .15s;
        }
        .tab-bar .nav-link:hover {
            background: #fff; border-color: var(--line);
        }
        .tab-bar .nav-link.active {
            background: var(--ink); color: #fff;
            border-color: transparent;
        }
        .tab-bar .nav-link .badge-count {
            padding: 2px 9px; border-radius: 999px;
            font-size: 13px; font-weight: 700;
        }
        .tab-bar .nav-link.active .badge-count {
            background: var(--amber); color: var(--ink);
        }
        .tab-bar .nav-link:not(.active) .badge-count {
            background: var(--green-60); color: var(--green-text);
        }

        /* ===== ITEM CARD (pengiriman) ===== */
        .item-card {
            background: #fff; border: 1px solid var(--line);
            border-radius: 22px; padding: 22px;
            transition: box-shadow .2s;
        }
        .item-card:hover {
            box-shadow: 0 8px 24px rgba(0,0,0,.06);
        }
        .item-card + .item-card { margin-top: 14px; }
        .item-card.finished { background: var(--bg); }

        .resi-badge {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 5px 14px; border-radius: 999px;
            font-size: 13px; font-weight: 700;
            background: var(--green-60); color: var(--green-text);
        }
        .status-pill {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 16px; border-radius: 999px;
            font-size: 13px; font-weight: 700;
        }
        .status-pill.aktif { background: var(--amber-50); color: var(--amber-text); }
        .status-pill.selesai { background: var(--green-60); color: var(--green-text); }

        .komoditas-thumb {
            width: 64px; height: 64px; flex-shrink: 0;
            border-radius: 16px; overflow: hidden;
            background: var(--bg); border: 1px solid var(--line);
            display: flex; align-items: center; justify-content: center;
        }
        .komoditas-thumb img { width: 100%; height: 100%; object-fit: cover; }

        .route-line {
            display: flex; align-items: flex-start; gap: 10px;
            font-size: 14px; color: var(--muted);
        }
        .route-line + .route-line { margin-top: 6px; }
        .route-dot {
            width: 10px; height: 10px; border-radius: 50%;
            flex-shrink: 0; margin-top: 5px;
        }
        .route-dot.origin { background: var(--amber); }
        .route-dot.dest   { background: var(--green); }

        /* ===== TIMELINE ===== */
        .timeline-step {
            position: relative; padding-left: 32px; margin-bottom: 24px;
        }
        .timeline-step:last-child { margin-bottom: 0; }
        .timeline-step::before {
            content: ''; position: absolute;
            left: 7px; top: 20px; bottom: -18px;
            border-left: 2px dashed var(--line);
        }
        .timeline-step:last-child::before { display: none; }
        .timeline-dot {
            position: absolute; left: 0; top: 4px;
            width: 16px; height: 16px; border-radius: 50%;
            border: 3px solid var(--green); background: #fff;
        }
        .timeline-dot.active {
            border-color: var(--amber-dark); background: var(--amber);
        }

        /* ===== EMPTY STATE ===== */
        .empty-state {
            text-align: center; padding: 56px 24px;
            color: var(--muted);
        }
        .empty-state .empty-icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 72px; height: 72px; border-radius: 999px;
            background: var(--green-60); color: var(--green-text);
            margin-bottom: 18px;
        }
        .empty-state h6 { font-weight: 800; color: var(--ink); margin-bottom: 6px; }
        .empty-state p { font-size: 15px; max-width: 360px; margin: 0 auto; }

        /* ===== ALERTS ===== */
        .alert-th {
            border-radius: 16px; padding: 14px 20px;
            border: 1px solid var(--line);
            display: flex; align-items: center; gap: 12px;
            font-size: 15px; font-weight: 500;
        }
        .alert-th-success { background: var(--green-60); color: var(--green-text); border-color: #a7f3d0; }
        .alert-th-danger  { background: #fee2e2; color: #991b1b; border-color: #fecaca; }

        /* ===== WRAP ===== */
        .wrap {
            max-width: 1120px; margin: 0 auto; padding: 0 24px;
        }

        /* ===== FOOTER ===== */
        .footer-th {
            background: #fff; border-top: 1px solid var(--line);
            padding: 24px 0; margin-top: auto;
            text-align: center; font-size: 14px; color: var(--muted);
        }
        .footer-th strong {
            font-family: 'Cabinet Grotesk', sans-serif;
            font-weight: 800; color: var(--green);
        }

        /* ===== MODAL OVERRIDES ===== */
        .modal-content {
            border: none; border-radius: 24px; overflow: hidden;
        }
        .modal-header {
            background: var(--green); color: #fff;
            border-bottom: none; padding: 20px 24px;
        }
        .modal-header .modal-title {
            font-family: 'Cabinet Grotesk', sans-serif;
            font-weight: 800;
        }
        .modal-body { padding: 24px; }
        .modal-footer {
            background: var(--bg); border-top: 1px solid var(--line);
            padding: 16px 24px;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 760px) {
            .nav-bar { padding: 10px 14px; border-radius: 20px; }
            .nav-info .nav-username,
            .nav-info .nav-role { display: none; }
            .stat-card { border-radius: 20px; padding: 18px 20px; }
            .stat-value { font-size: 32px; }
            .card-th { border-radius: 20px; padding: 20px; }
            .item-card { border-radius: 18px; padding: 18px; }
            .tab-bar { gap: 4px; }
            .tab-bar .nav-link { font-size: 14px; padding: 8px 14px; }
        }

        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
    </style>
    @stack('styles')
</head>
<body>

    {{-- NAVIGASI (gaya landing page) --}}
    <div class="nav-outer">
        <nav class="nav-bar" aria-label="Navigasi Kurir">
            <a class="brand-link" href="{{ route('kurir.dashboard') }}">
                <img src="{{ asset('images/logo.jpeg') }}" alt="Tani Harvest Logo">
                Tani Harvest
                <span class="brand-tag">Kurir</span>
            </a>

            <div class="nav-info">
                @include('partials.notifikasi-bell')

                <a class="nav-username" href="{{ route('kurir.profil') }}" title="Lihat Profil Kurir">{{ auth()->user()->username ?? 'Petugas Kurir' }}</a>

                <a class="btn-th btn-th-outline" href="{{ route('kurir.profil') }}">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    Profil
                </a>

                <form action="{{ route('logout') }}" method="POST" class="m-0 d-inline">
                    @csrf
                    <button type="submit" class="btn-th btn-th-danger">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Keluar
                    </button>
                </form>
            </div>
        </nav>
    </div>

    {{-- ALERTS --}}
    <div class="wrap" style="margin-top: 16px;">
        @if(session('success'))
            <div class="alert-th alert-th-success">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <div>{{ session('success') }}</div>
            </div>
        @endif

        @if(session('error'))
            <div class="alert-th alert-th-danger">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                <div>{{ session('error') }}</div>
            </div>
        @endif

        @if($errors->any())
            <div class="alert-th alert-th-danger" style="align-items: flex-start;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top: 2px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <ul class="mb-0 ps-3" style="font-size: 15px;">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    {{-- MAIN CONTENT --}}
    <main class="flex-grow-1" style="padding-bottom: 56px;">
        @yield('content')
    </main>

    {{-- FOOTER --}}
    <footer class="footer-th">
        <div class="wrap">
            &copy; {{ date('Y') }} <strong>Tani Harvest</strong> — Sistem Pengiriman & Tracking Kurir Internal
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>
