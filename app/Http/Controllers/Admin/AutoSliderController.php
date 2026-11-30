<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StoreSliderImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\AutoSliderRequest;
use App\Models\AutoSlider;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AutoSliderController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', AutoSlider::class);

        return view('admin.auto-sliders.index', [
            'autoSliders' => AutoSlider::query()->orderBy('sort_order')->orderBy('id')->paginate(10),
        ]);
    }

    public function store(AutoSliderRequest $request, StoreSliderImage $storeImage): JsonResponse|RedirectResponse
    {
        $path = $storeImage->handle($request->file('image'));

        try {
            AutoSlider::create([
                ...Arr::except($request->validated(), 'image'),
                'image' => $path,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);

            throw $exception;
        }

        return $this->respond($request, 'Slider berhasil dibuat. Gambar disimpan sebagai WebP.');
    }

    public function update(AutoSliderRequest $request, AutoSlider $autoSlider, StoreSliderImage $storeImage): JsonResponse|RedirectResponse
    {
        $attributes = Arr::except($request->validated(), 'image');
        $oldPath = $autoSlider->image;
        $newPath = $request->hasFile('image') ? $storeImage->handle($request->file('image')) : null;

        if ($newPath !== null) {
            $attributes['image'] = $newPath;
        }

        try {
            $autoSlider->update($attributes);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath !== null) {
            rescue(fn () => Storage::disk('public')->delete($oldPath));
        }

        return $this->respond($request, 'Slider berhasil diperbarui.');
    }

    public function destroy(Request $request, AutoSlider $autoSlider): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $autoSlider);
        $path = $autoSlider->image;
        $autoSlider->delete();
        rescue(fn () => Storage::disk('public')->delete($path));

        return $this->respond($request, 'Slider berhasil dihapus.');
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return to_route('admin.auto-sliders.index')->with('success', $message);
    }
}
