<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected $fillable = [
        'name', 'category', 'image', 'price', 'unit', 'description', 'detail',
        'sort_order', 'featured_position', 'is_active', 'stock', 'reserved_stock', 'stock_version',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price' => 'integer', 'sort_order' => 'integer', 'featured_position' => 'integer', 'is_active' => 'boolean',
            'stock' => 'integer', 'reserved_stock' => 'integer', 'stock_version' => 'integer',
        ];
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeCatalogOrder(Builder $query): Builder
    {
        return $query->orderByRaw('CASE WHEN featured_position IS NULL THEN 1 ELSE 0 END')
            ->orderBy('featured_position')->orderBy('sort_order')->orderBy('id');
    }

    public function imageUrl(): string
    {
        return str_starts_with($this->image, 'assets/image/')
            ? asset($this->image)
            : Storage::disk('public')->url($this->image);
    }

    public function availableStock(): int
    {
        return max(0, $this->stock - $this->reserved_stock);
    }

    /** @return array<string, int> Prices in rupiah for each purchasable unit. */
    public function purchasePrices(): array
    {
        if ($this->price === null || $this->price < 1) {
            return [];
        }

        return match ($this->unit) {
            'pcs' => ['pcs' => $this->price, 'lusin' => $this->price * 12],
            'lusin' => ['lusin' => $this->price],
            default => [],
        };
    }

    /** @return HasMany<ProductOrder, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(ProductOrder::class);
    }
}
