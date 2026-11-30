<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActivateSubscription
{
    public function handle(Payment $payment): Subscription
    {
        return DB::transaction(function () use ($payment): Subscription {
            $record = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($record->kind === 'product' || $record->status !== 'approved') {
                throw ValidationException::withMessages(['payment' => 'Langganan hanya dapat diaktifkan dari pembayaran yang sudah terverifikasi.']);
            }
            User::query()->lockForUpdate()->findOrFail($record->user_id);
            $existing = Subscription::query()->where('payment_id', $record->id)->first();
            if ($existing !== null) {
                return $existing;
            }
            $lastEnd = Subscription::query()->where('user_id', $record->user_id)
                ->whereNull('cancelled_at')->whereNull('suspended_at')->max('ends_at');
            $start = $lastEnd !== null && Carbon::parse($lastEnd)->isFuture() ? Carbon::parse($lastEnd) : now();

            return Subscription::create([
                'user_id' => $record->user_id, 'payment_id' => $record->id,
                'plan' => $record->plan, 'service_name' => $record->service_name,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMonthsNoOverflow($record->duration_months ?: 1),
            ]);
        });
    }
}
