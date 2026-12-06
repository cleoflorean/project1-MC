<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pengiriman;
use App\Models\PengirimanTracking;
use App\Models\DropPoint;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KurirController extends Controller
{
    /**
     * Dashboard Kurir: menampilkan daftar tugas pengiriman kurir yang sedang login
     */
    public function dashboard(Request $request)
    {
        $kurirId = Auth::id();

        // Daftar pengiriman yang ditugaskan ke kurir ini
        $pengirimanSaya = Pengiriman::with([
                'penawaran.permintaan.user.profile',
                'penawaran.petani.profile',
                'tracking.dropPoint',
                'pembayaran'
            ])
            ->where('id_kurir', $kurirId)
            ->latest('updated_at')
            ->get();

        // Daftar paket siap kirim yang belum diambil kurir mana pun
        $paketTersedia = Pengiriman::with([
                'penawaran.permintaan.user.profile',
                'penawaran.petani.profile',
                'tracking'
            ])
            ->whereNull('id_kurir')
            ->where('StatusPesanan', 'Siap Dikirim')
            ->latest('updated_at')
            ->get();

        // Ringkasan Statistik
        $totalTugas = $pengirimanSaya->count();
        $sedangDiantar = $pengirimanSaya->filter(function($item) {
            return in_array($item->StatusPesanan, ['Dikirim', 'Dalam Pengiriman', 'Transit']);
        })->count();
        $selesai = $pengirimanSaya->filter(function($item) {
            return in_array($item->StatusPesanan, ['Menunggu Pesanan Diterima', 'Pesanan Selesai', 'Selesai']);
        })->count();

        return view('kurir.dashboard', compact(
            'pengirimanSaya',
            'paketTersedia',
            'totalTugas',
            'sedangDiantar',
            'selesai'
        ));
    }

    /**
     * Detail Pengiriman & Form Check-in Drop Point
     */
    public function detailPengiriman($id)
    {
        $pengiriman = Pengiriman::with([
                'penawaran.permintaan.user.profile',
                'penawaran.petani.profile',
                'penawaran.permintaan.komoditas',
                'pembayaran',
                'kurir.profile',
                'tracking.dropPoint'
            ])
            ->findOrFail($id);

        $dropPoints = DropPoint::orderBy('kota')->orderBy('nama_titik')->get();

        return view('kurir.detail', compact('pengiriman', 'dropPoints'));
    }

    /**
     * Kurir Memilih Paket dari Daftar Siap Dijemput -> Status: Kurir Ditugaskan
     */
    public function ambilPaket(Request $request, $id)
    {
        $pengiriman = Pengiriman::findOrFail($id);

        if ($pengiriman->id_kurir && $pengiriman->id_kurir !== Auth::id()) {
            return redirect()->back()->with('error', 'Maaf, pesanan ini sudah diambil oleh kurir lain.');
        }

        // Generate nomor resi jika belum ada
        if (empty($pengiriman->no_resi)) {
            $pengiriman->no_resi = 'TH-' . date('Ymd') . '-' . strtoupper(Str::random(6));
        }

        $pengiriman->id_kurir = Auth::id();
        $pengiriman->StatusPesanan = 'Kurir Ditugaskan';
        $pengiriman->save();

        // Tambah tracking log penugasan kurir
        PengirimanTracking::create([
            'idPengiriman' => $pengiriman->idPengiriman,
            'status_log'   => 'Kurir ditugaskan untuk menjemput pesanan',
            'catatan'      => 'Kurir sedang menuju lokasi petani untuk mengambil barang.',
            'waktu_scan'   => now(),
        ]);

        return redirect()->route('kurir.pengiriman.detail', $pengiriman->idPengiriman)
            ->with('success', 'Tugas pengiriman dipilih! Nomor Resi: ' . $pengiriman->no_resi . '. Silakan jemput barang dari petani dan konfirmasi pengambilan.');
    }

    /**
     * Kurir Mengonfirmasi Barang Sudah Diambil dari Petani -> Status: Dikirim
     */
    public function jemputBarang(Request $request, $id)
    {
        $request->validate([
            'foto_bukti' => 'nullable|image|mimes:jpg,jpeg,png|max:3072',
            'catatan'    => 'nullable|string|max:255',
        ]);

        $pengiriman = Pengiriman::findOrFail($id);

        $pathFoto = null;
        if ($request->hasFile('foto_bukti')) {
            $file = $request->file('foto_bukti');
            $filename = time() . '_ambil_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
            $pathFoto = $file->storeAs('kurir_bukti', $filename, 'public');
        }

        if (empty($pengiriman->no_resi)) {
            $pengiriman->no_resi = 'TH-' . date('Ymd') . '-' . strtoupper(Str::random(6));
        }

        $pengiriman->id_kurir = $pengiriman->id_kurir ?: Auth::id();
        $pengiriman->StatusPesanan = 'Dikirim';
        $pengiriman->WaktuKirim = $pengiriman->WaktuKirim ?: now();
        if ($pathFoto && empty($pengiriman->foto_resi_awal)) {
            $pengiriman->foto_resi_awal = $pathFoto;
        }
        $pengiriman->save();

        PengirimanTracking::create([
            'idPengiriman' => $pengiriman->idPengiriman,
            'status_log'   => 'Paket telah diambil oleh Kurir dari Petani',
            'catatan'      => $request->catatan ?: 'Barang telah diperiksa dalam kondisi baik dan sedang dalam perjalanan ke pembeli.',
            'foto_bukti'   => $pathFoto,
            'waktu_scan'   => now(),
        ]);

        return redirect()->back()->with('success', 'Barang berhasil diambil! Status pesanan sekarang: Dikirim.');
    }

    /**
     * Kurir Check-in di Drop Point transit
     */
    public function checkinDropPoint(Request $request, $id)
    {
        $request->validate([
            'drop_point_id' => 'required|exists:drop_points,id',
            'foto_bukti'    => 'nullable|image|mimes:jpg,jpeg,png|max:3072',
            'catatan'       => 'nullable|string|max:255',
        ]);

        $pengiriman = Pengiriman::findOrFail($id);
        $dropPoint = DropPoint::findOrFail($request->drop_point_id);

        $pathFoto = null;
        if ($request->hasFile('foto_bukti')) {
            $file = $request->file('foto_bukti');
            $filename = time() . '_dp_' . $file->getClientOriginalName();
            $pathFoto = $file->storeAs('kurir_bukti', $filename, 'public');
        }

        // Catat tracking di drop point
        PengirimanTracking::create([
            'idPengiriman'  => $pengiriman->idPengiriman,
            'drop_point_id' => $dropPoint->id,
            'status_log'    => 'Paket tiba di ' . $dropPoint->nama_titik . ' (' . $dropPoint->kota . ')',
            'catatan'       => $request->catatan ?: 'Paket sedang dalam proses transit/penyortiran di gudang drop point.',
            'foto_bukti'    => $pathFoto,
            'waktu_scan'    => now(),
        ]);

        $pengiriman->update([
            'StatusPesanan' => 'Dikirim'
        ]);

        return redirect()->back()->with('success', 'Berhasil check-in di ' . $dropPoint->nama_titik . '!');
    }

    /**
     * Kurir Menyelesaikan Pengantaran ke Alamat Pembeli
     */
    public function selesaikanPengantaran(Request $request, $id)
    {
        $request->validate([
            'foto_bukti' => 'required|image|mimes:jpg,jpeg,png|max:3072',
            'catatan'    => 'nullable|string|max:255',
        ]);

        $pengiriman = Pengiriman::findOrFail($id);

        // Cegah penyelesaian pengiriman berulang
        if (
            $pengiriman->StatusPesanan === 'Menunggu Pesanan Diterima' ||
            !empty($pengiriman->WaktuSelesai)
        ) {
            return redirect()->back()->with(
                'error',
                'Pengiriman ini sudah diselesaikan. Riwayat penyerahan tidak dibuat ulang.'
            );
        }

        $file = $request->file('foto_bukti');
        $filename = time() . '_selesai_' . preg_replace(
            '/[^A-Za-z0-9._-]/',
            '_',
            $file->getClientOriginalName()
        );

        $pathFoto = $file->storeAs('kurir_bukti', $filename, 'public');

        DB::transaction(function () use ($pengiriman, $request, $pathFoto) {

            // Kunci data agar tidak diproses bersamaan
            $data = Pengiriman::where(
                'idPengiriman',
                $pengiriman->idPengiriman
            )->lockForUpdate()->firstOrFail();

            // Periksa kembali status setelah mendapatkan kunci
            if (
                $data->StatusPesanan === 'Menunggu Pesanan Diterima' ||
                !empty($data->WaktuSelesai)
            ) {
                return;
            }

            // Simpan riwayat penyerahan satu kali
            PengirimanTracking::create([
                'idPengiriman' => $data->idPengiriman,
                'status_log'   => 'Paket telah sampai di alamat tujuan dan diterima',
                'catatan'      => $request->catatan ?: 'Barang telah diserahkan langsung ke tangan penerima.',
                'foto_bukti'   => $pathFoto,
                'waktu_scan'   => now(),
            ]);

            // Perbarui status pengiriman
            $data->update([
                'StatusPesanan' => 'Menunggu Pesanan Diterima',
                'WaktuSelesai'  => now(),
            ]);
        });

        return redirect()->back()->with(
            'success',
            'Pengantaran selesai! Menunggu konfirmasi pesanan diterima oleh pembeli.'
        );
    }   

    /**
     * Halaman Publik / Lacak Nomor Resi
     */
    public function lacakResi(Request $request)
    {
        $noResi = $request->input('resi');
        $pengiriman = null;

        if ($noResi) {
            $pengiriman = Pengiriman::with([
                'penawaran.permintaan.user.profile',
                'penawaran.petani.profile',
                'penawaran.permintaan.komoditas',
                'kurir.profile',
                'tracking.dropPoint'
            ])
            ->where('no_resi', trim($noResi))
            ->first();
        }

        return view('lacak_resi', compact('pengiriman', 'noResi'));
    }
}
