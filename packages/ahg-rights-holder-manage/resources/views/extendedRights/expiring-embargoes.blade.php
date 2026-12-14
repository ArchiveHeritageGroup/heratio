@extends('theme::layouts.1col')

@section('title', __('Expiring Embargoes'))
@section('body-class', 'extended-rights expiring-embargoes')

@section('title-block')
  <h1 class="mb-0"><i class="fas fa-clock me-2"></i>{{ __('Expiring Embargoes') }}</h1>
@endsection

@section('content')
<div class="card">
  <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
    <h4 class="mb-0">{{ __('Embargoes Expiring Within :days Days', ['days' => $days]) }}</h4>
    <div class="btn-group btn-group-sm">
      <a href="{{ route('extended-rights.expiring-embargoes', ['days' => 7]) }}" class="btn {{ $days == 7 ? 'atom-btn-white' : 'btn-outline-dark' }}">{{ __('7 days') }}</a>
      <a href="{{ route('extended-rights.expiring-embargoes', ['days' => 30]) }}" class="btn {{ $days == 30 ? 'atom-btn-white' : 'btn-outline-dark' }}">{{ __('30 days') }}</a>
      <a href="{{ route('extended-rights.expiring-embargoes', ['days' => 90]) }}" class="btn {{ $days == 90 ? 'atom-btn-white' : 'btn-outline-dark' }}">{{ __('90 days') }}</a>
    </div>
  </div>
  <div class="card-body p-0">
    @if($embargoes->isEmpty())
      <div class="alert alert-success m-3"><i class="fas fa-check-circle me-2"></i>{{ __('No embargoes expiring within the next :days days.', ['days' => $days]) }}</div>
    @else
      <div class="table-responsive">
        <table class="table table-striped table-hover mb-0">
          <thead>
            <tr style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
              <th>{{ __('Object') }}</th><th>{{ __('Expiry Date') }}</th><th>{{ __('Days Remaining') }}</th><th>{{ __('Restriction') }}</th><th>{{ __('Actions') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($embargoes as $embargo)
            @php
              $embargo = (object) $embargo;
              $daysRemaining = (int) ($embargo->days_remaining ?? 0);
              $urgencyClass = $daysRemaining <= 7 ? 'table-danger' : ($daysRemaining <= 14 ? 'table-warning' : '');
            @endphp
            <tr class="{{ $urgencyClass }}">
              <td>
                @if($embargo->slug)<a href="{{ url('/'.$embargo->slug) }}">{{ $embargo->object_title ?: '#'.$embargo->object_id }}</a>@else{{ $embargo->object_title ?: '#'.$embargo->object_id }}@endif
              </td>
              <td>{{ $embargo->end_date ?? '' }}</td>
              <td>
                @if($daysRemaining <= 7)
                  <span class="badge bg-danger">{{ __(':count days', ['count' => $daysRemaining]) }}</span>
                @elseif($daysRemaining <= 14)
                  <span class="badge bg-warning text-dark">{{ __(':count days', ['count' => $daysRemaining]) }}</span>
                @else
                  <span class="badge bg-info">{{ __(':count days', ['count' => $daysRemaining]) }}</span>
                @endif
              </td>
              <td>{{ $formOptions['embargo_type_options'][$embargo->embargo_type] ?? $embargo->embargo_type }} - {{ $embargo->reason ? ($formOptions['embargo_reason_options'][$embargo->reason] ?? $embargo->reason) : '-' }}</td>
              <td>
                <form method="POST" action="{{ route('extended-rights.lift-embargo', $embargo->id) }}" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Are you sure you want to lift this embargo?')) }})">
                  @csrf
                  <button type="submit" class="btn btn-sm btn-outline-success" title="{{ __('Lift Embargo') }}" aria-label="{{ __('Lift Embargo') }}"><i class="fas fa-unlock"></i></button>
                </form>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
  <div class="card-footer text-muted">{{ __('Total: :count embargoes', ['count' => count($embargoes)]) }}</div>
</div>
@endsection
