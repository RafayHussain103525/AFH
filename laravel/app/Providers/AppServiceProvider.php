<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Merge the editable page text blocks (config/pages.php) into the flat
        // afh.content map so Content::get() finds every default and the admin
        // editor and seeder see one list of keys.
        $texts = [];
        foreach ((array) config('pages.pages', []) as $page) {
            foreach ((array) ($page['texts'] ?? []) as $key => $meta) {
                $texts[$key] = $meta;
            }
        }
        config(['afh.content' => array_merge((array) config('afh.content', []), $texts)]);

        // Per-IP limits. The key is the socket address (REMOTE_ADDR); forwarding
        // headers from clients are never trusted.
        RateLimiter::for('chat', fn (Request $r) => [
            Limit::perMinute(10)->by($r->ip()),
            Limit::perHour(200)->by($r->ip()),
        ]);
        RateLimiter::for('lead', fn (Request $r) => Limit::perHour(5)->by($r->ip()));
        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(15)->by($r->ip()));

        Str::macro('plain', fn (string $s) => trim(strip_tags($s)));
    }
}
