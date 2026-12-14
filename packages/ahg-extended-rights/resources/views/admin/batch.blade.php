@extends('ahg-theme-b5::layout')

@section('title', __('Batch Rights Operations'))

@section('content')
<div class="container-fluid mt-3">
  @include('ahg-extended-rights::admin._sidebar')

  <h1><i class="fas fa-layer-group"></i> {{ __('Batch Rights Operations') }}</h1>

{{-- Cloned from PSIS extendedRights/batchSuccess.blade.php - preserves the 3-step structure --}}
<form method="POST" action="{{ route('ext-rights-admin.batch-store') }}" id="batch-rights-form">
  @csrf

  {{-- Step 1: Action Selection (PSIS radio buttons) --}}
  <div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">{{ __('1. Select Action') }}</h5></div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="batch_action" id="action_assign" value="assign" checked>
            <label class="form-check-label" for="action_assign">
              <strong>{{ __('Assign Rights') }}</strong><br>
              <small class="text-muted">{{ __('Apply rights to selected objects') }}</small>
            </label>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="batch_action" id="action_embargo" value="embargo">
            <label class="form-check-label" for="action_embargo">
              <strong>{{ __('Apply Embargo') }}</strong><br>
              <small class="text-muted">{{ __('Restrict access to selected objects') }}</small>
            </label>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-check">
            <input class="form-check-input" type="radio" name="batch_action" id="action_clear" value="clear">
            <label class="form-check-label" for="action_clear">
              <strong>{{ __('Clear Rights') }}</strong><br>
              <small class="text-muted">{{ __('Remove rights from selected objects') }}</small>
            </label>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Step 2: Object Selection (textarea + overwrite checkbox per PSIS) --}}
  <div class="card mb-4">
    <div class="card-header"><h5 class="mb-0">{{ __('2. Select Objects') }}</h5></div>
    <div class="card-body">
      <div class="mb-3">
        <label class="form-label" for="er_object_ids">{{ __('Object IDs (one per line or comma-separated)') }}</label>
        <textarea name="object_ids" id="er_object_ids" class="form-control" rows="4" placeholder="{{ __('123&#10;456&#10;789') }}" required>{{ old('object_ids') }}</textarea>
        <small class="text-muted">{{ __('Enter the IDs of the information objects to apply this batch operation to.') }}</small>
      </div>
      <div class="form-check">
        <input type="checkbox" name="overwrite" id="overwrite" value="1" class="form-check-input">
        <label class="form-check-label" for="overwrite">{{ __('Overwrite existing rights') }}</label>
      </div>
    </div>
  </div>

  {{-- Step 3: Rights Details (PSIS Assign Options) --}}
  <div id="assign_options" class="card mb-4">
    <div class="card-header"><h5 class="mb-0">{{ __('3. Rights Details') }}</h5></div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label" for="er_rights_statement_id">{{ __('Rights Statement') }}</label>
          <select name="rights_statement_id" id="er_rights_statement_id" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($rightsStatements ?? [] as $stmt)
              <option value="{{ $stmt->id }}">@if(!empty($stmt->code))[{{ $stmt->code }}] @endif{{ $stmt->name ?? '' }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="er_creative_commons_id">{{ __('Creative Commons License') }}</label>
          <select name="creative_commons_id" id="er_creative_commons_id" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($ccLicenses ?? [] as $cc)
              <option value="{{ $cc->id }}">@if(!empty($cc->code))[{{ $cc->code }}] @endif{{ $cc->name ?? '' }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label" for="er_rights_holder_id">{{ __('Rights holder') }}</label>
          <select name="rights_holder_id" id="er_rights_holder_id" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($donors ?? [] as $donor)
              <option value="{{ $donor->id }}">{{ $donor->name ?? __('Unknown') }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="er_copyright_notice">{{ __('Copyright Notice') }}</label>
          <input type="text" name="copyright_notice" id="er_copyright_notice" class="form-control" placeholder="&copy; {{ date('Y') }} ...">
        </div>
      </div>

      {{-- TK Labels checkbox grid --}}
      <div class="mb-3">
        <label class="form-label">{{ __('Traditional Knowledge Labels') }}</label>
        <div class="row">
          @foreach($tkLabels ?? [] as $tk)
            <div class="col-md-4 mb-2">
              <div class="form-check">
                <input type="checkbox" name="tk_label_ids[]" value="{{ $tk->id }}" class="form-check-input" id="tk_{{ $tk->id }}">
                <label class="form-check-label" for="tk_{{ $tk->id }}">
                  @if(!empty($tk->icon_url))
                    <img src="{{ $tk->icon_url }}" alt="" style="width:20px;height:20px;" class="me-1">
                  @endif
                  {{ $tk->name ?? $tk->code ?? '' }}
                </label>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>

  {{-- Embargo Options (hidden by default, shown via JS) --}}
  <div id="embargo_options" class="card mb-4" style="display:none;">
    <div class="card-header"><h5 class="mb-0">{{ __('Embargo Details') }}</h5></div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label" for="er_embargo_type">{{ __('Embargo Type') }}</label>
          <select name="embargo_type" id="er_embargo_type" class="form-select">
            @foreach($formOptions['embargo_type_options'] ?? [] as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="er_embargo_reason">{{ __('Reason') }}</label>
          <select name="embargo_reason" id="er_embargo_reason" class="form-select">
            <option value="">{{ __('-- Select --') }}</option>
            @foreach($formOptions['embargo_reason_options'] ?? [] as $value => $label)
              <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="er_embargo_end_date">{{ __('End Date (optional)') }}</label>
          <input type="date" name="embargo_end_date" id="er_embargo_end_date" class="form-control">
        </div>
      </div>
    </div>
  </div>

  {{-- Submit row --}}
  <div class="d-flex justify-content-between mb-4">
    <a href="{{ route('ext-rights-admin.index') }}" class="btn btn-secondary">
      <i class="fas fa-arrow-left me-1"></i>{{ __('Cancel') }}
    </a>
    <button type="submit" class="btn btn-primary" onclick="return confirm({{ \Illuminate\Support\Js::from(__('Apply batch operation to these objects?')) }})">
      <i class="fas fa-check me-1"></i>{{ __('Execute Batch Operation') }}
    </button>
  </div>
</form>

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
  document.querySelectorAll('input[name="batch_action"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
      var assignOptions = document.getElementById('assign_options');
      var embargoOptions = document.getElementById('embargo_options');
      if (this.value === 'assign') {
        assignOptions.style.display = 'block';
        embargoOptions.style.display = 'none';
      } else if (this.value === 'embargo') {
        assignOptions.style.display = 'none';
        embargoOptions.style.display = 'block';
      } else {
        assignOptions.style.display = 'none';
        embargoOptions.style.display = 'none';
      }
    });
  });
});
</script>
@endpush

</div>
@endsection
