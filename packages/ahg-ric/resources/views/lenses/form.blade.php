{{-- heratio#1798 - make or revise a lens: from the form, or from an exchanged CDKR definition (JSON). --}}
@extends('theme::layouts.1col')
@section('title', $lens ? __('Revise lens') : __('New lens'))

@section('content')
<div class="container-fluid py-3" style="max-width:960px">
  <h1 class="h4">{{ $lens ? __('Revise lens') : __('New lens') }}</h1>
  @if ($preset)
    <p class="text-muted">{{ __('Started from the preset: :name. Every choice below can be changed.', ['name' => __($presets[$preset] ?? $preset)]) }}</p>
  @endif
  @if ($lens)
    <p class="text-muted">{{ __('Saving keeps a new revision. Earlier revisions and their results stay as they were.') }}</p>
  @endif
  @include('ahg-ric::lenses._alerts')

  <form method="post" action="{{ $lens ? route('ric.lenses.update', $lens->id) : route('ric.lenses.store') }}">
    @csrf
    <input type="hidden" name="preset" value="{{ $preset }}">

    <div class="mb-3">
      <label for="lens-title" class="form-label">{{ __('Title') }}</label>
      <input id="lens-title" name="title" class="form-control" maxlength="500" value="{{ old('title', $definition['title'] ?? '') }}">
    </div>
    <div class="mb-3">
      <label for="lens-purpose" class="form-label">{{ __('Purpose') }}</label>
      <textarea id="lens-purpose" name="purpose" class="form-control" rows="2" maxlength="5000">{{ old('purpose', $definition['purpose'] ?? '') }}</textarea>
    </div>
    <div class="mb-3">
      <label for="lens-seeds" class="form-label">{{ __('Starting points') }}</label>
      <textarea id="lens-seeds" name="seeds" class="form-control" rows="3" aria-describedby="lens-seeds-help">{{ old('seeds', $seedText) }}</textarea>
      <div id="lens-seeds-help" class="form-text">{{ __('One per line: a record or authority slug, an object id, or a RiC identifier of this catalogue.') }}</div>
    </div>

    <fieldset class="mb-3">
      <legend class="form-label fs-6">{{ __('Relation types to follow') }}</legend>
      <div class="row row-cols-1 row-cols-md-3" style="max-height:260px;overflow:auto">
        @foreach ($predicates as $iri => $phrase)
          <div class="col form-check">
            <input class="form-check-input" type="checkbox" name="predicates[]" value="{{ $iri }}" id="p-{{ md5($iri) }}" @checked(in_array($iri, old('predicates', $definition['predicates'] ?? []), true))>
            <label class="form-check-label" for="p-{{ md5($iri) }}">{{ $phrase }}</label>
          </div>
        @endforeach
      </div>
    </fieldset>

    <div class="row mb-3">
      <div class="col-md-6">
        <label for="lens-direction" class="form-label">{{ __('Direction') }}</label>
        <select id="lens-direction" name="direction" class="form-select">
          @foreach ($directions as $code => $label)
            <option value="{{ $code }}" @selected(old('direction', $definition['direction'] ?? '') === $code)>{{ __($label) }}</option>
          @endforeach
        </select>
      </div>
      <div class="col-md-6">
        <label for="lens-depth" class="form-label">{{ __('Depth (0 to 3 steps)') }}</label>
        <input id="lens-depth" type="number" name="depth" min="0" max="3" class="form-control" value="{{ old('depth', $definition['depth'] ?? 1) }}">
      </div>
    </div>

    <fieldset class="mb-3">
      <legend class="form-label fs-6">{{ __('Entity types to keep (none ticked keeps every type)') }}</legend>
      @foreach ($entityTypes as $type)
        @php $iri = \AhgRic\Lens\LensDefinition::iri($type); @endphp
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="checkbox" name="entityTypes[]" value="{{ $iri }}" id="t-{{ md5($iri) }}" @checked(in_array($iri, old('entityTypes', $definition['entityTypes'] ?? []), true))>
          <label class="form-check-label" for="t-{{ md5($iri) }}">{{ $type }}</label>
        </div>
      @endforeach
    </fieldset>

    <div class="row mb-3">
      <fieldset class="col-md-6">
        <legend class="form-label fs-6">{{ __('Assertion kinds that count') }}</legend>
        @foreach ($kinds as $code => $label)
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="assertionKinds[]" value="{{ $code }}" id="k-{{ $code }}" @checked(in_array($code, old('assertionKinds', $definition['assertionKinds'] ?? []), true))>
            <label class="form-check-label" for="k-{{ $code }}">{{ __($label) }}</label>
          </div>
        @endforeach
      </fieldset>
      <fieldset class="col-md-6">
        <legend class="form-label fs-6">{{ __('Review statuses that count') }}</legend>
        @foreach ($reviews as $code => $label)
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="reviewStatuses[]" value="{{ $code }}" id="r-{{ $code }}" @checked(in_array($code, old('reviewStatuses', $definition['reviewStatuses'] ?? []), true))>
            <label class="form-check-label" for="r-{{ $code }}">{{ __($label) }}</label>
          </div>
        @endforeach
      </fieldset>
    </div>

    <fieldset class="row mb-3">
      <legend class="form-label fs-6">{{ __('Limits (blank for the default)') }}</legend>
      @foreach (['nodes' => __('Entities'), 'edges' => __('Relations'), 'seconds' => __('Seconds')] as $key => $label)
        <div class="col-md-4">
          <label for="limit-{{ $key }}" class="form-label">{{ $label }}</label>
          <input id="limit-{{ $key }}" type="number" min="1" max="{{ $ceiling[$key] }}" name="limits[{{ $key }}]" class="form-control"
                 placeholder="{{ $defaults[$key] }}" value="{{ old('limits.'.$key, $definition['limits'][$key] ?? '') }}">
        </div>
      @endforeach
    </fieldset>

    <details class="mb-3">
      <summary>{{ __('Or paste a lens definition (JSON)') }}</summary>
      <label for="lens-json" class="form-label mt-2">{{ __('Lens definition (CDKR exchange form, schemaVersion 1). When filled in, it is used instead of the form above.') }}</label>
      <textarea id="lens-json" name="definition_json" class="form-control font-monospace" rows="8">{{ old('definition_json') }}</textarea>
    </details>

    <button type="submit" class="btn btn-primary">{{ __('Keep lens') }}</button>
    <a href="{{ $lens ? route('ric.lenses.show', $lens->id) : route('ric.lenses.index') }}" class="btn btn-link">{{ __('Cancel') }}</a>
  </form>
</div>
@endsection
