@extends('theme::layouts.1col')

@section('title', __('Batch Rights Assignment'))
@section('body-class', 'extended-rights batch')

@section('title-block')
  <h1 class="mb-0"><i class="fas fa-layer-group me-2"></i>{{ __('Batch Rights Assignment') }}</h1>
@endsection

@section('content')
<form method="post" action="{{ route('extended-rights.batch.store') }}" id="batch-rights-form">
  @csrf

  {{-- Action Selection --}}
  <div class="card mb-4">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h5 class="mb-0">{{ __('1. Select Action') }}</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="batch_action" id="action_assign" value="assign" checked>
            <label class="form-check-label" for="action_assign">
              <strong>{{ __('Assign Rights') }}</strong><br><small class="text-muted">{{ __('Apply rights to selected objects') }}</small></label>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="batch_action" id="action_embargo" value="embargo">
            <label class="form-check-label" for="action_embargo">
              <strong>{{ __('Apply Embargo') }}</strong><br><small class="text-muted">{{ __('Restrict access to selected objects') }}</small></label>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="batch_action" id="action_clear" value="clear">
            <label class="form-check-label" for="action_clear">
              <strong>{{ __('Clear Rights') }}</strong><br><small class="text-muted">{{ __('Remove rights from selected objects') }}</small></label>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Object Selection --}}
  <div class="card mb-4">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h5 class="mb-0">{{ __('2. Select Objects') }}</h5>
    </div>
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label" for="object_select">{{ __('Search and select objects') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
        <select name="object_ids[]" id="object_select" multiple required class="form-select">
          @foreach($topLevelRecords ?? [] as $record)
            <option value="{{ $record->id }}">
              {{ $record->title ?? __('Untitled') }}
              @if(!empty($record->identifier)) [{{ $record->identifier }}]@endif
            </option>
          @endforeach
        </select>
        <small class="text-muted">{{ __('Start typing to search for objects. Select multiple items.') }}</small>
      </div>
      <div class="form-check">
        <input type="checkbox" name="overwrite" id="overwrite" value="1" class="form-check-input">
        <label class="form-check-label" for="overwrite">{{ __('Overwrite existing rights') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
      </div>
    </div>
  </div>

  {{-- Rights Options --}}
  <div id="assign_options" class="card mb-4">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h5 class="mb-0">{{ __('3. Rights Details') }}</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="rights_statement_id" class="form-label">{{ __('Rights Statement') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
          <select name="rights_statement_id" id="rights_statement_id" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($rightsStatements ?? [] as $rs)
              <option value="{{ $rs->id }}">[{{ $rs->code }}] {{ $rs->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label for="creative_commons_id" class="form-label">{{ __('Creative Commons License') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
          <select name="creative_commons_id" id="creative_commons_id" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($ccLicenses ?? [] as $cc)
              <option value="{{ $cc->id }}">[{{ $cc->code }}] {{ $cc->name }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="rights_holder_id" class="form-label">{{ __('Rights Holder') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
          <select name="rights_holder_id" id="rights_holder_id" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($donors ?? [] as $donor)
              <option value="{{ $donor->id }}">{{ $donor->name ?? __('Unknown') }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label for="copyright_notice" class="form-label">{{ __('Copyright Notice') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
          <input type="text" name="copyright_notice" id="copyright_notice" class="form-control" placeholder="&copy; {{ date('Y') }} ...">
        </div>
      </div>

      {{-- TK Labels --}}
      <div class="mb-3">
        <label class="form-label">{{ __('Traditional Knowledge Labels') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <div class="row">
          @foreach($tkLabels ?? [] as $tk)
          <div class="col-md-4 mb-2">
            <div class="form-check">
              <input type="checkbox" name="tk_label_ids[]" value="{{ $tk->id }}" class="form-check-input" id="tk_{{ $tk->id }}">
              <label class="form-check-label" for="tk_{{ $tk->id }}">{{ $tk->name ?? $tk->code }}</label>
            </div>
          </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  {{-- Embargo Options --}}
  <div id="embargo_options" class="card mb-4" style="display:none;">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h5 class="mb-0">{{ __('Embargo Details') }}</h5>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="embargo_type" class="form-label">{{ __('Embargo Type') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
          <select name="embargo_type" id="embargo_type" class="form-select">
            @foreach($formOptions['embargo_type_options'] as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label for="embargo_reason" class="form-label">{{ __('Reason') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
          <select name="embargo_reason" id="embargo_reason" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($formOptions['embargo_reason_options'] as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label for="embargo_end_date" class="form-label">{{ __('End Date (optional)') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
          <input type="date" name="embargo_end_date" id="embargo_end_date" class="form-control">
        </div>
      </div>
    </div>
  </div>

  <section class="actions mb-3 nav gap-2" style="background-color:#495057;border-radius:.375rem;padding:1rem;">
    <a href="{{ route('extended-rights.dashboard') }}" class="btn atom-btn-outline-light"><i class="fas fa-arrow-left me-1"></i>{{ __('Cancel') }}</a>
    <button type="submit" class="btn atom-btn-outline-light"><i class="fas fa-check me-1"></i>{{ __('Execute Batch Operation') }}</button>
  </section>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
  var radios = document.querySelectorAll('input[name="batch_action"]');
  radios.forEach(function(radio) {
    radio.addEventListener('change', function() {
      document.getElementById('assign_options').style.display = this.value === 'assign' ? 'block' : 'none';
      document.getElementById('embargo_options').style.display = this.value === 'embargo' ? 'block' : 'none';
    });
  });
});
</script>
@endsection

@push('css')
<link href="/vendor/tom-select/2.2.2/tom-select.bootstrap5.min.css" rel="stylesheet">
@endpush
@push('js')
<script src="/vendor/tom-select/2.2.2/tom-select.complete.min.js"></script>
<script>['#object_select'].forEach(function (id) { new TomSelect(id, {maxOptions: 200, plugins: document.querySelector(id).multiple ? ['remove_button'] : []}); });</script>
@endpush
