<?php

namespace App\Actions;

use App\Models\CompanyOffer;
use App\Models\CompanyRequest;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class IssueCompanyOffer
{
    public function __construct(private MidtransGateway $gateway, private RecordCompanyActivity $audit) {}

    /** @param array{expected_offer_id: int|string|null, service_name: string, amount: int|string, provider: string, terms: string} $data */
    public function handle(User $actor, CompanyRequest $companyRequest, array $data): CompanyOffer
    {
        return DB::transaction(function () use ($actor, $companyRequest, $data): CompanyOffer {
            $record = CompanyRequest::query()->lockForUpdate()->findOrFail($companyRequest->id);
            $admin = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($admin)->authorize('quote', $record);
            if (! in_array($record->status, ['submitted', 'quoted'], true) || $record->payment_id !== null) {
                throw ValidationException::withMessages(['status' => 'Pengajuan sudah ditutup atau ditagihkan. Riwayat tidak boleh ditimpa.']);
            }
            if (($record->current_offer_id ?? null) !== ($data['expected_offer_id'] === null ? null : (int) $data['expected_offer_id'])) {
                throw ValidationException::withMessages(['offer' => 'Penawaran sudah direvisi admin lain. Muat ulang sebelum membuat versi baru.']);
            }
            $instructions = $data['provider'] === 'manual' ? PaymentSetting::instructions() : [];
            if (($data['provider'] === 'manual' && $instructions === []) || ($data['provider'] === 'midtrans' && ! $this->gateway->available())) {
                throw ValidationException::withMessages(['provider' => 'Metode pembayaran belum dikonfigurasi.']);
            }
            $offer = CompanyOffer::create([
                'company_request_id' => $record->id, 'company_name' => $record->company_name,
                'version' => ($record->offers()->max('version') ?? 0) + 1,
                'service_name' => $data['service_name'], 'amount' => $data['amount'],
                'duration_months' => $record->contract_period === 'annual' ? 12 : 1,
                'provider' => $data['provider'], 'instructions' => $instructions,
                'midtrans_environment' => $data['provider'] === 'midtrans' ? $this->gateway->environment() : null,
                'terms' => $data['terms'], 'created_by' => $admin->id,
                'created_by_name' => $admin->name, 'created_by_email' => $admin->email, 'created_by_role' => $admin->role,
            ]);
            $record->update(['status' => 'quoted', 'current_offer_id' => $offer->id]);
            $this->audit->handle($admin, $record->user, 'offer_issued', $record, $offer, details: [
                'version' => $offer->version, 'amount' => $offer->amount, 'duration_months' => $offer->duration_months,
                'provider' => $offer->provider, 'service_name' => $offer->service_name,
            ]);

            return $offer;
        });
    }
}
