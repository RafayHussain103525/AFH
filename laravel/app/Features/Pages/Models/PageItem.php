<?php

namespace App\Features\Pages\Models;

use App\Features\Media\Models\Media;
use Illuminate\Database\Eloquent\Model;

class PageItem extends Model
{
    protected $table = 'page_items';

    protected $guarded = ['id'];

    protected $casts = [
        'meta' => 'array',
        'published' => 'boolean',
        'position' => 'integer',
    ];

    public function picture()
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    /** Read one value from the JSON meta column. */
    public function metaValue(string $key, string $default = ''): string
    {
        $value = $this->meta[$key] ?? null;

        return is_scalar($value) ? trim((string) $value) : $default;
    }
}
