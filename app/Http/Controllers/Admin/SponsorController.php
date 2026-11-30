<?php

namespace App\Http\Controllers\Admin;

use App\Actions\StoreWebpImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\SponsorRequest;
use App\Models\Sponsor;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SponsorController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Sponsor::class);

        return view('admin.sponsors.index', [
            'sponsors' => Sponsor::query()->orderBy('sort_order')->orderBy('id')->paginate(10),
        ]);
    }

    public function store(SponsorRequest $request, StoreWebpImage $storeImage): JsonResponse|RedirectResponse
    {
        $path = $storeImage->handle($request->file('image'), 'sponsors', 800);
        try {
            Sponsor::create([...Arr::except($request->validated(), 'image'), 'logo' => $path]);
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return $this->respond($request, 'Sponsor berhasil ditambahkan. Logo disimpan sebagai WebP.');
    }

    public function update(SponsorRequest $request, Sponsor $sponsor, StoreWebpImage $storeImage): JsonResponse|RedirectResponse
    {
        $attributes = Arr::except($request->validated(), 'image');
        $oldPath = $sponsor->logo;
        $newPath = $request->hasFile('image') ? $storeImage->handle($request->file('image'), 'sponsors', 800) : null;
        if ($newPath !== null) {
            $attributes['logo'] = $newPath;
        }
        try {
            $sponsor->update($attributes);
        } catch (Throwable $exception) {
            if ($newPath !== null) {
                Storage::disk('public')->delete($newPath);
            }
            throw $exception;
        }
        if ($newPath !== null) {
            rescue(fn () => Storage::disk('public')->delete($oldPath));
        }

        return $this->respond($request, 'Sponsor berhasil diperbarui.');
    }

    public function destroy(Request $request, Sponsor $sponsor): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $sponsor);
        $path = $sponsor->logo;
        $sponsor->delete();
        rescue(fn () => Storage::disk('public')->delete($path));

        return $this->respond($request, 'Sponsor berhasil dihapus.');
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message])
            : to_route('admin.sponsors.index')->with('success', $message);
    }
}
