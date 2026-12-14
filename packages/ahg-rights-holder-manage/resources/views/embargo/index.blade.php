@extends('theme::layouts.1col')

@section('title', __('Embargo Management'))
@section('body-class', 'embargo index')

@section('title-block')
  <h1 class="mb-0">{{ __('Embargo Management') }}</h1>
@endsection

@section('content')

  {{-- Expiring Soon Alert --}}
  @if(isset($expiringEmbargoes) && count($expiringEmbargoes) > 0)
    <div class="alert alert-warning">
      <h5><i class="fas fa-exclamation-triangle"></i> {{ __('Embargoes Expiring Within 30 Days') }}</h5>
      <ul class="mb-0">
        @foreach($expiringEmbargoes->take(5) as $embargo)
          <li>
            <a href="{{ route('embargo.show', $embargo->id) }}">{{ $embargo->object_title ?: '#'.$embargo->object_id }}</a>
            - {{ __('Expires: :date', ['date' => $embargo->end_date]) }}
            @if(isset($embargo->days_remaining))
              ({{ __(':count days', ['count' => $embargo->days_remaining]) }})
            @endif
          </li>
        @endforeach
      </ul>
    </div>
  @endif

  {{-- Active Embargoes --}}
  <div class="card">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h4 class="mb-0">{{ __('Active Embargoes') }}</h4>
    </div>
    <div class="card-body p-0">
      @if(isset($activeEmbargoes) && count($activeEmbargoes) > 0)
        <table class="table table-striped table-hover mb-0">
          <thead>
            <tr style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
              <th>{{ __('Object') }}</th>
              <th>{{ __('Type') }}</th>
              <th>{{ __('Start Date') }}</th>
              <th>{{ __('End Date') }}</th>
              <th>{{ __('Reason') }}</th>
              <th>{{ __('Actions') }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach($activeEmbargoes as $embargo)
              <tr>
                <td>@if($embargo->slug)<a href="{{ url('/'.$embargo->slug) }}">{{ $embargo->object_title ?: '#'.$embargo->object_id }}</a>@else{{ $embargo->object_title ?: '#'.$embargo->object_id }}@endif</td>
                <td>
                  <span class="badge bg-{{ ($embargo->embargo_type ?? 'full') === 'full' ? 'danger' : 'warning' }}">
                    {{ $formOptions['embargo_type_options'][$embargo->embargo_type] ?? ucfirst(str_replace('_', ' ', (string) $embargo->embargo_type)) }}
                  </span>
                </td>
                <td>{{ $embargo->start_date ?? '-' }}</td>
                <td>
                  @if(! $embargo->end_date)
                    <span class="text-danger">{{ __('Perpetual') }}</span>
                  @elseif($embargo->end_date ?? null)
                    {{ $embargo->end_date }}
                  @else
                    -
                  @endif
                </td>
                <td>{{ $embargo->reason ? ($formOptions['embargo_reason_options'][$embargo->reason] ?? $embargo->reason) : '-' }}</td>
                <td>
                  <a href="{{ route('embargo.show', $embargo->id) }}" class="btn btn-sm atom-btn-white">{{ __('View') }}</a>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
        <div class="p-3">{{ $activeEmbargoes->links() }}</div>
      @else
        <p class="text-muted text-center py-4">{{ __('No active embargoes.') }}</p>
      @endif
    </div>
  </div>

  @if($pendingEmbargoes->isNotEmpty())
  <div class="card mt-4">
    <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
      <h4 class="mb-0">{{ __('Embargoes waiting for their start date') }}</h4>
    </div>
    <ul class="list-group list-group-flush">
      @foreach($pendingEmbargoes as $embargo)
        <li class="list-group-item"><a href="{{ route('embargo.show', $embargo->id) }}">{{ $embargo->object_title ?: '#'.$embargo->object_id }}</a> - {{ __('Starts: :date', ['date' => $embargo->start_date]) }}</li>
      @endforeach
    </ul>
  </div>
  @endif
@endsection
