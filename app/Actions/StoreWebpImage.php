<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\ImageManager;
use RuntimeException;
use Throwable;

class StoreWebpImage
{
    public function handle(UploadedFile $file, string $directory, int $maxDimension = 1920): string
    {
        try {
            $image = ImageManager::gd()->read($file->getRealPath())
                ->scaleDown(width: $maxDimension, height: $maxDimension)->toWebp(quality: 80);
        } catch (Throwable $exception) {
            report($exception);
            throw ValidationException::withMessages(['image' => 'Gambar tidak dapat diproses. Gunakan gambar raster yang valid.']);
        }

        $path = $directory.'/'.Str::uuid().'.webp';
        if (! Storage::disk('public')->put($path, (string) $image)) {
            throw new RuntimeException('Gambar tidak dapat disimpan.');
        }

        return $path;
    }
}
