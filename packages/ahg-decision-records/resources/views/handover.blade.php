{{-- Hand decision records over to archival custody as an accession (heratio#1851). --}}
@extends('theme::layouts.1col')
@section('title', __('Hand over decision records'))

@section('content')
<h1>{{ __('Hand over decision records') }}</h1>
@include('decision-records::_nav', ['here' => __('Handover')])

<p>{{ __('When records leave the operational store for archival custody, the handover is recorded as an accession: the source, the custodial history, rights and preservation requirements, with the physical and legal transfer events. Every request received in the period that has not been handed over yet is included.') }}</p>
@if ($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form method="post" action="{{ route('decision-records.handover.store') }}">
  @csrf
  <div class="row g-2 mb-3">
    <div class="col-md-4"><label class="form-label" for="ho-system">{{ __('Decision system') }}</label>
      <select class="form-select" id="ho-system" name="system_id" required>@foreach ($systems as $s)<option value="{{ $s->id }}" @selected(old('system_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-md-3"><label class="form-label" for="ho-from">{{ __('Received from') }}</label><input class="form-control" type="date" id="ho-from" name="from" required value="{{ old('from') }}"></div>
    <div class="col-md-3"><label class="form-label" for="ho-to">{{ __('Received to') }}</label><input class="form-control" type="date" id="ho-to" name="to" required value="{{ old('to') }}"></div>
  </div>
  <div class="mb-3"><label class="form-label" for="ho-rights">{{ __('Rights') }}</label><textarea class="form-control" id="ho-rights" name="rights" rows="2" required maxlength="5000">{{ old('rights') }}</textarea></div>
  <div class="mb-3"><label class="form-label" for="ho-pres">{{ __('Preservation requirements') }}</label><textarea class="form-control" id="ho-pres" name="preservation" rows="2" required maxlength="5000">{{ old('preservation') }}</textarea></div>
  <div class="mb-3"><label class="form-label" for="ho-note">{{ __('Custodial history note') }}</label><textarea class="form-control" id="ho-note" name="note" rows="2" maxlength="5000">{{ old('note') }}</textarea></div>
  <button class="btn btn-primary" type="submit">{{ __('Hand over as an accession') }}</button>
</form>
@endsection
