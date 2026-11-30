<?php

namespace App\Http\Controllers;

use App\Actions\MidtransGateway;
use App\Actions\SyncMidtransPayment;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MidtransController extends Controller
{
    public function token(Request $request, Payment $payment, MidtransGateway $gateway): JsonResponse|RedirectResponse
    {
        Gate::authorize('payWithMidtrans', $payment);
        $token = DB::transaction(function () use ($payment, $gateway): string {
            $record = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            Gate::authorize('payWithMidtrans', $record);
            $gateway->assertEnvironment($record);
            if (filled($record->snap_token)) {
                return $record->snap_token;
            }
            $token = $gateway->createToken($record);
            $record->update(['snap_token' => $token]);

            return $token;
        });
        if (! $request->expectsJson()) {
            return redirect()->away($gateway->checkoutUrl($token));
        }

        return response()->json(['token' => $token])->header('Cache-Control', 'private, no-store');
    }

    public function sync(Request $request, Payment $payment, SyncMidtransPayment $sync): JsonResponse|RedirectResponse
    {
        Gate::authorize('view', $payment);
        abort_unless($payment->provider === 'midtrans', 422);
        $record = $sync->handle($payment);
        $message = $record->statusLabel().'. Status diperiksa langsung ke server Midtrans.';

        return $request->expectsJson()
            ? response()->json(['message' => $message, 'status' => $record->status])->header('Cache-Control', 'no-store')
            : to_route('payments.show', $payment)->with('success', $message);
    }

    public function webhook(Request $request, SyncMidtransPayment $sync): JsonResponse
    {
        abort_unless(filled(config('midtrans.server_key')), 503, 'Midtrans belum dikonfigurasi.');
        $validated = $request->validate([
            'order_id' => ['required', 'string', 'max:50'],
            'status_code' => ['required', 'string', 'max:10'],
            'gross_amount' => ['required', 'string', 'max:30'],
            'signature_key' => ['required', 'string', 'regex:/^[a-f0-9]{128}$/D'],
        ]);
        $expected = hash('sha512', $validated['order_id'].$validated['status_code'].$validated['gross_amount'].config('midtrans.server_key'));
        abort_unless(hash_equals($expected, $validated['signature_key']), 403, 'Signature Midtrans tidak valid.');
        $payment = Payment::query()->where('reference', $validated['order_id'])->where('provider', 'midtrans')->firstOrFail();
        $sync->handle($payment, requireTransaction: true);

        return response()->json(['received' => true]);
    }
}
