<?php

namespace App\Models;

use Database\Factories\AnnouncementFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Announcement extends Model
{
    /** @use HasFactory<AnnouncementFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'content',
        'page',
        'is_active',
        'video',
        'image',
        'youtube_video_id',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * Ambil ID video dari link YouTube (watch, youtu.be, shorts, embed, live).
     * Mengembalikan null jika link bukan video YouTube yang valid.
     */
    public static function youtubeIdFrom(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '') {
            return null;
        }

        if (! preg_match('~^https?://~i', $url)) {
            $url = 'https://'.$url;
        }

        $parts = parse_url($url);
        $host = strtolower(preg_replace('/^(www\.|m\.)/i', '', $parts['host'] ?? ''));
        $path = $parts['path'] ?? '';

        $id = match (true) {
            $host === 'youtu.be' => explode('/', ltrim($path, '/'))[0],
            in_array($host, ['youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true) => (function () use ($parts, $path): ?string {
                if ($path === '/watch') {
                    parse_str($parts['query'] ?? '', $query);

                    return is_string($query['v'] ?? null) ? $query['v'] : null;
                }

                return preg_match('~^/(?:shorts|embed|live|v)/([^/?#]+)~', $path, $matches) ? $matches[1] : null;
            })(),
            default => null,
        };

        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
    }

    /** @return Attribute<string|null, never> */
    protected function youtubeUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->youtube_video_id
            ? 'https://www.youtube.com/watch?v='.$this->youtube_video_id
            : null);
    }
}
