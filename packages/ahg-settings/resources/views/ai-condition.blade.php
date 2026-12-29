{{--
  AI Condition Assessment - settings + API clients + training data approval
  Cloned from AtoM ahgAiConditionPlugin/modules/aiCondition/templates/indexSuccess.php

  @copyright  Johan Pieterse / Plain Sailing
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')
@section('title', 'AI Condition Assessment')
@section('body-class', 'admin settings')

@section('sidebar')
<div class="sidebar-content">
    {{-- Action buttons --}}
    <div class="card mb-3">
        <div class="card-header bg-primary text-white py-2">
            <h6 class="mb-0"><i class="fas fa-robot me-1"></i>{{ __('AI Condition') }}</h6>
        </div>
        <div class="card-body py-2">
            @if(\Route::has('admin.ai.condition.assess'))
            <a href="{{ route('admin.ai.condition.assess') }}" class="btn btn-success btn-sm w-100 mb-2">
                <i class="fas fa-camera me-1"></i>{{ __('New Assessment') }}
            </a>
            @endif
            @if(\Route::has('admin.ai.condition.bulk'))
            <a href="{{ route('admin.ai.condition.bulk') }}" class="btn btn-outline-primary btn-sm w-100 mb-2">
                <i class="fas fa-layer-group me-1"></i>{{ __('Bulk Scan') }} <span class="badge bg-secondary">{{ __('not available') }}</span>
            </a>
            @endif
            @if(\Route::has('admin.ai.condition.training'))
            <a href="{{ route('admin.ai.condition.training') }}" class="btn btn-outline-info btn-sm w-100 mb-2">
                <i class="fas fa-brain me-1"></i>{{ __('Model Training') }}
            </a>
            @endif
        </div>
    </div>

    {{-- Statistics --}}
    <div class="card mb-3">
        <div class="card-header py-2"><h6 class="mb-0">{{ __('Statistics') }}</h6></div>
        <div class="card-body py-2 small">
            <div class="d-flex justify-content-between mb-1">
                <span>{{ __('Total Assessments') }}</span>
                <strong>{{ $stats['total'] ?? 0 }}</strong>
            </div>
            <div class="d-flex justify-content-between mb-1">
                <span>{{ __('Confirmed') }}</span>
                <strong class="text-success">{{ $stats['confirmed'] ?? 0 }}</strong>
            </div>
            <div class="d-flex justify-content-between mb-1">
                <span>{{ __('Pending Review') }}</span>
                <strong class="text-warning">{{ $stats['pending'] ?? 0 }}</strong>
            </div>
            <div class="d-flex justify-content-between">
                <span>{{ __('Avg Score') }}</span>
                <strong>{{ $stats['avg_score'] ?? '--' }}</strong>
            </div>
        </div>
    </div>
</div>
@endsection

@section('title-block')
<h1 class="h3 mb-0"><i class="fas fa-robot me-2"></i>{{ __('AI Condition Assessment') }}</h1>
<p class="text-muted small mb-3">{{ __('Settings and API client management') }}</p>
@endsection

@section('content')

@if(session('notice'))
<div class="alert alert-success alert-dismissible fade show">
    {{ session('notice') }}
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif

{{-- Settings form --}}
<form method="post" action="{{ url()->current() }}">
    @csrf
    <input type="hidden" name="form_action" value="save_settings">

    <div class="card mb-3">
        <div class="card-header py-2"><h6 class="mb-0"><i class="fas fa-plug me-2"></i>{{ __('Service Connection') }}</h6></div>
        <div class="card-body">
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label col-form-label-sm">{{ __('Service URL') }}</label>
                <div class="col-sm-7">
                    <input type="url" class="form-control form-control-sm" name="ai_condition_service_url"
                           value="{{ $settings['ai_condition_service_url'] ?? '' }}">
                    <div class="form-text">{{ __('Leave empty to use the AI gateway. An address on any other host is refused: AI calls go through the gateway only.') }}</div>
                </div>
                <div class="col-sm-2">
                    <button type="button" class="btn btn-sm btn-outline-primary w-100" id="testBtn">
                        <i class="fas fa-plug me-1"></i>{{ __('Test') }}
                    </button>
                </div>
            </div>
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label col-form-label-sm">{{ __('API Key') }}</label>
                <div class="col-sm-9">
                    <input type="password" class="form-control form-control-sm" name="ai_condition_api_key"
                           value="" autocomplete="new-password"
                           placeholder="{{ __('Leave blank to keep current') }}"> {{-- #1395(D) write-only --}}
                    <div class="form-text">{{ __('Empty uses the AI services gateway key.') }}</div>
                </div>
            </div>
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label col-form-label-sm">{{ __('Vision model') }}</label>
                <div class="col-sm-9">
                    <input type="text" class="form-control form-control-sm" name="ai_condition_model" maxlength="100"
                           value="{{ $settings['ai_condition_model'] ?? '' }}" placeholder="{{ \AhgAiServices\Services\VisionOcrService::DEFAULT_MODEL }}">
                    <div class="form-text">{{ __('The gateway model that looks at the images. Leave empty for the default vision model.') }}</div>
                </div>
            </div>
            <div id="testResult" style="display:none"></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header py-2"><h6 class="mb-0"><i class="fas fa-sliders-h me-2"></i>{{ __('Assessment Defaults') }}</h6></div>
        <div class="card-body">
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label col-form-label-sm">{{ __('Min Confidence') }}</label>
                <div class="col-sm-9">
                    <input type="number" class="form-control form-control-sm" name="ai_condition_min_confidence"
                           value="{{ $settings['ai_condition_min_confidence'] ?? '0.5' }}"
                           min="0.1" max="0.9" step="0.05">
                    <div class="form-text">{{ __('Minimum confidence threshold for damage detection (0.1 - 0.9)') }}</div>
                </div>
            </div>
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label col-form-label-sm">{{ __('Overlay Enabled') }}</label>
                <div class="col-sm-9">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="ai_condition_overlay_enabled" value="1"
                               {{ ($settings['ai_condition_overlay_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                        <label class="form-check-label small">{{ __('Ask the model where each damage is, and show the boxes on the assessed image') }}</label>
                    </div>
                </div>
            </div>
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label col-form-label-sm">{{ __('Auto-Scan on Upload') }}</label>
                <div class="col-sm-9">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="ai_condition_auto_scan" value="1"
                               {{ ($settings['ai_condition_auto_scan'] ?? '0') === '1' ? 'checked' : '' }}>
                        <label class="form-check-label small">{{ __('Automatically scan digital objects when uploaded') }}</label>
                    </div>
                </div>
            </div>
            <div class="row mb-3">
                <label class="col-sm-3 col-form-label col-form-label-sm">{{ __('Alert Grade') }}</label>
                <div class="col-sm-9">
                    <select class="form-select form-select-sm" name="ai_condition_notify_grade">
                        <option value="" {{ ($settings['ai_condition_notify_grade'] ?? 'poor') === '' ? 'selected' : '' }}>{{ __('Never notify') }}</option>
                        @foreach($grades as $code => $label)
                        <option value="{{ $code }}" {{ ($settings['ai_condition_notify_grade'] ?? 'poor') === $code ? 'selected' : '' }}>{{ __($label) }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ __('Administrators get a notification when an assessment\'s grade is at or below this level. The grades come from the condition_grade list in the Dropdown Manager.') }}</div>
                </div>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-primary mb-4">
        <i class="fas fa-save me-1"></i>{{ __('Save Settings') }}
    </button>
</form>

{{-- API Clients --}}
<div class="card mb-3">
    <div class="card-header py-2 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="fas fa-key me-2"></i>{{ __('API Clients') }}</h6>
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#addClientModal">
            <i class="fas fa-plus me-1"></i>{{ __('Add Client') }}
        </button>
    </div>
    <div class="card-body p-0">
        @if(empty($clients) || count($clients) === 0)
        <div class="p-3 text-center text-muted small">
            <i class="fas fa-info-circle me-1"></i>{{ __('No API clients configured.') }}
        </div>
        @else
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Organization') }}</th>
                        <th>{{ __('Tier') }}</th>
                        <th class="text-center">{{ __('Usage') }}</th>
                        <th>{{ __('API Key') }}</th>
                        <th class="text-center">{{ __('Training') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($clients as $c)
                    <tr>
                        <td>{{ $c->name }}</td>
                        <td class="small">{{ $c->organization ?? '' }}</td>
                        <td><span class="badge bg-info">{{ ucfirst($c->tier) }}</span></td>
                        <td class="text-center">
                            <span class="small">{{ $c->scans_used ?? 0 }} / {{ number_format($c->monthly_limit) }}</span>
                        </td>
                        <td>
                            <code class="small user-select-all">{{ substr($c->api_key, 0, 12) }}...</code>
                        </td>
                        <td class="text-center">
                            @if($c->is_active)
                            <div class="form-check form-switch d-inline-block">
                                <input class="form-check-input" type="checkbox" {{ !empty($c->can_contribute_training) ? 'checked' : '' }}
                                    onchange="toggleTraining({{ $c->id }}, this.checked ? 1 : 0)"
                                    title="{{ __('Allow client to contribute training data') }}">
                            </div>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if($c->is_active)
                            <span class="badge bg-success">{{ __('Active') }}</span>
                            @else
                            <span class="badge bg-danger">{{ __('Revoked') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($c->is_active)
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="revokeClient({{ $c->id }})">
                                <i class="fas fa-ban"></i>
                            </button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>

{{-- Training Data Approval: consent records (who agreed, when, scope) per client.
     Rows come from ConditionTrainingService via a view composer ($trainingConsents). --}}
<div class="card mb-3">
    <div class="card-header py-2 d-flex justify-content-between align-items-center">
        <h6 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>{{ __('Client Training Data Approval') }}</h6>
    </div>
    <div class="card-body">
        @if(session('error'))<div class="alert alert-danger small">{{ session('error') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger small"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
        <p class="small text-muted mb-3">
            {{ __('A client\'s confirmed assessments can go into training datasets only after you record their consent (who agreed, when, and to what) and approve it. Revoking keeps the record but stops new datasets from using their data. ConAss photos are never used for training.') }}
        </p>

        @php
            $approvalClients = collect($clients ?? [])->filter(fn($c) => $c->is_active && !empty($c->can_contribute_training));
        @endphp

        @if($approvalClients->isEmpty())
        <div class="text-center text-muted small py-3">
            <i class="fas fa-info-circle me-1"></i>{{ __('No clients have training contributions enabled. Toggle the Training switch in the API Clients table above.') }}
        </div>
        @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Client') }}</th>
                        <th>{{ __('Consent') }}</th>
                        <th class="text-center">{{ __('Contributions') }}</th>
                        <th class="text-center">{{ __('Status') }}</th>
                        <th class="text-end">{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($approvalClients as $ac)
                    @php $consent = ($trainingConsents ?? [])[$ac->id] ?? null; $contrib = ($trainingContributions ?? [])[$ac->id] ?? null; @endphp
                    <tr>
                        <td>
                            <strong>{{ $ac->name }}</strong>
                            <br><small class="text-muted">{{ $ac->organization ?? '' }}</small>
                        </td>
                        <td class="small">
                            @if($consent)
                                {{ __('Agreed by :name', ['name' => $consent->agreed_by_name]) }}@if($consent->agreed_by_role) ({{ $consent->agreed_by_role }})@endif
                                {{ __('on :date', ['date' => $consent->agreed_at]) }}
                                <br>{{ __(($consentScopes ?? [])[$consent->scope] ?? $consent->scope) }}
                                @if($consent->document_path)
                                    <br><a href="{{ route('settings.ai-condition.client.consent-document', $consent->id) }}"><i class="fas fa-file-alt me-1"></i>{{ __('Signed document') }}</a>
                                @endif
                            @else
                                <span class="text-warning"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('No consent recorded') }}</span>
                            @endif
                        </td>
                        <td class="text-center small">
                            <span title="{{ __('Assessments confirmed by a reviewer') }}">{{ __(':n confirmed', ['n' => $contrib->confirmed ?? 0]) }}</span>
                            <br><span title="{{ __('Confirmed assessments that pass every training rule today') }}">{{ __(':n eligible', ['n' => $contrib->eligible ?? 0]) }}</span>
                            <br><span class="text-muted">{{ __(':n datasets', ['n' => $contrib->datasets ?? 0]) }}@if(!empty($contrib->last_dataset_at)), {{ __('last :date', ['date' => date('d M Y', strtotime($contrib->last_dataset_at))]) }}@endif</span>
                        </td>
                        <td class="text-center">
                            @if($consent && $consent->approved_at)
                                <span class="badge bg-success"><i class="fas fa-check me-1"></i>{{ __('Approved') }}</span>
                                <br><small class="text-muted">{{ date('d M Y', strtotime($consent->approved_at)) }}</small>
                            @elseif($consent)
                                <span class="badge bg-warning text-dark"><i class="fas fa-clock me-1"></i>{{ __('Awaiting approval') }}</span>
                            @else
                                <span class="badge bg-secondary">{{ __('Not eligible') }}</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-secondary mb-1" data-bs-toggle="modal" data-bs-target="#consentModal{{ $ac->id }}">
                                <i class="fas fa-file-signature me-1"></i>{{ $consent ? __('Replace Consent') : __('Record Consent') }}
                            </button>
                            @if($consent && !$consent->approved_at)
                                <form method="POST" action="{{ route('settings.ai-condition.client.approve-training') }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $ac->id }}">
                                    <input type="hidden" name="approve_action" value="approve">
                                    <button type="submit" class="btn btn-sm btn-success mb-1"><i class="fas fa-check me-1"></i>{{ __('Approve') }}</button>
                                </form>
                            @endif
                            @if($consent && $consent->approved_at)
                                <form method="POST" action="{{ route('settings.ai-condition.client.push-training') }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="client_id" value="{{ $ac->id }}">
                                    <button type="submit" class="btn btn-sm btn-outline-info mb-1"><i class="fas fa-box me-1"></i>{{ __('Package Dataset') }}</button>
                                </form>
                            @endif
                            @if($consent)
                                <form method="POST" action="{{ route('settings.ai-condition.client.approve-training') }}" class="d-inline">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $ac->id }}">
                                    <input type="hidden" name="approve_action" value="revoke">
                                    <button type="submit" class="btn btn-sm btn-outline-danger mb-1" title="{{ __('Revoke consent') }}"><i class="fas fa-ban me-1"></i>{{ __('Revoke') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @foreach($approvalClients as $ac)
        {{-- Record Consent Modal - real POST form --}}
        <div class="modal fade" id="consentModal{{ $ac->id }}" tabindex="-1" aria-labelledby="consentModalLabel{{ $ac->id }}">
            <div class="modal-dialog">
                <form class="modal-content" method="POST" action="{{ route('settings.ai-condition.client.upload-consent') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="id" value="{{ $ac->id }}">
                    <div class="modal-header">
                        <h5 class="modal-title" id="consentModalLabel{{ $ac->id }}"><i class="fas fa-file-signature me-2"></i>{{ __('Record Consent') }} - {{ $ac->name }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-2">
                            <label class="form-label small" for="agreedBy{{ $ac->id }}">{{ __('Agreed by (name)') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm" id="agreedBy{{ $ac->id }}" name="agreed_by_name" maxlength="255" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="agreedRole{{ $ac->id }}">{{ __('Role or position') }}</label>
                            <input type="text" class="form-control form-control-sm" id="agreedRole{{ $ac->id }}" name="agreed_by_role" maxlength="255">
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="agreedAt{{ $ac->id }}">{{ __('Date agreed') }} <span class="text-danger">*</span></label>
                            <input type="date" class="form-control form-control-sm" id="agreedAt{{ $ac->id }}" name="agreed_at" max="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="scope{{ $ac->id }}">{{ __('What they agreed to') }} <span class="text-danger">*</span></label>
                            <select class="form-select form-select-sm" id="scope{{ $ac->id }}" name="scope" required>
                                @foreach(($consentScopes ?? []) as $code => $label)
                                    <option value="{{ $code }}">{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="consentDoc{{ $ac->id }}">{{ __('Signed consent document') }} <span class="text-danger">*</span></label>
                            <input type="file" class="form-control form-control-sm" id="consentDoc{{ $ac->id }}" name="consent_doc" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
                            <div class="form-text">{{ __('PDF, DOC, DOCX, JPG or PNG, up to 20 MB. Kept in private storage.') }}</div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small" for="consentNotes{{ $ac->id }}">{{ __('Notes') }}</label>
                            <textarea class="form-control form-control-sm" id="consentNotes{{ $ac->id }}" name="notes" rows="2" maxlength="5000"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>{{ __('Save Consent') }}</button>
                    </div>
                </form>
            </div>
        </div>
        @endforeach
        @endif
    </div>
</div>

{{-- Add Client Modal - real POST form (no JS) --}}
<div class="modal fade" id="addClientModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST" action="{{ url('/admin/ai/condition/client/save') }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>{{ __('Add API Client') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Name') }} <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" name="name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Organization') }}</label>
                    <input type="text" class="form-control form-control-sm" name="organization">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Email') }} <span class="text-danger">*</span></label>
                    <input type="email" class="form-control form-control-sm" name="email" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Tier') }}</label>
                    <select class="form-select form-select-sm" name="tier">
                        <option value="free">{{ __('Free (50/month)') }}</option>
                        <option value="standard">{{ __('Standard (500/month)') }}</option>
                        <option value="pro">{{ __('Professional (5000/month)') }}</option>
                        <option value="enterprise">{{ __('Enterprise (Unlimited)') }}</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Monthly Limit') }}</label>
                    <input type="number" class="form-control form-control-sm" name="monthly_limit" value="50">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                <button type="submit" class="btn btn-success">{{ __('Create') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('testBtn').addEventListener('click', function() {
    var el = document.getElementById('testResult');
    el.style.display = '';
    el.innerHTML = '<div class="alert alert-info py-1 small"><i class="fas fa-spinner fa-spin me-1"></i>Testing...</div>';

    fetch('{{ url("/admin/ai/condition/api-test") }}')
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            el.innerHTML = '<div class="alert alert-success py-1 small"><i class="fas fa-check me-1"></i></div>';
            el.firstChild.appendChild(document.createTextNode(data.message || 'Connected'));
        } else {
            el.innerHTML = '<div class="alert alert-danger py-1 small"><i class="fas fa-times me-1"></i>' + (data.error || 'Connection failed') + '</div>';
        }
    })
    .catch(function() {
        el.innerHTML = '<div class="alert alert-danger py-1 small"><i class="fas fa-times me-1"></i>Network error</div>';
    });
});

function saveClient() {
    var data = 'name=' + encodeURIComponent(document.getElementById('clientName').value)
        + '&organization=' + encodeURIComponent(document.getElementById('clientOrg').value)
        + '&email=' + encodeURIComponent(document.getElementById('clientEmail').value)
        + '&tier=' + document.getElementById('clientTier').value
        + '&monthly_limit=' + document.getElementById('clientLimit').value
        + '&_token={{ csrf_token() }}';

    fetch('{{ url("/admin/ai/condition/client/save") }}', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: data
    })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        if (d.success) location.reload();
        else alert(d.error || 'Error');
    });
}

function revokeClient(id) {
    if (!confirm('Revoke this API key? The client will lose access.')) return;
    fetch('{{ url("/admin/ai/condition/client/revoke") }}?id=' + id, {
        method: 'POST',
        headers: {'X-CSRF-TOKEN': '{{ csrf_token() }}'}
    })
    .then(function(r) { return r.json(); })
    .then(function(d) { if (d.success) location.reload(); });
}

function toggleTraining(id, enabled) {
    fetch('{{ url("/admin/ai/condition/client/training-toggle") }}', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': '{{ csrf_token() }}'},
        body: 'id=' + id + '&enabled=' + enabled
    }).then(function(r) { return r.json(); }).then(function() {
        location.reload();
    });
}

</script>
@endsection
