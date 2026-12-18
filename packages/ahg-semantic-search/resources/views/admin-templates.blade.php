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

@section('title', __('Search Templates'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="mb-0">{{ __('Search Templates') }}</h1>
  <a href="{{ route('semantic-search.admin.template.edit') }}" class="btn btn-primary"><i class="fa fa-plus me-1"></i>{{ __('New Template') }}</a>
</div>

@forelse($templatesByCategory as $category => $templates)
<h5>{{ $category }}</h5>
<div class="table-responsive">
  <table class="table table-striped mb-4">
    <thead>
      <tr>
        <th>{{ __('Name') }}</th>
        <th>{{ __('Entity') }}</th>
        <th>{{ __('Featured') }}</th>
        <th>{{ __('Active') }}</th>
        <th><span class="visually-hidden">{{ __('Actions') }}</span></th>
      </tr>
    </thead>
    <tbody>
      @foreach($templates as $t)
      <tr>
        <td>
          @if($t->icon)<i class="fa {{ $t->icon }} text-{{ $t->color ?: 'secondary' }}" aria-hidden="true"></i>@endif
          {{ $t->name }}
        </td>
        <td>{{ $t->entity_type }}</td>
        <td>{{ $t->is_featured ? __('Yes') : '-' }}</td>
        <td>{{ $t->is_active ? __('Yes') : __('No') }}</td>
        <td class="text-end">
          <a href="{{ route('semantic-search.admin.template.edit', $t->id) }}" class="btn btn-sm btn-outline-primary" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}: {{ $t->name }}"><i class="fa fa-edit"></i></a>
        </td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
@empty
<div class="alert alert-info">{{ __('No search templates yet.') }}</div>
@endforelse
@endsection
