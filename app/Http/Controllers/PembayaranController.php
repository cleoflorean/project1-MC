<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pembayaran;
use App\Models\Penawaran;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\Profile;
use App\Models\Rekening;
use App\Models\Pengiriman; // <-- PERBAIKAN 1: Tambahkan model Pengiriman


class PembayaranController extends Controller
{
    public function store(Request $request, $idTawar)
    {
        $penawaran = Penawaran::with('permintaan.user', 'permintaan.komoditas')->findOrFail($idTawar);

        $cekPembayaran = Pembayaran::where('idTawar', $idTawar)->first();
        if ($cekPembayaran) {
            return redirect()->route('pembayaran.show', $idTawar);
        }

        // Generate Nomor Pesanan
        $barang = $penawaran->permintaan->komoditas->namatanaman ?? 'X';
        $komoditas = $penawaran->permintaan->komoditas->komoditas ?? 'X';
        $username = $penawaran->permintaan->user->username ?? 'X';

        $inisialB = strtoupper(substr($barang, 0, 1));
        $inisialK = strtoupper(substr($komoditas, 0, 1));
        $inisialU = strtoupper(substr($username, 0, 2));
        $randomN = str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);

        $no_pesanan = 'ORD-' . date('Ymd') . '-' . $inisialB . $inisialK . $inisialU . $randomN;

        $totalHargaBarang = $penawaran->HargaTawar * $penawaran->JumlahTawar;
        $biayaLayanan = round($totalHargaBarang * 0.02, 2); 
        $biayaKurir = 0; 
        $totalBayar = $totalHargaBarang + $biayaLayanan + $biayaKurir;

        $pembayaran = Pembayaran::create([
            'idTawar'          => $idTawar,
            'no_pesanan'       => $no_pesanan,
            'TotalHargaBarang' => $totalHargaBarang,
            'BiayaLayanan'     => $biayaLayanan,
            'BiayaKurir'       => $biayaKurir,
            'TotalBayar'       => $totalBayar,
            'StatusPembayaran' => 'Belum Bayar',
            
            // Kolom StatusPesanan dihapus dari sini karena sudah dipindah ke tabel pengirimans
        ]);

        $penawaran->update(['Status' => 'Setuju']);

        return redirect()->route('pembayaran.show', $idTawar)
                        ->with('success', 'Tagihan berhasil dibuat. Silakan selesaikan pembayaran.');
    }

    public function show($idTawar)
    {
        $pembayaran = Pembayaran::with([
            'penawaran.permintaan',
            'penawaran.petani.profile'
        ])
        ->where('idTawar', $idTawar)
        ->whereHas('penawaran.permintaan', function ($query) {
            $query->where('user_id', auth()->id());
        })
        ->firstOrFail();

        // Konfigurasi Midtrans
        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        // Buat Snap Token jika belum tersedia
        if (!$pembayaran->snap_token) {
            $params = [
                'transaction_details' => [
                    'order_id' => $pembayaran->no_pesanan,
                    'gross_amount' => (int) $pembayaran->TotalBayar,
                ],
                'callbacks' => [
                    'finish' => route('pembeli.riwayat'),
                ],
            ];

            $snapToken = \Midtrans\Snap::getSnapToken($params);

            $pembayaran->update([
                'snap_token' => $snapToken
            ]);
        }

        $adminUser = User::where('role', 'admin')->first();
        $admin = $adminUser
            ? Rekening::where('user_id', $adminUser->id)->first()
            : null;

        return view('pembeli.pembayaran', compact(
            'pembayaran',
            'admin'
        ));
    }


    public function cekStatusMidtrans($id)
    {
        $pembayaran = Pembayaran::findOrFail($id);

        try {
            // Konfigurasi Midtrans
            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.is_production');

            // Meminta status transaksi ke Midtrans
            $status = \Midtrans\Transaction::status(
                $pembayaran->no_pesanan
            );

            // Pastikan respons berasal dari transaksi yang sesuai
            if (
                $status->order_id !== $pembayaran->no_pesanan ||
                $status->status_code !== '200'
            ) {
                return back()->with('error', 'Status transaksi tidak valid.');
            }

            // Pastikan nominal sesuai dengan database
            if ((float) $status->gross_amount !== (float) $pembayaran->TotalBayar) {
                return back()->with('error', 'Nominal transaksi tidak sesuai.');
            }

            DB::transaction(function () use ($status, $pembayaran) {

                $pembayaran->update([
                    'transaction_id' => $status->transaction_id,
                    'payment_type' => $status->payment_type ?? null,
                    'transaction_status' => $status->transaction_status,
                ]);

                // Jika pembayaran berhasil
                if (
                    $status->transaction_status === 'settlement' ||
                    (
                        $status->transaction_status === 'capture' &&
                        ($status->fraud_status ?? '') === 'accept'
                    )
                ) {
                    $pembayaran->update([
                        'StatusPembayaran' => 'Sudah Dibayar',
                        'WaktuBayar' => $pembayaran->WaktuBayar ?? now(),
                    ]);

                    Pengiriman::where('idTawar', $pembayaran->idTawar)
                        ->update([
                            'StatusPesanan' => 'Menunggu Diproses',
                        ]);
                }
            });

            return back()->with('success', 'Status pembayaran berhasil diperiksa.');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memeriksa pembayaran: ' . $e->getMessage());
        }
    }


    public function uploadBukti(Request $request, $idPembayaran)
    {
        $request->validate([
            'BuktiTransfer' => 'required|mimes:jpg,jpeg,png,pdf|max:2048'
        ]);

        $pembayaran = Pembayaran::findOrFail($idPembayaran);

        if ($request->hasFile('BuktiTransfer')) {
            $file = $request->file('BuktiTransfer');
            $filename = time() . '_' . $file->getClientOriginalName();
            $path = $file->storeAs('bukti_transfer', $filename, 'public');

            $pembayaran->update([
                'BuktiTransfer'    => $path,
                'StatusPembayaran' => 'Menunggu Verifikasi Admin', 
                'WaktuBayar'       => now() 
                // StatusPesanan juga dihapus dari sini
            ]);

            return redirect()->route('pembeli.riwayat')
                            ->with('success', 'Bukti transfer berhasil diunggah! Saat ini sedang menunggu verifikasi.');
        }

        return back()->with('error', 'Gagal mengunggah bukti transfer.');
    }

    public function riwayatTransaksi(Request $request)
    {
        $riwayat = Pembayaran::with(['penawaran.permintaan', 'penawaran.petani.profile', 'ulasan', 'pengiriman'])
            ->whereHas('penawaran.permintaan', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->latest('idPembayaran')
            ->get();

        return view('pembeli.riwayat', compact('riwayat'));
    }

    public function detailTransaksi($id)
    {
        $pesanan = Pembayaran::with(['penawaran.permintaan', 'penawaran.petani.profile', 'pengiriman.tracking.dropPoint', 'pengiriman.kurir.profile', 'pengiriman.kurir.kurir', 'ulasan'])
                                ->findOrFail($id);

        return view('pembeli.detail', compact('pesanan'));
    }

    public function pesananSelesai(Request $request, $id)
    {
        $pembayaran = Pembayaran::findOrFail($id);
        
        // PERBAIKAN 2: Kita update StatusPesanan di tabel Pengiriman, bukan Pembayaran
        $pengiriman = Pengiriman::where('idTawar', $pembayaran->idTawar)->first();
        
        if ($pengiriman) {
            $pengiriman->update([
                'StatusPesanan' => 'Selesai',
                'WaktuSelesai'  => now()
            ]);
        }

        return back()->with('success', 'Pesanan telah diterima! Silakan berikan penilaian Anda.');
    }

    public function simpanUlasan(Request $request, $id)
    {
        $request->validate([
            'Rating' => 'required|integer',
            'MediaUlasan' => 'nullable|file|mimes:jpg,jpeg,png,mp4,mov|max:10240' // Max 10MB
        ]);

        $path = null;
        if ($request->hasFile('MediaUlasan')) {
            $file = $request->file('MediaUlasan');
            $filename = time() . '_ulasan_' . $file->getClientOriginalName();
            $path = $file->storeAs('media_ulasan', $filename, 'public');
        }

        // Cari data pembayaran untuk mendapatkan idTawar
        $pembayaran = Pembayaran::findOrFail($id);

        // PERBAIKAN 3: Simpan menggunakan idTawar
        Ulasan::create([
            'idTawar'      => $pembayaran->idTawar, 
            'Rating'       => $request->Rating,
            'Ulasan'       => $request->Ulasan ?? '',
            'MediaUlasan'  => $path
        ]);

        return back()->with('success', 'Terima kasih! Penilaian beserta media Anda berhasil dikirim.');
    }
    public function sukses(Request $request, $id)
    {
        $pembayaran = Pembayaran::findOrFail($id);

        DB::transaction(function () use ($request, $pembayaran) {
            $pembayaran->update([
                'transaction_id'     => $request->transaction_id ?? $pembayaran->transaction_id,
                'payment_type'       => $request->payment_type ?? $pembayaran->payment_type,
                'transaction_status' => $request->transaction_status ?? 'settlement',
                'StatusPembayaran'   => 'Sudah Dibayar',
                'WaktuBayar'         => $pembayaran->WaktuBayar ?? now(),
            ]);

            // Otomatis buat/update data pengiriman agar masuk ke kategori Diproses di Petani
            Pengiriman::updateOrCreate(
                ['idTawar' => $pembayaran->idTawar],
                ['StatusPesanan' => 'Diproses']
            );
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Pembayaran berhasil dikonfirmasi.',
        ]);
    }
}