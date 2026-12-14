@extends('theme::layouts.1col')

@section('title', __('Condition Reports - :title', ['title' => $io->title ?? __('Untitled')]))

@section('content')
<div class="container py-4">

  {{-- Breadcrumb --}}
  <nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('informationobject.show', ['slug' => $io->slug ?? $io->id]) }}">{{ $io->title ?? __('Untitled') }}</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ __('Condition') }}</li>
    </ol>
  </nav>

  {{-- Action bar --}}
  <div class="d-flex justify-content-between align-items-center mb-4">
    <a href="{{ route('informationobject.show', ['slug' => $io->slug ?? $io->id]) }}" class="btn atom-btn-white">
      <i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}
    </a>
    @if($can['create'])
      <a href="{{ route('io.condition.create', ['slug' => $io->slug ?? $io->id]) }}" class="btn atom-btn-outline-success">
        <i class="fas fa-plus me-1"></i> {{ __('New Condition Report') }}
      </a>
    @endif
  </div>

  @if($checks->isNotEmpty())
    @php
      $latestCondition = $checks->first();
    @endphp

    {{-- Latest Condition card --}}
    <div class="card mb-4">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">
        <h5 class="mb-0"><i class="fas fa-star me-2"></i> {{ __('Latest Condition') }}</h5>
      </div>
      <div class="card-body">
        <div class="row">
          <div class="col-md-3">
            <strong>{{ __('Date') }}</strong>
            <p>{{ $latestCondition->check_date ?? '-' }}</p>
          </div>
          <div class="col-md-3">
            <strong>{{ __('Status') }}</strong>
            <p>
              @php
                $status = strtolower(trim($latestCondition->condition_rating ?? ''));
                if (in_array($status, ['good', 'excellent'])) {
                    $badgeClass = 'bg-success';
                } elseif ($status === 'fair') {
                    $badgeClass = 'bg-warning text-dark';
                } elseif (in_array($status, ['poor', 'critical'])) {
                    $badgeClass = 'bg-danger';
                } else {
                    $badgeClass = 'bg-secondary';
                }
              @endphp
              <span class="badge {{ $badgeClass }}">{{ $service->ratingLabel($latestCondition->condition_rating) }}</span>
            </p>
          </div>
          <div class="col-md-3">
            <strong>{{ __('Assessor') }}</strong>
            <p>{{ $latestCondition->assessor && $latestCondition->assessor !== 'System' ? $latestCondition->assessor : 'N/A' }}</p>
          </div>
          <div class="col-md-3">
            <strong>{{ __('Photos') }}</strong>
            <p>
              @if(($latestCondition->source ?? '') === 'conass')
                <a href="{{ route('condition.sync.check', ['id' => $latestCondition->id]) }}" class="btn btn-sm btn-outline-primary">
                  <i class="fas fa-images me-1"></i> {{ __('View Photos') }}
                </a>
              @elseif(($latestCondition->source ?? '') === 'spectrum')
                <a href="{{ route('io.condition.spectrum.show', ['id' => $latestCondition->id ?? 0]) }}#photos" class="btn btn-sm btn-outline-primary">
                  <i class="fas fa-images me-1"></i> {{ __('View Photos') }}
                </a>
              @else
                <a href="{{ route('io.condition.show', ['id' => $latestCondition->id ?? 0]) }}#photos" class="btn btn-sm btn-outline-primary">
                  <i class="fas fa-images me-1"></i> {{ __('View Photos') }}
                </a>
              @endif
            </p>
          </div>
        </div>
        @if($latestCondition->notes ?? false)
          <div class="row mt-2">
            <div class="col-12">
              <strong>{{ __('Notes') }}</strong>
              <p>{{ $latestCondition->notes }}</p>
            </div>
          </div>
        @endif
      </div>
    </div>

    {{-- Condition History card --}}
    <div class="card mb-4">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">
        <h5 class="mb-0 d-flex justify-content-between align-items-center">
          <span><i class="fas fa-history me-2"></i> {{ __('Condition History') }}</span>
          <span class="badge bg-light text-dark">{{ $checks->count() }}</span>
        </h5>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-bordered table-striped table-hover mb-0">
            <thead>
              <tr>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Status') }}</th>
                <th>{{ __('Type') }}</th>
                <th>{{ __('Assessor') }}</th>
                <th>{{ __('Notes') }}</th>
                <th class="text-end">{{ __('Actions') }}</th>
              </tr>
            </thead>
            <tbody>
              @foreach($checks as $check)
                <tr>
                  <td>{{ $check->check_date ?? '-' }}</td>
                  <td>
                    @php
                      $checkStatus = strtolower(trim($check->condition_rating ?? ''));
                      if (in_array($checkStatus, ['good', 'excellent'])) {
                          $checkBadgeClass = 'bg-success';
                      } elseif ($checkStatus === 'fair') {
                          $checkBadgeClass = 'bg-warning text-dark';
                      } elseif (in_array($checkStatus, ['poor', 'critical'])) {
                          $checkBadgeClass = 'bg-danger';
                      } else {
                          $checkBadgeClass = 'bg-secondary';
                      }
                    @endphp
                    <span class="badge {{ $checkBadgeClass }}">{{ $service->ratingLabel($check->condition_rating) }}</span>
                  </td>
                  <td>{{ $service->contextLabel($check->check_type) }}</td>
                  <td>{{ $check->assessor ?? '-' }}</td>
                  <td>{{ \Illuminate\Support\Str::limit($check->notes ?? '', 80) }}</td>
                  <td class="text-end">
                    @if(($check->source ?? '') === 'conass')
                      <a href="{{ route('condition.sync.check', ['id' => $check->id ?? 0]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('ConAss assessment: fields, photos with marks, final reports') }}">
                        <i class="fas fa-eye me-1"></i>{{ __('View') }}
                      </a>
                    @elseif(($check->source ?? '') === 'spectrum')
                      <a href="{{ route('io.condition.spectrum.show', ['id' => $check->id ?? 0]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('View Report') }}">
                        <i class="fas fa-eye me-1"></i>{{ __('View') }}
                      </a>
                      <a href="{{ route('io.condition.spectrum.show', ['id' => $check->id ?? 0]) }}#photos" class="btn btn-sm btn-outline-secondary" title="{{ __('View Photos') }}" aria-label="{{ __('View Photos') }}">
                        <i class="fas fa-images"></i>
                      </a>
                    @else
                      <a href="{{ route('io.condition.show', ['id' => $check->id ?? 0]) }}" class="btn btn-sm btn-outline-primary" title="{{ __('View Report') }}">
                        <i class="fas fa-eye me-1"></i>{{ __('View') }}
                      </a>
                      <a href="{{ route('io.condition.show', ['id' => $check->id ?? 0]) }}#photos" class="btn btn-sm btn-outline-secondary" title="{{ __('View Photos') }}" aria-label="{{ __('View Photos') }}">
                        <i class="fas fa-images"></i>
                      </a>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>

  @else

    {{-- Empty state --}}
    <div class="text-center py-5">
      <div class="mb-4">
        <i class="fas fa-clipboard-check fa-4x text-muted"></i>
      </div>
      <h4 class="text-muted">{{ __('No Condition Reports') }}</h4>
      <p class="text-muted mb-4">
        {{ __('No condition reports found for this object.') }}
      </p>
      @if($can['create'])
        <a href="{{ route('io.condition.create', ['slug' => $io->slug ?? $io->id]) }}" class="btn atom-btn-outline-success btn-lg">
          <i class="fas fa-plus me-1"></i> {{ __('Create First Condition Report') }}
        </a>
      @endif
    </div>

  @endif

</div>
@endsection
