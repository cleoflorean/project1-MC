<?php

namespace App\Http\Controllers\Petani;

use App\Http\Controllers\Controller;
use App\Models\Permintaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PermintaanController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::now()->toDateString();
        $user = auth()->user()->loadMissing('profile.province');
        $provinceId = $user->provinceId();
        $provinceName = $user->provinceName();
        $search = trim((string) $request->query('q', ''));

        $eagerRelations = [
            'user.profile.province',
            'user.profile.regency',
            'user.profile.district',
            'user.profile.village',
            'komoditas',
        ];

        $applySearch = function (Builder $query) use ($search): void {
            if ($search === '') {
                return;
            }

            $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
            $keyword = '%' . $escaped . '%';

            $query->where(function (Builder $sub) use ($keyword) {
                $sub->whereHas('komoditas', function (Builder $k) use ($keyword) {
                    $k->where('namatanaman', 'like', $keyword)
                      ->orWhere('komoditas', 'like', $keyword);
                })
                ->orWhereHas('user', function (Builder $u) use ($keyword) {
                    $u->where('username', 'like', $keyword)
                      ->orWhereHas('profile', function (Builder $p) use ($keyword) {
                          $p->where('NamaLengkap', 'like', $keyword)
                            ->orWhere('Alamat', 'like', $keyword)
                            ->orWhereHas('regency', fn (Builder $r) => $r->where('name', 'like', $keyword))
                            ->orWhereHas('district', fn (Builder $d) => $d->where('name', 'like', $keyword))
                            ->orWhereHas('village', fn (Builder $v) => $v->where('name', 'like', $keyword));
                      });
                });
            });
        };

        // 1. Ambil Permintaan Pasar Satu Provinsi yang MASIH AKTIF (Batas tanggal belum terlewat)
        $permintaanAktifQuery = Permintaan::with($eagerRelations)
            ->inProvince($provinceId)
            ->where('Status', 'Aktif')
            ->whereDate('BatasTanggal', '>=', $today);
        $applySearch($permintaanAktifQuery);
        $permintaanAktif = $permintaanAktifQuery
            ->orderBy('BatasTanggal', 'asc')
            ->get();

        // 2. Ambil Permintaan Pasar Satu Provinsi yang SUDAH KADALUARSA (Batas tanggal sudah lewat)
        $permintaanKadaluarsaQuery = Permintaan::with($eagerRelations)
            ->inProvince($provinceId)
            ->where('Status', 'Aktif')
            ->whereDate('BatasTanggal', '<', $today);
        $applySearch($permintaanKadaluarsaQuery);
        $permintaanKadaluarsa = $permintaanKadaluarsaQuery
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
            'provinceName',
            'search'
        ));
    }
}
