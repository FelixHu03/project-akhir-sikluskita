<?php

namespace App\Models;

use Database\Factories\CompanyActivityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CompanyActivity extends Model
{
    /** @use HasFactory<CompanyActivityFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'company_user_id', 'company_name', 'actor_id', 'actor_name', 'actor_email', 'actor_role',
        'action', 'company_request_id', 'company_offer_id', 'payment_id', 'details',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Log aktivitas tidak boleh diubah.');
        });
        static::deleting(function (): never {
            throw new LogicException('Log aktivitas tidak boleh dihapus.');
        });
    }

    /** @return BelongsTo<CompanyRequest, $this> */
    public function companyRequest(): BelongsTo
    {
        return $this->belongsTo(CompanyRequest::class);
    }

    /** @return BelongsTo<Payment, $this> */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'request_submitted' => 'Pengajuan dikirim',
            'offer_issued' => 'Penawaran diterbitkan / direvisi',
            'offer_accepted' => 'Penawaran disetujui dan tagihan dibuat',
            'request_rejected' => 'Pengajuan ditolak',
            'invoice_created' => 'Tagihan langsung dibuat admin',
            'payment_approved' => 'Pembayaran manual disetujui admin',
            'payment_rejected' => 'Bukti pembayaran ditolak admin',
            default => $this->action,
        };
    }
}
