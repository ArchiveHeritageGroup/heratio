{{--
  Every condition check for one record, newest first.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@section('title', __('Condition checks - :title', ['title' => $title]))
@section('body-class', 'condition condition-check')

@section('content')
<div class="container-fluid py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ url('/'.$slug) }}">{{ $title }}</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ __('Condition checks') }}</li>
    </ol>
  </nav>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="fas fa-clipboard-check me-2"></i>{{ __('Condition checks') }}</h1>
    <a href="{{ route('io.condition', $slug) }}" class="btn btn-outline-secondary btn-sm">{{ __('Condition reports and checks') }}</a>
  </div>
  <p class="text-muted">{{ $title }}</p>

  @if($latest)
    <div class="alert alert-light border">
      {{ __('Latest check') }}: <strong>{{ \AhgCondition\Services\ConditionService::ratingLabel($latest->overall_condition ?: ($latest->condition_rating ?? null)) }}</strong>
      {{ __('on') }} {{ $latest->check_date ? substr((string) $latest->check_date, 0, 10) : '-' }}
      @if($latest->next_check_date) - {{ __('next check due') }} {{ $latest->next_check_date }}@endif
    </div>
  @endif

  @if($conditions->isEmpty())
    <div class="alert alert-info">{{ __('No condition checks have been recorded for this record.') }}</div>
  @else
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr><th>{{ __('Date') }}</th><th>{{ __('Reference') }}</th><th>{{ __('Condition') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Checked by') }}</th><th></th></tr>
        </thead>
        <tbody>
          @foreach($conditions as $c)
            <tr>
              <td>{{ $c->check_date ? substr((string) $c->check_date, 0, 10) : '-' }}</td>
              <td>{{ $c->condition_check_reference ?: ($c->condition_reference ?: '#'.$c->id) }}</td>
              <td>{{ \AhgCondition\Services\ConditionService::ratingLabel($c->overall_condition ?: ($c->condition_rating ?? null)) }}</td>
              <td>{{ $c->check_reason ? ucfirst(str_replace('_', ' ', $c->check_reason)) : '-' }}</td>
              <td>{{ $c->checked_by ?: '-' }}</td>
              <td><a href="{{ route('condition.view', $c->id) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
