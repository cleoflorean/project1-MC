<?php

namespace App\Http\Controllers\Petani;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use App\Models\PengirimanTracking;
use App\Models\User;
use App\Models\Refund;
use App\Services\PaymentExpiryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PesananPetaniController extends Controller
{
    /**
     * 1. Menampilkan halaman daftar pesanan masuk (DIFILTER KHUSUS PETANI YG LOGIN)
     */
    public function index(PaymentExpiryService $expiryService)
    {
        $idPetaniLogin = (int) auth()->id();

        $expiryService->expireDueForPetani($idPetaniLogin);

        $dataPesanan = Pembayaran::with(['penawaran.permintaan.user', 'ulasan', 'pengiriman.kurir', 'pengiriman.tracking'])
            ->whereHas('penawaran', function($query) use ($idPetaniLogin) {
                $query->where('idPetani', $idPetaniLogin);
            })
            ->latest()
            ->get();
        
        return view('petani.pesananmasuk', compact('dataPesanan'));
    }

    /**
     * 2. Aksi Siap Kirim oleh Petani (dengan wajib foto barang)
     * Petani menandai barang sudah siap → muncul di dashboard kurir untuk dipilih
     */
    public function kirimBarang(Request $request, $id)
    {
        $request->validate([
            'foto_barang' => 'required|image|mimes:jpg,jpeg,png|max:5120',
            'catatan'     => 'nullable|string|max:255',
        ], [
            'foto_barang.required' => 'Harap unggah foto barang terlebih dahulu sebelum menandai siap kirim.',
            'foto_barang.image'    => 'File harus berupa gambar (JPG, JPEG, PNG).',
            'foto_barang.max'      => 'Ukuran foto maksimal 5MB.',
        ]);

        // Pastikan pembayaran sudah terverifikasi sebelum Petani mengubah status.
        $pesanan = Pembayaran::whereHas('penawaran', function ($query) {
            $query->where('idPetani', auth()->id());
        })->findOrFail($id);

        $pathFoto = $request->file('foto_barang')->store('petani_kirim', 'public');
        $pengirimanSiap = null;
        try {
            DB::transaction(function () use ($id, $request, $pathFoto, &$pengirimanSiap) {
                $pesanan = Pembayaran::whereHas('penawaran', function ($query) {
                    $query->where('idPetani', auth()->id());
                })->whereKey($id)->lockForUpdate()->firstOrFail();

                $paid = in_array($pesanan->StatusPembayaran, ['Lunas', 'Sudah Dibayar', 'Dana Diterima'], true)
                    || in_array($pesanan->transaction_status, ['settlement', 'capture'], true);
                if (!$paid) {
                    throw new \RuntimeException('Pesanan belum dibayar dan diverifikasi.');
                }

                $pengiriman = Pengiriman::where('idTawar', $pesanan->idTawar)->lockForUpdate()->first();
                if (!$pengiriman || $pengiriman->StatusPesanan !== 'Diproses') {
                    throw new \RuntimeException('Status pesanan sudah berubah dan tidak dapat ditandai Siap Dikirim.');
                }

                $adaRefundAktif = Refund::where('idPembayaran', $pesanan->idPembayaran)
                    ->whereIn('status_refund', ['Menunggu', 'Disetujui', 'Diproses', 'Berhasil'])
                    ->exists();
                if ($adaRefundAktif) {
                    throw new \RuntimeException('Pembeli sedang mengajukan refund. Status pesanan ditahan sampai Admin memutuskan.');
                }

                $pengiriman->update([
                    'StatusPesanan' => 'Siap Dikirim',
                    'foto_resi_awal' => $pathFoto ?: $pengiriman->foto_resi_awal,
                ]);

                if ($pengiriman->tracking()->count() === 0) {
                    PengirimanTracking::create([
                        'idPengiriman' => $pengiriman->idPengiriman,
                        'status_log' => 'Barang siap dikirim dari kebun Petani',
                        'catatan' => $request->catatan ?: 'Petani telah menyiapkan barang dan mengunggah foto bukti siap kirim.',
                        'foto_bukti' => $pathFoto,
                        'waktu_scan' => now(),
                    ]);
                }

                $pengirimanSiap = $pengiriman;
            });
        } catch (\RuntimeException $e) {
            Storage::disk('public')->delete($pathFoto);
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($pathFoto);
            throw $e;
        }

        if ($pengirimanSiap) {
            app(\App\Services\NotifikasiService::class)->barangSiapAntar($pesanan->fresh(), $pengirimanSiap);
        }

        return redirect()->back()->with('success', 'Foto barang tersimpan & pesanan ditandai siap kirim! Menunggu kurir mengambil pesanan ini.');
    }

    /**
     * 3. Menampilkan Halaman Rincian/Detail Pesanan (Diproteksi)
     */
    public function detailPesanan($id, PaymentExpiryService $expiryService)
    {
        $pesanan = Pembayaran::with(['penawaran.permintaan.user.profile', 'ulasan', 'pengiriman.kurir', 'pengiriman.tracking'])
            ->whereHas('penawaran', function($query) {
                $query->where('idPetani', auth()->id());
            })
            ->findOrFail($id);

        if (in_array($expiryService->expireIfDue($pesanan), ['expired', 'paid'], true)) {
            $pesanan->refresh()->load(['penawaran.permintaan.user.profile', 'ulasan', 'pengiriman.kurir', 'pengiriman.tracking']);
        }
        
        return view('petani.pesanan-detail', compact('pesanan'));
    }
}
