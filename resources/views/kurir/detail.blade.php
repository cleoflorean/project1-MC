@extends('layouts.kurir')
@section('title', 'Kelola Pengiriman - ' . ($pengiriman->no_resi ?? 'Detail'))

@section('content')
@php
    $penawaran = $pengiriman->penawaran;
    $permintaan = $penawaran->permintaan ?? null;
    $komoditas = $permintaan->komoditas ?? null;
    $petani = $penawaran->petani ?? null;
    $profilPetani = $petani->profile ?? null;
    $pembeli = $permintaan->user ?? null;
    $profilPembeli = $pembeli->profile ?? null;
    $trackings = $pengiriman->tracking;
    $isSelesai = in_array($pengiriman->StatusPesanan, ['Pesanan Selesai', 'Selesai']);
@endphp

<div class="wrap" style="padding-top: 32px;">

    {{-- HEADER --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3" style="margin-bottom: 28px;">
        <div class="d-flex align-items-center gap-3">
            <a href="{{ route('kurir.dashboard') }}" class="btn-th btn-th-outline" style="min-height: 42px; width: 42px; padding: 0; border-radius: 14px;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
            </a>
            <div>
                <h4 style="margin: 0; font-weight: 800; letter-spacing: -.02em; color: var(--ink);">Kelola Paket & Logistik</h4>
                <div class="d-flex align-items-center gap-2 mt-1 flex-wrap">
                    <span class="resi-badge">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M7 7v10M11 7v10M15 7v10M19 7v10"/></svg>
                        Resi: {{ $pengiriman->no_resi ?? 'Belum Terbit' }}
                    </span>
                    <button type="button" onclick="copyResi('{{ $pengiriman->no_resi }}')" style="background: none; border: none; cursor: pointer; font-size: 13px; color: var(--muted); font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        Salin
                    </button>
                </div>
            </div>
        </div>

        <span class="status-pill {{ $isSelesai ? 'selesai' : 'aktif' }}">
            {{ $isSelesai ? '✓' : '●' }} {{ $pengiriman->StatusPesanan }}
        </span>
    </div>

    <div class="row g-4">

        {{-- KOLOM KIRI --}}
        <div class="col-12 col-lg-7">

            {{-- Panel Aksi Kurir --}}
            @if(!$isSelesai)
            <div style="background: var(--ink); border-radius: var(--card-radius); padding: 28px; margin-bottom: 20px;">
                <h5 style="margin: 0 0 18px; font-weight: 800; color: #fff; font-size: 18px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -3px; margin-right: 8px;"><polygon points="3 11 22 2 13 21 11 13 3 11"/></svg>
                    Perbarui Perjalanan Paket
                </h5>

                @if($pengiriman->StatusPesanan === 'Kurir Ditugaskan')
                    <p style="margin: 0 0 16px; font-size: 14px; color: #b8c4bb;">
                        Silakan menuju alamat petani untuk menjemput barang. Jika barang sudah Anda terima, klik tombol di bawah untuk memulai pengiriman.
                    </p>
                    <button type="button" class="btn-th btn-th-amber" data-bs-toggle="modal" data-bs-target="#modalJemput" style="width: 100%; min-height: 60px; border-radius: 18px; font-size: 16px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>
                        Barang Sudah Diambil (Mulai Kirim)
                    </button>
                @else
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <button type="button" class="btn-th btn-th-outline" data-bs-toggle="modal" data-bs-target="#modalDropPoint" style="width: 100%; min-height: 80px; flex-direction: column; gap: 4px; border-color: rgba(255,255,255,.18); color: #fff; background: rgba(255,255,255,.06); border-radius: 18px;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="var(--amber)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h18v18H3z"/><path d="M3 9h18M9 21V9"/></svg>
                                <span style="font-size: 15px;">Check-in Drop Point</span>
                                <small style="font-weight: 400; color: #b8c4bb; font-size: 12px;">Singgah di transit/gudang</small>
                            </button>
                        </div>
                        <div class="col-12 col-sm-6">
                            <button type="button" class="btn-th btn-th-amber" data-bs-toggle="modal" data-bs-target="#modalSelesai" style="width: 100%; min-height: 80px; flex-direction: column; gap: 4px; border-radius: 18px;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                                <span style="font-size: 15px;">Serah Terima ke Pembeli</span>
                                <small style="font-weight: 400; color: var(--ink); opacity:.6; font-size: 12px;">Upload foto bukti paket diterima</small>
                            </button>
                        </div>
                    </div>
                @endif
            </div>
            @endif

            {{-- Timeline --}}
            <div class="card-th">
                <div class="d-flex align-items-center justify-content-between" style="margin-bottom: 24px; padding-bottom: 16px; border-bottom: 1px solid var(--line);">
                    <h5 style="margin: 0; font-weight: 800; color: var(--ink); font-size: 18px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -3px; margin-right: 8px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        Riwayat Pelacakan
                    </h5>
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; background: var(--bg); color: var(--muted); border: 1px solid var(--line);">
                        {{ $trackings->count() }} Checkpoint
                    </span>
                </div>

                <div style="padding-left: 4px;">
                    @forelse($trackings as $index => $track)
                        <div class="timeline-step">
                            <div class="timeline-dot {{ $index === $trackings->count() - 1 ? 'active' : '' }}"></div>
                            <div>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-1" style="margin-bottom: 4px;">
                                    <strong style="font-size: 15px; color: var(--ink);">{{ $track->status_log }}</strong>
                                    <span style="font-size: 13px; color: var(--muted);">
                                        {{ \Carbon\Carbon::parse($track->waktu_scan)->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                </div>

                                @if($track->dropPoint)
                                    <div style="font-size: 14px; color: var(--muted); margin-bottom: 4px;">
                                        📍 {{ $track->dropPoint->nama_titik }} ({{ $track->dropPoint->kota }})
                                    </div>
                                @endif

                                @if($track->catatan)
                                    <p style="margin: 4px 0 8px; font-size: 14px; font-style: italic; color: var(--muted);">"{{ $track->catatan }}"</p>
                                @endif

                                @if($track->foto_bukti)
                                    <a href="{{ asset('storage/' . $track->foto_bukti) }}" target="_blank" style="display: inline-flex; align-items: center; gap: 10px; padding: 8px 14px; border-radius: 14px; background: var(--bg); border: 1px solid var(--line); margin-top: 6px;">
                                        <img src="{{ asset('storage/' . $track->foto_bukti) }}" style="width: 44px; height: 44px; object-fit: cover; border-radius: 10px;">
                                        <span style="font-size: 14px; font-weight: 600; color: var(--green);">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -2px; margin-right: 4px;"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.35-4.35"/></svg>
                                            Lihat Foto
                                        </span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="empty-state" style="padding: 32px 0;">
                            <div class="empty-icon" style="width: 56px; height: 56px;">
                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            </div>
                            <h6>Belum ada riwayat tracking</h6>
                            <p>Log akan muncul saat ada pembaruan.</p>
                        </div>
                    @endforelse
                </div>
            </div>

        </div>

        {{-- KOLOM KANAN --}}
        <div class="col-12 col-lg-5">

            {{-- Komoditas --}}
            <div class="card-th card-th-sm" style="margin-bottom: 16px;">
                <div style="font-weight: 700; font-size: 14px; color: var(--muted); margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid var(--line);">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -3px; margin-right: 6px;"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                    Komoditas yang Diantar
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="komoditas-thumb">
                        @if($penawaran->Gambar)
                            <img src="{{ asset($penawaran->Gambar) }}" alt="">
                        @else
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="var(--green)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22c0-7 5-11 12-11 0 7-4 12-11 12" transform="translate(-6 -3) scale(.85)"/></svg>
                        @endif
                    </div>
                    <div>
                        <div style="font-weight: 800; font-size: 16px; color: var(--ink); margin-bottom: 2px;">{{ $komoditas->namatanaman ?? 'Komoditas Pertanian' }}</div>
                        <div style="font-size: 14px; color: var(--muted);">Volume: <strong>{{ number_format($penawaran->JumlahTawar, 0, ',', '.') }} Kg</strong></div>
                        <div style="font-size: 14px; font-weight: 700; color: var(--green);">Total: Rp {{ number_format($pengiriman->pembayaran->TotalBayar ?? 0, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>

            {{-- Alamat Petani --}}
            <div class="card-th card-th-sm" style="margin-bottom: 16px;">
                <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid var(--line);">
                    <span style="font-weight: 700; font-size: 14px; color: var(--muted);">
                        <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: var(--amber); margin-right: 6px; vertical-align: -1px;"></span>
                        Alamat Penjemputan (Petani)
                    </span>
                    @if(!empty($profilPetani->NoWhatsApp))
                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $profilPetani->NoWhatsApp)) }}" target="_blank" class="btn-th btn-th-outline" style="min-height: 32px; padding: 0 12px; font-size: 13px; border-radius: 10px;">
                            💬 Hubungi
                        </a>
                    @endif
                </div>
                <div style="font-weight: 700; color: var(--ink); margin-bottom: 2px;">{{ $profilPetani->NamaLengkap ?? $petani->username ?? 'Petani' }}</div>
                <div style="font-size: 14px; color: var(--muted); margin-bottom: 4px;">📞 {{ $profilPetani->NoWhatsApp ?? '-' }}</div>
                <p style="font-size: 14px; color: var(--muted); margin: 0; line-height: 1.5;">{{ $profilPetani?->alamat_lengkap ?: 'Alamat petani belum dilengkapi.' }}</p>
            </div>

            {{-- Alamat Pembeli --}}
            <div class="card-th card-th-sm" style="margin-bottom: 16px;">
                <div class="d-flex justify-content-between align-items-center" style="margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid var(--line);">
                    <span style="font-weight: 700; font-size: 14px; color: var(--muted);">
                        <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: var(--green); margin-right: 6px; vertical-align: -1px;"></span>
                        Alamat Tujuan (Pembeli)
                    </span>
                    @if(!empty($profilPembeli->NoWhatsApp))
                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $profilPembeli->NoWhatsApp)) }}" target="_blank" class="btn-th btn-th-outline" style="min-height: 32px; padding: 0 12px; font-size: 13px; border-radius: 10px;">
                            💬 Hubungi
                        </a>
                    @endif
                </div>
                <div style="font-weight: 700; color: var(--ink); margin-bottom: 2px;">{{ $profilPembeli->NamaLengkap ?? $pembeli->username ?? 'Pembeli' }}</div>
                <div style="font-size: 14px; color: var(--muted); margin-bottom: 4px;">📞 {{ $profilPembeli->NoWhatsApp ?? '-' }}</div>
                <p style="font-size: 14px; color: var(--muted); margin: 0; line-height: 1.5;">{{ $profilPembeli?->alamat_lengkap ?: 'Alamat pembeli belum diatur.' }}</p>
            </div>

            {{-- Link Lacak Publik --}}
            <div class="card-th card-th-sm card-th-bg">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div style="font-weight: 700; font-size: 14px; color: var(--ink);">Tautan Lacak Publik</div>
                        <div style="font-size: 13px; color: var(--muted);">Dapat dibagikan ke penerima</div>
                    </div>
                    <a href="{{ route('lacak.resi', ['resi' => $pengiriman->no_resi]) }}" target="_blank" class="btn-th btn-th-green" style="min-height: 38px; padding: 0 18px; font-size: 14px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        Buka
                    </a>
                </div>
            </div>

        </div>

    </div>

</div>

{{-- MODAL CHECK-IN DROP POINT --}}
<div class="modal fade" id="modalDropPoint" tabindex="-1" aria-labelledby="modalDropPointLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('kurir.pengiriman.checkin', $pengiriman->idPengiriman) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalDropPointLabel">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -4px; margin-right: 8px;"><path d="M3 3h18v18H3z"/><path d="M3 9h18M9 21V9"/></svg>
                        Check-in di Drop Point Transit
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 700; color: var(--ink);">Pilih Drop Point / Gudang Transit <span style="color: #dc2626;">*</span></label>
                        <select name="drop_point_id" class="form-select" style="border-radius: 14px; padding: 12px 16px; border-color: var(--line);" required>
                            <option value="">-- Pilih Titik Singgah --</option>
                            @foreach($dropPoints as $dp)
                                <option value="{{ $dp->id }}">{{ $dp->nama_titik }} ({{ $dp->kota }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 700; color: var(--ink);">Unggah Foto Resi / Kondisi Paket <small style="font-weight: 400; color: var(--muted);">(Opsional)</small></label>
                        <input type="file" name="foto_bukti" class="form-control" accept="image/png,image/jpeg,image/jpg" style="border-radius: 14px; padding: 10px 16px; border-color: var(--line);">
                        <div style="font-size: 13px; color: var(--muted); margin-top: 6px;">Maksimal 3MB. Format JPG, JPEG, PNG.</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" style="font-weight: 700; color: var(--ink);">Catatan Kurir <small style="font-weight: 400; color: var(--muted);">(Opsional)</small></label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Paket tiba di gudang transit..." style="border-radius: 14px; padding: 12px 16px; border-color: var(--line);"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-th btn-th-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-th btn-th-green">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        Simpan Check-in
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL SERAH TERIMA --}}
<div class="modal fade" id="modalSelesai" tabindex="-1" aria-labelledby="modalSelesaiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('kurir.pengiriman.selesai', $pengiriman->idPengiriman) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalSelesaiLabel">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -4px; margin-right: 8px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        Serah Terima ke Penerima
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div style="padding: 12px 16px; border-radius: 14px; background: var(--amber-50); color: var(--amber-text); font-size: 14px; font-weight: 500; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink: 0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        Pastikan penerima telah mengecek kondisi barang sebelum menyelesaikan pengantaran.
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 700; color: var(--ink);">Unggah Foto Bukti Penyerahan <span style="color: #dc2626;">*</span></label>
                        <input type="file" name="foto_bukti" class="form-control" accept="image/png,image/jpeg,image/jpg" required style="border-radius: 14px; padding: 10px 16px; border-color: var(--line);">
                        <div style="font-size: 13px; color: var(--muted); margin-top: 6px;">Wajib unggah foto saat paket diserahkan ke penerima.</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" style="font-weight: 700; color: var(--ink);">Catatan Serah Terima</label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Diterima langsung oleh penerima. Kondisi baik." style="border-radius: 14px; padding: 12px 16px; border-color: var(--line);"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-th btn-th-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-th btn-th-green">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/><path d="M22 4L12 14.01"/></svg>
                        Selesaikan Pengantaran
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL KONFIRMASI BARANG SUDAH DIAMBIL --}}
<div class="modal fade" id="modalJemput" tabindex="-1" aria-labelledby="modalJemputLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('kurir.pengiriman.jemput', $pengiriman->idPengiriman) }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalJemputLabel">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: -4px; margin-right: 8px;"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        Konfirmasi Pengambilan Barang
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div style="padding: 12px 16px; border-radius: 14px; background: var(--amber-50); color: var(--amber-text); font-size: 14px; font-weight: 500; margin-bottom: 20px;">
                        Setelah dikonfirmasi, status pesanan akan berubah menjadi <strong>Dikirim</strong>.
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-weight: 700; color: var(--ink);">Foto Kondisi Paket saat Diambil <small style="font-weight: 400; color: var(--muted);">(Opsional)</small></label>
                        <input type="file" name="foto_bukti" class="form-control" accept="image/png,image/jpeg,image/jpg" style="border-radius: 14px; padding: 10px 16px; border-color: var(--line);">
                        <div style="font-size: 13px; color: var(--muted); margin-top: 6px;">Maksimal 3MB. Format JPG, JPEG, PNG.</div>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" style="font-weight: 700; color: var(--ink);">Catatan Pengambilan <small style="font-weight: 400; color: var(--muted);">(Opsional)</small></label>
                        <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Barang sudah diterima dari petani dalam kondisi segar dan lengkap." style="border-radius: 14px; padding: 12px 16px; border-color: var(--line);"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-th btn-th-outline" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-th btn-th-green">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                        Barang Diambil & Mulai Kirim
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function copyResi(resi) {
        if (!resi) return;
        navigator.clipboard.writeText(resi).then(() => {
            alert('Nomor Resi ' + resi + ' berhasil disalin ke clipboard!');
        });
    }
</script>
@endpush
@endsection
