@extends('theme::layouts.1col')
{{-- One view for every listing report (/admin/reports/report-*): ReportController::listing() gives title, icon, columns and rows. --}}
@section('title', $title)
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">
    @include('ahg-reports::_menu')
  </div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1><i class="fas {{ $icon }} me-2"></i>{{ $title }}</h1>
      <div>
        <a href="{{ route('reports.select') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to Reports') }}</a>
        @if($results->isNotEmpty())
          <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-sm atom-btn-outline-success ms-1"><i class="fas fa-file-csv me-1"></i>CSV</a>
        @endif
      </div>
    </div>

    {{-- Filter --}}
    <div class="card mb-3">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff"><i class="fas fa-filter me-2"></i>{{ __('Filter Options') }}</div>
      <div class="card-body">
        <form method="get" class="row g-3">
          <div class="col-md-3">
            <label class="form-label" for="rep-culture">{{ __('Culture') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select id="rep-culture" name="culture" class="form-select form-select-sm">
              @foreach($cultures ?? [app()->getLocale()] as $c)
                <option value="{{ $c }}" {{ request('culture', app()->getLocale()) === $c ? 'selected' : '' }}>{{ \Locale::getDisplayName($c, app()->getLocale()) ?: $c }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="rep-dateStart">{{ __('Date Start') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="date" id="rep-dateStart" name="dateStart" class="form-control form-control-sm" value="{{ request('dateStart') }}">
          </div>
          <div class="col-md-3">
            <label class="form-label" for="rep-dateEnd">{{ __('Date End') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <input type="date" id="rep-dateEnd" name="dateEnd" class="form-control form-control-sm" value="{{ request('dateEnd') }}">
          </div>
          <div class="col-md-3 d-flex align-items-end gap-2">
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
                @foreach($columns as $col)
                  <th>{{ $col }}</th>
                @endforeach
              </tr>
            </thead>
            <tbody>
              @forelse($results ?? [] as $row)
              <tr>
                @foreach((array)$row as $val)
                  <td>{{ Str::limit($val, 80) ?: '-' }}</td>
                @endforeach
              </tr>
              @empty
              <tr><td colspan="{{ count($columns) }}" class="text-center text-muted py-3">{{ __('No results found') }}</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

    @if(isset($results) && method_exists($results, 'links'))
      <div class="mt-3">{{ $results->appends(array_map(fn ($v) => $v ?? '', request()->query()))->links() }}</div>
    @endif
  </div>
</div>
@endsection