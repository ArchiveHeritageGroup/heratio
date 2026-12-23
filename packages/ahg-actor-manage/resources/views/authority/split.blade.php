@extends('theme::layouts.1col')

@section('title', __('Split authority record'))
@section('body-class', 'authority split')

@section('content')
<nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
  <ol class="breadcrumb">
    @if(Route::has('actor.dashboard'))<li class="breadcrumb-item"><a href="{{ route('actor.dashboard') }}">{{ __('Authority Dashboard') }}</a></li>@endif
    <li class="breadcrumb-item"><a href="{{ $actor->slug ? route('actor.show', $actor->slug) : '#' }}">{{ $actor->name }}</a></li>
    <li class="breadcrumb-item active">{{ __('Split') }}</li>
  </ol>
</nav>

<h1 class="mb-3"><i class="fas fa-code-branch me-2"></i>{{ __('Split authority record') }}</h1>
<p class="text-muted">{{ __('Use this when one authority record describes two people, families or bodies. A new record is made, and what you tick below moves to it. Everything left unticked stays on :name.', ['name' => $actor->name]) }}</p>

@if($errors->any())
  <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<form method="post" action="{{ route('actor.split.store', $actor->id) }}">
  @csrf
  <div class="card mb-3">
    <div class="card-header fw-semibold">{{ __('The new authority record') }}</div>
    <div class="card-body row g-3">
      <div class="col-md-6">
        <label class="form-label" for="split-name">{{ __('Authorized form of name') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
        <input type="text" class="form-control" id="split-name" name="authorized_form_of_name" value="{{ old('authorized_form_of_name') }}" required maxlength="1024">
      </div>
      <div class="col-md-3">
        <label class="form-label" for="split-type">{{ __('Entity type') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
        <select class="form-select" id="split-type" name="entity_type_id" required>
          @foreach($entityTypes as $t)
            <option value="{{ $t->id }}" @selected((string) old('entity_type_id', $actor->entity_type_id) === (string) $t->id)>{{ $t->name }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="split-dates">{{ __('Dates of existence') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" class="form-control" id="split-dates" name="dates_of_existence" value="{{ old('dates_of_existence') }}" maxlength="1024">
      </div>
      <div class="col-12">
        <label class="form-label" for="split-notes">{{ __('Reason for the split') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <textarea class="form-control" id="split-notes" name="notes" rows="2" maxlength="5000">{{ old('notes') }}</textarea>
      </div>
    </div>
  </div>

  @php
    $groups = [
      ['names', __('Other names'), $parts['names'], fn ($n) => $n->id, fn ($n) => $n->name.($n->type ? ' ('.$n->type.')' : '')],
      ['relations', __('Relations to other authority records'), $parts['relations'], fn ($r) => $r->id, fn ($r) => ($r->label ?: '#'.$r->other_id).($r->type ? ' ('.$r->type.')' : '')],
      ['links', __('Links to descriptions and objects'), $parts['links'], fn ($l) => $l->key, fn ($l) => ($l->label ?: $l->slug ?: $l->key).($l->type ? ' ('.$l->type.')' : '')],
    ];
    $picked = fn ($field) => array_map('strval', (array) old($field, []));
  @endphp
  @foreach($groups as [$field, $title, $items, $value, $label])
    <fieldset class="card mb-3">
      <legend class="card-header fw-semibold fs-6 mb-0">{{ $title }} <span class="badge bg-secondary ms-1">{{ count($items) }}</span></legend>
      <div class="card-body">
        @forelse($items as $it)
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="{{ $field }}[]" value="{{ $value($it) }}" id="split-{{ $field }}-{{ $loop->index }}" @checked(in_array((string) $value($it), $picked($field), true))>
            <label class="form-check-label" for="split-{{ $field }}-{{ $loop->index }}">{{ $label($it) }}</label>
          </div>
        @empty
          <p class="text-muted mb-0">{{ __('None.') }}</p>
        @endforelse
      </div>
    </fieldset>
  @endforeach

  <button type="submit" class="btn atom-btn-outline-success" onclick="return confirm(@js(__('Make the new authority record and move the ticked items to it?')));"><i class="fas fa-code-branch me-1"></i>{{ __('Split') }}</button>
  <a href="{{ $actor->slug ? route('actor.show', $actor->slug) : url()->previous() }}" class="btn atom-btn-white">{{ __('Cancel') }}</a>
</form>
@endsection
