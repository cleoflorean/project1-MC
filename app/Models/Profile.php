<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Profile extends Model
{
    use HasFactory;

    // 1. Beritahu Laravel nama tabel yang benar
    protected $table = 'profiles';

    // 2. Beritahu Laravel primary key-nya karena kita menggunakan 'idProfile'
    protected $primaryKey = 'idProfile';

    // 3. Tentukan kolom mana saja yang boleh diisi datanya (Mass Assignment)
    protected $fillable = [
        'user_id',
        'NamaLengkap',
        'NoWhatsApp',
        'Alamat',
        'province_id',
        'regency_id',
        'district_id',
        'village_id',
        'FotoProfil',
    ];

    /**
     * Relasi ke model User (One-to-One Inverse)
     * Profil ini milik satu User tertentu.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

        public function province()
    {
        return $this->belongsTo(Province::class, 'province_id', 'id');
    }

    public function regency()
    {
        return $this->belongsTo(Regency::class, 'regency_id', 'id');
    }

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id', 'id');
    }

    public function village()
    {
        return $this->belongsTo(Village::class, 'village_id', 'id');
    }

    public function getAlamatLengkapAttribute(): string
    {
        return implode(', ', array_filter([
            $this->Alamat,
            $this->village?->name,
            $this->district?->name,
            $this->regency?->name,
            $this->province?->name,
        ]));
    }
}