@extends('theme::layouts.1col')
@section('title', 'Entity History')
@section('body-class', 'browse audit')
@section('content')
  <div class="multiline-header d-flex align-items-center mb-3">
    <i class="fas fa-3x fa-shield-alt me-3" aria-hidden="true"></i>
    <div class="d-flex flex-column"><h1 class="mb-0">{{ __('Entity History') }}</h1>@isset($subject)<span class="small text-muted">{{ $subject }}</span>@endisset</div>
  </div>
  @include('ahg-audit-trail::_filter')
  @include('ahg-audit-trail::_rows')
  <div class="mt-3"><a href="{{ route('audit.browse') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Back to Audit Trail') }}</a></div>
@endsection
