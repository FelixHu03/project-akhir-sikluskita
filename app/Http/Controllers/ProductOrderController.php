<?php

namespace App\Http\Controllers;

use App\Actions\CreateProductOrder;
use App\Actions\MidtransGateway;
use App\Actions\UpdateProductInventory;
use App\Http\Requests\StoreProductOrderRequest;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductOrderController extends Controller
{
    public function checkout(Request $request, Product $product, MidtransGateway $gateway): Response
    {
        Gate::authorize('viewAny', ProductOrder::class);
        abort_unless($product->is_active, 404);

        return response()->view('product-orders.checkout', [
            'product' => $product, 'prices' => $product->purchasePrices(),
            'requestKey' => (string) Str::uuid(), 'midtransAvailable' => $gateway->available(),
        ])->header('Cache-Control', 'no-store');
    }

    public function store(StoreProductOrderRequest $request, Product $product, CreateProductOrder $checkout): RedirectResponse
    {
        $payment = $checkout->handle($request->user(), $product, $request->validated());

        return to_route('payments.show', ['payment' => $payment, 'pay' => 1]);
    }

    public function cancel(Request $request, ProductOrder $productOrder, UpdateProductInventory $inventory): RedirectResponse
    {
        abort_unless($productOrder->user_id === $request->user()->id, 403);
        DB::transaction(function () use ($productOrder, $inventory): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($productOrder->payment_id);
            if ($payment->kind !== 'product' || $payment->status !== 'unpaid' || $payment->snap_token !== null || $payment->gateway_transaction_id !== null) {
                throw ValidationException::withMessages(['payment' => 'Pembayaran sudah dimulai. Periksa status Midtrans; stok hanya dilepas setelah status akhir terkonfirmasi.']);
            }
            $payment->update(['status' => 'cancelled']);
            $inventory->handle($payment);
        });

        return to_route('payments.show', $productOrder->payment_id)->with('success', 'Pesanan dibatalkan dan stok dilepas.');
    }
}
