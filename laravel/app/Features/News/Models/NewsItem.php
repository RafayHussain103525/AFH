<?php

namespace App\Features\News\Models;

use App\Features\Media\Models\Media;
use Illuminate\Database\Eloquent\Model;

class NewsItem extends Model
{
    protected $table = 'news_items';

    protected $guarded = ['id'];

    protected $casts = [
        'published' => 'boolean',
        'published_on' => 'date',
    ];

    public function media()
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    /** Shape expected by js/site.js (window.NEWS). */
    public function toFrontend(): array
    {
        $m = $this->media;
        $img = null;
        if ($m) {
            $img = [
                'slug' => $m->slug,
                'src' => $m->largestUrl(),
                'srcset' => $m->srcset(),
                'w' => $m->width,
                'h' => $m->height,
            ];
        }

        return [
            'tag' => $this->tag,
            'title' => $this->title,
            'text' => (string) ($this->body ?: ''),
            'img' => $img,
        ];
    }
}
