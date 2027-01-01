<?php

namespace App\Features\Pages\Controllers;

use App\Features\News\Services\NewsFeed;
use App\Http\Controllers\Controller;

/**
 * Returns the dynamic data layer as JavaScript (window.NEWS from the database).
 * Static dossier facts (doctors, specialities, stats) stay in js/data.js.
 */
class DataScriptController extends Controller
{
    public function show()
    {
        $js = "window.NEWS = ".json_encode(
            NewsFeed::payload(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ).";\n";

        return response($js, 200, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
