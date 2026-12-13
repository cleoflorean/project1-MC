@extends('layouts.admin')

@section('title', 'Pusat Kelola Transaksi')
@section('header_title', 'Kelola & Verifikasi Pembayaran')

@section('content')
<div style="font-family: 'Inter', sans-serif; max-width: 1200px; margin: 0 auto; color: #1e293b;">
    
    {{-- BAR ATAS: JUDUL UTAMA --}}
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #e2e8f0; padding-bottom: 12px;">
        <div>
            <h2 style="margin: 0; font-size: 1.15rem; font-weight: 800; tracking: -0.025em; color: #0f172a;">Pusat Kelola Transaksi</h2>
            <p style="margin: 2px 0 0 0; color: #64748b; font-size: 0.75rem;">Verifikasi bukti pembayaran, pantau status pengiriman, dan kelola pencairan dana<p>
        </div>
    </div>

    {{-- NOTIFIKASI SYSTEM --}}
    @if(session('success'))
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 10px 14px; border-radius: 6px; margin-bottom: 15px; font-weight: 500; font-size: 0.75rem; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-check-circle" style="color: #16a34a;"></i> {{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div style="background: #fff1f2; border: 1px solid #fecdd3; color: #991b1b; padding: 10px 14px; border-radius: 6px; margin-bottom: 15px; font-weight: 500; font-size: 0.75rem; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-exclamation-circle" style="color: #dc2626;"></i> {{ session('error') }}
        </div>
    @endif

    {{-- KONTROL UTAMA: FILTER & PENCARIAN --}}
    <div style="background: white; padding: 12px 16px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 15px; display: flex; gap: 12px; align-items: center; justify-content: space-between; flex-wrap: wrap;">
        
        <div style="display: flex; gap: 10px; flex-grow: 1; align-items: center; flex-wrap: wrap;">
            {{-- SEARCH BAR COMPACT --}}
            <div style="position: relative; width: 260px; max-width: 100%;">
                <span style="position: absolute; left: 10px; top: 7px; color: #94a3b8; font-size: 0.75rem;"><i class="fas fa-search"></i></span>
                <input type="text" id="cariInput" onkeyup="jalankanSmartFilter()" placeholder="Cari nama pembeli atau komoditas..." style="width: 100%; padding: 6px 10px 6px 30px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.75rem; outline: none; color: #334155; transition: all 0.2s;" onfocus="this.style.borderColor='#3b82f6'; this.style.boxShadow='0 0 0 2px rgba(59,130,246,0.1)'" onblur="this.style.borderColor='#cbd5e1'; this.style.boxShadow='none'">
            </div>

            {{-- DROPDOWN FILTER --}}
            <div style="position: relative; width: 200px;">
                <span style="position: absolute; left: 10px; top: 7px; color: #64748b; font-size: 0.75rem; pointer-events: none;"><i class="fas fa-filter"></i></span>
                <select id="filterStatusSelect" onchange="jalankanSmartFilter()" style="width: 100%; padding: 6px 28px 6px 28px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 0.75rem; outline: none; color: #334155; appearance: none; background: white; cursor: pointer; font-weight: 500; transition: all 0.2s;" onfocus="this.style.borderColor='#3b82f6'" onblur="this.style.borderColor='#cbd5e1'">
                    <option value="all">Semua Status Transaksi</option>
                    <option value="unpaid">Belum Bayar</option>
                    <option value="pending">Perlu Verifikasi Admin</option>
                    <option value="escrow">Sedang Berjalan (Escrow)</option>
                    <option value="ready">Ditahan (Ada Komplain)</option>
                    <option value="done">Selesai Cair / Dibatalkan</option>
                </select>
                <span style="position: absolute; right: 10px; top: 8px; color: #94a3b8; pointer-events: none; font-size: 0.65rem;"><i class="fas fa-chevron-down"></i></span>
            </div>
        </div>

        <div style="font-size: 0.7rem; color: #64748b; font-weight: 500;">
            Total: <span id="CounterData" style="color: #0f172a; font-weight: 700;">{{ count($semuaTransaksi ?? []) }}</span> data ditemukan
        </div>
    </div>

    {{-- TABEL UTAMA --}}
    <div style="background: white; border-radius: 8px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05); overflow: hidden;">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: separate; border-spacing: 0; text-align: left; font-size: 0.85rem;">
                <thead>
                    <tr style="background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.5px;">
                        <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; border-top-left-radius: 8px; text-align: center;">Transaksi</th>
                        <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; text-align: center;">Petani</th>
                        <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; text-align: center;">Pembeli</th>
                        <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; text-align: center;">Komoditas</th>
                        <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; text-align: center;">Status Info</th>
                        <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; text-align: center;">Bukti Pengiriman</th>
                        <th style="padding: 16px 20px; border-bottom: 2px solid #e2e8f0; border-top-right-radius: 8px; text-align: center;">Aksi Kendali</th>
                    </tr>
                </thead>
                <tbody id="transaksiTableBody" style="color: #334155;">
                    @forelse($semuaTransaksi ?? [] as $trx)
                @php
                    $statusPesanan = strtolower(trim(optional($trx->pengiriman)->StatusPesanan ?? ''));
                    $statusPembayaran = strtolower(trim($trx->StatusPembayaran ?? ''));
                    $statusMidtrans = strtolower(trim($trx->transaction_status ?? ''));

                    $klasterStatus = 'unknown';

                    // 1. Pembayaran dibatalkan atau ditolak
                    if (
                        in_array($statusPembayaran, ['ditolak', 'dibatalkan']) ||
                        in_array($statusMidtrans, ['cancel', 'expire', 'deny']) ||
                        $statusPesanan === 'dibatalkan'
                    ) {
                        $klasterStatus = 'done';

                    // 2. Dana sudah dicairkan ke petani
                    } elseif ($statusPembayaran === 'dana dicairkan') {
                        $klasterStatus = 'done';

                    // 3. Barang sudah diterima pembeli
                    } elseif (
                        in_array($statusPesanan, [
                            'pesanan selesai',
                            'selesai',
                            'pesanan diterima',
                            'barang diterima',
                            'diterima'
                        ])
                    ) {
                        $klasterStatus = 'ready';

                    // 3. Pembayaran berhasil dan dana berada di escrow
                    } elseif (
                        in_array($statusMidtrans, ['settlement', 'capture']) ||
                        in_array($statusPembayaran, ['sudah dibayar', 'lunas', 'dana diterima'])
                    ) {
                        $klasterStatus = 'escrow';

                    // 4. Menunggu verifikasi pembayaran manual
                    } elseif (
                        in_array($statusPembayaran, [
                            'menunggu verifikasi admin',
                            'menunggu verifikasi'
                        ])
                    ) {
                        $klasterStatus = 'pending';

                    // 5. Belum melakukan pembayaran
                    } elseif (
                        in_array($statusPembayaran, [
                            'belum bayar',
                            'menunggu pembayaran',
                            'belum dibayar'
                        ])
                    ) {
                        $klasterStatus = 'unpaid';
                    }
                @endphp

                @php
                    $pengiriman = $trx->pengiriman;
                    $buktiList = [];
                    $fotoPaths = [];

                    if ($pengiriman) {
                        foreach ($pengiriman->tracking as $tr) {
                            $fotoUrl = $tr->foto_bukti ? asset('storage/' . $tr->foto_bukti) : null;
                            if ($tr->foto_bukti) {
                                $fotoPaths[] = $tr->foto_bukti;
                            }
                            $buktiList[] = [
                                'tahap'   => $tr->status_log,
                                'waktu'   => $tr->waktu_scan ? \Carbon\Carbon::parse($tr->waktu_scan)->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                                'catatan' => $tr->catatan ?? '',
                                'foto'    => $fotoUrl,
                            ];
                        }

                        if (!empty($pengiriman->foto_resi_awal) && !in_array($pengiriman->foto_resi_awal, $fotoPaths, true)) {
                            array_unshift($buktiList, [
                                'tahap'   => 'Barang Siap Dikirim (Petani)',
                                'waktu'   => $pengiriman->created_at ? $pengiriman->created_at->translatedFormat('d M Y, H:i') . ' WIB' : '-',
                                'catatan' => $pengiriman->catatan ?? '',
                                'foto'    => asset('storage/' . $pengiriman->foto_resi_awal),
                            ]);
                        }
                    }

                    $jumlahFoto = collect($buktiList)->whereNotNull('foto')->count();
                @endphp


                    <tr class="trx-row" data-status="{{ $klasterStatus }}" style="transition: all 0.2s ease; border-bottom: 1px solid #f1f5f9;" onmouseover="this.style.backgroundColor='#f8fafc'; this.style.transform='translateY(-1px)';" onmouseout="this.style.backgroundColor='transparent'; this.style.transform='none';">
                        
                        {{-- 1. Transaksi Info --}}
                        <td style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9;">
                            <div style="font-weight: 800; color: #0f172a; font-size: 0.9rem; margin-bottom: 4px;">{{ $trx->no_pesanan ?? '-' }}</div>
                            <div style="font-weight: 700; color: #059669; font-size: 0.85rem; margin-bottom: 4px;">Rp {{ number_format($trx->TotalBayar, 0, ',', '.') }}</div>
                            <div style="color: #94a3b8; font-size: 0.75rem;">{{ $trx->created_at ? $trx->created_at->format('d M Y') : '-' }}</div>
                        </td>

                        {{-- 2. PETANI --}}
                        <td style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9;" class="searchable-cell">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem; flex-shrink: 0;">
                                    {{ strtoupper(substr($trx->penawaran->petani->username ?? 'P', 0, 1)) }}
                                </div>
                                <div style="font-weight: 700; color: #1e293b; font-size: 0.85rem;">
                                    {{ $trx->penawaran->petani->username ?? '-' }}
                                </div>
                            </div>
                        </td>

                        {{-- 3. PEMBELI --}}
                        <td style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9;" class="searchable-cell">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div style="width: 32px; height: 32px; border-radius: 50%; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 0.8rem; flex-shrink: 0;">
                                    {{ strtoupper(substr($trx->penawaran->permintaan->user->username ?? 'G', 0, 1)) }}
                                </div>
                                <div style="font-weight: 700; color: #1e293b; font-size: 0.85rem;">
                                    {{ $trx->penawaran->permintaan->user->username ?? 'Guest' }}
                                </div>
                            </div>
                        </td>
                        
                        {{-- 4. Komoditas --}}
                        <td style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; text-align: center;" class="searchable-cell">
                            <div style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                <div style="font-weight: 700; color: #1e293b; font-size: 0.85rem;">
                                    {{ $trx->penawaran->permintaan->komoditas->namatanaman ?? '-' }}
                                </div>
                                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">
                                    {{ $trx->penawaran->permintaan->komoditas->komoditas ?? '-' }}
                                </div>
                            </div>
                        </td>
                        
                        {{-- 3. Status Info --}}
                        <td style="padding: 16px 20px; border-bottom: 1px solid #f1f5f9; text-align: center;">
                            <div style="display: flex; flex-direction: column; gap: 6px; align-items: center; justify-content: center;">
                                <div>
                                    @if($klasterStatus === 'unpaid')
                                        <span style="background: #f1f5f9; color: #64748b; padding: 4px 10px; border-radius: 9999px; font-weight: 600; font-size: 0.7rem; border: 1px solid #e2e8f0; display: inline-block;">Belum Bayar</span>
                                    @elseif($klasterStatus === 'pending')
                                        <span style="background: #fff7ed; color: #c2410c; padding: 4px 10px; border-radius: 9999px; font-weight: 600; font-size: 0.7rem; border: 1px solid #ffedd5; display: inline-block;">Belum Verifikasi</span>
                                    @elseif($klasterStatus === 'escrow' || $klasterStatus === 'ready')
                                        <span style="background: #ecfdf5; color: #047857; padding: 4px 10px; border-radius: 9999px; font-weight: 600; font-size: 0.7rem; border: 1px solid #d1fae5; display: inline-block;">Dana Diterima</span>
                                    @elseif($klasterStatus === 'done' && $trx->StatusPembayaran !== 'Ditolak' && $trx->StatusPembayaran !== 'Dibatalkan' && $statusPesanan !== 'Dibatalkan')
                                        <span style="background: #f0fdf4; color: #166534; padding: 4px 10px; border-radius: 9999px; font-weight: 600; font-size: 0.7rem; border: 1px solid #bbf7d0; display: inline-block;">Selesai (Cair)</span>
                                    @else
                                        <span style="background: #fef2f2; color: #991b1b; padding: 4px 10px; border-radius: 9999px; font-weight: 600; font-size: 0.7rem; border: 1px solid #fecaca; display: inline-block;">Dibatalkan</span>
                                    @endif
                                </div>
                                <div style="font-size: 0.7rem; font-weight: 600; color: #64748b;">
                                    @if(in_array($statusPesanan, ['pesanan selesai', 'selesai', 'pesanan diterima', 'barang diterima', 'diterima']))
                                        <span style="color: #059669;">Barang Diterima</span>
                                    @elseif($statusPesanan === 'dibatalkan' || in_array($statusPembayaran, ['dibatalkan', 'ditolak']))
                                        <span style="color: #dc2626;">Batal</span>
                                    @elseif($klasterStatus === 'unpaid')
                                        <span>Menunggu Pembayaran</span>
                                    @elseif($klasterStatus === 'escrow' && $statusPesanan === 'menunggu pembayaran')
                                        <span style="color: #0284c7;">Menunggu Diproses</span>
                                    @else
                                        <span style="color: #0284c7;">{{ $statusPesanan ? ucwords($statusPesanan) : 'Diproses' }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        
                        {{-- 6. Bukti Pengiriman --}}
                        <td style="padding: 16px 20px; text-align: center; border-bottom: 1px solid #f1f5f9;">
                            @if(count($buktiList) > 0)
                                <button type="button"
                                        onclick="bukaModalBuktiPengiriman(this)"
                                        data-pesanan="{{ $trx->no_pesanan ?? ('#' . $trx->idPembayaran) }}"
                                        data-resi="{{ $pengiriman->no_resi ?? '-' }}"
                                        data-kurir="{{ $pengiriman->kurir->username ?? 'Belum ditugaskan' }}"
                                        data-items="{{ json_encode($buktiList) }}"
                                        style="background: #ffffff; color: #334155; border: 1px solid #cbd5e1; padding: 6px 12px; border-radius: 8px; font-weight: 600; font-size: 0.75rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; box-shadow: 0 1px 2px rgba(0,0,0,0.05); transition: all 0.2s;"
                                        onmouseover="this.style.background='#f8fafc'; this.style.borderColor='#94a3b8';"
                                        onmouseout="this.style.background='#ffffff'; this.style.borderColor='#cbd5e1';">
                                    <i class="fas fa-images" style="color: #16a34a;"></i>
                                    {{ $jumlahFoto > 0 ? 'Bukti (' . $jumlahFoto . ')' : 'Riwayat' }}
                                </button>
                            @else
                                <span style="color: #cbd5e1; font-style: italic; font-size: 0.75rem;">Belum ada</span>
                            @endif
                        </td>
                        
                        {{-- 7. Aksi Kendali (Kode Baru) --}}
                        <td style="padding: 16px 20px; text-align: right; border-bottom: 1px solid #f1f5f9; min-width: 140px; width: 15%;">
                            <div style="display: flex; flex-direction: column; gap: 8px; align-items: center;">

                                @if($klasterStatus === 'unpaid' || $klasterStatus === 'pending')

                                    <form action="{{ route('admin.pembayaran.cekStatus', $trx->idPembayaran) }}"
                                        method="POST"
                                        onsubmit="return confirm('Periksa status pembayaran melalui Midtrans?')"
                                        style="margin: 0;">

                                        @csrf

                                        <button type="submit"
                                                style="background: #2563eb; color: white; border: none; padding: 7px 12px; border-radius: 6px; font-weight: 600; font-size: 0.7rem; cursor: pointer;">
                                            <i class="fas fa-sync-alt"></i>
                                            Periksa Status
                                        </button>
                                    </form>

                                    <span style="color: #10b981; font-size: 0.75rem; font-weight: 600;">
                                        <i class="fas fa-check-circle"></i>
                                        {{ $trx->StatusPembayaran }}
                                    </span>

                                @elseif($klasterStatus === 'escrow')

                                    @php
                                        $rekPembeli = optional($trx->penawaran->permintaan->user->rekening);
                                    @endphp

                                    <div style="color: #0284c7; font-size: 0.75rem; font-weight: 600; background: #e0f2fe; padding: 6px 12px; border-radius: 6px; text-align: center; line-height: 1.4; max-width: 130px; display: flex; justify-content: center; align-items: center;">
                                        Menunggu Pengiriman
                                    </div>

                                    <button type="button"
                                            onclick="bukaModalRefund('{{ route('admin.transaksi.refund', $trx->idPembayaran) }}', '{{ $rekPembeli->NamaBank ?? '' }}', '{{ $rekPembeli->NoRekening ?? '' }}', '{{ $rekPembeli->AtasNama ?? '' }}')"
                                            style="background: none; border: none; color: #ef4444; font-weight: 700; text-decoration: underline; font-size: 0.75rem; cursor: pointer; padding: 0; text-align: center;">
                                        Refund Dana
                                    </button>

                                @elseif($klasterStatus === 'ready')

                                    @php
                                        $rekPetani = optional($trx->penawaran->petani->rekening);
                                        $rekKurir = optional(optional($trx->pengiriman)->kurir?->rekening);
                                    @endphp

                                    <span style="color: #b45309; font-size: 0.7rem; font-weight: 700; background: #fffbeb; border: 1px solid #fde68a; padding: 4px 8px; border-radius: 6px; text-align: center;">
                                        <i class="fas fa-pause-circle"></i> Ditahan (Komplain)
                                    </span>

                                    <button type="button"
                                            data-url="{{ route('admin.transaksi.cairkan', $trx->idPembayaran) }}"
                                            data-pesanan="{{ $trx->no_pesanan ?? ('#' . $trx->idPembayaran) }}"
                                            data-total="Rp {{ number_format($trx->TotalBayar, 0, ',', '.') }}"
                                            data-hak-petani="Rp {{ number_format($trx->hak_petani, 0, ',', '.') }}"
                                            data-petani-nama="{{ $trx->penawaran->petani->username ?? '-' }}"
                                            data-petani-bank="{{ $rekPetani->NamaBank ?? '' }}"
                                            data-petani-norek="{{ $rekPetani->NoRekening ?? '' }}"
                                            data-petani-pemilik="{{ $rekPetani->AtasNama ?? '' }}"
                                            data-hak-kurir="Rp {{ number_format($trx->hak_kurir, 0, ',', '.') }}"
                                            data-kurir-nama="{{ optional($trx->pengiriman)->kurir->username ?? 'Belum ada kurir' }}"
                                            data-kurir-bank="{{ $rekKurir->NamaBank ?? '' }}"
                                            data-kurir-norek="{{ $rekKurir->NoRekening ?? '' }}"
                                            data-kurir-pemilik="{{ $rekKurir->AtasNama ?? '' }}"
                                            data-hak-admin="Rp {{ number_format($trx->hak_admin, 0, ',', '.') }}"
                                            onclick="bukaModalBagiHasil(this, true)"
                                            style="background: #3b82f6; color: white; border: none; padding: 6px 12px; border-radius: 6px; font-weight: 700; font-size: 0.72rem; cursor: pointer; box-shadow: 0 2px 4px rgba(59,130,246,0.25); transition: background 0.2s; text-align: center; line-height: 1.4; max-width: 140px;"
                                            onmouseover="this.style.background='#2563eb'"
                                            onmouseout="this.style.background='#3b82f6'">
                                        Lepas &amp; Cairkan
                                    </button>

                                @elseif($klasterStatus === 'done')

                                    @if(
                                        in_array(strtolower($trx->StatusPembayaran ?? ''), ['ditolak', 'dibatalkan']) ||
                                        in_array($statusMidtrans, ['cancel', 'expire', 'deny']) ||
                                        $statusPesanan === 'dibatalkan'
                                    )
                                        <span style="color: #991b1b; font-size: 0.75rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; background: #fef2f2; padding: 4px 10px; border-radius: 6px;">
                                            <i class="fas fa-ban"></i>
                                            Dibatalkan
                                        </span>
                                    @else
                                        @php
                                            $rekPetani = optional($trx->penawaran->petani->rekening);
                                            $rekKurir = optional(optional($trx->pengiriman)->kurir?->rekening);
                                        @endphp
                                        <span style="color: #166534; font-size: 0.73rem; font-weight: 700; display: inline-flex; align-items: center; gap: 4px; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 4px 10px; border-radius: 6px;">
                                            <i class="fas fa-check-double"></i>
                                            Otomatis Cair
                                        </span>
                                        <button type="button"
                                                data-pesanan="{{ $trx->no_pesanan ?? ('#' . $trx->idPembayaran) }}"
                                                data-total="Rp {{ number_format($trx->TotalBayar, 0, ',', '.') }}"
                                                data-hak-petani="Rp {{ number_format($trx->hak_petani, 0, ',', '.') }}"
                                                data-petani-nama="{{ $trx->penawaran->petani->username ?? '-' }}"
                                                data-petani-bank="{{ $rekPetani->NamaBank ?? '' }}"
                                                data-petani-norek="{{ $rekPetani->NoRekening ?? '' }}"
                                                data-petani-pemilik="{{ $rekPetani->AtasNama ?? '' }}"
                                                data-hak-kurir="Rp {{ number_format($trx->hak_kurir, 0, ',', '.') }}"
                                                data-kurir-nama="{{ optional($trx->pengiriman)->kurir->username ?? 'Tanpa kurir' }}"
                                                data-kurir-bank="{{ $rekKurir->NamaBank ?? '' }}"
                                                data-kurir-norek="{{ $rekKurir->NoRekening ?? '' }}"
                                                data-kurir-pemilik="{{ $rekKurir->AtasNama ?? '' }}"
                                                data-hak-admin="Rp {{ number_format($trx->hak_admin, 0, ',', '.') }}"
                                                onclick="bukaModalBagiHasil(this, false)"
                                                style="background: none; border: none; color: #0284c7; font-weight: 700; text-decoration: underline; font-size: 0.72rem; cursor: pointer; padding: 0;">
                                            Rincian Pembagian
                                        </button>
                                    @endif

                                @endif

                            </div>
                        </td>

                        
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" style="padding: 60px 20px; text-align: center; color: #94a3b8;">
                            <i class="fas fa-folder-open" style="font-size: 2.5rem; color: #e2e8f0; margin-bottom: 12px; display: block;"></i>
                            <div style="font-size: 0.9rem; font-weight: 500;">Tidak ditemukan data transaksi.</div>
                            <div style="font-size: 0.75rem; margin-top: 4px;">Coba ubah filter pencarian Anda.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- MODAL PREVIEW BUKTI PENGIRIMAN (SIAP KIRIM, JEMPUT, SERAH TERIMA) --}}
<div id="modalBuktiPengiriman" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: white; padding: 20px; border-radius: 10px; max-width: 560px; width: 100%; max-height: 85vh; display: flex; flex-direction: column; text-align: left; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <div>
                <h4 style="margin: 0; color: #0f172a; font-size: 0.95rem; font-weight: 700;">
                    <i class="fas fa-truck" style="color: #16a34a; margin-right: 6px;"></i>Bukti &amp; Riwayat Pengiriman
                </h4>
                <div style="font-size: 0.75rem; color: #64748b; margin-top: 3px;">
                    Pesanan: <strong id="bpPesanan">-</strong> &bull; Resi: <strong id="bpResi">-</strong> &bull; Kurir: <strong id="bpKurir">-</strong>
                </div>
            </div>
            <button type="button" onclick="document.getElementById('modalBuktiPengiriman').style.display='none'" style="background: none; border: none; font-size: 1.3rem; color: #94a3b8; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <div id="bpTimelineContainer" style="overflow-y: auto; flex: 1; display: flex; flex-direction: column; gap: 12px; padding-right: 4px;"></div>

        <div style="margin-top: 14px; padding-top: 10px; border-top: 1px solid #e2e8f0; text-align: right;">
            <button type="button" onclick="document.getElementById('modalBuktiPengiriman').style.display='none'" style="background: #0f172a; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; font-size: 0.8rem; cursor: pointer;">Tutup</button>
        </div>
    </div>
</div>

{{-- MODAL PREVIEW BUKTI TRANSFER --}}
<div id="modalBuktiAdmin" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: white; padding: 16px; border-radius: 8px; max-width: 380px; width: 90%; text-align: center; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 8px;">
            <h4 style="margin: 0; color: #0f172a; font-size: 0.85rem; font-weight: 700;">Arsip Dokumen Bukti <span id="textIdTrx" style="color: #64748b; font-weight: 500;"></span></h4>
            <button onclick="document.getElementById('modalBuktiAdmin').style.display='none'" style="background: none; border: none; font-size: 1.1rem; color: #94a3b8; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        <img id="imgModalTarget" src="" style="max-width: 100%; max-height: 300px; object-fit: contain; border-radius: 6px; border: 1px solid #cbd5e1; margin-bottom: 12px; background: #f8fafc; padding: 4px;">
        <button onclick="document.getElementById('modalBuktiAdmin').style.display='none'" style="background: #0f172a; color: white; border: none; padding: 6px 12px; border-radius: 6px; font-weight: 600; font-size: 0.75rem; cursor: pointer; width: 100%; transition: background 0.2s;" onmouseover="this.style.background='#1e293b'" onmouseout="this.style.background='#0f172a'">Tutup Jendela</button>
    </div>
</div>

{{-- MODAL RINCIAN PEMBAGIAN HAK DANA (PETANI, KURIR, ADMIN) --}}
<div id="modalCairkanAdmin" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: white; padding: 20px; border-radius: 10px; max-width: 460px; width: 100%; max-height: 90vh; overflow-y: auto; text-align: left; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.12);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <div>
                <h4 id="judulModalBagiHasil" style="margin: 0; color: #0f172a; font-size: 0.98rem; font-weight: 700;">Rincian Pembagian Dana</h4>
                <div style="font-size: 0.75rem; color: #64748b; margin-top: 2px;">Pesanan: <strong id="bhPesanan">-</strong> &bull; Total Midtrans: <strong id="bhTotal" style="color: #059669;">-</strong></div>
            </div>
            <button onclick="document.getElementById('modalCairkanAdmin').style.display='none'" style="background: none; border: none; font-size: 1.25rem; color: #94a3b8; cursor: pointer; line-height: 1;">&times;</button>
        </div>

        <p id="deskripsiModalBagiHasil" style="font-size: 0.8rem; color: #64748b; margin-top: 0; margin-bottom: 14px;">
            Pesanan selesai tanpa komplain. Dana otomatis terbagi sesuai hak masing-masing pihak:
        </p>

        {{-- 1. Hak Petani --}}
        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 14px; margin-bottom: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span style="font-size: 0.75rem; font-weight: 700; color: #166534; text-transform: uppercase;"><i class="fas fa-tractor"></i> Hak Petani (<span id="bhPetaniNama">-</span>)</span>
                <strong id="bhHakPetani" style="font-size: 0.95rem; color: #15803d;">-</strong>
            </div>
            <div style="font-size: 0.78rem; color: #334155;">
                Bank/Rekening: <strong id="cairkanBank">-</strong> &bull; <strong id="cairkanNoRek">-</strong> (a.n. <span id="cairkanPemilik">-</span>)
            </div>
        </div>

        {{-- 2. Hak Kurir --}}
        <div style="background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 8px; padding: 12px 14px; margin-bottom: 10px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                <span style="font-size: 0.75rem; font-weight: 700; color: #1e40af; text-transform: uppercase;"><i class="fas fa-truck"></i> Hak Kurir (<span id="bhKurirNama">-</span>)</span>
                <strong id="bhHakKurir" style="font-size: 0.95rem; color: #1d4ed8;">-</strong>
            </div>
            <div style="font-size: 0.78rem; color: #334155;">
                Bank/Rekening: <strong id="kurirBank">-</strong> &bull; <strong id="kurirNoRek">-</strong> (a.n. <span id="kurirPemilik">-</span>)
            </div>
        </div>

        {{-- 3. Komisi Admin --}}
        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
            <span style="font-size: 0.75rem; font-weight: 700; color: #b45309; text-transform: uppercase;"><i class="fas fa-coins"></i> Komisi Admin (2% Harga Barang)</span>
            <strong id="bhHakAdmin" style="font-size: 0.92rem; color: #d97706;">-</strong>
        </div>

        <div style="display: flex; gap: 8px; justify-content: flex-end;">
            <button type="button" onclick="document.getElementById('modalCairkanAdmin').style.display='none'" style="background: white; color: #475569; border: 1px solid #cbd5e1; padding: 8px 14px; border-radius: 6px; font-weight: 600; font-size: 0.82rem; cursor: pointer;">Tutup</button>
            <form id="formCairkanTarget" action="" method="POST" style="margin:0; display: none;">
                @csrf
                <button type="submit" style="background: #3b82f6; color: white; border: none; padding: 8px 14px; border-radius: 6px; font-weight: 600; font-size: 0.82rem; cursor: pointer;">Konfirmasi Lepas Dana</button>
            </form>
        </div>
    </div>
</div>

{{-- MODAL REFUND DANA KE PEMBELI --}}
<div id="modalRefundAdmin" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.4); backdrop-filter: blur(4px); z-index: 9999; align-items: center; justify-content: center;">
    <div style="background: white; padding: 20px; border-radius: 8px; max-width: 400px; width: 90%; text-align: left; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; border-bottom: 1px solid #e2e8f0; padding-bottom: 10px;">
            <h4 style="margin: 0; color: #0f172a; font-size: 1rem; font-weight: 700;">Konfirmasi Refund Dana Pembeli</h4>
            <button onclick="document.getElementById('modalRefundAdmin').style.display='none'" style="background: none; border: none; font-size: 1.2rem; color: #94a3b8; cursor: pointer; line-height: 1;">&times;</button>
        </div>
        
        <p style="font-size: 0.85rem; color: #64748b; margin-top: 0; margin-bottom: 15px;">Silakan transfer pengembalian dana (refund) ke rekening pembeli berikut, lalu klik tombol konfirmasi di bawah ini jika sudah berhasil.</p>
        
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin-bottom: 20px;">
            <div style="margin-bottom: 10px;">
                <div style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase;">Nama Bank / E-Wallet</div>
                <div id="refundBank" style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">-</div>
            </div>
            <div style="margin-bottom: 10px;">
                <div style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase;">Nomor Rekening</div>
                <div id="refundNoRek" style="font-size: 1.1rem; font-weight: 800; color: #0f172a; letter-spacing: 1px;">-</div>
            </div>
            <div>
                <div style="font-size: 0.75rem; color: #64748b; font-weight: 600; text-transform: uppercase;">Atas Nama</div>
                <div id="refundPemilik" style="font-size: 0.95rem; font-weight: 700; color: #0f172a;">-</div>
            </div>
        </div>

        <div style="display: flex; gap: 8px; justify-content: flex-end;">
            <button type="button" onclick="document.getElementById('modalRefundAdmin').style.display='none'" style="background: white; color: #475569; border: 1px solid #cbd5e1; padding: 8px 14px; border-radius: 6px; font-weight: 600; font-size: 0.85rem; cursor: pointer;">Batal</button>
            <form id="formRefundTarget" action="" method="POST" style="margin:0;">
                @csrf
                <button type="submit" style="background: #ef4444; color: white; border: none; padding: 8px 14px; border-radius: 6px; font-weight: 600; font-size: 0.85rem; cursor: pointer; transition: background 0.2s;" onmouseover="this.style.background='#dc2626'" onmouseout="this.style.background='#ef4444'">Refund Telah Dilakukan</button>
            </form>
        </div>
    </div>
</div>

{{-- JAVASCRIPT: SMART FILTER CONTROLLER --}}
<script>
    function jalankanSmartFilter() {
        let selectedStatus = document.getElementById('filterStatusSelect').value;
        let searchKeyword = document.getElementById('cariInput').value.toLowerCase();
        let rows = document.querySelectorAll('.trx-row');
        let counter = 0;

        rows.forEach(row => {
            let rowStatus = row.getAttribute('data-status');
            let searchableText = row.querySelector('.searchable-cell').innerText.toLowerCase();
            
            let cocokStatus = (selectedStatus === 'all' || rowStatus === selectedStatus);
            let cocokSearch = searchableText.includes(searchKeyword);

            if (cocokStatus && cocokSearch) {
                row.style.display = '';
                counter++;
            } else {
                row.style.display = 'none';
            }
        });

        document.getElementById('CounterData').innerText = counter;
    }

    function bukaModalBuktiPengiriman(btn) {
        const pesanan = btn.getAttribute('data-pesanan') || '-';
        const resi = btn.getAttribute('data-resi') || '-';
        const kurir = btn.getAttribute('data-kurir') || '-';
        let items = [];

        try {
            items = JSON.parse(btn.getAttribute('data-items') || '[]');
        } catch (e) {
            items = [];
        }

        document.getElementById('bpPesanan').textContent = pesanan;
        document.getElementById('bpResi').textContent = resi;
        document.getElementById('bpKurir').textContent = kurir;

        const container = document.getElementById('bpTimelineContainer');
        container.innerHTML = '';

        if (!items.length) {
            const empty = document.createElement('div');
            empty.style.cssText = 'text-align: center; padding: 24px; color: #94a3b8; font-size: 0.82rem;';
            empty.textContent = 'Belum ada bukti atau riwayat pengiriman.';
            container.appendChild(empty);
        } else {
            items.forEach(function (item) {
                const card = document.createElement('div');
                card.style.cssText = 'border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px; background: #f8fafc;';

                const header = document.createElement('div');
                header.style.cssText = 'display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; margin-bottom: 4px;';

                const title = document.createElement('strong');
                title.style.cssText = 'font-size: 0.82rem; color: #0f172a;';
                title.textContent = item.tahap || '-';

                const time = document.createElement('span');
                time.style.cssText = 'font-size: 0.72rem; color: #64748b; white-space: nowrap;';
                time.textContent = item.waktu || '-';

                header.appendChild(title);
                header.appendChild(time);
                card.appendChild(header);

                if (item.catatan) {
                    const note = document.createElement('div');
                    note.style.cssText = 'font-size: 0.78rem; color: #475569; font-style: italic; margin-top: 2px;';
                    note.textContent = '"' + item.catatan + '"';
                    card.appendChild(note);
                }

                if (item.foto) {
                    const link = document.createElement('a');
                    link.href = item.foto;
                    link.target = '_blank';
                    link.style.cssText = 'display: inline-block; margin-top: 8px;';

                    const img = document.createElement('img');
                    img.src = item.foto;
                    img.alt = item.tahap || 'Bukti Pengiriman';
                    img.style.cssText = 'max-width: 100%; max-height: 200px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff; object-fit: cover;';

                    const hint = document.createElement('div');
                    hint.style.cssText = 'font-size: 0.72rem; color: #16a34a; font-weight: 600; margin-top: 4px;';
                    hint.textContent = 'Klik foto untuk perbesar';

                    link.appendChild(img);
                    link.appendChild(hint);
                    card.appendChild(link);
                }

                container.appendChild(card);
            });
        }

        document.getElementById('modalBuktiPengiriman').style.display = 'flex';
    }

    function bukaModalBukti(urlGambar, idTrx) {
        document.getElementById('imgModalTarget').src = urlGambar;
        document.getElementById('textIdTrx').innerText = '#' + idTrx;
        document.getElementById('modalBuktiAdmin').style.display = 'flex';
    }

    function bukaModalBagiHasil(btn, butuhKonfirmasiManual) {
        document.getElementById('bhPesanan').innerText = btn.dataset.pesanan || '-';
        document.getElementById('bhTotal').innerText = btn.dataset.total || '-';

        document.getElementById('bhPetaniNama').innerText = btn.dataset.petaniNama || '-';
        document.getElementById('bhHakPetani').innerText = btn.dataset.hakPetani || '-';
        document.getElementById('cairkanBank').innerText = btn.dataset.petaniBank || 'Belum diatur';
        document.getElementById('cairkanNoRek').innerText = btn.dataset.petaniNorek || 'Belum diatur';
        document.getElementById('cairkanPemilik').innerText = btn.dataset.petaniPemilik || 'Belum diatur';

        document.getElementById('bhKurirNama').innerText = btn.dataset.kurirNama || '-';
        document.getElementById('bhHakKurir').innerText = btn.dataset.hakKurir || '-';
        document.getElementById('kurirBank').innerText = btn.dataset.kurirBank || 'Belum diatur';
        document.getElementById('kurirNoRek').innerText = btn.dataset.kurirNorek || 'Belum diatur';
        document.getElementById('kurirPemilik').innerText = btn.dataset.kurirPemilik || 'Belum diatur';

        document.getElementById('bhHakAdmin').innerText = btn.dataset.hakAdmin || '-';

        const form = document.getElementById('formCairkanTarget');
        const judul = document.getElementById('judulModalBagiHasil');
        const deskripsi = document.getElementById('deskripsiModalBagiHasil');

        if (butuhKonfirmasiManual && btn.dataset.url) {
            judul.innerText = 'Lepas & Cairkan Dana (Resolusi Komplain)';
            deskripsi.innerText = 'Dana sempat ditahan karena laporan komplain. Konfirmasi di bawah untuk mencairkan hak Petani dan Kurir:';
            form.action = btn.dataset.url;
            form.style.display = 'block';
        } else {
            judul.innerText = 'Rincian Pembagian Dana Otomatis';
            deskripsi.innerText = 'Pesanan selesai tanpa komplain. Dana otomatis terbagi sesuai hak masing-masing pihak:';
            form.action = '';
            form.style.display = 'none';
        }

        document.getElementById('modalCairkanAdmin').style.display = 'flex';
    }

    function bukaModalRefund(urlAksiForm, bank, norek, pemilik) {
        document.getElementById('refundBank').innerText = bank || 'Belum diatur';
        document.getElementById('refundNoRek').innerText = norek || 'Belum diatur';
        document.getElementById('refundPemilik').innerText = pemilik || 'Belum diatur';
        document.getElementById('formRefundTarget').action = urlAksiForm;
        document.getElementById('modalRefundAdmin').style.display = 'flex';
    }
</script>
@endsection