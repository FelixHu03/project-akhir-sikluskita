<?php

namespace App\Models;

use Database\Factories\CompanyRequestFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class CompanyRequest extends Model
{
    /** @use HasFactory<CompanyRequestFactory> */
    use HasFactory;

    protected $fillable = [
        'reference', 'user_id', 'company_name', 'contact_name', 'contact_email', 'contact_phone',
        'contract_period', 'service_address', 'estimated_volume_kg', 'pickups_per_week', 'waste_types',
        'notes', 'status', 'current_offer_id', 'accepted_offer_id', 'payment_id', 'accepted_at', 'rejection_reason',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'estimated_volume_kg' => 'decimal:2', 'pickups_per_week' => 'integer', 'accepted_at' => 'datetime',
            'user_id' => 'integer', 'current_offer_id' => 'integer', 'accepted_offer_id' => 'integer', 'payment_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (CompanyRequest $record): void {
            if ($record->isDirty([
                'reference', 'user_id', 'company_name', 'contact_name', 'contact_email', 'contact_phone',
                'contract_period', 'service_address', 'estimated_volume_kg', 'pickups_per_week', 'waste_types', 'notes',
            ])) {
                throw new LogicException('Identitas dan kebutuhan pengajuan yang sudah dikirim tidak boleh ditimpa.');
            }
        });
        static::deleting(function (): never {
            throw new LogicException('Pengajuan perusahaan harus dipertahankan untuk audit.');
        });
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<CompanyOffer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(CompanyOffer::class)->orderByDesc('version');
    }

    /** @return BelongsTo<CompanyOffer, $this> */
    public function currentOffer(): BelongsTo
    {
        return $this->belongsTo(CompanyOffer::class, 'current_offer_id');
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** @return HasMany<CompanyActivity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(CompanyActivity::class)->orderByDesc('id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'submitted' => 'Menunggu penawaran',
            'quoted' => 'Penawaran tersedia',
            'accepted' => $this->payment?->status === 'approved' ? 'Pembayaran terverifikasi' : 'Disetujui — lanjut pembayaran',
            'rejected' => 'Pengajuan ditolak',
            default => $this->status,
        };
    }
}
