<?php

namespace App\Features\Pages\Controllers\Admin;

use App\Features\Content\Models\Content;
use App\Features\Media\Models\Media;
use App\Features\Pages\Models\PageItem;
use App\Features\Pages\Services\PageContent;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Admin editor for the nine website pages (text blocks and item lists). */
class PageAdminController extends Controller
{
    /** @return array<string, array> */
    private function pages(): array
    {
        return (array) config('pages.pages', []);
    }

    private function pageConfig(string $page): array
    {
        $pages = $this->pages();
        abort_unless(isset($pages[$page]), 404);

        return $pages[$page];
    }

    private function collectionConfig(string $page, string $collection): array
    {
        $cols = $this->pageConfig($page)['collections'] ?? [];
        abort_unless(isset($cols[$collection]), 404);

        return $cols[$collection];
    }

    public function index(): View
    {
        $pages = [];
        foreach ($this->pages() as $key => $conf) {
            $pages[] = [
                'key' => $key,
                'label' => $conf['label'],
                'texts' => count($conf['texts'] ?? []),
                'collections' => collect($conf['collections'] ?? [])
                    ->map(fn ($c, $ck) => ['key' => $ck, 'label' => $c['label'], 'count' => PageItem::where('page', $key)->where('collection', $ck)->count()])
                    ->values()
                    ->all(),
            ];
        }

        return view('admin.pages', ['pages' => $pages]);
    }

    public function edit(string $page): View
    {
        $conf = $this->pageConfig($page);

        $texts = [];
        foreach ($conf['texts'] ?? [] as $key => $meta) {
            $texts[] = [
                'key' => $key,
                'label' => $meta[0],
                'type' => $meta[2] ?? 'text',
                'value' => Content::get($key),
            ];
        }

        $collections = [];
        foreach ($conf['collections'] ?? [] as $key => $col) {
            $collections[] = [
                'key' => $key,
                'label' => $col['label'],
                'media' => ! empty($col['media']),
                'items' => PageItem::with('picture')
                    ->where('page', $page)
                    ->where('collection', $key)
                    ->orderBy('position')
                    ->orderBy('id')
                    ->get(),
            ];
        }

        return view('admin.page', [
            'page' => $page,
            'label' => $conf['label'],
            'texts' => $texts,
            'collections' => $collections,
            'media' => Media::orderBy('title')->get(),
        ]);
    }

    public function updateTexts(Request $request, string $page): RedirectResponse
    {
        $conf = $this->pageConfig($page);
        $input = $request->input('texts', []);
        $errors = [];

        foreach ($conf['texts'] ?? [] as $key => $meta) {
            $raw = is_array($input) ? ($input[$key] ?? null) : null;
            if (! is_string($raw)) {
                continue;
            }
            $value = trim($raw);
            if ($value === '') {
                continue; // empty fields keep the saved / default value
            }
            if (mb_strlen($value) > 4000) {
                $errors[$key] = $meta[0].' is too long (max 4000 characters).';
                continue;
            }
            $type = $meta[2] ?? 'text';
            if ($type === 'media') {
                if (! Media::where('slug', $value)->exists()) {
                    $errors[$key] = $meta[0].' must be a picture from the media library.';
                    continue;
                }
            } elseif ($type === 'html') {
                $value = $this->sanitizeHtml($value);
            } else {
                $value = trim(strip_tags($value));
            }
            Content::updateOrCreate(['key' => $key], ['label' => $meta[0], 'value' => $value]);
        }
        Content::flush();

        if ($errors) {
            return redirect('/admin/pages/'.$page)->withErrors($errors)->withInput();
        }

        return redirect('/admin/pages/'.$page)->with('ok', $conf['label'].' content saved.');
    }

    public function createItem(string $page, string $collection): View
    {
        $conf = $this->collectionConfig($page, $collection);
        $item = new PageItem([
            'page' => $page,
            'collection' => $collection,
            'position' => (int) PageItem::where('page', $page)->where('collection', $collection)->max('position') + 1,
            'published' => true,
        ]);

        return view('admin.page_item', [
            'page' => $page,
            'pageLabel' => $this->pageConfig($page)['label'],
            'collection' => $collection,
            'collectionConf' => $conf,
            'item' => $item,
            'media' => Media::orderBy('title')->get(),
        ]);
    }

    public function editItem(string $page, string $collection, PageItem $item): View
    {
        $conf = $this->collectionConfig($page, $collection);
        $this->assertItem($item, $page, $collection);

        return view('admin.page_item', [
            'page' => $page,
            'pageLabel' => $this->pageConfig($page)['label'],
            'collection' => $collection,
            'collectionConf' => $conf,
            'item' => $item,
            'media' => Media::orderBy('title')->get(),
        ]);
    }

    public function storeItem(Request $request, string $page, string $collection): RedirectResponse
    {
        $this->collectionConfig($page, $collection);
        $item = new PageItem(['page' => $page, 'collection' => $collection]);
        $this->fillItem($item, $request, $page, $collection, true);
        PageContent::flush();

        return redirect('/admin/pages/'.$page)->with('ok', $this->collectionConfig($page, $collection)['label'].' — item added.');
    }

    public function updateItem(Request $request, string $page, string $collection, PageItem $item): RedirectResponse
    {
        $this->collectionConfig($page, $collection);
        $this->assertItem($item, $page, $collection);
        $this->fillItem($item, $request, $page, $collection, false);
        PageContent::flush();

        return redirect('/admin/pages/'.$page)->with('ok', 'Item updated.');
    }

    public function destroyItem(string $page, string $collection, PageItem $item): RedirectResponse
    {
        $this->collectionConfig($page, $collection);
        $this->assertItem($item, $page, $collection);
        $item->delete();
        PageContent::flush();

        return redirect('/admin/pages/'.$page)->with('ok', 'Item removed.');
    }

    private function assertItem(PageItem $item, string $page, string $collection): void
    {
        abort_unless($item->page === $page && $item->collection === $collection, 404);
    }

    private function fillItem(PageItem $item, Request $request, string $page, string $collection, bool $creating): void
    {
        $conf = $this->collectionConfig($page, $collection);
        $fields = collect($conf['fields'] ?? [])->map(fn ($f) => $f[0])->all();

        $rules = [
            'title' => ['required', 'string', 'max:160'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:5000'],
            'position' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'meta' => ['nullable', 'array'],
            'published' => ['nullable', 'boolean'],
        ];
        if (! empty($conf['media'])) {
            $rules['media_id'] = ['nullable', 'integer', 'exists:media,id'];
        }
        $data = $request->validate($rules);

        $item->fill([
            'title' => trim(strip_tags($data['title'])),
            'subtitle' => in_array('subtitle', $fields, true) ? trim(strip_tags((string) ($data['subtitle'] ?? ''))) : '',
            'body' => in_array('body', $fields, true) ? trim(strip_tags((string) ($data['body'] ?? ''))) : '',
            'position' => (int) ($data['position'] ?? 0),
            'published' => $request->boolean('published'),
        ]);

        $meta = [];
        foreach ($fields as $name) {
            if (! str_starts_with($name, 'meta.')) {
                continue;
            }
            $key = substr($name, 5);
            $value = $request->input('meta.'.$key);
            $meta[$key] = is_string($value) ? Str::limit(trim(strip_tags($value)), 250, '') : '';
        }
        $item->meta = $meta;

        if (! empty($conf['media'])) {
            $item->media_id = $data['media_id'] ?? null;
        }
        if ($creating) {
            $item->page = $page;
            $item->collection = $collection;
        }
        $item->save();
    }

    /** Whitelist attributes on the few allowed inline tags (stored-XSS guard). */
    private function sanitizeHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $html = strip_tags($html, '<span><b><strong><em><i><br><a>');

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
                continue;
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
