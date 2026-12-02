<?php

namespace App\Http\Requests;

use App\Models\Announcement;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AnnouncementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        return $announcement instanceof Announcement
            ? $this->user()?->can('update', $announcement) === true
            : $this->user()?->can('create', Announcement::class) === true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm', 'max:20480'],
            'youtube_url' => [
                'nullable',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (Announcement::youtubeIdFrom($value) === null) {
                        $fail('Link YouTube tidak valid. Gunakan link video, contoh: https://www.youtube.com/watch?v=XXXXXXXXXXX');
                    }
                },
            ],
            'is_active' => ['required', 'boolean'],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
