{{-- Inventory Report: the latest check of each object, objects not found first (heratio#1817). --}}
@extends('theme::layouts.2col')
@section('title', __('Inventory Report'))
@section('sidebar')<div class="sidebar-content"><a href="{{ route('ahgspectrum.reports') }}" class="btn btn-outline-primary btn-sm w-100"><i class="fas fa-arrow-left me-2"></i>{{ __('Back') }}</a></div>@endsection
@section('title-block')<h1><i class="fas fa-clipboard-check me-2"></i>{{ __('Inventory Report') }}</h1>@endsection
@section('content')
@php $missing = count(array_filter($items, fn ($i) => $i->status_to === 'not_found')); @endphp
<div class="alert alert-{{ $missing ? 'warning' : 'info' }}">{{ __(':count objects checked, :missing not found', ['count' => count($items), 'missing' => $missing]) }}</div>
<div class="table-responsive"><table class="table table-striped table-hover"><thead class="table-dark"><tr><th>{{ __('Object') }}</th><th>{{ __('Date checked') }}</th><th>{{ __('Result') }}</th><th>{{ __('Expected location') }}</th><th>{{ __('Found at') }}</th><th>{{ __('Checked by') }}</th></tr></thead><tbody>
@forelse($items as $i)<tr class="{{ $i->status_to === 'not_found' ? 'table-danger' : '' }}"><td><a href="{{ route('ahgspectrum.workflow', ['slug' => $i->slug, 'procedure_type' => 'inventory_control']) }}">{{ $i->object_title ?? $i->slug }}</a></td><td>{{ $i->completed_date }}</td><td>{{ __($results[$i->status_to] ?? $i->status_to) }}</td><td>{{ $i->expected_location ?? '-' }}</td><td>{{ $i->location ?? '-' }}</td><td>{{ $i->username ?? '-' }}</td></tr>
@empty<tr><td colspan="6" class="text-muted text-center py-4">{{ __('No inventory checks found.') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
