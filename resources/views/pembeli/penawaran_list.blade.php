@extends('layouts.app22')
@section('title', 'Evaluasi Penawaran Masuk')

@section('content')
<div class="th-container th-page">

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show th-alert" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if (session('info'))
        <div class="alert alert-info alert-dismissible fade show th-alert" role="status">
            <i class="fas fa-info-circle me-2"></i>{{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- HEADER -->
    <header class="th-page-header">
        <div>
            <h1 class="th-heading th-page-title">Evaluasi Penawaran Masuk</h1>
            <p class="th-page-sub d-flex flex-wrap align-items-center gap-2 mt-2">
                <span>Permintaan:</span>
                <span class="th-chip th-chip-green">{{ $permintaan->komoditas->namatanaman ?? 'Tanaman Terhapus' }}</span>
            </p>
        </div>
        <div>
            <a href="javascript:history.back()" class="th-btn th-btn-outline">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </header>

    <!-- RINGKASAN KEBUTUHAN -->
    <div class="th-spec-strip">
        <strong>Kebutuhan Anda</strong>
        <span style="color: var(--th-muted);">Volume: <strong class="text-dark">{{ number_format($permintaan->JumlahDibutuhkan, 0, ',', '.') }} kg</strong></span>
        <span style="color: var(--th-muted);">Harga maks: <strong style="color: var(--th-green);">Rp {{ number_format($permintaan->HargaMaksimal, 0, ',', '.') }}/kg</strong></span>
        <span style="color: var(--th-muted);">Batas akhir: <strong class="text-dark">{{ \Carbon\Carbon::parse($permintaan->BatasTanggal)->format('d M Y') }}</strong></span>
    </div>

    <!-- ALERT SUCCESS -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show th-alert" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div>
        {{-- Loop semua data penawaran --}}
        @forelse($penawarans as $tawar)

            {{-- CEK STATUS PEMBAYARAN SECARA REALTIME --}}
            @php
                $pembayaran = $tawar->pembayaran;
                $statusPembayaran = strtolower(trim((string) ($pembayaran?->StatusPembayaran ?? '')));
                $statusMidtrans = strtolower(trim((string) ($pembayaran?->transaction_status ?? '')));
                $sudahBayar = in_array($statusPembayaran, ['sudah dibayar', 'lunas', 'dana diterima', 'dana dicairkan'], true)
                    || $statusMidtrans === 'settlement'
                    || ($statusMidtrans === 'capture' && $statusPembayaran === 'sudah dibayar');
                $menungguVerifikasi = $statusPembayaran === 'menunggu verifikasi admin';
                $deadlineMs = $pembayaran?->WaktuKedaluarsa
                    ? \Illuminate\Support\Carbon::parse($pembayaran->WaktuKedaluarsa)->getTimestamp() * 1000
                    : null;
                $serverNowMs = now()->getTimestamp() * 1000;
                $waktuHabis = $pembayaran
                    && !$sudahBayar
                    && ($statusPembayaran === 'kedaluwarsa' || ($deadlineMs && $deadlineMs <= $serverNowMs));
            @endphp

            <div class="th-eval-card">

                <!-- BAGIAN ATAS KARTU (PROFIL & STATUS) -->
                <div class="th-eval-head">
                    <div class="d-flex align-items-center gap-3">
                        {{-- FOTO PROFIL PETANI --}}
                        <div class="th-eval-avatar">
                            @if(!empty($tawar->petani->profile->FotoProfil))
                                <img src="{{ asset($tawar->petani->profile->FotoProfil) }}" alt="Foto Petani">
                            @else
                                <i class="far fa-user"></i>
                            @endif
                        </div>

                        <div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <h4 class="th-heading m-0" style="font-size: 1.15rem;">
                                    {{ $tawar->petani->username ?? 'Nama Tidak Diketahui' }}
                                </h4>

                                @if(isset($tawar->petani))
                                    <a href="{{ route('pembeli.petani.show', $tawar->petani->id) }}" class="th-chip th-chip-green text-decoration-none">
                                        <i class="fas fa-store"></i> Info Petani
                                    </a>
                                @endif
                            </div>

                            <div class="d-flex align-items-center gap-2 mt-1" style="font-size: 0.85rem; color: var(--th-muted);">
                                <i class="fas fa-map-marker-alt text-danger"></i>
                                <span>{{ $tawar->petani->profile->alamat_lengkap ?? 'Alamat belum diatur' }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- BADGE STATUS -->
                    <div>
                        @if($tawar->Status === 'Hangus' || $statusPembayaran === 'kedaluwarsa')
                            <span class="th-chip th-chip-danger"><i class="fas fa-hourglass-end"></i> Tagihan Kedaluwarsa</span>
                        @elseif($waktuHabis)
                            <span class="th-chip th-chip-danger"><i class="fas fa-hourglass-end"></i> Waktu Pembayaran Habis</span>
                        @elseif($tawar->Status === 'Pending')
                            <span class="th-chip th-chip-amber">
                                <i class="fas fa-circle" style="font-size: 0.45rem;"></i> Menunggu keputusan
                            </span>
                        @elseif($tawar->Status === 'Setuju' && $sudahBayar)
                            <span class="th-chip th-chip-blue offer-payment-status">
                                <i class="fas fa-check"></i> Sudah Dibayar
                            </span>
                        @elseif($menungguVerifikasi)
                            <span class="th-chip th-chip-amber offer-payment-status"><i class="fas fa-clock"></i> Menunggu Verifikasi</span>
                        @elseif($tawar->Status === 'Setuju')
                            <span class="th-chip th-chip-green offer-payment-status">
                                <i class="fas fa-check"></i> Disetujui
                            </span>
                        @else
                            <span class="th-chip th-chip-danger">
                                <i class="fas fa-times"></i> Ditolak
                            </span>
                        @endif
                    </div>
                </div>

                <!-- BAGIAN TENGAH (DETAIL HARGA & VOLUME) -->
                <div class="th-eval-body">
                    <div>
                        <span class="th-kicker">Harga Penawaran</span>
                        <div class="th-num" style="font-size: 1.65rem; color: var(--th-green);">
                            Rp {{ number_format($tawar->HargaTawar, 0, ',', '.') }}<span class="th-offer-unit">/kg</span>
                        </div>
                    </div>

                    <div>
                        <span class="th-kicker">Volume Ketersediaan</span>
                        <div class="th-num" style="font-size: 1.3rem;">
                            {{ number_format($tawar->JumlahTawar, 0, ',', '.') }} kg
                        </div>
                    </div>

                    {{-- Kondisi Barang --}}
                    <div>
                        <span class="th-kicker">Kondisi Barang</span>
                        @if(!empty($tawar->Gambar))
                            <a href="{{ route('pembeli.penawaran.foto', $tawar->idTawar) }}" class="th-btn th-btn-sm th-btn-outline">
                                <i class="far fa-eye"></i> Lihat Detail
                            </a>
                        @else
                            <span class="text-muted fst-italic" style="font-size: 0.9rem;">Tidak ada foto</span>
                        @endif
                    </div>
                </div>

                {{-- TOMBOL TERIMA/TOLAK HANYA MUNCUL JIKA STATUS PENDING --}}
                @if($tawar->Status === 'Pending')
                    <div class="th-eval-foot">
                        <span style="font-size: 0.88rem; color: var(--th-muted);">
                            Setujui jika sesuai kebutuhan, atau tolak jika tidak cocok.
                        </span>
                        <div class="d-flex flex-wrap gap-2">
                            <form action="{{ route('pembeli.penawaran.update-status', $tawar->idTawar) }}" method="POST" class="m-0">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="Tidak Setuju">
                                <button type="submit" class="th-btn th-btn-outline">
                                    Tolak
                                </button>
                            </form>

                            <form action="{{ route('pembeli.penawaran.update-status', $tawar->idTawar) }}" method="POST" class="m-0">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="Setuju">
                                <button type="submit" class="th-btn th-btn-primary">
                                    Setujui Penawaran
                                </button>
                            </form>
                        </div>
                    </div>
                @endif

                <!-- AREA BAWAH (CALL TO ACTION SETUJU) -->
                @if($tawar->Status === 'Setuju')
                    <div class="th-eval-foot {{ $sudahBayar ? 'is-paid' : '' }}">
                        @if($sudahBayar)
                            <div class="d-flex align-items-center gap-2" style="font-size: 0.9rem; color: var(--th-text);">
                                <i class="fas fa-check-circle" style="color: var(--th-green); font-size: 1.15rem;"></i>
                                <span>Pembayaran sudah diterima. Silakan cek perkembangan status pesanan Anda di halaman <strong>Riwayat Transaksi</strong>.</span>
                            </div>
                            <a href="{{ route('pembeli.riwayat') }}" class="th-btn th-btn-primary">
                                Lihat Riwayat Transaksi <i class="fas fa-arrow-right"></i>
                            </a>
                        @elseif($menungguVerifikasi)
                            <div class="d-flex align-items-center gap-2" style="font-size: .9rem; color: var(--th-muted);">
                                <i class="fas fa-clock"></i><span>Bukti pembayaran sedang menunggu verifikasi Admin.</span>
                            </div>
                            <a href="{{ route('pembeli.riwayat') }}" class="th-btn th-btn-primary">Lihat Status Pembayaran</a>
                        @elseif($tawar->Status === 'Hangus' || $waktuHabis)
                            <div class="d-flex align-items-center gap-2" style="font-size: .9rem; color: #b91c1c;">
                                <i class="fas fa-hourglass-end"></i><span>Waktu pembayaran habis. Sistem sedang memastikan status tagihan.</span>
                            </div>
                        @elseif($pembayaran && !$waktuHabis)
                            <div class="d-flex align-items-center gap-2" style="font-size: 0.9rem; color: var(--th-muted);">
                                <i class="fas fa-info-circle"></i>
                                <span>Silakan lanjutkan pembayaran untuk penawaran ini.</span>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @php
                                    $noWa = $tawar->petani->profile->NoWhatsApp ?? null;
                                    if($noWa && substr($noWa, 0, 1) == '0') {
                                        $noWa = '62' . substr($noWa, 1);
                                    }
                                    $pesanWa = "Halo, saya pembeli komoditas " . ($tawar->permintaan->komoditas->namatanaman ?? 'tanaman ini') . ". Penawaran Anda telah saya setujui. Mari berdiskusi mengenai teknis pengiriman.";
                                @endphp

                                @if($noWa)
                                    <a href="https://wa.me/{{ $noWa }}?text={{ urlencode($pesanWa) }}" target="_blank" class="th-btn th-btn-outline-green">
                                        <i class="fab fa-whatsapp"></i> Chat Petani
                                    </a>
                                @endif

                                @if($pembayaran->WaktuKedaluarsa)
                                    <div class="small text-muted w-100">Sisa waktu pembayaran: <strong class="payment-countdown" data-deadline-ms="{{ $deadlineMs }}" data-server-now-ms="{{ $serverNowMs }}">00:00:00</strong></div>
                                    <span class="payment-expired-label small text-danger w-100" hidden>Waktu habis; status tagihan sedang diperbarui.</span>
                                @else
                                    <div class="small text-muted w-100">Batas pembayaran satu jam dimulai sejak penawaran disetujui.</div>
                                @endif
                                <form method="POST" action="{{ route('pembayaran.start', $tawar->idTawar) }}" class="m-0 payment-continue">
                                    @csrf
                                    <button type="submit" class="th-btn th-btn-primary">
                                        <i class="fas fa-wallet"></i> Lanjutkan Pembayaran
                                    </button>
                                </form>
                            </div>
                        @else
                            <div class="small text-muted">Tagihan pembayaran belum tersedia. Muat ulang halaman atau buka kembali detail penawaran.</div>
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <!-- EMPTY STATE -->
            <div class="th-empty">
                <i class="fas fa-box-open text-muted mb-3" style="font-size: 3rem;"></i>
                <h3 class="th-heading mb-2" style="font-size: 1.3rem;">Belum Ada Penawaran</h3>
                <p class="mb-0" style="color: var(--th-muted); font-size: 0.95rem;">Mitra petani belum mengirimkan penawaran harga untuk komoditas ini. Harap tunggu beberapa saat lagi.</p>
            </div>
        @endforelse
    </div>
</div>
<script>
    document.querySelectorAll('.payment-countdown').forEach(function (countdown) {
        const navigation = performance.getEntriesByType('navigation')[0];
        const elapsedBeforeScript = navigation ? Math.max(0, performance.now() - navigation.responseStart) : 0;
        const remainingAtRender = Number(countdown.dataset.deadlineMs) - Number(countdown.dataset.serverNowMs) - elapsedBeforeScript;
        const startedAt = performance.now();
        const card = countdown.closest('.th-eval-card');
        const continueLink = card?.querySelector('.payment-continue');
        const expiredLabel = card?.querySelector('.payment-expired-label');
        let timer = null;

        function tick() {
            const remaining = Math.max(0, remainingAtRender - (performance.now() - startedAt));
            const seconds = Math.floor(remaining / 1000);
            const hours = Math.floor(seconds / 3600);
            const minutes = Math.floor((seconds % 3600) / 60);
            const rest = seconds % 60;
            countdown.textContent = [hours, minutes, rest].map(value => String(value).padStart(2, '0')).join(':');
            if (remaining <= 0) {
                if (timer) clearInterval(timer);
                if (continueLink) continueLink.hidden = true;
                if (expiredLabel) expiredLabel.hidden = false;
                const statusBadge = card?.querySelector('.offer-payment-status');
                if (statusBadge) {
                    statusBadge.className = 'th-chip th-chip-danger offer-payment-status';
                    statusBadge.textContent = 'Waktu pembayaran habis';
                }
            }
        }

        tick();
        if (remainingAtRender > 0) timer = setInterval(tick, 1000);
    });
</script>
@endsection
