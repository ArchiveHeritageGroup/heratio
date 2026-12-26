@extends('theme::layouts.1col')
@section('title', $entity->title ?? 'Rule')
@section('body-class', 'admin ric')
@section('content')
<h1 class="mb-3"><i class="fas fa-gavel me-2"></i>{{ $entity->title ?? 'Unnamed Rule' }}</h1>

<div class="row">
    <div class="col-md-9">
        @include('ahg-ric::entities._hierarchy', ['entity' => $entity, 'hierarchy' => $hierarchy, 'entityType' => 'rule'])

        <section class="mb-3">
            <h2 class="h6 text-muted">{{ __('Details') }}</h2>
            <table class="table table-sm">
                <tr><th style="width:180px">{{ __('Type') }}</th><td><span class="badge bg-warning text-dark">{{ $entity->type_id ?? 'Not set' }}</span></td></tr>
                <tr><th>{{ __('Jurisdiction') }}</th><td>{{ $entity->jurisdiction ?? '' }}</td></tr>
                @if(!empty($entity->citation))<tr><th>{{ __('Citation') }}</th><td>{{ $entity->citation }}</td></tr>@endif
                @if(!empty($entity->text_url))<tr><th>{{ __('Text') }}</th><td><a href="{{ $entity->text_url }}" rel="noopener" target="_blank">{{ $entity->text_url }}</a></td></tr>@endif
                <tr><th>{{ __('Start Date') }}</th><td>{{ $entity->start_date ?? '' }}</td></tr>
                <tr><th>{{ __('End Date') }}</th><td>{{ $entity->end_date ?? '' }}</td></tr>
                @if($entity->description)<tr><th>{{ __('Description') }}</th><td>{!! nl2br(e($entity->description)) !!}</td></tr>@endif
                @if($entity->legislation)<tr><th>{{ __('Legislation') }}</th><td>{!! nl2br(e($entity->legislation)) !!}</td></tr>@endif
                @if($entity->sources)<tr><th>{{ __('Sources') }}</th><td>{!! nl2br(e($entity->sources)) !!}</td></tr>@endif
            </table>
        </section>

        {{-- heratio#1848: what this mandate authorises and governs. --}}
        @if(!empty($mandateLinks))
        <section class="mb-3">
            <h2 class="h6 text-muted">{{ __('Authorises and governs') }}</h2>
            <table class="table table-sm">
                <thead><tr><th>{{ __('Authority record or function') }}</th><th>{{ __('From') }}</th><th>{{ __('To') }}</th></tr></thead>
                <tbody>
                @foreach($mandateLinks as $l)
                    <tr>
                        <td>@if($l->slug)<a href="{{ $l->entity_type === 'actor' ? route('actor.show', $l->slug) : route('function.show', $l->slug) }}">{{ $l->name ?: $l->slug }}</a>@else{{ $l->name }}@endif
                            <span class="badge bg-light text-dark">{{ $l->entity_type === 'actor' ? __('Authority record') : __('Function') }}</span></td>
                        <td>{{ $l->start_date }}</td><td>{{ $l->end_date }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
        @endif

        <section>
            <h2 class="h6 text-muted">{{ __('Relations') }}</h2>
            @include('ahg-ric::_relation-editor', ['recordId' => $entity->id])
        </section>
    </div>
    <div class="col-md-3">
        @include('ahg-ric::entities._sidebar', [
            'entity' => $entity,
            'ricOType' => 'Rule',
            'browseRoute' => route('ric.rules.browse'),
            'typeSlug' => 'rules',
        ])
    </div>
</div>
@endsection
