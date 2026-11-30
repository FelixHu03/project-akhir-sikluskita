<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ActivateSubscription;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage', Subscription::class);
        $filters = $request->validate(['status' => ['nullable', 'in:active,scheduled,expired,cancelled,suspended']]);
        $query = Subscription::query()->with(['user', 'payment']);
        $status = $filters['status'] ?? null;
        if ($status === 'cancelled') {
            $query->whereNotNull('cancelled_at');
        } elseif ($status !== null) {
            $query->whereNull('cancelled_at');
            if ($status === 'suspended') {
                $query->whereNotNull('suspended_at');
            } else {
                $query->whereNull('suspended_at');
                match ($status) {
                    'active' => $query->where('starts_at', '<=', now())->where('ends_at', '>', now()),
                    'scheduled' => $query->where('starts_at', '>', now()),
                    'expired' => $query->where('ends_at', '<=', now()),
                };
            }
        }

        return response()->view('admin.subscriptions.index', [
            'subscriptions' => $query->latest('id')->paginate(10)->withQueryString(),
            'unactivatedPayments' => Payment::query()->with('user')->where('status', 'approved')
                ->where('kind', 'subscription')
                ->whereDoesntHave('subscription')->latest('id')->limit(20)->get(),
        ])->header('Cache-Control', 'no-store');
    }

    public function activate(Request $request, Payment $payment, ActivateSubscription $activate): JsonResponse|RedirectResponse
    {
        Gate::authorize('manage', Subscription::class);
        $activate->handle($payment);

        return $this->respond($request, 'Langganan diaktifkan dari tagihan lunas. Pemanggilan ulang tidak menggandakan masa layanan.');
    }

    public function cancel(Request $request, Subscription $subscription): JsonResponse|RedirectResponse
    {
        Gate::authorize('cancel', $subscription);
        $validated = $request->validate(['cancellation_reason' => ['required', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $subscription, $validated): void {
            $record = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            Gate::authorize('cancel', $record);
            if ($record->cancelled_at !== null) {
                throw ValidationException::withMessages(['subscription' => 'Langganan sudah dibatalkan.']);
            }
            $record->update([
                'cancelled_at' => now(), 'cancelled_by' => $request->user()->id,
                'cancellation_reason' => $validated['cancellation_reason'],
            ]);
        });

        return $this->respond($request, 'Layanan dibatalkan. Riwayat tetap disimpan; tindakan ini tidak melakukan refund dana.');
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson() ? response()->json(['message' => $message])
            : to_route('admin.subscriptions.index')->with('success', $message);
    }
}
