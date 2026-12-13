
@extends('layouts.app22')

@section('title', 'Detail Penawaran')

@section('content')

<div style="max-width:900px; margin:35px auto; padding:0 18px; color:#1f2937;">

    {{-- HEADER --}}
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:22px; gap:12px; flex-wrap:wrap;">
        <div>
            <h2 style="font-size:24px; font-weight:750; margin:0; color:#123b2b;">
                Detail Penawaran
            </h2>
            <p style="color:#64748b; font-size:14px; margin:6px 0 0;">
                Komoditas:
                <strong style="color:#15803d;">
                    {{ $tawar->permintaan->komoditas->komoditas ?? '-' }}
                </strong>
            </p>
        </div>

        <a href="javascript:history.back()"
            style="padding:9px 15px; border:1px solid #e2e8f0; border-radius:9px; text-decoration:none; color:#475569; background:white; font-size:13px; font-weight:600;">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    {{-- CARD UTAMA --}}
    <div style="background:white; border:1px solid #e5e7eb; border-radius:15px; overflow:hidden; box-shadow:0 5px 20px rgba(15,23,42,.04); margin-bottom:20px;">

        {{-- FOTO BARANG --}}
        <div style="background:#f8fafc; min-height:280px; padding:25px; display:flex; align-items:center; justify-content:center;">
            @if($tawar->Gambar)
                <img src="{{ asset($tawar->Gambar) }}"
                     alt="Foto Kondisi Barang"
                     style="max-width:100%; max-height:380px; object-fit:contain; border-radius:10px;">
            @else
                <div style="text-align:center; color:#94a3b8;">
                    <i class="fas fa-image" style="font-size:45px;"></i>
                    <p>Foto barang tidak tersedia</p>
                </div>
            @endif
        </div>

        {{-- INFORMASI PENAWARAN --}}
        <div style="padding:25px;">

            <h5 style="font-size:15px; font-weight:750; color:#123b2b; margin-bottom:18px;">
                Informasi Penawaran
            </h5>

            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:20px;">

                <div>
                    <span style="display:block; font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                        Petani Pengirim
                    </span>
                    <div style="font-size:14px; font-weight:650; color:#1e293b;">
                        {{ $tawar->petani->profile->NamaLengkap ?? 'Nama Tidak Diketahui' }}
                    </div>
                    <small style="color:#94a3b8;">
                        {{ $tawar->petani->username ?? 'Mitra Petani' }}
                    </small>
                </div>

                <div>
                    <span style="display:block; font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                        Harga Penawaran
                    </span>
                    <div style="font-size:14px; font-weight:650; color:#15803d;">
                        Rp{{ number_format($tawar->HargaTawar, 0, ',', '.') }}/kg
                    </div>
                </div>

                <div>
                    <span style="display:block; font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                        Volume Tersedia
                    </span>
                    <div style="font-size:14px; font-weight:650; color:#1e293b;">
                        {{ number_format($tawar->JumlahTawar, 0, ',', '.') }} kg
                    </div>
                </div>

                <div>
                    <span style="display:block; font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                        Jenis Kendaraan
                    </span>
                    <div style="font-size:14px; font-weight:650; color:#1e293b;">
                        {{ $tawar->JenisKendaraan ?? 'Belum Ditentukan' }}
                    </div>
                </div>

                <div>
                    <span style="display:block; font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                        Jarak Pengiriman
                    </span>
                    <div style="font-size:14px; font-weight:650; color:#1e293b;">
                        {{ $estimasi ? number_format($estimasi['jarakKm'], 2, ',', '.') . ' km' : 'Belum tersedia' }}
                    </div>
                </div>

                <div style="grid-column:1/-1; background:#f8fafc; padding:14px; border-radius:10px;">
                    <span style="display:block; font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                        Alamat Petani
                    </span>
                    <div style="font-size:14px; font-weight:500; color:#1e293b;">
                        <i class="fas fa-map-marker-alt" style="color:#ef4444;"></i>
                        {{ $tawar->petani->profile->alamat_lengkap ?? 'Alamat tidak tersedia' }}
                    </div>
                </div>

                <div style="grid-column:1/-1; background:#f8fafc; padding:14px; border-radius:10px;">
                    @if(str_starts_with($tawar->Catatan ?? '', 'Dibatalkan otomatis'))
                        <span style="display:block; font-size:11px; color:#dc2626; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                            Keterangan Sistem
                        </span>
                        <div style="font-size:14px; color:#991b1b;">
                            {{ $tawar->Catatan }}
                        </div>
                    @else
                        <span style="display:block; font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-bottom:5px;">
                            Catatan Petani
                        </span>
                        <div style="font-size:14px; font-weight:500; color:#1e293b;">
                            {{ $tawar->Catatan ?? 'Tidak ada catatan dari petani.' }}
                        </div>
                    @endif
                </div>

            </div>

            {{-- ESTIMASI TRANSAKSI --}}
            <div style="background:#fff; border:1px solid #dcebe2; border-radius:15px; padding:24px; margin-top:25px;">

                <h5 style="font-size:15px; font-weight:750; color:#123b2b; margin-bottom:5px;">
                    <i class="fas fa-receipt" style="margin-right:7px;"></i>
                    Estimasi Rincian Transaksi
                </h5>
                @if($estimasi)

                    <div style="display:flex; justify-content:space-between; gap:15px; padding:11px 0; border-bottom:1px solid #f1f5f9; font-size:14px;">
                        <span style="color:#64748b;">Harga per kg</span>
                        <strong style="color:#1e293b;">
                            Rp{{ number_format($tawar->HargaTawar, 0, ',', '.') }}
                        </strong>
                    </div>

                    <div style="display:flex; justify-content:space-between; gap:15px; padding:11px 0; border-bottom:1px solid #f1f5f9; font-size:14px;">
                        <span style="color:#64748b;">Volume pembelian</span>
                        <strong style="color:#1e293b;">
                            {{ number_format($tawar->JumlahTawar, 0, ',', '.') }} kg
                        </strong>
                    </div>

                    <div style="display:flex; justify-content:space-between; gap:15px; padding:11px 0; border-bottom:1px solid #f1f5f9; font-size:14px;">
                        <span style="color:#64748b;">Total harga barang</span>
                        <strong style="color:#1e293b;">
                            Rp{{ number_format($estimasi['totalHargaBarang'], 0, ',', '.') }}
                        </strong>
                    </div>

                    <div style="display:flex; justify-content:space-between; gap:15px; padding:11px 0; border-bottom:1px solid #f1f5f9; font-size:14px;">
                        <span style="color:#64748b;">Biaya layanan</span>
                        <strong style="color:#1e293b;">
                            Rp{{ number_format($estimasi['biayaLayanan'], 0, ',', '.') }}
                        </strong>
                    </div>

                    <div style="display:flex; justify-content:space-between; gap:15px; padding:11px 0; border-bottom:1px solid #f1f5f9; font-size:14px;">
                        <span style="color:#64748b;">
                            Biaya pengiriman
                        </span>
                        <strong style="color:#1e293b;">
                            Rp{{ number_format($estimasi['biayaKurir'], 0, ',', '.') }}
                        </strong>
                    </div>

                    {{-- TOTAL PEMBAYARAN --}}
                    <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; padding-top:18px; margin-top:8px; flex-wrap:wrap;">
                        <span style="color:#123b2b; font-size:15px; font-weight:750;">
                            Total Estimasi Pembayaran
                        </span>
                        <strong style="color:#15803d; font-size:23px; font-weight:800;">
                            Rp{{ number_format($estimasi['totalBayar'], 0, ',', '.') }}
                        </strong>
                    </div>

                @else

                    <div style="background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; border-radius:10px; padding:15px; font-size:13px; line-height:1.6;">
                        <i class="fas fa-exclamation-circle"></i>
                        <strong>Estimasi biaya belum tersedia.</strong>
                        <br>
                        {{ $errorEstimasi ?? 'Sistem belum dapat menghitung rincian transaksi.' }}
                        Silakan periksa kembali alamat dan jenis kendaraan petani.
                    </div>

                @endif

            </div>

            {{-- TOMBOL WHATSAPP --}}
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

            <div style="display:flex; justify-content:flex-end; padding-top:20px; margin-top:22px; border-top:1px solid #e5e7eb;">
                @if($noWa)
                    <a href="https://wa.me/{{ $noWa }}?text={{ urlencode($pesanWa) }}"
                        target="_blank"
                        style="display:inline-flex; align-items:center; gap:8px; background:#16a34a; color:white; text-decoration:none; padding:11px 17px; border-radius:9px; font-size:13px; font-weight:650;">
                        <i class="fab fa-whatsapp"></i>
                        Chat Petani
                    </a>
                @else
                    <button disabled
                            style="padding:9px 15px; border:1px solid #e2e8f0; border-radius:9px; color:#475569; background:#f8fafc; font-size:13px;">
                        Nomor WhatsApp Tidak Tersedia
                    </button>
                @endif
            </div>

        </div>
    </div>

</div>

@endsection
