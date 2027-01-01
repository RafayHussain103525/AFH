<?php

namespace App\Features\Content\Controllers\Admin;

use App\Features\Content\Models\Content;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    public function index(): View
    {
        $blocks = collect(config('afh.content'))->map(fn ($meta, $key) => [
            'key' => $key,
            'label' => $meta[0],
            'value' => Content::get($key),
        ])->values();

        return view('admin.content', ['blocks' => $blocks]);
    }

    public function update(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'blocks' => ['required', 'array'],
            'blocks.*' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach (config('afh.content') as $key => $meta) {
            $value = trim((string) ($input['blocks'][$key] ?? ''));
            if ($value === '') {
                continue;
            }
            // Keep the HTML the hero headings rely on, but drop scripts, event
            // handlers and javascript: URLs.
            $value = strip_tags($value, '<span><b><strong><em><i><br><a>');
            $value = preg_replace('/\s(on\w+|style)\s*=\s*("[^"]*"|\'[^\']*\')/i', '', $value);
            $value = preg_replace('/javascript\s*:/i', '', $value);
            Content::updateOrCreate(['key' => $key], ['label' => $meta[0], 'value' => $value]);
        }
        Content::flush();

        return redirect('/admin/content')->with('ok', 'Content saved.');
    }
}
