@extends('theme::layouts.1col')

@section('title', 'Browse ' . mb_strtolower(config('app.ui_label_accession', 'Accession')) . 's')
@section('body-class', 'browse accession')

@section('title-block')
  <h1>{{ __('Browse :value1s', ['value1' => mb_strtolower(config('app.ui_label_accession', 'Accession'))]) }}</h1>
@endsection

@section('before-content')
  <div class="d-flex flex-wrap gap-2 mb-3">
    @include('ahg-core::components.inline-search', [
        'label' => 'Search accessions',
        'landmarkLabel' => 'Accession',
    ])

    <div class="d-flex flex-wrap gap-2 ms-auto">
      @include('ahg-core::components.sort-pickers', [
          'options' => $sortOptions,
          'default' => 'lastUpdated',
      ])
    </div>
  </div>
@endsection

@section('content')
  <div class="table-responsive mb-3">
    <table class="table table-bordered mb-0">
      <thead>
        <tr>
          <th>{{ __('Accession number') }}</th>
          <th>{{ __('Title') }}</th>
          <th>{{ __('Acquisition date') }}</th>
          <th>{{ __('Acquisition type') }}</th>
          <th>{{ __('Resource type') }}</th>
          <th>{{ __('Status') }}</th>
          <th>{{ __('Priority') }}</th>
          @if(request('sort') === 'lastUpdated')
            <th>{{ __('Updated') }}</th>
          @endif
        </tr>
      </thead>
      <tbody>
        @foreach($pager->getResults() as $doc)
          <tr>
            <td class="w-20">
              <a href="{{ route('accession.show', $doc['slug']) }}">
                {{ $doc['identifier'] ?: '-' }}
              </a>
            </td>
            <td>
              <a href="{{ route('accession.show', $doc['slug']) }}">
                {{ $doc['name'] ?: '[Untitled]' }}
              </a>
            </td>
            <td class="w-20">
              {{ $doc['accession_date'] ? \Carbon\Carbon::parse($doc['accession_date'])->format('Y-m-d') : '' }}
            </td>
            <td>
              @if(!empty($doc['acquisition_type_id']) && isset($termNames[$doc['acquisition_type_id']]))
                {{ $termNames[$doc['acquisition_type_id']] }}
              @endif
            </td>
            <td>
              @if(!empty($doc['resource_type_id']) && isset($termNames[$doc['resource_type_id']]))
                {{ $termNames[$doc['resource_type_id']] }}
              @endif
            </td>
            <td>
              @if(!empty($doc['processing_status_id']) && isset($termNames[$doc['processing_status_id']]))
                <span class="badge bg-info text-dark">{{ $termNames[$doc['processing_status_id']] }}</span>
              @endif
            </td>
            <td>
              @if(!empty($doc['processing_priority_id']) && isset($termNames[$doc['processing_priority_id']]))
                <span class="badge bg-warning text-dark">{{ $termNames[$doc['processing_priority_id']] }}</span>
              @endif
            </td>
            @if(request('sort') === 'lastUpdated')
              <td class="w-20">
                {{ $doc['updated_at'] ? \Carbon\Carbon::parse($doc['updated_at'])->format('Y-m-d H:i') : '' }}
              </td>
            @endif
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
@endsection

@section('after-content')
  @include('ahg-core::components.pager', ['pager' => $pager])

  <section class="actions mb-3 d-flex flex-wrap gap-2">
    <a href="{{ route('accession.create') }}" class="btn atom-btn-outline-light">{{ __('Add new') }}</a>
    <a href="{{ route('accession.offers.index') }}" class="btn atom-btn-outline-light"><i class="fas fa-hand-holding me-1"></i>{{ __('Offers') }}</a>
    <a href="{{ route('accession.export-csv') }}" class="btn atom-btn-outline-light"><i class="fas fa-download me-1"></i>{{ __('Export CSV') }}</a>
    @if(auth()->check() && \AhgCore\Services\AclService::isAdministrator(auth()->user()))
      <a href="{{ route('accession.caais-export-all') }}" class="btn atom-btn-outline-light" title="{{ __('All accessions in the CAAIS 1.0 profile, including confidential sources') }}"><i class="fas fa-file-code me-1"></i>{{ __('Export CAAIS') }}</a>
      <a href="{{ route('accession.caais-export-all', ['external' => 1]) }}" class="btn atom-btn-outline-light" title="{{ __('Leaves out sources marked confidential, for sharing outside the institution') }}"><i class="fas fa-file-export me-1"></i>{{ __('Export CAAIS (external)') }}</a>
      <a href="{{ route('accession.dashboard') }}" class="btn atom-btn-outline-light"><i class="fas fa-tachometer-alt me-1"></i>{{ __('Dashboard') }}</a>
      <a href="{{ route('accession.valuation-report') }}" class="btn atom-btn-outline-light"><i class="fas fa-coins me-1"></i>{{ __('Valuation report') }}</a>
    @endif
  </section>
@endsection
