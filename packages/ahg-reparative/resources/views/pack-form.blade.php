{{-- Create or edit a guideline pack (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', $pack ? __('Edit pack') : __('New pack'))

@section('content')
<h1>{{ $pack ? __('Edit pack') : __('New pack') }}</h1>
@include('reparative::_nav', ['here' => $pack ? __('Edit pack') : __('New pack')])

<form method="post" action="{{ $pack ? route('reparative.packs.update', $pack->id) : route('reparative.packs.store') }}" class="row g-3">
  @csrf @if($pack) @method('PUT') @endif
  <div class="col-md-4"><label class="form-label" for="code">{{ __('Code') }}</label>
    <input class="form-control" id="code" name="code" value="{{ old('code', $pack->code ?? '') }}" maxlength="100" required pattern="[a-z0-9][a-z0-9-]*">
    <div class="form-text">{{ __('Lower-case letters, digits and hyphens, for example za-en.') }}</div></div>
  <div class="col-md-6"><label class="form-label" for="name">{{ __('Name') }}</label><input class="form-control" id="name" name="name" value="{{ old('name', $pack->name ?? '') }}" maxlength="255" required></div>
  <div class="col-md-2"><label class="form-label" for="version">{{ __('Version') }}</label><input class="form-control" id="version" name="version" value="{{ old('version', $pack->version ?? '1.0.0') }}" maxlength="50" required></div>
  <div class="col-md-3"><label class="form-label" for="market">{{ __('Market') }}</label><input class="form-control" id="market" name="market" value="{{ old('market', $pack->market ?? '') }}" maxlength="50"></div>
  <div class="col-md-3"><label class="form-label" for="language">{{ __('Language') }}</label><input class="form-control" id="language" name="language" value="{{ old('language', $pack->language ?? '') }}" maxlength="20"></div>
  <div class="col-md-3"><label class="form-label" for="license">{{ __('Licence') }}</label><input class="form-control" id="license" name="license" value="{{ old('license', $pack->license ?? '') }}" maxlength="100"></div>
  <div class="col-md-3"><label class="form-label" for="source_url">{{ __('Source address') }}</label><input class="form-control" type="url" id="source_url" name="source_url" value="{{ old('source_url', $pack->source_url ?? '') }}" maxlength="500"></div>
  <div class="col-12"><label class="form-label" for="authors">{{ __('Authors and reviewers') }}</label>
    <textarea class="form-control" id="authors" name="authors" rows="2" maxlength="5000" required>{{ old('authors', $pack->authors ?? '') }}</textarea>
    <div class="form-text">{{ __('Name the communities, subject experts and staff who wrote and reviewed the pack.') }}</div></div>
  <div class="col-12"><label class="form-label" for="description">{{ __('Description') }}</label><textarea class="form-control" id="description" name="description" rows="2" maxlength="5000">{{ old('description', $pack->description ?? '') }}</textarea></div>
  <div class="col-12"><label class="form-label" for="attribution">{{ __('Attribution') }}</label><textarea class="form-control" id="attribution" name="attribution" rows="2" maxlength="5000">{{ old('attribution', $pack->attribution ?? '') }}</textarea></div>
  <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $pack->is_active ?? true))><label class="form-check-label" for="is_active">{{ __('Active (used by scans)') }}</label></div></div>
  <div class="col-12"><button type="submit" class="btn atom-btn-white">{{ __('Save') }}</button></div>
</form>
@endsection
