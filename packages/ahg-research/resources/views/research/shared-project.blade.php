{{-- Shared Project - public, read-only view reached through a share link --}}
@extends('theme::layouts.1col')

@section('title', $project->title)

@push('css')
<meta name="robots" content="noindex, nofollow">
@endpush

@section('content')
<div class="container py-4">
    <p class="text-muted small mb-1"><i class="fas fa-share-alt me-1"></i>{{ __('Shared research project') }}</p>
    <h1 class="h2 mb-3">{{ $project->title }}</h1>

    <dl class="row mb-4">
        @if(!empty($project->project_type))
            <dt class="col-sm-3">{{ __('Type') }}</dt><dd class="col-sm-9">{{ __(ucfirst(str_replace('_', ' ', $project->project_type))) }}</dd>
        @endif
        @if(!empty($project->institution))
            <dt class="col-sm-3">{{ __('Institution') }}</dt><dd class="col-sm-9">{{ $project->institution }}</dd>
        @endif
        @if(!empty($project->start_date))
            <dt class="col-sm-3">{{ __('Started') }}</dt><dd class="col-sm-9">{{ $project->start_date }}</dd>
        @endif
    </dl>

    @if(!empty($project->description))
        <div class="mb-4">{!! nl2br(e($project->description)) !!}</div>
    @endif

    <div class="card">
        <div class="card-header"><h2 class="h5 mb-0">{{ __('Resources') }}</h2></div>
        @if($items->isEmpty())
            <div class="card-body text-muted">{{ __('No public resources are linked to this project.') }}</div>
        @else
            <ul class="list-group list-group-flush">
                @foreach($items as $item)
                    <li class="list-group-item">
                        @if($item->slug)
                            <a href="{{ url('/' . $item->slug) }}">{{ $item->title ?: __('Untitled record') }}</a>
                        @elseif($item->external_url)
                            <a href="{{ $item->external_url }}" rel="noopener nofollow" target="_blank">{{ $item->title ?: $item->external_url }}</a>
                        @else
                            {{ $item->title ?: __('Untitled resource') }}
                        @endif
                        @if(!empty($item->description))
                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($item->description, 300) }}</div>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
