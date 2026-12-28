<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengiriman extends Model
{
    use HasFactory;

    protected $table = 'pengirimans';
    protected $primaryKey = 'idPengiriman';

    // Murni urusan logistik kurir
    protected $fillable = [
        'idTawar',
        'id_kurir',
        'no_resi',
        'foto_resi_awal',
        'StatusPesanan',
        'catatan',
        'WaktuKirim',
        'WaktuSelesai'
    ];

    // Relasi ke tabel penawaran
    public function penawaran()
    {
        return $this->belongsTo(Penawaran::class, 'idTawar', 'idTawar');
    }

    // Relasi ke pembayaran
    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class, 'idTawar', 'idTawar');
    }

    // Relasi ke kurir (User dengan role kurir)
    public function kurir()
    {
        return $this->belongsTo(User::class, 'id_kurir', 'id');
    }

    // Relasi ke riwayat tracking
    public function tracking()
    {
        return $this->hasMany(PengirimanTracking::class, 'idPengiriman', 'idPengiriman')->orderBy('waktu_scan', 'asc');
    }

    /**
     * Filter pengiriman yang titik jemput (Petani) dan titik antar (Pembeli) berada di province_id yang sama
     */
    public function scopeInProvince($query, ?string $provinceId)
    {
        if (empty($provinceId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereHas('penawaran.petani.profile', function ($q) use ($provinceId) {
                $q->where('province_id', (string) $provinceId);
            })
            ->whereHas('penawaran.permintaan.user.profile', function ($q) use ($provinceId) {
                $q->where('province_id', (string) $provinceId);
            });
    }

    /**
     * Filter pengiriman yang berada di province_id yang sama (Petani & Pembeli)
     * serta titik jemput (Petani) berada di regency_id (kota/kabupaten) yang sama dengan Kurir.
     */
    public function scopeInProvinceAndPetaniRegency($query, ?string $provinceId, ?string $regencyId)
    {
        if (empty($provinceId) || empty($regencyId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->whereHas('penawaran.petani.profile', function ($q) use ($provinceId, $regencyId) {
                $q->where('province_id', (string) $provinceId)
                  ->where('regency_id', (string) $regencyId);
            })
            ->whereHas('penawaran.permintaan.user.profile', function ($q) use ($provinceId) {
                $q->where('province_id', (string) $provinceId);
            });
    }

    /**
     * Cek apakah pengiriman ini berada di provinsi yang sama dengan pembeli & petani
     * serta berada di kota/kabupaten (regency_id) yang sama dengan petani.
     */
    public function isInProvinceAndPetaniRegency(?string $provinceId, ?string $regencyId): bool
    {
        if (empty($provinceId) || empty($regencyId)) {
            return false;
        }

        $petaniProfile = $this->penawaran?->petani?->profile;
        $pembeliProv = $this->penawaran?->permintaan?->user?->profile?->province_id;

        return !empty($petaniProfile?->province_id)
            && !empty($petaniProfile?->regency_id)
            && !empty($pembeliProv)
            && (string) $petaniProfile->province_id === (string) $provinceId
            && (string) $petaniProfile->regency_id === (string) $regencyId
            && (string) $pembeliProv === (string) $provinceId;
    }

    /**
     * Cek apakah pengiriman ini berada di provinsi yang sama dengan province_id tertentu
     */
    public function isInProvince(?string $provinceId): bool
    {
        if (empty($provinceId)) {
            return false;
        }

        $petaniProv = $this->penawaran?->petani?->profile?->province_id;
        $pembeliProv = $this->penawaran?->permintaan?->user?->profile?->province_id;

        return !empty($petaniProv)
            && !empty($pembeliProv)
            && (string) $petaniProv === (string) $provinceId
            && (string) $pembeliProv === (string) $provinceId;
    }
}
