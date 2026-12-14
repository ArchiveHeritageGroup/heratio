@extends('theme::layouts.1col')
@section('title', 'Custodian Item')
@section('body-class', 'admin heritage')

@php
$itemData = (array)($itemData ?? []);
$item = $itemData['item'] ?? null;
$history = (array)($itemData['history'] ?? []);
@endphp

@section('content')
<div class="row">
  <div class="col-md-3">
    @include('ahg-heritage-manage::partials._admin-sidebar')
  </div>
  <div class="col-md-9">
    <h1><i class="fas fa-file-alt me-2"></i>{{ $item->title ?? __('Untitled') }}</h1>

    {{-- The description is edited on its own edit page, which saves through the
         shared record service (validation, audit, search index). This page used
         to carry a second ISAD form that wrote around it and was never saved. --}}
    <div class="card border-0 shadow-sm mb-4">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff"><h5 class="mb-0">{{ __('Item Info') }}</h5></div>
      <div class="card-body">
        <dl class="row mb-0">
          <dt class="col-sm-3">{{ __('Reference Code') }}</dt><dd class="col-sm-9">{{ $item->identifier ?: '-' }}</dd>
          <dt class="col-sm-3">{{ __('Level') }}</dt><dd class="col-sm-9">{{ $item->level_of_description ?: '-' }}</dd>
          <dt class="col-sm-3">{{ __('Created') }}</dt><dd class="col-sm-9">{{ $item->created_at ? date('M d, Y', strtotime($item->created_at)) : '-' }}</dd>
          <dt class="col-sm-3">{{ __('Last updated') }}</dt><dd class="col-sm-9">{{ $item->updated_at ? date('M d, Y H:i', strtotime($item->updated_at)) : '-' }}</dd>
          @if($item->scope_and_content)
          <dt class="col-sm-3">{{ __('Scope and Content') }}</dt><dd class="col-sm-9">{{ \Illuminate\Support\Str::limit(strip_tags($item->scope_and_content), 400) }}</dd>
          @endif
        </dl>
      </div>
      <div class="card-footer bg-transparent d-flex gap-2">
        <a href="{{ route('heritage.custodian') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
        @if($item->slug)
        <a href="{{ url('/'.$item->slug) }}" class="btn atom-btn-white"><i class="fas fa-eye me-1"></i>{{ __('View record') }}</a>
        <a href="{{ route('informationobject.edit', $item->slug) }}" class="btn atom-btn-secondary"><i class="fas fa-edit me-1"></i>{{ __('Edit description') }}</a>
        @endif
      </div>
    </div>

    <div class="card border-0 shadow-sm">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff"><h5 class="mb-0"><i class="fas fa-history me-2"></i>{{ __('Change History') }}</h5></div>
      <div class="card-body p-0">
        @if(empty($history))
        <p class="text-muted text-center py-4 mb-0">{{ __('No changes recorded for this item.') }}</p>
        @else
        <ul class="list-group list-group-flush">
          @foreach($history as $log)
          <li class="list-group-item d-flex justify-content-between">
            <span><span class="badge bg-secondary me-2">{{ $log->action }}</span>{{ $log->username ?? __('System') }}@if($log->field_name) <small class="text-muted">- {{ $log->field_name }}</small>@endif</span>
            <small class="text-muted">{{ date('M d, Y H:i', strtotime($log->created_at)) }}</small>
          </li>
          @endforeach
        </ul>
        @endif
      </div>
    </div>
  </div>
</div>
@endsection
