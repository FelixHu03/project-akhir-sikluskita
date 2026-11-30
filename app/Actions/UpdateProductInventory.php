<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOrder;
use Illuminate\Support\Facades\DB;
use LogicException;

class UpdateProductInventory
{
    public function handle(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $record = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($record->kind !== 'product') {
                return;
            }
            $order = ProductOrder::query()->where('payment_id', $record->id)->lockForUpdate()->firstOrFail();
            $product = Product::query()->lockForUpdate()->findOrFail($order->product_id);
            if ($record->status === 'approved') {
                if ($order->inventory_status === 'committed') {
                    return;
                }
                $wasReserved = $order->inventory_status === 'reserved';
                $available = $wasReserved ? $product->stock : $product->availableStock();
                if ($available < $order->pieces) {
                    $order->update(['inventory_status' => 'review']);

                    return;
                }
                if ($wasReserved && $product->reserved_stock < $order->pieces) {
                    throw new LogicException('Reservasi stok tidak konsisten. Periksa pembukuan stok.');
                }
                $product->update([
                    'stock' => $product->stock - $order->pieces,
                    'reserved_stock' => $product->reserved_stock - ($wasReserved ? $order->pieces : 0),
                    'stock_version' => $product->stock_version + 1,
                ]);
                $order->update(['inventory_status' => 'committed']);
            } elseif (in_array($record->status, ['failed', 'expired', 'cancelled', 'refunded', 'disputed'], true) && $order->inventory_status === 'reserved') {
                if ($product->reserved_stock < $order->pieces) {
                    throw new LogicException('Reservasi stok tidak konsisten. Periksa pembukuan stok.');
                }
                $product->update([
                    'reserved_stock' => $product->reserved_stock - $order->pieces,
                    'stock_version' => $product->stock_version + 1,
                ]);
                $order->update(['inventory_status' => 'released']);
            } elseif (in_array($record->status, ['refunded', 'disputed'], true) && $order->inventory_status === 'review') {
                $order->update(['inventory_status' => 'released']);
            }
        });
    }
}
