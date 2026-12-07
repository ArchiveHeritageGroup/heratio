@extends('theme::layouts.1col')
@php
  $editing = !empty($valuation);
  $v = fn ($field, $default = '') => old($field, $editing ? ($valuation->{$field} ?? $default) : $default);
  $currentChecked = old('_submitted') ? (bool) old('is_current') : ($editing ? (bool) ($valuation->is_current ?? 0) : true);
  $defaultCurrency = array_key_first($currencyOptions ?? []) ?? '';
@endphp
@section('title', $editing ? __('Edit Valuation') : __('Create Valuation'))
@section('body-class', 'gallery create-valuation')
@section('title-block')<h1 class="mb-0">{{ $editing ? __('Edit Valuation') : __('Create Valuation') }}</h1>@endsection
@section('content')
@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
@endif
<form method="post" action="{{ $editing ? route('gallery.valuations.update', $valuation->id) : route('gallery.valuations.store') }}" autocomplete="off">@csrf
<input type="hidden" name="_submitted" value="1">
<div class="card mb-4"><div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Artwork') }}</h5></div>
<div class="card-body">
  <input type="hidden" name="object_id" id="object_id" value="{{ $artwork->id ?? '' }}">
  <div id="artwork-chosen" class="mb-2 {{ $artwork ? '' : 'd-none' }}">
    <strong id="artwork-chosen-label">@if($artwork){{ $artwork->title ?: __('[Untitled]') }}@if($artwork->identifier) ({{ $artwork->identifier }})@endif @endif</strong>
    <button type="button" class="btn btn-sm atom-btn-white ms-2" id="artwork-change">{{ __('Change') }}</button>
  </div>
  <div id="artwork-search-box" class="{{ $artwork ? 'd-none' : '' }}">
    <label for="artwork-search" class="form-label">{{ __('Find the artwork by title or identifier') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
    <input type="search" id="artwork-search" class="form-control" placeholder="{{ __('Type at least two letters') }}" aria-describedby="artwork-search-help">
    <div id="artwork-search-help" class="form-text">{{ __('Only gallery artworks are listed. Click one to choose it.') }}</div>
    <div id="artwork-results" class="list-group mt-2" role="listbox" aria-label="{{ __('Matching artworks') }}"></div>
  </div>
</div></div>

<div class="card mb-4"><div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Valuation Details') }}</h5></div>
<div class="card-body"><div class="row">
  <div class="col-md-6 mb-3"><label for="valuation_type" class="form-label">{{ __('Valuation Type') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
    <select name="valuation_type" id="valuation_type" class="form-select" required>
      @include('ahg-core::components.dropdown-options', ['options' => $typeOptions ?? [], 'selected' => $v('valuation_type', 'insurance')])
    </select></div>
  <div class="col-md-4 mb-3"><label for="value_amount" class="form-label">{{ __('Value') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label><input type="number" name="value_amount" id="value_amount" class="form-control" step="0.01" min="0" required value="{{ $v('value_amount') }}"></div>
  <div class="col-md-2 mb-3"><label for="currency" class="form-label">{{ __('Currency') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
    <select name="currency" id="currency" class="form-select" required>
      @include('ahg-core::components.dropdown-options', ['options' => $currencyOptions ?? [], 'selected' => $v('currency', $defaultCurrency)])
    </select></div>
  <div class="col-md-6 mb-3"><label for="valuation_date" class="form-label">{{ __('Valuation Date') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label><input type="date" name="valuation_date" id="valuation_date" class="form-control" required value="{{ $v('valuation_date', date('Y-m-d')) }}"></div>
  <div class="col-md-6 mb-3"><label for="valid_until" class="form-label">{{ __('Valid Until') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label><input type="date" name="valid_until" id="valid_until" class="form-control" value="{{ $v('valid_until') }}"></div>
  <div class="col-md-6 mb-3"><label for="appraiser_name" class="form-label">{{ __('Appraiser') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label><input type="text" name="appraiser_name" id="appraiser_name" class="form-control" maxlength="255" value="{{ $v('appraiser_name') }}"></div>
  <div class="col-md-6 mb-3"><label for="appraiser_organization" class="form-label">{{ __('Appraiser organisation') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label><input type="text" name="appraiser_organization" id="appraiser_organization" class="form-control" maxlength="255" value="{{ $v('appraiser_organization') }}"></div>
  <div class="col-12 mb-3"><label for="notes" class="form-label">{{ __('Notes') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label><textarea name="notes" id="notes" class="form-control" rows="3">{{ $v('notes') }}</textarea></div>
  <div class="col-12 mb-1"><div class="form-check">
    <input type="checkbox" class="form-check-input" name="is_current" id="is_current" value="1" {{ $currentChecked ? 'checked' : '' }}>
    <label class="form-check-label" for="is_current">{{ __('This is the current valuation of the artwork') }}</label>
    <div class="form-text">{{ __('The current valuation is the one counted in the gallery total. Ticking it here un-ticks the artwork\'s other valuations.') }}</div>
  </div></div>
</div></div></div>
<section class="actions mb-3 nav gap-2" style="background-color:#495057;border-radius:.375rem;padding:1rem;"><a href="{{ $artwork ? route('gallery.valuations', ['object_id' => $artwork->id]) : route('gallery.valuations') }}" class="btn atom-btn-outline-light">{{ __('Cancel') }}</a><button type="submit" class="btn atom-btn-outline-light">{{ __('Save') }}</button></section>
</form>
<script nonce="{{ csp_nonce() }}">
(function () {
  var input = document.getElementById('artwork-search'), list = document.getElementById('artwork-results'),
      hidden = document.getElementById('object_id'), chosen = document.getElementById('artwork-chosen'),
      chosenLabel = document.getElementById('artwork-chosen-label'), box = document.getElementById('artwork-search-box'),
      url = @json(route('gallery.valuations.search-artworks')), timer = null;
  document.getElementById('artwork-change').addEventListener('click', function () {
    hidden.value = ''; chosen.classList.add('d-none'); box.classList.remove('d-none'); input.focus();
  });
  input.addEventListener('input', function () {
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) { list.innerHTML = ''; return; }
    timer = setTimeout(function () {
      fetch(url + '?q=' + encodeURIComponent(q), {headers: {'Accept': 'application/json'}, credentials: 'same-origin'})
        .then(function (r) { return r.json(); })
        .then(function (data) {
          list.innerHTML = '';
          (data.results || []).forEach(function (row) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'list-group-item list-group-item-action'; b.setAttribute('role', 'option');
            b.textContent = (row.title || @json(__('[Untitled]'))) + (row.identifier ? ' (' + row.identifier + ')' : '');
            b.addEventListener('click', function () {
              hidden.value = row.id; chosenLabel.textContent = b.textContent;
              chosen.classList.remove('d-none'); box.classList.add('d-none'); list.innerHTML = '';
            });
            list.appendChild(b);
          });
          if (!list.children.length) { list.innerHTML = '<div class="list-group-item text-muted">' + @json(__('No gallery artwork matches.')) + '</div>'; }
        });
    }, 250);
  });
})();
</script>
@endsection
