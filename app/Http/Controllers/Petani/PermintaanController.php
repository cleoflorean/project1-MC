<?php

namespace App\Http\Controllers\Petani;

use App\Http\Controllers\Controller;
use App\Models\Permintaan;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PermintaanController extends Controller
{
    public function index()
    {
        $today = Carbon::now()->toDateString();
        $user = auth()->user()->loadMissing('profile.province');
        $provinceId = $user->provinceId();
        $provinceName = $user->provinceName();

        $eagerRelations = [
            'user.profile.province',
            'user.profile.regency',
            'user.profile.district',
            'user.profile.village',
            'komoditas',
        ];

        // 1. Ambil Permintaan Pasar Satu Provinsi yang MASIH AKTIF (Batas tanggal belum terlewat)
        $permintaanAktif = Permintaan::with($eagerRelations)
                                    ->inProvince($provinceId)
                                    ->where('Status', 'Aktif')
                                    ->whereDate('BatasTanggal', '>=', $today)
                                    ->orderBy('BatasTanggal', 'asc')
                                    ->get();

        // 2. Ambil Permintaan Pasar Satu Provinsi yang SUDAH KADALUARSA (Batas tanggal sudah lewat)
        $permintaanKadaluarsa = Permintaan::with($eagerRelations)
                                        ->inProvince($provinceId)
                                        ->where('Status', 'Aktif')
                                        ->whereDate('BatasTanggal', '<', $today)
                                        ->orderBy('BatasTanggal', 'desc')
                                        ->get();

        $komoditas = Permintaan::inProvince($provinceId)
            ->where('Status', 'Aktif')
            ->pluck('komoditas_id')
            ->unique()
            ->filter();

        // Kirim data ke halaman view pasar petani
        return view('petani.permintaan', compact(
            'permintaanAktif',
            'permintaanKadaluarsa',
            'komoditas',
            'provinceId',
            'provinceName'
        ));
    }
}