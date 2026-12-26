{{--
  heratio#1853 - Listen voices: which AI gateway voice reads each language.

  A language with no voice is not read aloud; the player says so instead of
  using a voice made for another language.

  @copyright  Johan Pieterse / Plain Sailing Information Systems
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.1col')
@section('title', __('Listen voices'))
@section('body-class', 'admin ai-services listen-voices')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="mb-0"><i class="fas fa-volume-up" aria-hidden="true"></i> {{ __('Listen voices') }}</h1>
  <a href="{{ route('admin.ai.index') }}" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('Back to AI Services') }}
  </a>
</div>

<p class="text-muted">{{ __('Choose the AI gateway voice that reads each language aloud on description pages. Use the voice name the gateway publishes for that language. A language left without a voice is not read aloud: visitors see a message instead, so text is never read in a voice made for another language. Clear a voice to remove it.') }}</p>

@if(session('status'))
<div class="alert alert-success" role="status">{{ session('status') }}</div>
@endif
@if($errors->any())
<div class="alert alert-danger" role="alert">
  <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif

@php($mapped = collect($voices)->keyBy('culture'))
<form method="post" action="{{ route('admin.ai.listen.voices.save') }}">
  @csrf
  <table class="table table-bordered table-sm align-middle">
    <caption class="visually-hidden">{{ __('Voice for each language') }}</caption>
    <thead>
      <tr>
        <th scope="col">{{ __('Language') }}</th>
        <th scope="col">{{ __('Code') }}</th>
        <th scope="col">{{ __('Gateway voice') }}</th>
        <th scope="col">{{ __('Note') }}</th>
        <th scope="col">{{ __('Active') }}</th>
      </tr>
    </thead>
    <tbody>
      @foreach($cultures as $code => $name)
        @php($row = $mapped->get($code))
        <tr>
          <td>{{ $name }}</td>
          <td><code>{{ $code }}</code><input type="hidden" name="rows[{{ $loop->index }}][culture]" value="{{ $code }}"></td>
          <td><input type="text" class="form-control form-control-sm" name="rows[{{ $loop->index }}][voice]" value="{{ old('rows.'.$loop->index.'.voice', $row->voice ?? '') }}" aria-label="{{ __('Gateway voice for :language', ['language' => $name]) }}" maxlength="191"></td>
          <td><input type="text" class="form-control form-control-sm" name="rows[{{ $loop->index }}][note]" value="{{ $row->note ?? '' }}" aria-label="{{ __('Note for :language', ['language' => $name]) }}" maxlength="255"></td>
          <td class="text-center">
            <input type="hidden" name="rows[{{ $loop->index }}][is_active]" value="0">
            <input type="checkbox" class="form-check-input" name="rows[{{ $loop->index }}][is_active]" value="1" @checked(! $row || $row->is_active) aria-label="{{ __('Voice for :language is active', ['language' => $name]) }}">
          </td>
        </tr>
      @endforeach
      @php($next = count($cultures))
      <tr>
        <td>{{ __('Another language') }}</td>
        <td><input type="text" class="form-control form-control-sm" name="rows[{{ $next }}][culture]" placeholder="tn" aria-label="{{ __('Language code') }}" maxlength="16"></td>
        <td><input type="text" class="form-control form-control-sm" name="rows[{{ $next }}][voice]" aria-label="{{ __('Gateway voice') }}" maxlength="191"></td>
        <td><input type="text" class="form-control form-control-sm" name="rows[{{ $next }}][note]" aria-label="{{ __('Note') }}" maxlength="255"></td>
        <td class="text-center"><input type="hidden" name="rows[{{ $next }}][is_active]" value="1">{{ __('Yes') }}</td>
      </tr>
    </tbody>
  </table>
  <button type="submit" class="btn btn-primary">{{ __('Save voices') }}</button>
</form>
@endsection
