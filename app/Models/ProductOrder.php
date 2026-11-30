<?php

namespace App\Models;

use Database\Factories\ProductOrderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ProductOrder extends Model
{
    /** @use HasFactory<ProductOrderFactory> */
    use HasFactory;

    protected $fillable = [
        'payment_id', 'product_id', 'user_id', 'product_name', 'buyer_name', 'buyer_email', 'company_name',
        'recipient_name', 'recipient_phone', 'recipient_address', 'unit', 'quantity', 'pieces',
        'unit_price', 'total', 'inventory_status', 'expires_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer', 'pieces' => 'integer', 'unit_price' => 'integer', 'total' => 'integer',
            'expires_at' => 'datetime', 'payment_id' => 'integer', 'product_id' => 'integer', 'user_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (ProductOrder $order): void {
            if ($order->isDirty([
                'payment_id', 'product_id', 'user_id', 'product_name', 'buyer_name', 'buyer_email', 'company_name',
                'recipient_name', 'recipient_phone', 'recipient_address', 'unit', 'quantity', 'pieces',
                'unit_price', 'total', 'expires_at',
            ])) {
                throw new LogicException('Rincian pesanan yang sudah ditagihkan tidak boleh ditimpa.');
            }
        });
        static::deleting(function (): never {
            throw new LogicException('Riwayat pesanan tidak boleh dihapus.');
        });
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryLabel(): string
    {
        return match ($this->inventory_status) {
            'reserved' => 'Stok ditahan menunggu pembayaran',
            'committed' => 'Stok tercatat terjual',
            'released' => 'Stok sudah dilepas',
            'review' => 'Pembayaran masuk — stok perlu diperiksa admin',
            default => $this->inventory_status,
        };
    }
}
