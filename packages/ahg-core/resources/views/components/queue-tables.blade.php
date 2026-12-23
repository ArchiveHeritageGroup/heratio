{{--
  Waiting, running and failed queue jobs (heratio#1811, #1813).
  @include('ahg-core::components.queue-tables', ['counts' => ..., 'waiting' => [...], 'failed' => [...]])
  Data comes from AhgCore\Services\QueueMonitorService; this partial never queries.
--}}
<div class="row g-3 mb-4">
  @foreach(['waiting' => [__('Waiting'), 'secondary'], 'running' => [__('Running'), 'primary'], 'failed' => [__('Failed'), 'danger']] as $k => [$label, $tone])
    <div class="col-4">
      <div class="card text-center h-100 border-{{ $tone }}">
        <div class="card-body py-3">
          <div class="fs-3 fw-bold text-{{ $tone }}">{{ (int) ($counts[$k] ?? 0) }}</div>
          <div class="text-muted small">{{ $label }}</div>
        </div>
      </div>
    </div>
  @endforeach
</div>

<h2 class="h5">{{ __('Waiting and running') }}</h2>
@if(empty($waiting))
  <p class="text-muted">{{ __('No jobs are waiting or running.') }}</p>
@else
  <div class="table-responsive mb-4">
    <table class="table table-bordered table-sm align-middle">
      <thead><tr><th>{{ __('Job') }}</th><th>{{ __('Works on') }}</th><th>{{ __('Queue') }}</th><th>{{ __('State') }}</th><th>{{ __('Attempts') }}</th><th>{{ __('Queued') }}</th><th>{{ __('Started') }}</th></tr></thead>
      <tbody>
        @foreach($waiting as $j)
          <tr>
            <td title="{{ $j->class }}">{{ $j->job ?: __('Unknown') }}</td>
            <td>{{ $j->subject ?? '-' }}</td>
            <td>{{ $j->queue }}</td>
            <td><span class="badge bg-{{ $j->state === 'running' ? 'primary' : 'secondary' }}">{{ $j->state === 'running' ? __('Running') : __('Waiting') }}</span></td>
            <td>{{ $j->attempts }}</td>
            <td>{{ $j->queued_at }}</td>
            <td>{{ $j->started_at ?? '-' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif

<h2 class="h5">{{ __('Failed') }}</h2>
@if(empty($failed))
  <p class="text-muted">{{ __('No failed jobs.') }}</p>
@else
  <div class="table-responsive">
    <table class="table table-bordered table-sm align-middle">
      <thead><tr><th>{{ __('Job') }}</th><th>{{ __('Works on') }}</th><th>{{ __('Queue') }}</th><th>{{ __('Error') }}</th><th>{{ __('Failed at') }}</th><th>{{ __('Actions') }}</th></tr></thead>
      <tbody>
        @foreach($failed as $j)
          <tr>
            <td title="{{ $j->class }}">{{ $j->job ?: __('Unknown') }}</td>
            <td>{{ $j->subject ?? '-' }}</td>
            <td>{{ $j->queue }}</td>
            <td class="small text-break">{{ $j->error }}</td>
            <td class="text-nowrap">{{ $j->failed_at }}</td>
            <td class="text-nowrap">
              @if(Route::has('job.queue-retry'))
                <form method="post" action="{{ route('job.queue-retry', $j->uuid) }}" class="d-inline">@csrf
                  <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Retry') }}</button>
                </form>
                <form method="post" action="{{ route('job.queue-forget', $j->uuid) }}" class="d-inline" onsubmit="return confirm(@js(__('Remove this failed job without running it?')));">@csrf
                  <button type="submit" class="btn btn-sm atom-btn-outline-danger">{{ __('Remove') }}</button>
                </form>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endif
