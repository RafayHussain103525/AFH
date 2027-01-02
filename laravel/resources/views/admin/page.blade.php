@extends('admin.layout')
@section('title', $label)
@section('heading', $label)
@section('sub', 'Edit the text blocks and lists shown on this page. Empty text fields keep the saved value.')

@section('content')
<div class="panel">
  <div class="panel-head">
    <h2>Page text</h2>
    <span class="spacer"></span>
    <a class="btn btn--ghost btn--sm" href="/admin/pages">← All pages</a>
  </div>
  <div class="panel-body">
    <form class="admin-form" method="post" action="/admin/pages/{{ $page }}/texts">
      @csrf
      @foreach ($texts as $t)
        <div>
          <label for="t-{{ $loop->index }}">{{ $t['label'] }}</label>
          @if ($t['type'] === 'media')
            <select id="t-{{ $loop->index }}" name="texts[{{ $t['key'] }}]">
              @foreach ($media as $m)
                <option value="{{ $m->slug }}" @selected($m->slug === $t['value'])>{{ $m->title }} ({{ $m->slug }})</option>
              @endforeach
            </select>
          @else
            <textarea id="t-{{ $loop->index }}" name="texts[{{ $t['key'] }}]" rows="{{ strlen($t['value']) > 160 ? 4 : 2 }}" maxlength="4000">{{ old('texts.'.$t['key'], $t['value']) }}</textarea>
          @endif
          <div class="hint">Key: <code>{{ $t['key'] }}</code></div>
        </div>
      @endforeach
      <div><button class="btn btn--primary" type="submit">Save page text</button></div>
    </form>
  </div>
</div>

@foreach ($collections as $col)
<div class="panel">
  <div class="panel-head">
    <h2>{{ $col['label'] }} ({{ $col['items']->count() }})</h2>
    <span class="spacer"></span>
    <a class="btn btn--primary btn--sm" href="/admin/pages/{{ $page }}/items/{{ $col['key'] }}/create">Add item</a>
  </div>
  <div class="panel-body panel-body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>#</th><th>Title</th><th>Subtitle</th>@if ($col['media'])<th>Picture</th>@endif<th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($col['items'] as $item)
          <tr>
            <td>{{ $item->position }}</td>
            <td><b>{{ $item->title }}</b></td>
            <td>{{ $item->subtitle }}</td>
            @if ($col['media'])<td>{{ $item->picture?->title ?? '—' }}</td>@endif
            <td>{{ $item->published ? 'Shown' : 'Hidden' }}</td>
            <td class="inline-actions">
              <a class="btn btn--ghost btn--sm" href="/admin/pages/{{ $page }}/items/{{ $col['key'] }}/{{ $item->id }}/edit">Edit</a>
              <form method="post" action="/admin/pages/{{ $page }}/items/{{ $col['key'] }}/{{ $item->id }}" onsubmit="return confirm('Delete this item?')">
                @csrf @method('DELETE')
                <button class="btn btn--ghost btn--sm" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="{{ $col['media'] ? 6 : 5 }}">No items yet. Add the first one.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endforeach
@endsection
