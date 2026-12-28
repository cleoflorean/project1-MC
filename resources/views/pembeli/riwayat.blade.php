@extends('layouts.app22')
@section('title', 'Riwayat Transaksi Saya')

@section('content')
<div class="th-container th-page">

    <!-- Header -->
    <header class="th-page-header mb-4">
        <div>
            <h1 class="th-heading th-page-title">Riwayat Transaksi</h1>
            <p class="th-page-sub">Pantau status pembayaran dan pengiriman pesanan Anda.</p>
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show th-alert" role="alert">
            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show th-alert" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @php
        $currentStatus = request()->query('status', 'semua');

        $filteredRiwayat = $riwayat->filter(function($pesanan) use ($currentStatus) {

            $statPembayaran = strtolower(trim($pesanan->StatusPembayaran ?? ''));
            $statPengiriman = strtolower(trim(optional($pesanan->pengiriman)->StatusPesanan ?? ''));
            $statusMidtrans = strtolower(trim($pesanan->transaction_status ?? ''));
            $refundTerakhir = $pesanan->refunds->sortByDesc('idRefund')->first();
            $adaRefund = $refundTerakhir !== null;

            // Pembayaran berhasil melalui Midtrans atau pembayaran manual
            $sudahDibayar = in_array($statPembayaran, ['sudah dibayar', 'lunas', 'dana dicairkan'])
                || $statusMidtrans === 'settlement';

            $belumBayar = !$sudahDibayar &&
                in_array($statPembayaran, [
                    'menunggu pembayaran',
                    'belum bayar',
                    'belum dibayar'
                ]);
            $menungguVerifikasi = in_array($statPembayaran, [
                'menunggu verifikasi admin',
                'menunggu verifikasi'
            ]);

            $statusSelesai = in_array($statPengiriman, [
                'pesanan selesai', 'selesai'
            ]);

            $statusDikirim = in_array($statPengiriman, [
                'dikirim',
                'menunggu diterima',
                'menunggu pesanan diterima'
            ]);

            $statusBatal = in_array($statPengiriman, [
                'dibatalkan', 'ditolak'
            ]) || in_array($statPembayaran, [
                'ditolak', 'dibatalkan', 'kedaluwarsa'
            ]);

            $statusProses = in_array($statPengiriman, [
                'menunggu diproses',
                'menyiapkan barang',
                'barang disiapkan',
                'petani menyiapkan barang',
                'di proses'
            ]);

            // Pesanan yang memiliki pengajuan refund masuk kelompok Refund.
            if ($currentStatus === 'refund') {
                return $adaRefund;
            }

            // Pesanan refund tidak ditampilkan kembali pada kelompok status lainnya.
            if ($currentStatus !== 'semua' && $adaRefund) {
                return false;
            }

            if ($currentStatus == 'belum-bayar') {
                return $belumBayar;
            }

            if ($currentStatus == 'diproses') {
                return $menungguVerifikasi ||
                    ($sudahDibayar && !$statusDikirim && !$statusSelesai && !$statusBatal) ||
                    $statusProses;
            }

            if ($currentStatus == 'dikirim') {
                return $statusDikirim;
            }

            if ($currentStatus == 'selesai') {
                return $statusSelesai;
            }

            return true;
        });
    @endphp

    <!-- TABS NAVIGASI -->
    <div class="th-tabs-pill">
        <a href="?status=semua" class="th-tab-item {{ $currentStatus == 'semua' ? 'active' : '' }}">Semua</a>
        <a href="?status=belum-bayar" class="th-tab-item {{ $currentStatus == 'belum-bayar' ? 'active' : '' }}">Belum Bayar</a>
        <a href="?status=diproses" class="th-tab-item {{ $currentStatus == 'diproses' ? 'active' : '' }}">Sedang Diproses</a>
        <a href="?status=dikirim" class="th-tab-item {{ $currentStatus == 'dikirim' ? 'active' : '' }}">Dikirim</a>
        <a href="?status=selesai" class="th-tab-item {{ $currentStatus == 'selesai' ? 'active' : '' }}">Selesai</a>
        <a href="?status=refund" class="th-tab-item {{ $currentStatus == 'refund' ? 'active' : '' }}">Refund</a>
    </div>

    <!-- DAFTAR TRANSAKSI -->
    @forelse($filteredRiwayat as $pesanan)

    @php
        // Ambil status di awal agar mudah dipanggil di bawah
        $statPembayaran = strtolower(trim($pesanan->StatusPembayaran ?? ''));
        $statPengiriman = strtolower(trim(optional($pesanan->pengiriman)->StatusPesanan ?? ''));
        $statusMidtrans = strtolower(trim($pesanan->transaction_status ?? ''));
        $refundTerakhir = $pesanan->refunds->sortByDesc('idRefund')->first();

        $sudahDibayar = in_array($statPembayaran, ['sudah dibayar', 'lunas', 'dana dicairkan'])
            || $statusMidtrans === 'settlement';

        $belumBayar = !$sudahDibayar && in_array($statPembayaran, [
            'menunggu pembayaran',
            'belum bayar',
            'belum dibayar'
        ]);
    @endphp

    <div class="th-tx-card">

        <!-- Header Toko & Status -->
        <div class="th-tx-head">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="th-chip th-chip-solid-green">Mitra Petani</span>
                <span class="fw-bold text-dark me-1">{{ $pesanan->penawaran->petani->username ?? 'Nama Petani' }}</span>

                <!-- Fitur Chat Ke WhatsApp -->
                @php
                    $noWa = $pesanan->penawaran->petani->profile->NoWhatsApp ?? '';
                    if(strpos($noWa, '0') === 0) {
                        $noWa = '62' . substr($noWa, 1);
                    }
                    $namaKomoditas = $pesanan->penawaran->permintaan->komoditas->namatanaman ?? 'produk ini';
                    $pesanWa = "Halo, saya ingin bertanya mengenai pesanan saya untuk {$namaKomoditas}.";
                @endphp

                <a href="https://wa.me/{{ $noWa }}?text={{ urlencode($pesanWa) }}" target="_blank" class="th-btn th-btn-sm th-btn-outline-green">
                    <i class="fab fa-whatsapp"></i> Chat
                </a>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- PERBAIKAN LOGIKA STATUS UNTUK LABEL -->
                @if($refundTerakhir)
                    <span class="th-chip th-chip-amber">
                        Refund - {{ $refundTerakhir->status_refund }}
                    </span>

                @elseif($belumBayar)
                    <span class="text-danger fw-semibold" style="font-size: 0.85rem;">
                        <i class="fas fa-exclamation-circle me-1"></i> Menunggu Pembayaran.
                    </span>
                    <span class="th-chip th-chip-danger">Belum bayar</span>

                @elseif(in_array($statPengiriman, [
                    'menunggu diproses',
                    'menyiapkan barang',
                    'barang disiapkan',
                    'petani menyiapkan barang',
                    'di proses'
                ]))
                    <span class="th-chip th-chip-blue">Diproses</span>

                @elseif(in_array($statPengiriman, [
                    'dikirim',
                    'menunggu diterima',
                    'menunggu pesanan diterima'
                ]))
                    <span class="fw-semibold" style="font-size: 0.85rem; color: var(--th-amber-text);">
                        <i class="fas fa-truck me-1"></i> Pesanan dalam perjalanan.
                    </span>
                    <span class="th-chip th-chip-amber">Dikirim</span>

                @elseif(in_array($statPengiriman, ['pesanan selesai', 'selesai']))
                    <span class="th-chip th-chip-green">Selesai</span>

                @elseif($sudahDibayar)
                    <span class="fw-semibold" style="font-size: 0.85rem; color: var(--th-green);">
                        <i class="fas fa-check-circle me-1"></i> Pembayaran berhasil.
                    </span>
                    <span class="th-chip th-chip-blue">Sudah dibayar</span>

                @elseif($statPembayaran === 'kedaluwarsa' || in_array($statPengiriman, ['dibatalkan', 'ditolak']) || in_array($statPembayaran, ['dibatalkan', 'ditolak']))
                    <span class="th-chip th-chip-danger">
                        {{ $statPembayaran === 'kedaluwarsa' ? 'Kedaluwarsa / Dibatalkan' : 'Dibatalkan' }}
                    </span>

                @else
                    <span class="th-chip th-chip-neutral">
                        {{ strtoupper($statPengiriman ?: $statPembayaran) }}
                    </span>
                @endif
            </div>
        </div>

        <!-- Body Produk -->
        <div class="th-tx-body">
            <!-- Foto Produk -->
            <div class="th-tx-thumb">
                @if(!empty($pesanan->penawaran?->Gambar))
                    <img src="{{ asset($pesanan->penawaran->Gambar) }}" alt="Foto Produk">
                @else
                    <div class="th-no-photo" style="font-size: 0.68rem; padding: 6px; gap: 4px;">
                        <i class="far fa-image" style="font-size: 1rem;"></i>
                        <span>Tidak ada foto</span>
                    </div>
                @endif
            </div>

            <!-- Detail Produk -->
            <div class="flex-grow-1">
                <h6 class="th-heading mb-1" style="font-size: 1.15rem;">{{ $pesanan->penawaran->permintaan->komoditas->namatanaman ?? 'Nama Tanaman Terhapus' }}</h6>
                <p class="mb-1 small" style="color: var(--th-muted);">No. Pesanan: <strong class="text-dark">{{ $pesanan->no_pesanan ?? '-' }}</strong></p>
                <p class="mb-0 small" style="color: var(--th-muted);">Kuantitas: {{ $pesanan->penawaran->JumlahTawar ?? 0 }} kg</p>
            </div>

            <!-- Harga Produk -->
            <div class="text-end ms-auto">
                <strong class="text-dark" style="font-size: 1rem;">Rp {{ number_format($pesanan->penawaran->HargaTawar ?? 0, 0, ',', '.') }}</strong><span class="th-offer-unit">/kg</span>
            </div>
        </div>

        <!-- Footer Total & Aksi -->
        <div class="th-tx-foot">
            <div class="d-flex align-items-baseline gap-2">
                <span style="color: var(--th-muted); font-size: 0.9rem;">Total</span>
                <span class="th-num" style="font-size: 1.55rem; color: var(--th-green);">Rp {{ number_format($pesanan->TotalBayar, 0, ',', '.') }}</span>
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2">
                <a href="{{ route('detail', $pesanan->idPembayaran) }}" class="th-btn th-btn-outline">Rincian</a>

                <!-- PERBAIKAN LOGIKA STATUS UNTUK TOMBOL AKSI -->
                @if($belumBayar)
                    <form method="POST" action="{{ route('pembayaran.start', $pesanan->idTawar) }}" class="m-0">
                        @csrf
                        <button type="submit" class="th-btn th-btn-primary">Lanjutkan Pembayaran</button>
                    </form>

                @elseif(in_array($statPengiriman, [
                    'dikirim',
                    'menunggu diterima',
                    'menunggu pesanan diterima'
                ]))
                    <form action="{{ route('pembeli.pesanan.selesai', $pesanan->idPembayaran) }}"
                        method="POST"
                        class="m-0"
                        onsubmit="return confirm('Selesaikan pesanan ini?')">
                        @csrf
                        <button type="submit" class="th-btn th-btn-primary">
                            Pesanan Diterima
                        </button>
                    </form>

                @elseif(in_array($statPengiriman, ['pesanan selesai', 'selesai']))
                    @if(!$pesanan->ulasan)
                        <button type="button"
                                class="th-btn th-btn-primary"
                                data-bs-toggle="modal"
                                data-bs-target="#modalUlasan-{{ $pesanan->idPembayaran }}">
                            Nilai
                        </button>
                    @else
                        <button type="button" class="th-btn th-btn-outline" disabled>
                            Sudah Dinilai
                        </button>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <!-- Modal Ulasan Bootstrap -->
    @if(in_array($statPengiriman, ['pesanan selesai', 'selesai']) && !$pesanan->ulasan)
    <div class="modal fade" id="modalUlasan-{{ $pesanan->idPembayaran }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content th-modal-content p-2">
                <div class="modal-header border-bottom-0">
                    <h5 class="modal-title th-heading">Nilai Produk</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center pt-0">
                    <form action="{{ route('pembeli.ulasan', $pesanan->idPembayaran) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="fs-1 text-warning mb-3" style="cursor: pointer;">
                            @for($i=1; $i<=5; $i++)
                                <i class="far fa-star star-btn-{{ $pesanan->idPembayaran }}" data-value="{{ $i }}" onclick="setRating({{ $pesanan->idPembayaran }}, {{ $i }})"></i>
                            @endfor
                        </div>
                        <input type="hidden" name="Rating" id="ratingInput-{{ $pesanan->idPembayaran }}" required>
                        <textarea name="Ulasan" class="form-control mb-3 rounded-3" rows="3" placeholder="Bagaimana kualitas produk ini?"></textarea>
                        <div class="mb-4 text-start">
                            <label class="th-btn th-btn-outline-green w-100 py-3" style="border-style: dashed;">
                                <i class="fas fa-camera fs-5 me-1"></i> Tambah Foto
                                <input type="file" name="MediaUlasan" accept="image/*,video/*" class="d-none">
                            </label>
                        </div>
                        <button type="submit" class="th-btn th-btn-primary w-100">Kirim Penilaian</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    @endif

    @empty
    <!-- Jika Kosong -->
    <div class="th-empty">
        <div class="text-muted mb-3">
            <i class="fas fa-receipt fa-3x opacity-25"></i>
        </div>
        <h5 class="th-heading mb-1">Belum ada pesanan</h5>
        <p class="mb-0" style="color: var(--th-muted); font-size: 0.92rem;">Transaksi Anda akan muncul di sini.</p>
    </div>
    @endforelse

</div>

<script>
    function setRating(id, value) {
        document.getElementById('ratingInput-' + id).value = value;
        let stars = document.querySelectorAll('.star-btn-' + id);
        stars.forEach(s => {
            if (s.getAttribute('data-value') <= value) {
                s.classList.remove('far');
                s.classList.add('fas');
            } else {
                s.classList.remove('fas');
                s.classList.add('far');
            }
        });
    }
</script>
@endsection
