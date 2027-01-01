@extends('admin.layout')
@section('title', 'News & events')
@section('heading', 'News & events')
@section('sub', 'The cards shown on the home page and the News & Events page.')

@section('content')
<div class="panel">
  <div class="panel-head">
    <h2>All news items</h2>
    <span class="spacer"></span>
    <a class="btn btn--primary btn--sm" href="/admin/news/create">Add news item</a>
  </div>
  <div class="panel-body panel-body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>Title</th><th>Tag</th><th>Picture</th><th>Status</th><th>Date</th><th></th></tr></thead>
        <tbody>
        @forelse ($items as $n)
          <tr>
            <td><b>{{ $n->title }}</b></td>
            <td>{{ $n->tag }}</td>
            <td>{{ $n->media?->title ?? '—' }}</td>
            <td>{{ $n->published ? 'Published' : 'Draft' }}</td>
            <td>{{ optional($n->published_on)->format('Y-m-d') ?? '—' }}</td>
            <td class="inline-actions">
              <a class="btn btn--ghost btn--sm" href="/admin/news/{{ $n->id }}/edit">Edit</a>
              <form method="post" action="/admin/news/{{ $n->id }}" onsubmit="return confirm('Delete this news item?')">
                @csrf @method('DELETE')
                <button class="btn btn--ghost btn--sm" type="submit">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="6">No news items yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
