@extends('theme::layouts.1col')
@section('title', 'Create Venue')
@section('body-class', 'gallery create-venue')
@section('title-block')<h1 class="mb-0">{{ __('Create Venue') }}</h1>@endsection
@section('content')
@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>
@endif
@php $opt = '<span class="badge bg-secondary ms-1">'.e(__('Optional')).'</span>'; @endphp
<form method="post" action="{{ route('gallery.venues.store') }}" autocomplete="off">@csrf
<input type="hidden" name="climate_controlled" value="0"><input type="hidden" name="is_active" value="0">
<div class="card mb-4"><div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Venue Details') }}</h5></div>
<div class="card-body"><div class="row">
  <div class="col-md-6 mb-3"><label for="name" class="form-label">{{ __('Name') }} <span class="text-danger">*</span> <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label><input type="text" name="name" id="name" class="form-control" maxlength="255" required value="{{ old('name') }}"></div>
  <div class="col-md-6 mb-3"><label for="venue_type" class="form-label">{{ __('Type') }} {!! $opt !!}</label><select name="venue_type" id="venue_type" class="form-select"><option value=""></option>@include('ahg-core::components.dropdown-options', ['options' => $venueTypeOptions ?? [], 'selected' => old('venue_type')])</select></div>
  <div class="col-12 mb-3"><label for="description" class="form-label">{{ __('Description') }} {!! $opt !!}</label><textarea name="description" id="description" class="form-control" rows="3">{{ old('description') }}</textarea></div>
  <div class="col-12 mb-3"><label for="address" class="form-label">{{ __('Address') }} {!! $opt !!}</label><textarea name="address" id="address" class="form-control" rows="2">{{ old('address') }}</textarea></div>
  <div class="col-md-4 mb-3"><label for="total_area_sqm" class="form-label">{{ __('Total area (square metres)') }} {!! $opt !!}</label><input type="number" name="total_area_sqm" id="total_area_sqm" class="form-control" step="0.01" min="0" value="{{ old('total_area_sqm') }}"></div>
  <div class="col-md-4 mb-3"><label for="max_capacity" class="form-label">{{ __('Maximum visitors at one time') }} {!! $opt !!}</label><input type="number" name="max_capacity" id="max_capacity" class="form-control" step="1" min="0" value="{{ old('max_capacity') }}"></div>
  <div class="col-md-4 mb-3"><label for="security_level" class="form-label">{{ __('Security level') }} {!! $opt !!}</label><select name="security_level" id="security_level" class="form-select"><option value=""></option>@include('ahg-core::components.dropdown-options', ['options' => $securityLevelOptions ?? [], 'selected' => old('security_level')])</select></div>
  <div class="col-md-4 mb-3"><label for="contact_name" class="form-label">{{ __('Contact person') }} {!! $opt !!}</label><input type="text" name="contact_name" id="contact_name" class="form-control" maxlength="255" value="{{ old('contact_name') }}"></div>
  <div class="col-md-4 mb-3"><label for="contact_email" class="form-label">{{ __('Contact email') }} {!! $opt !!}</label><input type="email" name="contact_email" id="contact_email" class="form-control" maxlength="255" value="{{ old('contact_email') }}"></div>
  <div class="col-md-4 mb-3"><label for="contact_phone" class="form-label">{{ __('Contact phone') }} {!! $opt !!}</label><input type="text" name="contact_phone" id="contact_phone" class="form-control" maxlength="50" value="{{ old('contact_phone') }}"></div>
  <div class="col-md-6 mb-3"><div class="form-check"><input type="checkbox" class="form-check-input" name="climate_controlled" id="climate_controlled" value="1" @checked(old('climate_controlled'))><label class="form-check-label" for="climate_controlled">{{ __('Climate controlled') }}</label></div></div>
  <div class="col-md-6 mb-3"><div class="form-check"><input type="checkbox" class="form-check-input" name="is_active" id="is_active" value="1" @checked(old('is_active', '1'))><label class="form-check-label" for="is_active">{{ __('Active (in use)') }}</label></div></div>
</div></div></div>
<section class="actions mb-3 nav gap-2" style="background-color:#495057;border-radius:.375rem;padding:1rem;"><a href="{{ route('gallery.venues') }}" class="btn atom-btn-outline-light">{{ __('Cancel') }}</a><button type="submit" class="btn atom-btn-outline-light">{{ __('Save') }}</button></section>
</form>
@endsection
