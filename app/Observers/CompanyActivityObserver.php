<?php

namespace App\Observers;

use App\Events\CompanyRequestUpdated;
use App\Models\CompanyActivity;
use Illuminate\Support\Facades\DB;

class CompanyActivityObserver
{
    public function created(CompanyActivity $activity): void
    {
        $userId = $activity->company_user_id;
        DB::afterCommit(function () use ($userId): void {
            rescue(fn () => CompanyRequestUpdated::dispatch($userId));
        });
    }
}
