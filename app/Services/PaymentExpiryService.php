<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Penawaran;
use App\Models\Pengiriman;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentExpiryService
{
    /**
     * Reconcile an expired local invoice against Midtrans before expiring it.
     * Returns: not_due, paid, expired, or unavailable.
     */
    public function expireIfDue(Pembayaran $payment): string
    {
        $paidStatuses = ['Sudah Dibayar', 'Lunas', 'Dana Diterima', 'Dana Dicairkan'];
        if (in_array($payment->StatusPembayaran, $paidStatuses, true)) {
            return 'paid';
        }

        if (!$payment->WaktuMulaiPembayaran || !$payment->WaktuKedaluarsa || $payment->WaktuKedaluarsa->isFuture()) {
            return 'not_due';
        }

        $status = null;
        if ($payment->snap_token || $payment->transaction_id) {
            try {
                \Midtrans\Config::$serverKey = config('midtrans.server_key');
                \Midtrans\Config::$isProduction = config('midtrans.is_production');
                $status = \Midtrans\Transaction::status($payment->no_pesanan);
                if (!$this->validResponse($status, $payment)) {
                    return 'unavailable';
                }

                if ($this->isPaid($status)) {
                    $this->markPaid($payment->idPembayaran, $status);
                    return 'paid';
                }

                // Ask Midtrans to close a still-pending transaction, then verify the result.
                if (strtolower((string) ($status->transaction_status ?? '')) === 'pending') {
                    try {
                        \Midtrans\Transaction::expire($payment->no_pesanan);
                    } catch (\Throwable $e) {
                        // A concurrent settlement or already-closed transaction is resolved by the status check below.
                    }

                    $status = \Midtrans\Transaction::status($payment->no_pesanan);
                    if (!$this->validResponse($status, $payment)) {
                        return 'unavailable';
                    }
                    if ($this->isPaid($status)) {
                        $this->markPaid($payment->idPembayaran, $status);
                        return 'paid';
                    }
                }

                $gatewayStatus = strtolower((string) ($status->transaction_status ?? ''));
                if (!in_array($gatewayStatus, ['expire', 'cancel', 'deny'], true)) {
                    return 'unavailable';
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal memverifikasi tagihan kedaluwarsa ke Midtrans.', [
                    'idPembayaran' => $payment->idPembayaran,
                    'message' => $e->getMessage(),
                ]);
                return 'unavailable';
            }
        } elseif (in_array(strtolower((string) $payment->transaction_status), ['settlement', 'capture'], true)) {
            // A locally recorded success without a verifiable Midtrans session must never be expired.
            return 'unavailable';
        }

        return $this->markExpired($payment->idPembayaran, $status) ? 'expired' : 'not_due';
    }

    private function validResponse(object $status, Pembayaran $payment): bool
    {
        return ($status->order_id ?? null) === $payment->no_pesanan
            && (string) ($status->status_code ?? '') === '200'
            && (float) ($status->gross_amount ?? 0) === (float) $payment->TotalBayar;
    }

    private function isPaid(object $status): bool
    {
        $transactionStatus = strtolower((string) ($status->transaction_status ?? ''));
        return $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && strtolower((string) ($status->fraud_status ?? '')) === 'accept');
    }

    private function markPaid(int $id, object $status): void
    {
        DB::transaction(function () use ($id, $status) {
            $payment = Pembayaran::whereKey($id)->lockForUpdate()->firstOrFail();
            $payment->update([
                'StatusPembayaran' => 'Sudah Dibayar',
                'WaktuBayar' => $payment->WaktuBayar ?? now(),
                'transaction_id' => $status->transaction_id ?? $payment->transaction_id,
                'payment_type' => $status->payment_type ?? $payment->payment_type,
                'transaction_status' => $status->transaction_status,
            ]);

            $shipping = Pengiriman::where('idTawar', $payment->idTawar)->lockForUpdate()->first();
            if (!$shipping) {
                Pengiriman::create(['idTawar' => $payment->idTawar, 'StatusPesanan' => 'Diproses']);
            } elseif (in_array($shipping->StatusPesanan, ['Menunggu Pembayaran', 'Menunggu Diproses'], true)) {
                $shipping->update(['StatusPesanan' => 'Diproses']);
            }
        });
    }

    private function markExpired(int $id, ?object $status): bool
    {
        return DB::transaction(function () use ($id, $status) {
            $payment = Pembayaran::whereKey($id)->lockForUpdate()->first();
            if (!$payment
                || !in_array($payment->StatusPembayaran, ['Belum Bayar', 'Belum Dibayar'], true)
                || !$payment->WaktuMulaiPembayaran
                || !$payment->WaktuKedaluarsa
                || $payment->WaktuKedaluarsa->isFuture()
                || in_array(strtolower((string) $payment->transaction_status), ['settlement', 'capture'], true)) {
                return false;
            }

            $changes = ['StatusPembayaran' => 'Kedaluwarsa'];
            if ($status) {
                $changes['transaction_status'] = $status->transaction_status ?? $payment->transaction_status;
            }
            $payment->update($changes);

            Penawaran::where('idTawar', $payment->idTawar)
                ->where('Status', 'Setuju')
                ->update(['Status' => 'Hangus']);

            return true;
        });
    }
}
