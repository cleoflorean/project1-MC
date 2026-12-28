<?php

namespace App\Console\Commands;

use App\Services\PaymentExpiryService;
use Illuminate\Console\Command;

class ExpireUnpaidPayments extends Command
{
    protected $signature = 'payments:expire-unpaid';

    protected $description = 'Memverifikasi dan mengubah tagihan yang melewati batas pembayaran menjadi kedaluwarsa';

    public function handle(PaymentExpiryService $expiryService): int
    {
        $result = $expiryService->expireAllDue();

        $this->info("Tagihan kedaluwarsa: {$result['expired']}. Menunggu verifikasi Midtrans: {$result['unavailable']}.");

        return self::SUCCESS;
    }
}
