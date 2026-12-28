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
use App\Models\Komplain;
use App\Services\PencairanService;
use App\Services\PaymentExpiryService;
use App\Services\MidtransPaymentGateway;


class PembayaranController extends Controller
{
    public function store(Request $request, $idTawar)
    {
        $penawaran = Penawaran::with(['permintaan.user.profile', 'permintaan.komoditas', 'petani.profile'])->findOrFail($idTawar);

        if ((int) ($penawaran->permintaan?->user_id) !== (int) auth()->id()) {
            abort(403, 'Anda tidak berhak memproses tagihan ini.');
        }

        if (!$penawaran->petani?->hasSameProvinceWith($penawaran->permintaan?->user)) {
            return redirect()->route('permintaan.index')
                ->with('error', 'Transaksi ditolak: Pembayaran hanya dapat dilakukan untuk petani dalam provinsi yang sama.');
        }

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

    public function start(Request $request, $idTawar)
    {
        $paymentStart = DB::transaction(function () use ($request, $idTawar) {
            $penawaran = Penawaran::whereKey($idTawar)
                ->whereHas('permintaan', fn ($query) => $query->where('user_id', $request->user()->id))
                ->lockForUpdate()
                ->firstOrFail();

            if ($penawaran->Status !== 'Setuju') {
                return ['state' => 'unavailable', 'permintaan' => $penawaran->idMinta];
            }

            $pembayaran = Pembayaran::where('idTawar', $penawaran->idTawar)
                ->lockForUpdate()
                ->firstOrFail();

            $statusPembayaran = strtolower(trim((string) $pembayaran->StatusPembayaran));
            if (in_array($statusPembayaran, ['kedaluwarsa', 'ditolak', 'dibatalkan'], true)) {
                return ['state' => 'unavailable', 'permintaan' => $penawaran->idMinta];
            }

            if (in_array($statusPembayaran, ['sudah dibayar', 'lunas', 'dana diterima', 'dana dicairkan'], true)
                || strtolower((string) $pembayaran->transaction_status) === 'settlement') {
                return ['state' => 'paid', 'id' => $pembayaran->idPembayaran];
            }

            if (!in_array($statusPembayaran, ['belum bayar', 'belum dibayar'], true)) {
                return ['state' => 'unavailable', 'permintaan' => $penawaran->idMinta];
            }

            // Deadline sudah ditetapkan ketika pembeli menyetujui penawaran.
            if (!$pembayaran->WaktuKedaluarsa) {
                return ['state' => 'unavailable', 'permintaan' => $penawaran->idMinta];
            }

            return ['state' => 'start', 'id' => $pembayaran->idPembayaran, 'permintaan' => $penawaran->idMinta];
        });

        if ($paymentStart['state'] === 'paid') {
            return redirect()->route('detail', $paymentStart['id']);
        }
        if ($paymentStart['state'] === 'unavailable') {
            return redirect()->route('permintaan.penawaran', $paymentStart['permintaan'])
                ->with('error', 'Tagihan ini tidak tersedia untuk pembayaran. Periksa status penawaran atau transaksi.');
        }

        return redirect()->route('pembayaran.show', $idTawar);
    }

    public function show($idTawar, PaymentExpiryService $expiryService,  MidtransPaymentGateway $midtrans)
    {
        $pembayaran = Pembayaran::with([
            'penawaran.permintaan.user.profile',
            'penawaran.petani.profile'
        ])
        ->where('idTawar', $idTawar)
        ->whereHas('penawaran.permintaan', function ($query) {
            $query->where('user_id', auth()->id());
        })
        ->firstOrFail();

        if (!$pembayaran->WaktuKedaluarsa) {
            return redirect()->route('permintaan.penawaran', $pembayaran->penawaran->idMinta)
                ->with('info', 'Batas waktu pembayaran dimulai saat penawaran disetujui.');
        }

        $statusBayar = strtolower(trim((string) $pembayaran->StatusPembayaran));
        $statusMidtrans = strtolower(trim((string) $pembayaran->transaction_status));
        $sudahBayar = in_array($statusBayar, ['sudah dibayar', 'lunas', 'dana diterima', 'dana dicairkan'], true)
            || $statusMidtrans === 'settlement';
        $isUnpaid = in_array($statusBayar, ['belum bayar', 'belum dibayar'], true);
        $paymentState = $sudahBayar ? 'paid' : ($statusBayar === 'kedaluwarsa' ? 'expired' : ($isUnpaid ? 'active' : 'pending'));

        if ($paymentState === 'active' && $pembayaran->WaktuKedaluarsa?->isPast()) {
            $paymentState = match ($expiryService->expireIfDue($pembayaran)) {
                'paid' => 'paid',
                'expired' => 'expired',
                'unavailable' => 'verifying',
                default => 'active',
            };
            $pembayaran->refresh();
        }

        if (
            in_array($pembayaran->StatusPembayaran, ['Belum Dibayar', 'Belum Bayar'], true)
            && !$pembayaran->penawaran?->petani?->hasSameProvinceWith($pembayaran->penawaran?->permintaan?->user)
        ) {
            return redirect()->route('permintaan.index')
                ->with('error', 'Pembayaran tidak dapat dilanjutkan karena transaksi berada di luar provinsi yang sama.');
        }

        // Konfigurasi Midtrans
        \Midtrans\Config::$serverKey = config('midtrans.server_key');
        \Midtrans\Config::$isProduction = config('midtrans.is_production');
        \Midtrans\Config::$isSanitized = true;
        \Midtrans\Config::$is3ds = true;

        // Buat Snap Token jika belum tersedia
        if (!$pembayaran->snap_token && $paymentState === 'active') {
            $batasWaktu = $pembayaran->WaktuKedaluarsa;
            $params = [
                'transaction_details' => [
                    'order_id' => $pembayaran->no_pesanan,
                    'gross_amount' => (int) $pembayaran->TotalBayar,
                ],
                'expiry' => [
                    'start_time' => $batasWaktu->copy()->subHour()->format('Y-m-d H:i:s O'),
                    'unit' => 'hour',
                    'duration' => 1,
                ],
                'callbacks' => [
                    'finish' => route('pembeli.riwayat'),
                ],
            ];

            $snapToken = $midtrans->createSnapToken($params);

            $pembayaran->update([
                'snap_token' => $snapToken
            ]);
        }

        $adminUser = User::where('role', 'admin')->first();
        $admin = $adminUser
            ? Rekening::where('user_id', $adminUser->id)->first()
            : null;
        $snapRedirectUrl = null;

        $snapBaseUrl = config('midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        return view('pembeli.pembayaran', compact(
            'pembayaran',
            'admin',
            'paymentState',
            'snapRedirectUrl',
            'snapBaseUrl'
        ));
    }


    public function cekStatusMidtrans($id, MidtransPaymentGateway $midtrans)
    {
        $pembayaran = Pembayaran::with('penawaran.permintaan')->findOrFail($id);
        if (auth()->user()?->role === 'pembeli') {
            abort_unless((int) $pembayaran->penawaran?->permintaan?->user_id === (int) auth()->id(), 403);
        } else {
            abort_unless(auth()->user()?->role === 'admin', 403);
        }

        try {
            // Konfigurasi Midtrans
            // \Midtrans\Config::$serverKey = config('midtrans.server_key');
            // \Midtrans\Config::$isProduction = config('midtrans.is_production');

            // Meminta status transaksi ke Midtrans
            $status = $midtrans->getTransactionStatus(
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

            $baruDibayar = false;
            DB::transaction(function () use ($status, $pembayaran, &$baruDibayar) {
                $locked = Pembayaran::whereKey($pembayaran->idPembayaran)->lockForUpdate()->firstOrFail();
                $sudahLunasSebelumnya = in_array($locked->StatusPembayaran, ['Lunas', 'Sudah Dibayar', 'Dana Diterima', 'Dana Dicairkan'], true);

                $locked->update([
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
                    $locked->update([
                        'StatusPembayaran' => 'Sudah Dibayar',
                        'WaktuBayar' => $locked->WaktuBayar ?? now(),
                    ]);

                    $pengiriman = Pengiriman::where('idTawar', $locked->idTawar)->lockForUpdate()->first();
                    if (!$pengiriman) {
                        Pengiriman::create(['idTawar' => $locked->idTawar, 'StatusPesanan' => 'Diproses']);
                    } elseif (in_array($pengiriman->StatusPesanan, ['Menunggu Pembayaran', 'Menunggu Diproses'], true)) {
                        $pengiriman->update(['StatusPesanan' => 'Diproses']);
                    }

                    $baruDibayar = !$sudahLunasSebelumnya;
                }
            });

            if ($baruDibayar) {
                app(\App\Services\NotifikasiService::class)->pembayaranDiselesaikan($pembayaran->fresh());
            }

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

    public function riwayatTransaksi(Request $request, PaymentExpiryService $expiryService)
    {
        $expiryService->expireDueForPembeli((int) $request->user()->id);

        $riwayat = Pembayaran::with(['penawaran.permintaan', 'penawaran.petani.profile', 'ulasan', 'pengiriman', 'refunds'])
            ->whereHas('penawaran.permintaan', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->latest('idPembayaran')
            ->get();

        return view('pembeli.riwayat', compact('riwayat'));
    }

    public function detailTransaksi($id, PaymentExpiryService $expiryService)
    {
        $pesanan = Pembayaran::with(['penawaran.permintaan', 'penawaran.petani.profile', 'pengiriman.tracking', 'pengiriman.kurir.profile', 'pengiriman.kurir.kurir', 'ulasan', 'refunds'])
                                ->findOrFail($id);

        abort_unless((int) ($pesanan->penawaran?->permintaan?->user_id) === (int) auth()->id(), 403);

        if (in_array($expiryService->expireIfDue($pesanan), ['expired', 'paid'], true)) {
            $pesanan->refresh()->load(['penawaran.permintaan', 'penawaran.petani.profile', 'pengiriman.tracking', 'pengiriman.kurir.profile', 'pengiriman.kurir.kurir', 'ulasan', 'refunds']);
        }
        $shippingStatus = strtolower(trim((string) $pesanan->pengiriman?->StatusPesanan));
        $paidStatus = strtolower(trim((string) $pesanan->StatusPembayaran));
        $midtransStatus = strtolower(trim((string) $pesanan->transaction_status));
        $refundDapatDiajukan = $shippingStatus === 'diproses'
            && (in_array($paidStatus, ['sudah dibayar', 'lunas', 'dana diterima', 'dana dicairkan'], true) || in_array($midtransStatus, ['settlement', 'capture'], true))
            // Ganti jadi 4 hari
            && $pesanan->WaktuBayar?->lte(now()->subMinutes(5))
            && (float) $pesanan->TotalBayar > 0
            && !$pesanan->refunds->contains(fn ($refund) => in_array($refund->status_refund, ['Menunggu', 'Disetujui', 'Diproses', 'Berhasil'], true));

        return view('pembeli.detail', compact('pesanan', 'refundDapatDiajukan'));
    }

    public function pesananSelesai(
        Request $request,
        $id,
        PencairanService $pencairanService
    ) {
        $pembayaran = Pembayaran::with([
            'penawaran.permintaan.user',
        ])->findOrFail($id);

        // Pastikan transaksi ini milik pembeli yang sedang login.
        $pemilikPermintaan = $pembayaran->penawaran?->permintaan?->user;

        abort_unless(
            $pemilikPermintaan &&
            (int) $pemilikPermintaan->id === (int) $request->user()->id,
            403
        );

        $adaKomplainAktif = Komplain::where(
            'idPembayaran',
            $pembayaran->idPembayaran
        )
            ->whereIn('status', ['Menunggu', 'Diproses'])
            ->exists();

        try {
            $pengirimanSelesai = null;
            DB::transaction(function () use (
                $pembayaran,
                $adaKomplainAktif,
                $pencairanService,
                &$pengirimanSelesai
            ) {
                $pengiriman = Pengiriman::where(
                    'idTawar',
                    $pembayaran->idTawar
                )
                    ->lockForUpdate()
                    ->first();

                if (!$pengiriman) {
                    throw new \RuntimeException(
                        'Data pengiriman tidak ditemukan.'
                    );
                }

                // Perbarui status pengiriman.
                $pengiriman->update([
                    'StatusPesanan' => $adaKomplainAktif
                        ? 'Selesai'
                        : 'Pesanan Selesai',

                    'WaktuSelesai' => $pengiriman->WaktuSelesai ?? now(),
                ]);

                $pengirimanSelesai = $pengiriman;

                // Buat catatan pencairan jika tidak ada komplain aktif.
                if (!$adaKomplainAktif) {
                    $pencairanService->buatCatatanSimulasi($pembayaran);
                }
            });

            if ($pengirimanSelesai) {
                app(\App\Services\NotifikasiService::class)->barangSelesai($pembayaran, $pengirimanSelesai);
            }

        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($adaKomplainAktif) {
            $pesan = 'Pesanan telah diterima. Pencairan dana menunggu penyelesaian komplain oleh Admin.';
        } else {
            $pesan = 'Pesanan telah diterima. Catatan pencairan untuk Petani dan Kurir berhasil dibuat dan menunggu integrasi Midtrans Iris. Silakan berikan penilaian Anda.';
        }

        return back()->with('success', $pesan);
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
    public function sukses(Request $request, $id, MidtransPaymentGateway $midtrans)
    {
        $pembayaran = Pembayaran::with('penawaran.permintaan')->findOrFail($id);
        abort_unless((int) $pembayaran->penawaran?->permintaan?->user_id === (int) $request->user()->id, 403);

        try {
            // \Midtrans\Config::$serverKey = config('midtrans.server_key');
            // \Midtrans\Config::$isProduction = config('midtrans.is_production');
            // $status = \Midtrans\Transaction::status($pembayaran->no_pesanan);
            $status = $midtrans->getTransactionStatus(
                $pembayaran->no_pesanan
            );
        } catch (\Throwable $e) {
            return response()->json(['status' => 'error', 'message' => 'Status pembayaran belum dapat diverifikasi ke Midtrans.'], 502);
        }

        if ($status->order_id !== $pembayaran->no_pesanan || $status->status_code !== '200'
            || (float) $status->gross_amount !== (float) $pembayaran->TotalBayar) {
            return response()->json(['status' => 'error', 'message' => 'Respons pembayaran tidak cocok dengan pesanan.'], 422);
        }

        $verified = $status->transaction_status === 'settlement'
            || ($status->transaction_status === 'capture' && ($status->fraud_status ?? '') === 'accept');
        if (!$verified) {
            return response()->json(['status' => 'pending', 'message' => 'Midtrans belum menyatakan pembayaran berhasil.'], 409);
        }

        $baruDibayar = false;
        DB::transaction(function () use ($status, $pembayaran, &$baruDibayar) {
            $locked = Pembayaran::whereKey($pembayaran->idPembayaran)->lockForUpdate()->firstOrFail();
            $sudahLunasSebelumnya = in_array($locked->StatusPembayaran, ['Lunas', 'Sudah Dibayar', 'Dana Diterima', 'Dana Dicairkan'], true);

            $locked->update([
                'transaction_id' => $status->transaction_id,
                'payment_type' => $status->payment_type ?? null,
                'transaction_status' => $status->transaction_status,
                'StatusPembayaran' => 'Sudah Dibayar',
                'WaktuBayar' => $locked->WaktuBayar ?? now(),
            ]);

            $pengiriman = Pengiriman::where('idTawar', $locked->idTawar)->lockForUpdate()->first();
            if (!$pengiriman) {
                Pengiriman::create(['idTawar' => $locked->idTawar, 'StatusPesanan' => 'Diproses']);
            } elseif (in_array($pengiriman->StatusPesanan, ['Menunggu Pembayaran', 'Menunggu Diproses'], true)) {
                $pengiriman->update(['StatusPesanan' => 'Diproses']);
            }

            $baruDibayar = !$sudahLunasSebelumnya;
        });

        if ($baruDibayar) {
            app(\App\Services\NotifikasiService::class)->pembayaranDiselesaikan($pembayaran->fresh());
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Pembayaran berhasil dikonfirmasi.',
        ]);
    }
}
