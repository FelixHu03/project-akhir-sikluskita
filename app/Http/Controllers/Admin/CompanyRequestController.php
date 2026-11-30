<?php

namespace App\Http\Controllers\Admin;

use App\Actions\IssueCompanyOffer;
use App\Actions\RecordCompanyActivity;
use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyOfferRequest;
use App\Models\CompanyRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class CompanyRequestController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage', CompanyRequest::class);
        $filters = $request->validate(['status' => ['nullable', 'in:submitted,quoted,accepted,rejected']]);

        return response()->view('company-requests.index', [
            'companyRequests' => CompanyRequest::query()->with(['currentOffer', 'payment'])
                ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
                ->latest('id')->paginate(10)->withQueryString(),
            'isAdmin' => true,
        ])->header('Cache-Control', 'no-store');
    }

    public function show(CompanyRequest $companyRequest): Response
    {
        Gate::authorize('manage', CompanyRequest::class);

        return response()->view('company-requests.show', [
            'companyRequest' => $companyRequest->load(['offers', 'activities', 'payment']),
            'isAdmin' => true,
        ])->header('Cache-Control', 'no-store');
    }

    public function offer(CompanyOfferRequest $request, CompanyRequest $companyRequest, IssueCompanyOffer $issue): JsonResponse|RedirectResponse
    {
        $issue->handle($request->user(), $companyRequest, $request->validated());

        return $this->respond($request, $companyRequest, 'Penawaran baru diterbitkan. Versi dan nama admin disimpan untuk audit.');
    }

    public function reject(Request $request, CompanyRequest $companyRequest, RecordCompanyActivity $audit): JsonResponse|RedirectResponse
    {
        Gate::authorize('quote', $companyRequest);
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:2000'],
            'expected_offer_id' => ['present', 'nullable', 'integer'],
        ]);
        DB::transaction(function () use ($request, $companyRequest, $validated, $audit): void {
            $record = CompanyRequest::query()->lockForUpdate()->findOrFail($companyRequest->id);
            $admin = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            Gate::forUser($admin)->authorize('quote', $record);
            $expected = $validated['expected_offer_id'] === null ? null : (int) $validated['expected_offer_id'];
            if (! in_array($record->status, ['submitted', 'quoted'], true) || $record->payment_id !== null || $record->current_offer_id !== $expected) {
                throw ValidationException::withMessages(['status' => 'Pengajuan telah berubah atau ditutup. Muat ulang sebelum melanjutkan.']);
            }
            $record->update(['status' => 'rejected', 'rejection_reason' => $validated['rejection_reason']]);
            $audit->handle($admin, $record->user, 'request_rejected', $record, details: ['reason' => $validated['rejection_reason']]);
        });

        return $this->respond($request, $companyRequest, 'Pengajuan ditolak. Alasan dan identitas admin tercatat.');
    }

    private function respond(Request $request, CompanyRequest $record, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson() ? response()->json(['message' => $message])
            : to_route('admin.company-requests.show', $record)->with('success', $message);
    }
}
