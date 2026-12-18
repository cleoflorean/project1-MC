
@extends('layouts.admin')
@section('title', 'Detail Refund')
@section('header_title', 'Pemeriksaan Refund')
@section('content')
<div class="container-fluid p-0" style="max-width: 950px">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    {{-- INFORMASI PENGAJUAN --}}
    <div class="card border-0 shadow-sm rounded-4 mb-3">
        <div class="card-body p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h2 class="h5 fw-bold mb-0">
                    Detail Pengajuan Refund
                </h2>
                <span class="badge
                    @if($refund->status_refund === 'Menunggu') bg-warning text-dark
                    @elseif($refund->status_refund === 'Disetujui') bg-primary
                    @elseif($refund->status_refund === 'Berhasil') bg-success
                    @else bg-danger
                    @endif">
                    {{ $refund->status_refund }}
                </span>
            </div>
            <hr>
            <h3 class="h6 fw-bold">Informasi Pesanan</h3>
            <p>Nomor Pesanan:<strong>{{ $refund->pembayaran->no_pesanan ?? '#'.$refund->idPembayaran }}</strong></p>
            <p>Pembeli:<strong>{{ $refund->user->username ?? '—' }}</strong></p>
            <p>Status Pembayaran: {{ $refund->pembayaran->StatusPembayaran ?? '—' }}</p>
            <p>Status Pengiriman: {{ $refund->pembayaran->pengiriman->StatusPesanan ?? '—' }}</p>
            <p>Nominal Refund: <strong class="text-success"> Rp {{ number_format($refund->nominal_refund, 0, ',', '.') }}</strong></p>
            <hr>
            <h3 class="h6 fw-bold">Alasan Pengajuan Pembeli</h3>
            <div class="bg-light rounded-3 p-3 mb-3">{{ $refund->alasan_refund }}</div>
            <h3 class="h6 fw-bold">Bukti Pendukung Pembeli</h3>

            @if($refund->bukti_pengaduan)
                <a href="{{ asset('storage/'.$refund->bukti_pengaduan) }}"
                target="_blank"
                rel="noopener"
                class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-file-earmark-image me-1"></i>
                    Lihat Bukti Pengaduan
                </a>
            @else
                <p class="text-muted">Pembeli tidak melampirkan bukti.</p>
            @endif
            <hr>
            <h3 class="h6 fw-bold">Rekening Tujuan Refund</h3>
            <div class="bg-light rounded-3 p-3">
                <p class="mb-2">Bank: <strong>{{ $refund->nama_bank ?? '—' }}</strong></p>
                <p class="mb-2">Nomor Rekening: <strong>{{ $refund->nomor_rekening ?? '—' }}</strong></p>
                <p class="mb-0">Atas Nama: <strong>{{ $refund->nama_pemilik_rekening ?? '—' }}</strong></p>
            </div>

            @if($refund->catatan_admin)
                <hr>
                <h3 class="h6 fw-bold">Catatan Admin</h3>
                <div class="alert alert-light mb-0">{{ $refund->catatan_admin }}</div>
            @endif

            @if($refund->bukti_refund)
                <hr>
                <h3 class="h6 fw-bold">Bukti Transfer Refund</h3>
                <a href="{{ asset('storage/'.$refund->bukti_refund) }}" target="_blank" rel="noopener">Lihat Bukti Transfer</a>
            @endif
        </div>
    </div>

    {{-- TAHAP 1: KEPUTUSAN ADMIN --}}
    @if($refund->status_refund === 'Menunggu')
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-4">
                <h3 class="h6 fw-bold">Keputusan Pengajuan Refund</h3>
                <p class="text-muted small">Periksa alasan dan bukti pendukung sebelum mengambil keputusan.</p>
                <form method="POST" action="{{ route('admin.refunds.decide', $refund->idRefund) }}">
                    @csrf
                    <label class="form-label fw-semibold">Catatan Admin</label>
                    <textarea name="catatan_admin" class="form-control mb-3" rows="3" required maxlength="2000" placeholder="Tuliskan alasan persetujuan atau penolakan...">{{ old('catatan_admin') }}</textarea>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="submit" name="keputusan" value="setujui" class="btn btn-success" onclick="return confirm('Apakah kamu yakin menyetujui pengajuan refund ini?')">
                            <i class="bi bi-check-circle me-1"></i>Setujui Refund
                        </button>

                        <button type="submit" name="keputusan" value="tolak" class="btn btn-outline-danger" onclick="return confirm('Apakah kamu yakin menolak pengajuan refund ini?')">
                            <i class="bi bi-x-circle me-1"></i>Tolak Refund
                        </button>
                    </div>
                </form>
            </div>
        </div>

    @endif

    {{-- TAHAP 2: TRANSFER MANUAL --}}
    @if($refund->status_refund === 'Disetujui')
        <div class="card border-0 shadow-sm rounded-4 mb-3">
            <div class="card-body p-4">
                <h3 class="h6 fw-bold text-success">
                    <i class="bi bi-cash-coin me-1"></i>Pencairan Refund Manual
                </h3>
                <div class="alert alert-info">
                    Pengajuan telah disetujui. Silakan transfer secara manual ke rekening pembeli yang tertera di atas.
                </div>
                
                <p>
                    Nominal yang harus ditransfer:
                    <strong class="text-success">
                        Rp {{ number_format($refund->nominal_refund, 0, ',', '.') }}
                    </strong>
                </p>

                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.refunds.complete', $refund->idRefund) }}">
                    @csrf
                    <label class="form-label fw-semibold"> Bukti Transfer</label>
                    <input type="file" name="bukti_refund" class="form-control mb-3" accept=".jpg,.jpeg,.png,.pdf" required>
                    <label class="form-label fw-semibold">Catatan Transfer</label>

                    <textarea name="catatan_admin" class="form-control mb-3" rows="3" maxlength="2000" required placeholder="Tuliskan keterangan transfer..."></textarea>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="konfirmasi_transfer" name="konfirmasi_transfer" value="1" required>
                        <label class="form-check-label" for="konfirmasi_transfer">
                            Saya sudah melakukan transfer manual dan memastikan
                            uang telah dikirim ke rekening pembeli.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-success" onclick="return confirm('Pastikan transfer sudah berhasil sebelum mengonfirmasi refund.')">
                        <i class="bi bi-check-circle me-1"></i>Konfirmasi Refund Berhasil
                    </button>
                </form>
            </div>
        </div>

    @endif

    {{-- STATUS AKHIR --}}
    @if(in_array($refund->status_refund, ['Berhasil', 'Ditolak']))
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4">
                @if($refund->status_refund === 'Berhasil')
                    <h3 class="h6 fw-bold text-success">
                        <i class="bi bi-check-circle-fill me-1"></i>Refund Berhasil
                    </h3>
                    <p class="mb-0">Pengembalian dana telah dikonfirmasi oleh Admin.</p>
                @else
                    <h3 class="h6 fw-bold text-danger">
                        <i class="bi bi-x-circle-fill me-1"></i>Pengajuan Refund Ditolak
                    </h3>
                    <p class="mb-0">Pengajuan refund tidak disetujui.</p>
                @endif
            </div>
        </div>
    @endif

    <a href="{{ route('admin.refunds.index') }}" class="btn btn-outline-secondary mt-3">
        <i class="bi bi-arrow-left me-1"></i> ke Daftar Refund
    </a>
</div>
@endsection
