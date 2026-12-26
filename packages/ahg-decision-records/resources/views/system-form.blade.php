{{-- Register or edit a decision system (heratio#1851). --}}
@extends('theme::layouts.1col')
@section('title', $system ? __('Edit decision system') : __('Register a decision system'))

@section('content')
<h1>{{ $system ? __('Edit decision system') : __('Register a decision system') }}</h1>
@include('decision-records::_nav', ['here' => __('Decision systems')])

@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="post" action="{{ $system ? route('decision-records.systems.update', $system->id) : route('decision-records.systems.store') }}">
  @csrf
  @if ($system) @method('PUT') @endif
  <div class="mb-3"><label class="form-label" for="ds-code">{{ __('Code') }}</label>
    <input class="form-control" id="ds-code" name="code" required maxlength="64" pattern="[a-z0-9][a-z0-9._-]*" value="{{ old('code', $system->code ?? '') }}">
    <div class="form-text">{{ __('Lower-case letters, digits, dot, dash and underscore. The system sends this code with every post.') }}</div></div>
  <div class="mb-3"><label class="form-label" for="ds-name">{{ __('Name') }}</label><input class="form-control" id="ds-name" name="name" required maxlength="255" value="{{ old('name', $system->name ?? '') }}"></div>
  <div class="mb-3"><label class="form-label" for="ds-operator">{{ __('Operated by') }}</label><input class="form-control" id="ds-operator" name="operator_name" required maxlength="255" value="{{ old('operator_name', $system->operator_name ?? '') }}"></div>
  <div class="mb-3"><label class="form-label" for="ds-description">{{ __('Description') }}</label><textarea class="form-control" id="ds-description" name="description" rows="2" maxlength="5000">{{ old('description', $system->description ?? '') }}</textarea></div>
  <div class="mb-3"><label class="form-label" for="ds-authority">{{ __('Authority under which the system acts') }}</label><textarea class="form-control" id="ds-authority" name="authority" rows="3" required maxlength="5000">{{ old('authority', $system->authority ?? '') }}</textarea>
    <div class="form-text">{{ __('Used when a decision does not state its own authority.') }}</div></div>
  <div class="mb-3"><label class="form-label" for="ds-period">{{ __('Days allowed for a decision') }}</label><input class="form-control" type="number" min="1" max="3650" id="ds-period" name="decision_period_days" required value="{{ old('decision_period_days', $system->decision_period_days ?? 30) }}"></div>
  <div class="mb-3"><label class="form-label" for="ds-class">{{ __('Disposal class') }}</label>
    <select class="form-select" id="ds-class" name="disposal_class_id">
      <option value="">{{ __('None') }}</option>
      @foreach ($disposalClasses as $c)<option value="{{ $c->id }}" @selected(old('disposal_class_id', $system->disposal_class_id ?? null) == $c->id)>{{ $c->class_ref }} - {{ $c->title }}</option>@endforeach
    </select>
    <div class="form-text">{{ __('Set up by records managers under Records management. It sets the retention period of every decision record from this system.') }}</div></div>
  <div class="mb-3"><label class="form-label" for="ds-series">{{ __('Archival series (record id)') }}</label><input class="form-control" type="number" min="1" id="ds-series" name="information_object_id" value="{{ old('information_object_id', $system->information_object_id ?? '') }}">
    <div class="form-text">{{ __('Optional. A records management legal hold on this series, or on a file or fonds above it, also holds this system\'s decision records.') }}</div></div>
  <div class="mb-3"><label class="form-label" for="ds-key">{{ __('Only this API key may post') }}</label>
    <select class="form-select" id="ds-key" name="api_key_id">
      <option value="">{{ __('Any key with the decision-capture scope') }}</option>
      @foreach ($keys as $k)<option value="{{ $k->id }}" @selected(old('api_key_id', $system->api_key_id ?? null) == $k->id)>{{ $k->name }} ({{ $k->api_key_prefix }})</option>@endforeach
    </select></div>
  <div class="form-check mb-3"><input type="hidden" name="is_active" value="0"><input class="form-check-input" type="checkbox" id="ds-active" name="is_active" value="1" @checked(old('is_active', $system->is_active ?? 1))><label class="form-check-label" for="ds-active">{{ __('Active') }}</label></div>
  <button class="btn btn-primary" type="submit">{{ __('Save') }}</button>
</form>
@endsection
