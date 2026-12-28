<?php

namespace App\Models;

use App\Notifications\ResetSandiNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'username', 
        'email',
        'password',
        'role',     
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    // ====================================================================
    // RELASI DATA PENGGUNA (UNIVERSAL)
    // ====================================================================

    /**
     * Relasi One-to-One ke profil universal (Biodata untuk Petani & Pembeli)
     */
    public function profile()
    {
        return $this->hasOne(Profile::class, 'user_id', 'id');
    }

    /**
     * Relasi One-to-One ke rekening universal (Untuk Admin, Petani, dan Pembeli)
     */
    public function rekening()
    {
        return $this->hasOne(Rekening::class, 'user_id', 'id');
    }


    // ====================================================================
    // RELASI TRANSAKSI
    // ====================================================================

    /**
     * Relasi One-to-Many ke permintaan (Barang yang dicari pembeli)
     */
    public function permintaans()
    {
        return $this->hasMany(Permintaan::class, 'user_id');
    }

    /**
     * Relasi One-to-Many ke penawaran (Barang yang ditawarkan petani)
     */
    public function penawarans()
    {
        return $this->hasMany(Penawaran::class, 'idPetani', 'id');
    }

    /**
     * Relasi One-to-One ke profil kurir (Biodata kurir dari tabel kurirs)
     */
    public function kurir()
    {
        return $this->hasOne(Kurir::class, 'user_id', 'id');
    }

    /**
     * Relasi One-to-Many penugasan pengiriman sebagai kurir internal
     */
    public function pengirimanSebagaiKurir()
    {
        return $this->hasMany(Pengiriman::class, 'id_kurir', 'id');
    }

    public function isKurir(): bool
    {
        return $this->role === 'kurir';
    }

    /**
     * Ambil kode province_id pengguna sesuai role (Kurir dari tabel kurirs, Pembeli/Petani dari profiles)
     */
    public function provinceId(): ?string
    {
        $provinceId = $this->isKurir()
            ? $this->kurir?->province_id
            : $this->profile?->province_id;

        return $provinceId !== null && $provinceId !== '' ? (string) $provinceId : null;
    }

    /**
     * Ambil nama provinsi pengguna sesuai role
     */
    public function provinceName(): ?string
    {
        return $this->isKurir()
            ? $this->kurir?->province?->name
            : $this->profile?->province?->name;
    }

    /**
     * Ambil kode regency_id (kota/kabupaten) pengguna sesuai role
     */
    public function regencyId(): ?string
    {
        $regencyId = $this->isKurir()
            ? $this->kurir?->regency_id
            : $this->profile?->regency_id;

        return $regencyId !== null && $regencyId !== '' ? (string) $regencyId : null;
    }

    /**
     * Ambil nama kota/kabupaten pengguna sesuai role
     */
    public function regencyName(): ?string
    {
        return $this->isKurir()
            ? $this->kurir?->regency?->name
            : $this->profile?->regency?->name;
    }

    /**
     * Cek apakah pengguna ini berada di provinsi yang sama dengan pengguna lain
     */
    public function hasSameProvinceWith(?self $otherUser): bool
    {
        $myProvince = $this->provinceId();
        $otherProvince = $otherUser?->provinceId();

        return $myProvince !== null
            && $otherProvince !== null
            && $myProvince === $otherProvince;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetSandiNotification($token));
    }

    public function pencairans()
    {
        return $this->hasMany(
            Pencairan::class,
            'user_id',
            'id'
        );
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class, 'user_id', 'id');
    }
}
