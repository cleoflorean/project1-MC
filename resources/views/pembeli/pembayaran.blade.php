
@extends('layouts.app22')

@section('title', 'Pembayaran')

@section('content')
@php
    $statusPembayaran = strtolower(trim($pembayaran->StatusPembayaran ?? ''));

    $isSudahBayar = in_array($statusPembayaran, [
        'sudah dibayar',
        'lunas',
        'dana diterima',
        'dana dicairkan'
    ], true) || $paymentState === 'paid';

    $snapBaseUrl = config('midtrans.is_production')
        ? 'https://app.midtrans.com'
        : 'https://app.sandbox.midtrans.com';

    $snapRedirectUrl = $pembayaran->snap_token
        ? $snapBaseUrl . '/snap/v4/redirection/' . $pembayaran->snap_token
        : null;
@endphp

<div class="container" style="padding:50px 20px; max-width:500px; margin:0 auto; font-family:-apple-system,BlinkMacSystemFont,'Inter',sans-serif; color:#1f2937;">

    <div style="background:#fff; border-radius:24px; box-shadow:0 25px 50px -12px rgba(6,78,59,.08); overflow:hidden; border:1px solid #f3f4f6;">

        {{-- HEADER --}}
        <div style="background:linear-gradient(135deg,#064e3b 0%,#022c22 100%); padding:45px 40px; text-align:center; color:#fff;">
            <p style="margin:0 0 6px; font-size:.75rem; font-weight:600; color:#a7f3d0; letter-spacing:1.5px; text-transform:uppercase;">
                Total Tagihan Pembayaran
            </p>
            <h2 style="margin:0; font-size:2.5rem; font-weight:800; color:#fff;">
                Rp{{ number_format($pembayaran->TotalBayar, 0, ',', '.') }}
            </h2>
        </div>

        {{-- STATUS DAN COUNTDOWN --}}
        @if($paymentState === 'active')
            <div style="padding:16px 24px 0; text-align:center;">
                <div style="font-size:.82rem; color:#6b7280;">
                    Selesaikan pembayaran sebelum batas waktu
                </div>

                <div id="payment-countdown"
                    data-deadline-ms="{{ \Illuminate\Support\Carbon::parse($pembayaran->WaktuKedaluarsa)->getTimestamp() * 1000 }}"
                    data-server-now-ms="{{ now()->getTimestamp() * 1000 }}"
                    style="font-size:1.5rem; color:#064e3b; font-weight:800; letter-spacing:2px;">
                    00:00:00
                </div>

                <div id="payment-expired-message"
                    style="display:none; margin-top:8px; color:#b91c1c; font-size:.85rem;">
                    Waktu pembayaran habis. Sistem sedang memverifikasi status transaksi.
                </div>
            </div>
        @elseif($paymentState === 'expired')
            <div class="alert alert-danger rounded-0 mb-0 text-center">
                Tagihan telah kedaluwarsa. Silakan pilih penawaran lain.
            </div>
        @elseif($paymentState === 'verifying')
            <div class="alert alert-warning rounded-0 mb-0 text-center">
                Waktu pembayaran habis. Status Midtrans belum dapat diverifikasi.
            </div>
        @elseif($paymentState === 'pending')
            <div class="alert alert-warning rounded-0 mb-0 text-center">
                Pembayaran Anda sedang menunggu verifikasi Admin.
            </div>
        @endif

        {{-- KONTEN UTAMA --}}
        <div style="padding:40px;">

            {{-- RINCIAN TRANSAKSI --}}
            <div style="margin-bottom:35px;">
                <p style="margin:0 0 16px; font-size:.85rem; font-weight:700; color:#064e3b; letter-spacing:.5px; text-transform:uppercase;">
                    Rincian Transaksi
                </p>

                <div style="display:flex; flex-direction:column; gap:14px; font-size:.95rem;">

                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f3f4f6; padding-bottom:10px;">
                        <span style="color:#6b7280;">No Pesanan</span>
                        <span style="font-weight:700; color:#111827;">
                            {{ $pembayaran->no_pesanan ?? '-' }}
                        </span>
                    </div>

                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f3f4f6; padding-bottom:10px;">
                        <span style="color:#6b7280;">Nama Tanaman</span>
                        <span style="font-weight:600; color:#111827;">
                            {{ $pembayaran->penawaran->permintaan->komoditas->namatanaman ?? 'Tanaman Terhapus' }}
                        </span>
                    </div>

                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f3f4f6; padding-bottom:10px;">
                        <span style="color:#6b7280;">Komoditas</span>
                        <span style="font-weight:600; color:#111827;">
                            {{ $pembayaran->penawaran->permintaan->komoditas->komoditas ?? 'Kategori Terhapus' }}
                        </span>
                    </div>

                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f3f4f6; padding-bottom:10px;">
                        <span style="color:#6b7280;">Harga Satuan</span>
                        <span style="font-weight:600; color:#059669;">
                            Rp{{ number_format($pembayaran->penawaran->HargaTawar, 0, ',', '.') }}
                            <small style="color:#9ca3af; font-weight:400;">/kg</small>
                        </span>
                    </div>

                    <div style="display:flex; justify-content:space-between; border-bottom:1px solid #f3f4f6; padding-bottom:10px;">
                        <span style="color:#6b7280;">Volume Order</span>
                        <span style="font-weight:600; color:#111827;">
                            {{ number_format($pembayaran->penawaran->JumlahTawar, 0, ',', '.') }} Kg
                        </span>
                    </div>

                    <div style="display:flex; justify-content:space-between; padding-bottom:4px;">
                        <span style="color:#6b7280;">Mitra Petani</span>
                        <span style="font-weight:600; color:#111827;">
                            {{ $pembayaran->penawaran->petani->profile->NamaLengkap ?? $pembayaran->penawaran->petani->username }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- RINCIAN BIAYA --}}
            <div style="margin-bottom:35px;">
                <p style="margin:0 0 16px; font-size:.85rem; font-weight:700; color:#064e3b; letter-spacing:.5px; text-transform:uppercase;">
                    Rincian Biaya Pembayaran
                </p>

                <div style="background:#f9fafb; border:1px solid #f3f4f6; border-radius:14px; padding:18px;">

                    <div style="display:flex; justify-content:space-between; margin-bottom:14px; font-size:.9rem;">
                        <span style="color:#6b7280;">Total Harga Barang</span>
                        <span style="font-weight:600;">
                            Rp{{ number_format($pembayaran->TotalHargaBarang, 0, ',', '.') }}
                        </span>
                    </div>

                    <div style="display:flex; justify-content:space-between; margin-bottom:14px; font-size:.9rem;">
                        <span style="color:#6b7280;">Biaya Layanan (2%)</span>
                        <span style="font-weight:600;">
                            Rp{{ number_format($pembayaran->BiayaLayanan, 0, ',', '.') }}
                        </span>
                    </div>

                    <div style="display:flex; justify-content:space-between; margin-bottom:14px; font-size:.9rem;">
                        <span style="color:#6b7280;">Biaya Kurir</span>
                        <span style="font-weight:600;">
                            Rp{{ number_format($pembayaran->BiayaKurir, 0, ',', '.') }}
                        </span>
                    </div>

                    <div style="border-top:1px dashed #d1d5db; padding-top:14px; display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-weight:700; color:#064e3b;">Total Pembayaran</span>
                        <span style="font-size:1.1rem; font-weight:800; color:#064e3b;">
                            Rp{{ number_format($pembayaran->TotalBayar, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- METODE PEMBAYARAN --}}
            <div style="margin-bottom:30px;">
                <p style="margin:0 0 16px; font-size:.85rem; font-weight:700; color:#064e3b; letter-spacing:.5px; text-transform:uppercase;">
                    Metode Pembayaran
                </p>

                <div style="background:#f0fdf4; border:1px solid #dcfce7; border-radius:16px; padding:20px;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="color:#059669; font-size:1.3rem; background:#fff; width:44px; height:44px; border-radius:12px; display:flex; align-items:center; justify-content:center;">
                            <i class="fas fa-shield-alt"></i>
                        </div>

                        <div>
                            <p style="margin:0; font-weight:700; color:#111827;">
                                Pembayaran Aman dengan Midtrans
                            </p>
                            <p style="margin:4px 0 0; font-size:.8rem; color:#6b7280;">
                                Pilih metode pembayaran melalui halaman checkout.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TOMBOL PEMBAYARAN --}}
            @if($isSudahBayar)

                <div style="display:flex; gap:12px; align-items:center;">
                    <button type="button" disabled
                        style="flex:2; padding:16px; background:#16a34a; color:white; border:0; border-radius:12px; font-weight:600;">
                        ✓ Sudah Dibayar
                    </button>

                    <a href="{{ route('pembeli.riwayat') }}"
                        style="flex:1; padding:16px; background:#f3f4f6; color:#111827; text-align:center; border-radius:12px; font-weight:600; text-decoration:none;">
                        Riwayat
                    </a>
                </div>

            @elseif(in_array($paymentState, ['expired', 'verifying']))

                <a href="{{ route('permintaan.penawaran', $pembayaran->penawaran->idMinta) }}"
                    class="btn btn-outline-secondary w-100">
                    Kembali ke Daftar Penawaran
                </a>

            @elseif($paymentState === 'pending')

                <div class="alert alert-warning text-center">
                    Pembayaran sedang menunggu verifikasi Admin.
                </div>

            @else

                <div style="display:flex; gap:12px; align-items:center;">
                    <button type="button" id="pay-button"
                        style="flex:2; padding:16px; background:#064e3b; color:white; border:0; border-radius:12px; font-weight:600;">
                        Bayar Sekarang
                    </button>

                    <a href="{{ route('permintaan.penawaran', $pembayaran->penawaran->idMinta) }}"
                        style="flex:1; padding:16px; background:#f3f4f6; color:#4b5563; text-align:center; border-radius:12px; font-weight:600; text-decoration:none;">
                        Batal
                    </a>
                </div>

                <div id="snap-error-box"
                    style="display:none; margin-top:16px; padding:14px 16px; background:#fef2f2; border:1px solid #fecaca; border-radius:12px; color:#991b1b;">
                    <p id="snap-error-message" style="margin:0;"></p>

                    @if($snapRedirectUrl)
                        <a id="snap-redirect-link"
                            href="{{ $snapRedirectUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            style="display:inline-block; margin-top:10px; padding:10px 14px; background:#064e3b; color:white; border-radius:8px; text-decoration:none;">
                            Buka Halaman Pembayaran Midtrans
                        </a>
                    @endif
                </div>

                {{-- MIDTRANS SNAP --}}
                <script
                    src="{{ $snapBaseUrl }}/snap/snap.js"
                    data-client-key="{{ config('midtrans.client_key') }}"
                    onerror="window.__snapLoadFailed = true;">
                </script>

                {{-- COUNTDOWN --}}
                <script>
                    (function () {
                        const countdown = document.getElementById('payment-countdown');
                        if (!countdown) return;

                        const deadline = Number(countdown.dataset.deadlineMs);
                        const serverNow = Number(countdown.dataset.serverNowMs);
                        const startedAt = performance.now();
                        const initialRemaining = deadline - serverNow;

                        const payButton = document.getElementById('pay-button');
                        const expiredMessage = document.getElementById('payment-expired-message');

                        let timer = null;

                        function renderCountdown() {
                            const remaining = Math.max(
                                0,
                                initialRemaining - (performance.now() - startedAt)
                            );

                            const seconds = Math.floor(remaining / 1000);
                            const hours = Math.floor(seconds / 3600);
                            const minutes = Math.floor((seconds % 3600) / 60);
                            const rest = seconds % 60;

                            countdown.textContent = [hours, minutes, rest]
                                .map(value => String(value).padStart(2, '0'))
                                .join(':');

                            if (remaining <= 0) {
                                clearInterval(timer);

                                if (payButton) payButton.disabled = true;
                                if (expiredMessage) expiredMessage.style.display = 'block';

                                if (window.snap && typeof window.snap.hide === 'function') {
                                    window.snap.hide();
                                }
                            }
                        }

                        renderCountdown();

                        if (initialRemaining > 0) {
                            timer = setInterval(renderCountdown, 1000);
                        }
                    })();
                </script>

                {{-- PROSES PEMBAYARAN MIDTRANS --}}
                <script>
                    (function () {
                        const payButton = document.getElementById('pay-button');
                        const errorBox = document.getElementById('snap-error-box');
                        const errorMessage = document.getElementById('snap-error-message');

                        if (!payButton) return;

                        const snapToken = @json($pembayaran->snap_token);
                        const snapRedirectUrl = @json($snapRedirectUrl);

                        let popupWatcher = null;

                        function clearPopupWatcher() {
                            if (popupWatcher) {
                                clearInterval(popupWatcher);
                                popupWatcher = null;
                            }
                        }

                        function setLoading(loading, label) {
                            payButton.disabled = loading;
                            payButton.textContent = label || 'Bayar Sekarang';
                            payButton.style.opacity = loading ? '0.7' : '1';
                            payButton.style.cursor = loading ? 'wait' : 'pointer';
                        }

                        function showError(message) {
                            errorMessage.textContent = message;
                            errorBox.style.display = 'block';
                        }

                        function hideError() {
                            errorBox.style.display = 'none';
                        }

                        function resetSnapState() {
                            try {
                                if (window.snap && typeof window.snap.hide === 'function') {
                                    window.snap.hide();
                                }
                            } catch (e) {
                                // Snap belum terbuka.
                            }
                        }

                        function startSnapPayment() {
                            if (!snapToken) {
                                showError('Token pembayaran tidak tersedia. Silakan muat ulang halaman.');
                                return;
                            }

                            if (
                                window.__snapLoadFailed ||
                                typeof window.snap === 'undefined' ||
                                typeof window.snap.pay !== 'function'
                            ) {
                                showError(
                                    snapRedirectUrl
                                        ? 'Script Midtrans gagal dimuat. Gunakan tautan pembayaran langsung.'
                                        : 'Script Midtrans gagal dimuat. Periksa koneksi internet Anda.'
                                );
                                return;
                            }

                            hideError();
                            setLoading(true, 'Memuat pembayaran...');
                            clearPopupWatcher();

                            const startedAt = Date.now();

                            popupWatcher = setInterval(function () {
                                const iframe = document.getElementById('snap-midtrans');

                                if (iframe && iframe.style.display === 'block') {
                                    clearPopupWatcher();
                                    return;
                                }

                                if (Date.now() - startedAt >= 10000) {
                                    clearPopupWatcher();
                                    resetSnapState();
                                    setLoading(false);

                                    showError(
                                        'Popup Midtrans gagal dimuat. Coba kembali atau gunakan tautan pembayaran langsung.'
                                    );
                                }
                            }, 300);

                            const snapCallbacks = {
                                onSuccess: function (result) {
                                    clearPopupWatcher();
                                    setLoading(true, 'Memproses pembayaran...');

                                    fetch("{{ route('pembayaran.sukses', $pembayaran->idPembayaran) }}", {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': "{{ csrf_token() }}"
                                        },
                                        body: JSON.stringify({
                                            transaction_id: result.transaction_id,
                                            payment_type: result.payment_type,
                                            transaction_status: result.transaction_status
                                        })
                                    })
                                    .then(async response => {
                                        const data = await response.json();

                                        if (!response.ok) {
                                            throw new Error(data.message || 'Pembayaran belum dapat diverifikasi.');
                                        }

                                        alert('Pembayaran berhasil diverifikasi.');
                                        window.location.href = "{{ route('pembeli.riwayat') }}";
                                    })
                                    .catch(error => {
                                        console.error(error);
                                        alert(error.message || 'Pembayaran gagal diverifikasi.');
                                        window.location.href = "{{ route('pembeli.riwayat') }}";
                                    });
                                },

                                onPending: function () {
                                    clearPopupWatcher();
                                    setLoading(false);
                                    alert('Pembayaran belum selesai. Silakan selesaikan pembayaran Anda.');
                                    window.location.reload();
                                },

                                onError: function () {
                                    clearPopupWatcher();
                                    setLoading(false);
                                    alert('Terjadi kesalahan saat memproses pembayaran.');
                                },

                                onClose: function () {
                                    clearPopupWatcher();
                                    setLoading(false);
                                    alert('Anda menutup halaman pembayaran sebelum menyelesaikan transaksi.');
                                }
                            };

                            try {
                                window.snap.pay(snapToken, snapCallbacks);
                            } catch (err) {
                                if (
                                    err &&
                                    err.message &&
                                    err.message.includes('Invalid state transition')
                                ) {
                                    resetSnapState();

                                    try {
                                        window.snap.pay(snapToken, snapCallbacks);
                                        return;
                                    } catch (retryError) {
                                        err = retryError;
                                    }
                                }

                                clearPopupWatcher();
                                resetSnapState();
                                setLoading(false);

                                showError(
                                    'Gagal membuka pembayaran Midtrans: ' +
                                    (err && err.message ? err.message : 'kesalahan tidak diketahui')
                                );
                            }
                        }

                        payButton.addEventListener('click', function () {
                            startSnapPayment();
                        });
                    })();
                </script>

            @endif

        </div>
    </div>
</div>
@endsection
