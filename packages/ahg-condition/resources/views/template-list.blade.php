{{--
  Condition assessment templates: one per kind of material, each a set of
  sections and questions an assessor works through.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@section('title', __('Condition Assessment Templates'))
@section('body-class', 'condition template-list')

@section('content')
<div class="container-fluid py-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h1 class="h3 mb-0"><i class="fas fa-clipboard me-2"></i>{{ __('Condition Assessment Templates') }}</h1>
    <a href="{{ url('/admin/condition') }}" class="btn btn-outline-secondary btn-sm">{{ __('Condition dashboard') }}</a>
  </div>
  <p class="text-muted">{{ __('Each template lists the questions asked when checking one kind of material. Open a template to see its sections and fields.') }}</p>

  @if($templates->isEmpty())
    <div class="alert alert-info">{{ __('No condition templates have been set up yet.') }}</div>
  @else
    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead class="table-light">
          <tr><th>{{ __('Template') }}</th><th>{{ __('Material') }}</th><th>{{ __('Sections') }}</th><th>{{ __('Fields') }}</th><th>{{ __('Status') }}</th><th></th></tr>
        </thead>
        <tbody>
          @foreach($templates as $t)
            <tr>
              <td>
                <strong>{{ $t->name }}</strong> @if($t->is_default)<span class="badge bg-primary">{{ __('default') }}</span>@endif
                @if($t->description)<div class="small text-muted">{{ \Illuminate\Support\Str::limit($t->description, 140) }}</div>@endif
              </td>
              <td>{{ ucfirst(str_replace('_', ' ', (string) $t->material_type)) }}</td>
              <td>{{ $t->section_count }}</td>
              <td>{{ $t->field_count }}</td>
              <td><span class="badge bg-{{ $t->is_active ? 'success' : 'secondary' }}">{{ $t->is_active ? __('In use') : __('Not in use') }}</span></td>
              <td><a href="{{ route('condition.template.view', $t->id) }}" class="btn btn-sm btn-outline-primary">{{ __('View') }}</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@endsection
