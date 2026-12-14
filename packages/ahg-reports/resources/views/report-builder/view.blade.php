@extends('theme::layouts.1col')
@section('title', $report->name)
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-reports::_menu')</div>
  <div class="col-md-9">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
      <h1 class="mb-0"><i class="fas fa-table me-2"></i>{{ $report->name }}</h1>
      <a href="{{ route('reports.builder.index') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('All reports') }}</a>
    </div>
    @if($report->description)<p class="text-muted mb-2">{{ $report->description }}</p>@endif

    @foreach(['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $class)
      @if(session($key))<div class="alert alert-{{ $class }}">{{ session($key) }}</div>@endif
    @endforeach
    @if($error)<div class="alert alert-danger">{{ $error }}</div>@endif

    <div class="card mb-3">
      <div class="card-body py-2">
        <div><strong>{{ __('Data source') }}:</strong> {{ $sourceLabel }} &middot; <strong>{{ __('Rows') }}:</strong> {{ number_format($total) }}</div>
        <div><strong>{{ __('Filters') }}:</strong> {{ $summary['filters'] ? implode('; ', $summary['filters']) : __('none') }}</div>
        <div><strong>{{ __('Sort') }}:</strong> {{ $summary['sort'] ? implode(', ', $summary['sort']) : __('default order') }}</div>
      </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
      <a href="{{ route('reports.builder.export', [$report->id, 'csv']) }}" class="btn btn-sm atom-btn-outline-success"><i class="fas fa-file-csv me-1"></i>{{ __('CSV') }}</a>
      <a href="{{ route('reports.builder.export', [$report->id, 'xlsx']) }}" class="btn btn-sm atom-btn-outline-success"><i class="fas fa-file-excel me-1"></i>{{ __('Excel') }}</a>
      <a href="{{ route('reports.builder.export', [$report->id, 'pdf']) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-file-pdf me-1"></i>{{ __('PDF') }}</a>
      <form method="post" action="{{ route('reports.builder.clone', $report->id) }}" class="d-inline">
        @csrf
        <button type="submit" class="btn btn-sm atom-btn-white"><i class="fas fa-copy me-1"></i>{{ __('Copy') }}</button>
      </form>
      @if($canWrite)
        <a href="{{ route('reports.builder.edit', $report->id) }}" class="btn btn-sm atom-btn-white"><i class="fas fa-pencil-alt me-1"></i>{{ __('Edit') }}</a>
        <form method="post" action="{{ route('reports.builder.delete', $report->id) }}" class="d-inline" onsubmit="return confirm(@js(__('Delete this report? The records themselves are not touched.')));">
          @csrf
          <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('Delete') }}</button>
        </form>
      @endif
    </div>

    <div class="card">
      <div class="table-responsive">
        <table class="table table-bordered table-sm table-striped mb-0">
          <thead>
            <tr>@foreach($headings as $h)<th scope="col" style="background:#10373E;color:#fff">{{ $h['label'] }}</th>@endforeach</tr>
          </thead>
          <tbody>
            @forelse($rows as $row)
              <tr>
                @foreach($headings as $key => $h)
                  @php $v = $row[$key] ?? null; @endphp
                  <td class="{{ in_array($h['type'], ['number', 'money'], true) ? 'text-end text-nowrap' : '' }}">
                    @if($v === null)
                      <span class="text-muted">-</span>
                    @elseif($h['type'] === 'url')
                      <a href="{{ $v }}">{{ __('Open') }}</a>
                    @else
                      {{ \Illuminate\Support\Str::limit((string) $v, 200) }}
                    @endif
                  </td>
                @endforeach
              </tr>
            @empty
              <tr><td colspan="{{ count($headings) }}" class="text-center text-muted py-3">{{ __('No records match this report.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    <div class="mt-3">{{ $paginator->links() }}</div>
  </div>
</div>
@endsection
