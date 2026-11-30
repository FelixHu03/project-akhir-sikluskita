<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;

class StoreSliderImage
{
    public function __construct(private StoreWebpImage $storeImage) {}

    public function handle(UploadedFile $file): string
    {
        return $this->storeImage->handle($file, 'auto-sliders');
    }
}
