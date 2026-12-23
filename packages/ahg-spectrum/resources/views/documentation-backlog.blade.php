@extends('theme::layouts.1col')

@section('title', __('Documentation backlog'))

@section('content')

<h1><i class="fas fa-list-check"></i> {{ __('Documentation backlog') }}</h1>

<div class="row">
    <div class="col-md-3">
        <div class="card mb-4">
            <div class="card-body small">{{ __('Progress per collection. Add backlog items on a collection\'s Documentation planning page.') }}</div>
            <div class="card-footer">
                <a href="{{ route('ahgspectrum.dashboard') }}" class="btn btn-outline-primary btn-sm w-100"><i class="fas fa-arrow-left me-2"></i>{{ __('Back') }}</a>
            </div>
        </div>
    </div>
    <div class="col-md-9">
        @if ($rows->isEmpty())
        <div class="alert alert-info">{{ __('No documentation backlog recorded.') }}</div>
        @else
        <div class="table-responsive">
            <table class="table table-striped" id="backlog-overview">
                <thead class="table-dark"><tr><th>{{ __('Collection') }}</th><th>{{ __('Open items') }}</th><th>{{ __('Items done') }}</th><th>{{ __('Documented') }}</th><th>{{ __('Progress') }}</th><th>{{ __('Next target') }}</th></tr></thead>
                <tbody>
                @foreach ($rows as $r)
                <tr>
                    <td>@if ($r->slug)<a href="{{ route('ahgspectrum.workflow', ['slug' => $r->slug, 'procedure_type' => 'documentation_planning']) }}#procedure-action">{{ $r->title ?? __('Untitled') }}</a>@else{{ $r->title }}@endif @if ($r->identifier)<span class="text-muted small">({{ $r->identifier }})</span>@endif</td>
                    <td>{{ $r->open }}</td>
                    <td>{{ $r->progress['done_items'] }} / {{ $r->progress['items'] }}</td>
                    <td>{{ $r->progress['estimated'] ? $r->progress['documented'].' / '.$r->progress['estimated'] : '-' }}</td>
                    <td style="min-width:8rem"><div class="progress" role="progressbar" aria-label="{{ __('Progress') }}" aria-valuenow="{{ $r->progress['percent'] }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar bg-success" style="width: {{ $r->progress['percent'] }}%">{{ $r->progress['percent'] }}%</div></div></td>
                    <td>{{ $r->next_target ?? '-' }}</td>
                </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>

@endsection
