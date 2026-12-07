{{--
  Loans Report - cloned from AtoM galleryReports/loansSuccess.php
  @copyright  Johan Pieterse / Plain Sailing
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')
@section('title', 'Loans Report')
@section('body-class', 'gallery-reports loans')

@section('sidebar')
<div class="sidebar-content">
  <a href="{{ route('gallery-reports.index') }}" class="btn btn-outline-primary btn-sm w-100 mb-3"><i class="fas fa-arrow-left me-2"></i>{{ __('Back to Dashboard') }}</a>
  <a href="{{ route('loan.index', ['sector' => 'gallery']) }}" class="btn btn-outline-secondary btn-sm w-100 mb-3"><i class="fas fa-exchange-alt me-2"></i>{{ __('Open gallery loans') }}</a>
</div>
@endsection

@section('title-block')
<h1><i class="fas fa-exchange-alt me-2"></i>{{ __('Loans Report') }}</h1>
@endsection

@section('content')
<div class="alert alert-info"><strong>{{ count($items) }}</strong> {{ __('loans found') }}</div>

<div class="table-responsive">
  <table class="table table-striped table-hover">
    <thead class="table-dark">
      <tr>
        <th>{{ __('Loan #') }}</th>
        <th>{{ __('Type') }}</th>
        <th>{{ __('Institution') }}</th>
        <th>{{ __('Status') }}</th>
        <th>{{ __('Dates') }}</th>
        <th>{{ __('Objects') }}</th>
        <th>{{ __('Insurance') }}</th>
        <th>{{ __('Days') }}</th>
      </tr>
    </thead>
    <tbody>
      @forelse($items as $l)
      @php $colour = \AhgLoan\Services\LoanService::STATUS_COLOURS[$l->status ?? ''] ?? 'secondary'; @endphp
      <tr>
        <td><strong><a href="{{ route('loan.show', $l->id) }}">{{ $l->loan_number }}</a></strong>@if(!empty($l->title))<br><small class="text-muted">{{ $l->title }}</small>@endif</td>
        <td>{{ $l->loan_type === 'in' ? __('Incoming') : __('Outgoing') }}</td>
        <td>{{ $l->partner_institution ?? '-' }}</td>
        <td><span class="badge bg-{{ $colour }}">{{ ucfirst(str_replace('_', ' ', $l->status ?? '-')) }}</span></td>
        <td class="text-nowrap">{{ !empty($l->start_date) ? date('d M Y', strtotime($l->start_date)) : '-' }}@if(!empty($l->end_date)) - {{ date('d M Y', strtotime($l->end_date)) }}@endif</td>
        <td class="text-center">{{ $l->object_count ?? 0 }}</td>
        <td class="text-end text-nowrap">{{ !empty($l->insurance_value) ? ($l->insurance_currency . ' ' . number_format((float) $l->insurance_value, 2)) : '-' }}</td>
        <td class="text-center">{{ !empty($l->start_date) && !empty($l->end_date) ? \Carbon\Carbon::parse($l->start_date)->diffInDays($l->end_date) : '-' }}</td>
      </tr>
      @empty
      <tr><td colspan="8" class="text-center text-muted py-4">{{ __('No loans found.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
