<?php

namespace App\Features\Media\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    protected $table = 'media';

    protected $guarded = ['id'];

    protected $casts = [
        'variants' => 'array',
        'width' => 'integer',
        'height' => 'integer',
        'bytes' => 'integer',
    ];

    /** @var array<string, Media|null> */
    protected static array $slugCache = [];

    public static function forSlug(string $slug): ?self
    {
        if (! array_key_exists($slug, static::$slugCache)) {
            static::$slugCache[$slug] = static::query()->where('slug', $slug)->first();
        }

        return static::$slugCache[$slug];
    }

    public static function flushSlug(string $slug): void
    {
        unset(static::$slugCache[$slug]);
    }

    public function version(): string
    {
        return (string) ($this->updated_at?->timestamp ?? 1);
    }

    /** Public URL of one variant width (or "orig" for marks). */
    public function url(int|string $w = 0): ?string
    {
        foreach ($this->variants as $v) {
            if ((string) $v['w'] === (string) $w) {
                return "/media/{$this->slug}/{$w}.webp?v={$this->version()}";
            }
        }

        return null;
    }

    public function largestUrl(): string
    {
        $variants = collect($this->variants)->sortByDesc('w')->values();
        $w = $variants->first()['w'] ?? 0;

        return $this->url($w) ?? "/media/{$this->slug}/{$w}.webp";
    }

    public function srcset(): string
    {
        return collect($this->variants)
            ->sortBy('w')
            ->map(fn ($v) => $this->url($v['w']).' '.$v['w'].'w')
            ->implode(', ');
    }

    /** Absolute path of one variant file on disk. */
    public function filePath(int|string $w): ?string
    {
        foreach ($this->variants as $v) {
            if ((string) $v['w'] === (string) $w) {
                $base = $this->source === 'upload'
                    ? rtrim((string) config('afh.media.storage'), '/')
                    : storage_path('app/media');

                return $base.'/'.$this->slug.'/'.$v['file'];
            }
        }

        return null;
    }

    public function ratio(): float
    {
        return $this->height > 0 ? $this->width / $this->height : 1.0;
    }

    public function mime(): string
    {
        return match (pathinfo((string) ($this->variants[0]['file'] ?? ''), PATHINFO_EXTENSION)) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            default => 'image/webp',
        };
    }
}
