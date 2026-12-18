@extends('ahg-multi-tenant::partials.tenant-error-page')

@section('title', __('Domain Not Configured'))

@section('icon-colours', '--icon-bg: #fee2e2; --icon-fg: #ef4444;')

@section('icon')
<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
</svg>
@endsection

@section('body')
<h1>{{ __('Domain Not Configured') }}</h1>
<div class="domain-name">{{ $domainName ?: __('unknown') }}</div>
<p>{{ __('This domain is not configured for any tenant in our system. If you own this domain and want to use it with our platform, please contact the administrator.') }}</p>
@endsection

@section('help')
<strong>{{ __('For administrators:') }}</strong>
<ul>
    <li>1. {{ __('Go to Admin > Tenants') }}</li>
    <li>2. {{ __('Edit the target tenant') }}</li>
    <li>3. {{ __('Set the custom domain field') }}</li>
    <li>4. {{ __('Configure DNS and SSL') }}</li>
</ul>
@endsection
