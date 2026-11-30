<?php

namespace App\View\Components;

use App\Models\Announcement;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class Announcements extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        public string $page = 'home',
    ) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        $announcements = Announcement::query()
            ->where('is_active', true)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->whereIn('page', ['all', $this->page])
            ->orderByDesc('published_at')
            ->get();

        return view('components.announcements', [
            'announcements' => $announcements,
            'page' => $this->page,
        ]);
    }
}
