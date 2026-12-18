<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayarans';
    protected $primaryKey = 'idPembayaran';

    protected $casts = [
        'WaktuBayar' => 'datetime',
        'WaktuKedaluarsa' => 'datetime',
    ];

    protected $fillable = [
        'idTawar',
        'no_pesanan',
        'BuktiTransfer',
        'StatusPembayaran',
        'WaktuBayar',
        'WaktuKedaluarsa',
        'WaktuMulaiPembayaran',
        'snap_token',
        'transaction_id',
        'payment_type',
        'transaction_status',
        'TotalHargaBarang',
        'BiayaLayanan',
        'BiayaKurir',
        'TotalBayar',
    ];

    // Relasi ke tabel penawaran
    public function penawaran()
    {
        return $this->belongsTo(Penawaran::class, 'idTawar', 'idTawar');
    }
    
    // INI ADALAH KODE YANG BIKIN ERROR-NYA HILANG
    public function ulasan()
    {
        return $this->hasOne(Ulasan::class, 'idTawar', 'idTawar');
    }
    public function pengiriman()
    {
        // Menyambungkan pembayaran dan pengiriman lewat idTawar
        return $this->hasOne(Pengiriman::class, 'idTawar', 'idTawar');
    }

    public function komplains()
    {
        return $this->hasMany(Komplain::class, 'idPembayaran', 'idPembayaran');
    }

    /**
     * Hak bersih Petani = TotalHargaBarang (HargaTawar x JumlahTawar)
     */
    public function getHakPetaniAttribute(): float
    {
        if (($this->TotalHargaBarang ?? 0) > 0) {
            return (float) $this->TotalHargaBarang;
        }

        if ($this->relationLoaded('penawaran') && $this->penawaran) {
            $hitung = (float) (($this->penawaran->HargaTawar ?? 0) * ($this->penawaran->JumlahTawar ?? 0));
            if ($hitung > 0) {
                return $hitung;
            }
        }

        return max(0.0, (float) $this->TotalBayar - (float) ($this->BiayaLayanan ?? 0) - (float) ($this->BiayaKurir ?? 0));
    }

    /**
     * Hak bersih Kurir = BiayaKurir (ongkos kirim berdasarkan jarak & kendaraan)
     */
    public function getHakKurirAttribute(): float
    {
        return (float) ($this->BiayaKurir ?? 0);
    }

    /**
     * Hak / Komisi Admin = BiayaLayanan (2% dari TotalHargaBarang)
     */
    public function getHakAdminAttribute(): float
    {
        return (float) ($this->BiayaLayanan ?? 0);
    }

    public function pencairans()
    {
        return $this->hasMany(
            Pencairan::class,
            'idPembayaran',
            'idPembayaran'
        );
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class, 'idPembayaran', 'idPembayaran');
    }
}
