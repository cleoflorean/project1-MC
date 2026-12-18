<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pencairan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PencairanService
{
    public function buatCatatanSimulasi(Pembayaran $pembayaran): void
    {
        DB::transaction(function () use ($pembayaran) {

            $pembayaran = Pembayaran::with([
                'penawaran.petani.rekening',
                'pengiriman.kurir.rekening',
                'komplains',
            ])
            ->where('idPembayaran', $pembayaran->idPembayaran)
            ->lockForUpdate()
            ->firstOrFail();

            // Pastikan pembayaran benar-benar berhasil
            $statusPembayaran = strtolower(
                trim($pembayaran->StatusPembayaran ?? '')
            );

            $statusMidtrans = strtolower(
                trim($pembayaran->transaction_status ?? '')
            );

            $sudahDibayar =
                in_array($statusPembayaran, [
                    'sudah dibayar',
                    'lunas',
                    'dana diterima',
                ]) ||
                in_array($statusMidtrans, [
                    'settlement',
                    'capture',
                ]);

            if (!$sudahDibayar) {
                throw new RuntimeException(
                    'Pembayaran belum terverifikasi.'
                );
            }

            // Pastikan tidak ada komplain aktif
            $adaKomplain = $pembayaran->komplains->contains(
                fn ($komplain) => in_array(
                    $komplain->status,
                    ['Menunggu', 'Diproses']
                )
            );

            if ($adaKomplain) {
                throw new RuntimeException(
                    'Pencairan ditunda karena terdapat komplain aktif.'
                );
            }

            if ($pembayaran->refunds()->whereIn('status_refund', ['Disetujui', 'Diproses', 'Berhasil'])->exists()) {
                throw new RuntimeException('Pencairan ditahan karena refund telah disetujui atau diproses.');
            }

            $petani = $pembayaran->penawaran?->petani;
            $kurir = $pembayaran->pengiriman?->kurir;

            if (!$petani || !$kurir) {
                throw new RuntimeException(
                    'Data petani atau kurir belum lengkap.'
                );
            }

            if (
                $pembayaran->TotalHargaBarang <= 0 ||
                $pembayaran->BiayaKurir <= 0
            ) {
                throw new RuntimeException(
                    'Nominal pencairan tidak valid.'
                );
            }

            // Siapkan dua penerima
            $penerima = [
                [
                    'user' => $petani,
                    'jenis' => 'Petani',
                    'nominal' => $pembayaran->TotalHargaBarang,
                ],
                [
                    'user' => $kurir,
                    'jenis' => 'Kurir',
                    'nominal' => $pembayaran->BiayaKurir,
                ],
            ];

            foreach ($penerima as $item) {

                $rekening = $item['user']->rekening;

                $dataRekeningLengkap = $rekening
                    && $rekening->NamaBank
                    && $rekening->NoRekening
                    && $rekening->AtasNama;

                Pencairan::firstOrCreate(
                    [
                        'idPembayaran' => $pembayaran->idPembayaran,
                        'jenis_penerima' => $item['jenis'],
                    ],
                    [
                        'user_id' => $item['user']->id,
                        'nominal' => $item['nominal'],

                        'nama_bank' => $rekening?->NamaBank,
                        'nomor_rekening' => $rekening?->NoRekening,
                        'nama_pemilik_rekening' => $rekening?->AtasNama,

                        'status_pencairan' => $dataRekeningLengkap
                            ? 'Menunggu Integrasi Iris'
                            : 'Menunggu Data Rekening',
                    ]
                );
            }
        });
    }
}
