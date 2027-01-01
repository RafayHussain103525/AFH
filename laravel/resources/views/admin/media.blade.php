@extends('admin.layout')
@section('title', 'Media library')
@section('heading', 'Media library')
@section('sub', 'Every picture on the website comes from this table. Uploads pass the aspect-ratio check for the slot you pick.')

@section('content')
<div class="panel">
  <div class="panel-head"><h2>Upload a picture</h2></div>
  <div class="panel-body">
    <form class="admin-form" method="post" action="/admin/media" enctype="multipart/form-data">
      @csrf
      <div class="row">
        <div>
          <label for="title">Title</label>
          <input id="title" name="title" type="text" value="{{ old('title') }}" required maxlength="120">
        </div>
        <div>
          <label for="slot">Slot (aspect-ratio check)</label>
          <select id="slot" name="slot" required>
            @foreach ($slots as $key => $s)
              <option value="{{ $key }}" @selected(old('slot') === $key)>{{ $s['label'] }} — {{ $s['ratio'] }}:1 (±{{ (int) round($s['tol'] * 100) }}%), min {{ $s['min_w'] }}px wide</option>
            @endforeach
          </select>
        </div>
      </div>
      <div>
        <label for="slug">Slug (optional — use an existing slug to replace that picture everywhere)</label>
        <input id="slug" name="slug" type="text" value="{{ old('slug') }}" pattern="[a-z0-9\-]+" maxlength="64" placeholder="e.g. hospital-hero">
        <div class="hint">Leave empty to create a new picture. Allowed: lowercase letters, numbers and dashes.</div>
      </div>
      <div>
        <label for="alt">Alt text (screen readers)</label>
        <input id="alt" name="alt" type="text" value="{{ old('alt') }}" required maxlength="255">
      </div>
      <div>
        <label for="caption">Caption (optional)</label>
        <input id="caption" name="caption" type="text" value="{{ old('caption') }}" maxlength="255">
      </div>
      <div>
        <label for="image">Image file (JPG, PNG or WebP · max {{ (int) round(config('afh.media.max_kb') / 1024) }} MB)</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" required>
        <div class="hint">The upload is re-encoded to WebP at {{ implode(', ', config('afh.media.widths')) }} px wide and a blur placeholder is stored with it.</div>
      </div>
      <div><button class="btn btn--primary" type="submit">Upload picture</button></div>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>Aspect-ratio rules per slot</h2></div>
  <div class="panel-body panel-body--flush">
    <table class="slot-table">
      <thead><tr><th>Slot</th><th>Target ratio</th><th>Accepted range</th><th>Minimum width</th></tr></thead>
      <tbody>
      @foreach ($slots as $s)
        <tr>
          <td>{{ $s['label'] }}</td>
          <td>{{ $s['ratio'] }}:1</td>
          <td>{{ round($s['ratio'] * (1 - $s['tol']), 2) }}:1 – {{ round($s['ratio'] * (1 + $s['tol']), 2) }}:1</td>
          <td>{{ $s['min_w'] }} px</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>Pictures ({{ $media->count() }})</h2></div>
  <div class="panel-body">
    <div class="media-grid">
      @foreach ($media as $m)
        <div class="media-card" data-media-id="{{ $m->id }}" data-media-slug="{{ $m->slug }}">
          <div class="thumb">
            <img src="{{ $m->url(collect($m->variants)->sortBy('w')->first()['w'] ?? 0) }}" alt="{{ $m->alt }}" loading="lazy">
          </div>
          <div class="meta">
            <b>{{ $m->title }}</b>
            <span class="slot">{{ $m->slot }} · {{ $m->width }}×{{ $m->height }}</span>
            <code>/media/{{ $m->slug }}/…</code>
            <span>{{ $m->source === 'upload' ? 'Uploaded' : 'Built-in' }} · {{ number_format($m->bytes / 1024, 0) }} KB</span>

            <form method="post" action="/admin/media/{{ $m->id }}">
              @csrf @method('PATCH')
              <input type="text" name="title" value="{{ $m->title }}" maxlength="120" aria-label="Title">
              <input type="text" name="alt" value="{{ $m->alt }}" maxlength="255" aria-label="Alt text">
              <button class="btn btn--ghost btn--sm" type="submit">Save text</button>
            </form>

            @if ($m->source === 'upload')
              <form method="post" action="/admin/media/{{ $m->id }}" onsubmit="return confirm('Delete this picture?')">
                @csrf @method('DELETE')
                <button class="btn btn--ghost btn--sm" type="submit">Delete</button>
              </form>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  </div>
</div>
@endsection
