<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Komplain;

class LaporanController extends Controller
{
    // Menampilkan Halaman Pusat Resolusi & Laporan Masuk
    public function index() 
    {
        $dataKomplain = Komplain::with(['user', 'pembayaran.penawaran.petani'])->latest()->get(); 
        
        return view('admin.laporan', compact('dataKomplain'));
    }

    // FUNGSI BARU: STRATEGI TINDAK TEGAS (BLOKIR PETANI & REFUND)
    public function tindakTegasKomplain($id)
    {
        // Ambil data komplain beserta relasi ke pembayaran dan petani
        $komplain = Komplain::with('pembayaran.penawaran.petani')->where('idKomplain', $id)->firstOrFail();
        $pembayaran = $komplain->pembayaran;
        
        // Ambil data petani dari relasi penawaran
        $petani = $pembayaran->penawaran->petani; 

        // 1. KEMBALIKAN DANA KE PEMBELI (Di-Refund)
        $pembayaran->update([
            'StatusPembayaran' => 'Ditolak', 
            'StatusPesanan'    => 'Dibatalkan' 
        ]);

        // 2. BLOKIR AKUN PETANI
        if ($petani) {
            // Asumsi di tabel 'users' ada kolom 'status'. Ubah jika beda.
            $petani->update([
                'status' => 'Diblokir' 
            ]);
        }

        // 3. TUTUP KOMPLAIN
        $komplain->update([
            'status' => 'Selesai (Dana Dikembalikan)',
            'catatan_admin' => 'Petani terbukti melanggar. Pesanan dibatalkan, dana dikembalikan, dan akun petani diblokir.'
        ]);

        return back()->with('success', 'Tindakan tegas berhasil! Dana dikembalikan ke pembeli dan akun petani telah diblokir.');
    }

    // Mengupdate status komplain biasa
    public function updateStatusKomplain(Request $request, $id) 
    {
        $komplain = Komplain::where('idKomplain', $id)->firstOrFail();
        
        $komplain->update([
            'status' => $request->status,
            'catatan_admin' => $request->catatan_admin
        ]);

        return back()->with('success', 'Status komplain berhasil diperbarui!');
    }
}