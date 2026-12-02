<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kurir extends Model
{
    use HasFactory;

    protected $table = 'kurirs';
    protected $primaryKey = 'idKurir';
    public $incrementing = true;
    protected $keyType = 'int';

        protected $fillable = [
        'user_id',
        'NamaLengkap',
        'NoWhatsApp',
        'Alamat',
        'province_id',
        'regency_id',
        'district_id',
        'village_id',
        'Bio',
        'FotoProfil',
        'foto_sim',
        'foto_ktp',
        'foto_skck',
        'NIK',
        'jenis_kelamin',
        'tanggal_lahir',
        'jenis_kendaraan',
    ];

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

