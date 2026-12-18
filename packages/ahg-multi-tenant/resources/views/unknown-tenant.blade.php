@extends('ahg-multi-tenant::partials.tenant-error-page')

@section('title', __('Tenant Not Found'))

@section('icon-colours', '--icon-bg: #fef3c7; --icon-fg: #f59e0b;')

@section('icon')
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
</svg>
@endsection

@section('body')
<h1>{{ __('Tenant Not Found') }}</h1>
<div class="tenant-code">{{ $tenantCode ?: __('unknown') }}</div>
<p>{{ __("The tenant you're looking for doesn't exist or may have been removed. Please check the URL and try again.") }}</p>
@endsection

@section('help')
{{ __('If you believe this is an error, please contact the administrator.') }}
@endsection
