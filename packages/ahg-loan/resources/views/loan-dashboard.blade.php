@extends('theme::layouts.1col')
@section('title', 'Loan Dashboard')
@section('body-class', 'dashboard')
@section('content')
  @php $q = array_filter(['sector' => $sector ?? null]); @endphp
  <div class="multiline-header d-flex align-items-center mb-3"><i class="fas fa-3x fa-tachometer-alt me-3" aria-hidden="true"></i><div class="d-flex flex-column"><h1 class="mb-0">{{ __('Loan Dashboard') }}</h1>@if(!empty($sector))<span class="small text-muted">{{ __('Sector') }}: {{ ucfirst($sector) }}</span>@endif</div></div>
  <div class="row">
    <div class="col-md-3 mb-3"><a href="{{ route('loan.index', $q + ['group' => 'active']) }}" class="text-decoration-none"><div class="card text-center h-100"><div class="card-body"><i class="fas fa-exchange-alt fa-2x text-primary mb-2"></i><h5 data-count="active">{{ $activeCount ?? 0 }}</h5><p class="text-muted small mb-0">{{ __('Active (out or on loan)') }}</p></div></div></a></div>
    <div class="col-md-3 mb-3"><a href="{{ route('loan.index', $q + ['overdue' => 1]) }}" class="text-decoration-none"><div class="card text-center h-100"><div class="card-body"><i class="fas fa-clock fa-2x text-danger mb-2"></i><h5 data-count="overdue">{{ $overdueCount ?? 0 }}</h5><p class="text-muted small mb-0">{{ __('Overdue') }}</p></div></div></a></div>
    <div class="col-md-3 mb-3"><div class="card text-center h-100"><div class="card-body"><i class="fas fa-calendar-alt fa-2x text-warning mb-2"></i><h5 data-count="returning">{{ $returningCount ?? 0 }}</h5><p class="text-muted small mb-0">{{ __('Due back in 30 days') }}</p></div></div></div>
    <div class="col-md-3 mb-3"><a href="{{ route('loan.index', $q + ['group' => 'arranging']) }}" class="text-decoration-none"><div class="card text-center h-100"><div class="card-body"><i class="fas fa-hourglass-half fa-2x text-info mb-2"></i><h5 data-count="pending">{{ $pendingCount ?? 0 }}</h5><p class="text-muted small mb-0">{{ __('Being arranged') }}</p></div></div></a></div>
    <div class="col-md-3 mb-3"><a href="{{ route('loan.index', $q + ['group' => 'completed']) }}" class="text-decoration-none"><div class="card text-center h-100"><div class="card-body"><i class="fas fa-check-circle fa-2x text-success mb-2"></i><h5 data-count="completed">{{ $completedCount ?? 0 }}</h5><p class="text-muted small mb-0">{{ __('Returned or closed') }}</p></div></div></a></div>
  </div>
  <a href="{{ route('loan.index', $q) }}" class="btn atom-btn-white"><i class="fas fa-list me-1"></i>{{ __('All loans') }}</a>
@endsection
