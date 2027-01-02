@extends('admin.layout')
@section('title', 'Website pages')
@section('heading', 'Website pages')
@section('sub', 'Every text block, picture choice and list on the public pages. Pick a page to edit it.')

@section('content')
<div class="panel">
  <div class="panel-head"><h2>Pages</h2></div>
  <div class="panel-body panel-body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>Page</th><th>Text blocks</th><th>Lists</th><th></th></tr></thead>
        <tbody>
        @foreach ($pages as $p)
          <tr>
            <td><b>{{ $p['label'] }}</b></td>
            <td>{{ $p['texts'] }}</td>
            <td>
              @forelse ($p['collections'] as $c)
                <span>{{ $c['label'] }} ({{ $c['count'] }})</span>@if (! $loop->last), @endif
              @empty
                —
              @endforelse
            </td>
            <td class="inline-actions">
              <a class="btn btn--primary btn--sm" href="/admin/pages/{{ $p['key'] }}">Edit page</a>
              <a class="btn btn--ghost btn--sm" href="/{{ $p['key'] === 'home' ? '' : $p['key'].'.html' }}" target="_blank" rel="noopener">View ↗</a>
            </td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
