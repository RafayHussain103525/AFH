@extends('admin.layout')
@section('title', 'Page content')
@section('heading', 'Page content')
@section('sub', 'Text blocks shown on the website. Empty fields keep the built-in default.')

@section('content')
<div class="panel">
  <div class="panel-head"><h2>Editable text</h2></div>
  <div class="panel-body">
    <form class="admin-form" method="post" action="/admin/content">
      @csrf
      @foreach ($blocks as $b)
        <div>
          <label for="block-{{ $loop->index }}">{{ $b['label'] }}</label>
          <textarea id="block-{{ $loop->index }}" name="blocks[{{ $b['key'] }}]" maxlength="2000">{{ old('blocks.'.$b['key'], $b['value']) }}</textarea>
          <div class="hint">Key: <code>{{ $b['key'] }}</code></div>
        </div>
      @endforeach
      <div><button class="btn btn--primary" type="submit">Save content</button></div>
    </form>
  </div>
</div>
@endsection
