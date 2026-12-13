<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Penawaran extends Model
{   
    use HasFactory;
    protected $table = 'penawaran';
    protected $primaryKey = 'idTawar';
    public $timestamps = true;
    
    // Hapus 'NamaTanaman' dan 'Komoditas' dari sini
    protected $fillable =[
        'idPetani', 'idMinta', 'JumlahTawar', 'JenisKendaraan', 'JenisKendaran', 'HargaTawar', 'Status', 'Catatan', 'Gambar'
    ];

    /**
     * Otomatis membatalkan penawaran Pending yang usianya sudah lebih dari 2 hari (48 jam).
     */
    public static function cleanExpired()
    {
        return self::where('Status', 'Pending')
            ->where('created_at', '<=', Carbon::now()->subDays(2))
            ->update([
                'Status' => 'Tidak Setuju',
                'Catatan' => 'Dibatalkan otomatis oleh sistem: Kedaluwarsa karena tidak ada respon dari pembeli dalam 2x24 jam.'
            ]);
    }

    public function permintaan()
    {
        return $this->belongsTo(Permintaan::class, 'idMinta', 'idPermintaan');
    }

    public function petani()
    {
        return $this->belongsTo(User::class, 'idPetani', 'id');
    }

    public function pembayaran()
    {
        return $this->hasOne(Pembayaran::class, 'idTawar', 'idTawar');
    }

    public function pengiriman()
    {
        return $this->hasOne(Pengiriman::class, 'idTawar', 'idTawar');
    }

    /**
     * Filter penawaran berdasarkan province_id Petani pengirim penawaran
     */
    public function scopeFromPetaniInProvince($query, ?string $provinceId)
    {
        if (empty($provinceId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('petani.profile', function ($q) use ($provinceId) {
            $q->where('province_id', (string) $provinceId);
        });
    }

    /**
     * Filter penawaran yang permintaannya berasal dari Pembeli di province_id yang sama
     */
    public function scopeForPermintaanInProvince($query, ?string $provinceId)
    {
        if (empty($provinceId)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('permintaan.user.profile', function ($q) use ($provinceId) {
            $q->where('province_id', (string) $provinceId);
        });
    }
}