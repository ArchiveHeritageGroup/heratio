@extends('theme::layouts.1col')
@section('title', __('Offer outcomes'))
@section('content')
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('accession.offers.index') }}">{{ __('Offers') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Outcome report') }}</li>
  </ol></nav>
  <h1 class="h3">{{ __('Offer outcomes by reason') }}</h1>
  <form method="get" class="row g-2 mb-3">
    <div class="col-md-3"><label class="form-label" for="r-from">{{ __('From') }}</label><input id="r-from" type="date" name="from" class="form-control" value="{{ $from }}"></div>
    <div class="col-md-3"><label class="form-label" for="r-to">{{ __('To') }}</label><input id="r-to" type="date" name="to" class="form-control" value="{{ $to }}"></div>
    <div class="col-md-3 d-flex align-items-end gap-2">
      <button class="btn atom-btn-white">{{ __('Show') }}</button>
      <button class="btn atom-btn-outline-light" name="format" value="csv">{{ __('CSV') }}</button>
    </div>
  </form>
  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Kind') }}</th><th>{{ __('Outcome') }}</th><th>{{ __('Reason') }}</th><th class="text-end">{{ __('Total') }}</th></tr></thead>
    <tbody>
    @forelse($rows as $r)
      <tr>
        <td>{{ $r->kind === 'appraisal_out' ? __('Material not kept') : __('Offer') }}</td>
        <td>{{ $r->outcome ? ($outcomes[$r->outcome] ?? $r->outcome) : __('Not yet decided') }}</td>
        <td>{{ $r->reason ? ($reasons[$r->reason] ?? $r->reason) : '-' }}</td>
        <td class="text-end">{{ $r->total }}</td>
      </tr>
    @empty
      <tr><td colspan="4" class="text-muted">{{ __('No offers in this period.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
</div>
@endsection
