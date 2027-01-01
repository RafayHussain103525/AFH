@extends('admin.layout')
@section('title', 'Knowledge base')
@section('heading', 'Knowledge base')
@section('sub', 'Upload the latest PDF. The Python service chunks and embeds it in the background; the chatbot uses the new chunks as soon as the status is “ready”.')

@section('content')
<div class="panel">
  <div class="panel-head">
    <h2>Upload a PDF</h2>
    <span class="spacer"></span>
    <span class="chip">AI service: {{ $ai }}</span>
    <form method="post" action="/admin/knowledge/reindex">
      @csrf
      <button class="btn btn--ghost btn--sm" type="submit">Re-index bundled dossier</button>
    </form>
  </div>
  <div class="panel-body">
    <form class="admin-form" method="post" action="/admin/knowledge/upload" enctype="multipart/form-data">
      @csrf
      <div>
        <label for="document">PDF file (max {{ (int) round(config('afh.pdf.max_kb') / 1024) }} MB)</label>
        <input id="document" name="document" type="file" accept="application/pdf" required>
      </div>
      <div>
        <label for="label">Display name (optional)</label>
        <input id="label" name="label" type="text" maxlength="200" placeholder="e.g. Ali Fatima Hospital — Price list 2027">
      </div>
      <div><button class="btn btn--primary" type="submit">Upload and index</button></div>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h2>Documents ({{ $documents->count() }})</h2></div>
  <div class="panel-body panel-body--flush">
    <div class="table-wrap">
      <table class="data">
        <thead><tr><th>Document</th><th>Status</th><th>Pages</th><th>Chunks</th><th>Uploaded</th><th></th></tr></thead>
        <tbody>
        @forelse ($documents as $d)
          <tr>
            <td><b>{{ $d->filename }}</b>@if ($d->error)<br><small style="color:#8a1a1a">{{ $d->error }}</small>@endif</td>
            <td>{{ $d->status }}</td>
            <td>{{ $d->page_count ?? '—' }}</td>
            <td>{{ $d->chunk_count ?? 0 }}</td>
            <td>{{ $d->created_at }}</td>
            <td>
              <form method="post" action="/admin/knowledge/{{ $d->id }}" onsubmit="return confirm('Remove this document and its chunks?')">
                @csrf @method('DELETE')
                <button class="btn btn--ghost btn--sm" type="submit">Remove</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="6">No documents indexed yet.</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
