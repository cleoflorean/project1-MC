@extends('layouts.admin')


@section('title', 'Laporan Keuangan - Tani Harvest')
@section('header_title', 'Laporan Keuangan & Mutasi Rekening Bersama')

@section('content')
<div class="laporan-keuangan-wrapper">

    <div class="container-fluid p-0">

    {{-- ALERT NOTIFIKASI --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3 no-print" role="alert">
            <i class="fas fa-check-circle me-2"></i> <strong>{{ session('success') }}</strong>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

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
            </p>
        </div>
    </div>

    <div class="card laporan-info-card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white pt-4 pb-3 px-4 border-bottom">
            <h5 class="fw-bold text-dark mb-1">
                <i class="fas fa-box-open text-success me-2"></i> Laporan Barang Tidak Sampai &amp; Kendala Pengiriman
            </h5>
            <p class="text-muted small mb-0">
                Daftar laporan kendala pengiriman atau barang tidak sampai dari pembeli akan ditampilkan di halaman ini.
            </p>
        </div>
        <div class="no-print laporan-action-buttons" style="display: flex; gap: 8px; flex-wrap: wrap;">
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

        <div class="table-responsive-custom">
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

</div>
</div>

<style>
    /* Layout utama halaman laporan keuangan */
    .laporan-keuangan-wrapper {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        margin: 0 auto;
        padding: 0 2px 24px;
        color: #1e293b;
        font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        box-sizing: border-box;
    }

    .laporan-keuangan-wrapper *,
    .laporan-keuangan-wrapper *::before,
    .laporan-keuangan-wrapper *::after {
        box-sizing: border-box;
    }

    .laporan-keuangan-wrapper .container-fluid {
        width: 100%;
        max-width: 100%;
        min-width: 0;
    }

    .laporan-keuangan-wrapper h2,
    .laporan-keuangan-wrapper h5,
    .laporan-keuangan-wrapper p {
        overflow-wrap: anywhere;
    }

    .laporan-keuangan-wrapper .laporan-info-card {
        width: 100%;
        margin-bottom: 16px;
    }

    .laporan-keuangan-wrapper .laporan-action-buttons {
        padding: 10px 16px;
        align-items: center;
    }

    .laporan-keuangan-wrapper .laporan-action-buttons a,
    .laporan-keuangan-wrapper .laporan-action-buttons button {
        min-height: 36px;
    }

    /* Kartu ringkasan: empat kolom di desktop, menyesuaikan layar kecil */
    .laporan-keuangan-wrapper .stat-grid-4 {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
        width: 100%;
        min-width: 0;
    }

    .laporan-keuangan-wrapper .stat-grid-4 > div {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .laporan-keuangan-wrapper .stat-grid-4 > div > div,
    .laporan-keuangan-wrapper .stat-grid-4 small {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    /* Filter: boleh turun ke baris berikutnya, tidak memaksa halaman melebar */
    .laporan-keuangan-wrapper form.no-print {
        width: 100%;
        min-width: 0;
    }

    .laporan-keuangan-wrapper form.no-print > div {
        min-width: 0;
        row-gap: 10px;
    }

    .laporan-keuangan-wrapper form.no-print > div > div {
        min-width: 0;
    }

    .laporan-keuangan-wrapper form.no-print select,
    .laporan-keuangan-wrapper form.no-print input,
    .laporan-keuangan-wrapper form.no-print button {
        max-width: 100%;
    }

    /* Tabel tetap utuh dan dapat digeser horizontal pada layar sempit */
    .laporan-keuangan-wrapper .table-responsive-custom {
        display: block;
        width: 100%;
        max-width: 100%;
        overflow-x: auto;
        overflow-y: hidden;
        -webkit-overflow-scrolling: touch;
    }

    .laporan-keuangan-wrapper .table-responsive-custom table {
        width: 100%;
        min-width: 1080px;
        border-collapse: separate;
        border-spacing: 0;
    }

    .laporan-keuangan-wrapper .table-responsive-custom th,
    .laporan-keuangan-wrapper .table-responsive-custom td {
        vertical-align: top;
    }

    @media (max-width: 1200px) {
        .laporan-keuangan-wrapper .stat-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }
    }

    @media (max-width: 768px) {
        .laporan-keuangan-wrapper {
            padding: 0 0 20px;
        }

        .laporan-keuangan-wrapper .stat-grid-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 10px !important;
        }

        .laporan-keuangan-wrapper form.no-print > div {
            flex-direction: column;
            align-items: stretch !important;
        }

        .laporan-keuangan-wrapper form.no-print > div > div {
            width: 100%;
            justify-content: flex-start !important;
        }

        .laporan-keuangan-wrapper form.no-print > div > div select,
        .laporan-keuangan-wrapper form.no-print > div > div input {
            flex: 1 1 160px;
            min-width: 0;
        }

        .laporan-keuangan-wrapper .rekening-info {
            align-items: flex-start;
        }
    }

    @media (max-width: 480px) {
        .laporan-keuangan-wrapper .stat-grid-4 {
            grid-template-columns: 1fr !important;
        }

        .laporan-keuangan-wrapper .laporan-action-buttons {
            padding: 10px 12px;
        }

        .laporan-keuangan-wrapper .laporan-action-buttons a,
        .laporan-keuangan-wrapper .laporan-action-buttons button {
            flex: 1 1 auto;
            justify-content: center;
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
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
        }

        .laporan-keuangan-wrapper .stat-grid-4 {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        }

        .laporan-keuangan-wrapper .table-responsive-custom {
            overflow: visible !important;
        }

        .laporan-keuangan-wrapper .table-responsive-custom table {
            min-width: 0 !important;
            font-size: 8px !important;
        }

        .laporan-keuangan-wrapper .table-responsive-custom th,
        .laporan-keuangan-wrapper .table-responsive-custom td {
            padding: 5px !important;
        }
    }
</style>
@endsection
