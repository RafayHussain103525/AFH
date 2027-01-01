<?php

namespace App\Features\News\Services;

use App\Features\News\Models\NewsItem;

/** News cards from the database, in the shape js/site.js expects. */
class NewsFeed
{
    public static function payload(): array
    {
        return NewsItem::with('media')
            ->where('published', true)
            ->orderByDesc('published_on')
            ->orderByDesc('id')
            ->limit(12)
            ->get()
            ->map(fn (NewsItem $n) => $n->toFrontend())
            ->all();
    }
}
