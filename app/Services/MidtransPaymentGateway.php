<?php

namespace App\Services;

use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransPaymentGateway
{
    /**
     * Mengatur konfigurasi Midtrans.
     */
    private function configure(): void
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = config('midtrans.is_sanitized');
        Config::$is3ds = config('midtrans.is_3ds');
    }

    /**
     * Membuat Snap Token untuk transaksi pembayaran.
     */
    public function createSnapToken(array $params): string
    {
        $this->configure();

        return Snap::getSnapToken($params);
    }

    /**
     * Memeriksa status transaksi melalui Midtrans.
     */
    public function getTransactionStatus(string $orderId): object
    {
        $this->configure();

        return Transaction::status($orderId);
    }

    /**
     * Menutup (expire) transaksi yang masih pending di Midtrans.
     */
    public function expireTransaction(string $orderId): object
    {
        $this->configure();

        return Transaction::expire($orderId);
    }
}
