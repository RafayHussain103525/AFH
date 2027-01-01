@extends('admin.layout')
@section('title', 'Conversations')
@section('heading', 'Conversations')
@section('sub', 'Latest chat turns; judge scores are added after the answer is sent.')

@section('content')
<div class="panel">
  <div class="panel-head"><h2>Conversation log</h2></div>
  <div class="panel-body panel-body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>Session</th><th>Role</th><th>Message</th><th>Score</th><th>When</th></tr></thead>
        <tbody>
        @forelse ($messages as $m)
          <tr>
            <td><code>{{ \Illuminate\Support\Str::limit($m->session_id, 14) }}</code></td>
            <td>{{ $m->role }}</td>
            <td>{{ \Illuminate\Support\Str::limit($m->content, 220) }}</td>
            <td>{{ $m->judge_score !== null ? number_format($m->judge_score, 1) : '—' }}</td>
            <td>{{ $m->created_at }}</td>
          </tr>
        @empty
          <tr><td colspan="5">No conversation messages yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
