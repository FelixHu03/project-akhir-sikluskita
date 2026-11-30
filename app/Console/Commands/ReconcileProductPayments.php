<?php

namespace App\Console\Commands;

use App\Actions\SyncMidtransPayment;
use App\Models\Payment;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

#[Signature('products:reconcile-payments')]
#[Description('Periksa pembayaran produk dan lepaskan reservasi yang telah berakhir')]
class ReconcileProductPayments extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(SyncMidtransPayment $sync): int
    {
        $failed = false;
        Payment::query()->where('kind', 'product')->where('provider', 'midtrans')
            ->whereIn('status', ['unpaid', 'pending'])
            ->whereHas('productOrder', fn (Builder $query): Builder => $query->where('inventory_status', 'reserved'))
            ->eachById(function (Payment $payment) use ($sync, &$failed): void {
                try {
                    $sync->handle($payment);
                } catch (Throwable $exception) {
                    $failed = true;
                    report($exception);
                    $this->warn('Pemeriksaan '.$payment->reference.' gagal; stok tetap ditahan.');
                }
            }, 100);

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
