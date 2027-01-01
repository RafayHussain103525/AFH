@extends('admin.layout')
@section('title', 'Leads')
@section('heading', 'Lead inbox')
@section('sub', 'Appointment and contact form submissions, plus contacts captured by the chatbot.')

@section('content')
<div class="panel">
  <div class="panel-head"><h2>Leads ({{ $leads->count() }})</h2></div>
  <div class="panel-body panel-body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>Name</th><th>Contact</th><th>Department / subject</th><th>Message</th><th>Source</th><th>When</th></tr></thead>
        <tbody>
        @forelse ($leads as $l)
          <tr>
            <td>{{ $l->name }}</td>
            <td>{{ $l->phone }}<br>{{ $l->email }}</td>
            <td>{{ $l->company }}</td>
            <td>{{ \Illuminate\Support\Str::limit($l->message, 140) }}</td>
            <td>{{ $l->source }}</td>
            <td>{{ $l->created_at }}</td>
          </tr>
        @empty
          <tr><td colspan="6">No leads yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
