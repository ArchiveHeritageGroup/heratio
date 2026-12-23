{{-- One loss or damage report: new ($report null) or edit (heratio#1825). --}}
@php
    $mine = old('_form') === $key;
    $v = fn (string $f, $default = null) => $mine ? old($f, $default) : ($report->{$f} ?? $default);
    $p = $key.'_';
@endphp
<form method="post" action="{{ $report ? route('ahgspectrum.action.loss-damage.update', [$resource->slug, $report->id]) : route('ahgspectrum.action.loss-damage', $resource->slug) }}" class="row g-3">
    @csrf
    <input type="hidden" name="_form" value="{{ $key }}">
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}incident_kind">{{ __('What happened') }} *</label>
        <select name="incident_kind" id="{{ $p }}incident_kind" class="form-select" required>
            @foreach ($kinds as $code => $text)<option value="{{ $code }}" @selected((string) $v('incident_kind', 'damage') === (string) $code)>{{ __($text) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}incident_date">{{ __('Date it happened') }}</label>
        <input type="date" name="incident_date" id="{{ $p }}incident_date" class="form-control" value="{{ $v('incident_date') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}discovered_date">{{ __('Date discovered') }} *</label>
        <input type="date" name="discovered_date" id="{{ $p }}discovered_date" class="form-control" required value="{{ $v('discovered_date', $report ? null : $today) }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}reported_by">{{ __('Reported by') }} *</label>
        <input type="text" name="reported_by" id="{{ $p }}reported_by" class="form-control" maxlength="255" required value="{{ $v('reported_by') }}">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}description">{{ __('Description') }} *</label>
        <textarea name="description" id="{{ $p }}description" class="form-control" rows="2" maxlength="20000" required>{{ $v('description') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}other_objects">{{ __('Other objects affected') }}</label>
        <input type="text" name="other_objects" id="{{ $p }}other_objects" class="form-control" maxlength="5000" value="{{ $mine ? old('other_objects') : ($report->identifiers ?? '') }}" placeholder="{{ __('Identifiers, separated by commas') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}condition_check_id">{{ __('Condition check') }}</label>
        <select name="condition_check_id" id="{{ $p }}condition_check_id" class="form-select">
            <option value="">{{ __('Not linked to a condition check') }}</option>
            @foreach ($checks as $cid => $text)<option value="{{ $cid }}" @selected((string) $v('condition_check_id') === (string) $cid)>{{ $text }}</option>@endforeach
        </select>
        <div class="form-text">{{ __('For damage: the condition check that records it.') }}</div>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}police_reference">{{ __('Police reference') }}</label>
        <input type="text" name="police_reference" id="{{ $p }}police_reference" class="form-control" maxlength="100" value="{{ $v('police_reference') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}insurance_cover_id">{{ __('Insurance cover') }}</label>
        <select name="insurance_cover_id" id="{{ $p }}insurance_cover_id" class="form-select">
            <option value="">{{ __('None') }}</option>
            @foreach ($covers as $cid => $text)<option value="{{ $cid }}" @selected((string) $v('insurance_cover_id') === (string) $cid)>{{ $text }}</option>@endforeach
        </select>
        @if (! $covers)<div class="form-text"><a href="{{ route('ahgspectrum.workflow', ['slug' => $resource->slug, 'procedure_type' => 'insurance']) }}#procedure-action">{{ __('Record insurance or indemnity') }}</a></div>@endif
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}insurance_claim_reference">{{ __('Insurance claim reference') }}</label>
        <input type="text" name="insurance_claim_reference" id="{{ $p }}insurance_claim_reference" class="form-control" maxlength="100" value="{{ $v('insurance_claim_reference') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}status">{{ __('Status') }} *</label>
        <select name="status" id="{{ $p }}status" class="form-select" required>
            @foreach ($statuses as $code => $text)<option value="{{ $code }}" @selected((string) $v('status', 'open') === (string) $code)>{{ __($text) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}closed_date">{{ __('Date closed') }}</label>
        <input type="date" name="closed_date" id="{{ $p }}closed_date" class="form-control" value="{{ $v('closed_date') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}outcome">{{ __('Outcome') }}</label>
        <textarea name="outcome" id="{{ $p }}outcome" class="form-control" rows="1" maxlength="20000">{{ $v('outcome') }}</textarea>
        <div class="form-text">{{ __('To close the report, give the outcome and the date closed.') }}</div>
    </div>
    @if ($report)
        <div class="col-12">
            <div class="form-check mb-2">
                <input type="hidden" name="complete_steps" value="0">
                <input type="checkbox" name="complete_steps" value="1" id="{{ $p }}complete_steps" class="form-check-input" @checked(! $mine || old('complete_steps', '1') === '1')>
                <label class="form-check-label" for="{{ $p }}complete_steps">{{ __('Also complete the workflow steps this carries out') }}</label>
            </div>
            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save me-1"></i>{{ __('Save changes') }}</button>
        </div>
    @else
        @include('spectrum::_procedure-action-submit', ['label' => __('Record report'), 'icon' => 'fa-exclamation-triangle'])
    @endif
</form>
