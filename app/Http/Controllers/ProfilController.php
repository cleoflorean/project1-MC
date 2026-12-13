<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use App\Models\Profile; // <-- PERBAIKAN 1: Panggil model universal
use App\Models\User;
use App\Models\Rekening;
use App\Models\Province;
use App\Models\Permintaan;
use App\Models\Penawaran;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    // Halaman Tampil Profil
    public function index() {
        $user = Auth::user();
        $profil = Profile::with(['province', 'regency', 'district', 'village'])->where('user_id', $user->id)->first(); // <-- PERBAIKAN 2
        return view('pembeli.profilpembeli', compact('user', 'profil'));
    }

    // Halaman Form Edit Profil (Terpisah)
    public function edit() {
        $user = Auth::user();
        $profil = Profile::where('user_id', $user->id)->first(); // <-- PERBAIKAN 2
        $provinces = Province::orderBy('name')->get();
        return view('pembeli.editprofil', compact('user', 'profil', 'provinces')); 
    }

    // Aksi Simpan Perubahan Data Profil
    public function update(Request $request) {
        // Validasi input (Nama input form tetap FotoProfile, tidak apa-apa)
        $request->validate([
            'NamaLengkap' => 'required|string|max:255',
            'Alamat'      => 'required|string',
            'province_id' => ['required', 'exists:provinces,id'],
            'regency_id'  => ['required', Rule::exists('regencies', 'id')->where('province_id', $request->province_id)],
            'district_id' => ['required', Rule::exists('districts', 'id')->where('regency_id', $request->regency_id)],
            'village_id'  => ['required', Rule::exists('villages', 'id')->where('district_id', $request->district_id)],
            'NoWhatsApp'  => 'required|string|max:20',
            'Bio'         => 'nullable|string',
            'FotoProfile' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], [
            'NamaLengkap.required' => 'Nama lengkap wajib diisi.',
            'NamaLengkap.max'      => 'Nama lengkap maksimal 255 karakter.',
            'Alamat.required'      => 'Alamat lengkap wajib diisi.',
            'province_id.required' => 'Provinsi wajib dipilih.',
            'province_id.exists'   => 'Provinsi yang dipilih tidak valid.',
            'regency_id.required'  => 'Kabupaten/Kota wajib dipilih.',
            'regency_id.exists'    => 'Kabupaten/Kota yang dipilih tidak sesuai dengan provinsi.',
            'district_id.required' => 'Kecamatan wajib dipilih.',
            'district_id.exists'   => 'Kecamatan yang dipilih tidak sesuai dengan kabupaten/kota.',
            'village_id.required'  => 'Kelurahan/Desa wajib dipilih.',
            'village_id.exists'    => 'Kelurahan/Desa yang dipilih tidak sesuai dengan kecamatan.',
            'NoWhatsApp.required'  => 'Nomor telepon / WhatsApp wajib diisi.',
            'NoWhatsApp.max'       => 'Nomor telepon / WhatsApp maksimal 20 karakter.',
            'FotoProfile.image'    => 'File foto profil harus berupa gambar.',
            'FotoProfile.mimes'    => 'Format foto profil harus jpeg, png, jpg, atau gif.',
            'FotoProfile.max'      => 'Ukuran foto profil maksimal 2 MB.',
        ]);

        $userId = Auth::id();
        $profil = Profile::firstOrNew(['user_id' => $userId]);

        // Kunci perubahan provinsi selama masih ada permintaan aktif, penawaran pending, atau pesanan berjalan
        if (
            $profil->exists
            && !empty($profil->province_id)
            && (string) $profil->province_id !== (string) $request->province_id
        ) {
            Penawaran::cleanExpired();

            $adaPermintaanAktif = Permintaan::where('user_id', $userId)
                ->where('Status', 'Aktif')
                ->whereDate('BatasTanggal', '>=', now()->toDateString())
                ->exists();

            $adaPenawaranPending = Penawaran::where('Status', 'Pending')
                ->whereHas('permintaan', fn ($q) => $q->where('user_id', $userId))
                ->exists();

            $adaPesananBerjalan = Penawaran::where('Status', 'Setuju')
                ->whereHas('permintaan', fn ($q) => $q->where('user_id', $userId))
                ->where(function ($q) {
                    $q->doesntHave('pengiriman')
                      ->orWhereHas('pengiriman', function ($pq) {
                          $pq->whereNotIn('StatusPesanan', ['Pesanan Selesai', 'Selesai', 'Dibatalkan']);
                      });
                })
                ->exists();

            if ($adaPermintaanAktif || $adaPenawaranPending || $adaPesananBerjalan) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Provinsi tidak dapat diubah selama Anda masih memiliki permintaan aktif, penawaran menunggu respon, atau transaksi pesanan yang belum selesai.');
            }
        }

        // 1. Cek apakah user mengklik tombol hapus foto
        if ($request->hapus_foto == '1') {
            // PERBAIKAN 3: Ganti FotoProfile jadi FotoProfil (sesuai database)
            if ($profil->FotoProfil && file_exists(public_path($profil->FotoProfil))) {
                unlink(public_path($profil->FotoProfil));
            }
            $profil->FotoProfil = null; 
        }

        // 2. Logika upload foto baru
        if ($request->hasFile('FotoProfile')) {
            if ($profil->FotoProfil && file_exists(public_path($profil->FotoProfil))) {
                unlink(public_path($profil->FotoProfil));
            }

            $file = $request->file('FotoProfile');
            $filename = time() . '_pembeli_' . Auth::id() . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/profile'), $filename);
            
            // Simpan path foto baru (tanpa 'e')
            $profil->FotoProfil = 'uploads/profile/' . $filename;
        }

        // 3. Update field teks lainnya
        $profil->NamaLengkap = $request->NamaLengkap;
        $profil->Alamat      = $request->Alamat;
        $profil->province_id = $request->province_id;
        $profil->regency_id  = $request->regency_id;
        $profil->district_id = $request->district_id;
        $profil->village_id  = $request->village_id;
        $profil->Bio         = $request->Bio;
        $profil->NoWhatsApp  = $request->NoWhatsApp; // <-- PERBAIKAN 4: Sesuaikan ke NoWhatsApp

        // Simpan semua perubahan ke database
        $profil->save();

        return redirect()->route('profil')->with('success', 'Profil berhasil diperbarui!');
    }

    // Aksi Ganti Password
    public function updatePassword(Request $request) {
        $request->validate([
            'current_password' => 'required|string',
            'password'         => 'required|string|min:8|confirmed',
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required'         => 'Kata sandi baru wajib diisi.',
            'password.confirmed'        => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.min'              => 'Kata sandi minimal harus 8 karakter.',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {
            return redirect()->back()->withErrors(['current_password' => 'Kata sandi saat ini yang Anda masukkan salah.']);
        }

        User::where('id', $user->id)->update([
            'password' => Hash::make($request->password)
        ]);

        return redirect()->route('profil')->with('success', 'Keamanan akun: Kata sandi berhasil diperbarui!');
    }

    // Aksi Update Rekening
    public function updateRekening(Request $request) {
        $request->validate([
            'NamaBank'    => 'required|string|max:100',
            'NamaPemilik' => 'required|string|max:255',
            'NoRekening'  => 'required|string|max:50',
            'password'    => 'required|string',
        ], [
            'NamaBank.required'    => 'Nama bank wajib diisi.',
            'NamaPemilik.required' => 'Nama pemilik rekening wajib diisi.',
            'NoRekening.required'  => 'Nomor rekening wajib diisi.',
            'password.required'    => 'Kata sandi wajib diisi untuk konfirmasi keamanan.',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->password, $user->password)) {
            return redirect()->back()->with('error', 'Password salah! Perubahan rekening gagal disimpan.');
        }

        Rekening::updateOrCreate(
            ['user_id' => $user->id],
            [
                'NamaBank' => $request->NamaBank,
                'AtasNama' => $request->NamaPemilik,
                'NoRekening' => $request->NoRekening,
            ]
        );

        return redirect()->back()->with('success', 'Informasi Rekening Pembayaran berhasil diperbarui!');
    }
}