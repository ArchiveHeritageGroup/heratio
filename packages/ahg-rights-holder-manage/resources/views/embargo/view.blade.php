@extends('theme::layouts.1col')

@section('title', __('Embargo Details'))
@section('body-class', 'embargo view')

@section('title-block')
  <h1 class="mb-0">{{ __('Embargo Details') }}</h1>
@endsection

@section('content')
@php
  $status = $embargo['status'] ?? 'active';
  $statusColors = ['active' => 'danger', 'expired' => 'secondary', 'lifted' => 'success', 'pending' => 'warning'];
@endphp

<div class="card mb-4">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
    <h4 class="mb-0">{{ __('Embargo Information') }}
      <span class="badge bg-{{ $statusColors[$status] ?? 'secondary' }} float-end">{{ $formOptions['embargo_status_options'][$status] ?? ucfirst(str_replace('_', ' ', (string) $status)) }}</span>
    </h4>
  </div>
  <div class="card-body">
    <div class="row">
      <div class="col-md-6">
        <dl>
          <dt>{{ __('Object') }}</dt>
          <dd>@if($resource->slug)<a href="{{ url('/'.$resource->slug) }}">{{ $resource->title ?: '#'.$resource->id }}</a>@else{{ $resource->title ?: '#'.$resource->id }}@endif</dd>
          <dt>{{ __('Type') }}</dt>
          <dd>{{ $formOptions['embargo_type_options'][$embargo['embargo_type']] ?? ucfirst(str_replace('_', ' ', (string) $embargo['embargo_type'])) }}</dd>
          <dt>{{ __('Start Date') }}</dt>
          <dd>{{ $embargo['start_date'] ?? '-' }}</dd>
          <dt>{{ __('End Date') }}</dt>
          <dd>
            @if(empty($embargo['end_date']))
              <span class="text-danger">{{ __('Perpetual') }}</span>
            @elseif($embargo['end_date'] ?? null)
              {{ $embargo['end_date'] }}
            @else
              -
            @endif
          </dd>
        </dl>
      </div>
      <div class="col-md-6">
        <dl>
          @if(!empty($embargo['reason']))
            <dt>{{ __('Reason') }}</dt>
            <dd>{{ $formOptions['embargo_reason_options'][$embargo['reason']] ?? $embargo['reason'] }}</dd>
          @endif
          @if(!empty($embargo['public_message']))
            <dt>{{ __('Public Message') }}</dt>
            <dd>{{ $embargo['public_message'] }}</dd>
          @endif
          @if(!empty($embargo['notes']))
            <dt>{{ __('Internal Notes') }}</dt>
            <dd>{!! nl2br(e($embargo['notes'])) !!}</dd>
          @endif
        </dl>
      </div>
    </div>

    @if($status === 'lifted')
      <div class="alert alert-success">
        <strong>{{ __('This embargo was lifted') }}</strong>
        @if($embargo['lifted_at'] ?? null)
          {{ date('Y-m-d H:i', strtotime($embargo['lifted_at'])) }}
        @endif
          @if($embargo['lift_reason'] ?? null)
          <br>{{ __('Reason: :reason', ['reason' => $embargo['lift_reason']]) }}
        @endif
      </div>
    @endif
  </div>
</div>

{{-- Exceptions --}}
<div class="card mb-4">
  <div class="card-header d-flex justify-content-between align-items-center" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
    <h4 class="mb-0">{{ __('Exceptions') }}</h4>
  </div>
  <div class="card-body">
    @if($exceptions->isNotEmpty())
      <table class="table table-sm">
        <thead>
          <tr><th>{{ __('Type') }}</th><th>{{ __('Details') }}</th><th>{{ __('Valid Period') }}</th></tr>
        </thead>
        <tbody>
          @foreach($exceptions->map(fn ($x) => (array) $x) as $exception)
            <tr>
              <td>{{ ucfirst(str_replace('_', ' ', $exception['exception_type'] ?? '')) }}</td>
              <td>
                @if(($exception['exception_type'] ?? '') === 'ip_range')
                  {{ $exception['ip_range_start'] ?? '' }} - {{ $exception['ip_range_end'] ?? '' }}
                @elseif($exception['exception_id'] ?? null)
                  #{{ $exception['exception_id'] }}
                @endif
              </td>
              <td>
                @if(($exception['valid_from'] ?? null) || ($exception['valid_until'] ?? null))
                  {{ $exception['valid_from'] ?? '...' }} - {{ $exception['valid_until'] ?? '...' }}
                @else
                  {{ __('Always') }}
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <p class="text-muted">{{ __('No exceptions defined.') }}</p>
    @endif
  </div>
</div>

{{-- Audit Log --}}
<div class="card">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
    <h4 class="mb-0">{{ __('Audit Log') }}</h4>
  </div>
  <div class="card-body">
    @if($history->isNotEmpty())
      <table class="table table-sm">
        <thead>
          <tr><th>{{ __('Date') }}</th><th>{{ __('Action') }}</th><th>{{ __('User') }}</th><th>{{ __('IP Address') }}</th></tr>
        </thead>
        <tbody>
          @foreach($history as $log)
            <tr>
              <td>{{ $log->at ? date('Y-m-d H:i', strtotime($log->at)) : '-' }}</td>
              <td>{{ ucfirst(str_replace('_', ' ', $log->action)) }}@if($log->note)<br><small class="text-muted">{{ $log->note }}</small>@endif</td>
              <td>{{ $log->user ?? '-' }}</td>
              <td>{{ $log->ip ?? '-' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @else
      <p class="text-muted">{{ __('No audit log entries.') }}</p>
    @endif
  </div>
</div>

@endsection

@section('after-content')
  @auth
    <ul class="actions mb-3 nav gap-2" style="background-color:#495057;border-radius:.375rem;padding:1rem;">
      @if(! in_array($status, ['lifted', 'expired'], true) && \AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', (int) $embargo['object_id']))
        <li><a href="{{ route('embargo.liftForm', $embargo['id']) }}" class="btn atom-btn-white"><i class="fas fa-unlock me-1"></i> {{ __('Lift Embargo') }}</a></li>
      @endif
      <li><a href="{{ route('embargo.index') }}" class="btn atom-btn-outline-light">{{ __('Back to Embargoes') }}</a></li>
    </ul>
  @endauth
@endsection
