<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pengiriman;
use App\Models\PengirimanTracking;
use App\Models\User;
use App\Models\Kurir;
use App\Models\Rekening;
use App\Models\Province;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class KurirController extends Controller
{
    /**
     * Dashboard Kurir: menampilkan daftar tugas pengiriman kurir yang sedang login
     */
    public function dashboard(Request $request)
    {
        $user = Auth::user()->loadMissing(['kurir.province', 'kurir.regency']);
        $kurirId = $user->id;
        $provinceId = $user->provinceId();
        $provinceName = $user->provinceName();
        $regencyId = $user->regencyId();
        $regencyName = $user->regencyName();

        // Daftar pengiriman yang ditugaskan ke kurir ini
        $pengirimanSaya = Pengiriman::with([
                'penawaran.permintaan.user.profile',
                'penawaran.petani.profile',
                'penawaran.permintaan.komoditas',
                'tracking',
                'pembayaran'
            ])
            ->where('id_kurir', $kurirId)
            ->latest('updated_at')
            ->get();

        // Daftar paket siap kirim di provinsi yang sama & satu kota/kabupaten dengan petani yang belum diambil kurir mana pun
        $paketTersedia = Pengiriman::with([
                'penawaran.permintaan.user.profile.province',
                'penawaran.permintaan.user.profile.regency',
                'penawaran.permintaan.user.profile.district',
                'penawaran.permintaan.user.profile.village',
                'penawaran.petani.profile.province',
                'penawaran.petani.profile.regency',
                'penawaran.petani.profile.district',
                'penawaran.petani.profile.village',
                'penawaran.permintaan.komoditas',
                'tracking',
                'pembayaran'
            ])
            ->whereNull('id_kurir')
            ->where('StatusPesanan', 'Siap Dikirim')
            ->inProvinceAndPetaniRegency($provinceId, $regencyId)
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

        // Total hak ongkir kurir yang sudah resmi cair (pesanan selesai diterima pembeli tanpa komplain)
        $totalPendapatanKurir = $pengirimanSaya->filter(function ($item) {
            $statPesanan = strtolower(trim($item->StatusPesanan ?? ''));
            $statBayar = strtolower(trim(optional($item->pembayaran)->StatusPembayaran ?? ''));
            return $statBayar === 'dana dicairkan' || in_array($statPesanan, ['pesanan selesai', 'selesai']);
        })->sum(function ($item) {
            return optional($item->pembayaran)->hak_kurir ?? 0;
        });

        return view('kurir.dashboard', compact(
            'pengirimanSaya',
            'paketTersedia',
            'totalTugas',
            'sedangDiantar',
            'selesai',
            'totalPendapatanKurir',
            'provinceId',
            'provinceName',
            'regencyId',
            'regencyName'
        ));
    }

    /**
     * Detail Pengiriman Kurir
     */
    public function detailPengiriman($id)
    {
        $user = Auth::user()->loadMissing('kurir');
        $pengiriman = Pengiriman::with([
                'penawaran.permintaan.user.profile',
                'penawaran.petani.profile',
                'penawaran.permintaan.komoditas',
                'pembayaran',
                'kurir.profile',
                'tracking'
            ])
            ->findOrFail($id);

        if ($pengiriman->id_kurir && (int) $pengiriman->id_kurir !== (int) $user->id) {
            return redirect()->route('kurir.dashboard')
                ->with('error', 'Anda tidak memiliki akses ke tugas pengiriman milik kurir lain.');
        }

        if (!$pengiriman->id_kurir && !$pengiriman->isInProvinceAndPetaniRegency($user->provinceId(), $user->regencyId())) {
            return redirect()->route('kurir.dashboard')
                ->with('error', 'Paket pengiriman ini tidak tersedia karena tidak berada di provinsi dan kota/kabupaten yang sama dengan petani.');
        }

        return view('kurir.detail', compact('pengiriman'));
    }

    /**
     * Kurir Memilih Paket dari Daftar Siap Dijemput -> Status: Kurir Ditugaskan
     */
    public function ambilPaket(Request $request, $id)
    {
        $user = Auth::user()->loadMissing('kurir');
        $kurirProvinceId = $user->provinceId();
        $kurirRegencyId = $user->regencyId();

        if (!$kurirProvinceId || !$kurirRegencyId) {
            return redirect()->route('kurir.profil.edit')
                ->with('error', 'Silakan lengkapi provinsi dan kota/kabupaten pada profil kurir Anda terlebih dahulu sebelum mengambil paket pengiriman.');
        }

        return DB::transaction(function () use ($id, $user, $kurirProvinceId, $kurirRegencyId) {
            $pengiriman = Pengiriman::with([
                'penawaran.petani.profile',
                'penawaran.permintaan.user.profile',
            ])->where('idPengiriman', $id)->lockForUpdate()->firstOrFail();

            if ($pengiriman->id_kurir && (int) $pengiriman->id_kurir !== (int) $user->id) {
                return redirect()->back()->with('error', 'Maaf, pesanan ini sudah diambil oleh kurir lain.');
            }

            if (!$pengiriman->isInProvinceAndPetaniRegency($kurirProvinceId, $kurirRegencyId)) {
                return redirect()->route('kurir.dashboard')
                    ->with('error', 'Pengambilan paket ditolak: Kurir hanya dapat mengambil pesanan yang satu provinsi serta satu kota/kabupaten dengan petani.');
            }

            // Generate nomor resi jika belum ada
            if (empty($pengiriman->no_resi)) {
                $pengiriman->no_resi = 'TH-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            }

            $pengiriman->id_kurir = $user->id;
            $pengiriman->StatusPesanan = 'Kurir Ditugaskan';
            $pengiriman->save();

            // Tambah tracking log penugasan kurir
            PengirimanTracking::create([
                'idPengiriman' => $pengiriman->idPengiriman,
                'status_log'   => 'Kurir ditugaskan untuk menjemput pesanan',
                'catatan'      => 'Kurir sedang menuju lokasi petani untuk mengambil barang.',
                'waktu_scan'   => now(),
            ]);

            app(\App\Services\NotifikasiService::class)->barangDijemput($pengiriman);

            return redirect()->route('kurir.pengiriman.detail', $pengiriman->idPengiriman)
                ->with('success', 'Tugas pengiriman dipilih! Nomor Resi: ' . $pengiriman->no_resi . '. Silakan jemput barang dari petani dan konfirmasi pengambilan.');
        });
    }

    /**
     * Kurir Mengonfirmasi Barang Sudah Diambil dari Petani -> Status: Dikirim
     */
    public function jemputBarang(Request $request, $id)
    {
        $request->validate([
            'foto_bukti' => 'required|image|mimes:jpg,jpeg,png|max:3072',
            'catatan'    => 'nullable|string|max:255',
        ], [
            'foto_bukti.required' => 'Foto bukti penjemputan wajib diunggah sebelum memulai pengiriman.',
            'foto_bukti.image' => 'Bukti penjemputan harus berupa file gambar.',
            'foto_bukti.mimes' => 'Bukti penjemputan harus berformat JPG, JPEG, atau PNG.',
            'foto_bukti.max' => 'Ukuran foto bukti penjemputan maksimal 3 MB.',
        ]);

        $user = Auth::user()->loadMissing('kurir');
        $pengiriman = Pengiriman::with([
            'penawaran.petani.profile',
            'penawaran.permintaan.user.profile',
        ])->findOrFail($id);

        if ($pengiriman->id_kurir && (int) $pengiriman->id_kurir !== (int) $user->id) {
            return redirect()->route('kurir.dashboard')
                ->with('error', 'Anda tidak berhak memproses paket milik kurir lain.');
        }

        if (!$pengiriman->id_kurir && !$pengiriman->isInProvinceAndPetaniRegency($user->provinceId(), $user->regencyId())) {
            return redirect()->route('kurir.dashboard')
                ->with('error', 'Penjemputan ditolak: Paket harus berada di provinsi dan kota/kabupaten yang sama dengan petani.');
        }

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

        app(\App\Services\NotifikasiService::class)->barangDalamPengantaran($pengiriman);

        return redirect()->back()->with('success', 'Barang berhasil diambil! Status pesanan sekarang: Dikirim.');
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

        if ((int) $pengiriman->id_kurir !== (int) Auth::id()) {
            return redirect()->route('kurir.dashboard')
                ->with('error', 'Anda tidak berhak menyelesaikan pengantaran paket milik kurir lain.');
        }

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

        $baruSelesai = false;
        DB::transaction(function () use ($pengiriman, $request, $pathFoto, &$baruSelesai) {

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

            $baruSelesai = true;
        });

        if ($baruSelesai) {
            app(\App\Services\NotifikasiService::class)->barangSampaiTujuan($pengiriman->fresh());
        }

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
                'tracking'
            ])
            ->where('no_resi', trim($noResi))
            ->first();
        }

        return view('lacak_resi', compact('pengiriman', 'noResi'));
    }

    /**
     * Halaman Detail Profil Kurir
     */
    public function profil()
    {
        $user = Auth::user()->load('rekening');
        $kurir = Kurir::with(['province', 'regency', 'district', 'village'])
            ->where('user_id', $user->id)
            ->first();

        $totalSelesai = Pengiriman::where('id_kurir', $user->id)
            ->whereIn('StatusPesanan', ['Pesanan Selesai', 'Selesai'])
            ->count();

        $totalAktif = Pengiriman::where('id_kurir', $user->id)
            ->whereIn('StatusPesanan', ['Kurir Ditugaskan', 'Dikirim', 'Dalam Pengiriman', 'Transit', 'Menunggu Pesanan Diterima'])
            ->count();

        return view('kurir.profil', compact('user', 'kurir', 'totalSelesai', 'totalAktif'));
    }

    /**
     * Halaman Form Edit Profil & Sandi Kurir
     */
    public function editProfil()
    {
        $user = Auth::user();
        $kurir = Kurir::where('user_id', $user->id)->first();
        $provinces = Province::orderBy('name')->get();

        return view('kurir.editprofil', compact('user', 'kurir', 'provinces'));
    }

    /**
     * Simpan Perubahan Profil, Dokumen, Alamat, dan Kendaraan Kurir
     */
    public function updateProfil(Request $request)
    {
        $request->validate([
            'NamaLengkap'     => 'required|string|max:60',
            'NoWhatsApp'      => 'required|string|max:17',
            'Alamat'          => 'required|string',
            'province_id'     => ['required', 'exists:provinces,id'],
            'regency_id'      => ['required', Rule::exists('regencies', 'id')->where('province_id', $request->province_id)],
            'district_id'     => ['required', Rule::exists('districts', 'id')->where('regency_id', $request->regency_id)],
            'village_id'      => ['required', Rule::exists('villages', 'id')->where('district_id', $request->district_id)],
            'Bio'             => 'nullable|string',
            'NIK'             => 'nullable|string|max:20',
            'jenis_kelamin'   => 'nullable|in:L,P',
            'tanggal_lahir'   => 'nullable|date',
            'jenis_kendaraan' => 'nullable|string|max:50',
            'FotoProfile'     => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'foto_ktp'        => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'foto_sim'        => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'foto_skck'       => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $userId = Auth::id();
        $kurir = Kurir::firstOrNew(['user_id' => $userId]);

        if (
            $kurir->exists
            && (
                (!empty($kurir->province_id) && (string) $kurir->province_id !== (string) $request->province_id)
                || (!empty($kurir->regency_id) && (string) $kurir->regency_id !== (string) $request->regency_id)
            )
        ) {
            $adaPengirimanAktif = Pengiriman::where('id_kurir', $userId)
                ->whereNotIn('StatusPesanan', ['Pesanan Selesai', 'Selesai', 'Dibatalkan'])
                ->exists();

            if ($adaPengirimanAktif) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Provinsi dan kota/kabupaten operasional tidak dapat diubah selama Anda masih memiliki tugas pengiriman aktif yang belum selesai.');
            }
        }

        if ($request->hapus_foto == '1') {
            if ($kurir->FotoProfil && file_exists(public_path($kurir->FotoProfil))) {
                unlink(public_path($kurir->FotoProfil));
            }
            $kurir->FotoProfil = null;
        }

        if ($request->hasFile('FotoProfile')) {
            if ($kurir->FotoProfil && file_exists(public_path($kurir->FotoProfil))) {
                unlink(public_path($kurir->FotoProfil));
            }

            File::ensureDirectoryExists(public_path('uploads/profile'));
            $file = $request->file('FotoProfile');
            $filename = time() . '_kurir_' . Auth::id() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/profile'), $filename);

            $kurir->FotoProfil = 'uploads/profile/' . $filename;
        }

        foreach (['foto_ktp', 'foto_sim', 'foto_skck'] as $docField) {
            if ($request->hasFile($docField)) {
                if ($kurir->$docField && Storage::disk('public')->exists($kurir->$docField)) {
                    Storage::disk('public')->delete($kurir->$docField);
                }
                $kurir->$docField = $request->file($docField)->store('kurir_docs', 'public');
            }
        }

        $kurir->NamaLengkap     = $request->NamaLengkap;
        $kurir->NoWhatsApp      = $request->NoWhatsApp;
        $kurir->Alamat          = $request->Alamat;
        $kurir->province_id     = $request->province_id;
        $kurir->regency_id      = $request->regency_id;
        $kurir->district_id     = $request->district_id;
        $kurir->village_id      = $request->village_id;
        $kurir->Bio             = $request->Bio;
        $kurir->NIK             = $request->NIK;
        $kurir->jenis_kelamin   = $request->jenis_kelamin;
        $kurir->tanggal_lahir   = $request->tanggal_lahir;
        $kurir->jenis_kendaraan = $request->jenis_kendaraan;

        $kurir->save();

        return redirect()->route('kurir.profil')->with('success', 'Profil kurir berhasil diperbarui!');
    }

    /**
     * Simpan atau Perbarui Rekening Pencairan Kurir
     */
    public function updateRekening(Request $request)
    {
        $request->validate([
            'NamaBank'    => 'required|string|max:100',
            'NamaPemilik' => 'required|string|max:255',
            'NoRekening'  => 'required|string|max:50',
            'password'    => 'required|string',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->password, $user->password)) {
            return redirect()->back()->with('error', 'Password salah! Perubahan rekening gagal disimpan.');
        }

        Rekening::updateOrCreate(
            ['user_id' => $user->id],
            [
                'NamaBank'   => $request->NamaBank,
                'AtasNama'   => $request->NamaPemilik,
                'NoRekening' => $request->NoRekening,
            ]
        );

        return redirect()->back()->with('success', 'Informasi Rekening Pembayaran berhasil diperbarui!');
    }

    /**
     * Proses Update Kata Sandi Kurir
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ], [
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min'       => 'Kata sandi minimal harus 8 karakter.',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->with('error', 'Kata sandi saat ini yang Anda masukkan salah.');
        }

        User::where('id', $user->id)->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('kurir.profil')->with('success', 'Keamanan akun: Kata sandi berhasil diperbarui!');
    }
}
