<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Refund extends Model
{
    protected $table = 'refunds';
    protected $primaryKey = 'idRefund';

    protected $fillable = [
        'idPembayaran',
        'user_id',
        'nominal_refund',
        'alasan_refund',
        'bukti_pengajuan',
        'status_refund',
        'catatan_admin',
        'nama_bank',
        'nomor_rekening',
        'nama_pemilik_rekening',
        'bukti_pengaduan',
        'bukti_refund',
        'waktu_disetujui',
        'waktu_refund',
    ];

    protected $casts = [
        'nominal_refund' => 'decimal:2',
        'waktu_disetujui' => 'datetime',
        'waktu_refund' => 'datetime',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(
            Pembayaran::class,
            'idPembayaran',
            'idPembayaran'
        );
    }

    public function user()
    {
        return $this->belongsTo(
            User::class,
            'user_id',
            'id'
        );
    }
}