@extends('theme::layouts.2col')

@section('title', __('Rights Report'))
@section('body-class', 'admin rights-admin report')

@section('sidebar')
  @include('ahg-extended-rights::admin._sidebar')
@endsection

@section('title-block')
  <div class="d-flex justify-content-between align-items-center">
    <h1 class="mb-0">
      <i class="fas fa-chart-bar me-2"></i>
      @switch($type ?? 'summary')
        @case('embargoes') {{ __('Embargoes Report') }} @break
        @case('orphan_works') {{ __('Orphan Works Report') }} @break
        @case('tk_labels') {{ __('TK Labels Report') }} @break
        @default {{ __('Rights Summary Report') }}
      @endswitch
    </h1>
    @if(($type ?? 'summary') !== 'summary')
    <a href="{{ route('ext-rights-admin.report', ['type' => $type, 'export' => 'csv']) }}" class="btn btn-outline-success btn-sm">
      <i class="fas fa-file-csv me-1"></i>{{ __('Export CSV') }}
    </a>
    @endif
  </div>
@endsection

@section('content')
  {{-- Report Type Tabs --}}
  <ul class="nav nav-tabs mb-4">
    <li class="nav-item">
      <a class="nav-link {{ ($type ?? 'summary') === 'summary' ? 'active' : '' }}" href="{{ route('ext-rights-admin.report', ['type' => 'summary']) }}">
        {{ __('Summary') }}
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ ($type ?? '') === 'embargoes' ? 'active' : '' }}" href="{{ route('ext-rights-admin.report', ['type' => 'embargoes']) }}">
        {{ __('Embargoes') }}
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ ($type ?? '') === 'orphan_works' ? 'active' : '' }}" href="{{ route('ext-rights-admin.report', ['type' => 'orphan_works']) }}">
        {{ __('Orphan Works') }}
      </a>
    </li>
    <li class="nav-item">
      <a class="nav-link {{ ($type ?? '') === 'tk_labels' ? 'active' : '' }}" href="{{ route('ext-rights-admin.report', ['type' => 'tk_labels']) }}">
        {{ __('TK Labels') }}
      </a>
    </li>
  </ul>

  @if(($type ?? 'summary') === 'summary')
    {{-- Summary Statistics --}}
    @if(is_array($data))
    <div class="row">
      @foreach([
        __('Records') => $data['total_objects'], __('Records with rights') => $data['objects_with_any_rights'],
        __('Records without rights') => $data['objects_without_rights'], __('Rights records') => $data['total_rights_records'],
        __('Active Embargoes') => $data['active_embargoes'], __('Expiring Soon') => $data['expiring_soon'],
        __('TK Labels assigned') => $data['tk_label_assignments'], __('Orphan work searches in progress') => $data['orphan_works_in_progress'],
      ] as $label => $value)
        <div class="col-md-3 mb-3">
          <div class="card text-center h-100">
            <div class="card-body">
              <h3 class="mb-0">{{ number_format($value) }}</h3>
              <small class="text-muted">{{ $label }}</small>
            </div>
          </div>
        </div>
      @endforeach
    </div>

    {{-- Breakdown charts --}}
    @if(!empty($data['by_basis']))
    <div class="card mt-4">
      <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
        <h5 class="mb-0">{{ __('Rights by Basis') }}</h5>
      </div>
      <div class="card-body p-0">
        <table class="table table-striped mb-0">
          <thead><tr><th>{{ __('Basis') }}</th><th class="text-end">{{ __('Count') }}</th></tr></thead>
          <tbody>
            @foreach($data['by_basis'] as $basis => $count)
            <tr><td>{{ $formOptions['basis_options'][$basis] ?? ucfirst(str_replace('_', ' ', (string) $basis)) }}</td><td class="text-end">{{ number_format($count) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif

    @if(!empty($data['by_rights_statement']))
    <div class="card mt-4">
      <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
        <h5 class="mb-0">{{ __('By Rights Statement') }}</h5>
      </div>
      <div class="card-body p-0">
        <table class="table table-striped mb-0">
          <thead><tr><th>{{ __('Statement Code') }}</th><th class="text-end">{{ __('Count') }}</th></tr></thead>
          <tbody>
            @foreach($data['by_rights_statement'] as $code => $count)
            <tr><td><span class="badge bg-secondary">{{ $code }}</span></td><td class="text-end">{{ number_format($count) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif

    @if(!empty($data['by_rights_holder']))
    <div class="card mt-4">
      <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
        <h5 class="mb-0">{{ __('By Rights Holder') }}</h5>
      </div>
      <div class="card-body p-0">
        <table class="table table-striped mb-0">
          <thead><tr><th>{{ __('Rights Holder') }}</th><th class="text-end">{{ __('Count') }}</th></tr></thead>
          <tbody>
            @foreach($data['by_rights_holder'] as $holder => $count)
            <tr><td>{{ $holder }}</td><td class="text-end">{{ number_format($count) }}</td></tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif
    @endif

  @else
    {{-- Data Table: the same columns as the CSV --}}
    @if(empty($table['rows']))
    <div class="alert alert-info">
      <i class="fas fa-info-circle me-2"></i>{{ __('No data found for this report.') }}
    </div>
    @else
    <div class="table-responsive">
      <table class="table table-striped table-hover">
        <thead class="table-light">
          <tr>@foreach($table['headings'] as $heading)<th>{{ $heading }}</th>@endforeach</tr>
        </thead>
        <tbody>
          @foreach($table['rows'] as $row)
          <tr>
            @foreach($row['cells'] as $i => $cell)
            <td>@if($i === 0 && $row['slug'])<a href="{{ url('/'.$row['slug']) }}">{{ $cell }}</a>@else{{ $cell !== '' ? $cell : '-' }}@endif</td>
            @endforeach
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  @endif
@endsection
