{{-- Depth pop-out settings (heratio#1857). --}}
@extends('theme::layouts.1col')
@section('title', __('Depth pop-out settings'))

@section('content')
<h1>{{ __('Settings') }}</h1>
@include('ahg-depth::_nav', ['here' => __('Settings')])

<form method="post" action="{{ route('depth.admin.settings.update') }}">
  @csrf @method('PUT')
  <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" @checked($enabled)>
    <label class="form-check-label" for="enabled">{{ __('Show the Depth view on record pages') }}</label>
    <div class="form-text">{{ __('Off by default. Only images with an accepted depth map get a Depth mode.') }}</div></div>
  <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="ai_enabled" name="ai_enabled" value="1" @checked($aiEnabled)>
    <label class="form-check-label" for="ai_enabled">{{ __('Make depth maps through the AHG AI gateway') }}</label>
    <div class="form-text">{{ __('Off by default. Work runs between 06:00 and 18:00 SAST only. Records that opted out of AI, restricted, embargoed or redacted images are never sent. When off, nothing is sent to any AI service.') }}</div></div>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="require_review" name="require_review" value="1" @checked($requireReview)>
    <label class="form-check-label" for="require_review">{{ __('Show a depth map made by AI only after an archivist accepts it') }}</label></div>

  <div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="gateway_path">{{ __('Gateway depth route') }}</label>
      <input class="form-control @error('gateway_path') is-invalid @enderror" id="gateway_path" name="gateway_path" value="{{ old('gateway_path', $path) }}" required maxlength="191">
      @error('gateway_path')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <div class="form-text">{{ __('Path on the AI gateway host. The gateway address and key come from the AI services settings.') }}</div></div>
    <div class="col-md-6"><label class="form-label" for="model">{{ __('Depth model') }}</label>
      <input class="form-control @error('model') is-invalid @enderror" id="model" name="model" value="{{ old('model', $model) }}" required maxlength="191">
      @error('model')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <div class="form-text">{{ __('Its licence must allow commercial use. The small Depth Anything V2 model is Apache-2.0; the larger ones are not.') }}</div></div>
    <div class="col-md-6"><label class="form-label" for="licences">{{ __('Allowed model licences') }}</label>
      <input class="form-control @error('licences') is-invalid @enderror" id="licences" name="licences" value="{{ old('licences', $licences) }}" required maxlength="500">
      @error('licences')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <div class="form-text">{{ __('SPDX ids separated by commas. A map from a model under any other licence is refused.') }}</div></div>
    <div class="col-md-6"><label class="form-label" for="text_threshold">{{ __('Text-heavy above (characters of recognised text)') }}</label>
      <input type="number" class="form-control @error('text_threshold') is-invalid @enderror" id="text_threshold" name="text_threshold" value="{{ old('text_threshold', $threshold) }}" min="0" max="100000" required>
      @error('text_threshold')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-12"><label class="form-label" for="exclude_terms">{{ __('Exclude records with these levels of description or genres') }}</label>
      <input class="form-control @error('exclude_terms') is-invalid @enderror" id="exclude_terms" name="exclude_terms" value="{{ old('exclude_terms', $terms) }}" maxlength="2000">
      @error('exclude_terms')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-4"><label class="form-label" for="strength">{{ __('Movement strength (5-100)') }}</label>
      <input type="number" class="form-control @error('strength') is-invalid @enderror" id="strength" name="strength" value="{{ old('strength', $strength) }}" min="5" max="100" required>
      @error('strength')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-4"><label class="form-label" for="batch_limit">{{ __('Most maps per scheduled run') }}</label>
      <input type="number" class="form-control @error('batch_limit') is-invalid @enderror" id="batch_limit" name="batch_limit" value="{{ old('batch_limit', $batchLimit) }}" min="1" max="5000" required>
      @error('batch_limit')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-4"><label class="form-label" for="max_upload_kb">{{ __('Largest uploaded depth map (KB)') }}</label>
      <input type="number" class="form-control @error('max_upload_kb') is-invalid @enderror" id="max_upload_kb" name="max_upload_kb" value="{{ old('max_upload_kb', $maxKb) }}" min="64" max="51200" required>
      @error('max_upload_kb')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
  </div>
  <button type="submit" class="btn atom-btn-white mt-3">{{ __('Save') }}</button>
</form>
@endsection
