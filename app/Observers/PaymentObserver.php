<?php

namespace App\Observers;

use App\Events\CompanyRequestUpdated;
use App\Events\PaymentUpdated;
use App\Models\CompanyRequest;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentObserver
{
    public function saved(Payment $payment): void
    {
        $userId = $payment->user_id;
        $paymentId = $payment->id;
        DB::afterCommit(function () use ($userId, $paymentId): void {
            rescue(fn () => PaymentUpdated::dispatch($userId));
            rescue(function () use ($userId, $paymentId): void {
                if (CompanyRequest::query()->where('payment_id', $paymentId)->exists()) {
                    CompanyRequestUpdated::dispatch($userId);
                }
            });
        });
    }
}
