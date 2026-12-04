{{--
  "Condition assessment" link for a record page's Collections Management card,
  with a counter when the record has assessments the viewer may see.
  Usage: @include('ahg-condition::partials._condition-link', ['slug' => $x->slug, 'objectId' => $x->id, 'iconClass' => 'me-1'])

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@php($conditionCount = \AhgCondition\Services\ConditionService::countForRecord((int) $objectId))
<a href="{{ route('io.condition', $slug) }}" class="list-group-item list-group-item-action small d-flex justify-content-between align-items-center">
  <span><i class="fas fa-clipboard-check {{ $iconClass ?? 'me-1' }}"></i> {{ __('Condition assessment') }}</span>
  @if($conditionCount > 0)
    <span class="badge rounded-pill bg-secondary" title="{{ trans_choice(':count assessment|:count assessments', $conditionCount, ['count' => $conditionCount]) }}">{{ $conditionCount }}</span>
  @endif
</a>
