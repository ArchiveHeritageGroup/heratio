{{-- Artwork placement request - detail (#1459) --}}
@extends('theme::layouts.1col')

@section('title', 'Request '.$requestRow->request_number)

@section('content')
<div class="container-fluid py-4">

  @include('ahg-artwork-request::_flash')

  @php
    $anyApproved = collect($works)->contains(fn($w) => in_array($w->status, ['approved','issued']));
    $canIssue = $canReview && in_array($requestRow->status, ['approved','fulfilled']);
    $purposeLabel = \AhgArtworkRequest\Services\ArtworkRequestService::purposeOptions()[$requestRow->purpose ?? ''] ?? $requestRow->purpose;
  @endphp

  <div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
    <div>
      <h1 class="h3 mb-1">{{ $requestRow->request_number }}</h1>
      <span class="badge bg-{{ in_array($requestRow->status, ['approved','fulfilled']) ? 'success' : ($requestRow->status === 'declined' ? 'danger' : ($requestRow->status === 'returned' ? 'info text-dark' : 'secondary')) }}">{{ $requestRow->status }}</span>
      @if($requestRow->decision_channel === 'offline')<span class="badge bg-info text-dark">{{ __('decided offline') }}</span>@endif
    </div>
    <div class="d-flex gap-2">
      <a href="{{ route('artwork-request.index') }}" class="btn btn-outline-secondary btn-sm">{{ __('My requests') }}</a>
      @if($canReview && $anyApproved && !$requestRow->loan_id)
        <form method="post" action="{{ route('artwork-request.create-loan', ['id' => $requestRow->id]) }}"
              onsubmit="return confirm('Create a loan record for the approved works? Movement and condition reports are tracked there.');">
          @csrf
          <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-exchange-alt me-1"></i> {{ __('Create loan record') }}</button>
        </form>
      @endif
      @if($canDelete ?? false)
        <form method="post" action="{{ route('artwork-request.destroy', ['id' => $requestRow->id]) }}" class="d-inline"
              onsubmit="return confirm(@js(__('Delete this request and its works and history? This cannot be undone.')));">
          @csrf
          <button type="submit" class="btn btn-outline-danger btn-sm"><i class="fas fa-trash me-1"></i> {{ __('Delete request') }}</button>
        </form>
      @endif
      @if($requestRow->loan_id)
        <a href="{{ url('/loan/'.$requestRow->loan_id) }}" class="btn btn-outline-primary btn-sm">{{ __('View loan') }}</a>
      @endif
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card mb-3">
        <div class="card-header">{{ __('Works') }}</div>
        <ul class="list-group list-group-flush">
          @foreach($works as $w)
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span>{{ $w->object_title ?: '#'.$w->information_object_id }}
                @if($w->object_identifier)<span class="small text-muted">· {{ $w->object_identifier }}</span>@endif
                @if($w->conflict_note)<span class="small text-warning d-block">{{ $w->conflict_note }}</span>@endif
              </span>
              <span class="text-end">
                <span class="badge bg-{{ in_array($w->status, ['approved','issued']) ? 'success' : ($w->status === 'declined' ? 'danger' : 'secondary') }}">{{ $w->status }}</span>
                @if($w->issued_at)<span class="small text-muted d-block">{{ __('Handed over') }} {{ substr($w->issued_at, 0, 10) }}</span>@endif
                @if($w->returned_at)<span class="small text-muted d-block">{{ __('Returned') }} {{ substr($w->returned_at, 0, 10) }}</span>@endif
                @if($canIssue && $w->status === 'approved')
                  <form method="post" action="{{ route('artwork-request.issue', ['id' => $requestRow->id]) }}" class="d-inline">
                    @csrf<input type="hidden" name="works[]" value="{{ $w->id }}">
                    <button type="submit" class="btn btn-outline-primary btn-sm mt-1">{{ __('Mark handed over') }}</button>
                  </form>
                @endif
                @if($canReview && in_array($w->status, ['approved','issued']) && in_array($requestRow->status, ['approved','fulfilled']))
                  <form method="post" action="{{ route('artwork-request.return', ['id' => $requestRow->id]) }}" class="d-inline"
                        onsubmit="return confirm('Record that this work is back with the gallery?');">
                    @csrf<input type="hidden" name="works[]" value="{{ $w->id }}">
                    <button type="submit" class="btn btn-outline-success btn-sm mt-1">{{ __('Mark returned') }}</button>
                  </form>
                @endif
              </span>
            </li>
          @endforeach
        </ul>
      </div>

      <div class="card mb-3">
        <div class="card-header">{{ __('Details') }}</div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-sm-3">{{ __('Requester') }}</dt><dd class="col-sm-9">{{ $requestRow->requester_name ?: '-' }} {{ $requestRow->requester_email ? '('.$requestRow->requester_email.')' : '' }}</dd>
            <dt class="col-sm-3">{{ __('Department') }}</dt><dd class="col-sm-9">{{ $requestRow->department ?: '-' }}</dd>
            <dt class="col-sm-3">{{ __('Period') }}</dt><dd class="col-sm-9">{{ $requestRow->requested_from }} to {{ $requestRow->requested_to }}</dd>
            <dt class="col-sm-3">{{ __('Purpose') }}</dt><dd class="col-sm-9">{{ $purposeLabel ?: '-' }}</dd>
            <dt class="col-sm-3">{{ __('Placement') }}</dt><dd class="col-sm-9">{{ trim(($requestRow->placement_building ?? '').' '.($requestRow->placement_floor ?? '').' '.($requestRow->placement_room ?? '')) ?: '-' }}
              @if($requestRow->placement_occupant)<span class="text-muted">({{ $requestRow->placement_occupant }})</span>@endif</dd>
            @if($requestRow->placement_notes)<dt class="col-sm-3">{{ __('Placement notes') }}</dt><dd class="col-sm-9">{{ $requestRow->placement_notes }}</dd>@endif
            @if($requestRow->justification)<dt class="col-sm-3">{{ __('Justification') }}</dt><dd class="col-sm-9">{{ $requestRow->justification }}</dd>@endif
            @if($requestRow->review_notes)<dt class="col-sm-3">{{ __('Review notes') }}</dt><dd class="col-sm-9">{{ $requestRow->review_notes }}</dd>@endif
          </dl>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-header">{{ __('History') }}</div>
        <ul class="list-group list-group-flush">
          @forelse($log as $l)
            <li class="list-group-item">
              <div class="d-flex justify-content-between">
                <strong class="text-capitalize">{{ str_replace('_', ' ', $l->event) }}</strong>
                <span class="small text-muted">{{ \Illuminate\Support\Str::of($l->created_at)->substr(0, 16) }}</span>
              </div>
              @if($l->actor_name)<div class="small text-muted">{{ $l->actor_name }}</div>@endif
              @if($l->detail)<div class="small">{{ $l->detail }}</div>@endif
            </li>
          @empty
            <li class="list-group-item text-muted">{{ __('No history yet.') }}</li>
          @endforelse
        </ul>
      </div>
    </div>
  </div>
</div>
@endsection
