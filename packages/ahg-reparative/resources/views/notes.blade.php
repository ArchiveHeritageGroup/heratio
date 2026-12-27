{{-- All content notes (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Content notes'))

@section('content')
<h1>{{ __('Content notes') }}</h1>
@include('reparative::_nav', ['here' => __('Content notes')])

<p>{{ __('A historical-context or content note explains harmful language a record keeps, for example in a quoted title. Public notes show on the record page, in the API and in the IIIF, Linked Art and RiC-O exports.') }}</p>

<form method="post" action="{{ route('reparative.notes.store') }}" class="border rounded p-3 mb-4">
  @csrf
  <h2 class="h6">{{ __('Add a note to a record') }}</h2>
  <div class="row g-2 mb-2">
    <div class="col-md-4"><label class="form-label" for="n-type">{{ __('Kind of record') }}</label>
      <select class="form-select form-select-sm" id="n-type" name="entity_type">@foreach($types as $c => $l)<option value="{{ $c }}" @selected(old('entity_type') === $c)>{{ $l }}</option>@endforeach</select></div>
    <div class="col-md-8"><label class="form-label" for="n-target">{{ __('Slug or id') }}</label>
      <input class="form-control form-control-sm" id="n-target" name="target" value="{{ old('target') }}" maxlength="255" required></div>
  </div>
  @include('reparative::_note-form', ['n' => null, 'key' => 'new'])
  <button type="submit" class="btn btn-sm atom-btn-white mt-2">{{ __('Add note') }}</button>
</form>

<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Record') }}</th><th scope="col">{{ __('Type') }}</th><th scope="col">{{ __('Note') }}</th><th scope="col">{{ __('Public') }}</th><th scope="col"></th></tr></thead>
  <tbody>
    @forelse($notes as $n)
      <tr><td><span class="small text-muted">{{ $types[$n->entity_type] ?? $n->entity_type }}</span><br>{{ $n->record['title'] }}</td>
        <td>{{ $noteTypes[$n->note_type] ?? $n->note_type }}</td><td class="small">{{ \Illuminate\Support\Str::limit($n->note, 200) }}</td>
        <td>{{ $n->is_public ? __('Yes') : __('No') }}</td>
        <td><a href="{{ route('reparative.history', [$n->entity_type, $n->entity_id]) }}">{{ __('Edit') }}</a></td></tr>
    @empty
      <tr><td colspan="5" class="text-muted">{{ __('No content notes yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>
{{ $notes->links() }}
@endsection
