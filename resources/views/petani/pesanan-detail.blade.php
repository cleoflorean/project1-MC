@extends('layouts.app')
@section('title', 'Rincian Pesanan - Premium')

@section('content')
@php
    $pembeli = $pesanan->penawaran->permintaan->user ?? null;
    $profilPembeli = $pembeli ? $pembeli->profile : null;
    
    $statPembayaran = trim($pesanan->StatusPembayaran ?? '');
    $statPengiriman = trim(optional($pesanan->pengiriman)->StatusPesanan ?? '');
    $isExpired = $statPembayaran === 'Kedaluwarsa';
    $isCancelled = $isExpired
        || in_array($statPembayaran, ['Dibatalkan', 'Ditolak'])
        || in_array($statPengiriman, ['Dibatalkan', 'Ditolak']);

    if ($isCancelled) {
        $statusPesanan = 'Dibatalkan';
    } elseif (in_array($statPembayaran, ['Belum Bayar', 'Belum Dibayar', 'Menunggu Pembayaran', 'Menunggu Verifikasi Admin']) && !in_array($statPengiriman, ['Menyiapkan Barang', 'Barang Disiapkan', 'Petani Menyiapkan Barang', 'Di Proses', 'Diproses', 'Menunggu Diproses', 'Siap Dikirim', 'Kurir Ditugaskan', 'Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Pesanan Selesai', 'Selesai'])) {
        $statusPesanan = 'Menunggu Pembayaran';
    } elseif (in_array($statPengiriman, ['Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Dalam Pengiriman'])) {
        $statusPesanan = 'Menunggu Pesanan Diterima';
    } elseif ($statPengiriman === 'Kurir Ditugaskan') {
        $statusPesanan = 'Kurir Ditugaskan';
    } elseif ($statPengiriman === 'Siap Dikirim') {
        $statusPesanan = 'Siap Dikirim';
    } elseif (in_array($statPengiriman, ['Menyiapkan Barang', 'Barang Disiapkan', 'Petani Menyiapkan Barang', 'Di Proses', 'Diproses', 'Menunggu Diproses']) || (in_array($statPembayaran, ['Lunas', 'Sudah Dibayar', 'Dana Dicairkan']) && !in_array($statPengiriman, ['Siap Dikirim', 'Kurir Ditugaskan', 'Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Pesanan Selesai', 'Selesai', 'Dibatalkan', 'Ditolak']))) {
        $statusPesanan = 'Diproses';
    } elseif (!empty($statPengiriman) && !in_array($statPengiriman, ['Menunggu Pembayaran'])) {
        $statusPesanan = $statPengiriman;
    } else {
        $statusPesanan = $statPembayaran;
    }

    $isConfirmed = !$isCancelled && !in_array($statusPesanan, ['Menunggu Pembayaran', 'Menunggu Verifikasi Admin', 'Belum Dibayar', 'Belum Bayar']);
    $isShipped = !$isCancelled && in_array($statusPesanan, ['Dikirim', 'Dalam Pengiriman', 'Menunggu Pesanan Diterima', 'Menunggu Diterima', 'Pesanan Selesai', 'Selesai']);
    $isDone = !$isCancelled && in_array($statusPesanan, ['Pesanan Selesai', 'Selesai']);
@endphp

<div style="background-color: #F8FAFC; min-height: 100vh; padding-bottom: 120px; font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; color: #0F172A;">
    
    {{-- HEADER KEMBALI --}}
    <div style="max-width: 768px; margin: 0 auto; padding: 32px 20px 24px 20px;">
        <a href="{{ route('petani.pesanan') }}" style="display: inline-flex; align-items: center; gap: 12px; color: #475569; text-decoration: none; font-size: 1rem; font-weight: 500; transition: 0.3s;">
            <i class="fas fa-arrow-left"></i>
            Kembali ke Daftar Pesanan
        </a>
    </div>

    <div style="max-width: 768px; margin: 0 auto; padding: 0 20px;">
        

        {{-- CARD STATUS (Gaya Minimalis Premium) --}}
        <div style="background: #FFFFFF; border-radius: 20px; padding: 32px; margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; border: 1px solid #F1F5F9; box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.03);">
            <div>
                <h2 style="margin: 0 0 8px 0; font-size: 1.75rem; font-weight: 800; color: {{ $isCancelled ? '#DC2626' : '#064E3B' }}; letter-spacing: -0.5px;">
                    @if($isCancelled) Pesanan Dibatalkan
                    @elseif($statusPesanan === 'Menunggu Verifikasi Admin') Menunggu Verifikasi Admin
                    @elseif(in_array($statusPesanan, ['Barang Disiapkan', 'Menyiapkan Barang', 'Petani Menyiapkan Barang', 'Di Proses'])) Barang Disiapkan
                    @elseif(in_array($statusPesanan, ['Menunggu Pesanan Diterima', 'Dikirim', 'Dalam Pengiriman', 'Sedang Dikirim'])) Menunggu Pesanan Diterima
                    @elseif(in_array($statusPesanan, ['Pesanan Selesai', 'Selesai'])) Transaksi Selesai
                    @else {{ $statusPesanan }}
                    @endif
                </h2>
                <p style="margin: 0; font-size: 0.95rem; color: #475569;">
                    @if($isExpired) Pesanan dibatalkan otomatis karena pembeli tidak menyelesaikan pembayaran sebelum batas waktu.
                    @elseif($isCancelled) Pesanan ini telah dibatalkan.
                    @elseif($statusPesanan === 'Menunggu Pembayaran') Pembeli belum menyelesaikan pembayaran.
                    @elseif($statusPesanan === 'Diproses') Silakan siapkan barang dan klik Siap Kirim setelah dikemas.
                    @elseif($statusPesanan === 'Siap Dikirim') Barang siap dikirim. Menunggu kurir memilih pesanan ini.
                    @elseif($statusPesanan === 'Kurir Ditugaskan') Kurir telah ditugaskan dan sedang menuju lokasi Anda untuk menjemput barang.
                    @elseif(in_array($statusPesanan, ['Menunggu Pesanan Diterima', 'Dikirim', 'Dalam Pengiriman', 'Sedang Dikirim'])) Pesanan sudah dikirimkan dan sedang menunggu konfirmasi penerimaan oleh pembeli.
                    @elseif(in_array($statusPesanan, ['Pesanan Selesai', 'Selesai']))
                        @if($pesanan->StatusPembayaran === 'Dana Dicairkan')
                            Pesanan selesai tanpa komplain. Dana hasil penjualan telah otomatis dicairkan ke rekening Anda.
                        @else
                            Pesanan telah diterima pembeli. Menunggu proses pencairan dana.
                        @endif
                    @else Silakan cek status secara berkala.
                    @endif
                </p>
                <div style="margin-top: 12px; display: inline-block; background: #ECFDF5; border: 1px solid #A7F3D0; padding: 6px 12px; border-radius: 8px;">
                    <span style="color: #064E3B; font-weight: 700; font-size: 0.9rem;">No. Pesanan: {{ $pesanan->no_pesanan ?? '-' }}</span>
                </div>
            </div>

            {{-- Tombol Aksi Cepat langsung dari Halaman Detail --}}
            @if($statusPesanan === 'Diproses')
                <div>
                    <button type="button" onclick="document.getElementById('kirimDetailModal').style.display='flex'" style="background: #059669; color: #FFFFFF; border: none; padding: 12px 24px; border-radius: 12px; font-weight: 700; font-size: 0.95rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; transition: 0.2s; box-shadow: 0 4px 12px rgba(5, 150, 105, 0.2);" onmouseover="this.style.background='#047857'" onmouseout="this.style.background='#059669'">
                        <i class="fas fa-camera"></i> Siap Kirim
                    </button>
                </div>
            @elseif($statusPesanan === 'Siap Dikirim')
                <div>
                    <button type="button" disabled style="background: #F59E0B; color: #FFFFFF; border: none; padding: 12px 24px; border-radius: 12px; font-weight: 700; font-size: 0.95rem; cursor: not-allowed; opacity: 0.9; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-truck-loading"></i> Menunggu Kurir
                    </button>
                </div>
            @elseif($statusPesanan === 'Kurir Ditugaskan')
                <div>
                    <button type="button" disabled style="background: #0284C7; color: #FFFFFF; border: none; padding: 12px 24px; border-radius: 12px; font-weight: 700; font-size: 0.95rem; cursor: not-allowed; opacity: 0.9; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-user-check"></i> Kurir Menuju Lokasi
                    </button>
                </div>
            @elseif(in_array($statusPesanan, ['Menunggu Pesanan Diterima', 'Dikirim', 'Sedang Dikirim', 'Dalam Pengiriman']))
                <div>
                    <button type="button" disabled style="background: #64748B; color: #FFFFFF; border: none; padding: 12px 24px; border-radius: 12px; font-weight: 700; font-size: 0.95rem; cursor: not-allowed; opacity: 0.8; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-clock"></i> Menunggu Pesanan Diterima
                    </button>
                </div>
            @endif
        </div>
        
        <div style="display: grid; grid-template-columns: 1fr; gap: 24px;">
            
            {{-- SEGMEN INFO PEMBELI --}}
            <div style="background: #FFFFFF; padding: 24px 32px; border-radius: 20px; border: 1px solid #F1F5F9; box-shadow: 0 4px 20px -10px rgba(0, 0, 0, 0.03);">
                <h3 style="margin: 0 0 16px 0; font-size: 1rem; color: #0F172A; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-map-marker-alt" style="color: #059669;"></i> Alamat Pembeli
                </h3>
                <div style="font-size: 1rem; margin-bottom: 8px;">
                    <span style="font-weight: 700; color: #1E293B;">{{ $profilPembeli->NamaLengkap ?? $pembeli->username ?? 'Nama Pembeli' }}</span> 
                    <span style="color: #64748B; font-size: 0.9rem; margin-left: 8px;">{{ !empty($profilPembeli?->NoWhatsApp) ? '(+62) ' . ltrim($profilPembeli->NoWhatsApp, '0') : '' }}</span>
                </div>
                <p style="margin: 0; line-height: 1.6; color: #475569; font-size: 0.95rem;">{{ $profilPembeli?->alamat_lengkap ?: 'Alamat belum dilengkapi.' }}</p>
            </div>

            {{-- SEGMEN KURIR & RESI PENGIRIMAN --}}
            @if($pesanan->pengiriman && $pesanan->pengiriman->no_resi)
            <div style="background: #FFFFFF; padding: 24px 32px; border-radius: 20px; border: 1px solid #F1F5F9; box-shadow: 0 4px 20px -10px rgba(0, 0, 0, 0.03);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #F1F5F9; padding-bottom: 14px; margin-bottom: 14px;">
                    <div>
                        <span style="background: #ECFDF5; color: #059669; font-weight: 700; font-size: 0.75rem; padding: 4px 10px; border-radius: 8px;">
                            <i class="fas fa-truck-fast"></i> Kurir Internal Tani Harvest
                        </span>
                        <div style="font-size: 1.15rem; font-weight: 800; color: #0F172A; margin-top: 6px;">
                            No. Resi: {{ $pesanan->pengiriman->no_resi }}
                        </div>
                    </div>
                    <a href="{{ route('lacak.resi', ['resi' => $pesanan->pengiriman->no_resi]) }}" target="_blank" style="background: #059669; color: white; padding: 8px 18px; border-radius: 12px; font-size: 0.85rem; font-weight: 700; text-decoration: none;">
                        <i class="fas fa-search-location"></i> Pantau Paket
                    </a>
                </div>

                @if($pesanan->pengiriman->kurir)
                    <div style="font-size: 0.9rem; color: #475569; margin-bottom: 10px;">
                        <i class="fas fa-id-badge text-success"></i> Kurir Bertugas: <strong>{{ $pesanan->pengiriman->kurir->profile->NamaLengkap ?? $pesanan->pengiriman->kurir->username }}</strong>
                    </div>
                @endif

                @if($pesanan->pengiriman->tracking && $pesanan->pengiriman->tracking->count() > 0)
                    <div style="margin-top: 14px;">
                        <div style="font-size: 0.9rem; font-weight: 700; color: #1E293B; margin-bottom: 8px;">Riwayat Posisi Barang Terkini:</div>
                        <div style="border-left: 2px solid #E2E8F0; margin-left: 8px; padding-left: 16px;">
                            @foreach($pesanan->pengiriman->tracking as $tr)
                                <div style="position: relative; margin-bottom: 12px;">
                                    <div style="position: absolute; left: -22px; top: 3px; width: 10px; height: 10px; border-radius: 50%; background: {{ $loop->last ? '#059669' : '#94A3B8' }};"></div>
                                    <div style="font-size: 0.88rem; font-weight: 700; color: #1E293B;">{{ $tr->status_log }}</div>
                                    <div style="font-size: 0.78rem; color: #94A3B8;">{{ \Carbon\Carbon::parse($tr->waktu_scan)->translatedFormat('d M Y, H:i') }} WIB</div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
            @endif

            {{-- SEGMEN TIMELINE (Riwayat Proses Realistis) --}}
            <div style="background: #FFFFFF; padding: 32px; border-radius: 20px; border: 1px solid #F1F5F9; box-shadow: 0 4px 20px -10px rgba(0, 0, 0, 0.03);">
                <h3 style="margin: 0 0 24px 0; font-size: 1.15rem; color: #0F172A; font-weight: 800; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-stream" style="color: #059669; font-size: 1rem;"></i> Riwayat Transaksi
                </h3>
            
                {{-- Timeline Container --}}
                <div style="margin-left: 12px; border-left: 2px solid #E2E8F0; padding-left: 24px; position: relative;">
                
                    {{-- 1. Penawaran Disetujui --}}
                    <div style="position: relative; margin-bottom: 32px;">
                        <div style="position: absolute; left: -31px; top: 2px; width: 14px; height: 14px; border-radius: 50%; background: #059669; border: 3px solid #FFFFFF; box-shadow: 0 0 0 2px #059669;"></div>
                        <div style="font-size: 1rem; font-weight: 700; color: #1E293B; margin-bottom: 4px;">Penawaran Disetujui</div>
                        <div style="font-size: 0.85rem; color: #64748B;">Kesepakatan harga dan kuantitas tercapai.</div>
                        <div style="font-size: 0.85rem; color: #94A3B8; margin-top: 4px; font-weight: 500;">{{ \Carbon\Carbon::parse($pesanan->created_at)->translatedFormat('l, d M Y - H:i') }}</div>
                    </div>

                    @if($isCancelled)
                        {{-- Pesanan Dibatalkan --}}
                        <div style="position: relative;">
                            <div style="position: absolute; left: -31px; top: 2px; width: 14px; height: 14px; border-radius: 50%; background: #DC2626; border: 3px solid #FFFFFF; box-shadow: 0 0 0 2px #DC2626;"></div>
                            <div style="font-size: 1rem; font-weight: 700; color: #DC2626; margin-bottom: 4px;">Pesanan Dibatalkan</div>
                            <div style="font-size: 0.85rem; color: #64748B;">
                                {{ $isExpired ? 'Dibatalkan otomatis karena batas waktu pembayaran telah berakhir.' : 'Pesanan dibatalkan.' }}
                            </div>
                            <div style="font-size: 0.85rem; color: #94A3B8; margin-top: 4px; font-weight: 500;">{{ \Carbon\Carbon::parse($pesanan->WaktuKedaluarsa ?? $pesanan->updated_at)->translatedFormat('l, d M Y - H:i') }}</div>
                        </div>
                    @else
                        {{-- 2. Pembayaran Dikonfirmasi --}}
                        <div style="position: relative; margin-bottom: 32px; opacity: {{ $isConfirmed ? '1' : '0.4' }};">
                            <div style="position: absolute; left: -31px; top: 2px; width: 14px; height: 14px; border-radius: 50%; background: {{ $isConfirmed ? '#059669' : '#CBD5E1' }}; border: 3px solid #FFFFFF; box-shadow: 0 0 0 2px {{ $isConfirmed ? '#059669' : '#CBD5E1' }};"></div>
                            <div style="font-size: 1rem; font-weight: 700; color: #1E293B; margin-bottom: 4px;">Pembayaran Dikonfirmasi</div>
                            <div style="font-size: 0.85rem; color: #64748B;">Bukti pembayaran telah diverifikasi oleh Admin.</div>
                            @if($isConfirmed)
                                <div style="font-size: 0.85rem; color: #94A3B8; margin-top: 4px; font-weight: 500;">Telah diverifikasi</div>
                            @endif
                        </div>

                        {{-- 3. Pesanan Dikirim --}}
                        <div style="position: relative; margin-bottom: 32px; opacity: {{ $isShipped ? '1' : '0.4' }};">
                            <div style="position: absolute; left: -31px; top: 2px; width: 14px; height: 14px; border-radius: 50%; background: {{ $isShipped ? '#059669' : '#CBD5E1' }}; border: 3px solid #FFFFFF; box-shadow: 0 0 0 2px {{ $isShipped ? '#059669' : '#CBD5E1' }};"></div>
                            <div style="font-size: 1rem; font-weight: 700; color: #1E293B; margin-bottom: 4px;">Pesanan Dikirim</div>
                            <div style="font-size: 0.85rem; color: #64748B;">Barang sedang dalam perjalanan menuju lokasi pembeli.</div>
                        </div>

                        {{-- 4. Pesanan Selesai --}}
                        <div style="position: relative; opacity: {{ $isDone ? '1' : '0.4' }};">
                            <div style="position: absolute; left: -31px; top: 2px; width: 14px; height: 14px; border-radius: 50%; background: {{ $isDone ? '#059669' : '#CBD5E1' }}; border: 3px solid #FFFFFF; box-shadow: 0 0 0 2px {{ $isDone ? '#059669' : '#CBD5E1' }};"></div>
                            <div style="font-size: 1rem; font-weight: 700; color: #1E293B; margin-bottom: 4px;">Pesanan Selesai</div>
                            <div style="font-size: 0.85rem; color: #64748B;">Transaksi telah selesai.</div>
                            @if($isDone)
                                <div style="font-size: 0.85rem; color: #94A3B8; margin-top: 4px; font-weight: 500;">{{ \Carbon\Carbon::parse($pesanan->updated_at)->translatedFormat('l, d M Y - H:i') }}</div>
                            @endif
                        </div>
                    @endif
                    
                </div>
            </div>

            {{-- SEGMEN DETAIL PRODUK & PENDAPATAN --}}
            <div style="background: #FFFFFF; border-radius: 20px; border: 1px solid #F1F5F9; box-shadow: 0 4px 20px -10px rgba(0, 0, 0, 0.03); overflow: hidden;">
                {{-- Info Toko --}}
                <div style="padding: 20px 24px; border-bottom: 1px solid #F8FAFC; display: flex; align-items: center; gap: 12px;">
                    <div style="background: #F1F5F9; border-radius: 50%; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-store" style="color: #475569; font-size: 0.85rem;"></i>
                    </div>
                    <span style="font-weight: 600; color: #1E293B; font-size: 1rem;">{{ $pesanan->penawaran->permintaan->user->username ?? 'Mitra Pembeli' }}</span>
                </div>

                {{-- Rincian Tanaman/Komoditas --}}
                <div style="padding: 24px; display: flex; gap: 20px; flex-wrap: wrap;">
                    <div style="width: 100px; height: 100px; background: #F8FAFC; border-radius: 16px; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 1px solid #F1F5F9; flex-shrink: 0;">
                        @if($pesanan->penawaran->Gambar)
                            <img src="{{ asset($pesanan->penawaran->Gambar) }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            <i class="fas fa-leaf" style="font-size: 2.5rem; color: #10B981;"></i>
                        @endif
                    </div>
                    <div style="flex: 1; min-width: 200px; display: flex; flex-direction: column; justify-content: center;">
                        <div style="display: flex; gap: 8px; margin-bottom: 6px;">
                            <span style="background: #ECFDF5; color: #059669; padding: 4px 10px; border-radius: 8px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">
                                {{ $pesanan->penawaran->permintaan->komoditas->komoditas ?? 'Kategori Terhapus' }}
                            </span>
                        </div>
                        <h4 style="margin: 0 0 8px 0; font-size: 1.25rem; color: #0F172A; font-weight: 700;">{{ $pesanan->penawaran->permintaan->komoditas->namatanaman ?? 'Tanaman Terhapus' }}</h4>
                        
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: auto; flex-wrap: wrap; gap: 8px;">
                            <span style="color: #64748B; font-size: 0.95rem; font-weight: 500;">
                                Kuantitas: <span style="color: #0F172A; font-weight: 700;">{{ $pesanan->penawaran->JumlahTawar }} kg</span>
                            </span>
                            <div style="text-align: right;">
                                <span style="font-size: 1.1rem; font-weight: 800; color: #0F172A;">Rp {{ number_format($pesanan->penawaran->HargaTawar, 0, ',', '.') }}</span>
                                <span style="color: #94A3B8; font-size: 0.85rem;">/kg</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Box Total --}}
                <div style="padding: 24px; background: #FAFAFA; border-top: 1px dashed #E2E8F0;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                        <div>
                            <span style="font-weight: 700; color: #334155; font-size: 1rem; display: block;">Hak Pendapatan Petani</span>
                            <small style="color: #64748B; font-size: 0.8rem;">100% harga komoditas (tidak dipotong ongkir kurir &amp; biaya layanan pembeli)</small>
                        </div>
                        <div style="text-align: right;">
                            <span style="font-size: 1.5rem; font-weight: 800; color: #059669; display: block;">Rp {{ number_format($pesanan->hak_petani, 0, ',', '.') }}</span>
                            @if($pesanan->StatusPembayaran === 'Dana Dicairkan')
                                <span style="display: inline-block; margin-top: 4px; background: #ECFDF5; color: #047857; border: 1px solid #A7F3D0; padding: 2px 10px; border-radius: 999px; font-size: 0.75rem; font-weight: 700;">
                                    <i class="fas fa-check-double"></i> Dana Otomatis Cair
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
</div>

{{-- MODAL BUKTI TRANSFER --}}
@if($pesanan->BuktiTransfer)
<div id="imageModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.9); z-index: 9999; align-items: center; justify-content: center; flex-direction: column; backdrop-filter: blur(8px);">
    <span onclick="document.getElementById('imageModal').style.display='none'" style="position: absolute; top: 32px; right: 40px; color: #FFFFFF; font-size: 2rem; cursor: pointer; background: rgba(255,255,255,0.1); width: 48px; height: 48px; display: flex; align-items: center; justify-content: center; border-radius: 50%;">&times;</span>
    <img src="{{ asset($pesanan->BuktiTransfer) }}" style="max-width: 90%; max-height: 75vh; border-radius: 20px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);">
    <p style="color: #FFFFFF; margin-top: 24px; font-weight: 600; font-size: 1.1rem; letter-spacing: 0.5px;">Bukti Transfer Pembeli</p>
</div>
@endif
{{-- MODAL UPLOAD FOTO BARANG SIAP KIRIM --}}
<div id="kirimDetailModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
    <div style="background: white; width: 100%; max-width: 480px; border-radius: 20px; padding: 28px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1); position: relative; margin: 0 15px;">
        <span onclick="document.getElementById('kirimDetailModal').style.display='none'" style="position: absolute; top: 16px; right: 20px; font-size: 1.8rem; cursor: pointer; color: #94a3b8;">&times;</span>
        <h4 style="margin: 0 0 6px 0; font-weight: 800; color: #064E3B; font-size: 1.2rem;">
            <i class="fas fa-camera me-2"></i>Foto Barang Siap Kirim
        </h4>
        <p style="margin: 0 0 18px 0; font-size: 0.88rem; color: #64748B;">
            Unggah foto barang yang sudah dikemas sebagai bukti sebelum kurir menjemput.
        </p>
        <form action="{{ route('petani.pesanan.kirim', $pesanan->idPembayaran) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-weight: 700; font-size: 0.88rem; color: #1E293B; margin-bottom: 6px;">Foto Barang <span style="color: #DC2626;">*</span></label>
                <input type="file" name="foto_barang" class="form-control" accept="image/jpeg,image/png,image/jpg" required>
                <small style="color: #64748B;">Format JPG, JPEG, atau PNG. Maksimal 5MB.</small>
            </div>
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-weight: 700; font-size: 0.88rem; color: #1E293B; margin-bottom: 6px;">Catatan untuk Kurir <span style="font-weight: 400; color: #64748B;">(Opsional)</span></label>
                <textarea name="catatan" class="form-control" rows="2" placeholder="Contoh: Sudah dikemas rapi, siap dijemput di gudang kebun."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 10px;">
                <button type="button" onclick="document.getElementById('kirimDetailModal').style.display='none'" style="background: #F1F5F9; color: #475569; border: none; padding: 10px 20px; border-radius: 10px; font-weight: 600; cursor: pointer;">Batal</button>
                <button type="submit" style="background: #059669; color: white; border: none; padding: 10px 22px; border-radius: 10px; font-weight: 700; cursor: pointer;">
                    <i class="fas fa-check me-1"></i> Konfirmasi Siap Kirim
                </button>
            </div>
        </form>
    </div>
</div>
@endsection