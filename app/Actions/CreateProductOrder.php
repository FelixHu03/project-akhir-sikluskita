<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOrder;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateProductOrder
{
    public function __construct(private MidtransGateway $gateway) {}

    /** @param array{request_key: string, unit: string, quantity: int|string, expected_price: int|string, expected_unit: string, recipient_name: string, recipient_phone: string, recipient_address: string} $data */
    public function handle(User $actor, Product $product, array $data): Payment
    {
        return DB::transaction(function () use ($actor, $product, $data): Payment {
            $buyer = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($buyer)->authorize('create', ProductOrder::class);
            $existing = Payment::query()->where('request_key', $data['request_key'])->first();
            if ($existing !== null) {
                if ($existing->user_id !== $buyer->id || $existing->kind !== 'product' || $existing->productOrder?->product_id !== $product->id) {
                    throw ValidationException::withMessages(['request_key' => 'Kunci checkout tidak valid. Muat ulang halaman.']);
                }

                return $existing;
            }
            if (! $this->gateway->available()) {
                throw ValidationException::withMessages(['payment' => 'Midtrans belum tersedia. Silakan hubungi admin.']);
            }
            $record = Product::query()->lockForUpdate()->findOrFail($product->id);
            $unitPrice = $record->purchasePrices()[$data['unit']] ?? null;
            $quantity = (int) $data['quantity'];
            if (! $record->is_active || $unitPrice === null) {
                throw ValidationException::withMessages(['product' => 'Produk atau satuan ini belum tersedia untuk dibeli.']);
            }
            if ($record->price !== (int) $data['expected_price'] || $record->unit !== $data['expected_unit']) {
                throw ValidationException::withMessages(['price' => 'Harga berubah. Muat ulang dan periksa harga terbaru sebelum checkout.']);
            }
            $pieces = $quantity * ($data['unit'] === 'lusin' ? 12 : 1);
            $total = $unitPrice * $quantity;
            if ($quantity < 1 || $quantity > 10000 || $record->availableStock() < $pieces) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah pesanan melebihi stok tersedia.']);
            }
            if ($total < 1000 || $total > 1000000000) {
                throw ValidationException::withMessages(['quantity' => 'Total belanja harus antara Rp1.000 dan Rp1.000.000.000.']);
            }
            $payment = Payment::create([
                'request_key' => $data['request_key'], 'reference' => 'SK-'.Str::ulid(),
                'kind' => 'product', 'user_id' => $buyer->id,
                'service_name' => mb_substr('Produk: '.$record->name, 0, 255),
                'amount' => $total, 'provider' => 'midtrans', 'midtrans_environment' => $this->gateway->environment(),
                'instructions' => [], 'status' => 'unpaid', 'duration_months' => 0,
            ]);
            ProductOrder::create([
                'payment_id' => $payment->id, 'product_id' => $record->id, 'user_id' => $buyer->id,
                'product_name' => $record->name, 'buyer_name' => $buyer->name, 'buyer_email' => $buyer->email,
                'company_name' => $buyer->account_type === 'business' ? $buyer->company_name : null,
                'recipient_name' => $data['recipient_name'], 'recipient_phone' => $data['recipient_phone'],
                'recipient_address' => $data['recipient_address'],
                'unit' => $data['unit'], 'quantity' => $quantity, 'pieces' => $pieces,
                'unit_price' => $unitPrice, 'total' => $total, 'inventory_status' => 'reserved',
                'expires_at' => now()->addMinutes(30),
            ]);
            $record->update(['reserved_stock' => $record->reserved_stock + $pieces, 'stock_version' => $record->stock_version + 1]);

            return $payment;
        }, attempts: 3);
    }
}
