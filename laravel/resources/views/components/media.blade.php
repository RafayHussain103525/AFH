@if ($media)
<img src="{{ $media->largestUrl() }}" srcset="{{ $media->srcset() }}" sizes="{{ $attributes->get('sizes', '100vw') }}" width="{{ $media->width }}" height="{{ $media->height }}" alt="{{ $attributes->get('alt', $media->alt) }}"@foreach ($attributes->except(['sizes', 'alt', 'class']) as $key => $value) {{ $key }}="{{ $value }}"@endforeach class="media-fit{{ $attributes->get('class') ? ' '.$attributes->get('class') : '' }}" data-lqip="{{ $media->slug }}">
@endif
