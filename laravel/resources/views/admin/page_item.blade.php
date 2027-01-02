@extends('admin.layout')
@section('title', ($item->exists ? 'Edit item' : 'Add item').' — '.$collectionConf['label'])
@section('heading', ($item->exists ? 'Edit item' : 'Add item').' — '.$collectionConf['label'])
@section('sub', $pageLabel.' page. Lower order numbers show first.')

@section('content')
<div class="panel">
  <div class="panel-head"><h2>Details</h2></div>
  <div class="panel-body">
    <form class="admin-form" method="post" action="{{ $item->exists ? '/admin/pages/'.$page.'/items/'.$collection.'/'.$item->id : '/admin/pages/'.$page.'/items/'.$collection }}">
      @csrf
      @if ($item->exists) @method('PUT') @endif

      @foreach ($collectionConf['fields'] ?? [] as $field)
        @php
          $name = $field[0];
          $label = $field[1];
          $type = $field[2] ?? 'text';
          if ($name === 'title' || $name === 'subtitle' || $name === 'body') {
              $value = old($name, $item->$name);
          } else {
              $metaKey = substr($name, 5);
              $value = old('meta.'.$metaKey, $item->metaValue($metaKey));
          }
          $id = 'f-'.str_replace('.', '-', $name);
          $inputName = str_starts_with($name, 'meta.') ? 'meta['.substr($name, 5).']' : $name;
        @endphp
        <div>
          <label for="{{ $id }}">{{ $label }}</label>
          @if ($type === 'textarea')
            <textarea id="{{ $id }}" name="{{ $inputName }}" rows="5" maxlength="{{ $name === 'body' ? 5000 : 255 }}">{{ $value }}</textarea>
          @elseif ($type === 'icon')
            <select id="{{ $id }}" name="{{ $inputName }}">
              <option value="">— none —</option>
              @foreach ((array) config('pages.icons') as $ico)
                <option value="{{ $ico }}" @selected($value === $ico)>{{ $ico }}</option>
              @endforeach
            </select>
          @elseif (str_starts_with($type, 'select:'))
            <select id="{{ $id }}" name="{{ $inputName }}">
              @foreach (explode('|', substr($type, 7)) as $opt)
                <option value="{{ $opt }}" @selected($value === $opt)>{{ $opt }}</option>
              @endforeach
            </select>
          @else
            <input id="{{ $id }}" name="{{ $inputName }}" type="text" value="{{ $value }}" maxlength="{{ $name === 'title' ? 160 : 255 }}" @if ($name === 'title') required @endif>
          @endif
        </div>
      @endforeach

      @if (! empty($collectionConf['media']))
        <div>
          <label for="media_id">Picture</label>
          <select id="media_id" name="media_id">
            <option value="">— none —</option>
            @foreach ($media as $m)
              <option value="{{ $m->id }}" @selected((int) old('media_id', $item->media_id) === $m->id)>{{ $m->title }} ({{ $m->slot }})</option>
            @endforeach
          </select>
        </div>
      @endif

      <div class="row">
        <div>
          <label for="position">Order number</label>
          <input id="position" name="position" type="number" min="0" max="99999" value="{{ old('position', $item->position ?? 0) }}">
        </div>
      </div>

      <div>
        <label><input type="checkbox" name="published" value="1" @checked(old('published', $item->exists ? $item->published : true))> Show on the website</label>
      </div>

      <div class="inline-actions">
        <button class="btn btn--primary" type="submit">{{ $item->exists ? 'Save changes' : 'Add item' }}</button>
        <a class="btn btn--ghost" href="/admin/pages/{{ $page }}">Cancel</a>
      </div>
    </form>
  </div>
</div>
@endsection
