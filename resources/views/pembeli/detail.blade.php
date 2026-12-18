@extends('layouts.app22')
@section('title', 'Rincian Pesanan')

@section('content')
<div style="background-color: #f4f7f6; min-height: 100vh; padding-bottom: 90px; font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;">
    @php
        $statPembayaran = trim($pesanan->StatusPembayaran);
        $statPengiriman = trim(optional($pesanan->pengiriman)->StatusPesanan);
    
        if ($statPembayaran === 'Menunggu Verifikasi Admin' && !in_array($statPengiriman, ['Menyiapkan Barang', 'Barang Disiapkan', 'Petani Menyiapkan Barang', 'Di Proses', 'Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Pesanan Selesai', 'Selesai'])) {
            $statusPesanan = 'Menunggu Verifikasi Admin';
        } elseif (in_array($statPengiriman, ['Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Dalam Pengiriman'])) {
            $statusPesanan = 'Dikirim';
        } elseif ($statPengiriman === 'Diproses') {
            $statusPesanan = 'Diproses';
        } elseif (in_array($statPengiriman, ['Menyiapkan Barang', 'Barang Disiapkan', 'Petani Menyiapkan Barang', 'Di Proses']) || ($statPembayaran === 'Lunas' && !in_array($statPengiriman, ['Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Pesanan Selesai', 'Selesai', 'Dibatalkan', 'Ditolak']))) {
            $statusPesanan = 'Barang Disiapkan';
        } else {
            $statusPesanan = $statPengiriman ?: $statPembayaran;
        }
    
        $isPaid = !empty($pesanan->BuktiTransfer) || in_array($statPembayaran, ['Sudah Dibayar', 'Lunas', 'Dana Dicairkan']);
        $isConfirmed = !in_array($statusPesanan, ['Menunggu Pembayaran', 'Menunggu Verifikasi Admin', 'Belum Dibayar', 'Belum Bayar']) && $isPaid;
        $isShipped = in_array($statusPesanan, ['Dikirim', 'Dalam Pengiriman', 'Pesanan Selesai', 'Selesai']);
        $isDone = in_array($statusPesanan, ['Pesanan Selesai', 'Selesai']);
    @endphp
    
    {{-- HEADER KEMBALI (Background menyatu dengan halaman, tetap sticky saat di-scroll) --}}
    <div style="background-color: #f4f7f6; position: sticky; top: 0; z-index: 50; padding-top: 0">
        {{-- Padding bottom di-set 15px agar jarak ke kotak di bawahnya sama persis dengan jarak antar kotak --}}
        <div style="max-width: 600px; margin: 0 auto; padding: 0 15px 15px 15px; display: flex; align-items: center; gap: 15px;">
            <a href="{{ route('pembeli.riwayat') }}" style="color: #065f46; font-size: 1.25rem; text-decoration: none;">
                <i class="fas fa-arrow-left"></i>
            </a>
            <h1 style="margin: 0; font-size: 1.2rem; font-weight: 700; color: #111827;">Rincian Pesanan</h1>
        </div>
    </div>

    {{-- MAIN CONTENT --}}
    <div style="max-width: 600px; margin: 0 auto; padding: 0 15px 15px 15px;">
        
        {{-- BANNER STATUS PESANAN --}}
        <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <h3 style="margin: 0 0 5px 0; font-size: 1.1rem; color: #111827; font-weight: 700;">Status Transaksi</h3>
                <p style="margin: 0 0 8px 0; font-size: 0.85rem; color: #6b7280; font-weight: 600;">No. Pesanan: <span style="color: #111827;">{{ $pesanan->no_pesanan ?? '-' }}</span></p>
                
                @if(!$isPaid)
                    <p style="margin: 0; color: #ef4444; font-size: 0.9rem; font-weight: 600;">Menunggu Pembayaran</p>
                @elseif(optional($pesanan->pengiriman)->StatusPesanan === 'Menunggu Verifikasi Admin' || $statPembayaran === 'Menunggu Verifikasi Admin')
                    <p style="margin: 0; color: #f59e0b; font-size: 0.9rem; font-weight: 600;">Menunggu Admin TaniHub memverifikasi bukti transfer Anda</p>
                @elseif(optional($pesanan->pengiriman)->StatusPesanan === 'Kurir Ditugaskan')
                    <p style="margin: 0; color: #0284c7; font-size: 0.9rem; font-weight: 600;">Kurir ditugaskan dan sedang menuju lokasi petani untuk menjemput pesanan</p>
                @elseif(in_array(optional($pesanan->pengiriman)->StatusPesanan, ['Diproses', 'Menunggu Diproses', 'Barang Disiapkan', 'Menyiapkan Barang', 'Petani Menyiapkan Barang', 'Di Proses', 'Siap Dikirim']) || ($isPaid && !in_array(optional($pesanan->pengiriman)->StatusPesanan, ['Kurir Ditugaskan', 'Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Pesanan Selesai', 'Selesai', 'Dibatalkan', 'Ditolak'])))
                    <p style="margin: 0; color: #2563eb; font-size: 0.9rem; font-weight: 600;">Pembayaran diterima. Petani sedang memproses pesanan Anda</p>
                @elseif(in_array(optional($pesanan->pengiriman)->StatusPesanan, ['Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima']))
                    <p style="margin: 0; color: #10b981; font-size: 0.9rem; font-weight: 600;">Pesanan sedang dalam perjalanan ke alamat Anda</p>
                @elseif(optional($pesanan->pengiriman)->StatusPesanan === 'Pesanan Selesai')
                    <p style="margin: 0; color: #059669; font-size: 0.9rem; font-weight: 600;">Pesanan telah selesai. Terima kasih!</p>
                @else
                    <p style="margin: 0; color: #6b7280; font-size: 0.9rem; font-weight: 600;">{{ optional($pesanan->pengiriman)->StatusPesanan ?: $pesanan->StatusPembayaran }}</p>
                @endif
            </div>
            <i class="fas fa-clipboard-list" style="font-size: 2rem; color: #e5e7eb;"></i>
        </div>

        @php
            // Ambil data petani & profil dari penawaran
            $petani = $pesanan->penawaran->petani ?? $pesanan->penawaran->user ?? null;
            $profilPetani = $petani ? $petani->profile : null;
        @endphp

        {{-- Card Alamat Pengirim (Petani) --}}
        <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
            <h4 style="margin: 0 0 15px 0; font-size: 1rem; color: #1f2937; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-store" style="color: #10b981;"></i> Alamat Pengirim
            </h4>

            <div style="font-size: 0.95rem; margin-bottom: 6px;">
                <span style="font-weight: 700; color: #1e293b;">
                    {{ $profilPetani->NamaLengkap ?? $petani->username ?? 'Nama Petani' }}
                </span> 
                <span style="color: #64748b; font-size: 0.875rem; margin-left: 8px;">
                    {{ !empty($profilPetani->NoWhatsApp) ? '(+62) ' . ltrim($profilPetani->NoWhatsApp, '0') : '' }}
                </span>
            </div>
            
            <p style="margin: 0; line-height: 1.5; color: #475569; font-size: 0.9rem;">
                {{ $profilPetani?->alamat_lengkap ?: 'Alamat pengirim belum dilengkapi.' }}
            </p>
        </div>

        {{-- SEGMEN TIMELINE (Riwayat Proses) --}}
        <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
            <h4 style="margin: 0 0 15px 0; font-size: 1rem; color: #1f2937; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-stream" style="color: #10b981;"></i> Riwayat Transaksi
            </h4>
        
            {{-- Timeline Container --}}
            <div style="margin-left: 10px; border-left: 2px solid #e5e7eb; padding-left: 20px; position: relative;">
            
                {{-- 1. Penawaran Disetujui --}}
                <div style="position: relative; margin-bottom: 25px;">
                    <div style="position: absolute; left: -27px; top: 2px; width: 12px; height: 12px; border-radius: 50%; background: #10b981; border: 2px solid white; box-shadow: 0 0 0 2px #10b981;"></div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #1f2937; margin-bottom: 2px;">Pesanan Dibuat</div>
                    <div style="font-size: 0.85rem; color: #6b7280;">Menunggu pembayaran atau verifikasi admin.</div>
                    <div style="font-size: 0.8rem; color: #9ca3af; margin-top: 2px;">{{ \Carbon\Carbon::parse($pesanan->created_at)->translatedFormat('d M Y - H:i') }}</div>
                </div>

                {{-- 2. Pembayaran Dikonfirmasi --}}
                <div style="position: relative; margin-bottom: 25px; opacity: {{ $isConfirmed ? '1' : '0.4' }};">
                    <div style="position: absolute; left: -27px; top: 2px; width: 12px; height: 12px; border-radius: 50%; background: {{ $isConfirmed ? '#10b981' : '#d1d5db' }}; border: 2px solid white; box-shadow: 0 0 0 2px {{ $isConfirmed ? '#10b981' : '#d1d5db' }};"></div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #1f2937; margin-bottom: 2px;">Pembayaran Dikonfirmasi</div>
                    <div style="font-size: 0.85rem; color: #6b7280;">Pembayaran berhasil diverifikasi. Pesanan sedang dikemas.</div>
                </div>

                {{-- 3. Pesanan Dikirim --}}
                <div style="position: relative; margin-bottom: 25px; opacity: {{ $isShipped ? '1' : '0.4' }};">
                    <div style="position: absolute; left: -27px; top: 2px; width: 12px; height: 12px; border-radius: 50%; background: {{ $isShipped ? '#10b981' : '#d1d5db' }}; border: 2px solid white; box-shadow: 0 0 0 2px {{ $isShipped ? '#10b981' : '#d1d5db' }};"></div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #1f2937; margin-bottom: 2px;">Pesanan Dikirim</div>
                    <div style="font-size: 0.85rem; color: #6b7280;">Barang sedang dalam perjalanan menuju lokasi Anda.</div>
                </div>

                {{-- 4. Pesanan Selesai --}}
                <div style="position: relative; opacity: {{ $isDone ? '1' : '0.4' }};">
                    <div style="position: absolute; left: -27px; top: 2px; width: 12px; height: 12px; border-radius: 50%; background: {{ $isDone ? '#10b981' : '#d1d5db' }}; border: 2px solid white; box-shadow: 0 0 0 2px {{ $isDone ? '#10b981' : '#d1d5db' }};"></div>
                    <div style="font-size: 0.95rem; font-weight: 700; color: #1f2937; margin-bottom: 2px;">Pesanan Selesai</div>
                    <div style="font-size: 0.85rem; color: #6b7280;">Barang telah Anda terima.</div>
                    @if($isDone)
                        <div style="font-size: 0.8rem; color: #9ca3af; margin-top: 2px;">{{ \Carbon\Carbon::parse($pesanan->updated_at)->translatedFormat('d M Y - H:i') }}</div>
                    @endif
                </div>
                
            </div>
        </div>

        {{-- KARTU PELACAKAN RESI KURIR INTERNAL --}}
        @if($pesanan->pengiriman && ($pesanan->pengiriman->no_resi || $pesanan->pengiriman->kurir))
        @php
            $kurirUser = $pesanan->pengiriman->kurir;
            $namaKurir = $kurirUser ? ($kurirUser->kurir->NamaLengkap ?? $kurirUser->profile->NamaLengkap ?? $kurirUser->username) : null;
            $waKurir = $kurirUser ? ($kurirUser->kurir->NoWhatsApp ?? $kurirUser->profile->NoWhatsApp ?? null) : null;
            $kendaraanKurir = $kurirUser ? ($kurirUser->kurir->jenis_kendaraan ?? null) : null;
        @endphp
        <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; margin-bottom: 12px;">
                <div>
                    <span style="font-size: 0.72rem; text-transform: uppercase; font-weight: 700; color: #15803d; background: #dcfce7; padding: 3px 8px; border-radius: 6px;">
                        <i class="fas fa-truck-fast"></i> Kurir Internal Tani Harvest
                    </span>
                    @if($pesanan->pengiriman->no_resi)
                        <div style="font-size: 1.05rem; font-weight: 800; color: #1e293b; margin-top: 5px;">
                            {{ $pesanan->pengiriman->no_resi }}
                        </div>
                    @endif
                </div>
                @if($pesanan->pengiriman->no_resi)
                    <a href="{{ route('lacak.resi', ['resi' => $pesanan->pengiriman->no_resi]) }}" target="_blank" style="font-size: 0.85rem; font-weight: 700; color: #166534; text-decoration: none; border: 1px solid #166534; padding: 6px 14px; border-radius: 20px;">
                        <i class="fas fa-search-location"></i> Lacak
                    </a>
                @endif
            </div>

            {{-- Info Nama Kurir --}}
            @if($namaKurir)
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; margin-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 38px; height: 38px; border-radius: 50%; background: #dcfce7; color: #166534; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-id-badge"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.75rem; color: #64748b; font-weight: 600;">Kurir Pengantar</div>
                            <div style="font-size: 0.95rem; font-weight: 700; color: #1e293b;">
                                {{ $namaKurir }}
                                @if($kendaraanKurir)
                                    <span style="font-size: 0.78rem; font-weight: 600; color: #64748b;">({{ $kendaraanKurir }})</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @if($waKurir)
                        <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $waKurir)) }}" target="_blank" style="font-size: 0.8rem; font-weight: 700; color: #16a34a; text-decoration: none; background: #dcfce7; padding: 6px 12px; border-radius: 20px; white-space: nowrap;">
                            <i class="fab fa-whatsapp"></i> Hubungi
                        </a>
                    @endif
                </div>
            @endif

            @if($pesanan->pengiriman->tracking && $pesanan->pengiriman->tracking->count() > 0)
                <div style="margin-top: 10px;">
                    <h5 style="font-size: 0.85rem; font-weight: 700; color: #334155; margin-bottom: 10px;">Riwayat Posisi Barang:</h5>
                    <div style="border-left: 2px solid #e2e8f0; margin-left: 6px; padding-left: 15px;">
                        @foreach($pesanan->pengiriman->tracking as $tr)
                            <div style="position: relative; margin-bottom: 15px;">
                                <div style="position: absolute; left: -21px; top: 2px; width: 10px; height: 10px; border-radius: 50%; background: {{ $loop->last ? '#16a34a' : '#94a3b8' }};"></div>
                                <div style="font-size: 0.85rem; font-weight: 700; color: #1e293b;">{{ $tr->status_log }}</div>
                                <div style="font-size: 0.75rem; color: #94a3b8;">{{ \Carbon\Carbon::parse($tr->waktu_scan)->translatedFormat('d M Y, H:i') }} WIB</div>
                                @if($tr->foto_bukti)
                                    <div style="margin-top: 4px;">
                                        <a href="{{ asset('storage/' . $tr->foto_bukti) }}" target="_blank" style="font-size: 0.75rem; color: #166534; text-decoration: none; font-weight: 600;">
                                            <i class="fas fa-image"></i> Lihat Foto Bukti
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
        @endif

        {{-- ALAMAT PENGIRIMAN --}}
        <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
            <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                <i class="fas fa-map-marker-alt" style="color: #10b981; font-size: 1.2rem; margin-top: 2px;"></i>
                <div>
                    <h4 style="margin: 0 0 5px 0; font-size: 1rem; color: #1f2937; font-weight: 700;">Alamat</h4>
                    <p style="margin: 0 0 5px 0; font-size: 0.95rem; font-weight: 600; color: #374151;">{{ auth()->user()->profile->NamaLengkap }} | {{ auth()->user()->profile->NoWhatsApp ?? '-' }}</p>
                    <p style="margin: 0; font-size: 0.9rem; color: #6b7280; line-height: 1.5;">{{ auth()->user()->profile?->alamat_lengkap ?: 'Alamat belum diatur' }}</p>
                </div>
            </div>
        </div>

        {{-- DETAIL PRODUK & PETANI --}}
        <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px; border-bottom: 1px solid #f3f4f6; padding-bottom: 10px;">
                <i class="fas fa-store" style="color: #6b7280;"></i>
                <span style="font-weight: 700; color: #374151;">{{ $pesanan->penawaran->petani->username }}</span>
            </div>

            <div style="display: flex; gap: 15px;">
                <div style="width: 70px; height: 70px; border-radius: 8px; border: 1px solid #e5e7eb; overflow: hidden; background: #f9fafb; flex-shrink: 0;">
                    @if($pesanan->penawaran->Gambar)
                        <img src="{{ asset($pesanan->penawaran->Gambar) }}" style="width: 100%; height: 100%; object-fit: cover;">
                    @else
                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #9ca3af;"><i class="fas fa-image"></i></div>
                    @endif
                </div>
                <div style="flex-grow: 1;">
                    <h5 style="margin: 0 0 5px 0; font-size: 1.05rem; font-weight: 700; color: #1f2937;">{{ $pesanan->penawaran->permintaan->komoditas->namatanaman ?? '-'}}</h5>
                    <p style="margin: 0; font-size: 0.9rem; color: #6b7280;">Jumlah: {{ $pesanan->penawaran->JumlahTawar }} Kg</p>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 5px;">
                        <span style="font-weight: 600; color: #1f2937; font-size: 0.95rem;">Rp {{ number_format($pesanan->penawaran->HargaTawar, 0, ',', '.') }} <small style="color: #6b7280; font-weight: 400;">/kg</small></span>
                    </div>
                </div>
            </div>
        </div>

        {{-- RINCIAN PEMBAYARAN KEUANGAN --}}
        <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
            <h4 style="margin: 0 0 15px 0; font-size: 1rem; color: #1f2937; font-weight: 700;">Rincian Pembayaran</h4>
            
            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span style="color: #6b7280; font-size: 0.95rem;">Total Harga Barang</span>
                <span style="color: #374151; font-size: 0.95rem; font-weight: 500;">Rp {{ number_format($pesanan->hak_petani, 0, ',', '.') }}</span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span style="color: #6b7280; font-size: 0.95rem;">Biaya Pengiriman (Kurir)</span>
                <span style="color: #374151; font-size: 0.95rem; font-weight: 500;">Rp {{ number_format($pesanan->hak_kurir, 0, ',', '.') }}</span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 10px;">
                <span style="color: #6b7280; font-size: 0.95rem;">Biaya Layanan (2%)</span>
                <span style="color: #374151; font-size: 0.95rem; font-weight: 500;">Rp {{ number_format($pesanan->hak_admin, 0, ',', '.') }}</span>
            </div>
            
            <div style="border-top: 1px dashed #e5e7eb; padding-top: 15px; margin-top: 5px; display: flex; justify-content: space-between; align-items: center;">
                <span style="color: #1f2937; font-size: 1rem; font-weight: 700;">Total Tagihan</span>
                <span style="color: #2a7a43; font-size: 1.2rem; font-weight: 800;">Rp {{ number_format($pesanan->TotalBayar, 0, ',', '.') }}</span>
            </div>
        </div>

        
        {{-- BANTUAN REFUND hanya tersedia selama status pesanan Diproses atau sudah memiliki refund --}}
        @if(strtolower($statPengiriman) === 'diproses' || $pesanan->refunds->isNotEmpty())

            @php
                $refundTerakhir = $pesanan->refunds->sortByDesc('idRefund')->first();
            @endphp

            <div style="background: white; border-radius: 12px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.03);">
                <div style="display:flex; align-items:flex-start; gap:12px;">
                    <i class="fas fa-life-ring" style="color:#2a7a43; font-size:1.15rem; margin-top:2px;"></i>

                    <div style="flex:1;">
                        <h4 style="margin:0 0 7px; font-size:1rem; color:#1f2937; font-weight:700;">
                            Bantuan Pesanan
                        </h4>

                        <p style="margin:0 0 14px; color:#6b7280; font-size:.9rem; line-height:1.5;">
                            Jika dalam 1 hari setelah pembayaran Petani belum mengirimkan barang, Anda dapat mengajukan refund 100%.
                        </p>

                        {{-- Tampilkan informasi apabila sudah ada pengajuan refund --}}
                        @if($refundTerakhir)
                            <div style="padding:11px 13px; border-radius:9px; background:#f0fdf4; color:#166534; font-size:.9rem;">

                                <div>
                                    Status refund:
                                    <strong>{{ $refundTerakhir->status_refund }}</strong>
                                </div>

                                @if($refundTerakhir->status_refund === 'Berhasil')
                                    <div class="small mt-2">
                                        Refund 100% telah dikonfirmasi oleh Admin.
                                    </div>
                                @endif

                                @if($refundTerakhir->catatan_admin)
                                    <div class="small mt-2">
                                        Catatan Admin: {{ $refundTerakhir->catatan_admin }}
                                    </div>
                                @endif

                                {{-- Bukti pengembalian dana --}}
                                @if($refundTerakhir->status_refund === 'Berhasil' && $refundTerakhir->bukti_refund)

                                    <div class="mt-3 pt-3" style="border-top:1px solid #bbf7d0;">
                                        <div class="fw-bold mb-2">
                                            Bukti Pengembalian Dana
                                        </div>

                                        @php
                                            $fileRefund = $refundTerakhir->bukti_refund;
                                            $ekstensiRefund = strtolower(pathinfo($fileRefund, PATHINFO_EXTENSION));
                                            $urlRefund = asset('storage/' . $fileRefund);
                                        @endphp

                                        @if(in_array($ekstensiRefund, ['jpg', 'jpeg', 'png']))
                                            <a href="{{ $urlRefund }}" target="_blank">
                                                <img src="{{ $urlRefund }}" alt="Bukti Transfer Refund"
                                                    style="max-width:100%; max-height:300px; border-radius:8px; border:1px solid #bbf7d0;">
                                            </a>

                                            <div class="small mt-2">
                                                Klik gambar untuk melihat ukuran penuh.
                                            </div>

                                        @elseif($ekstensiRefund === 'pdf')
                                            <a href="{{ $urlRefund }}" target="_blank"
                                                style="display:inline-block; background:white; color:#166534; padding:9px 13px; border-radius:7px; text-decoration:none; border:1px solid #bbf7d0;">
                                                <i class="fas fa-file-pdf me-1"></i>
                                                Lihat Bukti Transfer PDF
                                            </a>
                                        @endif
                                    </div>

                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif


    {{-- FIXED BOTTOM BAR UNTUK TOMBOL AKSI UTAMA --}}
    <div style="position: fixed; bottom: 0; width: 100%; background: white; border-top: 1px solid #e5e7eb; padding: 15px 20px; box-shadow: 0 -4px 6px rgba(0,0,0,0.02); display: flex; justify-content: center; z-index: 50;">
        <div style="max-width: 600px; width: 100%; display: flex; gap: 10px;">
            
            @if(in_array($statPembayaran, ['Belum Bayar', 'Belum Dibayar']))
                <form method="POST" action="{{ route('pembayaran.start', $pesanan->idTawar) }}" style="flex:1; margin:0;">
                    @csrf
                    <button type="submit" style="width:100%; background:#ef4444; color:white; padding:14px 0; border:0; border-radius:8px; font-weight:700; font-size:1rem;">Lanjutkan Pembayaran</button>
                </form>
            @elseif($statPembayaran === 'Kedaluwarsa')
                <button disabled style="flex: 1; background: #f3f4f6; color: #9ca3af; border: none; padding: 14px 0; border-radius: 8px; font-weight: 700; font-size: 1rem;">Tagihan Kedaluwarsa</button>
            @elseif(in_array(optional($pesanan->pengiriman)->StatusPesanan, ['Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima']))
                <button onclick="document.getElementById('modalUlasanDetail').style.display='flex'" style="flex: 1; background: #2a7a43; color: white; border: none; padding: 14px 0; border-radius: 8px; font-weight: 700; font-size: 1rem; cursor: pointer;">
                    Pesanan Diterima
                </button>
            @elseif(in_array(optional($pesanan->pengiriman)->StatusPesanan, ['Pesanan Selesai', 'Selesai']))
                <button disabled style="flex: 1; background: #f3f4f6; color: #9ca3af; border: none; padding: 14px 0; border-radius: 8px; font-weight: 700; font-size: 1rem;">
                    Transaksi Selesai
                </button>
            @else
                <button disabled style="flex: 1; background: #f3f4f6; color: #9ca3af; border: none; padding: 14px 0; border-radius: 8px; font-weight: 700; font-size: 1rem;">
                    Menunggu Proses
                </button>
            @endif
            
        </div>
    </div>
</div>

{{-- MODAL ULASAN SAAT KLIK PESANAN DITERIMA --}}
<div id="modalUlasanDetail" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 999; align-items: center; justify-content: center;">
    <div style="background: white; padding: 25px; border-radius: 16px; width: 90%; max-width: 400px; text-align: center; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
        <h4 style="margin: 0 0 10px 0; color: #1f2937; font-weight: 700;">Pesanan Diterima</h4>
        
        <form action="{{ route('pembeli.pesanan.selesai', $pesanan->idPembayaran) }}" method="POST">
            @csrf
            <div style="display: flex; gap: 12px;">
                <button type="button" onclick="document.getElementById('modalUlasanDetail').style.display='none'" style="background: #f3f4f6; color: #4b5563; border: none; padding: 12px 0; border-radius: 8px; font-weight: 700; cursor: pointer; flex: 1; transition: 0.2s;">
                    Batal
                </button>
                <button type="submit" style="background: #2a7a43; color: white; border: none; padding: 12px 0; border-radius: 8px; font-weight: 700; cursor: pointer; flex: 1; box-shadow: 0 4px 6px rgba(42,122,67,0.2); transition: 0.2s;">
                    Selesaikan Pesanan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const starsDetail = document.querySelectorAll('.star-btn-detail');
    const ratingInputDetail = document.getElementById('ratingInputDetail');

    starsDetail.forEach(star => {
        star.addEventListener('click', function() {
            let value = this.getAttribute('data-value');
            ratingInputDetail.value = value;
            
            starsDetail.forEach(s => {
                if (s.getAttribute('data-value') <= value) {
                    s.style.color = '#fbbf24'; 
                    s.style.transform = 'scale(1.1)'; 
                } else {
                    s.style.color = '#e5e7eb'; 
                    s.style.transform = 'scale(1)';
                }
            });
        });
    });
</script>
@endsection
