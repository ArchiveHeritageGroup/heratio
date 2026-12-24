@extends('theme::layouts.1col')
@section('title', __('Condition Report - :title', ['title' => $io->title ?? '']))
@section('body-class', 'condition show')

@php
  // Photo types from the Dropdown Manager (condition_photo_type), passed in.
  $photoTypes = $labels['photoTypes'] ?? [
      'overall' => 'Overall View',
      'detail'  => 'Detail',
      'damage'  => 'Damage',
      'before'  => 'Before Treatment',
      'after'   => 'After Treatment',
      'other'   => 'Other',
  ];
  $reportService = $labels['service'] ?? null;
  // Where the upload form posts: a report's own photo route, or the check's.
  // Null when this page takes no uploads (a ConAss check).
  $uploadUrl = $uploadUrl ?? null;
  $can = $can ?? ['create' => false, 'update' => false, 'delete' => false];
  $assessor = $report->assessor_user_id
      ? (\Illuminate\Support\Facades\DB::table('user')->where('id', $report->assessor_user_id)->value('username') ?? 'User #' . $report->assessor_user_id)
      : '-';
  $ratingColors = [
      'excellent' => 'success', 'good' => 'success',
      'fair' => 'warning', 'poor' => 'danger', 'critical' => 'dark',
  ];
  $ratingColor = $ratingColors[strtolower($report->overall_rating ?? '')] ?? 'secondary';
@endphp

@section('content')
<div class="container py-3">

  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
      @if($io)
        <li class="breadcrumb-item"><a href="{{ route('informationobject.show', $io->slug) }}">{{ $io->title ?? '' }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('io.condition', $io->slug) }}">{{ __('Condition') }}</a></li>
      @else
        <li class="breadcrumb-item">{{ __('Deleted record') }}</li>
      @endif
      <li class="breadcrumb-item active">{{ ($report->source ?? null) === 'spectrum' ? __('Check #:id', ['id' => $report->id]) : __('Report #:id', ['id' => $report->id]) }}</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0"><i class="fas fa-clipboard-check me-2"></i>{{ __('Condition Report') }}</h1>
    <div class="d-flex gap-2">
      @if(! empty($can['delete']))
        <form method="POST" action="{{ route('io.condition.destroy', $report->id) }}"
              onsubmit="return confirm(@js(__('Delete this condition report with its damages and photos? This cannot be undone.')));">
          @csrf
          <button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('Delete report') }}</button>
        </form>
      @endif
      <a href="{{ $io ? route('io.condition', $io->slug) : url()->previous() }}" class="btn atom-btn-white">
        <i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}
      </a>
    </div>
  </div>

  @unless($io)
    {{-- The record was deleted; its condition reports are kept and stay readable. --}}
    <div class="alert alert-warning" role="status" id="condition-record-deleted">{{ __('The record this report belongs to has been deleted. The report is kept for reference.') }}</div>
  @endunless

  {{-- Report Summary --}}
  <div class="card mb-4">
    <div class="card-header" style="background:var(--ahg-primary);color:#fff">
      <i class="fas fa-star me-1"></i> {{ __('Report Summary') }}
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-md-3">
          <strong>{{ __('Assessment Date') }}</strong>
          <p class="mb-0">{{ $report->assessment_date ?? '-' }}</p>
        </div>
        <div class="col-md-3">
          <strong>{{ __('Overall Rating') }}</strong>
          <p class="mb-0"><span class="badge bg-{{ $ratingColor }} fs-6">{{ $reportService ? $reportService->ratingLabel($report->overall_rating ?? null) : ucfirst($report->overall_rating ?? '-') }}</span></p>
        </div>
        <div class="col-md-3">
          <strong>{{ __('Context') }}</strong>
          <p class="mb-0">{{ $reportService ? $reportService->contextLabel($report->context ?? null) : ucfirst($report->context ?? '-') }}</p>
        </div>
        <div class="col-md-3">
          <strong>{{ __('Assessor') }}</strong>
          <p class="mb-0">{{ $assessor }}</p>
        </div>
      </div>
      <div class="row g-3 mt-2">
        <div class="col-md-3">
          <strong>{{ __('Priority') }}</strong>
          <p class="mb-0">{{ $reportService ? $reportService->priorityLabel($report->priority ?? null) : ucfirst($report->priority ?? '-') }}</p>
        </div>
        <div class="col-md-3">
          <strong>{{ __('Next Check') }}</strong>
          <p class="mb-0">{{ $report->next_check_date ?? '-' }}</p>
        </div>
      </div>
    </div>
  </div>

  {{-- Notes --}}
  @if($report->summary || $report->recommendations || $report->environmental_notes || $report->handling_notes || $report->display_notes || $report->storage_notes)
    <div class="card mb-4">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">
        <i class="fas fa-sticky-note me-1"></i> {{ __('Notes') }}
      </div>
      <div class="card-body">
        @if($report->summary)
          <div class="mb-3">
            <strong>{{ __('Summary') }}</strong>
            <p>{{ $report->summary }}</p>
          </div>
        @endif
        @if($report->recommendations)
          <div class="mb-3">
            <strong>{{ __('Treatment Recommendations') }}</strong>
            <p>{{ $report->recommendations }}</p>
          </div>
        @endif
        <div class="row">
          @foreach(['environmental_notes' => __('Environmental Notes'), 'handling_notes' => __('Handling Notes'), 'display_notes' => __('Display Notes'), 'storage_notes' => __('Storage Notes')] as $field => $label)
            @if($report->$field)
              <div class="col-md-6 mb-3">
                <strong>{{ $label }}</strong>
                <p class="mb-0">{{ $report->$field }}</p>
              </div>
            @endif
          @endforeach
        </div>
      </div>
    </div>
  @endif

  {{-- Damages --}}
  @if($damages->isNotEmpty())
    <div class="card mb-4">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">
        <i class="fas fa-exclamation-triangle me-1"></i> {{ __('Damage Records (:count)', ['count' => $damages->count()]) }}
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-bordered table-striped mb-0">
            <thead>
              <tr><th>{{ __('Type') }}</th><th>{{ __('Location') }}</th><th>{{ __('Severity') }}</th><th>{{ __('Description') }}</th><th>{{ __('Treatment') }}</th></tr>
            </thead>
            <tbody>
              @foreach($damages as $dmg)
                <tr>
                  <td>{{ $reportService ? $reportService->damageTypeLabel($dmg->damage_type ?? null) : ($dmg->damage_type ?? '-') }}</td>
                  <td>{{ $dmg->location ?? '-' }}</td>
                  <td>
                    @php $sevColor = ['minor'=>'info','moderate'=>'warning','severe'=>'danger','critical'=>'dark'][$dmg->severity ?? ''] ?? 'secondary'; @endphp
                    <span class="badge bg-{{ $sevColor }}">{{ $reportService ? $reportService->severityLabel($dmg->severity ?? null) : ucfirst($dmg->severity ?? '-') }}</span>
                  </td>
                  <td>{{ $dmg->description ?? '' }}</td>
                  <td>{{ $dmg->treatment_notes ?? '' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  @endif

  {{-- Photos --}}
  <div class="card mb-4" id="photos">
    <div class="card-header d-flex justify-content-between align-items-center" style="background:var(--ahg-primary);color:#fff">
      <h5 class="mb-0"><i class="fas fa-images me-2"></i>{{ __('Photos') }}</h5>
      <span class="badge bg-light text-dark">{{ $photos->count() }}</span>
    </div>
    <div class="card-body">

      {{-- Upload form --}}
      @if(auth()->check() && $uploadUrl)
        <div class="border rounded p-3 mb-4 bg-light">
          <h6><i class="fas fa-upload me-1"></i>{{ __('Upload Photo') }}</h6>
          <form method="POST" action="{{ $uploadUrl }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-2 align-items-end">
              <div class="col-md-3">
                <label for="image_type" class="form-label small">{{ __('Photo Type') }}</label>
                <select id="image_type" name="image_type" class="form-select form-select-sm">
                  @foreach($photoTypes as $val => $label)
                    <option value="{{ $val }}">{{ $label }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3">
                <label for="photo_caption" class="form-label small">{{ __('Caption') }}</label>
                <input type="text" id="photo_caption" maxlength="500" name="caption" class="form-control form-control-sm" placeholder="{{ __('Brief description') }}">
              </div>
              <div class="col-md-4">
                <label for="photo_file" class="form-label small">{{ __('Photo') }}</label>
                <input type="file" id="photo_file" name="photo" class="form-control form-control-sm" accept="image/*" required>
              </div>
              <div class="col-md-2">
                <button type="submit" class="btn btn-sm atom-btn-outline-success w-100">
                  <i class="fas fa-upload me-1"></i>{{ __('Upload') }}
                </button>
              </div>
            </div>
          </form>
        </div>
      @endif

      {{-- Photo grid --}}
      @if($photos->count())
        <div class="row">
          @foreach($photos as $photo)
            @php
              $imgSrc = $photo->file_path; // an address, made by ConditionService::photoUrl()
              $annCount = 0;
              if ($photo->annotations) {
                  $annData = json_decode($photo->annotations, true);
                  $annCount = is_array($annData) ? count($annData) : 0;
              }
            @endphp
            <div class="col-md-3 col-sm-6 mb-4">
              <div class="card h-100">
                <div class="position-relative">
                  <a href="{{ route('condition.annotate', $photo->id) }}" @if($can['update']) data-action="annotate" data-photo-id="{{ $photo->id }}" data-image-src="{{ $imgSrc }}" @endif>
                    <img src="{{ $imgSrc }}" class="card-img-top" alt="{{ $photo->caption ?: __('Condition photo') }}" style="height:180px;object-fit:cover;">
                  </a>
                  <span class="badge bg-info position-absolute top-0 end-0 m-2">{{ $photoTypes[$photo->image_type] ?? __('Other') }}</span>
                  @if($annCount > 0)
                    <span class="badge bg-warning position-absolute top-0 start-0 m-2">
                      <i class="fas fa-draw-polygon"></i> {{ $annCount }}
                    </span>
                  @endif
                </div>
                <div class="card-body p-2">
                  @if($photo->caption)
                    <p class="card-text small mb-1">{{ $photo->caption }}</p>
                  @endif
                  <small class="text-muted">{{ \Carbon\Carbon::parse($photo->created_at)->format('d M Y') }}</small>
                </div>
                @if($can['update'] || $can['delete'])
                  <div class="card-footer p-2">
                    <div class="btn-group btn-group-sm w-100">
                      @if($can['update'])
                      <button type="button" class="btn btn-outline-info" title="{{ __('Annotate') }}" aria-label="{{ __('Annotate') }}"
                              data-action="annotate"
                              data-photo-id="{{ $photo->id }}"
                              data-image-src="{{ $imgSrc }}">
                        <i class="fas fa-draw-polygon"></i>
                      </button>
                      @endif
                      @if($can['update'] && $can['create'])
                      <button type="button" class="btn btn-outline-success" title="{{ __('AI Scan') }}" aria-label="{{ __('AI Scan') }}"
                              data-action="ai-scan"
                              data-photo-id="{{ $photo->id }}"
                              data-image-src="{{ $imgSrc }}">
                        <i class="fas fa-robot"></i>
                      </button>
                      @endif
                      @if($can['delete'])
                      <form method="POST" action="{{ route('io.condition.photo.delete', $photo->id) }}" class="d-inline"
                            onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Delete this photo?')) }})">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"><i class="fas fa-trash"></i></button>
                      </form>
                      @endif
                    </div>
                  </div>
                @endif
              </div>
            </div>
          @endforeach
        </div>
      @else
        <div class="text-center py-5">
          <i class="fas fa-camera fa-4x text-muted mb-3"></i>
          <p class="text-muted">{{ __('No photos uploaded yet.') }}</p>
        </div>
      @endif
    </div>
  </div>

</div>

{{-- Annotation Modal (AtoM ConditionAnnotator) --}}
<div class="modal fade" id="annotatorModal" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-draw-polygon me-2"></i>{{ __('Annotate Photo') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
      </div>
      <div class="modal-body p-0">
        <div id="annotator-container" class="condition-annotator-container"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Close') }}</button>
        <button type="button" class="btn btn-primary" data-action="save-annotations">
          <i class="fas fa-save me-1"></i>{{ __('Save Annotations') }}
        </button>
      </div>
    </div>
  </div>
</div>

{{-- AI Scan Modal --}}
<div class="modal fade" id="aiScanModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title"><i class="fas fa-robot me-2"></i>{{ __('AI Condition Scan') }}</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
      </div>
      <div class="modal-body">
        <div class="text-center py-4" id="aiScanLoading">
          <i class="fas fa-spinner fa-spin fa-2x text-success mb-3 d-block"></i>
          <p class="text-muted">{{ __('Analyzing image for damage...') }}</p>
        </div>
        <div id="aiScanResult" style="display:none"></div>
      </div>
      <div class="modal-footer" id="aiScanFooter" style="display:none">
        <a href="#" id="aiScanViewFull" class="btn btn-primary btn-sm" target="_blank">
          <i class="fas fa-eye me-1"></i>{{ __('View Full Report') }}
        </a>
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Close') }}</button>
      </div>
    </div>
  </div>
</div>

{{-- CSS --}}
<link rel="stylesheet" href="{{ asset('vendor/ahg-theme-b5/css/condition-annotator.css') }}?v={{ @filemtime(public_path('vendor/ahg-theme-b5/css/condition-annotator.css')) }}">
<link rel="stylesheet" href="{{ asset('vendor/ahg-theme-b5/css/condition-photos.css') }}?v={{ @filemtime(public_path('vendor/ahg-theme-b5/css/condition-photos.css')) }}">

{{-- JS: Fabric.js + AtoM ConditionAnnotator + condition-photos --}}
<script src="{{ asset('js/vendor/fabric.min.js') }}"></script>
<script src="{{ asset('vendor/ahg-theme-b5/js/condition-annotator.js') }}?v={{ @filemtime(public_path('vendor/ahg-theme-b5/js/condition-annotator.js')) }}"></script>

<script>
window.AHG_CONDITION = window.AHG_CONDITION || {};

(function() {
  'use strict';
  var currentAnnotator = null;
  var annotatorModal = null;

  document.addEventListener('DOMContentLoaded', function() {
    var modalEl = document.getElementById('annotatorModal');
    if (modalEl) annotatorModal = new bootstrap.Modal(modalEl);

    // Handle all data-action clicks
    document.addEventListener('click', function(e) {
      var target = e.target.closest('[data-action]');
      if (!target) return;
      if (target.tagName === 'A') e.preventDefault();
      var action = target.dataset.action;
      var photoId = target.dataset.photoId;
      var imageSrc = target.dataset.imageSrc;

      if (action === 'annotate') openAnnotator(photoId, imageSrc);
      if (action === 'save-annotations') saveAnnotations();
      if (action === 'ai-scan') openAiScan(photoId);
    });
  });

  function openAnnotator(photoId, imageSrc) {
    if (!photoId || !imageSrc) return;
    if (currentAnnotator) {
      currentAnnotator.destroy();
      currentAnnotator = null;
    }
    var modalEl = document.getElementById('annotatorModal');
    if (!modalEl || !annotatorModal) return;

    var initOnce = function() {
      modalEl.removeEventListener('shown.bs.modal', initOnce);
      currentAnnotator = new ConditionAnnotator('annotator-container', {
        photoId: photoId,
        imageUrl: imageSrc,
        readonly: false,
        showToolbar: true,
        saveUrl: '/condition/api/annotation/' + photoId,
        getUrl: '/condition/api/annotation/' + photoId,
      });
    };
    modalEl.addEventListener('shown.bs.modal', initOnce);
    annotatorModal.show();
  }

  function saveAnnotations() {
    if (!currentAnnotator) return;
    currentAnnotator.save().then(function() {
      annotatorModal.hide();
      location.reload();
    }).catch(function(err) {
      alert('Save failed: ' + (err.message || err));
    });
  }

  // Everything the scan returns is text, whatever the model wrote.
  function esc(value) {
    var div = document.createElement('div');
    div.textContent = value;
    return div.innerHTML;
  }

  function openAiScan(photoId) {
    var modal = new bootstrap.Modal(document.getElementById('aiScanModal'));
    document.getElementById('aiScanLoading').style.display = '';
    document.getElementById('aiScanResult').style.display = 'none';
    modal.show();

    var csrfToken = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var formData = new URLSearchParams();
    formData.append('photo_id', photoId);
    formData.append('material_type', window.AHG_CONDITION.materialType || 'unknown');

    fetch('/condition/ai-assess', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded',
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
      body: formData.toString(),
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      document.getElementById('aiScanLoading').style.display = 'none';
      var el = document.getElementById('aiScanResult');
      el.style.display = '';
      if (!data.success) {
        el.innerHTML = '<div class="alert alert-danger">' + esc(data.error || 'Scan failed') + '</div>';
        return;
      }
      var gradeColors = {excellent:'success',good:'info',fair:'warning',poor:'danger',critical:'dark'};
      var grade = data.overall_rating || 'unknown';
      var html = '<div class="text-center mb-3"><span class="badge bg-' + (gradeColors[grade]||'secondary') + ' fs-5">' + esc(grade.charAt(0).toUpperCase() + grade.slice(1)) + '</span></div>';
      if (data.description) html += '<p>' + esc(data.description) + '</p>';
      if (data.damage_types && data.damage_types.length) {
        html += '<h6>Damages (' + data.damage_types.length + ')</h6><ul class="list-group mb-2">';
        data.damage_types.forEach(function(d) {
          html += '<li class="list-group-item py-1 d-flex justify-content-between"><span>' + esc((d.type||'').replace(/_/g,' ')) + '</span><small class="text-muted">' + esc(d.severity||'') + '</small></li>';
        });
        html += '</ul>';
      }
      if (data.recommendations) html += '<h6>Recommendations</h6><p class="small text-muted">' + esc(data.recommendations) + '</p>';
      el.innerHTML = html;
      document.getElementById('aiScanFooter').style.display = '';
      var viewBtn = document.getElementById('aiScanViewFull');
      if (data.report_id) {
        viewBtn.href = '/condition/report/' + data.report_id;
        viewBtn.style.display = '';
      } else {
        viewBtn.style.display = 'none';
      }
    })
    .catch(function(err) {
      document.getElementById('aiScanLoading').style.display = 'none';
      var el = document.getElementById('aiScanResult');
      el.style.display = '';
      el.innerHTML = '<div class="alert alert-danger">Error: ' + esc(err.message) + '</div>';
    });
  }
})();
</script>
@endsection
