<?php

namespace App\Http\Controllers;

use App\Actions\AcceptCompanyOffer;
use App\Actions\RecordCompanyActivity;
use App\Http\Requests\StoreCompanyRequest;
use App\Models\CompanyRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class CompanyRequestController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', CompanyRequest::class);

        return response()->view('company-requests.index', [
            'companyRequests' => $request->user()->companyRequests()->with(['currentOffer', 'payment'])->latest('id')->paginate(10),
            'isAdmin' => false,
        ])->header('Cache-Control', 'no-store');
    }

    public function create(Request $request): Response
    {
        Gate::authorize('viewAny', CompanyRequest::class);

        return response()->view('company-requests.create', [
            'period' => $request->query('period') === 'annual' ? 'annual' : 'monthly',
        ])->header('Cache-Control', 'no-store');
    }

    public function store(StoreCompanyRequest $request, RecordCompanyActivity $audit): RedirectResponse
    {
        $record = DB::transaction(function () use ($request, $audit): CompanyRequest {
            $company = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            Gate::forUser($company)->authorize('create', CompanyRequest::class);
            $record = CompanyRequest::create([
                ...$request->validated(), 'reference' => 'CQ-'.Str::ulid(),
                'user_id' => $company->id, 'company_name' => $company->company_name,
                'contact_name' => $company->name, 'contact_email' => $company->email,
                'contact_phone' => $company->phone, 'status' => 'submitted',
            ]);
            $audit->handle($company, $company, 'request_submitted', $record, details: $request->validated());

            return $record;
        });

        return to_route('company-requests.show', $record)->with('success', 'Pengajuan terkirim. Admin akan memberikan penawaran sesuai kebutuhan perusahaan.');
    }

    public function show(Request $request, CompanyRequest $companyRequest): Response
    {
        Gate::authorize('view', $companyRequest);

        return response()->view('company-requests.show', [
            'companyRequest' => $companyRequest->load(['offers', 'activities', 'payment']),
            'isAdmin' => $request->user()->can('manage', CompanyRequest::class),
        ])->header('Cache-Control', 'no-store');
    }

    public function accept(Request $request, CompanyRequest $companyRequest, AcceptCompanyOffer $accept): RedirectResponse
    {
        Gate::authorize('accept', $companyRequest);
        $validated = $request->validate(['offer_id' => ['required', 'integer'], 'agree' => ['accepted']]);
        $payment = $accept->handle($request->user(), $companyRequest, (int) $validated['offer_id']);

        return to_route('payments.show', ['payment' => $payment, ...($payment->provider === 'midtrans' ? ['pay' => 1] : [])]);
    }
}
