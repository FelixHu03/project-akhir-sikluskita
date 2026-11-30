<?php

namespace App\Observers;

use App\Events\CompanyRequestUpdated;
use App\Models\CompanyRequest;
use Illuminate\Support\Facades\DB;

class CompanyRequestObserver
{
    public function saved(CompanyRequest $companyRequest): void
    {
        $userId = $companyRequest->user_id;
        DB::afterCommit(function () use ($userId): void {
            rescue(fn () => CompanyRequestUpdated::dispatch($userId));
        });
    }
}
