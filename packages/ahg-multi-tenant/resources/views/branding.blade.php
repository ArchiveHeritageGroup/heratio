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

@section('title', __('Tenant Branding'))

@section('content')
@php
  $colours = [
    'primary_color' => [__('Main colour'), __('Card headings, footer and the active list item')],
    'secondary_color' => [__('Second colour'), __('Accents')],
    'header_bg_color' => [__('Header background'), __('The bar at the top of every page')],
    'header_text_color' => [__('Header text'), __('Text and icons in the top bar')],
    'link_color' => [__('Links'), __('Links in the page text')],
    'button_color' => [__('Buttons'), __('Main buttons')],
  ];
@endphp
<div class="container-fluid py-4">
  <nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ route('tenant.index') }}">{{ __('Tenant Administration') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('tenant.edit', $tenant->id) }}">{{ $tenant->name }}</a></li>
      <li class="breadcrumb-item active">{{ __('Branding') }}</li>
    </ol>
  </nav>

  <h1 class="mb-3"><i class="fas fa-palette me-2"></i>{{ __('Branding: :name', ['name' => $tenant->name]) }}</h1>
  <p class="text-muted">{{ __('People working in this tenant see its logo and colours. Leave a field empty to use the site theme. Colours and the text on them are made darker or lighter where needed, so that everything stays readable.') }}</p>

  @if ($errors->any())
    <div class="alert alert-danger">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
  @endif

  <form method="post" action="{{ route('tenant.branding', $tenant->id) }}">
    @csrf
    <div class="card mb-4">
      <div class="card-header"><h5 class="mb-0">{{ __('Logo') }}</h5></div>
      <div class="card-body">
        <label class="form-label" for="logo_url">{{ __('Logo address') }}</label>
        <input type="text" name="logo_url" id="logo_url" class="form-control" maxlength="500" value="{{ old('logo_url', $branding['logo_url'] ?? '') }}" aria-describedby="logo_url_help">
        <div class="form-text" id="logo_url_help">{{ __('An https address, or the path of a file on this site, such as /images/logo.png.') }}</div>
        @if (! empty($branding['logo_url']))<img src="{{ $branding['logo_url'] }}" alt="{{ __('Current logo') }}" height="70" class="mt-3">@endif
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header"><h5 class="mb-0">{{ __('Colours') }}</h5></div>
      <div class="card-body row g-3">
        <p class="form-text mt-0 mb-0">{{ __('Give each colour as a six-digit code, such as #10373E.') }}</p>
        @foreach ($colours as $field => [$label, $help])
          @php $value = old($field, $branding[$field] ?? ''); @endphp
          <div class="col-md-4">
            <label class="form-label" for="{{ $field }}">{{ $label }}</label>
            <div class="input-group">
              <span class="input-group-text"><span class="d-inline-block border" style="width:1.5rem;height:1.5rem;@if (preg_match('/^#[0-9a-fA-F]{6}$/D', (string) $value))background:{{ $value }}@endif" aria-hidden="true"></span></span>
              <input type="text" name="{{ $field }}" id="{{ $field }}" class="form-control" maxlength="7" pattern="#[0-9a-fA-F]{6}" value="{{ $value }}" aria-describedby="{{ $field }}_help">
            </div>
            <div class="form-text" id="{{ $field }}_help">{{ $help }}</div>
          </div>
        @endforeach
      </div>
    </div>

    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
    <a href="{{ route('tenant.index') }}" class="btn btn-secondary">{{ __('Back to Tenant Administration') }}</a>
  </form>
</div>
@endsection
