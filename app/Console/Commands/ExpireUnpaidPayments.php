<?php

namespace App\Console\Commands;

use App\Models\Pembayaran;
use App\Services\PaymentExpiryService;
use Illuminate\Console\Command;

class ExpireUnpaidPayments extends Command
{
    protected $signature = 'payments:expire-unpaid';

    protected $description = 'Memverifikasi dan mengubah tagihan yang melewati batas pembayaran menjadi kedaluwarsa';

    public function handle(PaymentExpiryService $expiryService): int
    {
        $payments = Pembayaran::query()
            ->whereIn('StatusPembayaran', ['Belum Bayar', 'Belum Dibayar'])
            ->whereNotNull('WaktuMulaiPembayaran')
            ->whereNotNull('WaktuKedaluarsa')
            ->where('WaktuKedaluarsa', '<=', now())
            ->orderBy('idPembayaran')
            ->get();

        $expired = 0;
        $unavailable = 0;

        foreach ($payments as $payment) {
            $result = $expiryService->expireIfDue($payment);
            if ($result === 'expired') {
                $expired++;
            } elseif ($result === 'unavailable') {
                $unavailable++;
            }
        }

        $this->info("Tagihan kedaluwarsa: {$expired}. Menunggu verifikasi Midtrans: {$unavailable}.");

        return self::SUCCESS;
    }
}
