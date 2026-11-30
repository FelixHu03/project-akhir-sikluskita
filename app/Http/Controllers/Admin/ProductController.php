<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StoreWebpImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Product::class);

        return view('admin.products.index', [
            'products' => Product::query()->catalogOrder()->paginate(10),
            'featuredProducts' => Product::query()->where('is_active', true)->whereNotNull('featured_position')->catalogOrder()->get(),
        ]);
    }

    public function store(ProductRequest $request, StoreWebpImage $storeImage): JsonResponse|RedirectResponse
    {
        $path = $storeImage->handle($request->file('image'), 'products', 1600);
        try {
            $this->saveProduct(new Product, [...Arr::except($request->validated(), 'image'), 'image' => $path]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return $this->respond($request, 'Produk berhasil ditambahkan dan gambar disimpan sebagai WebP.');
    }

    public function update(ProductRequest $request, Product $product, StoreWebpImage $storeImage): JsonResponse|RedirectResponse
    {
        $attributes = Arr::except($request->validated(), 'image');
        $oldPath = $product->image;
        $newPath = $request->hasFile('image') ? $storeImage->handle($request->file('image'), 'products', 1600) : null;
        if ($newPath !== null) {
            $attributes['image'] = $newPath;
        }
        try {
            $this->saveProduct($product, $attributes);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }
        if ($newPath !== null) {
            $this->removeImage($oldPath);
        }

        return $this->respond($request, 'Produk dan urutan tampil berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $product);
        $path = $product->image;
        DB::transaction(function () use ($product): void {
            $record = Product::query()->lockForUpdate()->findOrFail($product->id);
            if ($record->orders()->exists()) {
                throw ValidationException::withMessages(['product' => 'Produk memiliki riwayat pesanan. Nonaktifkan produk, bukan menghapus riwayatnya.']);
            }
            $record->delete();
        });
        $this->removeImage($path);

        return $this->respond($request, 'Produk berhasil dihapus.');
    }

    /** @param array<string, mixed> $attributes */
    private function saveProduct(Product $product, array $attributes): void
    {
        DB::transaction(function () use ($product, $attributes): void {
            $record = $product->exists ? Product::query()->lockForUpdate()->findOrFail($product->id) : $product;
            Gate::authorize($record->exists ? 'update' : 'create', $record->exists ? $record : Product::class);
            if ($record->exists && (int) $attributes['stock_version'] !== $record->stock_version) {
                throw ValidationException::withMessages(['stock' => 'Stok berubah sejak form dibuka. Tutup form dan muat ulang sebelum menyimpan.']);
            }
            if ((int) $attributes['stock'] < $record->reserved_stock) {
                throw ValidationException::withMessages(['stock' => 'Stok fisik tidak boleh lebih kecil dari stok yang sedang ditahan untuk checkout.']);
            }
            $attributes['stock_version'] = $record->exists
                ? $record->stock_version + ((int) $attributes['stock'] !== $record->stock ? 1 : 0)
                : 0;
            $attributes['featured_position'] = (bool) $attributes['is_active'] ? ($attributes['featured_position'] ?? null) : null;
            if ($attributes['featured_position'] !== null) {
                $previous = Product::query()->where('featured_position', $attributes['featured_position'])
                    ->when($record->exists, fn ($query) => $query->whereKeyNot($record->id))
                    ->lockForUpdate()->first();
                $previous?->update(['featured_position' => null]);
            }
            $record->fill($attributes)->save();
        }, attempts: 3);
    }

    private function removeImage(string $path): void
    {
        if (str_starts_with($path, 'products/')) {
            rescue(fn () => Storage::disk('public')->delete($path));
        }
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson() ? response()->json(['message' => $message])
            : to_route('admin.products.index')->with('success', $message);
    }
}
