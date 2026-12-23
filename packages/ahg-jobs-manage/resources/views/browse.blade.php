@extends('theme::layouts.1col')

@section('title', 'Manage jobs')
@section('body-class', 'browse jobs')

@section('title-block')
  <h1>{{ __('Manage jobs') }}</h1>
@endsection

@section('before-content')
  @if(session('notice'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
      {{ session('notice') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
    </div>
  @endif

  {{-- Stats cards --}}
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card text-center h-100">
        <div class="card-body py-3">
          <div class="fs-3 fw-bold">{{ (int) ($stats['total'] ?? 0) }}</div>
          <div class="text-muted small">{{ __('Total') }}</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center h-100 border-primary">
        <div class="card-body py-3">
          <div class="fs-3 fw-bold text-primary">{{ (int) ($stats['running'] ?? 0) }}</div>
          <div class="text-muted small">{{ __('Active') }}</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center h-100 border-success">
        <div class="card-body py-3">
          <div class="fs-3 fw-bold text-success">{{ (int) ($stats['completed'] ?? 0) }}</div>
          <div class="text-muted small">{{ __('Completed') }}</div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card text-center h-100 border-danger">
        <div class="card-body py-3">
          <div class="fs-3 fw-bold text-danger">{{ (int) ($stats['error'] ?? 0) }}</div>
          <div class="text-muted small">{{ __('Failed') }}</div>
        </div>
      </div>
    </div>
  </div>

  {{-- Admin tip --}}
  @if(auth()->check() && $pager->getNbResults() > 0)
    <div class="alert alert-info alert-dismissible fade show" role="alert">
      <i class="fas fa-info-circle me-1"></i> {{ __('You may only clear jobs belonging to you.') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
    </div>
  @endif

  {{-- Filter pills + action buttons --}}
  <div class="d-flex flex-wrap gap-2 mb-3">
    <ul class="nav nav-pills">
      <li class="nav-item">
        <a href="{{ route('job.browse') }}" class="nav-link {{ ($currentStatus === '' || $currentStatus === 'all') ? 'active' : '' }}">
          {{ __('All') }}
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('job.browse', ['status' => 'running']) }}" class="nav-link {{ $currentStatus === 'running' ? 'active' : '' }}">
          {{ __('Active') }}
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('job.browse', ['status' => 'completed']) }}" class="nav-link {{ $currentStatus === 'completed' ? 'active' : '' }}">
          {{ __('Completed') }}
        </a>
      </li>
      <li class="nav-item">
        <a href="{{ route('job.browse', ['status' => 'error']) }}" class="nav-link {{ $currentStatus === 'error' ? 'active' : '' }}">
          {{ __('Failed') }}
        </a>
      </li>
    </ul>

    <div class="d-flex flex-wrap gap-2 ms-auto">
      <a href="{{ route('job.browse', array_merge(request()->query(), [])) }}" class="btn btn-outline-secondary btn-sm" title="{{ __('Refresh') }}">
        <i class="fas fa-sync-alt"></i> {{ __('Refresh') }}
      </a>
      <button type="button" class="btn btn-outline-secondary btn-sm" id="auto-refresh-toggle" title="{{ __('Toggle auto refresh') }}">
        <i class="fas fa-sync"></i> {{ __('Auto refresh:') }} <span id="auto-refresh-label">{{ __('off') }}</span>
      </button>
      @if(Route::has('job.export-csv'))
        <a href="{{ route('job.report') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-chart-bar me-1"></i>{{ __('Jobs report') }}</a>
        <a href="{{ route('job.queue-browse') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-stream me-1"></i>{{ __('Queue') }}</a>
        <a href="{{ route('job.queue-batches') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-layer-group me-1"></i>{{ __('Queue batches') }}</a>
        <a href="{{ route('job.export-csv') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('Export CSV') }}">
          <i class="fas fa-download"></i> {{ __('Export CSV') }}
        </a>
      @endif
      @if(($stats['completed'] ?? 0) + ($stats['error'] ?? 0) > 0 && Route::has('job.clear-inactive'))
        <form method="post" action="{{ route('job.clear-inactive') }}" class="d-inline" onsubmit="return confirm(@js(__('Delete all completed and failed jobs?')));">
          @csrf
          <button type="submit" class="btn btn-outline-danger btn-sm" title="{{ __('Clear inactive jobs') }}">
            <i class="fas fa-trash-alt"></i> {{ __('Clear inactive') }}
          </button>
        </form>
      @endif
    </div>
  </div>
@endsection

@section('content')
  @if($pager->getNbResults())
    <div class="table-responsive mb-3">
      <table class="table table-bordered table-hover mb-0">
        <thead>
          <tr>
            <th>{{ __('Job name') }}</th>
            <th>{{ __('Status') }}</th>
            <th>{{ __('User') }}</th>
            <th>{{ __('Created') }}</th>
            <th>{{ __('Completed') }}</th>
            <th>{{ __('Related object') }}</th>
            <th>{{ __('Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($pager->getResults() as $job)
            <tr>
              <td>{{ $job['name'] ?: '[Unknown]' }}</td>
              <td>
                @if($job['status_id'] == 184)
                  <span class="badge bg-success">{{ __('Completed') }}</span>
                @elseif($job['status_id'] == 185)
                  <span class="badge bg-danger">{{ __('Error') }}</span>
                @else
                  <span class="badge bg-primary">{{ __('In progress') }}</span>
                @endif
              </td>
              <td>{{ $job['user_name'] ?: ($job['username'] ?? 'System') }}</td>
              <td>{{ !empty($job['created_at']) ? \Carbon\Carbon::parse($job['created_at'])->format('Y-m-d g:i A') : '' }}</td>
              <td>{{ !empty($job['completed_at']) ? \Carbon\Carbon::parse($job['completed_at'])->format('Y-m-d g:i A') : '' }}</td>
              <td>
                @if(!empty($job['object_slug']))
                  <a href="{{ url('/' . $job['object_slug']) }}">{{ $job['object_slug'] }}</a>
                @elseif(!empty($job['object_id']))
                  <span class="text-muted">#{{ (int) $job['object_id'] }}</span>
                @else
                  <span class="text-muted">-</span>
                @endif
              </td>
              <td>
                <div class="btn-group btn-group-sm">
                  <a href="{{ route('job.show', $job['id']) }}" class="btn btn-outline-primary btn-sm" title="{{ __('Report') }}">
                    <i class="fas fa-file-alt"></i>
                  </a>
                  @if(in_array((int) $job['status_id'], [184, 185], true) && Route::has('job.destroy'))
                    <form method="post" action="{{ route('job.destroy', $job['id']) }}" class="d-inline" onsubmit="return confirm(@js(__('Delete this job?')));">
                      @csrf
                      <button type="submit" class="btn btn-outline-danger btn-sm" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}">
                        <i class="fas fa-trash-alt" aria-hidden="true"></i>
                      </button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="alert alert-info">{{ __('No jobs found.') }}</div>
  @endif
@endsection

@section('after-content')
  @include('ahg-core::components.pager', ['pager' => $pager])

  <div class="text-muted small text-center mb-3">
    {{ __('Showing :value1 of :value2 job(s)', ['value1' => $pager->getNbResults() ? count($pager->getResults()) : 0, 'value2' => $pager->getNbResults()]) }}
  </div>

  {{-- Auto-refresh toggle --}}
  <script>
    (function() {
      var refreshInterval = 15000;
      var timerId = null;
      var toggleBtn = document.getElementById('auto-refresh-toggle');
      var label = document.getElementById('auto-refresh-label');
      var autoRefreshOn = false;

      function startAutoRefresh() {
        if (timerId) clearInterval(timerId);
        timerId = setInterval(function() {
          window.location.reload();
        }, refreshInterval);
        autoRefreshOn = true;
        label.textContent = 'on';
        toggleBtn.classList.remove('btn-outline-secondary');
        toggleBtn.classList.add('btn-secondary');
      }

      function stopAutoRefresh() {
        if (timerId) { clearInterval(timerId); timerId = null; }
        autoRefreshOn = false;
        label.textContent = 'off';
        toggleBtn.classList.remove('btn-secondary');
        toggleBtn.classList.add('btn-outline-secondary');
      }

      toggleBtn.addEventListener('click', function() {
        if (autoRefreshOn) { stopAutoRefresh(); } else { startAutoRefresh(); }
      });

      document.addEventListener('visibilitychange', function() {
        if (document.hidden && autoRefreshOn) {
          clearInterval(timerId); timerId = null;
        } else if (!document.hidden && autoRefreshOn) {
          startAutoRefresh();
        }
      });
    })();
  </script>
@endsection
