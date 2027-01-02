<?php

namespace App\Features\Pages\Controllers;

use App\Features\News\Services\NewsFeed;
use App\Features\Pages\Models\PageItem;
use App\Features\Pages\Services\PageContent;
use App\Http\Controllers\Controller;

/**
 * Returns the data layer as JavaScript (window.NEWS from the database and
 * the editable page item lists for specialities, units, doctors, milestones,
 * stats and certifications).
 */
class DataScriptController extends Controller
{
    public function show()
    {
        $payload = [
            'SPECIALTIES' => $this->specialties(),
            'UNITS' => $this->units(),
            'DOCTORS' => $this->doctors(),
            'MILESTONES' => $this->milestones(),
            'NEWS' => NewsFeed::payload(),
            'STATS' => $this->stats(),
            'CERTS' => PageContent::titles('achievements', 'certifications'),
        ];

        $flags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

        $js = '';
        foreach ($payload as $name => $value) {
            $js .= 'window.'.$name.' = '.json_encode($value, $flags).";\n";
        }

        return response($js, 200, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function specialties(): array
    {
        return PageContent::items('departments', 'specialties')->map(fn (PageItem $i) => [
            'name' => $i->title,
            'icon' => $i->metaValue('icon', 'i-stethoscope') ?: 'i-stethoscope',
            'group' => $i->metaValue('group', 'medicine') ?: 'medicine',
            'blurb' => (string) $i->body,
            'tag' => $i->metaValue('tag'),
        ])->all();
    }

    private function units(): array
    {
        return PageContent::items('departments', 'units')->map(fn (PageItem $i) => [
            'name' => $i->title,
            'icon' => $i->metaValue('icon', 'i-plus') ?: 'i-plus',
            'desc' => (string) $i->body,
        ])->all();
    }

    private function doctors(): array
    {
        return PageContent::items('doctors', 'doctors')->map(function (PageItem $i) {
            $tags = array_values(array_filter(array_map(
                fn ($t) => trim((string) $t),
                explode(',', $i->metaValue('tags'))
            )));

            return [
                'name' => $i->title,
                'role' => $i->subtitle,
                'dept' => $i->metaValue('dept'),
                'tags' => $tags,
                'note' => (string) $i->body,
            ];
        })->all();
    }

    private function milestones(): array
    {
        return PageContent::items('home', 'milestones')->map(fn (PageItem $i) => [
            'date' => $i->metaValue('date'),
            'title' => $i->title,
            'text' => (string) $i->body,
        ])->all();
    }

    private function stats(): array
    {
        return PageContent::items('home', 'stats')->map(fn (PageItem $i) => [
            'value' => $i->metaValue('value'),
            'label' => $i->title,
        ])->all();
    }
}
