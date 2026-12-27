{{-- Reparative history, notes and exports of one record (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Reparative history'))

@section('content')
<h1>{{ __('Reparative history') }}: {{ $record['title'] }}</h1>
@include('reparative::_nav', ['here' => __('Reparative history')])

<p>
  @if($record['url'])<a href="{{ $record['url'] }}">{{ __('Open the record') }}</a> - @endif
  @if($versioned && Route::has('version-control.list'))<a href="{{ route('version-control.list', [$versioned, $entity]) }}">{{ __('Version history (earlier text of every field)') }}</a> - @endif
  <a href="{{ route('reparative.export', [$type, $entity, 'ric']) }}">{{ __('RiC-O and PROV-O export') }}</a> -
  <a href="{{ route('reparative.export', [$type, $entity, 'linked-art']) }}">{{ __('Linked Art export') }}</a>
</p>

<h2 class="h5">{{ __('Decisions') }}</h2>
@include('reparative::_history-table', ['history' => $history, 'type' => $type])
@foreach($history->whereIn('outcome', ['accept', 'edit']) as $d)
  <details class="mb-2">
    <summary>{{ __('Earlier and revised text') }} - {{ \AhgReparative\Services\FieldCatalogue::fieldLabel($type, $d->field_name) }}, {{ substr((string) $d->decided_at, 0, 10) }}</summary>
    <div class="row g-2 mt-1">
      <div class="col-md-6"><h3 class="h6">{{ __('Earlier text') }}</h3><div class="border rounded p-2 small bg-light" style="white-space:pre-wrap">{{ $d->original_text }}</div></div>
      <div class="col-md-6"><h3 class="h6">{{ __('Revised text') }}</h3><div class="border rounded p-2 small" style="white-space:pre-wrap">{{ $d->revised_text }}</div></div>
    </div>
  </details>
@endforeach

<h2 class="h5 mt-4">{{ __('Content notes') }}</h2>
@foreach($notes as $n)
  <form method="post" action="{{ route('reparative.notes.update', $n->id) }}" class="border rounded p-2 mb-2">
    @csrf @method('PUT')
    @include('reparative::_note-form', ['n' => $n, 'key' => $n->id])
    <button type="submit" class="btn btn-sm atom-btn-white mt-2">{{ __('Save note') }}</button>
  </form>
  <form method="post" action="{{ route('reparative.notes.destroy', $n->id) }}" class="mb-3">
    @csrf @method('DELETE')
    <button type="submit" class="btn btn-sm btn-outline-danger">{{ __('Remove note') }}</button>
  </form>
@endforeach
<form method="post" action="{{ route('reparative.notes.store') }}" class="border rounded p-2">
  @csrf
  <input type="hidden" name="entity_type" value="{{ $type }}"><input type="hidden" name="target" value="{{ $entity }}">
  <h3 class="h6">{{ __('Add a content note') }}</h3>
  @include('reparative::_note-form', ['n' => null, 'key' => 'new'])
  <button type="submit" class="btn btn-sm atom-btn-white mt-2">{{ __('Add note') }}</button>
</form>
@endsection
