<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SyncMidtransPayment
{
    public function __construct(private MidtransGateway $gateway, private ActivateSubscription $activateSubscription, private UpdateProductInventory $inventory) {}

    public function handle(Payment $payment, bool $requireTransaction = false): Payment
    {
        return DB::transaction(function () use ($payment, $requireTransaction): Payment {
            $record = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            abort_unless($record->provider === 'midtrans', 422);
            $data = $this->gateway->status($record);
            if ($data === null) {
                abort_if($requireTransaction, 503, 'Transaksi belum ditemukan di Midtrans. Notifikasi perlu dicoba ulang.');
                if ($record->kind === 'product' && in_array($record->status, ['unpaid', 'pending'], true)
                    && $record->productOrder?->expires_at->copy()->addMinute()->isPast()) {
                    $record->update(['status' => 'expired']);
                    $this->inventory->handle($record);
                }

                return $record;
            }
            $amount = (string) ($data['gross_amount'] ?? '');
            if (($data['order_id'] ?? null) !== $record->reference
                || ! preg_match('/^\d+(?:\.0{1,2})?$/D', $amount)
                || (ltrim(explode('.', $amount)[0], '0') ?: '0') !== (string) $record->amount
                || ($data['currency'] ?? 'IDR') !== 'IDR') {
                throw ValidationException::withMessages(['midtrans' => 'Nominal, mata uang, atau referensi Midtrans tidak cocok. Pembayaran belum disetujui.']);
            }
            $transactionId = $data['transaction_id'] ?? null;
            if (! is_string($transactionId) || strlen($transactionId) > 100 || $transactionId === ''
                || ($record->gateway_transaction_id !== null && $record->gateway_transaction_id !== $transactionId)) {
                throw ValidationException::withMessages(['midtrans' => 'Identitas transaksi Midtrans tidak cocok.']);
            }
            if (! is_string($data['transaction_status'] ?? null)) {
                throw ValidationException::withMessages(['midtrans' => 'Status Midtrans tidak valid.']);
            }
            $gatewayStatus = strtolower($data['transaction_status']);
            $fraud = $data['fraud_status'] ?? null;
            $status = match ($gatewayStatus) {
                'settlement' => $fraud === null || $fraud === 'accept' ? 'approved' : 'pending',
                'capture' => $fraud === 'accept' ? 'approved' : 'pending',
                'pending', 'authorize' => 'pending',
                'deny', 'failure' => 'failed',
                'cancel' => 'cancelled',
                'expire' => 'expired',
                'refund', 'partial_refund' => 'refunded',
                'chargeback', 'partial_chargeback' => 'disputed',
                default => null,
            };
            if ($status === null) {
                throw ValidationException::withMessages(['midtrans' => 'Status Midtrans belum dikenali. Pembayaran perlu diperiksa.']);
            }
            if (in_array($record->status, ['refunded', 'disputed'], true) && ! in_array($status, ['refunded', 'disputed'], true)) {
                return $record;
            }
            if ($record->status === 'approved' && ! in_array($status, ['approved', 'refunded', 'disputed'], true)) {
                return $record;
            }
            if (in_array($record->status, ['failed', 'expired', 'cancelled'], true) && $status === 'pending') {
                return $record;
            }
            $paymentType = $data['payment_type'] ?? null;
            $record->fill([
                'status' => $status, 'gateway_status' => $gatewayStatus,
                'gateway_transaction_id' => $transactionId,
                'gateway_payment_type' => is_string($paymentType) ? mb_substr($paymentType, 0, 50) : null,
                'approved_at' => $status === 'approved' ? ($record->approved_at ?? now()) : $record->approved_at,
            ]);
            if ($record->isDirty()) {
                $record->save();
            }
            if ($record->kind === 'product') {
                $this->inventory->handle($record);
            } elseif ($status === 'approved') {
                $this->activateSubscription->handle($record);
            } elseif (in_array($status, ['refunded', 'disputed'], true)) {
                $subscription = Subscription::query()->where('payment_id', $record->id)->first();
                if ($subscription !== null && $subscription->suspended_at === null) {
                    $subscription->update(['suspended_at' => now(), 'suspension_reason' => 'Midtrans: '.$gatewayStatus]);
                }
            }

            return $record;
        });
    }
}
