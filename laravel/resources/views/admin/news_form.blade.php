@extends('admin.layout')
@section('title', $item->exists ? 'Edit news item' : 'Add news item')
@section('heading', $item->exists ? 'Edit news item' : 'Add news item')
@section('sub', 'Pick a picture from the media library; its srcset is generated automatically.')

@section('content')
<div class="panel">
  <div class="panel-head"><h2>Details</h2></div>
  <div class="panel-body">
    <form class="admin-form" method="post" action="{{ $item->exists ? '/admin/news/'.$item->id : '/admin/news' }}">
      @csrf
      @if ($item->exists) @method('PUT') @endif

      <div class="row">
        <div>
          <label for="tag">Tag</label>
          <input id="tag" name="tag" type="text" value="{{ old('tag', $item->tag) }}" required maxlength="40">
        </div>
        <div>
          <label for="published_on">Date</label>
          <input id="published_on" name="published_on" type="date" value="{{ old('published_on', optional($item->published_on)->format('Y-m-d')) }}">
        </div>
      </div>
      <div>
        <label for="title">Title</label>
        <input id="title" name="title" type="text" value="{{ old('title', $item->title) }}" required maxlength="160">
      </div>
      <div>
        <label for="body">Short text (shown on the card)</label>
        <textarea id="body" name="body" maxlength="5000">{{ old('body', $item->body) }}</textarea>
      </div>
      <div>
        <label for="media_id">Picture</label>
        <select id="media_id" name="media_id">
          <option value="">— none —</option>
          @foreach ($media as $m)
            <option value="{{ $m->id }}" @selected((int) old('media_id', $item->media_id) === $m->id)>{{ $m->title }} ({{ $m->slot }})</option>
          @endforeach
        </select>
      </div>
      <div>
        <label><input type="checkbox" name="published" value="1" @checked(old('published', $item->published))> Published</label>
      </div>
      <div class="inline-actions">
        <button class="btn btn--primary" type="submit">{{ $item->exists ? 'Save changes' : 'Publish item' }}</button>
        <a class="btn btn--ghost" href="/admin/news">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
