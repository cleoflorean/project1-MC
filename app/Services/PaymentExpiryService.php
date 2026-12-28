<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Penawaran;
use App\Models\Pengiriman;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentExpiryService
{
    public function __construct(
        private readonly MidtransPaymentGateway $midtrans,
        private readonly NotifikasiService $notifikasi,
    ) {
    }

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

        if ($payment->StatusPembayaran === 'Kedaluwarsa') {
            $this->syncExpiredRelations($payment->idTawar);
            return 'expired';
        }

        if (!$payment->WaktuKedaluarsa || $payment->WaktuKedaluarsa->isFuture()) {
            return 'not_due';
        }

        $status = null;
        if ($payment->snap_token || $payment->transaction_id) {
            try {
                $status = $this->midtrans->getTransactionStatus($payment->no_pesanan);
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
                        $this->midtrans->expireTransaction($payment->no_pesanan);
                    } catch (\Throwable $e) {
                        // A concurrent settlement or already-closed transaction is resolved by the status check below.
                    }

                    $status = $this->midtrans->getTransactionStatus($payment->no_pesanan);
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
                // Midtrans returns 404 when Snap token was generated but buyer never selected a payment method.
                if ($this->isTransactionNotFound($e)) {
                    $status = null;
                } else {
                    Log::warning('Gagal memverifikasi tagihan kedaluwarsa ke Midtrans.', [
                        'idPembayaran' => $payment->idPembayaran,
                        'message' => $e->getMessage(),
                    ]);
                    return 'unavailable';
                }
            }
        } elseif (in_array(strtolower((string) $payment->transaction_status), ['settlement', 'capture'], true)) {
            // A locally recorded success without a verifiable Midtrans session must never be expired.
            return 'unavailable';
        }

        return $this->markExpired($payment->idPembayaran, $status) ? 'expired' : 'not_due';
    }

    /**
     * Sinkronisasi semua tagihan kedaluwarsa milik petani tertentu.
     */
    public function expireDueForPetani(int $petaniId): int
    {
        return $this->expireDueByQuery(
            Pembayaran::query()->whereHas('penawaran', fn ($q) => $q->where('idPetani', $petaniId))
        );
    }

    /**
     * Sinkronisasi semua tagihan kedaluwarsa milik pembeli tertentu.
     */
    public function expireDueForPembeli(int $pembeliId): int
    {
        return $this->expireDueByQuery(
            Pembayaran::query()->whereHas('penawaran.permintaan', fn ($q) => $q->where('user_id', $pembeliId))
        );
    }

    /**
     * Sinkronisasi semua tagihan kedaluwarsa secara global (dipakai command scheduler).
     */
    public function expireAllDue(): array
    {
        $this->syncAlreadyExpiredRelations();

        $payments = Pembayaran::query()
            ->whereIn('StatusPembayaran', ['Belum Bayar', 'Belum Dibayar'])
            ->whereNotNull('WaktuKedaluarsa')
            ->where('WaktuKedaluarsa', '<=', now())
            ->orderBy('idPembayaran')
            ->get();

        $expired = 0;
        $unavailable = 0;

        foreach ($payments as $payment) {
            $result = $this->expireIfDue($payment);
            if ($result === 'expired') {
                $expired++;
            } elseif ($result === 'unavailable') {
                $unavailable++;
            }
        }

        return ['expired' => $expired, 'unavailable' => $unavailable];
    }

    private function expireDueByQuery(Builder $baseQuery): int
    {
        // Pastikan data lama yang sudah Kedaluwarsa tetapi pengirimannya belum Dibatalkan ikut tersinkronisasi.
        $alreadyExpiredIds = (clone $baseQuery)
            ->where('StatusPembayaran', 'Kedaluwarsa')
            ->pluck('idTawar');

        foreach ($alreadyExpiredIds as $idTawar) {
            $this->syncExpiredRelations((int) $idTawar);
        }

        $duePayments = (clone $baseQuery)
            ->whereIn('StatusPembayaran', ['Belum Bayar', 'Belum Dibayar'])
            ->whereNotNull('WaktuKedaluarsa')
            ->where('WaktuKedaluarsa', '<=', now())
            ->orderBy('idPembayaran')
            ->get();

        $expired = 0;
        foreach ($duePayments as $payment) {
            if ($this->expireIfDue($payment) === 'expired') {
                $expired++;
            }
        }

        return $expired;
    }

    private function syncAlreadyExpiredRelations(): void
    {
        $expiredTawarIds = Pembayaran::query()
            ->where('StatusPembayaran', 'Kedaluwarsa')
            ->pluck('idTawar');

        if ($expiredTawarIds->isEmpty()) {
            return;
        }

        Penawaran::whereIn('idTawar', $expiredTawarIds)
            ->where('Status', 'Setuju')
            ->update(['Status' => 'Hangus']);

        Pengiriman::whereIn('idTawar', $expiredTawarIds)
            ->whereIn('StatusPesanan', ['Menunggu Pembayaran', 'Menunggu Diproses'])
            ->update(['StatusPesanan' => 'Dibatalkan']);
    }

    private function syncExpiredRelations(int $idTawar): void
    {
        Penawaran::where('idTawar', $idTawar)
            ->where('Status', 'Setuju')
            ->update(['Status' => 'Hangus']);

        Pengiriman::where('idTawar', $idTawar)
            ->whereIn('StatusPesanan', ['Menunggu Pembayaran', 'Menunggu Diproses'])
            ->update(['StatusPesanan' => 'Dibatalkan']);
    }

    private function isTransactionNotFound(\Throwable $e): bool
    {
        if ((int) $e->getCode() === 404) {
            return true;
        }

        $message = strtolower($e->getMessage());
        return str_contains($message, 'http status code: 404')
            || str_contains($message, "transaction doesn't exist");
    }

    private function validResponse(object $status, Pembayaran $payment): bool
    {
        $validCodes = ['200', '201', '202', '407'];

        return ($status->order_id ?? null) === $payment->no_pesanan
            && in_array((string) ($status->status_code ?? ''), $validCodes, true)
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
        $newlyPaid = false;

        DB::transaction(function () use ($id, $status, &$newlyPaid) {
            $payment = Pembayaran::whereKey($id)->lockForUpdate()->firstOrFail();
            $wasPaid = in_array($payment->StatusPembayaran, ['Sudah Dibayar', 'Lunas', 'Dana Diterima', 'Dana Dicairkan'], true);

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

            $newlyPaid = !$wasPaid;
        });

        if ($newlyPaid) {
            try {
                if ($fresh = Pembayaran::find($id)) {
                    $this->notifikasi->pembayaranDiselesaikan($fresh);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi pembayaran selesai saat sinkronisasi.', [
                    'idPembayaran' => $id,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    private function markExpired(int $id, ?object $status): bool
    {
        $expired = DB::transaction(function () use ($id, $status) {
            $payment = Pembayaran::whereKey($id)->lockForUpdate()->first();
            if (!$payment
                || !in_array($payment->StatusPembayaran, ['Belum Bayar', 'Belum Dibayar'], true)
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

            Pengiriman::where('idTawar', $payment->idTawar)
                ->whereIn('StatusPesanan', ['Menunggu Pembayaran', 'Menunggu Diproses'])
                ->update(['StatusPesanan' => 'Dibatalkan']);

            return true;
        });

        if ($expired) {
            try {
                if ($fresh = Pembayaran::find($id)) {
                    $this->notifikasi->pembayaranKedaluwarsa($fresh);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi pembatalan pembayaran kedaluwarsa.', [
                    'idPembayaran' => $id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $expired;
    }
}
