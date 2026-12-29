@extends('layouts.admin')
<<<<<<< Updated upstream

@section('title', 'Laporan Keuangan - Tani Harvest')
@section('header_title', 'Laporan Keuangan & Mutasi Rekening Bersama')

@section('content')
<div class="laporan-keuangan-wrapper" style="font-family: 'Plus Jakarta Sans', 'Inter', sans-serif; max-width: 1260px; margin: 0 auto; color: #1e293b;">

=======
@section('title', 'Laporan Masuk - Tani Harvest')
@section('header_title', 'Pusat Resolusi & Laporan Masuk')
@section('content')
<div class="container-fluid p-0">
>>>>>>> Stashed changes
    {{-- ALERT NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3 no-print" role="alert">
            <i class="fas fa-check-circle me-2"></i> <strong>{{ session('success') }}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
<<<<<<< Updated upstream
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3 no-print" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i> <strong>{{ session('error') }}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- HEADER ATAS + TOMBOL EKSPOR & CETAK --}}
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; border-bottom: 1px solid #e2e8f0; padding-bottom: 14px;">
        <div>
            <h2 style="margin: 0; font-size: 1.25rem; font-weight: 800; color: #0f172a; letter-spacing: -0.02em;">
                <i class="fas fa-file-invoice-dollar text-success me-2"></i>Laporan Mutasi Rekening Bersama
            </h2>
            <p style="margin: 4px 0 0 0; color: #64748b; font-size: 0.8rem;">
                Rincian arus kas masuk &amp; keluar rekening bersama (escrow) periode <strong>{{ $periode['label'] }}</strong> beserta keterangan pengirim &amp; penerima transfer.
=======
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white pt-4 pb-3 px-4 border-bottom">
            <h5 class="fw-bold text-dark mb-1">
                <i class="fas fa-box-open text-success me-2"></i> Laporan Barang Tidak Sampai &amp; Kendala Pengiriman
            </h5>
            <p class="text-muted small mb-0">
                Daftar laporan kendala pengiriman atau barang tidak sampai dari pembeli akan ditampilkan di halaman ini.
>>>>>>> Stashed changes
            </p>
        </div>
        <div class="no-print" style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('admin.laporan.export', request()->query()) }}"
               style="display: inline-flex; align-items: center; gap: 7px; background: #ffffff; color: #15803d; border: 1px solid #bbf7d0; padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: 0.78rem; text-decoration: none; box-shadow: 0 1px 2px rgba(0,0,0,0.04);">
                <i class="fas fa-file-csv"></i> Ekspor CSV
            </a>
            <button type="button" onclick="window.print()"
                    style="display: inline-flex; align-items: center; gap: 7px; background: #2e7d32; color: #ffffff; border: none; padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: 0.78rem; cursor: pointer; box-shadow: 0 2px 6px rgba(46,125,50,0.22);">
                <i class="fas fa-print"></i> Cetak / PDF
            </button>
        </div>
    </div>

    {{-- IDENTITAS REKENING BERSAMA (STYLE REKENING KORAN) --}}
    <div style="background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%); border: 1px solid #d1fae5; border-radius: 10px; padding: 16px 20px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 14px;">
            <div style="width: 44px; height: 44px; border-radius: 10px; background: #2e7d32; color: #ffffff; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0;">
                <i class="fas fa-university"></i>
            </div>
            <div>
                <div style="font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #15803d;">
                    Rekening Bersama (Escrow Tani Harvest)
                </div>
                <div style="font-size: 1rem; font-weight: 800; color: #0f172a; margin-top: 2px;">
                    {{ $rekeningBersama['nama_bank'] }}
                    <span style="color: #94a3b8; font-weight: 500; margin: 0 4px;">•</span>
                    <span style="font-variant-numeric: tabular-nums; letter-spacing: 0.04em;">{{ $rekeningBersama['nomor_rekening'] }}</span>
                </div>
                <div style="font-size: 0.76rem; color: #475569; margin-top: 2px;">
                    Atas Nama: <strong>{{ $rekeningBersama['atas_nama'] }}</strong>
                    @if(!$rekeningBersama['terkonfigurasi'])
                        <a href="{{ route('admin.profil') }}" class="no-print" style="margin-left: 8px; color: #15803d; font-weight: 600; text-decoration: underline;">Atur Rekening Admin</a>
                    @endif
                </div>
            </div>
        </div>
        <div style="display: flex; gap: 22px; flex-wrap: wrap; text-align: right;">
            <div>
                <div style="font-size: 0.68rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Periode Mutasi</div>
                <div style="font-size: 0.92rem; font-weight: 800; color: #0f172a;">{{ $periode['label'] }}</div>
            </div>
            <div>
                <div style="font-size: 0.68rem; color: #64748b; text-transform: uppercase; font-weight: 700;">Mata Uang</div>
                <div style="font-size: 0.92rem; font-weight: 800; color: #0f172a;">IDR (Rp)</div>
            </div>
        </div>
    </div>

    {{-- 4 KARTU RINGKASAN SALDO BULANAN --}}
    <div class="stat-grid-4" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin-bottom: 14px;">
        {{-- CARD 1: SALDO AWAL BULAN --}}
        <div style="background: #ffffff; padding: 16px; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="color: #64748b; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Saldo Awal Bulan</div>
                <div style="font-size: 1.28rem; font-weight: 800; color: #334155; margin-top: 6px; font-variant-numeric: tabular-nums;">
                    Rp {{ number_format($ringkasan['saldo_awal'], 0, ',', '.') }}
                </div>
            </div>
            <small style="color: #94a3b8; display: block; margin-top: 8px; font-size: 0.72rem; border-top: 1px dashed #f1f5f9; padding-top: 6px;">
                <i class="fas fa-history" style="color: #64748b;"></i> Saldo bawaan sebelum {{ $periode['nama_bulan'] }}
            </small>
        </div>

        {{-- CARD 2: TOTAL SALDO MASUK (KREDIT) --}}
        <div style="background: #ffffff; padding: 16px; border-radius: 10px; border: 1px solid #d1fae5; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="color: #047857; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Saldo Masuk (Kredit)</div>
                <div style="font-size: 1.28rem; font-weight: 800; color: #059669; margin-top: 6px; font-variant-numeric: tabular-nums;">
                    + Rp {{ number_format($ringkasan['total_masuk'], 0, ',', '.') }}
                </div>
            </div>
            <small style="color: #64748b; display: block; margin-top: 8px; font-size: 0.72rem; border-top: 1px dashed #ecfdf5; padding-top: 6px;">
                <i class="fas fa-arrow-down" style="color: #10b981;"></i> {{ $ringkasan['jumlah_masuk'] }} transaksi pembayaran pembeli
            </small>
        </div>

        {{-- CARD 3: TOTAL SALDO KELUAR (DEBIT) --}}
        <div style="background: #ffffff; padding: 16px; border-radius: 10px; border: 1px solid #fecaca; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="color: #b91c1c; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Saldo Keluar (Debit)</div>
                <div style="font-size: 1.28rem; font-weight: 800; color: #dc2626; margin-top: 6px; font-variant-numeric: tabular-nums;">
                    - Rp {{ number_format($ringkasan['total_keluar'], 0, ',', '.') }}
                </div>
            </div>
            <small style="color: #64748b; display: block; margin-top: 8px; font-size: 0.72rem; border-top: 1px dashed #fef2f2; padding-top: 6px;">
                <i class="fas fa-arrow-up" style="color: #ef4444;"></i> {{ $ringkasan['jumlah_keluar'] }} transfer ke petani, kurir &amp; refund
            </small>
        </div>

        {{-- CARD 4: SALDO AKHIR BULAN --}}
        <div style="background: #ffffff; padding: 16px; border-radius: 10px; border: 1px solid #bfdbfe; box-shadow: 0 1px 3px rgba(0,0,0,0.04); display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <div style="color: #1d4ed8; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em;">Saldo Akhir Bulan</div>
                <div style="font-size: 1.28rem; font-weight: 800; color: #0f172a; margin-top: 6px; font-variant-numeric: tabular-nums;">
                    Rp {{ number_format($ringkasan['saldo_akhir'], 0, ',', '.') }}
                </div>
            </div>
            <small style="color: #64748b; display: block; margin-top: 8px; font-size: 0.72rem; border-top: 1px dashed #eff6ff; padding-top: 6px;">
                <i class="fas fa-wallet" style="color: #2563eb;"></i>
                Mutasi bersih:
                <strong style="color: {{ $ringkasan['mutasi_bersih'] >= 0 ? '#059669' : '#dc2626' }};">
                    {{ $ringkasan['mutasi_bersih'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($ringkasan['mutasi_bersih']), 0, ',', '.') }}
                </strong>
            </small>
        </div>
    </div>

    {{-- RINCIAN ALOKASI KELUAR & KOMISI BULAN INI --}}
    <div class="stat-grid-4" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px;">
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 11px 14px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.68rem; font-weight: 700; color: #64748b; text-transform: uppercase;">TF ke Petani</div>
                <div style="font-size: 0.92rem; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;">Rp {{ number_format($ringkasan['total_keluar_petani'], 0, ',', '.') }}</div>
            </div>
            <span style="background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; font-size: 0.68rem; font-weight: 700; padding: 3px 8px; border-radius: 999px;">
                {{ $ringkasan['jumlah_keluar_petani'] }}x
            </span>
        </div>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 11px 14px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.68rem; font-weight: 700; color: #64748b; text-transform: uppercase;">TF ke Kurir</div>
                <div style="font-size: 0.92rem; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;">Rp {{ number_format($ringkasan['total_keluar_kurir'], 0, ',', '.') }}</div>
            </div>
            <span style="background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; font-size: 0.68rem; font-weight: 700; padding: 3px 8px; border-radius: 999px;">
                {{ $ringkasan['jumlah_keluar_kurir'] }}x
            </span>
        </div>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 11px 14px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.68rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Refund ke Pembeli</div>
                <div style="font-size: 0.92rem; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;">Rp {{ number_format($ringkasan['total_keluar_refund'], 0, ',', '.') }}</div>
            </div>
            <span style="background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 0.68rem; font-weight: 700; padding: 3px 8px; border-radius: 999px;">
                {{ $ringkasan['jumlah_keluar_refund'] }}x
            </span>
        </div>

        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 11px 14px; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <div style="font-size: 0.68rem; font-weight: 700; color: #64748b; text-transform: uppercase;">Biaya Layanan (2%)</div>
                <div style="font-size: 0.92rem; font-weight: 800; color: #b45309; font-variant-numeric: tabular-nums;">Rp {{ number_format($ringkasan['total_komisi'], 0, ',', '.') }}</div>
            </div>
            <span style="background: #fffbeb; color: #b45309; border: 1px solid #fde68a; font-size: 0.68rem; font-weight: 700; padding: 3px 8px; border-radius: 999px;">
                Komisi
            </span>
        </div>
    </div>

    {{-- PANEL FILTER PERIODE BULANAN & PENCARIAN --}}
    <form method="GET" action="{{ route('admin.laporan') }}" class="no-print"
          style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 16px; margin-bottom: 18px; box-shadow: 0 1px 2px rgba(0,0,0,0.03);">
        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between;">
            {{-- Navigasi Periode Bulan --}}
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                <a href="{{ route('admin.laporan', array_merge(request()->query(), ['bulan' => $periode['prev']['bulan'], 'tahun' => $periode['prev']['tahun']])) }}"
                   title="Bulan Sebelumnya"
                   style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 7px; border: 1px solid #cbd5e1; color: #475569; text-decoration: none; background: #ffffff;">
                    <i class="fas fa-chevron-left" style="font-size: 0.75rem;"></i>
                </a>

                <select name="bulan" onchange="this.form.submit()"
                        style="height: 34px; padding: 0 10px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 0.8rem; font-weight: 600; color: #0f172a; background: #ffffff; cursor: pointer;">
                    @foreach($periode['daftar_bulan'] as $num => $namaBulan)
                        <option value="{{ $num }}" {{ (int) $periode['bulan'] === (int) $num ? 'selected' : '' }}>
                            {{ $namaBulan }}
                        </option>
                    @endforeach
                </select>

                <select name="tahun" onchange="this.form.submit()"
                        style="height: 34px; padding: 0 10px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 0.8rem; font-weight: 600; color: #0f172a; background: #ffffff; cursor: pointer;">
                    @foreach($periode['daftar_tahun'] as $thn)
                        <option value="{{ $thn }}" {{ (int) $periode['tahun'] === (int) $thn ? 'selected' : '' }}>
                            {{ $thn }}
                        </option>
                    @endforeach
                </select>

                <a href="{{ route('admin.laporan', array_merge(request()->query(), ['bulan' => $periode['next']['bulan'], 'tahun' => $periode['next']['tahun']])) }}"
                   title="Bulan Berikutnya"
                   style="display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 7px; border: 1px solid #cbd5e1; color: #475569; text-decoration: none; background: #ffffff;">
                    <i class="fas fa-chevron-right" style="font-size: 0.75rem;"></i>
                </a>
            </div>

            {{-- Filter Jenis, Kategori, dan Pencarian --}}
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; flex-grow: 1; justify-content: flex-end;">
                <select name="jenis" onchange="this.form.submit()"
                        style="height: 34px; padding: 0 10px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 0.78rem; color: #334155; background: #ffffff; cursor: pointer;">
                    <option value="semua" {{ $filter['jenis'] === 'semua' ? 'selected' : '' }}>Semua Arus (Masuk &amp; Keluar)</option>
                    <option value="masuk" {{ $filter['jenis'] === 'masuk' ? 'selected' : '' }}>Saldo Masuk (Kredit)</option>
                    <option value="keluar" {{ $filter['jenis'] === 'keluar' ? 'selected' : '' }}>Saldo Keluar (Debit)</option>
                </select>

                <select name="kategori" onchange="this.form.submit()"
                        style="height: 34px; padding: 0 10px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 0.78rem; color: #334155; background: #ffffff; cursor: pointer;">
                    <option value="semua" {{ $filter['kategori'] === 'semua' ? 'selected' : '' }}>Semua Pihak / Kategori</option>
                    <option value="pembayaran" {{ $filter['kategori'] === 'pembayaran' ? 'selected' : '' }}>Pembayaran Pembeli</option>
                    <option value="petani" {{ $filter['kategori'] === 'petani' ? 'selected' : '' }}>Transfer ke Petani</option>
                    <option value="kurir" {{ $filter['kategori'] === 'kurir' ? 'selected' : '' }}>Transfer ke Kurir</option>
                    <option value="refund" {{ $filter['kategori'] === 'refund' ? 'selected' : '' }}>Refund ke Pembeli</option>
                </select>

                <div style="position: relative; width: 220px; max-width: 100%;">
                    <span style="position: absolute; left: 10px; top: 8px; color: #94a3b8; font-size: 0.75rem;">
                        <i class="fas fa-search"></i>
                    </span>
                    <input type="text" name="search" value="{{ $filter['search'] }}"
                           placeholder="Cari pesanan, penerima, rek..."
                           style="width: 100%; height: 34px; padding: 0 10px 0 30px; border-radius: 7px; border: 1px solid #cbd5e1; font-size: 0.78rem; color: #334155; outline: none;">
                </div>

                <button type="submit"
                        style="height: 34px; padding: 0 14px; border-radius: 7px; border: none; background: #0f172a; color: #ffffff; font-weight: 600; font-size: 0.78rem; cursor: pointer;">
                    Terapkan
                </button>

                @if($filtered_totals['is_filtered'])
                    <a href="{{ route('admin.laporan', ['bulan' => $periode['bulan'], 'tahun' => $periode['tahun']]) }}"
                       style="height: 34px; display: inline-flex; align-items: center; padding: 0 10px; border-radius: 7px; border: 1px solid #e2e8f0; background: #f8fafc; color: #64748b; font-size: 0.76rem; font-weight: 600; text-decoration: none;">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- TABEL UTAMA: BUKU MUTASI REKENING BERSAMA --}}
    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.04); overflow: hidden; margin-bottom: 22px;">
        <div style="padding: 14px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
            <div>
                <h5 style="margin: 0; font-size: 0.92rem; font-weight: 800; color: #0f172a;">
                    <i class="fas fa-list-ul text-success me-2"></i>Daftar Mutasi Rekening — {{ $periode['label'] }}
                </h5>
            </div>
            <div style="font-size: 0.76rem; color: #64748b; font-weight: 600;">
                Menampilkan <strong style="color: #0f172a;">{{ $filtered_totals['jumlah_baris'] }}</strong>
                @if($filtered_totals['is_filtered'])
                    dari {{ $mutasi_total_count }}
                @endif
                mutasi
            </div>
        </div>

        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: separate; border-spacing: 0; text-align: left; font-size: 0.82rem;">
                <thead>
                    <tr style="background: #f8fafc; color: #64748b; font-weight: 700; text-transform: uppercase; font-size: 0.68rem; letter-spacing: 0.05em;">
                        <th style="padding: 13px 16px; border-bottom: 2px solid #e2e8f0; white-space: nowrap;">Tanggal</th>
                        <th style="padding: 13px 16px; border-bottom: 2px solid #e2e8f0; white-space: nowrap;">Ref / Pesanan</th>
                        <th style="padding: 13px 16px; border-bottom: 2px solid #e2e8f0; min-width: 240px;">Keterangan Mutasi</th>
                        <th style="padding: 13px 16px; border-bottom: 2px solid #e2e8f0; min-width: 210px;">Pihak / Penerima &amp; Rekening</th>
                        <th style="padding: 13px 16px; border-bottom: 2px solid #e2e8f0; text-align: right; white-space: nowrap;">Saldo Masuk (CR)</th>
                        <th style="padding: 13px 16px; border-bottom: 2px solid #e2e8f0; text-align: right; white-space: nowrap;">Saldo Keluar (DB)</th>
                        <th style="padding: 13px 16px; border-bottom: 2px solid #e2e8f0; text-align: right; white-space: nowrap;">Saldo</th>
                    </tr>
                </thead>
                <tbody style="color: #334155;">
                    {{-- BARIS SALDO AWAL PERIODE (saat tidak sedang difilter) --}}
                    @if(!$filtered_totals['is_filtered'])
                        <tr style="background: #f8fafc;">
                            <td style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; white-space: nowrap; font-weight: 600; color: #475569;">
                                01 {{ mb_substr($periode['nama_bulan'], 0, 3) }} {{ $periode['tahun'] }}
                                <div style="font-size: 0.7rem; color: #94a3b8; font-weight: 500;">00:00 WIB</div>
                            </td>
                            <td style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; color: #94a3b8;">-</td>
                            <td colspan="2" style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0;">
                                <span style="background: #e2e8f0; color: #334155; font-size: 0.68rem; font-weight: 700; padding: 2px 8px; border-radius: 4px; margin-right: 6px;">SALDO AWAL</span>
                                <span style="font-weight: 600; color: #334155;">Saldo awal rekening bersama periode {{ $periode['label'] }}</span>
                            </td>
                            <td style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; text-align: right; color: #94a3b8;">-</td>
                            <td style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; text-align: right; color: #94a3b8;">-</td>
                            <td style="padding: 12px 16px; border-bottom: 1px solid #e2e8f0; text-align: right; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                Rp {{ number_format($ringkasan['saldo_awal'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @endif

                    @forelse($mutasi as $row)
                        @php
                            $isMasuk = $row['jenis'] === 'masuk';
                            $roleBadgeStyle = match($row['kategori']) {
                                'petani' => 'background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0;',
                                'kurir'  => 'background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;',
                                'refund' => 'background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca;',
                                default  => 'background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;',
                            };
                        @endphp
                        <tr style="transition: background-color 0.15s ease;"
                            onmouseover="this.style.backgroundColor='#f8fafc';"
                            onmouseout="this.style.backgroundColor='transparent';">
                            {{-- 1. Tanggal & Waktu --}}
                            <td style="padding: 14px 16px; border-bottom: 1px solid #f1f5f9; white-space: nowrap; vertical-align: top;">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.8rem;">{{ $row['tanggal_formatted'] }}</div>
                                <div style="font-size: 0.72rem; color: #64748b; margin-top: 2px;">{{ $row['waktu_formatted'] }}</div>
                            </td>

                            {{-- 2. Ref / No Pesanan --}}
                            <td style="padding: 14px 16px; border-bottom: 1px solid #f1f5f9; white-space: nowrap; vertical-align: top;">
                                <div style="font-weight: 700; color: #0f172a; font-size: 0.8rem;">{{ $row['no_pesanan'] }}</div>
                                @if($row['referensi'] && $row['referensi'] !== $row['no_pesanan'])
                                    <div style="font-size: 0.7rem; color: #64748b; margin-top: 2px; max-width: 150px; overflow: hidden; text-overflow: ellipsis;" title="{{ $row['referensi'] }}">
                                        Ref: {{ $row['referensi'] }}
                                    </div>
                                @endif
                                <div style="font-size: 0.68rem; color: #94a3b8; margin-top: 2px;">{{ $row['kanal'] }}</div>
                            </td>

                            {{-- 3. Keterangan Mutasi --}}
                            <td style="padding: 14px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: top;">
                                <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 4px; flex-wrap: wrap;">
                                    @if($isMasuk)
                                        <span style="background: #dcfce7; color: #166534; font-size: 0.65rem; font-weight: 800; padding: 2px 7px; border-radius: 4px; letter-spacing: 0.03em;">
                                            <i class="fas fa-arrow-down me-1"></i>MASUK (CR)
                                        </span>
                                    @else
                                        <span style="background: #fee2e2; color: #991b1b; font-size: 0.65rem; font-weight: 800; padding: 2px 7px; border-radius: 4px; letter-spacing: 0.03em;">
                                            <i class="fas fa-arrow-up me-1"></i>KELUAR (DB)
                                        </span>
                                    @endif
                                    <span style="font-size: 0.7rem; font-weight: 700; color: #475569;">{{ $row['label_kategori'] }}</span>
                                </div>
                                <div style="font-weight: 600; color: #1e293b; font-size: 0.8rem; line-height: 1.4;">
                                    {{ $row['keterangan'] }}
                                </div>
                                @if(!empty($row['rincian']))
                                    <div style="font-size: 0.72rem; color: #64748b; margin-top: 3px; line-height: 1.4;">
                                        {{ $row['rincian'] }}
                                    </div>
                                @endif
                            </td>

                            {{-- 4. Pihak / Penerima & Rekening --}}
                            <td style="padding: 14px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: top;">
                                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                    <span style="{{ $roleBadgeStyle }} font-size: 0.65rem; font-weight: 700; padding: 2px 7px; border-radius: 999px;">
                                        {{ $isMasuk ? 'Dari ' . $row['pihak_role'] : 'Ke ' . $row['pihak_role'] }}
                                    </span>
                                    <span style="font-weight: 700; color: #0f172a; font-size: 0.8rem;">{{ $row['pihak_nama'] }}</span>
                                </div>
                                <div style="font-size: 0.73rem; color: #475569; margin-top: 4px; line-height: 1.4;">
                                    @if($isMasuk)
                                        <div><i class="fas fa-credit-card text-muted me-1"></i>{{ $row['kanal'] }}</div>
                                        @if($row['nomor_rekening'] && $row['nomor_rekening'] !== '-')
                                            <div style="font-size: 0.7rem; color: #64748b;">
                                                Rek: {{ $row['nama_bank'] }} {{ $row['nomor_rekening'] }}
                                            </div>
                                        @endif
                                    @else
                                        <div style="font-weight: 600; color: #334155;">
                                            <i class="fas fa-university text-muted me-1"></i>{{ $row['nama_bank'] }}
                                            @if($row['nomor_rekening'] && $row['nomor_rekening'] !== '-')
                                                — <span style="font-variant-numeric: tabular-nums;">{{ $row['nomor_rekening'] }}</span>
                                            @endif
                                        </div>
                                        <div style="font-size: 0.7rem; color: #64748b;">
                                            a.n. {{ $row['atas_nama'] }}
                                        </div>
                                    @endif
                                </div>
                            </td>

                            {{-- 5. Saldo Masuk (Kredit) --}}
                            <td style="padding: 14px 16px; border-bottom: 1px solid #f1f5f9; text-align: right; vertical-align: top; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                @if($row['kredit'] > 0)
                                    <span style="font-weight: 800; color: #059669;">
                                        + Rp {{ number_format($row['kredit'], 0, ',', '.') }}
                                    </span>
                                @else
                                    <span style="color: #cbd5e1;">-</span>
                                @endif
                            </td>

                            {{-- 6. Saldo Keluar (Debit) --}}
                            <td style="padding: 14px 16px; border-bottom: 1px solid #f1f5f9; text-align: right; vertical-align: top; white-space: nowrap; font-variant-numeric: tabular-nums;">
                                @if($row['debit'] > 0)
                                    <span style="font-weight: 800; color: #dc2626;">
                                        - Rp {{ number_format($row['debit'], 0, ',', '.') }}
                                    </span>
                                @else
                                    <span style="color: #cbd5e1;">-</span>
                                @endif
                            </td>

                            {{-- 7. Saldo Berjalan --}}
                            <td style="padding: 14px 16px; border-bottom: 1px solid #f1f5f9; text-align: right; vertical-align: top; white-space: nowrap; font-weight: 800; color: #0f172a; font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($row['saldo'], 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="padding: 56px 20px; text-align: center; color: #94a3b8;">
                                <i class="fas fa-receipt" style="font-size: 2.3rem; color: #cbd5e1; margin-bottom: 10px; display: block;"></i>
                                <div style="font-size: 0.9rem; font-weight: 600; color: #64748b;">
                                    @if($filtered_totals['is_filtered'])
                                        Tidak ada mutasi yang sesuai dengan filter atau pencarian pada periode {{ $periode['label'] }}.
                                    @else
                                        Belum ada mutasi rekening bersama yang tercatat pada periode {{ $periode['label'] }}.
                                    @endif
                                </div>
                                <div style="font-size: 0.76rem; color: #94a3b8; margin-top: 4px;">
                                    Silakan pilih bulan atau tahun lain untuk melihat riwayat mutasi.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    @if($filtered_totals['is_filtered'])
                        <tr style="background: #f8fafc; font-weight: 700;">
                            <td colspan="4" style="padding: 13px 16px; border-top: 2px solid #e2e8f0; color: #475569; font-size: 0.78rem; text-transform: uppercase;">
                                Total Sesuai Filter ({{ $filtered_totals['jumlah_baris'] }} mutasi)
                            </td>
                            <td style="padding: 13px 16px; border-top: 2px solid #e2e8f0; text-align: right; color: #059669; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                + Rp {{ number_format($filtered_totals['total_masuk'], 0, ',', '.') }}
                            </td>
                            <td style="padding: 13px 16px; border-top: 2px solid #e2e8f0; text-align: right; color: #dc2626; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                - Rp {{ number_format($filtered_totals['total_keluar'], 0, ',', '.') }}
                            </td>
                            <td style="padding: 13px 16px; border-top: 2px solid #e2e8f0; text-align: right; color: #64748b; font-size: 0.74rem;">
                                Saldo Riil
                            </td>
                        </tr>
                    @endif
                    <tr style="background: #f0fdf4;">
                        <td colspan="4" style="padding: 14px 16px; border-top: 2px solid #bbf7d0; font-weight: 800; color: #166534; font-size: 0.8rem; text-transform: uppercase;">
                            Total Mutasi &amp; Saldo Akhir Periode {{ $periode['label'] }}
                        </td>
                        <td style="padding: 14px 16px; border-top: 2px solid #bbf7d0; text-align: right; font-weight: 800; color: #059669; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            + Rp {{ number_format($ringkasan['total_masuk'], 0, ',', '.') }}
                        </td>
                        <td style="padding: 14px 16px; border-top: 2px solid #bbf7d0; text-align: right; font-weight: 800; color: #dc2626; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            - Rp {{ number_format($ringkasan['total_keluar'], 0, ',', '.') }}
                        </td>
                        <td style="padding: 14px 16px; border-top: 2px solid #bbf7d0; text-align: right; font-weight: 800; color: #0f172a; font-size: 0.9rem; font-variant-numeric: tabular-nums; white-space: nowrap;">
                            Rp {{ number_format($ringkasan['saldo_akhir'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    {{-- ANTREAN PENCAIRAN (BELUM DITRANSFER / SIAP DICAIRKAN) --}}
    @if($antrean_pencairan->isNotEmpty())
        <div style="background: #ffffff; border: 1px solid #fde68a; border-radius: 10px; box-shadow: 0 1px 3px rgba(0,0,0,0.03); overflow: hidden;">
            <div style="padding: 13px 20px; background: #fffbeb; border-bottom: 1px solid #fde68a; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;">
                <div>
                    <h5 style="margin: 0; font-size: 0.88rem; font-weight: 800; color: #92400e;">
                        <i class="fas fa-clock me-2"></i>Antrean Pencairan Dana (Siap Ditransfer)
                    </h5>
                    <p style="margin: 2px 0 0 0; font-size: 0.74rem; color: #b45309;">
                        Klik tombol <strong>Cairkan Dana</strong> untuk melihat rekening penerima dan mengonfirmasi transfer agar langsung tercatat sebagai Saldo Keluar pada laporan mutasi.
                    </p>
                </div>
                <div style="font-size: 0.82rem; font-weight: 800; color: #92400e; font-variant-numeric: tabular-nums;">
                    Total Antrean: Rp {{ number_format($ringkasan['total_antrean_pencairan'], 0, ',', '.') }}
                </div>
            </div>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: separate; border-spacing: 0; text-align: left; font-size: 0.8rem;">
                    <thead>
                        <tr style="background: #f8fafc; color: #64748b; font-weight: 700; text-transform: uppercase; font-size: 0.68rem;">
                            <th style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0;">Tanggal</th>
                            <th style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0;">No. Pesanan</th>
                            <th style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0;">Penerima</th>
                            <th style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0;">Rekening Tujuan</th>
                            <th style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0;">Status</th>
                            <th style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; text-align: right;">Nominal</th>
                            <th class="no-print" style="padding: 11px 16px; border-bottom: 1px solid #e2e8f0; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($antrean_pencairan as $item)
                            <tr>
                                <td style="padding: 11px 16px; border-bottom: 1px solid #f1f5f9; white-space: nowrap;">
                                    <div style="font-weight: 600; color: #0f172a;">{{ $item['tanggal_formatted'] }}</div>
                                    <div style="font-size: 0.7rem; color: #64748b;">{{ $item['waktu_formatted'] }}</div>
                                </td>
                                <td style="padding: 11px 16px; border-bottom: 1px solid #f1f5f9; font-weight: 700; color: #0f172a; white-space: nowrap;">
                                    {{ $item['no_pesanan'] }}
                                </td>
                                <td style="padding: 11px 16px; border-bottom: 1px solid #f1f5f9;">
                                    <span style="background: {{ $item['kategori'] === 'kurir' ? '#eff6ff' : '#ecfdf5' }}; color: {{ $item['kategori'] === 'kurir' ? '#1d4ed8' : '#047857' }}; font-size: 0.65rem; font-weight: 700; padding: 2px 7px; border-radius: 999px; margin-right: 5px;">
                                        {{ $item['pihak_role'] }}
                                    </span>
                                    <strong style="color: #0f172a;">{{ $item['pihak_nama'] }}</strong>
                                </td>
                                <td style="padding: 11px 16px; border-bottom: 1px solid #f1f5f9;">
                                    @if($item['rekening_lengkap'])
                                        <div style="font-weight: 600; color: #334155;">{{ $item['nama_bank'] }} — <span style="font-variant-numeric: tabular-nums;">{{ $item['nomor_rekening'] }}</span></div>
                                        <div style="font-size: 0.7rem; color: #64748b;">a.n. {{ $item['atas_nama'] }}</div>
                                    @else
                                        <span style="color: #dc2626; font-weight: 600; font-size: 0.74rem;">
                                            <i class="fas fa-exclamation-triangle me-1"></i>Rekening belum dilengkapi
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 11px 16px; border-bottom: 1px solid #f1f5f9;">
                                    <span style="background: #fef3c7; color: #92400e; border: 1px solid #fde68a; font-size: 0.68rem; font-weight: 700; padding: 3px 9px; border-radius: 999px; white-space: nowrap;">
                                        {{ $item['status_pencairan'] }}
                                    </span>
                                </td>
                                <td style="padding: 11px 16px; border-bottom: 1px solid #f1f5f9; text-align: right; font-weight: 800; color: #92400e; font-variant-numeric: tabular-nums; white-space: nowrap;">
                                    Rp {{ number_format($item['nominal'], 0, ',', '.') }}
                                </td>
                                <td class="no-print" style="padding: 11px 16px; border-bottom: 1px solid #f1f5f9; text-align: center; white-space: nowrap;">
                                    <button type="button"
                                            onclick="bukaModalPencairanLaporan(this)"
                                            data-url="{{ route('admin.pencairan.konfirmasi', $item['id_pencairan']) }}"
                                            data-pesanan="{{ $item['no_pesanan'] }}"
                                            data-role="{{ $item['pihak_role'] }}"
                                            data-nama="{{ $item['pihak_nama'] }}"
                                            data-nominal="Rp {{ number_format($item['nominal'], 0, ',', '.') }}"
                                            data-bank="{{ $item['nama_bank'] }}"
                                            data-norek="{{ $item['nomor_rekening'] }}"
                                            data-atas-nama="{{ $item['atas_nama'] }}"
                                            data-lengkap="{{ $item['rekening_lengkap'] ? '1' : '0' }}"
                                            style="background: #2e7d32; color: #ffffff; border: none; padding: 6px 12px; border-radius: 7px; font-weight: 700; font-size: 0.74rem; cursor: pointer; display: inline-flex; align-items: center; gap: 5px; box-shadow: 0 2px 4px rgba(46,125,50,0.2);">
                                        <i class="fas fa-paper-plane"></i> Cairkan Dana
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

{{-- MODAL KONFIRMASI PENCAIRAN DANA (TAMPILKAN REKENING PENERIMA, TANPA UNGGAH BUKTI) --}}
<div id="modalPencairanLaporan" class="no-print" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 12px; max-width: 440px; width: 100%; overflow: hidden; box-shadow: 0 20px 30px -5px rgba(15,23,42,0.2);">
        <div style="padding: 16px 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h4 style="margin: 0; font-size: 0.98rem; font-weight: 800; color: #0f172a;">
                    <i class="fas fa-money-bill-transfer text-success me-2"></i>Pencairan Dana ke <span id="lpRole">-</span>
                </h4>
                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                    Pesanan: <strong id="lpPesanan">-</strong>
                </div>
            </div>
            <button type="button" onclick="tutupModalPencairanLaporan()" style="background: none; border: none; font-size: 1.3rem; color: #94a3b8; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <div style="padding: 18px 20px;">
            <p style="font-size: 0.8rem; color: #475569; margin: 0 0 14px 0; line-height: 1.5;">
                Silakan transfer dana sesuai nominal di bawah ini ke rekening tujuan penerima, lalu klik konfirmasi agar tercatat pada laporan mutasi rekening bersama.
            </p>

            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 14px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;">
                <span style="font-size: 0.74rem; font-weight: 700; color: #166534; text-transform: uppercase;">Nominal Transfer</span>
                <strong id="lpNominal" style="font-size: 1.15rem; font-weight: 800; color: #15803d; font-variant-numeric: tabular-nums;">-</strong>
            </div>

            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-bottom: 14px;">
                <div style="margin-bottom: 10px;">
                    <div style="font-size: 0.68rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Penerima</div>
                    <div id="lpNama" style="font-size: 0.9rem; font-weight: 700; color: #0f172a;">-</div>
                </div>
                <div style="margin-bottom: 10px;">
                    <div style="font-size: 0.68rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Nama Bank / E-Wallet</div>
                    <div id="lpBank" style="font-size: 0.9rem; font-weight: 700; color: #0f172a;">-</div>
                </div>
                <div style="margin-bottom: 10px;">
                    <div style="font-size: 0.68rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Nomor Rekening Tujuan</div>
                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-top: 2px;">
                        <div id="lpNoRek" style="font-size: 1.08rem; font-weight: 800; color: #0f172a; letter-spacing: 0.04em; font-variant-numeric: tabular-nums;">-</div>
                        <button type="button" id="btnSalinNoRekLaporan" onclick="salinNoRekLaporan()"
                                style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; padding: 4px 10px; border-radius: 6px; font-size: 0.72rem; font-weight: 600; cursor: pointer;">
                            <i class="fas fa-copy me-1"></i>Salin
                        </button>
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.68rem; color: #64748b; font-weight: 700; text-transform: uppercase;">Atas Nama (Pemilik Rekening)</div>
                    <div id="lpAtasNama" style="font-size: 0.9rem; font-weight: 700; color: #0f172a;">-</div>
                </div>
            </div>

            <div id="lpPeringatanRekening" style="display: none; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 12px; border-radius: 8px; font-size: 0.76rem; font-weight: 600; margin-bottom: 14px;">
                <i class="fas fa-exclamation-circle me-1"></i> Data rekening penerima belum lengkap. Minta penerima melengkapi nomor rekening terlebih dahulu sebelum mencairkan dana.
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 6px;">
                <button type="button" onclick="tutupModalPencairanLaporan()"
                        style="background: #ffffff; color: #475569; border: 1px solid #cbd5e1; padding: 8px 14px; border-radius: 7px; font-weight: 600; font-size: 0.8rem; cursor: pointer;">
                    Batal
                </button>
                <form id="formPencairanLaporan" action="" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" id="btnSubmitPencairanLaporan"
                            style="background: #2e7d32; color: #ffffff; border: none; padding: 8px 16px; border-radius: 7px; font-weight: 700; font-size: 0.8rem; cursor: pointer;">
                        <i class="fas fa-check me-1"></i>Konfirmasi Sudah Ditransfer
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    function bukaModalPencairanLaporan(btn) {
        const lengkap = btn.dataset.lengkap === '1';
        document.getElementById('lpRole').textContent = btn.dataset.role || '-';
        document.getElementById('lpPesanan').textContent = btn.dataset.pesanan || '-';
        document.getElementById('lpNominal').textContent = btn.dataset.nominal || '-';
        document.getElementById('lpNama').textContent = btn.dataset.nama || '-';
        document.getElementById('lpBank').textContent = btn.dataset.bank || 'Belum diatur';
        document.getElementById('lpNoRek').textContent = btn.dataset.norek || 'Belum diatur';
        document.getElementById('lpAtasNama').textContent = btn.dataset.atasNama || 'Belum diatur';
        document.getElementById('formPencairanLaporan').action = btn.dataset.url || '';

        const warning = document.getElementById('lpPeringatanRekening');
        const submitBtn = document.getElementById('btnSubmitPencairanLaporan');
        const copyBtn = document.getElementById('btnSalinNoRekLaporan');

        if (lengkap) {
            warning.style.display = 'none';
            submitBtn.disabled = false;
            submitBtn.style.opacity = '1';
            submitBtn.style.cursor = 'pointer';
            copyBtn.style.display = 'inline-block';
        } else {
            warning.style.display = 'block';
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.5';
            submitBtn.style.cursor = 'not-allowed';
            copyBtn.style.display = 'none';
        }

        document.getElementById('modalPencairanLaporan').style.display = 'flex';
    }

    function tutupModalPencairanLaporan() {
        document.getElementById('modalPencairanLaporan').style.display = 'none';
    }

    function salinNoRekLaporan() {
        const noRek = document.getElementById('lpNoRek').textContent.trim();
        if (!noRek || noRek === '-' || noRek === 'Belum diatur') return;

        if (navigator.clipboard) {
            navigator.clipboard.writeText(noRek).then(function () {
                const btn = document.getElementById('btnSalinNoRekLaporan');
                btn.innerHTML = '<i class="fas fa-check me-1"></i>Tersalin';
                setTimeout(function () {
                    btn.innerHTML = '<i class="fas fa-copy me-1"></i>Salin';
                }, 1500);
            });
        }
    }
</script>

<style>
    @media (max-width: 992px) {
        .stat-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }
    @media (max-width: 576px) {
        .stat-grid-4 {
            grid-template-columns: 1fr !important;
        }
    }
    @media print {
        .sidebar,
        .top-navbar,
        .no-print {
            display: none !important;
        }
        .main-content {
            margin-left: 0 !important;
        }
        .content-area {
            padding: 0 !important;
        }
        body {
            background: #ffffff !important;
        }
        .laporan-keuangan-wrapper {
            max-width: 100% !important;
        }
    }
</style>
@endsection
