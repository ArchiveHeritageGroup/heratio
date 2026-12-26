@extends('theme::layouts.1col')
@section('title', $accession ? __('Record material not kept') : __('Record an offer'))
@section('content')
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('accession.offers.index') }}">{{ __('Offers') }}</a></li>
    <li class="breadcrumb-item active">{{ $accession ? __('Material not kept') : __('New offer') }}</li>
  </ol></nav>
  <h1 class="h3">{{ $accession ? __('Record material not kept from accession :id', ['id' => $accession->identifier]) : __('Record an offer') }}</h1>
  <p class="text-muted">{{ $accession ? __('Use this when material that arrived in an accepted accession is appraised out and not kept.') : __('Record every offer, including the ones you turn down. An accepted offer becomes an accession that keeps the link back.') }}</p>
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <form method="post" action="{{ route('accession.offers.store') }}">
    @csrf
    <input type="hidden" name="kind" value="{{ $accession ? 'appraisal_out' : 'offer' }}">
    @if($accession)<input type="hidden" name="accession_id" value="{{ $accession->id }}">@endif
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label" for="o-donor">{{ __('Donor') }}</label>
        <select id="o-donor" name="donor_id" class="form-select"><option value="">-</option>
          @foreach($donors as $did => $dname)<option value="{{ $did }}" @selected((int) old('donor_id') === (int) $did)>{{ $dname }}</option>@endforeach
        </select>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label" for="o-by">{{ __('Offered by (if not a donor record)') }}</label>
        <input id="o-by" name="offered_by" class="form-control" value="{{ old('offered_by') }}">
      </div>
    </div>
    <div class="mb-3"><label class="form-label" for="o-desc">{{ __('What was offered') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label><textarea id="o-desc" name="description" class="form-control" rows="3" required>{{ old('description') }}</textarea></div>
    <div class="row">
      <div class="col-md-4 mb-3"><label class="form-label" for="o-ext">{{ __('Extent') }}</label><input id="o-ext" name="extent" class="form-control" value="{{ old('extent') }}"></div>
      <div class="col-md-4 mb-3"><label class="form-label" for="o-dates">{{ __('Dates of the material') }}</label><input id="o-dates" name="material_dates" class="form-control" value="{{ old('material_dates') }}"></div>
      <div class="col-md-4 mb-3"><label class="form-label" for="o-date">{{ $accession ? __('Date of the decision') : __('Date offered') }}</label><input id="o-date" type="date" name="date_offered" class="form-control" value="{{ old('date_offered', now()->toDateString()) }}"></div>
    </div>
    <h2 class="h5 mt-3">{{ __('Decision') }}</h2>
    @include('ahg-accession-manage::offers._decision-fields', ['current' => null])
    <button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
  </form>
</div>
@endsection
