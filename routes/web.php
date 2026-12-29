<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RegisterController;

// Import Controller Pembeli
use App\Http\Controllers\PermintaanController as PembeliPermintaanController;
use App\Http\Controllers\PembayaranController;

// Import Controller Petani
use App\Http\Controllers\Petani\DashboardController;
use App\Http\Controllers\Petani\TawarController;
use App\Http\Controllers\Petani\PanenController;
use App\Http\Controllers\Petani\PermintaanController as PetaniPermintaanController;
use App\Http\Controllers\Petani\PetaniProfileController;
use App\Http\Controllers\Petani\PesananPetaniController;

// Import Controller Admin & Laporan
use App\Http\Controllers\AdminController;
use App\Http\Controllers\LupaSandiController;
use App\Http\Controllers\KomplainController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\KurirController;
use App\Http\Controllers\NotifikasiController;

use App\Services\RouteService;
// =========================================================================
// HALAMAN PUBLIK (Akses tanpa login)
// =========================================================================

Route::get('/', function () {
    return view('pembeli.beranda');
})->name('beranda');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'authenticate']);

// Registrasi Pembeli / Petani
Route::get('/register', [RegisterController::class, 'showRegister'])->name('register');
Route::post('/register', [RegisterController::class, 'store']);

// Registrasi Kurir
Route::view('/kurir', 'kurir.landing')->name('kurir.landing'); // tambahkan ini
Route::get('/register/kurir', [RegisterController::class, 'showKurir'])->name('register.kurir');
Route::post('/register/kurir', [RegisterController::class, 'store'])->name('register.kurir.post');

// API Wilayah (IndoRegion) untuk dropdown pendaftaran
Route::get('/wilayah/regencies/{province_id}', [RegisterController::class, 'getRegencies'])->name('wilayah.regencies');
Route::get('/wilayah/districts/{regency_id}', [RegisterController::class, 'getDistricts'])->name('wilayah.districts');
Route::get('/wilayah/villages/{district_id}', [RegisterController::class, 'getVillages'])->name('wilayah.villages');

Route::get('/lupa-sandi', [LupaSandiController::class, 'showLupaSandi'])->name('lupa-sandi');
Route::post('/lupa-sandi', [LupaSandiController::class, 'sendResetLink'])->name('lupa-sandi.kirim');
Route::get('/reset-sandi/{token}', [LupaSandiController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-sandi', [LupaSandiController::class, 'resetPassword'])->name('password.update');

Route::get('/lacak-resi', [KurirController::class, 'lacakResi'])->name('lacak.resi');


// =========================================================================
// HALAMAN PRIVATE (Wajib Login)
// =========================================================================
Route::middleware(['auth'])->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // =====================================================================
    // NOTIFIKASI (PEMBELI, PETANI, KURIR, ADMIN)
    // =====================================================================
    Route::prefix('notifikasi')->group(function () {
        Route::get('/', [NotifikasiController::class, 'index'])->name('notifikasi.index');
        Route::get('/feed', [NotifikasiController::class, 'feed'])->name('notifikasi.feed');
        Route::get('/{id}/buka', [NotifikasiController::class, 'open'])->name('notifikasi.open');
        Route::post('/{id}/baca', [NotifikasiController::class, 'markAsRead'])->name('notifikasi.read');
        Route::post('/baca-semua', [NotifikasiController::class, 'markAllAsRead'])->name('notifikasi.readAll');
    });

    // =====================================================================
    // AREA PEMBELI
    // =====================================================================
    Route::get('/dashboard-pembeli', [PembeliPermintaanController::class, 'dashboard'])->name('pembeli');

    Route::prefix('pembeli')->group(function () {
        Route::get('/permintaan', [PembeliPermintaanController::class, 'index'])->name('permintaan.index');
        Route::post('/permintaan/store', [PembeliPermintaanController::class, 'store'])->name('permintaan.store');
        Route::delete('/permintaan/{id}', [PembeliPermintaanController::class, 'destroy'])->name('permintaan.destroy');

        Route::get('/permintaan/{id}/penawaran', [PembeliPermintaanController::class, 'lihatPenawaran'])->name('permintaan.penawaran');
        Route::patch('/penawaran/{id}/update-status', [PembeliPermintaanController::class, 'updateStatusPenawaran'])->name('pembeli.penawaran.update-status');
        Route::get('/penawaran/{id}/foto', [PembeliPermintaanController::class, 'lihatFoto'])->name('pembeli.penawaran.foto');
        Route::get('/petani/{id}/info', [PembeliPermintaanController::class, 'showPetani'])->name('pembeli.petani.show');

        Route::get('/profil', [ProfilController::class, 'index'])->name('profil');
        Route::get('/profil/edit', [ProfilController::class, 'edit'])->name('profil.edit');
        Route::put('/profil/update', [ProfilController::class, 'update'])->name('profil.update');
        Route::post('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');
        Route::post('/profil/rekening', [ProfilController::class, 'updateRekening'])->name('profil.rekening');

        Route::get('/pembayaran/{idTawar}', [PembayaranController::class, 'show'])->name('pembayaran.show');
        Route::post('/pembayaran/{idTawar}/mulai', [PembayaranController::class, 'start'])->name('pembayaran.start');
        Route::post('/pembayaran/upload/{id}', [PembayaranController::class, 'uploadBukti'])->name('pembayaran.upload');
        Route::post('/pembayaran/{id}/sukses', [PembayaranController::class, 'sukses'])->name('pembayaran.sukses');

        Route::get('/riwayat-transaksi', [PembayaranController::class, 'riwayatTransaksi'])->name('pembeli.riwayat');
        Route::get('/riwayat-transaksi/{id}/detail', [PembayaranController::class, 'detailTransaksi'])->name('detail');
        Route::post('/riwayat-transaksi/{id}/selesai', [PembayaranController::class, 'pesananSelesai'])->name('pembeli.pesanan.selesai');
        Route::post('/riwayat-transaksi/{id}/ulasan', [PembayaranController::class, 'simpanUlasan'])->name('pembeli.ulasan');

        Route::get('/riwayat-transaksi/{idPembayaran}/komplain', [KomplainController::class, 'createKomplain'])->name('pembeli.komplain.create');
        Route::post('/riwayat-transaksi/komplain', [KomplainController::class, 'storeKomplain'])->name('pembeli.komplain.store');
        Route::get('/riwayat-transaksi/{id}/refund', [RefundController::class, 'create'])->name('pembeli.refund.create');
        Route::post('/riwayat-transaksi/{id}/refund', [RefundController::class, 'store'])->name('pembeli.refund.store');
    });

    // =====================================================================
    // AREA PETANI
    // =====================================================================
    Route::prefix('dashboard-petani')->group(function () {

        Route::get('/', [DashboardController::class, 'index'])->name('petani.dashboard');
        Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('petani.notifikasi');

        Route::get('/profil', [PetaniProfileController::class, 'index'])->name('petani.profil');
        Route::post('/profil/update', [PetaniProfileController::class, 'update'])->name('petani.profil.update');
        Route::post('/profil/rekening', [PetaniProfileController::class, 'updateRekening'])->name('petani.profil.rekening');
        Route::get('/profil/ulasan', [PetaniProfileController::class, 'ulasan'])->name('petani.ulasan');
        Route::get('/profil/edit', [PetaniProfileController::class, 'edit'])->name('petani.profil.edit');
        Route::post('/profil/password', [PetaniProfileController::class, 'updatePassword'])->name('petani.password.update');

        Route::get('/permintaan', [PetaniPermintaanController::class, 'index'])->name('petani.permintaan.index');
        Route::get('/pasar', [PetaniPermintaanController::class, 'index'])->name('pasar.index');

        Route::prefix('penawaran')->group(function () {
            Route::get('/', [TawarController::class, 'index'])->name('tawar.index');
            Route::get('/tawar', [TawarController::class, 'create'])->name('tawar.create');
            Route::post('/tawar', [TawarController::class, 'store'])->name('tawar.store');
            Route::delete('/{id}', [TawarController::class, 'destroy'])->name('tawar.destroy');
        });

        Route::get('/pesanan-masuk', [PesananPetaniController::class, 'index'])->name('petani.pesanan');
        Route::get('/pesanan-masuk/{id}/detail', [PesananPetaniController::class, 'detailPesanan'])->name('petani.pesanan.detail');
        Route::post('/pesanan-masuk/{id}/terima', [PesananPetaniController::class, 'terimaPembayaran'])->name('petani.pesanan.terima');
        Route::post('/pesanan-masuk/{id}/kirim', [PesananPetaniController::class, 'kirimBarang'])->name('petani.pesanan.kirim');

        Route::get('/pengiriman/detail/{id}', function ($id) {
            return 'Detail Pengiriman ' . $id;
        })->name('pengiriman.detail');
    });

    // =====================================================================
    // AREA ADMIN (Pihak Ketiga / Pengawas Marketplace / Sistem Escrow)
    // =====================================================================
    Route::prefix('admin-dashboard')->group(function () {

        // 1. Halaman Utama Dashboard Admin
        Route::get('/', [AdminController::class, 'index'])->name('admin.index');

        // 1.5. Halaman Profil & Rekening Admin
        Route::get('/profil', [AdminController::class, 'profil'])->name('admin.profil');
        Route::put('/profil/update', [AdminController::class, 'updateProfil'])->name('admin.profil.update');

        // 2. Halaman Data Pengguna
        Route::get('/pengguna', [AdminController::class, 'pengguna'])->name('admin.pengguna');

        // 3. Halaman Detail Pengguna
        Route::get('/pengguna/{id}/detail', [AdminController::class, 'detailPengguna'])->name('admin.pengguna.detail');

        // 3.5. Halaman Kelola Tanaman & Komoditas
        Route::get('/komoditas', [AdminController::class, 'komoditas'])->name('admin.komoditas');
        Route::post('/komoditas', [AdminController::class, 'storeKomoditas'])->name('admin.komoditas.store');
        Route::put('/komoditas/{id}', [AdminController::class, 'updateKomoditas'])->name('admin.komoditas.update');
        Route::delete('/komoditas/{id}', [AdminController::class, 'destroyKomoditas'])->name('admin.komoditas.destroy');

        // 4. Halaman Konfirmasi Pembayaran
        Route::post('/pembayaran/{id}/cek-status', [PembayaranController::class, 'cekStatusMidtrans'])->name('admin.pembayaran.cekStatus');
        Route::get('/konfirmasi', [AdminController::class, 'konfirmasi'])->name('admin.konfirmasi');
        Route::post('/transaksi/{id}/tolak', [AdminController::class, 'tolakPembayaran'])->name('admin.transaksi.tolak');

        // 5. Aksi Admin Resolusi Transaksi (Verifikasi, Refund, Cairkan)
        Route::post('/transaksi/{id}/verifikasi', [AdminController::class, 'verifikasiPembayaran'])->name('admin.transaksi.verifikasi');
        Route::post('/transaksi/{id}/cairkan', [AdminController::class, 'cairkanKePetani'])->name('admin.transaksi.cairkan');
        Route::post('/pencairan/{id}/konfirmasi', [AdminController::class, 'konfirmasiPencairan'])->name('admin.pencairan.konfirmasi');

        Route::get('/refund', [RefundController::class, 'index'])->name('admin.refunds.index');
        Route::get('/refund/{id}', [RefundController::class, 'show'])->name('admin.refunds.show');
        Route::post('/refund/{id}/keputusan', [RefundController::class, 'decide'])->name('admin.refunds.decide');
        // Route::post('/refund/{id}/proses', [RefundController::class, 'start'])->name('admin.refunds.start');
        Route::post('/refund/{id}/berhasil', [RefundController::class, 'complete'])->name('admin.refunds.complete');
        Route::post('/refund/{id}/gagal', [RefundController::class, 'fail'])->name('admin.refunds.fail');

        // 6. LAPORAN KEUANGAN (MUTASI REKENING BERSAMA)
        Route::get('/laporan', [LaporanController::class, 'index'])->name('admin.laporan');
        Route::get('/laporan/export', [LaporanController::class, 'exportCsv'])->name('admin.laporan.export');

        // 7. Aksi Tombol di dalam Halaman Laporan
        Route::post('/komplain-barang/update/{id}', [LaporanController::class, 'updateStatusKomplain'])->name('admin.komplain.update');
        Route::post('/komplain-barang/tindak/{id}', [LaporanController::class, 'tindakTegasKomplain'])->name('admin.komplain.tindak');
    });

    Route::middleware('auth')->post('/pembeli/pembayaran/{id}/cek-status', [PembayaranController::class, 'cekStatusMidtrans'])->name('pembayaran.cekStatus');

    // =====================================================================
    // AREA KURIR INTERNAL (LOGISTIK TANI HARVEST)
    // =====================================================================
    Route::prefix('kurir')->group(function () {
        Route::get('/dashboard', [KurirController::class, 'dashboard'])->name('kurir.dashboard');
        Route::get('/profil', [KurirController::class, 'profil'])->name('kurir.profil');
        Route::get('/profil/edit', [KurirController::class, 'editProfil'])->name('kurir.profil.edit');
        Route::put('/profil/update', [KurirController::class, 'updateProfil'])->name('kurir.profil.update');
        Route::post('/profil/rekening', [KurirController::class, 'updateRekening'])->name('kurir.profil.rekening');
        Route::post('/profil/password', [KurirController::class, 'updatePassword'])->name('kurir.profil.password');
        Route::get('/pengiriman/{id}', [KurirController::class, 'detailPengiriman'])->name('kurir.pengiriman.detail');
        Route::post('/pengiriman/{id}/ambil', [KurirController::class, 'ambilPaket'])->name('kurir.pengiriman.ambil');
        Route::post('/pengiriman/{id}/jemput', [KurirController::class, 'jemputBarang'])->name('kurir.pengiriman.jemput');
        Route::post('/pengiriman/{id}/selesai', [KurirController::class, 'selesaikanPengantaran'])->name('kurir.pengiriman.selesai');
    });
});

Route::get('/test-rute', function (RouteService $routeService) {

    // Alamat contoh untuk pengujian
    $alamatPetani = 'Gedung Sate, Jalan Diponegoro, Bandung, Indonesia';
    $alamatPembeli = 'Alun-Alun Kota Bandung, Jalan Asia Afrika, Bandung, Indonesia';

    // Mengubah alamat menjadi koordinat
    $petani = $routeService->cariKoordinat($alamatPetani);
    $pembeli = $routeService->cariKoordinat($alamatPembeli);

    // Menghitung jarak perjalanan
    $hasil = $routeService->hitungJarak(
        $petani['longitude'],
        $petani['latitude'],
        $pembeli['longitude'],
        $pembeli['latitude']
    );

    return response()->json([
        'lokasi_petani' => $petani,
        'lokasi_pembeli' => $pembeli,
        'hasil_perhitungan' => $hasil,
    ]);
});
