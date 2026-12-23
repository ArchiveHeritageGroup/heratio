{{-- One insurance or indemnity cover: new ($cover null) or edit (heratio#1822).
     $key tells the forms apart, so a failed save refills only the form it came from. --}}
@php
    $mine = old('_form') === $key;
    $v = fn (string $f, $default = null) => $mine ? old($f, $default) : ($cover->{$f} ?? $default);
    $p = $key.'_';
@endphp
<form method="post" action="{{ $cover ? route('ahgspectrum.action.insurance.update', [$resource->slug, $cover->id]) : route('ahgspectrum.action.insurance', $resource->slug) }}" class="row g-3">
    @csrf
    <input type="hidden" name="_form" value="{{ $key }}">
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}cover_kind">{{ __('Kind of cover') }} *</label>
        <select name="cover_kind" id="{{ $p }}cover_kind" class="form-select" required>
            @foreach ($kinds as $code => $text)<option value="{{ $code }}" @selected((string) $v('cover_kind', $I::POLICY) === (string) $code)>{{ __($text) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}policy_number">{{ __('Policy or indemnity reference') }} *</label>
        <input type="text" name="policy_number" id="{{ $p }}policy_number" class="form-control" maxlength="100" required value="{{ $v('policy_number') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}insurer">{{ __('Insurer or indemnifier') }} *</label>
        <input type="text" name="insurer" id="{{ $p }}insurer" class="form-control" maxlength="255" required value="{{ $v('insurer') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}policy_type">{{ __('Policy type') }}</label>
        <select name="policy_type" id="{{ $p }}policy_type" class="form-select">
            <option value="">{{ __('- Select -') }}</option>
            @foreach ($types as $code => $text)<option value="{{ $code }}" @selected((string) $v('policy_type') === (string) $code)>{{ __($text) }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}coverage_amount">{{ __('Insured value') }}</label>
        <input type="number" name="coverage_amount" id="{{ $p }}coverage_amount" class="form-control" min="0" step="0.01" value="{{ $v('coverage_amount', $cover ? null : ($valuation->amount ?? null)) }}">
        @if (! $cover && $valuation)<div class="form-text">{{ __('Filled in from the current valuation. Change it if the cover differs.') }}</div>@endif
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}currency">{{ __('Currency') }} *</label>
        <select name="currency" id="{{ $p }}currency" class="form-select" required>
            @foreach ($currencies as $code => $text)<option value="{{ $code }}" @selected((string) $v('currency', $cover ? null : ($valuation->currency ?? $defaultCurrency)) === (string) $code)>{{ $text }}</option>@endforeach
        </select>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}start_date">{{ __('Cover starts') }} *</label>
        <input type="date" name="start_date" id="{{ $p }}start_date" class="form-control" required value="{{ $v('start_date') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}end_date">{{ __('Cover ends') }} *</label>
        <input type="date" name="end_date" id="{{ $p }}end_date" class="form-control" required value="{{ $v('end_date') }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="{{ $p }}renewal_date">{{ __('Renewal date') }}</label>
        <input type="date" name="renewal_date" id="{{ $p }}renewal_date" class="form-control" value="{{ $v('renewal_date') }}">
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}loan_id">{{ __('Loan covered') }}</label>
        <select name="loan_id" id="{{ $p }}loan_id" class="form-select">
            <option value="">{{ __('Not for a loan') }}</option>
            @foreach ($loans as $lid => $text)<option value="{{ $lid }}" @selected((string) $v('loan_id') === (string) $lid)>{{ $text }}</option>@endforeach
        </select>
        <div class="form-text">{{ $loans ? __('An indemnity is usually for a loan out.') : __('This object is not in any loan out.') }}</div>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="{{ $p }}notes">{{ __('Note') }}</label>
        <input type="text" name="notes" id="{{ $p }}notes" class="form-control" maxlength="5000" value="{{ $v('notes') }}">
    </div>
    @if ($cover)
        <div class="col-12"><button type="submit" class="btn btn-success btn-sm"><i class="fas fa-save me-1"></i>{{ __('Save changes') }}</button></div>
    @else
        @include('spectrum::_procedure-action-submit', ['label' => __('Record cover'), 'icon' => 'fa-shield-alt'])
    @endif
</form>
