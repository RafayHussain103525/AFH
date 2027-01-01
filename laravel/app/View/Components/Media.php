<?php

namespace App\View\Components;

use App\Features\Media\Models\Media as MediaModel;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Renders an <img> from the media library (database).
 *
 *   <x-media slug="hospital" class="slide" sizes="100vw" loading="lazy" />
 *
 * srcset, intrinsic size, alt text and the LQIP key all come from the media row,
 * so replacing a picture in the admin dashboard updates every page that uses it.
 */
class Media extends Component
{
    public ?MediaModel $media;

    public function __construct(public string $slug)
    {
        $this->media = MediaModel::forSlug($slug);
    }

    public function render(): View
    {
        return view('components.media', ['media' => $this->media]);
    }
}
