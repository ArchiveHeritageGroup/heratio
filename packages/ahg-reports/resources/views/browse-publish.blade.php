@extends('theme::layouts.1col')
@section('title', 'Descriptions in draft')
@section('body-class', 'admin reports')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-reports::_menu')</div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1><i class="fas fa-eye me-2"></i>{{ __('Descriptions in draft') }}</h1>
      <a href="{{ route('reports.browse') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
    </div>
    <p class="text-muted">{{ __('Archival descriptions that are not yet published, most recently changed first. Open a record to review it and publish it there, so the approval workflow and the rights checks apply.') }}</p>

    <div class="card">
      <div class="table-responsive">
        <table class="table table-bordered table-sm table-striped mb-0">
          <thead>
            <tr>
              <th>{{ __('Title') }}</th>
              <th>{{ __('Identifier') }}</th>
              <th>{{ __('Level of description') }}</th>
              <th>{{ __('Updated') }}</th>
            </tr>
          </thead>
          <tbody>
            @forelse($items as $item)
            <tr>
              <td>@if($item->slug)<a href="{{ url('/'.$item->slug) }}">{{ $item->title ?: __('Untitled') }}</a>@else{{ $item->title ?: __('Untitled') }}@endif</td>
              <td>{{ $item->identifier ?: '-' }}</td>
              <td>{{ $item->level ?: '-' }}</td>
              <td>{{ $item->updated_at ? \Carbon\Carbon::parse($item->updated_at)->format('Y-m-d') : '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="4" class="text-center text-muted py-3">{{ __('No descriptions are in draft.') }}</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
    <div class="mt-3">{{ $items->links() }}</div>
  </div>
</div>
@endsection
