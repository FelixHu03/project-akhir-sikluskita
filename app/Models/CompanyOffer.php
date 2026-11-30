<?php

namespace App\Models;

use Database\Factories\CompanyOfferFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class CompanyOffer extends Model
{
    /** @use HasFactory<CompanyOfferFactory> */
    use HasFactory;

    protected $fillable = [
        'company_request_id', 'version', 'company_name', 'service_name', 'amount', 'duration_months',
        'provider', 'midtrans_environment', 'instructions', 'terms',
        'created_by', 'created_by_name', 'created_by_email', 'created_by_role',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount' => 'integer', 'version' => 'integer', 'duration_months' => 'integer', 'instructions' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Penawaran tidak boleh ditimpa. Buat versi penawaran baru.');
        });
        static::deleting(function (): never {
            throw new LogicException('Riwayat penawaran tidak boleh dihapus.');
        });
    }

    /** @return BelongsTo<CompanyRequest, $this> */
    public function companyRequest(): BelongsTo
    {
        return $this->belongsTo(CompanyRequest::class);
    }
}
