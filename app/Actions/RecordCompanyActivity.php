<?php

namespace App\Actions;

use App\Models\CompanyActivity;
use App\Models\CompanyOffer;
use App\Models\CompanyRequest;
use App\Models\Payment;
use App\Models\User;

class RecordCompanyActivity
{
    /** @param array<string, mixed> $details */
    public function handle(
        User $actor, User $company, string $action, ?CompanyRequest $companyRequest = null,
        ?CompanyOffer $offer = null, ?Payment $payment = null, array $details = [],
    ): CompanyActivity {
        return CompanyActivity::create([
            'company_user_id' => $company->id,
            'company_name' => $companyRequest?->company_name ?? $payment?->company_name ?? $company->company_name,
            'actor_id' => $actor->id, 'actor_name' => $actor->name,
            'actor_email' => $actor->email, 'actor_role' => $actor->role,
            'action' => $action, 'company_request_id' => $companyRequest?->id,
            'company_offer_id' => $offer?->id, 'payment_id' => $payment?->id, 'details' => $details,
        ]);
    }
}
