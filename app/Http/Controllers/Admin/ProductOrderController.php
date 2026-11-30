<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\ProductOrder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ProductOrderController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request): Response
    {
        Gate::authorize('manage', ProductOrder::class);
        $filters = $request->validate([
            'status' => ['nullable', 'in:unpaid,pending,approved,failed,expired,cancelled,refunded,disputed'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $query = ProductOrder::query()->with('payment');
        if (filled($filters['status'] ?? null)) {
            $query->whereHas('payment', fn (Builder $query): Builder => $query->where('status', $filters['status']));
        }
        if (filled($filters['search'] ?? null)) {
            $query->where(function (Builder $query) use ($filters): void {
                $term = '%'.$filters['search'].'%';
                $query->where('product_name', 'like', $term)->orWhere('buyer_name', 'like', $term)
                    ->orWhere('buyer_email', 'like', $term)->orWhereHas('payment', fn (Builder $query): Builder => $query->where('reference', 'like', $term));
            });
        }
        $totals = Payment::query()->where('kind', 'product')->selectRaw('status, COUNT(*) as count, SUM(amount) as total')->groupBy('status')->get()->keyBy('status');

        return response()->view('admin.product-orders.index', [
            'orders' => $query->latest('id')->paginate(15)->withQueryString(), 'totals' => $totals,
        ])->header('Cache-Control', 'no-store');
    }
}
