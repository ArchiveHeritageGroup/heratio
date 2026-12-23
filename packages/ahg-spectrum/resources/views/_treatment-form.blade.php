{{-- One conservation treatment: new ($treatment null) or edit (heratio#1823).
     $key tells the forms apart, so a failed save refills only the form it came from.
     $prefill holds what a new treatment starts from (a condition check's recommendation). --}}
@php
    $mine = old('_form') === $key;
    $v = fn (string $f, $default = null) => $mine ? old($f, $default) : ($treatment->{$f} ?? ($prefill[$f] ?? $default));
    $p = $key.'_';
@endphp
<form method="post" action="{{ $treatment ? route('ahgspectrum.action.treatment.update', [$resource->slug, $treatment->id]) : route('ahgspectrum.action.treatment', $resource->slug) }}" class="row g-3">
    @csrf
    <input type="hidden" name="_form" value="{{ $key }}">
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}workflow_state">{{ __('Status') }} *</label>
        <select name="workflow_state" id="{{ $p }}workflow_state" class="form-select" required>
            @foreach ($statuses as $code => $text)<option value="{{ $code }}" @selected((string) $v('workflow_state', $T::PROPOSED) === (string) $code)>{{ __($text) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}treatment_type">{{ __('Treatment type') }}</label>
        <select name="treatment_type" id="{{ $p }}treatment_type" class="form-select">
            <option value="">{{ __('- Select -') }}</option>
            @foreach ($types as $code => $text)<option value="{{ $code }}" @selected((string) $v('treatment_type') === (string) $code)>{{ __($text) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}condition_check_id">{{ __('Condition check') }}</label>
        <select name="condition_check_id" id="{{ $p }}condition_check_id" class="form-select">
            <option value="">{{ __('Not linked to a condition check') }}</option>
            @foreach ($checks as $c)<option value="{{ $c->id }}" @selected((string) $v('condition_check_id') === (string) $c->id)>{{ $c->label }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}treatment_date">{{ __('Treatment date') }} *</label>
        <input type="date" name="treatment_date" id="{{ $p }}treatment_date" class="form-control" required value="{{ $v('treatment_date', $treatment ? null : $today) }}">
        <div class="form-text">{{ __('Planned or started.') }}</div>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}treatment_end_date">{{ __('Date completed') }}</label>
        <input type="date" name="treatment_end_date" id="{{ $p }}treatment_end_date" class="form-control" value="{{ $v('treatment_end_date') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}conservator_name">{{ __('Conservator') }} *</label>
        <input type="text" name="conservator_name" id="{{ $p }}conservator_name" class="form-control" maxlength="255" required value="{{ $v('conservator_name') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}conservator_organization">{{ __('Organisation') }}</label>
        <input type="text" name="conservator_organization" id="{{ $p }}conservator_organization" class="form-control" maxlength="255" value="{{ $v('conservator_organization') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}condition_before">{{ __('Condition before') }}</label>
        <textarea name="condition_before" id="{{ $p }}condition_before" class="form-control" rows="2" maxlength="20000">{{ $v('condition_before') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}treatment_proposal">{{ __('Proposed treatment') }} *</label>
        <textarea name="treatment_proposal" id="{{ $p }}treatment_proposal" class="form-control" rows="2" maxlength="20000" required>{{ $v('treatment_proposal') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}treatment_performed">{{ __('Treatment carried out') }}</label>
        <textarea name="treatment_performed" id="{{ $p }}treatment_performed" class="form-control" rows="2" maxlength="20000">{{ $v('treatment_performed') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}materials_used">{{ __('Materials and methods') }}</label>
        <textarea name="materials_used" id="{{ $p }}materials_used" class="form-control" rows="2" maxlength="20000">{{ $v('materials_used') }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}condition_after">{{ __('Outcome') }}</label>
        <textarea name="condition_after" id="{{ $p }}condition_after" class="form-control" rows="2" maxlength="20000">{{ $v('condition_after') }}</textarea>
        <div class="form-text">{{ __('The object\'s condition after treatment.') }}</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}recommendations">{{ __('Future care') }}</label>
        <textarea name="recommendations" id="{{ $p }}recommendations" class="form-control" rows="2" maxlength="20000">{{ $v('recommendations') }}</textarea>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}next_treatment_date">{{ __('Next treatment or review') }}</label>
        <input type="date" name="next_treatment_date" id="{{ $p }}next_treatment_date" class="form-control" value="{{ $v('next_treatment_date') }}">
    </div>
    <div class="col-md-3">
        <label class="form-label" for="{{ $p }}treatment_cost">{{ __('Cost') }}</label>
        <input type="number" name="treatment_cost" id="{{ $p }}treatment_cost" class="form-control" min="0" step="0.01" value="{{ $v('treatment_cost') }}">
    </div>
    <div class="col-md-2">
        <label class="form-label" for="{{ $p }}cost_currency">{{ __('Currency') }}</label>
        <select name="cost_currency" id="{{ $p }}cost_currency" class="form-select">
            @foreach ($currencies as $code => $text)<option value="{{ $code }}" @selected((string) $v('cost_currency', $defaultCurrency) === (string) $code)>{{ $text }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}report_reference">{{ __('Treatment report reference') }}</label>
        <input type="text" name="report_reference" id="{{ $p }}report_reference" class="form-control" maxlength="100" value="{{ $v('report_reference') }}">
    </div>
    <div class="col-12">
        <label class="form-label" for="{{ $p }}treatment_note">{{ __('Note') }}</label>
        <input type="text" name="treatment_note" id="{{ $p }}treatment_note" class="form-control" maxlength="5000" value="{{ $v('treatment_note') }}">
    </div>
    <div class="col-12 form-text mt-0">{{ __('To complete a treatment, fill in the treatment carried out, the date completed and the outcome.') }}</div>
    @if ($treatment)
        <div class="col-12">
            <div class="form-check mb-2">
                <input type="hidden" name="complete_steps" value="0">
                <input type="checkbox" name="complete_steps" value="1" id="{{ $p }}complete_steps" class="form-check-input" @checked(! $mine || old('complete_steps', '1') === '1')>
                <label class="form-check-label" for="{{ $p }}complete_steps">{{ __('Also complete the workflow steps this carries out') }}</label>
            </div>
            <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save me-1"></i>{{ __('Save changes') }}</button>
        </div>
    @else
        @include('spectrum::_procedure-action-submit', ['label' => __('Save treatment'), 'icon' => 'fa-hand-holding-medical'])
    @endif
</form>
