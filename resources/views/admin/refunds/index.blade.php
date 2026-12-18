@extends('layouts.admin')
@section('title', 'Pengajuan Refund')
@section('header_title', 'Pengajuan Refund')
@section('content')
<div class="container-fluid p-0">
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    <div class="card border-0 shadow-sm rounded-4"><div class="card-body"><h2 class="h5 fw-bold">Pengajuan Pengembalian Dana</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Pembeli</th>
                        <th>Nominal penuh</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
        @forelse($refunds as $refund)<tr>
            <td>{{ $refund->pembayaran->no_pesanan ?? '#'.$refund->idPembayaran }}</td>
            <td>{{ $refund->user->username }}</td>
            <td>Rp {{ number_format($refund->nominal_refund, 0, ',', '.') }}</td>
            <td>{{ $refund->status_refund }}</td>
            <td><a class="btn btn-sm btn-outline-success" href="{{ route('admin.refunds.show', $refund->idRefund) }}">Periksa</a></td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-4">Belum ada pengajuan refund.</td></tr>@endforelse
        </tbody></table></div>{{ $refunds->links() }}
    </div></div>
</div>
@endsection
