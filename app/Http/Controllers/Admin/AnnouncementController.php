<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AnnouncementController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Announcement::class);

        return view('admin.announcements.index', [
            'announcements' => Announcement::query()->latest('id')->paginate(10),
        ]);
    }

    public function store(AnnouncementRequest $request): JsonResponse|RedirectResponse
    {
        Announcement::create($this->attributes($request));

        return $this->respond($request, 'Pengumuman berhasil dibuat.');
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        $announcement->update($this->attributes($request));

        return $this->respond($request, 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $announcement->delete();

        return $this->respond($request, 'Pengumuman berhasil dihapus.');
    }

    /**
     * @return array{title: string, content: string, page: string, is_active: bool, published_at: mixed}
     */
    private function attributes(AnnouncementRequest $request): array
    {
        $attributes = $request->validated();
        $attributes['is_active'] = $request->boolean('is_active');
        $attributes['published_at'] = $attributes['published_at'] ?? ($attributes['is_active'] ? now() : null);

        return $attributes;
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message]);
        }

        return to_route('admin.announcements.index')->with('success', $message);
    }
}
