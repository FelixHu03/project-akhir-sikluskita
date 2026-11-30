<?php

namespace App\Actions;

use App\Models\CompanyRequest;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AcceptCompanyOffer
{
    public function __construct(private MidtransGateway $gateway, private RecordCompanyActivity $audit) {}

    public function handle(User $actor, CompanyRequest $companyRequest, int $offerId): Payment
    {
        return DB::transaction(function () use ($actor, $companyRequest, $offerId): Payment {
            $record = CompanyRequest::query()->lockForUpdate()->findOrFail($companyRequest->id);
            $company = User::query()->lockForUpdate()->findOrFail($actor->id);
            Gate::forUser($company)->authorize('accept', $record);
            if ($record->status === 'accepted' && $record->accepted_offer_id === $offerId && $record->payment_id !== null) {
                return $record->payment;
            }
            if ($record->status !== 'quoted' || $record->current_offer_id !== $offerId || $record->payment_id !== null) {
                throw ValidationException::withMessages(['offer' => 'Penawaran sudah berubah atau pengajuan ditutup. Baca penawaran terbaru sebelum menyetujui.']);
            }
            $offer = $record->offers()->findOrFail($offerId);
            if ($offer->provider === 'midtrans' && (! $this->gateway->available() || $offer->midtrans_environment !== $this->gateway->environment())) {
                throw ValidationException::withMessages(['provider' => 'Konfigurasi Midtrans berubah. Minta admin memperbarui penawaran sebelum menyetujui.']);
            }
            $payment = Payment::create([
                'reference' => 'SK-'.Str::ulid(), 'user_id' => $company->id,
                'created_by' => $offer->created_by, 'created_by_name' => $offer->created_by_name,
                'created_by_email' => $offer->created_by_email, 'created_by_role' => $offer->created_by_role,
                'company_name' => $record->company_name,
                'service_name' => $offer->service_name, 'amount' => $offer->amount,
                'duration_months' => $offer->duration_months, 'provider' => $offer->provider,
                'instructions' => $offer->instructions, 'midtrans_environment' => $offer->midtrans_environment,
                'notes' => $offer->terms, 'status' => 'unpaid',
            ]);
            $record->update([
                'status' => 'accepted', 'accepted_offer_id' => $offer->id,
                'accepted_at' => now(), 'payment_id' => $payment->id,
            ]);
            $this->audit->handle($company, $company, 'offer_accepted', $record, $offer, $payment, [
                'amount' => $payment->amount, 'version' => $offer->version, 'issued_by_admin_id' => $offer->created_by,
                'issued_by_admin_name' => $offer->created_by_name,
            ]);

            return $payment;
        });
    }
}
