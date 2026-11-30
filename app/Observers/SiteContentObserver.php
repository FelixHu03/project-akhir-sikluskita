<?php

namespace App\Observers;

use App\Events\SiteContentUpdated;
use App\Models\Announcement;
use App\Models\AutoSlider;
use App\Models\Product;
use App\Models\Sponsor;
use Illuminate\Support\Facades\DB;

class SiteContentObserver
{
    public function saved(Announcement|AutoSlider|Sponsor|Product $content): void
    {
        $this->broadcastChange($content);
    }

    public function deleted(Announcement|AutoSlider|Sponsor|Product $content): void
    {
        $this->broadcastChange($content);
    }

    private function broadcastChange(Announcement|AutoSlider|Sponsor|Product $content): void
    {
        $resource = match (true) {
            $content instanceof Announcement => 'announcements',
            $content instanceof AutoSlider => 'sliders',
            $content instanceof Product => 'products',
            default => 'sponsors',
        };

        DB::afterCommit(function () use ($resource): void {
            rescue(fn () => SiteContentUpdated::dispatch($resource));
        });
    }
}
