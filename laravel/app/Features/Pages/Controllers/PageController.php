<?php

namespace App\Features\Pages\Controllers;

use App\Features\News\Services\NewsFeed;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PageController extends Controller
{
    /** News cards from the database, in the shape js/site.js expects. */
    public static function newsPayload(): array
    {
        return NewsFeed::payload();
    }

    private function page(string $view, string $current): View
    {
        return view("pages.$view", [
            'current' => $current,
            'news' => NewsFeed::payload(),
        ]);
    }

    public function home(): View
    {
        return $this->page('index', 'index');
    }

    public function about(): View
    {
        return $this->page('about', 'about');
    }

    public function departments(): View
    {
        return $this->page('departments', 'departments');
    }

    public function doctors(): View
    {
        return $this->page('doctors', 'doctors');
    }

    public function research(): View
    {
        return $this->page('research', 'research');
    }

    public function achievements(): View
    {
        return $this->page('achievements', 'achievements');
    }

    public function news(): View
    {
        return $this->page('news', 'news');
    }

    public function blog(): View
    {
        return $this->page('blog', 'blog');
    }

    public function contact(): View
    {
        return $this->page('contact', 'contact');
    }

    public function appointments(): View
    {
        return $this->page('appointments', 'appointments');
    }
}
