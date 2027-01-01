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
            // Keep only the inline HTML the hero headings rely on. strip_tags
            // drops disallowed tags; the DOM pass then whitelists attributes so
            // unquoted handlers (onclick=alert(1)) cannot slip past a regex.
            $value = strip_tags($value, '<span><b><strong><em><i><br><a>');
            $value = $this->sanitizeHtml($value);
            Content::updateOrCreate(['key' => $key], ['label' => $meta[0], 'value' => $value]);
        }
        Content::flush();

        return redirect('/admin/content')->with('ok', 'Content saved.');
    }

    /** Whitelist attributes on the few allowed inline tags (stored-XSS guard). */
    private function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $dom = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $allowed = [
            'span' => ['class'], 'b' => [], 'strong' => [], 'em' => [], 'i' => [], 'br' => [], 'a' => ['href'],
        ];

        foreach (iterator_to_array($dom->getElementsByTagName('*')) as $el) {
            $tag = strtolower($el->nodeName);
            if ($tag === 'div') {
                continue; // wrapper
            }
            if (! isset($allowed[$tag])) {
                while ($el->firstChild) {
                    $el->parentNode->insertBefore($el->firstChild, $el);
                }
                $el->parentNode->removeChild($el);
                continue;
            }
            for ($i = $el->attributes->length - 1; $i >= 0; $i--) {
                $attr = $el->attributes->item($i);
                $name = strtolower($attr->name);
                if (! in_array($name, $allowed[$tag], true)) {
                    $el->removeAttribute($attr->name);
                    continue;
                }
                if ($name === 'href' && ! preg_match('/^(https?:\/\/|mailto:|tel:)/i', trim($attr->value))) {
                    $el->removeAttribute('href');
                }
            }
        }

        $out = '';
        foreach ($dom->getElementsByTagName('div')->item(0)->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }
}
