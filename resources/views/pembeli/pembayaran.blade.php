@extends('layouts.app22')
@section('title', 'Pembayaran')

@section('content')
<div class="container" style="padding: 50px 20px; max-width: 500px; margin: 0 auto; font-family: -apple-system, BlinkMacSystemFont, 'Inter', sans-serif; color: #1f2937;">
    
    {{-- KARTU UTAMA PREMIUM --}}
    <div style="background: #ffffff; border-radius: 24px; box-shadow: 0 25px 50px -12px rgba(6, 78, 59, 0.08); overflow: hidden; border: 1px solid #f3f4f6;">
        
        {{-- BAGIAN ATAS: HERO HEADER (TEMA TANUB PREMIUM EDITIONS) --}}
        <div style="background: linear-gradient(135deg, #064e3b 0%, #022c22 100%); padding: 45px 40px; text-align: center; color: #ffffff;">
            {{-- IKON 1: Logo Tema Pertanian/Aplikasi --}}
            <p style="margin: 0 0 6px 0; font-size: 0.75rem; font-weight: 600; color: #a7f3d0; letter-spacing: 1.5px; text-transform: uppercase;">Total Tagihan Pembayaran</p>
            <h2 style="margin: 0; font-size: 2.5rem; font-weight: 800; letter-spacing: -1px; color: #ffffff;">
                Rp{{ number_format($pembayaran->TotalBayar, 0, ',', '.') }}
            </h2>
        </div>

        {{-- KONTEN UTAMA --}}
        <div style="padding: 40px;">
            
            {{-- DETAIL PESANAN --}}
            <div style="margin-bottom: 35px;">
                <p style="margin: 0 0 16px 0; font-size: 0.85rem; font-weight: 700; color: #064e3b; letter-spacing: 0.5px; text-transform: uppercase;">Rincian Transaksi</p>
                <div style="display: flex; flex-direction: column; gap: 14px; font-size: 0.95rem;">
                    <!-- PISAH BARIS: No Pesanan -->
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f3f4f6; padding-bottom: 10px;">
                        <span style="color: #6b7280;">No Pesanan</span>
                        <span style="font-weight: 700; color: #111827; letter-spacing: 0.5px;">{{ $pembayaran->no_pesanan ?? '-' }}</span>
                    </div>
                    <!-- PISAH BARIS: Nama Tanaman -->
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f3f4f6; padding-bottom: 10px;">
                        <span style="color: #6b7280;">Nama Tanaman</span>
                        <span style="font-weight: 600; color: #111827;">{{ $pembayaran->penawaran->permintaan->komoditas->namatanaman ?? 'Tanaman Terhapus' }}</span>
                    </div>
                    <!-- PISAH BARIS: Komoditas -->
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f3f4f6; padding-bottom: 10px;">
                        <span style="color: #6b7280;">Komoditas</span>
                        <span style="font-weight: 600; color: #111827;">{{ $pembayaran->penawaran->permintaan->komoditas->komoditas ?? 'Kategori Terhapus' }}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f3f4f6; padding-bottom: 10px;">
                        <span style="color: #6b7280;">Harga Satuan</span>
                        <span style="font-weight: 600; color: #059669;">Rp{{ number_format($pembayaran->penawaran->HargaTawar, 0, ',', '.') }} <small style="color: #9ca3af; font-weight: 400;">/kg</small></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-bottom: 1px solid #f3f4f6; padding-bottom: 10px;">
                        <span style="color: #6b7280;">Volume Order</span>
                        <span style="font-weight: 600; color: #111827;">{{ number_format($pembayaran->penawaran->JumlahTawar, 0, ',', '.') }} Kg</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; padding-bottom: 4px;">
                        <span style="color: #6b7280;">Mitra Petani</span>
                        <span style="font-weight: 600; color: #111827;">{{ $pembayaran->penawaran->petani->profile->NamaLengkap ?? $pembayaran->penawaran->petani->username }}</span>
                    </div>
                    <div style="margin-bottom: 35px;">
                        <p style="margin: 0 0 16px 0; font-size: 0.85rem; font-weight: 700; color: #064e3b; letter-spacing: 0.5px; text-transform: uppercase;">
                            Rincian Biaya Pembayaran
                        </p>
                        <div style="background: #f9fafb; border: 1px solid #f3f4f6; border-radius: 14px; padding: 18px;">
                            {{-- Total Harga Barang --}}
                            <div style="display: flex; justify-content: space-between; margin-bottom: 14px; font-size: 0.9rem;">
                                <span style="color: #6b7280;">Total Harga Barang</span>
                                <span style="font-weight: 600; color: #111827;">
                                    Rp{{ number_format($pembayaran->TotalHargaBarang, 0, ',', '.') }}
                                </span>
                            </div>
                            {{-- Biaya Layanan --}}
                            <div style="display: flex; justify-content: space-between; margin-bottom: 14px; font-size: 0.9rem;">
                                <span style="color: #6b7280;">Biaya Layanan (2%)</span>
                                <span style="font-weight: 600; color: #111827;">
                                    Rp{{ number_format($pembayaran->BiayaLayanan, 0, ',', '.') }}
                                </span>
                            </div>
                            {{-- Biaya Kurir --}}
                            <div style="display: flex; justify-content: space-between; margin-bottom: 14px; font-size: 0.9rem;">
                                <span style="color: #6b7280;">Biaya Kurir</span>
                                <span style="font-weight: 600; color: #111827;">
                                    Rp{{ number_format($pembayaran->BiayaKurir, 0, ',', '.') }}
                                </span>
                            </div>
                            <div style="border-top: 1px dashed #d1d5db; padding-top: 14px; display: flex; justify-content: space-between; align-items: center;">
                                <span style="font-weight: 700; color: #064e3b;">Total Pembayaran</span>
                                <span style="font-size: 1.1rem; font-weight: 800; color: #064e3b;">
                                    Rp{{ number_format($pembayaran->TotalBayar, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>
                        </div>
                    </div>

            {{-- PEMBAYARAN MELALUI MIDTRANS --}}
            <div style="margin-bottom: 30px;">
                <p style="margin: 0 0 16px 0; font-size: 0.85rem; font-weight: 700; color: #064e3b; letter-spacing: 0.5px; text-transform: uppercase;">
                    Metode Pembayaran
                </p>

                <div style="background: #f0fdf4; border: 1px solid #dcfce7; border-radius: 16px; padding: 20px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="color: #059669; font-size: 1.3rem; background: #ffffff; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-shield-alt"></i>
                        </div>

                        <div>
                            <p style="margin: 0; font-weight: 700; color: #111827;">
                                Pembayaran Aman dengan Midtrans
                            </p>
                            <p style="margin: 4px 0 0; font-size: 0.8rem; color: #6b7280;">
                                Pilih metode pembayaran melalui halaman checkout.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            @php
                $isSudahBayar = in_array($pembayaran->StatusPembayaran, ['Sudah Dibayar', 'Lunas', 'Dana Dicairkan']);
            @endphp

            {{-- TOMBOL PEMBAYARAN --}}
            @if($isSudahBayar)
                <div style="display: flex; gap: 12px; align-items: center;">
                    <button
                        type="button"
                        disabled
                        style="flex: 2; padding: 16px; background: #16a34a; color: #ffffff; border: none; border-radius: 12px; font-weight: 600; font-size: 0.95rem; cursor: not-allowed; opacity: 0.9;"
                    >
                        ✓ Sudah Dibayar
                    </button>

                    <a href="{{ route('pembeli.riwayat') }}"
                        style="flex: 1; padding: 16px; background: #f3f4f6; color: #111827; text-align: center; border-radius: 12px; font-weight: 600; font-size: 0.95rem; text-decoration: none;">
                        Riwayat
                    </a>
                </div>
            @else
                @php
                    $snapBaseUrl = config('midtrans.is_production', false)
                        ? 'https://app.midtrans.com'
                        : 'https://app.sandbox.midtrans.com';
                    $snapRedirectUrl = $pembayaran->snap_token
                        ? ($snapBaseUrl . '/snap/v4/redirection/' . $pembayaran->snap_token)
                        : null;
                @endphp

                <div style="display: flex; gap: 12px; align-items: center;">
                    <button
                        type="button"
                        id="pay-button"
                        style="flex: 2; padding: 16px; background: #064e3b; color: #ffffff; border: none; border-radius: 12px; font-weight: 600; font-size: 0.95rem; cursor: pointer;"
                    >
                        Bayar Sekarang
                    </button>

                    <a href="javascript:history.back()"
                        style="flex: 1; padding: 16px; background: #f3f4f6; color: #4b5563; text-align: center; border-radius: 12px; font-weight: 600; font-size: 0.95rem; text-decoration: none;">
                        Batal
                    </a>
                </div>

                <div
                    id="snap-error-box"
                    style="display: none; margin-top: 16px; padding: 14px 16px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px; color: #991b1b; font-size: 0.85rem; line-height: 1.5;"
                >
                    <p id="snap-error-message" style="margin: 0;"></p>
                    @if($snapRedirectUrl)
                        <a
                            href="{{ $snapRedirectUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            style="display: inline-block; margin-top: 10px; padding: 10px 14px; background: #064e3b; color: #ffffff; border-radius: 8px; font-weight: 600; font-size: 0.85rem; text-decoration: none;"
                        >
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

                <script>
                    (function () {
                        const payButton = document.getElementById('pay-button');
                        const errorBox = document.getElementById('snap-error-box');
                        const errorMessage = document.getElementById('snap-error-message');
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
                            if (errorMessage) {
                                errorMessage.textContent = message;
                            }
                            if (errorBox) {
                                errorBox.style.display = 'block';
                            }
                        }

                        function hideError() {
                            if (errorBox) {
                                errorBox.style.display = 'none';
                            }
                        }

                        function resetSnapState() {
                            try {
                                if (window.snap && typeof window.snap.hide === 'function') {
                                    window.snap.hide();
                                }
                            } catch (e) {
                                // Abaikan error saat mereset state Snap yang belum terbuka
                            }
                        }

                        if (window.__snapLoadFailed) {
                            showError('Script pembayaran Midtrans gagal dimuat. Silakan coba muat ulang halaman atau gunakan tautan pembayaran langsung di bawah ini.');
                        }

                        function startSnapPayment() {
                            if (!snapToken) {
                                showError('Token pembayaran tidak tersedia. Silakan muat ulang halaman.');
                                return;
                            }

                            if (window.__snapLoadFailed || typeof window.snap === 'undefined' || typeof window.snap.pay !== 'function') {
                                showError(
                                    snapRedirectUrl
                                        ? 'Script Midtrans gagal dimuat atau terblokir oleh jaringan/ekstensi browser. Silakan gunakan tautan pembayaran langsung di bawah ini.'
                                        : 'Script Midtrans gagal dimuat. Silakan periksa koneksi internet Anda lalu muat ulang halaman.'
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
                                    showError('Popup pembayaran Midtrans gagal dimuat (gangguan jaringan atau diblokir browser). Silakan coba klik "Bayar Sekarang" lagi atau gunakan tautan pembayaran langsung di bawah ini.');
                                }
                            }, 300);

                            const snapCallbacks = {
                                onSuccess: function (result) {
                                    clearPopupWatcher();
                                    setLoading(true, 'Memproses pembayaran...');
                                    fetch("{{ route('pembayaran.sukses', $pembayaran->idPembayaran) }}", {
                                        method: "POST",
                                        headers: {
                                            "Content-Type": "application/json",
                                            "X-CSRF-TOKEN": "{{ csrf_token() }}"
                                        },
                                        body: JSON.stringify({
                                            transaction_id: result.transaction_id,
                                            payment_type: result.payment_type,
                                            transaction_status: result.transaction_status
                                        })
                                    })
                                    .then(response => {
                                        alert('Pembayaran berhasil! Status pesanan telah diperbarui.');
                                        window.location.href = "{{ route('pembeli.riwayat') }}";
                                    })
                                    .catch(error => {
                                        console.error('Error:', error);
                                        window.location.href = "{{ route('pembeli.riwayat') }}";
                                    });
                                },
                                onPending: function (result) {
                                    clearPopupWatcher();
                                    setLoading(false);
                                    alert('Pembayaran belum selesai. Silakan selesaikan pembayaran Anda.');
                                    window.location.reload();
                                },
                                onError: function (result) {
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
                                if (err && err.message && err.message.indexOf('Invalid state transition') !== -1) {
                                    resetSnapState();
                                    try {
                                        window.snap.pay(snapToken, snapCallbacks);
                                        return;
                                    } catch (retryErr) {
                                        err = retryErr;
                                    }
                                }

                                clearPopupWatcher();
                                resetSnapState();
                                setLoading(false);
                                showError('Gagal membuka popup pembayaran Midtrans (' + (err && err.message ? err.message : 'kesalahan tidak diketahui') + '). Silakan coba lagi atau gunakan tautan pembayaran langsung di bawah ini.');
                            }
                        }

                        payButton.addEventListener('click', function () {
                            if (document.readyState === 'loading') {
                                document.addEventListener('DOMContentLoaded', startSnapPayment, { once: true });
                                return;
                            }

                            startSnapPayment();
                        });
                    })();
                </script>
            @endif




            {{-- METODE TRANSFER --}}
            {{-- <div style="margin-bottom: 40px;">
                <p style="margin: 0 0 16px 0; font-size: 0.85rem; font-weight: 700; color: #064e3b; letter-spacing: 0.5px; text-transform: uppercase;">Tujuan Rekening</p>
                <div style="background: #f0fdf4; border: 1px solid #dcfce7; border-radius: 16px; padding: 20px; display: flex; align-items: center; gap: 16px;">
                    {{-- IKON 2: Metode Pembayaran --}}
                    {{-- <div style="color: #059669; font-size: 1.3rem; background: #ffffff; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 10px rgba(0,0,0,0.02); border: 1px solid #e8f5e9;">
                        <i class="fas fa-university"></i>
                    </div>
                   <div>
                        <p style="margin: 0 0 2px 0; font-size: 0.75rem; color: #059669; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;">
                            {{ $admin->NamaBank ?? 'BANK BELUM DIATUR' }}
                        </p>
                         <p style="margin: 0 0 4px 0; font-size: 1.3rem; font-weight: 800; color: #111827; letter-spacing: 0.5px;">
                            {{ $admin->NoRekening ?? '-' }}
                        </p>
                        <p style="margin: 0; font-size: 0.85rem; color: #6b7280; font-weight: 500;">
                            a.n. {{ $admin->AtasNama ?? 'Admin Tani Harvest' }}
                        </p>
                    </div>
                </div> --}}
            {{-- FORM UPLOAD DENGAN DESIGN MINIMALIS --}}
            {{-- <div>
                <form action="{{ route('pembayaran.upload', $pembayaran->idPembayaran) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    
                    <div style="margin-bottom: 30px;">
                        <label style="display: block; width: 100%; padding: 28px 20px; border: 2px dashed #e5e7eb; border-radius: 16px; background: #fafafa; text-align: center; cursor: pointer; transition: all 0.2s; box-sizing: border-box;" onmouseover="this.style.borderColor='#059669'; this.style.background='#f0fdf4';" onmouseout="this.style.borderColor='#e5e7eb'; this.style.background='#fafafa';"> --}}
                            {{-- IKON 3: Aksi Upload --}}
                            {{-- <i class="fas fa-arrow-up" style="font-size: 1.1rem; color: #059669; background: #ffffff; width: 36px; height: 36px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.04);"></i>
                            <div style="font-size: 0.9rem; color: #111827; font-weight: 600; margin-bottom: 2px;">Unggah Bukti Transfer</div>
                            <div style="font-size: 0.75rem; color: #9ca3af;">Format berkas: Gambar (JPG, PNG) atau PDF</div>
                            
                            <input type="file" name="BuktiTransfer" required style="display: none;" onchange="document.getElementById('fileName').textContent = '✓ ' + this.files[0].name; document.getElementById('fileName').style.color='#059669'">
                            <div id="fileName" style="margin-top: 10px; font-size: 0.85rem; color: #6b7280; font-weight: 600;"></div>
                        </label>
                    </div> --}}
                    
                    {{-- AREA TOMBOL UTAMA --}}
                    {{-- <div style="display: flex; gap: 12px; align-items: center;">
                        <button type="submit" style="flex: 2; padding: 16px; background: #064e3b; color: #ffffff; border: none; border-radius: 12px; font-weight: 600; font-size: 0.95rem; cursor: pointer; transition: 0.2s;" onmouseover="this.style.background='#043224'" onmouseout="this.style.background='#064e3b'">Konfirmasi Pembayaran</button>
                        <a href="javascript:history.back()" style="flex: 1; padding: 16px; background: #f3f4f6; color: #4b5563; text-align: center; border-radius: 12px; font-weight: 600; font-size: 0.95rem; text-decoration: none; transition: 0.2s;" onmouseover="this.style.background='#e5e7eb'" onmouseout="this.style.background='#f3f4f6'">Batal</a>
                    </div>
                </form>
            </div> --}}
            
        </div>
    </div>
</div>
@endsection