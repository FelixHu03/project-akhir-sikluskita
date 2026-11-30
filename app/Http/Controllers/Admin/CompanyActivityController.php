<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyActivity;
use App\Models\CompanyRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class CompanyActivityController extends Controller
{
    public function __invoke(Request $request): Response
    {
        Gate::authorize('audit', CompanyRequest::class);
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:255']]);
        $query = CompanyActivity::query()->with(['companyRequest', 'payment']);
        if (filled($filters['search'] ?? null)) {
            $query->where(function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where('company_name', 'like', $term)->orWhere('actor_name', 'like', $term)->orWhere('actor_email', 'like', $term);
            });
        }

        return response()->view('admin.company-activities.index', [
            'activities' => $query->latest('id')->paginate(20)->withQueryString(),
        ])->header('Cache-Control', 'no-store');
    }
}
