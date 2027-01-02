<?php

namespace App\Features\Pages\Services;

use App\Features\Content\Models\Content;
use App\Features\Pages\Models\PageItem;

/** Reads editable page text and page item lists from the database. */
class PageContent
{
    /** @var array<string, \Illuminate\Support\Collection<int, PageItem>> */
    private static array $cache = [];

    public static function text(string $key): string
    {
        return Content::get($key);
    }

    /** @return \Illuminate\Support\Collection<int, PageItem> */
    public static function items(string $page, string $collection)
    {
        $cacheKey = $page.'.'.$collection;
        if (! array_key_exists($cacheKey, self::$cache)) {
            self::$cache[$cacheKey] = PageItem::with('picture')
                ->where('page', $page)
                ->where('collection', $collection)
                ->where('published', true)
                ->orderBy('position')
                ->orderBy('id')
                ->get();
        }

        return self::$cache[$cacheKey];
    }

    /** Collection of item titles for simple chip / strip lists. */
    public static function titles(string $page, string $collection): array
    {
        return self::items($page, $collection)
            ->map(fn (PageItem $item) => $item->title)
            ->filter()
            ->values()
            ->all();
    }

    public static function flush(): void
    {
        self::$cache = [];
    }
}
