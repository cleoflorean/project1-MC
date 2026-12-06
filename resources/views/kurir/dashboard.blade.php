@extends('layouts.kurir')
@section('title', 'Dashboard Kurir - Tani Harvest')

@section('content')
<div class="wrap" style="padding-top: 32px;">

    {{-- HEADER SAMBUTAN (gaya hero landing page, versi mini) --}}
    <div style="background: var(--ink); border-radius: var(--card-radius); padding: 36px 40px; margin-bottom: 32px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 24px;">
        <div>
            <div style="display: inline-flex; align-items: center; gap: 8px; padding: 5px 14px 5px 10px; border-radius: 999px; background: rgba(245,185,74,.16); color: var(--amber); font-size: 13px; font-weight: 700; margin-bottom: 12px;">
                <span style="width: 8px; height: 8px; border-radius: 999px; background: var(--amber); display: inline-block;"></span>
                Dashboard Kurir
            </div>
            <h2 style="margin: 0; font-weight: 800; font-size: clamp(24px, 3vw, 36px); line-height: 1.1; letter-spacing: -.03em; color: #fff;">
                Halo, <em style="font-style: normal; color: var(--amber);">{{ auth()->user()->username ?? 'Kurir' }}</em> 👋
            </h2>
            <p style="margin: 8px 0 0; font-size: 16px; color: #b8c4bb; max-width: 480px;">
                Kelola rute penjemputan dari petani, update check-in drop point, dan serah terima ke pembeli.
            </p>
        </div>
        <a class="btn-th btn-th-amber" href="{{ route('lacak.resi') }}">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 7v10M11 7v10M15 7v10M19 7v10"/></svg>
            Cek Nomor Resi
        </a>
    </div>

    {{-- KARTU STATISTIK --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Total Ditugaskan</div>
                    <div class="stat-value">{{ $totalTugas }}</div>
                </div>
                <div class="stat-icon green">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Dalam Perjalanan</div>
                    <div class="stat-value">{{ $sedangDiantar }}</div>
                </div>
                <div class="stat-icon amber">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Terkirim / Selesai</div>
                    <div class="stat-value">{{ $selesai }}</div>
                </div>
                <div class="stat-icon dark">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                </div>
            </div>
        </div>
    </div>

    {{-- TABS PENGIRIMAN --}}
    <div class="card-th" style="padding: 0; overflow: hidden;">

        <div style="padding: 24px 28px 0;">
            <ul class="nav tab-bar" id="kurirTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tugas-tab" data-bs-toggle="tab" data-bs-target="#tugas-pane" type="button" role="tab">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17" cy="17.5" r="1.8"/></svg>
                        Tugas Aktif
                        <span class="badge-count">{{ $pengirimanSaya->filter(fn($p) => !in_array($p->StatusPesanan, ['Pesanan Selesai', 'Selesai']))->count() }}</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tersedia-tab" data-bs-toggle="tab" data-bs-target="#tersedia-pane" type="button" role="tab">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        Siap Dijemput
                        @if($paketTersedia->count() > 0)
                            <span class="badge-count">{{ $paketTersedia->count() }}</span>
                        @endif
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="selesai-tab" data-bs-toggle="tab" data-bs-target="#selesai-pane" type="button" role="tab">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 4 12 14.01 9 11.01"/><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/></svg>
                        Riwayat Selesai
                        <span class="badge-count">{{ $selesai }}</span>
                    </button>
                </li>
            </ul>
        </div>

        <div class="tab-content" style="padding: 24px 28px 28px;">

            {{-- TAB 1: TUGAS SAYA AKTIF --}}
            <div class="tab-pane fade show active" id="tugas-pane" role="tabpanel">
                @php
                    $tugasAktif = $pengirimanSaya->filter(fn($p) => !in_array($p->StatusPesanan, ['Pesanan Selesai', 'Selesai']));
                @endphp

                @forelse($tugasAktif as $item)
                    @php
                        $penawaran = $item->penawaran;
                        $permintaan = $penawaran->permintaan ?? null;
                        $komoditas = $permintaan->komoditas ?? null;
                        $petani = $penawaran->petani ?? null;
                        $pembeli = $permintaan->user ?? null;
                        $lastTracking = $item->tracking->last();
                    @endphp

                    <div class="item-card">
                        {{-- Header: Resi & Status --}}
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="margin-bottom: 18px;">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="resi-badge">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 7v10M11 7v10M15 7v10M19 7v10"/></svg>
                                    {{ $item->no_resi ?? 'Belum terbit' }}
                                </span>
                                <span style="font-size: 13px; color: var(--muted);">
                                    {{ $item->created_at->translatedFormat('d M Y, H:i') }}
                                </span>
                            </div>
                            <span class="status-pill aktif">{{ $item->StatusPesanan }}</span>
                        </div>

                        <div class="row g-3 align-items-center">
                            {{-- Komoditas --}}
                            <div class="col-12 col-md-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="komoditas-thumb">
                                        @if($penawaran->Gambar)
                                            <img src="{{ asset($penawaran->Gambar) }}" alt="">
                                        @else
                                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22c0-7 5-11 12-11 0 7-4 12-11 12" transform="translate(-6 -3) scale(.85)"/><path d="M12 22l6-6" transform="translate(-6 -3) scale(.85)"/></svg>
                                        @endif
                                    </div>
                                    <div>
                                        <div style="font-weight: 800; font-size: 16px; color: var(--ink); margin-bottom: 2px;">{{ $komoditas->namatanaman ?? 'Komoditas Pertanian' }}</div>
                                        <div style="font-size: 14px; color: var(--muted);">{{ number_format($penawaran->JumlahTawar, 0, ',', '.') }} Kg</div>
                                        <div style="font-size: 14px; font-weight: 700; color: var(--green);">Rp {{ number_format($item->pembayaran->TotalBayar ?? ($penawaran->HargaTawar * $penawaran->JumlahTawar), 0, ',', '.') }}</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Rute --}}
                            <div class="col-12 col-md-5">
                                <div class="route-line">
                                    <span class="route-dot origin"></span>
                                    <div>
                                        <strong style="color: var(--ink);">{{ $petani->profile->NamaLengkap ?? $petani->username ?? 'Petani' }}</strong>
                                        <div>{{ $petani->profile->Alamat ?? 'Alamat asal belum diisi' }}</div>
                                    </div>
                                </div>
                                <div class="route-line">
                                    <span class="route-dot dest"></span>
                                    <div>
                                        <strong style="color: var(--ink);">{{ $pembeli->profile->NamaLengkap ?? $pembeli->username ?? 'Pembeli' }}</strong>
                                        <div>{{ $pembeli->profile->Alamat ?? 'Alamat tujuan belum diisi' }}</div>
                                    </div>
                                </div>
                                @if($lastTracking)
                                    <div style="margin-top: 10px; padding: 8px 14px; border-radius: 12px; background: var(--amber-50); color: var(--amber-text); font-size: 13px; font-weight: 600;">
                                        ↳ {{ $lastTracking->status_log }}
                                    </div>
                                @endif
                            </div>

                            {{-- Aksi --}}
                            <div class="col-12 col-md-3 text-md-end">
                                <a href="{{ route('kurir.pengiriman.detail', $item->idPengiriman) }}" class="btn-th btn-th-green" style="width: 100%;">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                                    Kelola & Update
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                        </div>
                        <h6>Tidak ada tugas aktif saat ini</h6>
                        <p>Periksa tab "Siap Dijemput" untuk mengambil tugas baru.</p>
                    </div>
                @endforelse
            </div>

            {{-- TAB 2: PAKET TERSEDIA --}}
            <div class="tab-pane fade" id="tersedia-pane" role="tabpanel">
                @forelse($paketTersedia as $item)
                    @php
                        $penawaran = $item->penawaran;
                        $permintaan = $penawaran->permintaan ?? null;
                        $komoditas = $permintaan->komoditas ?? null;
                        $petani = $penawaran->petani ?? null;
                        $pembeli = $permintaan->user ?? null;
                    @endphp

                    <div class="item-card">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-md-5">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="komoditas-thumb">
                                        @if($item->foto_resi_awal)
                                            <a href="{{ asset('storage/' . $item->foto_resi_awal) }}" target="_blank" title="Lihat foto barang siap kirim">
                                                <img src="{{ asset('storage/' . $item->foto_resi_awal) }}" alt="Foto Barang">
                                            </a>
                                        @elseif(!empty($penawaran->Gambar))
                                            <img src="{{ asset($penawaran->Gambar) }}" alt="">
                                        @else
                                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22c0-7 5-11 12-11 0 7-4 12-11 12" transform="translate(-6 -3) scale(.85)"/><path d="M12 22l6-6" transform="translate(-6 -3) scale(.85)"/></svg>
                                        @endif
                                    </div>
                                    <div>
                                        <div style="font-weight: 800; font-size: 16px; color: var(--ink); margin-bottom: 2px;">{{ $komoditas->namatanaman ?? 'Komoditas' }}</div>
                                        <div style="font-size: 14px; color: var(--muted); margin-bottom: 4px;">{{ number_format($penawaran->JumlahTawar, 0, ',', '.') }} Kg</div>
                                        <div style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; background: var(--amber-50); color: var(--amber-text); font-size: 12px; font-weight: 700;">
                                            <span style="width: 6px; height: 6px; border-radius: 999px; background: var(--amber); display: inline-block;"></span>
                                            Siap Dijemput
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-md-4">
                                <div class="route-line">
                                    <span class="route-dot origin"></span>
                                    <div>
                                        <strong style="color: var(--ink);">{{ $petani->profile->NamaLengkap ?? $petani->username }}</strong>
                                        <div>{{ $petani->profile->alamat_lengkap ?? 'Alamat belum diatur' }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-md-3 text-md-end">
                                <form action="{{ route('kurir.pengiriman.ambil', $item->idPengiriman) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-th btn-th-amber" style="width: 100%;">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/></svg>
                                        Pilih Tugas Ini
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        </div>
                        <h6>Semua paket telah ditugaskan!</h6>
                        <p>Belum ada paket baru dari petani yang menunggu penjemputan.</p>
                    </div>
                @endforelse
            </div>

            {{-- TAB 3: RIWAYAT SELESAI --}}
            <div class="tab-pane fade" id="selesai-pane" role="tabpanel">
                @php
                    $riwayatSelesai = $pengirimanSaya->filter(fn($p) => in_array($p->StatusPesanan, ['Pesanan Selesai', 'Selesai', 'Menunggu Pesanan Diterima']));
                @endphp

                @forelse($riwayatSelesai as $item)
                    @php
                        $penawaran = $item->penawaran;
                        $permintaan = $penawaran->permintaan ?? null;
                        $komoditas = $permintaan->komoditas ?? null;
                    @endphp

                    <div class="item-card finished">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <span class="resi-badge" style="background: var(--bg); border: 1px solid var(--line);">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 7v10M11 7v10M15 7v10M19 7v10"/></svg>
                                    {{ $item->no_resi }}
                                </span>
                                <span style="font-weight: 800; color: var(--ink);">{{ $komoditas->namatanaman ?? 'Komoditas' }}</span>
                                <span style="font-size: 14px; color: var(--muted);">({{ number_format($penawaran->JumlahTawar, 0, ',', '.') }} Kg)</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="status-pill selesai">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                    {{ $item->StatusPesanan }}
                                </span>
                                <a href="{{ route('kurir.pengiriman.detail', $item->idPengiriman) }}" class="btn-th btn-th-outline" style="min-height: 36px; padding: 0 16px; font-size: 14px;">
                                    Lihat Riwayat
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="empty-state">
                        <div class="empty-icon">
                            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        </div>
                        <h6>Belum ada riwayat pengiriman selesai</h6>
                        <p>Riwayat akan muncul setelah Anda menyelesaikan pengiriman.</p>
                    </div>
                @endforelse
            </div>

        </div>
    </div>

</div>
@endsection
