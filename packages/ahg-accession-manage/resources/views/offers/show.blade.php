@extends('theme::layouts.1col')
@section('title', $offer->reference)
@section('content')
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('accession.offers.index') }}">{{ __('Offers') }}</a></li>
    <li class="breadcrumb-item active">{{ $offer->reference }}</li>
  </ol></nav>
  <h1 class="h3">{{ $offer->reference }} <small class="text-muted">{{ $offer->kind === 'appraisal_out' ? __('Material not kept') : __('Offer') }}</small></h1>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <table class="table table-bordered">
    <tbody>
      <tr><th style="width:14rem">{{ __('Donor') }}</th><td>{{ $offer->donor_name ?: ($offer->offered_by ?: '-') }}</td></tr>
      <tr><th>{{ __('What was offered') }}</th><td>{!! nl2br(e($offer->description)) !!}</td></tr>
      <tr><th>{{ __('Extent') }}</th><td>{{ $offer->extent ?: '-' }}</td></tr>
      <tr><th>{{ __('Dates of the material') }}</th><td>{{ $offer->material_dates ?: '-' }}</td></tr>
      <tr><th>{{ $offer->kind === 'appraisal_out' ? __('Date of the decision') : __('Date offered') }}</th><td>{{ $offer->date_offered }}</td></tr>
      <tr><th>{{ __('Outcome') }}</th><td>{{ $offer->outcome ? ($outcomes[$offer->outcome] ?? $offer->outcome) : __('Not yet decided') }}</td></tr>
      @if($offer->reason)<tr><th>{{ __('Reason') }}</th><td>{{ $reasons[$offer->reason] ?? $offer->reason }}@if($offer->reason_note)<br>{!! nl2br(e($offer->reason_note)) !!}@endif</td></tr>@endif
      @if($offer->referred_to)<tr><th>{{ __('Referred to') }}</th><td>{{ $offer->referred_to }}</td></tr>@endif
      @if($offer->decided_at)<tr><th>{{ __('Decided by') }}</th><td>{{ $offer->decided_by_name ?: '-' }}, {{ $offer->decided_at }}</td></tr>@endif
      <tr><th>{{ __('Accession') }}</th><td>@if($offer->accession_slug)<a href="{{ route('accession.show', $offer->accession_slug) }}">{{ $offer->accession_identifier }}</a>@else - @endif</td></tr>
      <tr><th>{{ __('Kept until') }}</th><td>{{ $offer->disposal_class_label ?: '-' }}@if($offer->disposal_due) ({{ __('disposal due :date', ['date' => $offer->disposal_due]) }})@endif</td></tr>
    </tbody>
  </table>

  @if($criteria)
    <h2 class="h5">{{ __('Appraisal criteria used') }}</h2>
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('Criterion') }}</th><th>{{ __('Score') }}</th><th>{{ __('Notes') }}</th></tr></thead>
      <tbody>@foreach($criteria as $c)<tr><td>{{ $c['criterion_name'] }}</td><td>{{ $c['score'] ?? '-' }}</td><td>{{ $c['notes'] ?? '' }}</td></tr>@endforeach</tbody>
    </table>
  @endif

  <p><a href="{{ route('accession.offers.ric', $offer->id) }}">{{ __('RiC-O (JSON-LD)') }}</a></p>

  <div class="card">
    <div class="card-header"><h2 class="h5 mb-0">{{ $offer->outcome ? __('Change the outcome') : __('Record the outcome') }}</h2></div>
    <div class="card-body">
      <form method="post" action="{{ route('accession.offers.decide', $offer->id) }}">
        @csrf
        @include('ahg-accession-manage::offers._decision-fields', ['current' => $offer, 'required' => true])
        <button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1"></i>{{ __('Save outcome') }}</button>
      </form>
    </div>
  </div>
</div>
@endsection
