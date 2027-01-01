<?php

namespace App\Features\News\Controllers\Admin;

use App\Features\Media\Models\Media;
use App\Features\News\Models\NewsItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsController extends Controller
{
    public function index(): View
    {
        return view('admin.news', [
            'items' => NewsItem::with('media')->orderByDesc('id')->get(),
            'media' => Media::where('slot', '!=', 'mark')->orderBy('title')->get(),
            'edit' => null,
        ]);
    }

    public function create(): View
    {
        return view('admin.news_form', [
            'item' => new NewsItem(['tag' => 'News', 'published' => true, 'published_on' => now()]),
            'media' => Media::where('slot', '!=', 'mark')->orderBy('title')->get(),
        ]);
    }

    public function edit(NewsItem $news): View
    {
        return view('admin.news_form', [
            'item' => $news,
            'media' => Media::where('slot', '!=', 'mark')->orderBy('title')->get(),
        ]);
    }

    private function rules(): array
    {
        return [
            'tag' => ['required', 'string', 'max:40'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['nullable', 'string', 'max:5000'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'published' => ['nullable', 'boolean'],
            'published_on' => ['nullable', 'date'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $data['published'] = $request->boolean('published');
        $data['slug'] = $this->uniqueSlug($data['title']);
        NewsItem::create($data);

        return redirect('/admin/news')->with('ok', 'News item published.');
    }

    public function update(Request $request, NewsItem $news): RedirectResponse
    {
        $data = $request->validate($this->rules());
        $data['published'] = $request->boolean('published');
        $news->update($data);

        return redirect('/admin/news')->with('ok', 'News item updated.');
    }

    public function destroy(NewsItem $news): RedirectResponse
    {
        $news->delete();

        return redirect('/admin/news')->with('ok', 'News item removed.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'story';
        $slug = $base;
        $i = 2;
        while (NewsItem::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
