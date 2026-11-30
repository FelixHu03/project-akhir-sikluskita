<?php

namespace App\Models;

use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'payment_id', 'plan', 'service_name', 'starts_at', 'ends_at',
        'cancelled_at', 'cancelled_by', 'cancellation_reason', 'suspended_at', 'suspension_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime', 'suspended_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function status(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'cancelled',
            $this->suspended_at !== null => 'suspended',
            $this->ends_at->lessThanOrEqualTo(now()) => 'expired',
            $this->starts_at->isFuture() => 'scheduled',
            default => 'active',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status()) {
            'active' => 'Aktif',
            'scheduled' => 'Terjadwal',
            'expired' => 'Berakhir',
            'cancelled' => 'Dibatalkan',
            'suspended' => 'Ditangguhkan',
        };
    }
}
