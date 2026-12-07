{{--
  One condition assessment template: its sections and the fields in each.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@section('title', $template->name)
@section('body-class', 'condition template-view')

@section('content')
<div class="container-fluid py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="{{ url('/admin/condition') }}">{{ __('Condition') }}</a></li>
      <li class="breadcrumb-item"><a href="{{ route('condition.templates') }}">{{ __('Templates') }}</a></li>
      <li class="breadcrumb-item active" aria-current="page">{{ $template->name }}</li>
    </ol>
  </nav>

  <h1 class="h3 mb-1">{{ $template->name }}</h1>
  <p class="text-muted mb-1">
    {{ __('Material') }}: {{ ucfirst(str_replace('_', ' ', (string) $template->material_type)) }}
    - {{ __('Code') }}: {{ $template->code }}
    @if($template->is_default)<span class="badge bg-primary">{{ __('default') }}</span>@endif
    <span class="badge bg-{{ $template->is_active ? 'success' : 'secondary' }}">{{ $template->is_active ? __('In use') : __('Not in use') }}</span>
  </p>
  @if($template->description)<p>{{ $template->description }}</p>@endif

  @forelse($template->sections as $section)
    <div class="card mb-3">
      <div class="card-header">
        <h2 class="h5 mb-0">{{ $section->name }} @if($section->is_required)<span class="badge bg-warning text-dark">{{ __('required') }}</span>@endif</h2>
        @if($section->description)<div class="small text-muted">{{ $section->description }}</div>@endif
      </div>
      @if($section->fields->isEmpty())
        <div class="card-body text-muted">{{ __('No fields in this section.') }}</div>
      @else
        <div class="table-responsive">
          <table class="table table-sm mb-0 align-middle">
            <thead class="table-light"><tr><th>{{ __('Field') }}</th><th>{{ __('Type') }}</th><th>{{ __('Choices') }}</th><th>{{ __('Required') }}</th><th>{{ __('Help') }}</th></tr></thead>
            <tbody>
              @foreach($section->fields as $f)
                <tr>
                  <td>{{ $f->field_label ?: $f->field_name }}</td>
                  <td>{{ str_replace('_', ' ', (string) $f->field_type) }}</td>
                  <td class="small">{{ $f->option_list ? implode(', ', array_map(fn ($o) => is_array($o) ? (string) ($o['label'] ?? $o['value'] ?? '') : (string) $o, $f->option_list)) : '-' }}</td>
                  <td>{{ $f->is_required ? __('Yes') : __('No') }}</td>
                  <td class="small text-muted">{{ $f->help_text ?: '' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  @empty
    <div class="alert alert-info">{{ __('This template has no sections yet.') }}</div>
  @endforelse
</div>
@endsection
