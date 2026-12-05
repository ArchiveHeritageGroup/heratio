{{--
  Heratio - AI Condition / Model Training page
  Copyright (c) 2026 Johan Pieterse / Plain Sailing (Pty) Ltd
  Licensed under the GNU Affero General Public License v3.0 (AGPL-3.0)
  Cloned from PSIS ahgAiConditionPlugin/templates/trainingSuccess.php
--}}
@extends('theme::layouts.2col')

@section('title', __('Model Training'))
@section('body-class', 'ai ai-condition ai-condition-training')

@section('sidebar')
  <div class="sidebar-content">
    <div class="card mb-3">
      <div class="card-header bg-info text-white py-2">
        <h6 class="mb-0"><i class="fas fa-brain me-1"></i>{{ __('Model Training') }}</h6>
      </div>
      <div class="card-body py-2 small">
        <p class="text-muted mb-2">{{ __('Package confirmed condition assessments as training data for the damage detection model.') }}</p>
        <a href="{{ route('admin.ai.condition.dashboard') }}" class="btn btn-sm btn-outline-secondary w-100 mb-2">
          <i class="fas fa-cog me-1"></i>{{ __('Back to Settings') }}
        </a>
        <a href="{{ route('admin.ai.condition.browse') }}" class="btn btn-sm btn-outline-primary w-100">
          <i class="fas fa-list me-1"></i>{{ __('Browse Assessments') }}
        </a>
      </div>
    </div>
  </div>
@endsection

@section('title-block')
  <h1 class="h3 mb-0"><i class="fas fa-brain me-2"></i>{{ __('Model Training') }}</h1>
  <p class="text-muted small mb-3">{{ __('Training data packages from confirmed assessments') }}</p>
@endsection

@section('content')
  @if(session('notice'))<div class="alert alert-success">{{ session('notice') }}</div>@endif
  @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

  {{-- Training itself cannot be started here: the AI gateway has no training
       endpoint for the condition model (ConditionTrainingService::trainerAvailable).
       What works locally: the eligibility summary and dataset packages. --}}
  <div class="alert alert-info small" id="trainerNote">
    <i class="fas fa-info-circle me-1"></i>{{ __('Starting a training run from Heratio is not available: the AI gateway has no training endpoint for the condition model yet. You can package the confirmed assessments as a dataset and download it to train the model elsewhere.') }}
  </div>

  <div class="card mb-3">
    <div class="card-header py-2"><h6 class="mb-0"><i class="fas fa-filter me-1"></i>{{ __('Training Eligibility') }}</h6></div>
    <div class="card-body" id="eligibilityBody">
      <div class="text-center text-muted small py-3"><i class="fas fa-spinner fa-spin me-1"></i>{{ __('Loading...') }}</div>
    </div>
    <div class="card-footer small text-muted">
      {{ __('Only confirmed assessments are used. ConAss assessments and ConAss photos are never included. Records under a cultural protocol, rights policy, embargo or security classification are left out. A client\'s assessments need an approved consent (Settings > AI Condition); images go in only when the consent covers images.') }}
    </div>
  </div>

  <div class="card mb-3">
    <div class="card-header py-2 d-flex justify-content-between align-items-center">
      <h6 class="mb-0"><i class="fas fa-database me-1"></i>{{ __('Dataset Packages') }}</h6>
      <form method="POST" action="{{ route('admin.ai.condition.api.training.datasets.build') }}" class="m-0">
        @csrf
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-box me-1"></i>{{ __('Package Eligible Assessments') }}</button>
      </form>
    </div>
    <div class="card-body p-0" id="datasetsBody">
      <div class="p-3 text-center text-muted small"><i class="fas fa-spinner fa-spin me-1"></i>{{ __('Loading datasets...') }}</div>
    </div>
  </div>
@endsection

@push('js')
<script>
(function() {
  var URLS = {
    status:   '{{ route('admin.ai.condition.api.training.status') }}',
    datasets: '{{ route('admin.ai.condition.api.training.datasets') }}',
    download: '{{ route('admin.ai.condition.api.training.datasets.download', ['id' => '__ID__']) }}'
  };
  var T = {
    eligible: @json(__('Eligible assessments')),
    withImages: @json(__('With images')),
    conass: @json(__('Left out: ConAss')),
    restricted: @json(__('Left out: restricted records')),
    noConsent: @json(__('Left out: no approved consent')),
    noData: @json(__('Left out: no damage data')),
    none: @json(__('No dataset packages yet.')),
    name: @json(__('Name')), assessments: @json(__('Assessments')), images: @json(__('Images')),
    created: @json(__('Created')), download: @json(__('Download')), missing: @json(__('File missing')),
    error: @json(__('Could not load this section.'))
  };
  function esc(v) { var d = document.createElement('div'); d.textContent = v == null ? '' : String(v); return d.innerHTML; }

  fetch(URLS.status, {headers: {'Accept': 'application/json'}})
    .then(function(r) { return r.json(); })
    .then(function(res) {
      var d = res.data || {}, x = d.excluded || {};
      var rows = [[T.eligible, d.eligible], [T.withImages, d.with_images], [T.conass, x.conass], [T.restricted, x.restricted], [T.noConsent, x.no_consent], [T.noData, x.no_damage_data]];
      document.getElementById('eligibilityBody').innerHTML = '<table class="table table-sm table-borderless mb-0 small">'
        + rows.map(function(r) { return '<tr><td class="text-muted">' + esc(r[0]) + '</td><td><strong>' + esc(r[1] || 0) + '</strong></td></tr>'; }).join('')
        + '</table>';
    })
    .catch(function() { document.getElementById('eligibilityBody').innerHTML = '<div class="text-danger small">' + esc(T.error) + '</div>'; });

  fetch(URLS.datasets, {headers: {'Accept': 'application/json'}})
    .then(function(r) { return r.json(); })
    .then(function(res) {
      var el = document.getElementById('datasetsBody'), list = res.data || [];
      if (!list.length) { el.innerHTML = '<div class="p-3 text-center text-muted small">' + esc(T.none) + '</div>'; return; }
      el.innerHTML = '<div class="table-responsive"><table class="table table-sm table-hover align-middle mb-0"><thead class="table-light"><tr>'
        + '<th>' + esc(T.name) + '</th><th class="text-center">' + esc(T.assessments) + '</th><th class="text-center">' + esc(T.images) + '</th><th>' + esc(T.created) + '</th><th class="text-end"></th></tr></thead><tbody>'
        + list.map(function(ds) {
            return '<tr><td>' + esc(ds.name) + '<div class="small text-muted"><code>' + esc((ds.sha256 || '').slice(0, 16)) + '</code></div></td>'
              + '<td class="text-center">' + esc(ds.assessment_count) + '</td><td class="text-center">' + esc(ds.image_count) + '</td>'
              + '<td class="small">' + esc(ds.created_at) + '</td><td class="text-end">'
              + (ds.available ? '<a class="btn btn-sm btn-outline-primary" href="' + URLS.download.replace('__ID__', encodeURIComponent(ds.id)) + '"><i class="fas fa-download me-1"></i>' + esc(T.download) + '</a>' : '<span class="small text-muted">' + esc(T.missing) + '</span>')
              + '</td></tr>';
          }).join('')
        + '</tbody></table></div>';
    })
    .catch(function() { document.getElementById('datasetsBody').innerHTML = '<div class="p-3 text-danger small">' + esc(T.error) + '</div>'; });
})();
</script>
@endpush
