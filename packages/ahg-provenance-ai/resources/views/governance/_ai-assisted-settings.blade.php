{{-- heratio#1805: settings for the "AI-assisted" marker on record pages. --}}
@php($m = $aiMarker)
<div class="card mb-4" id="ai-assisted-marker">
  <div class="card-header"><h2 class="h6 mb-0"><i class="fas fa-robot me-2" aria-hidden="true"></i>{{ __('AI-assisted marker on record pages') }}</h2></div>
  <div class="card-body">
    <p class="small text-muted">{{ __('A field whose current value came from an accepted AI suggestion is marked on the record page. It shows "AI-assisted" while the text is unchanged, "edited by a person" while it is still close to the suggestion, and nothing once a person has rewritten it. Staff always see the marker; this switch decides whether visitors do.') }}</p>
    <form method="post" action="{{ route('admin.governance.ai-assisted-marker') }}" class="row g-3">
      @csrf
      <div class="col-12 form-check ms-2">
        <input type="hidden" name="enabled" value="0">
        <input class="form-check-input" type="checkbox" name="enabled" value="1" id="aam-enabled" @checked($m['enabled'])>
        <label class="form-check-label" for="aam-enabled">{{ __('Show the marker to visitors') }}</label>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="aam-threshold">{{ __('Still AI-assisted when at least this similar') }}</label>
        <input class="form-control" type="number" step="0.01" min="0.5" max="0.99" name="threshold" id="aam-threshold" value="{{ old('threshold', $m['threshold']) }}" required>
        <div class="form-text">{{ __('0.5 to 0.99; default 0.8.') }}</div>
      </div>
      <div class="col-md-2">
        <label class="form-label" for="aam-locale">{{ __('Language code') }}</label>
        <input class="form-control" type="text" name="locale" id="aam-locale" value="{{ old('locale') }}" maxlength="10" placeholder="en">
        <div class="form-text">{{ __('Empty for the default wording; a code such as af for another language.') }}</div>
      </div>
      <div class="col-md-3">
        <label class="form-label" for="aam-label">{{ __('Wording, unchanged') }}</label>
        <input class="form-control" type="text" name="label" id="aam-label" maxlength="60" value="{{ old('label', $m['label']) }}" placeholder="{{ __('AI-assisted') }}">
      </div>
      <div class="col-md-4">
        <label class="form-label" for="aam-edited">{{ __('Wording, edited') }}</label>
        <input class="form-control" type="text" name="edited_label" id="aam-edited" maxlength="80" value="{{ old('edited_label', $m['edited_label']) }}" placeholder="{{ __('AI-assisted, edited by a person') }}">
      </div>
      <div class="col-12"><button class="btn btn-primary btn-sm" type="submit">{{ __('Save') }}</button></div>
    </form>
  </div>
</div>
