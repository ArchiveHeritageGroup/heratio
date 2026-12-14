@extends('theme::layouts.1col')
@section('title', 'Security Access')
@section('body-class', 'browse audit')
@section('content')
  <div class="multiline-header d-flex align-items-center mb-3">
    <i class="fas fa-3x fa-shield-alt me-3" aria-hidden="true"></i>
    <div class="d-flex flex-column"><h1 class="mb-0">{{ __('Security Access') }}</h1></div>
  </div>
  @include('ahg-audit-trail::_filter')

  <h2 class="h5">{{ __('Access decisions') }}</h2>
  @if(count($decisions))
    <div class="table-responsive"><table class="table table-bordered table-hover mb-3">
      <thead><tr><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Requested') }}</th><th>{{ __('Classification') }}</th><th>{{ __('Decision') }}</th><th>{{ __('Reviewer') }}</th><th>{{ __('Notes') }}</th></tr></thead>
      <tbody>
        @foreach($decisions as $row)
          <tr class="{{ $row->status === 'denied' ? 'table-danger' : '' }}">
            <td><small>{{ $row->reviewed_at }}</small></td>
            <td>{{ $row->username ?? '-' }}</td>
            <td>{{ str_replace('_', ' ', $row->request_type) }}@if($row->slug): <a href="{{ url('/'.$row->slug) }}">{{ $row->title ?: $row->slug }}</a>@endif</td>
            <td>{{ $row->classification ?? '-' }}</td>
            <td><span class="badge bg-{{ $row->status === 'denied' ? 'danger' : 'success' }}">{{ __(ucfirst($row->status)) }}</span></td>
            <td>{{ $row->reviewer ?? '-' }}</td>
            <td>{{ $row->review_notes ?: '-' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $decisions->links('pagination::bootstrap-5') }}
  @else
    <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No access requests have been approved or denied.') }}</div>
  @endif

  <h2 class="h5 mt-4">{{ __('Activity on classified records') }}</h2>
  @if(count($accesses))
    <div class="table-responsive"><table class="table table-bordered table-hover mb-3">
      <thead><tr><th>{{ __('Date') }}</th><th>{{ __('User') }}</th><th>{{ __('Action') }}</th><th>{{ __('Record') }}</th><th>{{ __('Classification') }}</th><th>{{ __('IP') }}</th></tr></thead>
      <tbody>
        @foreach($accesses as $row)
          <tr>
            <td><small>{{ $row->created_at }}</small></td>
            <td>{{ $row->username ?: __('Anonymous') }}</td>
            <td>{{ $row->action }}</td>
            <td>@if($row->slug)<a href="{{ url('/'.$row->slug) }}">{{ $row->title ?: $row->slug }}</a>@else{{ $row->title ?? '-' }}@endif</td>
            <td><span class="badge bg-warning text-dark">{{ $row->classification }}</span></td>
            <td><small>{{ $row->ip_address ?? '-' }}</small></td>
          </tr>
        @endforeach
      </tbody>
    </table></div>
    {{ $accesses->links('pagination::bootstrap-5') }}
  @else
    <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No activity on classified records.') }}</div>
  @endif
  <div class="mt-3"><a href="{{ route('audit.browse') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Back to Audit Trail') }}</a></div>
@endsection
