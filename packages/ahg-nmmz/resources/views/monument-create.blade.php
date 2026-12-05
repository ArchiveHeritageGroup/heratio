{{--
  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems
  Email: johan@plainsailingisystems.co.za

  This file is part of Heratio.

  Heratio is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published by
  the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.
--}}
@extends('theme::layouts.1col')

@section('title', 'Register Monument')

@section('content')
<div class="container-fluid">
  <div class="row mb-4">
    <div class="col">
      <nav aria-label="{{ __('breadcrumb') }}">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="{{ route('nmmz.index') }}">NMMZ</a></li>
          <li class="breadcrumb-item"><a href="{{ route('nmmz.monuments') }}">{{ __('National Monuments') }}</a></li>
          <li class="breadcrumb-item active">{{ __('Register Monument') }}</li>
        </ol>
      </nav>
      <h1><i class="fas fa-monument me-2"></i>{{ __('Register National Monument') }}</h1>
    </div>
  </div>

  <form method="post" class="row g-4">
    @csrf
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Monument Information') }}</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-8">
              <label class="form-label">{{ __('Monument Name') }} <span class="text-danger">*</span></label>
              <input type="text" name="name" class="form-control" required>
            </div>
            <div class="col-md-4">
              <label class="form-label">{{ __('Category') }}</label>
              <select name="category_id" class="form-select">
                <option value="">{{ __('Select...') }}</option>
                @foreach($categories as $cat)
                  <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-12">
              <label class="form-label">{{ __('Description') }}</label>
              <textarea name="description" class="form-control" rows="4"></textarea>
            </div>
            <div class="col-12">
              <label class="form-label">{{ __('Historical Significance') }}</label>
              <textarea name="historical_significance" class="form-control" rows="3" placeholder="{{ __('Describe the historical and cultural significance') }}"></textarea>
            </div>
          </div>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-header"><h5 class="mb-0">{{ __('Location') }}</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">{{ __('Province') }}</label>
              <select name="province" class="form-select">
                <option value="">{{ __('Select...') }}</option>
                @include('ahg-core::components.dropdown-options', ['options' => $nmmzOptions['province'] ?? [], 'selected' => old('province')])
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">{{ __('District') }}</label>
              <input type="text" name="district" class="form-control">
            </div>
            <div class="col-12">
              <label class="form-label">{{ __('Location Description') }}</label>
              <textarea name="location_description" class="form-control" rows="2"></textarea>
            </div>
            <div class="col-md-6">
              <label class="form-label">{{ __('GPS Latitude') }}</label>
              <input type="text" name="gps_latitude" class="form-control" placeholder="-17.8252">
            </div>
            <div class="col-md-6">
              <label class="form-label">{{ __('GPS Longitude') }}</label>
              <input type="text" name="gps_longitude" class="form-control" placeholder="31.0335">
            </div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h5 class="mb-0">{{ __('Legal & Protection Status') }}</h5></div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">{{ __('Protection Level') }}</label>
              <select name="protection_level" class="form-select">
                @include('ahg-core::components.dropdown-options', ['options' => $nmmzOptions['protection_level'] ?? [], 'selected' => old('protection_level')])
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">{{ __('Legal Status') }}</label>
              <select name="legal_status" class="form-select">
                @include('ahg-core::components.dropdown-options', ['options' => $nmmzOptions['legal_status'] ?? [], 'selected' => old('legal_status')])
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">{{ __('Ownership Type') }}</label>
              <select name="ownership_type" class="form-select">
                <option value="">{{ __('Select...') }}</option>
                @include('ahg-core::components.dropdown-options', ['options' => $nmmzOptions['ownership_type'] ?? [], 'selected' => old('ownership_type')])
              </select>
            </div>
            <div class="col-md-4">
              <label class="form-label">{{ __('Condition Rating') }}</label>
              <select name="condition_rating" class="form-select">
                <option value="">{{ __('Select...') }}</option>
                @include('ahg-core::components.dropdown-options', ['options' => $nmmzOptions['condition_rating'] ?? [], 'selected' => old('condition_rating')])
              </select>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card">
        <div class="card-body d-grid gap-2">
          <button type="submit" class="btn btn-primary btn-lg">
            <i class="fas fa-save me-2"></i>{{ __('Register Monument') }}
          </button>
          <a href="{{ route('nmmz.monuments') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
        </div>
      </div>
    </div>
  </form>
</div>
@endsection
