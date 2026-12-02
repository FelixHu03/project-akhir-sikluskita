<?php

namespace App\View\Components;

use App\Models\Announcement;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Announcements extends Component
{
    public const PER_PAGE = 10;

    /**
     * Get the view / contents that represent the component.
     * Pengumuman hanya ditampilkan di halaman Home.
     */
    public function render(): View|Closure|string
    {
        $announcements = Announcement::query()
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'announcement_page')
            // Tautan tetap mengarah ke Home walaupun dirender lewat endpoint fragment realtime
            ->withPath(url('/'))
            ->fragment('announcements');

        return view('components.announcements', [
            'announcements' => $announcements,
        ]);
    }
}
