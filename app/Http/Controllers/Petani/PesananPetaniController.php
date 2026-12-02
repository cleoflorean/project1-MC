<?php

namespace App\Http\Controllers\Petani;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Pembayaran;
use App\Models\Pengiriman;
use App\Models\PengirimanTracking;
use App\Models\User;
use Illuminate\Support\Str;

class PesananPetaniController extends Controller
{
    /**
     * 1. Menampilkan halaman daftar pesanan masuk (DIFILTER KHUSUS PETANI YG LOGIN)
     */
    public function index()
    {
        $idPetaniLogin = auth()->id();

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

        // Proteksi: Pastikan pesanan ini benar-benar milik si Petani
        $pesanan = Pembayaran::whereHas('penawaran', function($query) {
            $query->where('idPetani', auth()->id());
        })->findOrFail($id);

        $pathFoto = null;
        if ($request->hasFile('foto_barang')) {
            $file = $request->file('foto_barang');
            $filename = time() . '_petani_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            $pathFoto = $file->storeAs('petani_kirim', $filename, 'public');
        }

        // Cari atau buat Pengiriman
        $pengiriman = Pengiriman::where('idTawar', $pesanan->idTawar)->first();

        if (!$pengiriman) {
            // Buat pengiriman baru dengan status "Siap Dikirim"
            // TIDAK ada kurir yang ditugaskan — kurir memilih sendiri nanti
            $pengiriman = Pengiriman::create([
                'idTawar'        => $pesanan->idTawar,
                'id_kurir'       => null,
                'no_resi'        => null,
                'foto_resi_awal' => $pathFoto,
                'StatusPesanan'  => 'Siap Dikirim',
            ]);
        } else {
            $pengiriman->update([
                'StatusPesanan'  => 'Siap Dikirim',
                'foto_resi_awal' => $pathFoto ?: $pengiriman->foto_resi_awal,
            ]);
        }

        // Catat tracking awal beserta foto barang dari petani
        if ($pengiriman->tracking()->count() === 0) {
            PengirimanTracking::create([
                'idPengiriman'  => $pengiriman->idPengiriman,
                'status_log'    => 'Barang siap dikirim dari kebun Petani',
                'catatan'       => $request->catatan ?: 'Petani telah menyiapkan barang dan mengunggah foto bukti siap kirim.',
                'foto_bukti'    => $pathFoto,
                'waktu_scan'    => now(),
            ]);
        }

        return redirect()->back()->with('success', 'Foto barang tersimpan & pesanan ditandai siap kirim! Menunggu kurir mengambil pesanan ini.');
    }

    /**
     * 3. Menampilkan Halaman Rincian/Detail Pesanan (Diproteksi)
     */
    public function detailPesanan($id)
    {
        $pesanan = Pembayaran::with(['penawaran.permintaan.user.profile', 'ulasan', 'pengiriman.kurir', 'pengiriman.tracking.dropPoint'])
            ->whereHas('penawaran', function($query) {
                $query->where('idPetani', auth()->id());
            })
            ->findOrFail($id);
        
        return view('petani.pesanan-detail', compact('pesanan'));
    }
}
