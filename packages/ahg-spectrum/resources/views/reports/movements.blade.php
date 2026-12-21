{{-- Movements Report - cloned from AtoM. @copyright Johan Pieterse / Plain Sailing @license AGPL-3.0-or-later --}}
@extends('theme::layouts.2col')
@section('title', 'Movements Report')
@section('sidebar')<div class="sidebar-content"><a href="{{ route('ahgspectrum.reports') }}" class="btn btn-outline-primary btn-sm w-100"><i class="fas fa-arrow-left me-2"></i>{{ __('Back') }}</a></div>@endsection
@section('title-block')<h1><i class="fas fa-truck me-2"></i>{{ __('Movements Report') }}</h1>@endsection
@section('content')
<div class="alert alert-info">{{ __(':count movements found', ['count' => count($items)]) }}</div>
<div class="table-responsive"><table class="table table-striped table-hover"><thead class="table-dark"><tr><th>{{ __('Object') }}</th><th>{{ __('Date') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th><th>{{ __('Reason') }}</th></tr></thead><tbody>
@forelse($items as $m)<tr><td><strong>{{ $m->object_title ?? '-' }}</strong></td><td>{{ $m->movement_date ? date('d M Y', strtotime($m->movement_date)) : '-' }}</td><td>{{ $m->from_name ?? '-' }}</td><td>{{ $m->to_name ?? '-' }}</td><td>{{ $m->movement_reason ? __($reasons[$m->movement_reason] ?? $m->movement_reason) : '-' }}</td></tr>
@empty<tr><td colspan="5" class="text-muted text-center py-4">{{ __('No movements found.') }}</td></tr>@endforelse
</tbody></table></div>
@endsection
