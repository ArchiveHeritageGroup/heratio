@extends('theme::layouts.1col')
@section('title', __('Queue batches'))
@section('body-class', 'browse jobs')
@section('title-block')<h1>{{ __('Queue batches') }}</h1>@endsection
@section('content')
  @include('ahg-jobs-manage::_flash')
  <p class="text-muted">{{ __('Groups of queue jobs started together, with how far each has got. Individual jobs are on the Queue page.') }}</p>
  @if(empty($batches))
    <p class="text-muted">{{ __('No job batches have been started.') }}</p>
  @else
    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle">
        <thead><tr><th>{{ __('Batch') }}</th><th>{{ __('Progress') }}</th><th>{{ __('Jobs') }}</th><th>{{ __('Failed') }}</th><th>{{ __('State') }}</th><th>{{ __('Started') }}</th><th>{{ __('Finished') }}</th></tr></thead>
        <tbody>
          @foreach($batches as $b)
            <tr>
              <td>{{ $b->name ?: $b->id }}</td>
              <td style="min-width:10rem">
                <div class="progress" role="progressbar" aria-label="{{ __('Progress') }}" aria-valuenow="{{ $b->percent }}" aria-valuemin="0" aria-valuemax="100">
                  <div class="progress-bar {{ $b->failed ? 'bg-warning' : '' }}" style="width: {{ $b->percent }}%">{{ $b->percent }}%</div>
                </div>
              </td>
              <td>{{ __(':done of :total done', ['done' => $b->done, 'total' => $b->total]) }}</td>
              <td>{{ $b->failed }}</td>
              <td><span class="badge bg-{{ ['finished' => 'success', 'cancelled' => 'secondary', 'running' => 'primary'][$b->state] }}">{{ ['finished' => __('Finished'), 'cancelled' => __('Cancelled'), 'running' => __('Running')][$b->state] }}</span></td>
              <td class="text-nowrap">{{ $b->created_at }}</td>
              <td class="text-nowrap">{{ $b->finished_at ?? '-' }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
@endsection
