@extends('theme::layouts.1col')
@section('title', __('Mandates'))
@section('content')
{{-- heratio#1848: mandates (laws, regulations, policies, delegations) linked with dates. --}}
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ $entity->back }}">{{ $entity->name ?: $entity->slug }}</a></li>
    <li class="breadcrumb-item active">{{ __('Mandates') }}</li>
  </ol></nav>
  <h1 class="h3">{{ __('Mandates of :name', ['name' => $entity->name ?: $entity->slug]) }}</h1>
  <p class="text-muted">{{ $entity->type === 'actor' ? __('The laws, regulations, policies and delegations under which this body acts. Each link has its own dates.') : __('The laws, regulations, policies and delegations that govern this function.') }}</p>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  @if($entity->text)
    <div class="card mb-3">
      <div class="card-header">{{ $entity->type === 'actor' ? __('Mandates text (ISAAR(CPF) 5.2.6)') : __('Legislation text (ISDF 5.2.6)') }}</div>
      <div class="card-body">
        <p class="mb-2">{!! nl2br(e(strip_tags($entity->text))) !!}</p>
        <p class="small text-muted mb-0">{{ __('This text stays as it is. To turn a mention into a link, add it below as a new mandate, copying its name and citation from the text.') }}</p>
      </div>
    </div>
  @endif

  <table class="table table-bordered">
    <thead><tr><th>{{ __('Mandate') }}</th><th>{{ __('Type') }}</th><th>{{ __('Citation') }}</th><th>{{ __('Linked from') }}</th><th>{{ __('Linked to') }}</th><th></th></tr></thead>
    <tbody>
    @forelse($links as $l)
      <tr>
        <td>@if($l->slug)<a href="{{ route('ric.entities.show', ['rules', $l->slug]) }}">{{ $l->title }}</a>@else{{ $l->title }}@endif
          @if($l->text_url)<a href="{{ $l->text_url }}" class="ms-1 small" rel="noopener" target="_blank">{{ __('text') }}</a>@endif
          @if($l->note)<div class="small text-muted">{{ $l->note }}</div>@endif</td>
        <td>{{ $types[$l->type_id] ?? $l->type_id }}</td>
        <td>{{ $l->citation }}</td>
        <td>{{ $l->start_date }}</td>
        <td>{{ $l->end_date }}</td>
        <td>
          <form method="post" action="{{ route('mandates.destroy', [$entity->type, $entity->slug, $l->id]) }}" onsubmit="return confirm(@js(__('Remove this link? The mandate itself is kept.')))">
            @csrf @method('DELETE')
            <button class="btn btn-sm atom-btn-outline-danger">{{ __('Remove') }}</button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-muted">{{ __('No mandates linked yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>

  <div class="card">
    <div class="card-header"><h2 class="h5 mb-0">{{ __('Link a mandate') }}</h2></div>
    <div class="card-body">
      <form method="post" action="{{ route('mandates.store', [$entity->type, $entity->slug]) }}">
        @csrf
        <div class="mb-3">
          <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="mode" id="m-ex" value="existing" @checked(old('mode', 'existing') === 'existing')><label class="form-check-label" for="m-ex">{{ __('An existing mandate') }}</label></div>
          <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="mode" id="m-new" value="new" @checked(old('mode') === 'new')><label class="form-check-label" for="m-new">{{ __('A new mandate') }}</label></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="m-rule">{{ __('Existing mandate') }}</label>
          <select id="m-rule" name="rule_id" class="form-select"><option value="">-</option>
            @foreach($options as $rid => $rlabel)<option value="{{ $rid }}" @selected((int) old('rule_id') === (int) $rid)>{{ $rlabel }}</option>@endforeach
          </select>
        </div>
        <fieldset class="border rounded p-3 mb-3">
          <legend class="h6 w-auto px-2">{{ __('New mandate') }}</legend>
          <div class="row">
            <div class="col-md-8 mb-3"><label class="form-label" for="m-title">{{ __('Title') }}</label><input id="m-title" name="title" class="form-control" value="{{ old('title') }}"></div>
            <div class="col-md-4 mb-3"><label class="form-label" for="m-type">{{ __('Type') }}</label>
              <select id="m-type" name="type_id" class="form-select">@foreach($types as $code => $label)<option value="{{ $code }}" @selected(old('type_id', 'law') === $code)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-4 mb-3"><label class="form-label" for="m-cit">{{ __('Citation or identifier') }}</label><input id="m-cit" name="citation" class="form-control" value="{{ old('citation') }}"></div>
            <div class="col-md-4 mb-3"><label class="form-label" for="m-jur">{{ __('Jurisdiction') }}</label><input id="m-jur" name="jurisdiction" class="form-control" value="{{ old('jurisdiction') }}"></div>
            <div class="col-md-4 mb-3"><label class="form-label" for="m-url">{{ __('Link to the text') }}</label><input id="m-url" type="url" name="text_url" class="form-control" value="{{ old('text_url') }}"></div>
            <div class="col-md-3 mb-3"><label class="form-label" for="m-from">{{ __('In force from') }}</label><input id="m-from" type="date" name="in_force_from" class="form-control" value="{{ old('in_force_from') }}"></div>
            <div class="col-md-3 mb-3"><label class="form-label" for="m-to">{{ __('In force to') }}</label><input id="m-to" type="date" name="in_force_to" class="form-control" value="{{ old('in_force_to') }}"></div>
          </div>
        </fieldset>
        <div class="row">
          <div class="col-md-3 mb-3"><label class="form-label" for="l-from">{{ __('Link applies from') }}</label><input id="l-from" type="date" name="start_date" class="form-control" value="{{ old('start_date') }}"></div>
          <div class="col-md-3 mb-3"><label class="form-label" for="l-to">{{ __('Link applies to') }}</label><input id="l-to" type="date" name="end_date" class="form-control" value="{{ old('end_date') }}"></div>
          <div class="col-md-6 mb-3"><label class="form-label" for="l-note">{{ __('Note') }}</label><input id="l-note" name="note" class="form-control" value="{{ old('note') }}"></div>
        </div>
        <button class="btn atom-btn-white"><i class="fas fa-link me-1"></i>{{ __('Link') }}</button>
      </form>
    </div>
  </div>
</div>
@endsection
