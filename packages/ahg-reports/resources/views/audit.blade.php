@extends('theme::layouts.1col')
{{-- One view for every audit report (/admin/reports/audit/*): ReportController::audit() gives title, icon and rows. --}}
@section('title', $title)
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-reports::_menu')</div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1><i class="fas {{ $icon }} me-2"></i>{{ $title }}</h1>
      <div>
        <a href="{{ route('reports.dashboard') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
      </div>
    </div>

    @if(session('error'))
      <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- Filters --}}
    <div class="card mb-3">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff"><i class="fas fa-filter me-2"></i>{{ __('Filters') }}</div>
      <div class="card-body">
        <form method="get" class="row g-3">
          <div class="col-md-3">
            <label class="form-label" for="rep-dateStart">{{ __('Date Start') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="date" id="rep-dateStart" name="dateStart" class="form-control form-control-sm" value="{{ request('dateStart') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="rep-dateEnd">{{ __('Date End') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="date" id="rep-dateEnd" name="dateEnd" class="form-control form-control-sm" value="{{ request('dateEnd') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="rep-limit">{{ __('Per Page') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select id="rep-limit" name="limit" class="form-select form-select-sm">
              <option value="25" {{ request('limit',25)==25?'selected':'' }}>25</option>
              <option value="50" {{ request('limit')==50?'selected':'' }}>50</option>
              <option value="100" {{ request('limit')==100?'selected':'' }}>100</option>
            </select>
          </div>
          <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn atom-btn-white btn-sm"><i class="fas fa-search me-1"></i>{{ __('Search') }}</button>
          </div>
        </form>
      </div>
    </div>

    {{-- Results --}}
    <div class="card">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-bordered table-sm table-striped mb-0">
            <thead>
              <tr>
                <th>{{ __('Audit ID') }}</th>
                <th>{{ __('User') }}</th>
                <th>{{ __('Action') }}</th>
                <th>{{ __('Date/Time') }}</th>
                <th>{{ __('Record') }}</th>
                <th>{{ __('Type') }}</th>
                <th>{{ __('Details') }}</th>
              </tr>
            </thead>
            <tbody>
              @forelse($records as $item)
              <tr>
                <td>{{ $item->id ?? '' }}</td>
                <td>{{ $item->username ?? '' }}</td>
                <td>
                  <span class="badge {{ match (true) {
                      in_array($item->action, ['create', 'insert', 'add']) => 'bg-success',
                      in_array($item->action, ['update', 'edit']) => 'bg-warning text-dark',
                      $item->action === 'delete' => 'bg-danger',
                      default => 'bg-secondary',
                  } }}">{{ __(\AhgCore\Support\AuditActionLabels::label($item->action)) }}</span>
                </td>
                <td><small>{{ $item->action_date_time ?? $item->created_at ?? '' }}</small></td>
                <td>
                  @if($item->url)<a href="{{ $item->url }}">{{ $item->name ?: $item->record_id }}</a>@else{{ $item->name ?: ($item->record_id ?? '-') }}@endif
                  @if($item->identifier)<br><small class="text-muted">{{ $item->identifier }}</small>@endif
                </td>
                <td>{{ \Illuminate\Support\Str::headline(preg_replace('/^Qubit/', '', $item->db_table)) }}</td>
                <td><small class="text-muted">{{ $item->details }}</small></td>
              </tr>
              @empty
              <tr><td colspan="7" class="text-center text-muted py-3">{{ __('No audit records found') }}</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    {{-- Pagination --}}
    @if(method_exists($records, 'links'))
      <div class="mt-3">{{ $records->appends(array_map(fn ($v) => $v ?? '', request()->query()))->links() }}</div>
    @endif
  </div>
</div>
@endsection