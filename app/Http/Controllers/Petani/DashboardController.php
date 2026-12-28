<?php

namespace App\Http\Controllers\Petani;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Permintaan;
use App\Models\Penawaran;
use App\Services\PaymentExpiryService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(PaymentExpiryService $expiryService)
    {
        Penawaran::cleanExpired();
        $expiryService->expireDueForPetani((int) auth()->id());
        // 1. Ambil User & Provinsi Petani yang sedang login
        $user = auth()->user()->loadMissing('profile.province');
        $petaniId = $user->id;
        $provinceId = $user->provinceId();
        $provinceName = $user->provinceName();

        // 2. Hitung statistik untuk kartu-kartu di Dashboard
        $totalPenawaran = Penawaran::where('idPetani', $petaniId)->count();
        $dalamPengiriman = Penawaran::where('idPetani', $petaniId)->where('Status', 'Dikirim')->count();

        $dashboard = [
            'pengajuan_tawar'  => $totalPenawaran,
            'dalam_pengiriman' => $dalamPengiriman, 
        ];

        // 3. Ambil data Permintaan Pasar Terbaru (Hanya Satu Provinsi, Aktif & Belum Kadaluarsa)
        $permintaanTerdekat = Permintaan::with([
                                            'user.profile.province',
                                            'user.profile.regency',
                                            'user.profile.district',
                                            'user.profile.village',
                                            'komoditas',
                                        ])
                                        ->inProvince($provinceId)
                                        ->where('Status', 'Aktif')
                                        ->whereDate('BatasTanggal', '>=', Carbon::now()->toDateString())
                                        ->latest()
                                        ->take(5)
                                        ->get();

        // 4. Riwayat Penawaran Petani (Tawaran yang sudah diajukan petani ini)
        $pengajuanTawar = Penawaran::with(['permintaan.user.profile', 'permintaan.komoditas'])
                                   ->where('idPetani', $petaniId)
                                   ->latest()
                                   ->take(5)
                                   ->get();

        return view('petani.dashboard', compact(
            'dashboard',
            'permintaanTerdekat',
            'pengajuanTawar',
            'provinceId',
            'provinceName'
        ));
    }
}