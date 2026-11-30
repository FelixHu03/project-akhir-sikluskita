<?php

namespace App\Models;

use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected $fillable = [
        'reference', 'request_key', 'user_id', 'created_by', 'plan', 'service_name',
        'amount', 'status', 'instructions', 'notes', 'approved_at',
        'provider', 'duration_months', 'midtrans_environment', 'snap_token',
        'gateway_status', 'gateway_transaction_id', 'gateway_payment_type',
        'created_by_name', 'created_by_email', 'created_by_role', 'company_name',
        'kind',
    ];

    protected $hidden = ['snap_token'];

    protected static function booted(): void
    {
        static::updating(function (Payment $payment): void {
            if (($payment->getOriginal('created_by') !== null || $payment->getOriginal('company_name') !== null || $payment->getOriginal('kind') === 'product')
                && $payment->isDirty([
                    'reference', 'user_id', 'created_by', 'created_by_name', 'created_by_email', 'created_by_role',
                    'company_name', 'service_name', 'amount', 'duration_months', 'provider', 'instructions', 'notes', 'midtrans_environment', 'kind',
                ])) {
                throw new LogicException('Identitas dan rincian tagihan yang sudah diterbitkan tidak boleh ditimpa. Buat tagihan baru untuk kesepakatan baru.');
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'duration_months' => 'integer', 'instructions' => 'array', 'approved_at' => 'datetime', 'snap_token' => 'encrypted'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PaymentSubmission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(PaymentSubmission::class)->orderByDesc('id');
    }

    /** @return HasOne<PaymentSubmission, $this> */
    public function latestSubmission(): HasOne
    {
        return $this->hasOne(PaymentSubmission::class)->latestOfMany();
    }

    /** @return HasOne<Subscription, $this> */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /** @return HasOne<CompanyRequest, $this> */
    public function companyRequest(): HasOne
    {
        return $this->hasOne(CompanyRequest::class);
    }

    /** @return HasOne<ProductOrder, $this> */
    public function productOrder(): HasOne
    {
        return $this->hasOne(ProductOrder::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'unpaid' => 'Belum dibayar',
            'pending' => 'Menunggu verifikasi',
            'approved' => 'Pembayaran disetujui',
            'rejected' => 'Bukti ditolak',
            'failed' => 'Pembayaran gagal',
            'expired' => 'Pembayaran kedaluwarsa',
            'cancelled' => 'Pembayaran dibatalkan',
            'refunded' => 'Dana dikembalikan',
            'disputed' => 'Pembayaran perlu ditinjau',
            default => $this->status,
        };
    }
}
