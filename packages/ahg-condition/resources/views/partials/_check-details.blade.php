{{--
  One condition check's recorded fields. Shared by the check page and the
  printable report. Expects $conditionCheck. Empty fields are left out.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@php
  $cc = $conditionCheck;
  $pick = fn (...$cols) => collect($cols)->map(fn ($c) => $cc->{$c} ?? null)->first(fn ($v) => $v !== null && $v !== '');
  $details = [
    __('Reference') => $pick('condition_check_reference', 'condition_reference'),
    __('Check date') => $cc->check_date ? substr((string) $cc->check_date, 0, 10) : null,
    __('Reason') => $cc->check_reason ? ucfirst(str_replace('_', ' ', $cc->check_reason)) : null,
    __('Checked by') => $cc->checked_by ?? null,
    __('Overall condition') => \AhgCondition\Services\ConditionService::ratingLabel($pick('overall_condition', 'condition_rating')),
    __('Completeness') => $cc->completeness ? ucfirst(str_replace('_', ' ', $cc->completeness)) : null,
    __('Treatment priority') => $cc->treatment_priority ? ucfirst($cc->treatment_priority) : null,
    __('Next check') => $cc->next_check_date ?? null,
    __('Material') => ($cc->material_type ?? null) && $cc->material_type !== 'conass' ? ucfirst($cc->material_type) : null,
    __('Workflow state') => $cc->workflow_state ? ucfirst(str_replace('_', ' ', $cc->workflow_state)) : null,
  ];
  $texts = [
    __('Condition') => $pick('condition_description', 'condition_note', 'condition_notes'),
    __('Completeness notes') => $cc->completeness_note ?? null,
    __('Hazards') => $pick('hazards_noted', 'hazard_note'),
    __('Technical assessment') => $cc->technical_assessment ?? null,
    __('Recommendations') => $pick('recommendations', 'recommended_treatment'),
    __('Environment') => $cc->environment_recommendation ?? null,
    __('Handling') => $cc->handling_recommendation ?? null,
    __('Display') => $cc->display_recommendation ?? null,
    __('Storage') => $cc->storage_recommendation ?? null,
    __('Packing') => $cc->packing_recommendation ?? null,
  ];
  $templateData = is_string($cc->template_data ?? null) ? json_decode($cc->template_data, true) : null;
@endphp

<dl class="row mb-0">
  @foreach($details as $label => $value)
    @if($value !== null && $value !== '' && $value !== '-')
      <dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8">{{ $value }}</dd>
    @endif
  @endforeach
</dl>

@php $anyText = collect($texts)->filter(fn ($v) => $v !== null && $v !== '')->isNotEmpty(); @endphp
@if($anyText)
  <h2 class="h6 mt-3">{{ __('Notes and recommendations') }}</h2>
  <dl class="row mb-0">
    @foreach($texts as $label => $value)
      @if($value !== null && $value !== '')
        <dt class="col-sm-4">{{ $label }}</dt><dd class="col-sm-8" style="white-space:pre-line">{{ $value }}</dd>
      @endif
    @endforeach
  </dl>
@endif

@if(is_array($templateData) && $templateData)
  <h2 class="h6 mt-3">{{ __('Template answers') }}</h2>
  <dl class="row mb-0">
    @foreach($templateData as $key => $value)
      <dt class="col-sm-4">{{ ucfirst(str_replace('_', ' ', (string) $key)) }}</dt>
      <dd class="col-sm-8">{{ is_array($value) ? implode(', ', array_map('strval', \Illuminate\Support\Arr::flatten($value))) : (is_bool($value) ? ($value ? __('Yes') : __('No')) : $value) }}</dd>
    @endforeach
  </dl>
@endif
