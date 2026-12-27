{{-- Reparative review settings (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Reparative review settings'))

@section('content')
<h1>{{ __('Settings') }}</h1>
@include('reparative::_nav', ['here' => __('Settings')])

<form method="post" action="{{ route('reparative.settings.update') }}">
  @csrf @method('PUT')
  <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="ai_enabled" name="ai_enabled" value="1" @checked($aiEnabled)>
    <label class="form-check-label" for="ai_enabled">{{ __('Let a language model suggest a revision or note') }}</label>
    <div class="form-text">{{ __('Off by default. When on, the suggestion goes through the AHG AI gateway, is logged with a receipt and must be reviewed by a person. Records excluded from AI processing are never sent. When off, nothing is sent to any AI service.') }}</div></div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="blur_severe" name="blur_severe" value="1" @checked($blur)>
    <label class="form-check-label" for="blur_severe">{{ __('Blur severe terms in the queue until clicked') }}</label></div>
  <button type="submit" class="btn atom-btn-white">{{ __('Save') }}</button>
</form>
@endsection
