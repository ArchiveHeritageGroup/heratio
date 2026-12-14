@extends('theme::layouts.1col')
@section('title', 'Recent Updates Report')
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">
    @include('ahg-reports::_menu')
    @include('ahg-reports::_filters', [
      'action' => route('reports.recent'),
      'dateOfDefault' => 'updated_at',
      'extraFilters' => view('ahg-reports::_record-class-filter', ['options' => $classOptions ?? [], 'selected' => $params['className'] ?? ''])->render(),
    ])
  </div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1><i class="fas fa-clock me-2"></i>{{ __('Recent Updates') }}</h1>
      <span class="badge bg-primary fs-6">{{ __(':count results', ['count' => number_format($total)]) }}</span>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered table-striped table-sm">
        <thead>
          <tr>
            <th>{{ __('Type') }}</th><th>{{ __('Name') }}</th><th>{{ __('Identifier') }}</th><th>{{ __('Created') }}</th><th>{{ __('Updated') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($results as $row)
            <tr>
              <td>{{ $classOptions[$row->class_name] ?? str_replace('Qubit', '', $row->class_name) }}</td>
              <td>@if($row->url)<a href="{{ $row->url }}">{{ $row->name ?: __('[Untitled]') }}</a>@else{{ $row->name ?: '-' }}@endif</td>
              <td>{{ $row->identifier ?: '-' }}</td>
              <td>{{ $row->created_at ? \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i') : '' }}</td>
              <td>{{ $row->updated_at ? \Carbon\Carbon::parse($row->updated_at)->format('Y-m-d H:i') : '' }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-muted text-center">{{ __('No results') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('ahg-reports::_pagination')
  </div>
</div>
@endsection
