@extends('admin.layout')
@section('title', 'Overview')
@section('heading', 'Overview')
@section('sub', 'Website, media library and the Fatima Care AI knowledge base.')

@section('content')
<div class="admin-stats">
  <div class="admin-stat"><span>Pictures</span><b>{{ $stats['media'] }}</b></div>
  <div class="admin-stat"><span>News items</span><b>{{ $stats['news'] }}</b></div>
  <div class="admin-stat"><span>Documents</span><b>{{ $stats['documents'] }}</b></div>
  <div class="admin-stat"><span>Chunks indexed</span><b>{{ $stats['chunks'] }}</b></div>
  <div class="admin-stat"><span>Leads</span><b>{{ $stats['leads'] }}</b></div>
  <div class="admin-stat"><span>Messages</span><b>{{ $stats['messages'] }}</b></div>
  <div class="admin-stat"><span>Avg. judge score</span><b>{{ $stats['avg_judge'] ?? '—' }}</b></div>
  <div class="admin-stat"><span>Pictures slot check</span><b>on</b></div>
</div>

<div class="panel">
  <div class="panel-head"><h2>Recent questions</h2></div>
  <div class="panel-body panel-body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>Question</th><th>When</th></tr></thead>
        <tbody>
        @forelse ($recent as $m)
          <tr><td>{{ \Illuminate\Support\Str::limit($m->content, 120) }}</td><td>{{ $m->created_at }}</td></tr>
        @empty
          <tr><td colspan="2">No conversations yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>How it fits together</h2></div>
  <div class="panel-body">
    <p class="admin-msg" style="line-height:1.8">
      <b>Laravel</b> serves the pages, the media library and this dashboard.
      <b>Python (FastAPI, async)</b> runs the chatbot: chunking, embeddings, retrieval, rerank and judging.
      Upload a new PDF under <a href="/admin/knowledge">Knowledge</a>; it is sent to the Python service, chunked and embedded in the background.
    </p>
  </div>
</div>
@endsection
