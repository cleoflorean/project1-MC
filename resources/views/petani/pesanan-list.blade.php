@forelse($dataPesanan as $pesanan)
<div class="tc-premium-container bg-white border-0 shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
    
    {{-- Header Kartu: Toko & Status --}}
    <div class="d-flex justify-content-between align-items-center p-3 border-bottom" style="background-color: #fafafa;">
        <div class="d-flex align-items-center gap-2">
            <i class="fas fa-store text-secondary fs-5"></i>
            <span class="fw-bold text-dark fs-6">{{ $pesanan->penawaran->permintaan->user->username ?? 'Tidak Diketahui' }}</span>
        </div>
        
        <div class="text-end">
            @php 
                $statPengiriman = trim(optional($pesanan->pengiriman)->StatusPesanan ?? '');
                $statPembayaran = trim($pesanan->StatusPembayaran ?? '');
                $isExpired = $statPembayaran === 'Kedaluwarsa';
                if ($isExpired || in_array($statPengiriman, ['Dibatalkan', 'Ditolak']) || in_array($statPembayaran, ['Dibatalkan', 'Ditolak'])) {
                    $statusPesanan = 'Dibatalkan';
                } elseif (in_array($statPengiriman, ['Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima'])) {$statusPesanan = 'Menunggu Pesanan Diterima';
                } elseif ($statPengiriman === 'Kurir Ditugaskan') {$statusPesanan = 'Kurir Ditugaskan';
                } elseif ($statPengiriman === 'Siap Dikirim') {$statusPesanan = 'Siap Dikirim';
                } elseif (in_array($statPengiriman, ['Menyiapkan Barang', 'Barang Disiapkan', 'Petani Menyiapkan Barang', 'Di Proses', 'Diproses', 'Menunggu Diproses']) || (in_array($statPembayaran, ['Lunas', 'Sudah Dibayar', 'Dana Dicairkan']) && !in_array($statPengiriman, ['Siap Dikirim', 'Kurir Ditugaskan', 'Dikirim', 'Menunggu Diterima', 'Menunggu Pesanan Diterima', 'Pesanan Selesai', 'Selesai', 'Dibatalkan', 'Ditolak']))) {$statusPesanan = 'Diproses';
                } elseif (!empty($statPengiriman) && !in_array($statPengiriman, ['Menunggu Pembayaran'])) {
                    $statusPesanan =$statPengiriman;
                } else {
                    $statusPesanan =$statPembayaran;
                }
            @endphp
            
            @if(in_array($statusPesanan, ['Belum Bayar', 'Belum Dibayar', 'Menunggu Pembayaran', 'Menunggu Verifikasi Admin']))
                <span class="text-warning fw-bold small text-uppercase"><i class="fas fa-clock me-1"></i> Menunggu Pembayaran</span>
            @elseif(in_array($statusPesanan, ['Pesanan Selesai', 'Selesai']))
                <span class="text-success fw-bold small text-uppercase"><i class="fas fa-check-circle me-1"></i> Selesai</span>
            @elseif(in_array($statusPesanan, ['Dibatalkan', 'Ditolak']))
                <span class="text-danger fw-bold small text-uppercase"><i class="fas fa-ban me-1"></i> {{ $isExpired ? 'Dibatalkan (Pembayaran Kedaluwarsa)' : 'Dibatalkan' }}</span>
            @elseif($statusPesanan === 'Diproses')
                <span class="text-primary fw-bold small text-uppercase"><i class="fas fa-box-open me-1"></i> Diproses</span>
            @elseif($statusPesanan === 'Siap Dikirim')
                <span class="text-warning fw-bold small text-uppercase"><i class="fas fa-box me-1"></i> Siap Dikirim (Menunggu Kurir)</span>
            @elseif($statusPesanan === 'Kurir Ditugaskan')
                <span class="text-primary fw-bold small text-uppercase"><i class="fas fa-user-check me-1"></i> Kurir Ditugaskan</span>
            @elseif(in_array($statusPesanan, ['Menunggu Pesanan Diterima', 'Dikirim', 'Sedang Dikirim']))
                <span class="text-info fw-bold small text-uppercase"><i class="fas fa-truck me-1"></i> Dikirim</span>
            @else
                <span class="text-success fw-bold small text-uppercase">{{ $statusPesanan }}</span>
            @endif
        </div>
    </div>

    {{-- Body Kartu: Detail Produk --}}
    <div class="p-3 shadow-sm-hover transition-all" style="background-color: #ffffff;">
        <div class="row align-items-center">
            <div class="col-auto">
                <div class="rounded-3 border overflow-hidden bg-light d-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">
                    @if($pesanan->penawaran->Gambar)
                        <img src="{{ asset($pesanan->penawaran->Gambar) }}" style="width: 100%; height: 100%; object-fit: cover;" alt="Produk">
                    @else
                        <i class="fas fa-box fa-2x text-muted opacity-50"></i>
                    @endif
                </div>
            </div>
            <div class="col">
                <h5 class="fw-bold text-dark mb-1 fs-5">{{ $pesanan->penawaran->permintaan->komoditas->namatanaman ?? 'Tanaman Terhapus' }}</h5>
                <p class="mb-1 text-secondary small">
                    <span class="fw-bold">No. Pesanan:</span> {{ $pesanan->no_pesanan ?? '-' }}
                </p>
                <p class="mb-1 text-secondary small">
                    <i class="bi bi-box me-1"></i> {{ number_format($pesanan->penawaran->JumlahTawar, 0, ',', '.') }} Kg
                </p>
            </div>
            <div class="col-auto text-end">
                <div class="text-dark small mb-1">Harga Satuan</div>
                <div class="fw-semibold text-dark">
                    Rp {{ number_format($pesanan->penawaran->HargaTawar, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    {{-- Footer Kartu: Total & Aksi --}}
    <div class="p-3" style="background-color: #fafafa;">
        <div class="d-flex justify-content-end align-items-center mb-3 flex-wrap gap-2">
            @if($pesanan->StatusPembayaran === 'Dana Dicairkan')
                <span class="badge rounded-pill px-3 py-1" style="background: #ecfdf5; color: #047857; border: 1px solid #bbf7d0; font-size: 0.75rem;">
                    <i class="fas fa-check-double me-1"></i> Dana Otomatis Cair
                </span>
            @endif
            <span class="text-secondary me-1 small">Hak Pendapatan Petani:</span>
            <span class="fs-5 fw-bold text-success">Rp {{ number_format($pesanan->hak_petani, 0, ',', '.') }}</span>
        </div>
        
        <div class="d-flex justify-content-end align-items-center gap-2 border-top pt-3">
            <a href="{{ route('petani.pesanan.detail', $pesanan->idPembayaran) }}" class="btn btn-outline-secondary px-4 fw-semibold rounded-pill bg-white">
                Lihat Rincian
            </a>

            @if(in_array($statusPesanan, ['Belum Bayar', 'Belum Dibayar', 'Menunggu Pembayaran', 'Menunggu Verifikasi Admin']))
                <div class="btn btn-light text-warning fw-bold border-warning px-4 rounded-pill disabled" style="opacity: 1; background: #fffbeb;">
                    <i class="fas fa-clock me-1"></i> Menunggu Pembayaran
                </div>
            @elseif($statusPesanan === 'Diproses')
                <button type="button"
                        class="btn btn-premium px-4 fw-bold rounded-pill shadow-sm"
                        onclick="bukaModalKirim('{{ route('petani.pesanan.kirim', $pesanan->idPembayaran) }}', '{{ $pesanan->penawaran->permintaan->komoditas->namatanaman ?? 'Komoditas' }}')">
                    <i class="fas fa-camera me-1"></i> Siap Kirim
                </button>
            @elseif($statusPesanan === 'Siap Dikirim')
                <button type="button" disabled class="btn btn-warning text-dark px-4 fw-bold rounded-pill disabled" style="cursor: not-allowed; opacity: 0.85;">
                    <i class="fas fa-truck-loading me-1"></i> Menunggu Kurir
                </button>
            @elseif($statusPesanan === 'Kurir Ditugaskan')
                <button type="button" disabled class="btn btn-info text-white px-4 fw-bold rounded-pill disabled" style="cursor: not-allowed; opacity: 0.9;">
                    <i class="fas fa-user-check me-1"></i> Kurir Menuju Lokasi
                </button>
            @elseif(in_array($statusPesanan, ['Dikirim', 'Menunggu Pesanan Diterima', 'Sedang Dikirim']))
                <button type="button" disabled class="btn btn-secondary px-4 fw-bold rounded-pill disabled" style="cursor: not-allowed; opacity: 0.8;">
                    <i class="fas fa-clock me-1"></i> Menunggu Pesanan Diterima
                </button>
            @elseif(in_array($statusPesanan, ['Pesanan Selesai', 'Selesai']))
                @if($pesanan->ulasan)
                    <button type="button" 
                            class="btn btn-warning px-4 fw-bold rounded-pill shadow-sm text-dark"
                            data-rating="{{ $pesanan->ulasan->Rating }}"
                            data-ulasan="{{ $pesanan->ulasan->Ulasan }}"
                            data-media="{{ $pesanan->ulasan->MediaUlasan ? asset('storage/' . $pesanan->ulasan->MediaUlasan) : '' }}"
                            data-pembeli="{{ $pesanan->penawaran->permintaan->user->username ?? 'Pembeli' }}"
                            onclick="bukaModalRating(this)">
                        <i class="fas fa-star me-1"></i> Lihat Rating
                    </button>
                @else
                    <span class="text-muted small fst-italic px-3">
                        Belum ada ulasan
                    </span>
                @endif
            @elseif(in_array($statusPesanan, ['Dibatalkan', 'Ditolak']))
                <button type="button" disabled class="btn btn-outline-danger px-4 fw-bold rounded-pill disabled" style="cursor: not-allowed; opacity: 0.8;">
                    {{ $isExpired ? 'Dibatalkan (Kedaluwarsa)' : 'Dibatalkan' }}
                </button>
            @endif
        </div>
    </div>
</div>
@empty
<div class="tc-empty-state py-5 text-center bg-white rounded-4 shadow-sm border-0 mt-4">
    <div class="bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
        <i class="fas fa-box-open fs-1 text-muted opacity-50"></i>
    </div>
    <h5 class="fw-bold text-dark">Belum ada pesanan</h5>
    <p class="text-muted">Pesanan yang masuk akan tampil di sini.</p>
</div>
@endforelse