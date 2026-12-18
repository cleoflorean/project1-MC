@extends('layouts.app22')
@section('title', 'Ajukan Refund')
@section('content')
<div class="container py-4" style="max-width:720px">
    <a href="{{ route('detail', $pembayaran->idPembayaran) }}" class="text-success text-decoration-none">← Kembali ke pesanan</a>
    <div class="card border-0 shadow-sm rounded-4 mt-3"><div class="card-body p-4">
        <h1 class="h4 fw-bold">Ajukan Refund</h1>

        <div class="alert alert-success"><div class="small">Nomor pesanan</div><strong>{{ $pembayaran->no_pesanan ?? ('#'.$pembayaran->idPembayaran) }}</strong><hr><div class="small">Refund 100% dari total pembayaran</div><strong>Rp {{ number_format($pembayaran->TotalBayar, 0, ',', '.') }}</strong></div>
        @if(auth()->user()->rekening)<div class="alert alert-light border small">Refund akan ditransfer ke rekening terdaftar: <strong>{{ auth()->user()->rekening->NamaBank }} · {{ auth()->user()->rekening->NoRekening }}</strong> atas nama {{ auth()->user()->rekening->AtasNama }}.</div>@else<div class="alert alert-warning">Tambahkan rekening terlebih dahulu pada <a href="{{ route('profil') }}">Profil Pembeli</a> sebelum mengajukan refund.</div>@endif
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="POST" enctype="multipart/form-data" action="{{ route('pembeli.refund.store', $pembayaran->idPembayaran) }}">@csrf
            <label class="form-label fw-semibold" for="keterangan">Keterangan</label><textarea class="form-control mb-3" id="keterangan" name="keterangan" rows="4" maxlength="1000" required>{{ old('keterangan') }}</textarea>
            <label class="form-label fw-semibold" for="bukti_pengaduan">Bukti pendukung (JPG/PNG, maksimal 5 MB)</label><input class="form-control mb-3" id="bukti_pengaduan" type="file" name="bukti_pengaduan" accept="image/jpeg,image/png" required>
            <div class="small text-muted mb-3">Admin akan memeriksa pengajuan dan rekening Anda sebelum keputusan. Transfer dilakukan manual oleh Admin; pengajuan belum berarti dana telah dikembalikan.</div>
            <button class="btn btn-success w-100" type="submit">Kirim Pengajuan Refund</button>
        </form>
    </div></div>
</div>
@endsection
