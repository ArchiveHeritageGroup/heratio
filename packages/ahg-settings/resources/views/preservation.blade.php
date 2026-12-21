@extends('theme::layouts.2col')
@section('title', 'Preservation & Backup Settings')
@section('body-class', 'admin settings')

@section('sidebar')
  @include('ahg-settings::_menu', ['menu' => $menu ?? []])
@endsection

@section('title-block')
  <h1><i class="fas fa-cloud-upload-alt me-2"></i>{{ __('Preservation & Backup Settings') }}</h1>
@endsection

@section('content')
    <p class="text-muted">{{ __('Configure backup replication targets for digital preservation') }}</p>
    <div class="alert alert-warning">{{ __('Heratio records these targets and which packages still have to go to them. It does not copy the files itself yet, so do not count a target as a backup until copying has been set up separately.') }}</div>

    <div class="row mb-4">
      <div class="col-md-3">
        <div class="card bg-primary text-white"><div class="card-body text-center">
          <h3 class="mb-0">{{ $stats['total_targets'] ?? 0 }}</h3><small>{{ __('Total Targets') }}</small>
        </div></div>
      </div>
      <div class="col-md-3">
        <div class="card bg-success text-white"><div class="card-body text-center">
          <h3 class="mb-0">{{ $stats['active_targets'] ?? 0 }}</h3><small>{{ __('Active Targets') }}</small>
        </div></div>
      </div>
      <div class="col-md-3">
        <div class="card bg-info text-white"><div class="card-body text-center">
          <h3 class="mb-0">{{ $stats['successful_syncs'] ?? 0 }}</h3><small>{{ __('Successful Syncs') }}</small>
        </div></div>
      </div>
      <div class="col-md-3">
        <div class="card bg-{{ ($stats['failed_syncs'] ?? 0) > 0 ? 'danger' : 'secondary' }} text-white"><div class="card-body text-center">
          <h3 class="mb-0">{{ $stats['failed_syncs'] ?? 0 }}</h3><small>{{ __('Failed Syncs') }}</small>
        </div></div>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="fas fa-server me-2"></i>{{ __('Replication Targets') }}</span>
        <button type="button" class="btn atom-btn-white btn-sm" data-bs-toggle="modal" data-bs-target="#addTargetModal">
          <i class="fas fa-plus me-1"></i>{{ __('Add Target') }}
        </button>
      </div>
      <div class="table-responsive">
        <table class="table table-hover mb-0">
          <thead class="table-light">
            <tr><th>{{ __('Name') }}</th><th>{{ __('Type') }}</th><th>{{ __('Path/Bucket') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last Sync') }}</th><th>{{ __('Actions') }}</th></tr>
          </thead>
          <tbody>
            @forelse($targets ?? [] as $target)
              <tr>
                <td>
                  <strong>{{ $target->name }}</strong>
                  @if($target->description)<br><small class="text-muted">{{ $target->description }}</small>@endif
                </td>
                <td><span class="badge bg-secondary">{{ $types[$target->target_type] ?? $target->target_type }}</span></td>
                <td><code>{{ $target->config['path'] ?? $target->config['bucket'] ?? '-' }}</code></td>
                <td>
                  @if($target->is_active ?? false)
                    <span class="badge bg-success">{{ __('Active') }}</span>
                  @else
                    <span class="badge bg-secondary">{{ __('Inactive') }}</span>
                  @endif
                </td>
                <td>{{ $target->last_sync_at ?? __('Never') }}</td>
                <td>
                  <button type="button" class="btn btn-sm atom-btn-white" data-bs-toggle="modal" data-bs-target="#editTargetModal{{ $target->id }}" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><i class="fas fa-edit" aria-hidden="true"></i></button>
                  <form method="post" action="{{ route('settings.preservation') }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="action_type" value="toggle_target">
                    <input type="hidden" name="target_id" value="{{ $target->id }}">
                    @php $toggleLabel = $target->is_active ? __('Disable') : __('Enable'); @endphp
                    <button type="submit" class="btn btn-sm atom-btn-white" title="{{ $toggleLabel }}" aria-label="{{ $toggleLabel }}"><i class="fas fa-{{ $target->is_active ? 'pause' : 'play' }}" aria-hidden="true"></i></button>
                  </form>
                  <form method="post" action="{{ route('settings.preservation') }}" class="d-inline" onsubmit="return confirm(@js(__('Delete this target and its sync history?')));">
                    @csrf
                    <input type="hidden" name="action_type" value="delete_target">
                    <input type="hidden" name="target_id" value="{{ $target->id }}">
                    <button type="submit" class="btn btn-sm atom-btn-outline-danger" title="{{ __('Delete') }}" aria-label="{{ __('Delete') }}"><i class="fas fa-trash" aria-hidden="true"></i></button>
                  </form>
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-server fa-2x d-block mb-2"></i>{{ __('No replication targets configured.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    @include('ahg-settings::_preservation-target-modal', ['target' => null])
    @foreach($targets as $target)
      @include('ahg-settings::_preservation-target-modal', ['target' => $target])
    @endforeach

    <a href="{{ route('settings.index') }}" class="btn atom-btn-white">{{ __('Back to Settings') }}</a>

    <script>
      // Show only the connection fields the chosen type uses.
      document.querySelectorAll('[data-target-type]').forEach(function (select) {
        var update = function () {
          select.form.querySelectorAll('[data-types]').forEach(function (field) {
            var on = field.dataset.types.split(' ').indexOf(select.value) !== -1;
            field.hidden = !on;
            field.querySelector('input').disabled = !on;
          });
        };
        select.addEventListener('change', update);
        update();
      });
      document.addEventListener('DOMContentLoaded', function () {
        var failed = document.querySelector('[data-reopen]');
        if (failed && window.bootstrap) { new bootstrap.Modal(failed).show(); }
      });
    </script>
@endsection
