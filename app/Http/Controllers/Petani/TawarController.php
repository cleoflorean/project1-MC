<?php

namespace App\Http\Controllers\Petani;

use App\Http\Controllers\Controller;
use App\Models\Penawaran;
use App\Models\Permintaan;
use App\Services\NotifikasiService;
use App\Services\PaymentExpiryService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TawarController extends Controller
{
    // 1. Menampilkan Halaman Form Tawar (Menangkap parameter dari URL Pasar)
    public function create(Request $request)
    {
        $petani = auth()->user()->loadMissing('profile');
        $petaniProvinceId = $petani->provinceId();

        if (!$petaniProvinceId) {
            return redirect()->route('petani.profil.edit')
                ->with('error', 'Silakan lengkapi provinsi pada alamat profil Anda terlebih dahulu sebelum menawarkan hasil panen.');
        }

        $idMinta = $request->query('idMinta');
        if (!$idMinta) {
            return redirect()->route('petani.permintaan.index')
                ->with('error', 'Permintaan pasar tidak ditemukan.');
        }

        $permintaan = Permintaan::with(['komoditas', 'user.profile'])->findOrFail($idMinta);

        if ($permintaan->Status !== 'Aktif' || Carbon::parse($permintaan->BatasTanggal)->endOfDay()->isPast()) {
            return redirect()->route('petani.permintaan.index')
                ->with('error', 'Permintaan pasar ini sudah tidak aktif atau telah melewati batas waktu.');
        }

        $pembeliProvinceId = $permintaan->user?->provinceId();
        if (!$pembeliProvinceId || $pembeliProvinceId !== $petaniProvinceId) {
            return redirect()->route('petani.permintaan.index')
                ->with('error', 'Anda hanya dapat menawarkan hasil panen untuk permintaan pembeli di provinsi yang sama.');
        }

        return view('petani.form_tawar', compact('permintaan', 'idMinta'));
    }

    // 2. Memproses Data Saat Tombol "Kirim Penawaran" Diklik
    public function store(Request $request)
    {
        // 1. Validasi input yang dikirim dari form
        $request->validate([
            'idMinta'        => 'required|exists:permintaans,idPermintaan',
            'JumlahTawar'    => 'required|numeric|min:1',
            'HargaTawar'     => 'required|numeric|min:1',
            'JenisKendaraan' => 'required|in:Motor,Mobil',
            'Catatan'        => 'required|string',
            'Gambar'         => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $petani = auth()->user()->loadMissing('profile');
        $petaniProvinceId = $petani->provinceId();

        if (!$petaniProvinceId) {
            return redirect()->route('petani.profil.edit')
                ->with('error', 'Silakan lengkapi provinsi pada alamat profil Anda terlebih dahulu sebelum menawarkan hasil panen.');
        }

        $permintaan = Permintaan::with('user.profile')->findOrFail($request->idMinta);

        if ($permintaan->Status !== 'Aktif' || Carbon::parse($permintaan->BatasTanggal)->endOfDay()->isPast()) {
            return redirect()->route('petani.permintaan.index')
                ->with('error', 'Permintaan pasar ini sudah tidak aktif atau telah melewati batas waktu.');
        }

        $pembeliProvinceId = $permintaan->user?->provinceId();
        if (!$pembeliProvinceId || $pembeliProvinceId !== $petaniProvinceId) {
            return redirect()->route('petani.permintaan.index')
                ->with('error', 'Transaksi ditolak: Anda hanya dapat mengirim penawaran kepada pembeli di provinsi yang sama.');
        }

        // 2. Buat objek penawaran baru
        $penawaran = new Penawaran();
        $penawaran->idMinta        = $permintaan->idPermintaan;
        $penawaran->idPetani       = $petani->id;
        $penawaran->JumlahTawar    = $request->JumlahTawar;
        $penawaran->HargaTawar     = $request->HargaTawar;
        $penawaran->JenisKendaraan = $request->JenisKendaraan;
        $penawaran->Catatan        = $request->Catatan;
        $penawaran->Status         = 'Pending';

        // 3. Logika Upload Gambar
        if ($request->hasFile('Gambar')) {
            $file = $request->file('Gambar');
            $namaGambar = time() . '_' . $file->getClientOriginalName();
            $file->move(public_path('uploads/penawaran'), $namaGambar);

            $penawaran->Gambar = 'uploads/penawaran/' . $namaGambar;
        }

        // 4. Simpan ke database
        $penawaran->save();

        app(NotifikasiService::class)->penawaranMasuk($penawaran);

        return redirect()->route('tawar.index')->with('success', 'Penawaran panen berhasil dikirim!');
    }

    public function index(PaymentExpiryService $expiryService)
    {
        Penawaran::cleanExpired();
        $expiryService->expireDueForPetani((int) auth()->id());
        // Hanya mengambil data penawaran milik petani yang sedang login
        $pengajuanTawar = Penawaran::with('permintaan.user.profile', 'permintaan.komoditas')
                        ->where('idPetani', auth()->id())
                        ->get();

        return view('petani.tawar', compact('pengajuanTawar'));
    }

    public function destroy($id)
    {
        $penawaran = Penawaran::where('idPetani', auth()->id())->findOrFail($id);

        if ($penawaran->Status === 'Setuju') {
            return redirect()->route('tawar.index')
                ->with('error', 'Penawaran yang sudah disetujui pembeli tidak dapat dihapus.');
        }

        $penawaran->delete();

        return redirect()->route('tawar.index')->with('success', 'Penawaran berhasil dihapus!');
    }
}