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
use Illuminate\Support\Facades\Storage;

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
        $attributes = $this->attributes($request);

        // Upload gambar (optional)
        if ($request->hasFile('image')) {
            $attributes['image'] = $request->file('image')
                ->store('announcements/images', 'public');
        }

        // Upload video (optional)
        if ($request->hasFile('video')) {
            $attributes['video'] = $request->file('video')
                ->store('announcements/videos', 'public');
        }

        Announcement::create($attributes);

        return $this->respond($request, 'Pengumuman berhasil dibuat.');
    }

    public function update(
        AnnouncementRequest $request,
        Announcement $announcement
    ): JsonResponse|RedirectResponse {
        $attributes = $this->attributes($request);

        // Pertahankan gambar dan video lama
        unset($attributes['image'], $attributes['video']);

        $oldImage = $announcement->image;
        $oldVideo = $announcement->video;

        // Upload gambar baru (optional)
        if ($request->hasFile('image')) {
            $attributes['image'] = $request->file('image')
                ->store('announcements/images', 'public');
        }

        // Upload video baru (optional)
        if ($request->hasFile('video')) {
            $attributes['video'] = $request->file('video')
                ->store('announcements/videos', 'public');
        }

        // Update data pengumuman
        $announcement->update($attributes);

        // Hapus gambar lama setelah update berhasil
        if ($request->hasFile('image') && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        // Hapus video lama setelah update berhasil
        if ($request->hasFile('video') && $oldVideo) {
            Storage::disk('public')->delete($oldVideo);
        }

        return $this->respond($request, 'Pengumuman berhasil diperbarui.');
    }
    public function destroy(Request $request, Announcement $announcement): JsonResponse|RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $announcement->delete();

        // Hapus file media agar tidak menumpuk di storage
        Storage::disk('public')->delete(array_filter([$announcement->image, $announcement->video]));

        return $this->respond($request, 'Pengumuman berhasil dihapus.');
    }

    /**
     * @return array{title: string, content: string, page: string, is_active: bool, published_at: mixed}
     */
    private function attributes(AnnouncementRequest $request): array
    {
        $attributes = $request->validated();
        // Pengumuman hanya tampil di halaman Home
        $attributes['page'] = 'home';

        // Simpan hanya ID video YouTube; field kosong berarti link dihapus
        if (array_key_exists('youtube_url', $attributes)) {
            $attributes['youtube_video_id'] = Announcement::youtubeIdFrom($attributes['youtube_url']);
            unset($attributes['youtube_url']);
        }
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
