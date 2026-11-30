<?php

namespace App\Http\Controllers;

use App\Actions\MidtransGateway;
use App\Models\Payment;
use App\Models\PaymentSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class SubscriptionController extends Controller
{
    public function checkout(Request $request, string $plan, MidtransGateway $gateway): Response
    {
        $selected = config('payments.plans.'.$plan);
        abort_unless(is_array($selected), 404);

        return response()->view('subscriptions.checkout', [
            'planKey' => $plan, 'plan' => $selected,
            'canPurchase' => $request->user()->can('create', Payment::class),
            'midtransAvailable' => $gateway->available(),
            'manualAvailable' => PaymentSetting::instructions() !== [],
        ])->header('Cache-Control', 'no-store');
    }

    public function index(Request $request): Response
    {
        return response()->view('subscriptions.index', [
            'subscriptions' => $request->user()->subscriptions()->with('payment')->latest('id')->paginate(10),
        ])->header('Cache-Control', 'no-store');
    }
}
