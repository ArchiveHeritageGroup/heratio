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

@section('title', __('Semantic Search - Term'))

@section('content')
@php
    // Terms imported from the taxonomies carry source "atom"; show them under a neutral name.
    $sourceLabel = fn ($s) => $s === 'atom' ? __('Taxonomy terms') : \Illuminate\Support\Str::headline((string) ($s ?: '-'));
    $typeColors = ['exact' => 'success', 'synonym' => 'success', 'related' => 'info', 'broader' => 'warning', 'narrower' => 'secondary'];
@endphp
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2">
            <a href="{{ route('semantic-search.index') }}" class="text-decoration-none text-muted">
                <i class="fas fa-brain me-2"></i>{{ __('Semantic Search') }}
            </a>
            <i class="fas fa-chevron-right mx-2 small text-muted"></i>
            <a href="{{ route('semantic-search.terms') }}" class="text-decoration-none text-muted">{{ __('Terms') }}</a>
            <i class="fas fa-chevron-right mx-2 small text-muted"></i>
            <code>{{ $term->term }}</code>
        </h1>
    </div>

    <div class="row">
        <div class="col-md-4">
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">{{ __('Term Details') }}</h5>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Term') }}</dt>
                        <dd class="col-sm-8"><strong>{{ $term->term }}</strong></dd>

                        <dt class="col-sm-4">{{ __('Source') }}</dt>
                        <dd class="col-sm-8">
                            <span class="badge bg-{{ $term->source === 'local' ? 'secondary' : ($term->source === 'wordnet' ? 'info' : 'dark') }}">{{ $sourceLabel($term->source) }}</span>
                        </dd>

                        <dt class="col-sm-4">{{ __('Domain') }}</dt>
                        <dd class="col-sm-8">{{ $term->domain ? ($domainLabels[$term->domain] ?? $term->domain) : '-' }}</dd>

                        <dt class="col-sm-4">{{ __('Language') }}</dt>
                        <dd class="col-sm-8">{{ $term->language ?: '-' }}</dd>

                        <dt class="col-sm-4">{{ __('Active') }}</dt>
                        <dd class="col-sm-8">{{ $term->is_active ? __('Yes') : __('No') }}</dd>

                        <dt class="col-sm-4">{{ __('Created') }}</dt>
                        <dd class="col-sm-8">{{ $term->created_at ? date('M j, Y H:i', strtotime($term->created_at)) : '-' }}</dd>

                        @if($term->source_id)
                        <dt class="col-sm-4">{{ __('External ID') }}</dt>
                        <dd class="col-sm-8"><code>{{ $term->source_id }}</code></dd>
                        @endif

                        @if($term->definition)
                        <dt class="col-sm-4">{{ __('Definition') }}</dt>
                        <dd class="col-sm-8">{{ $term->definition }}</dd>
                        @endif
                    </dl>
                </div>
            </div>

            @if($embedding)
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-vector-square me-2"></i>{{ __('Embedding') }}</h5>
                </div>
                <div class="card-body">
                    <p class="small text-muted mb-2">{{ __('Model:') }} <code>{{ $embedding->model }}</code></p>
                    <p class="small text-muted mb-0">{{ __('Generated:') }} {{ $embedding->created_at ? date('M j, Y', strtotime($embedding->created_at)) : '-' }}</p>
                </div>
            </div>
            @endif
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">{{ __('Synonyms') }} ({{ count($synonyms) }})</h5>
                </div>
                <div class="card-body p-0">
                    @if(count($synonyms) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Synonym') }}</th>
                                    <th>{{ __('Type') }}</th>
                                    <th>{{ __('Weight') }}</th>
                                    <th>{{ __('Source') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($synonyms as $syn)
                                <tr>
                                    <td><strong>{{ $syn->synonym_text }}</strong></td>
                                    <td>
                                        <span class="badge bg-{{ $typeColors[$syn->relationship_type] ?? 'secondary' }}">{{ $relationshipLabels[$syn->relationship_type] ?? $syn->relationship_type }}</span>
                                    </td>
                                    <td>
                                        <div class="progress" style="width: 60px; height: 6px;">
                                            <div class="progress-bar" style="width: {{ max(0, min(100, (float) $syn->weight * 100)) }}%"></div>
                                        </div>
                                        <small class="text-muted">{{ number_format((float) $syn->weight, 2) }}</small>
                                    </td>
                                    <td><span class="text-muted small">{{ $sourceLabel($syn->source) }}</span></td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <div class="text-center text-muted py-5">
                        <i class="fas fa-inbox fa-3x mb-3 d-block"></i>
                        {{ __('No synonyms defined for this term.') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
