@extends('theme::layouts.1col')

@section('title', 'Accession dashboard')
@section('body-class', 'browse accession dashboard')

@section('title-block')
  <h1>{{ __('Accession dashboard') }}</h1>
@endsection

@section('before-content')
  <div class="d-flex flex-wrap gap-2 mb-3">
    <div class="d-flex flex-wrap gap-2 ms-auto">
      <a href="{{ route('accession.browse') }}" class="btn btn-sm atom-btn-white">{{ __('Browse :value1s', ['value1' => mb_strtolower(config('app.ui_label_accession', 'Accession'))]) }}</a>
      <a href="{{ route('accession.create') }}" class="btn btn-sm atom-btn-white">{{ __('Add new') }}</a>
      <a href="{{ route('accession.valuation-report') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-coins me-1"></i>{{ __('Valuation report') }}</a>
      <a href="{{ route('accession.appraisal-templates') }}" class="btn btn-sm atom-btn-white">{{ __('Appraisal templates') }}</a>
      <a href="{{ route('accession.intake-config') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-cog me-1"></i>{{ __('Intake settings') }}</a>
      <a href="{{ route('accession.numbering') }}" class="btn btn-sm atom-btn-white">{{ __('Numbering') }}</a>
    </div>
  </div>
@endsection

@section('content')
  <div class="row mb-4">
    <div class="col-md-4 mb-3">
      <div class="card h-100">
        <div class="card-body text-center">
          <h2 class="display-4">{{ number_format($total) }}</h2>
          <p class="text-muted mb-0">{{ __('Total accessions') }}</p>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-3">
      <div class="card h-100">
        <div class="card-body text-center">
          <h2 class="display-4">{{ number_format($recentCount) }}</h2>
          <p class="text-muted mb-0">{{ __('Added in last 30 days') }}</p>
        </div>
      </div>
    </div>
    <div class="col-md-4 mb-3">
      <div class="card h-100">
        <div class="card-body text-center">
          <a href="{{ route('accession.intake-queue') }}" class="btn atom-btn-white">
            {{ __('View intake queue') }}
          </a>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header" style="background:var(--ahg-primary);color:#fff">
          <h5 class="mb-0">{{ __('By processing status') }}</h5>
        </div>
        <div class="card-body p-0">
          <table class="table table-bordered mb-0">
            <thead>
              <tr><th>{{ __('Status') }}</th><th class="text-end">{{ __('Count') }}</th></tr>
            </thead>
            <tbody>
              @foreach($byStatus as $row)
                <tr>
                  <td>{{ $row->status_name }}</td>
                  <td class="text-end">{{ number_format($row->cnt) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-md-6 mb-4">
      <div class="card">
        <div class="card-header" style="background:var(--ahg-primary);color:#fff">
          <h5 class="mb-0">{{ __('By processing priority') }}</h5>
        </div>
        <div class="card-body p-0">
          <table class="table table-bordered mb-0">
            <thead>
              <tr><th>{{ __('Priority') }}</th><th class="text-end">{{ __('Count') }}</th></tr>
            </thead>
            <tbody>
              @foreach($byPriority as $row)
                <tr>
                  <td>{{ $row->priority_name }}</td>
                  <td class="text-end">{{ number_format($row->cnt) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
@endsection
