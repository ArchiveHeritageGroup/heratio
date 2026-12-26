@extends('theme::layouts.1col')
@section('title', __('Offers and appraisal decisions'))
@section('content')
{{-- heratio#1849: offers made to the archive and decisions not to keep material. --}}
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('accession.browse') }}">{{ __('Accessions') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Offers') }}</li>
  </ol></nav>
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ __('Offers and appraisal decisions') }}</h1>
    <div>
      <a href="{{ route('accession.offers.report') }}" class="btn atom-btn-outline-light">{{ __('Outcome report') }}</a>
      <a href="{{ route('accession.offers.create') }}" class="btn atom-btn-white"><i class="fas fa-plus me-1"></i>{{ __('Record an offer') }}</a>
    </div>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

  <form method="get" class="row g-2 mb-3">
    <div class="col-md-3"><label class="form-label" for="f-donor">{{ __('Donor or offered by') }}</label><input id="f-donor" name="donor" class="form-control" value="{{ $filters['donor'] ?? '' }}"></div>
    <div class="col-md-2"><label class="form-label" for="f-from">{{ __('Offered from') }}</label><input id="f-from" type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="col-md-2"><label class="form-label" for="f-to">{{ __('Offered to') }}</label><input id="f-to" type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}"></div>
    <div class="col-md-2"><label class="form-label" for="f-outcome">{{ __('Outcome') }}</label>
      <select id="f-outcome" name="outcome" class="form-select"><option value="">{{ __('Any') }}</option><option value="open" @selected(($filters['outcome'] ?? '') === 'open')>{{ __('Not yet decided') }}</option>
        @foreach($outcomes as $code => $label)<option value="{{ $code }}" @selected(($filters['outcome'] ?? '') === $code)>{{ $label }}</option>@endforeach
      </select></div>
    <div class="col-md-2"><label class="form-label" for="f-kind">{{ __('Kind') }}</label>
      <select id="f-kind" name="kind" class="form-select"><option value="">{{ __('Any') }}</option>
        <option value="offer" @selected(($filters['kind'] ?? '') === 'offer')>{{ __('Offer') }}</option>
        <option value="appraisal_out" @selected(($filters['kind'] ?? '') === 'appraisal_out')>{{ __('Material not kept') }}</option>
      </select></div>
    <div class="col-md-1 d-flex align-items-end"><button class="btn atom-btn-white w-100">{{ __('Search') }}</button></div>
  </form>

  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Offered') }}</th><th>{{ __('Donor') }}</th><th>{{ __('Material') }}</th><th>{{ __('Outcome') }}</th><th>{{ __('Accession') }}</th></tr></thead>
    <tbody>
    @forelse($offers as $o)
      <tr>
        <td><a href="{{ route('accession.offers.show', $o->id) }}">{{ $o->reference }}</a></td>
        <td>{{ $o->date_offered }}</td>
        <td>{{ $o->donor_name ?: $o->offered_by }}</td>
        <td>{{ \Illuminate\Support\Str::limit($o->description, 80) }}</td>
        <td>{{ $o->outcome ? ($outcomes[$o->outcome] ?? $o->outcome) : __('Not yet decided') }}</td>
        <td>{{ $o->accession_identifier }}</td>
      </tr>
    @empty
      <tr><td colspan="6" class="text-muted">{{ __('No offers match.') }}</td></tr>
    @endforelse
    </tbody>
  </table>
  {{ $offers->links() }}
</div>
@endsection
