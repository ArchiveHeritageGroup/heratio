@extends('theme::layouts.1col')
@section('title', 'View Venue')
@section('body-class', 'gallery view-venue')
@section('title-block')<h1 class="mb-0">{{ $venue->name ?? __('Venue Details') }}</h1>@endsection
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@php
  $type = $venue->venue_type ?? null;
  $level = $venue->security_level ?? null;
@endphp
<div class="card"><div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Venue Details') }}</h5></div>
<div class="card-body"><div class="row"><div class="col-md-6"><dl>
  <dt>{{ __('Name') }}</dt><dd>{{ $venue->name }}</dd>
  @if($type)<dt>{{ __('Type') }}</dt><dd>{{ __($venueTypeOptions[$type] ?? $type) }}</dd>@endif
  @if($venue->address)<dt>{{ __('Address') }}</dt><dd>{!! nl2br(e($venue->address)) !!}</dd>@endif
  @if($venue->total_area_sqm !== null)<dt>{{ __('Total area (square metres)') }}</dt><dd>{{ number_format((float) $venue->total_area_sqm, 2) }}</dd>@endif
  @if($venue->max_capacity !== null)<dt>{{ __('Maximum visitors at one time') }}</dt><dd>{{ number_format((int) $venue->max_capacity) }}</dd>@endif
  <dt>{{ __('Climate controlled') }}</dt><dd>{{ $venue->climate_controlled ? __('Yes') : __('No') }}</dd>
  @if($level)<dt>{{ __('Security level') }}</dt><dd>{{ __($securityLevelOptions[$level] ?? $level) }}</dd>@endif
</dl></div><div class="col-md-6"><dl>
  @if($venue->contact_name)<dt>{{ __('Contact person') }}</dt><dd>{{ $venue->contact_name }}</dd>@endif
  @if($venue->contact_email)<dt>{{ __('Contact email') }}</dt><dd><a href="mailto:{{ $venue->contact_email }}">{{ $venue->contact_email }}</a></dd>@endif
  @if($venue->contact_phone)<dt>{{ __('Contact phone') }}</dt><dd>{{ $venue->contact_phone }}</dd>@endif
  <dt>{{ __('Active') }}</dt><dd>{{ $venue->is_active ? __('Yes') : __('No') }}</dd>
</dl></div></div>
@if($venue->description)<h6>{{ __('Description') }}</h6><p>{!! nl2br(e($venue->description)) !!}</p>@endif
</div></div>
<div class="mt-3"><a href="{{ route('gallery.venues') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to Venues') }}</a></div>
@endsection
