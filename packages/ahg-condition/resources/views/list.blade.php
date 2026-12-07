{{--
  Every condition check, newest first, with a filter on the overall rating.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@section('title', __('Condition checks'))
@section('body-class', 'condition list')

@section('content')
<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="fas fa-list me-2"></i>{{ __('Condition checks') }}</h1>
    <a href="{{ url('/admin/condition') }}" class="btn btn-outline-secondary btn-sm">{{ __('Condition dashboard') }}</a>
  </div>

  <form method="get" action="{{ route('condition.list') }}" class="row g-2 align-items-end mb-3">
    <div class="col-auto">
      <label for="condition" class="form-label">{{ __('Overall condition') }}</label>
      <select id="condition" name="condition" class="form-select">
        <option value="">{{ __('All') }}</option>
        @foreach($filter as $code => $label)
          <option value="{{ $code }}" @selected($current === (string) $code)>{{ $label }}</option>
        @endforeach
      </select>
    </div>
    <div class="col-auto"><button type="submit" class="btn btn-primary">{{ __('Filter') }}</button></div>
  </form>

  @if($conditions->isEmpty())
    <div class="alert alert-info">{{ $current !== '' ? __('No checks with that condition.') : __('No condition checks have been recorded yet.') }}</div>
  @else
    <p class="text-muted small">{{ trans_choice('{1} One check|[2,*] :count checks', $conditions->count(), ['count' => $conditions->count()]) }}</p>
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr><th>{{ __('Date') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Record') }}</th><th>{{ __('Condition') }}</th><th>{{ __('Checked by') }}</th><th>{{ __('Next check') }}</th><th></th></tr>
        </thead>
        <tbody>
          @foreach($conditions as $c)
            <tr>
              <td>{{ $c->check_date ? substr((string) $c->check_date, 0, 10) : '-' }}</td>
              <td>{{ $c->condition_check_reference ?: ($c->condition_reference ?: '#'.$c->id) }}</td>
              <td>{{ $c->object_title ?: '-' }}</td>
              <td>{{ \AhgCondition\Services\ConditionService::ratingLabel($c->overall_condition ?: ($c->condition_rating ?? null)) }}</td>
              <td>{{ $c->checked_by ?: '-' }}</td>
              <td>{{ $c->next_check_date ?: '-' }}</td>
              <td><a href="{{ route('condition.view', $c->id) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
