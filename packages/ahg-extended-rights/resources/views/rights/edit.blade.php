@extends('theme::layouts.1col')

@section('title', ($isNew ? 'Add' : 'Edit') . ' Rights - ' . ($resource->title ?? $resource->slug))
@section('body-class', 'rights edit')

@section('title-block')
  <div class="multiline-header d-flex flex-column mb-3">
    <h1 class="mb-0">{{ $resource->title ?? $resource->slug }}</h1>
    <span class="small">{{ $isNew ? __('Add rights') : __('Edit rights') }}</span>
  </div>
@endsection

@section('content')
<form method="post" action="{{ $isNew
    ? route('ext-rights.store', $resource->slug)
    : route('ext-rights.update', [$resource->slug, $right->id]) }}"
    id="rightsEditForm" autocomplete="off">
    @csrf

    <div class="accordion mb-3" id="rightsAccordion">

        {{-- Rights Basis Section --}}
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#basisSection">
                    {{ __('Rights basis') }}
                </button>
            </h2>
            <div id="basisSection" class="accordion-collapse collapse show">
                <div class="accordion-body">

                    <div class="mb-3">
                        <label class="form-label" for="basis">{{ __('Basis') }} <span class="text-danger">*</span></label>
                        <select name="basis" id="basis" class="form-select" required>
                            <option value="">{{ __('-- Select --') }}</option>
                            @foreach($formOptions['basis_options'] as $value => $label)
                                <option value="{{ $value }}" {{ old('basis', $right->basis ?? '') === $value ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="rights_statement_id">{{ __('Rights Statement') }}</label>
                        <select name="rights_statement_id" id="rights_statement_id" class="form-select">
                            <option value="">{{ __('-- Select --') }}</option>
                            @foreach($formOptions['rights_statements'] as $stmt)
                                <option value="{{ $stmt->id }}" {{ old('rights_statement_id', $right->rights_statement_id ?? '') == $stmt->id ? 'selected' : '' }}>
                                    {{ $stmt->name ?? $stmt->code ?? '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text">{{ __('Standardized statement from rightsstatements.org') }}</div>
                    </div>

                    {{-- Copyright Fields --}}
                    <div id="copyrightFields" class="basis-fields" style="display: none;">
                        <hr><h6 class="text-muted mb-3">{{ __('Copyright Information') }}</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="copyright_status">{{ __('Copyright status') }}</label>
                                <select name="copyright_status" id="copyright_status" class="form-select">
                                    <option value="">{{ __('-- Select --') }}</option>
                                    @foreach($formOptions['copyright_status_options'] as $v => $l)
                                        <option value="{{ $v }}" {{ old('copyright_status', $right->copyright_status ?? '') === $v ? 'selected' : '' }}>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="copyright_status_date" class="form-label">{{ __('Status determination date') }}</label>
                                <input type="date" name="copyright_status_date" id="copyright_status_date" class="form-control" value="{{ old('copyright_status_date', $right->copyright_determination_date ?? '') }}">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="copyright_jurisdiction">{{ __('Jurisdiction') }}</label>
                                <input type="text" name="copyright_jurisdiction" id="copyright_jurisdiction" class="form-control" maxlength="10" placeholder="{{ __('Country code, e.g. GB') }}" value="{{ old('copyright_jurisdiction', $right->copyright_jurisdiction ?? '') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="copyright_note" class="form-label">{{ __('Copyright note') }}</label>
                            <textarea name="copyright_note" id="copyright_note" class="form-control" rows="2">{{ old('copyright_note', $right->copyright_note ?? '') }}</textarea>
                        </div>
                    </div>

                    {{-- License Fields --}}
                    <div id="licenseFields" class="basis-fields" style="display: none;">
                        <hr><h6 class="text-muted mb-3">{{ __('License Information') }}</h6>
                        <div class="mb-3">
                            <label class="form-label" for="cc_license_id">{{ __('Creative Commons License') }}</label>
                            <select name="cc_license_id" id="cc_license_id" class="form-select">
                                <option value="">{{ __('-- None --') }}</option>
                                @foreach($formOptions['cc_licenses'] as $license)
                                    <option value="{{ $license->id }}" {{ old('cc_license_id', $right->cc_license_id ?? '') == $license->id ? 'selected' : '' }}>
                                        {{ ($license->code ?? '') . ' - ' . ($license->name ?? '') }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="license_identifier" class="form-label">{{ __('License identifier') }}</label>
                            <input type="text" name="license_identifier" id="license_identifier" class="form-control" value="{{ old('license_identifier', $right->license_identifier ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label for="license_terms" class="form-label">{{ __('License terms') }}</label>
                            <textarea name="license_terms" id="license_terms" class="form-control" rows="3">{{ old('license_terms', $right->license_terms ?? '') }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="license_note">{{ __('License note') }}</label>
                            <textarea name="license_note" id="license_note" class="form-control" rows="2">{{ old('license_note', $right->license_note ?? '') }}</textarea>
                        </div>
                    </div>

                    {{-- Statute Fields --}}
                    <div id="statuteFields" class="basis-fields" style="display: none;">
                        <hr><h6 class="text-muted mb-3">{{ __('Statute Information') }}</h6>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="statute_jurisdiction" class="form-label">{{ __('Jurisdiction') }}</label>
                                <input type="text" name="statute_jurisdiction" id="statute_jurisdiction" class="form-control" maxlength="10" placeholder="{{ __('Country code, e.g. GB') }}" value="{{ old('statute_jurisdiction', $right->statute_jurisdiction ?? '') }}">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="statute_determination_date" class="form-label">{{ __('Determination date') }}</label>
                                <input type="date" name="statute_determination_date" id="statute_determination_date" class="form-control" value="{{ old('statute_determination_date', $right->statute_determination_date ?? '') }}">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="statute_citation" class="form-label">{{ __('Statute citation') }}</label>
                            <input type="text" name="statute_citation" id="statute_citation" class="form-control" value="{{ old('statute_citation', $right->statute_citation ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label for="statute_note" class="form-label">{{ __('Statute note') }}</label>
                            <textarea name="statute_note" id="statute_note" class="form-control" rows="2">{{ old('statute_note', $right->statute_note ?? '') }}</textarea>
                        </div>
                    </div>

                    {{-- Donor Fields --}}
                    <div id="donorFields" class="basis-fields" style="display: none;">
                        <hr><h6 class="text-muted mb-3">{{ __('Donor Information') }}</h6>
                        <div class="mb-3">
                            <label for="donor_name" class="form-label">{{ __('Donor name') }}</label>
                            <input type="text" name="donor_name" id="donor_name" class="form-control" value="{{ old('donor_name', $right->donor_name ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="donor_note">{{ __('Donor note') }}</label>
                            <textarea name="donor_note" id="donor_note" class="form-control" rows="2">{{ old('donor_note', $right->donor_note ?? '') }}</textarea>
                        </div>
                    </div>

                    {{-- Policy Fields --}}
                    <div id="policyFields" class="basis-fields" style="display: none;">
                        <hr><h6 class="text-muted mb-3">{{ __('Policy Information') }}</h6>
                        <div class="mb-3">
                            <label for="policy_identifier" class="form-label">{{ __('Policy identifier') }}</label>
                            <input type="text" name="policy_identifier" id="policy_identifier" class="form-control" value="{{ old('policy_identifier', $right->policy_identifier ?? '') }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="policy_note">{{ __('Policy note') }}</label>
                            <textarea name="policy_note" id="policy_note" class="form-control" rows="2">{{ old('policy_note', $right->policy_note ?? '') }}</textarea>
                        </div>
                    </div>

                    {{-- Common Date Fields --}}
                    <hr>
                    <div class="row">
                        <div class="col-md-5 mb-3">
                            <label for="start_date" class="form-label">{{ __('Start date') }}</label>
                            <input type="date" name="start_date" id="start_date" class="form-control" value="{{ old('start_date', $right->start_date ?? '') }}">
                        </div>
                        <div class="col-md-5 mb-3">
                            <label for="end_date" class="form-label">{{ __('End date') }}</label>
                            <input type="date" name="end_date" id="end_date" class="form-control" value="{{ old('end_date', $right->end_date ?? '') }}">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="end_date_open" id="end_date_open" value="1" {{ old('end_date_open', ($right && empty($right->end_date) && !empty($right->start_date)) ? 1 : 0) ? 'checked' : '' }}>
                                <label class="form-check-label" for="end_date_open">{{ __('Open') }}</label>
                            </div>
                        </div>
                    </div>

                    <hr><h6 class="text-muted mb-3">{{ __('Rights holder') }}</h6>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="copyright_holder_actor_id">{{ __('Rights holder record') }}</label>
                            <select name="copyright_holder_actor_id" id="copyright_holder_actor_id" class="form-select">
                                <option value="">{{ __('-- None --') }}</option>
                                @foreach($formOptions['rights_holders'] as $holder)
                                    <option value="{{ $holder->id }}" {{ old('copyright_holder_actor_id', $right->copyright_holder_actor_id ?? '') == $holder->id ? 'selected' : '' }}>{{ $holder->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">{{ __('Rights holders and donors. Add a new one under Rights holders.') }}</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="copyright_holder">{{ __('Rights holder name') }}</label>
                            <input type="text" name="copyright_holder" id="copyright_holder" class="form-control" maxlength="255" value="{{ old('copyright_holder', $right->copyright_holder ?? '') }}">
                            <div class="form-text">{{ __('Left empty, the name of the record chosen is used.') }}</div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="rights_holder_uri">{{ __('Rights holder URI') }}</label>
                        <input type="url" name="rights_holder_uri" id="rights_holder_uri" class="form-control" maxlength="500" placeholder="https://" value="{{ old('rights_holder_uri', $right->rights_holder_uri ?? '') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="rights_note">{{ __('Rights note') }}</label>
                        <textarea name="rights_note" id="rights_note" class="form-control" rows="3">{{ old('rights_note', $right->rights_note ?? '') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="restriction_note">{{ __('Usage conditions') }}</label>
                        <textarea name="restriction_note" id="restriction_note" class="form-control" rows="2">{{ old('restriction_note', $right->restriction_note ?? '') }}</textarea>
                    </div>

                </div>
            </div>
        </div>

        {{-- TK / BC labels (they belong to the object, not to one record) --}}
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#tkSection">
                    {{ __('Traditional Knowledge and Biocultural labels') }}
                    @if(count($selectedTk ?? []))<span class="badge bg-secondary ms-2">{{ count($selectedTk) }}</span>@endif
                </button>
            </h2>
            <div id="tkSection" class="accordion-collapse collapse">
                <div class="accordion-body">
                    <p class="text-muted small">{{ __('Labels apply to the object as a whole and are kept when a rights record is deleted.') }}</p>
                    <input type="hidden" name="tk_labels_present" value="1">
                    <div class="row">
                        @foreach($formOptions['tk_labels'] as $tk)
                            <div class="col-md-4 mb-2">
                                <div class="form-check">
                                    <input type="checkbox" name="tk_label_ids[]" value="{{ $tk->id }}" class="form-check-input" id="tk_{{ $tk->id }}"
                                        {{ in_array($tk->id, old('tk_label_ids', $selectedTk ?? [])) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="tk_{{ $tk->id }}">{{ $tk->name ?? $tk->code }} <small class="text-muted">({{ $tk->code }})</small></label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Granted Rights (Acts) Section --}}
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#actsSection">
                    {{ __('Act / Granted rights') }}
                </button>
            </h2>
            <div id="actsSection" class="accordion-collapse collapse">
                <div class="accordion-body">
                    <p class="text-muted small">{{ __('Define what actions are allowed or restricted.') }}</p>

                    <div id="grantedRightsContainer">
                        @php
                        $grantedRights = [];
                        if (isset($right) && isset($right->grants) && count($right->grants) > 0) {
                            $grantedRights = $right->grants->toArray();
                        }
                        if (empty($grantedRights)) {
                            $grantedRights = [(object) ['act' => '', 'restriction' => 'allow', 'restriction_note' => '']];
                        }
                        @endphp
                        @foreach($grantedRights as $i => $g)
                        <div class="granted-right-row row mb-2">
                            <div class="col-md-4">
                                <select name="acts[]" aria-label="{{ __('Act') }}" class="form-select form-select-sm">
                                    <option value="">{{ __('-- Select act --') }}</option>
                                    @foreach($formOptions['act_options'] as $v => $l)
                                        <option value="{{ $v }}" {{ (is_object($g) ? ($g->act ?? '') : ($g['act'] ?? '')) === $v ? 'selected' : '' }}>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="restrictions[]" aria-label="{{ __('Restriction') }}" class="form-select form-select-sm">
                                    @foreach($formOptions['restriction_options'] as $v => $l)
                                        <option value="{{ $v }}" {{ (is_object($g) ? ($g->restriction ?? 'allow') : ($g['restriction'] ?? 'allow')) === $v ? 'selected' : '' }}>{{ $l }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="restriction_reasons[]" aria-label="{{ __('Reason (optional)') }}" class="form-control form-control-sm" placeholder="{{ __('Reason (optional)') }}" value="{{ is_object($g) ? ($g->restriction_note ?? '') : ($g['restriction_reason'] ?? '') }}">
                            </div>
                            <div class="col-md-1">
                                <button type="button" class="btn btn-sm btn-outline-danger remove-grant" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                                    <i class="fas fa-times"></i>
                                </button>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-secondary" id="addGrantedRight">
                        <i class="fas fa-plus me-1"></i>{{ __('Add act') }}
                    </button>
                </div>
            </div>
        </div>

    </div>

    {{-- Form Actions --}}
    <section class="actions mb-3 nav gap-2" style="background-color:#495057;border-radius:.375rem;padding:1rem;">
      <a href="{{ route('ext-rights.index', $resource->slug) }}" class="btn atom-btn-outline-light">{{ __('Cancel') }}</a>
      <button type="submit" class="btn atom-btn-outline-light"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
    </section>
</form>
@endsection

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var basisSelect = document.getElementById('basis');

    function showBasisFields() {
        document.querySelectorAll('.basis-fields').forEach(function(el) {
            el.style.display = 'none';
        });
        var basis = basisSelect.value;
        var fieldMap = {
            'copyright': 'copyrightFields',
            'license': 'licenseFields',
            'statute': 'statuteFields',
            'donor': 'donorFields',
            'policy': 'policyFields'
        };
        if (fieldMap[basis]) {
            document.getElementById(fieldMap[basis]).style.display = 'block';
        }
    }

    basisSelect.addEventListener('change', showBasisFields);

    showBasisFields();

    document.getElementById('addGrantedRight').addEventListener('click', function() {
        var container = document.getElementById('grantedRightsContainer');
        var template = container.querySelector('.granted-right-row').cloneNode(true);
        template.querySelectorAll('input, select').forEach(function(el) {
            // A select needs a choice: with none it is not sent and the rows shift.
            if (el.tagName === 'SELECT') { el.selectedIndex = 0; } else { el.value = ''; }
        });
        container.appendChild(template);
    });

    document.getElementById('grantedRightsContainer').addEventListener('click', function(e) {
        if (e.target.closest('.remove-grant')) {
            var rows = document.querySelectorAll('.granted-right-row');
            if (rows.length > 1) {
                e.target.closest('.granted-right-row').remove();
            }
        }
    });
});
</script>
@endpush
