@extends('layouts.admin')

@section('title', 'Laporan Masuk - Tani Harvest')
@section('header_title', 'Pusat Resolusi & Laporan Masuk')

@section('content')
<div class="container-fluid p-0">

    {{-- ALERT NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i> <strong>{{ session('success') }}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white pt-4 pb-3 px-4 border-bottom">
            <h5 class="fw-bold text-dark mb-1">
                <i class="fas fa-box-open text-success me-2"></i> Laporan Barang Tidak Sampai &amp; Kendala Pengiriman
            </h5>
            <p class="text-muted small mb-0">
                Daftar laporan kendala pengiriman atau barang tidak sampai dari pembeli akan ditampilkan di halaman ini.
            </p>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table style="width: 100%; border-collapse: separate; border-spacing: 0; text-align: left; font-size: 0.85rem;">
                    <thead>
                        <tr style="background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.5px;">
                            <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0;">Waktu Laporan</th>
                            <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0;">Pelapor</th>
                            <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0;">No. Pesanan / Resi</th>
                            <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0;">Keterangan</th>
                            <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0;">Status</th>
                            <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; text-align: center;">Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody style="color: #334155;">
                        <tr>
                            <td colspan="6" style="padding: 60px 20px; text-align: center; color: #94a3b8;">
                                <i class="fas fa-inbox" style="font-size: 2.5rem; color: #e2e8f0; margin-bottom: 12px; display: block;"></i>
                                <div style="font-size: 0.9rem; font-weight: 500;">Belum ada laporan barang tidak sampai yang masuk.</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
