<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pencairan extends Model
{
    protected $table = 'pencairans';

    protected $primaryKey = 'idPencairan';

    protected $fillable = [
        'idPembayaran',
        'user_id',
        'jenis_penerima',
        'nominal',
        'nama_bank',
        'nomor_rekening',
        'nama_pemilik_rekening',
        'bukti_transfer',
        'status_pencairan',
        'iris_reference',
        'iris_status',
        'jumlah_percobaan',
        'pesan_error',
        'waktu_diajukan',
        'waktu_berhasil',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'waktu_diajukan' => 'datetime',
        'waktu_berhasil' => 'datetime',
    ];

    public function getBuktiTransferUrlAttribute(): ?string
    {
        return $this->bukti_transfer
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->bukti_transfer)
            : null;
    }

    public function pembayaran()
    {
        return $this->belongsTo(
            Pembayaran::class,
            'idPembayaran',
            'idPembayaran'
        );
    }

    public function penerima()
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id'
        );
    }
}
