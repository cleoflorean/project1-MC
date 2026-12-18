@extends('layouts.app22')

@section('title', 'Detail Penawaran')

@section('content')
<div class="th-container th-page">

    <div class="th-dialog-card">
        {{-- HEADER --}}
        <div class="th-dialog-head">
            <div>
                <h2 class="th-heading m-0" style="font-size: 1.35rem;">Detail Penawaran</h2>
                <p class="mb-0 mt-1" style="color: var(--th-muted); font-size: 0.84rem;">
                    Komoditas: <strong style="color: var(--th-green);">{{ $tawar->permintaan->komoditas->komoditas ?? '-' }}</strong>
                </p>
            </div>
            <a href="javascript:history.back()" class="th-dialog-close" aria-label="Tutup">
                <i class="fas fa-times"></i>
            </a>
        </div>

        {{-- FOTO BARANG --}}
        <div class="th-dialog-media">
            @if($tawar->Gambar)
                <img src="{{ asset($tawar->Gambar) }}" alt="Foto Kondisi Barang">
            @else
                <div class="th-no-photo">
                    <i class="far fa-image"></i>
                    <span>Tidak ada foto</span>
                </div>
            @endif
        </div>

        {{-- INFORMASI PENAWARAN --}}
        <div class="th-dialog-body">
            <h5 class="th-heading mb-3" style="font-size: 1.05rem;">Informasi Penawaran</h5>

            <div class="th-info-grid">
                <div>
                    <span class="th-kicker">Petani Pengirim</span>
                    <div class="fw-bold" style="font-size: 0.96rem;">
                        {{ $tawar->petani->profile->NamaLengkap ?? 'Nama Tidak Diketahui' }}
                    </div>
                    <small style="color: var(--th-muted);">{{ $tawar->petani->username ?? 'Mitra Petani' }}</small>
                </div>

                <div>
                    <span class="th-kicker">Harga Penawaran</span>
                    <div class="fw-bold" style="font-size: 0.96rem; color: var(--th-green);">
                        Rp {{ number_format($tawar->HargaTawar, 0, ',', '.') }}/kg
                    </div>
                </div>

                <div>
                    <span class="th-kicker">Volume Tersedia</span>
                    <div class="fw-bold" style="font-size: 0.96rem;">
                        {{ number_format($tawar->JumlahTawar, 0, ',', '.') }} kg
                    </div>
                </div>

                <div>
                    <span class="th-kicker">Jenis Kendaraan</span>
                    <div class="fw-bold" style="font-size: 0.96rem;">
                        {{ $tawar->JenisKendaraan ?? 'Belum Ditentukan' }}
                    </div>
                </div>

                <div>
                    <span class="th-kicker">Jarak Pengiriman</span>
                    <div class="fw-bold" style="font-size: 0.96rem;">
                        {{ $estimasi ? number_format($estimasi['jarakKm'], 2, ',', '.') . ' km' : 'Belum tersedia' }}
                    </div>
                </div>
            </div>

            <div class="th-soft-box">
                <span class="th-kicker">Alamat Petani</span>
                <div style="font-size: 0.92rem; font-weight: 500;">
                    <i class="fas fa-map-marker-alt text-danger me-1"></i>
                    {{ $tawar->petani->profile->alamat_lengkap ?? 'Alamat tidak tersedia' }}
                </div>
            </div>

            <div class="th-soft-box">
                @if(str_starts_with($tawar->Catatan ?? '', 'Dibatalkan otomatis'))
                    <span class="th-kicker" style="color: var(--th-danger-text);">Keterangan Sistem</span>
                    <div style="font-size: 0.92rem; color: var(--th-danger-text);">
                        {{ $tawar->Catatan }}
                    </div>
                @else
                    <span class="th-kicker">Catatan Petani</span>
                    <div style="font-size: 0.92rem; font-weight: 500;">
                        {{ $tawar->Catatan ?? 'Tidak ada catatan dari petani.' }}
                    </div>
                @endif
            </div>

            {{-- ESTIMASI TRANSAKSI --}}
            <div class="th-est-box">
                <h5 class="th-heading mb-2" style="font-size: 1rem;">
                    <i class="fas fa-receipt me-2" style="color: var(--th-green);"></i>
                    Estimasi Rincian Transaksi
                </h5>

                @if($estimasi)
                    <div class="th-est-row">
                        <span style="color: var(--th-muted);">Harga per kg</span>
                        <strong>Rp {{ number_format($tawar->HargaTawar, 0, ',', '.') }}</strong>
                    </div>

                    <div class="th-est-row">
                        <span style="color: var(--th-muted);">Volume pembelian</span>
                        <strong>{{ number_format($tawar->JumlahTawar, 0, ',', '.') }} kg</strong>
                    </div>

                    <div class="th-est-row">
                        <span style="color: var(--th-muted);">Total harga barang</span>
                        <strong>Rp {{ number_format($estimasi['totalHargaBarang'], 0, ',', '.') }}</strong>
                    </div>

                    <div class="th-est-row">
                        <span style="color: var(--th-muted);">Biaya layanan</span>
                        <strong>Rp {{ number_format($estimasi['biayaLayanan'], 0, ',', '.') }}</strong>
                    </div>

                    <div class="th-est-row">
                        <span style="color: var(--th-muted);">Biaya pengiriman</span>
                        <strong>Rp {{ number_format($estimasi['biayaKurir'], 0, ',', '.') }}</strong>
                    </div>

                    {{-- TOTAL PEMBAYARAN --}}
                    <div class="th-est-total">
                        <span class="fw-bold" style="font-size: 0.98rem;">Total Estimasi Pembayaran</span>
                        <strong class="th-num" style="font-size: 1.5rem; color: var(--th-green);">
                            Rp {{ number_format($estimasi['totalBayar'], 0, ',', '.') }}
                        </strong>
                    </div>
                @else
                    <div class="alert alert-warning mb-0 mt-2 th-alert" style="font-size: 0.88rem; line-height: 1.6;">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        <strong>Estimasi biaya belum tersedia.</strong><br>
                        {{ $errorEstimasi ?? 'Sistem belum dapat menghitung rincian transaksi.' }}
                        Silakan periksa kembali alamat dan jenis kendaraan petani.
                    </div>
                @endif
            </div>
        </div>

        {{-- TOMBOL WHATSAPP & TUTUP --}}
        @php
            $noWa = $tawar->petani->profile->NoWhatsApp ?? null;

            if ($noWa && substr($noWa, 0, 1) == '0') {
                $noWa = '62' . substr($noWa, 1);
            }

            $namaKomoditas = $tawar->permintaan->komoditas->namatanaman ?? 'komoditas';

            $pesanWa = "Halo, saya melihat foto barang untuk penawaran "
                . $namaKomoditas
                . " Anda di sistem Tani Harvest. Boleh saya berdiskusi lebih lanjut?";
        @endphp

        <div class="th-dialog-foot">
            @if($noWa)
                <a href="https://wa.me/{{ $noWa }}?text={{ urlencode($pesanWa) }}" target="_blank" class="th-btn th-btn-outline-green">
                    <i class="fab fa-whatsapp"></i> Chat Petani
                </a>
            @else
                <button type="button" class="th-btn th-btn-outline" disabled>
                    Nomor WhatsApp Tidak Tersedia
                </button>
            @endif

            <a href="javascript:history.back()" class="th-btn th-btn-primary">
                Tutup
            </a>
        </div>
    </div>

</div>
@endsection
