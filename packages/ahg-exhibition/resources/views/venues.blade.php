{{--
  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems
  Licensed under the GNU Affero General Public License v3.0 or later.

  Exhibition venues: the list behind the Venue picker on the exhibition form.
  ?edit={id} loads one venue into the form; otherwise the form adds a venue.
--}}
@extends('theme::layouts.1col')

@section('title', __('Exhibition venues'))

@section('content')
@php
  $f = fn (string $field, $default = '') => old($field, $venue->{$field} ?? $default);
@endphp

<nav aria-label="{{ __('breadcrumb') }}">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('exhibition.index') }}">{{ __('Exhibitions') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Venues') }}</li>
  </ol>
</nav>

<h1>{{ __('Exhibition venues') }}</h1>
<p class="text-muted">{{ __('Venues listed here are offered in the Venue field of an exhibition. Untick Active to stop offering a venue; exhibitions already held there keep it.') }}</p>

<div class="row">
  <div class="col-lg-7">
    <div class="table-responsive">
      <table class="table table-sm table-striped align-middle" id="venue-list">
        <thead>
          <tr><th>{{ __('Name') }}</th><th>{{ __('City') }}</th><th>{{ __('Contact') }}</th><th>{{ __('Exhibitions') }}</th><th>{{ __('Active') }}</th><th></th></tr>
        </thead>
        <tbody>
          @forelse($venues as $row)
            <tr>
              <td>{{ $row->name }}@if($row->code) <small class="text-muted">({{ $row->code }})</small>@endif</td>
              <td>{{ collect([$row->city, $row->country])->filter()->implode(', ') }}</td>
              <td>{{ $row->contact_name }}@if($row->contact_email)<br><small>{{ $row->contact_email }}</small>@endif</td>
              <td>{{ (int) $row->exhibition_count }}</td>
              <td>{{ $row->is_active ? __('Yes') : __('No') }}</td>
              <td><a href="{{ route('exhibition.venues', ['edit' => $row->id]) }}" class="btn btn-sm btn-outline-primary">{{ __('Edit') }}</a></td>
            </tr>
          @empty
            <tr><td colspan="6" class="text-muted">{{ __('No venues yet. Add the first one with the form.') }}</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card">
      <div class="card-header"><h5 class="mb-0">{{ $venue ? __('Edit venue') : __('Add venue') }}</h5></div>
      <div class="card-body">
        @if($errors->any())
          <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif
        <form method="post" action="{{ $venue ? route('exhibition.venues.update', ['venueId' => $venue->id]) : route('exhibition.venues.store') }}" id="venue-form">
          @csrf
          <div class="mb-2">
            <label class="form-label" for="venue-name">{{ __('Name') }} <span class="text-danger">*</span></label>
            <input type="text" id="venue-name" name="name" class="form-control" required maxlength="255" value="{{ $f('name') }}">
          </div>
          <div class="row">
            <div class="col-md-6 mb-2">
              <label class="form-label" for="venue-code">{{ __('Code') }}</label>
              <input type="text" id="venue-code" name="code" class="form-control" maxlength="50" value="{{ $f('code') }}">
            </div>
            <div class="col-md-6 mb-2">
              <label class="form-label" for="venue-website">{{ __('Website') }}</label>
              <input type="url" id="venue-website" name="website" class="form-control" maxlength="500" value="{{ $f('website') }}">
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label" for="venue-address1">{{ __('Address') }}</label>
            <input type="text" id="venue-address1" name="address_line1" class="form-control mb-1" maxlength="255" value="{{ $f('address_line1') }}">
            <input type="text" id="venue-address2" name="address_line2" class="form-control" maxlength="255" aria-label="{{ __('Address line 2') }}" value="{{ $f('address_line2') }}">
          </div>
          <div class="row">
            <div class="col-md-6 mb-2">
              <label class="form-label" for="venue-city">{{ __('City') }}</label>
              <input type="text" id="venue-city" name="city" class="form-control" maxlength="100" value="{{ $f('city') }}">
            </div>
            <div class="col-md-6 mb-2">
              <label class="form-label" for="venue-province">{{ __('Province or state') }}</label>
              <input type="text" id="venue-province" name="province_state" class="form-control" maxlength="100" value="{{ $f('province_state') }}">
            </div>
            <div class="col-md-6 mb-2">
              <label class="form-label" for="venue-postal">{{ __('Postal code') }}</label>
              <input type="text" id="venue-postal" name="postal_code" class="form-control" maxlength="20" value="{{ $f('postal_code') }}">
            </div>
            <div class="col-md-6 mb-2">
              <label class="form-label" for="venue-country">{{ __('Country') }}</label>
              <input type="text" id="venue-country" name="country" class="form-control" maxlength="100" value="{{ $venue ? $f('country') : old('country') }}">
            </div>
          </div>
          <div class="row">
            <div class="col-md-4 mb-2">
              <label class="form-label" for="venue-contact">{{ __('Contact') }}</label>
              <input type="text" id="venue-contact" name="contact_name" class="form-control" maxlength="255" value="{{ $f('contact_name') }}">
            </div>
            <div class="col-md-4 mb-2">
              <label class="form-label" for="venue-email">{{ __('Email') }}</label>
              <input type="email" id="venue-email" name="contact_email" class="form-control" maxlength="255" value="{{ $f('contact_email') }}">
            </div>
            <div class="col-md-4 mb-2">
              <label class="form-label" for="venue-phone">{{ __('Phone') }}</label>
              <input type="text" id="venue-phone" name="contact_phone" class="form-control" maxlength="50" value="{{ $f('contact_phone') }}">
            </div>
          </div>
          <div class="mb-2">
            <label class="form-label" for="venue-notes">{{ __('Notes') }}</label>
            <textarea id="venue-notes" name="notes" class="form-control" rows="2">{{ $f('notes') }}</textarea>
          </div>
          <div class="form-check mb-3">
            <input type="checkbox" id="venue-active" name="is_active" value="1" class="form-check-input" @checked($f('is_active', 1))>
            <label class="form-check-label" for="venue-active">{{ __('Active (offered in the exhibition form)') }}</label>
          </div>
          <div class="d-flex justify-content-between">
            @if($venue)<a href="{{ route('exhibition.venues') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>@else<span></span>@endif
            <button type="submit" class="btn btn-primary">{{ $venue ? __('Save venue') : __('Add venue') }}</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>
@endsection
