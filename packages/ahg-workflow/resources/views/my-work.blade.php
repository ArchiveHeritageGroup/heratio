@extends('theme::layouts.1col')
@section('title', 'My Work')
@section('body-class', 'browse')
@section('content')
  <div class="multiline-header d-flex align-items-center mb-3"><i class="fas fa-3x fa-user-check me-3" aria-hidden="true"></i><div class="d-flex flex-column"><h1 class="mb-0">{{ __('My Work') }}</h1></div></div>
  @include('ahg-workflow::_work-filter')
  @if(count($rows))
    @include('ahg-workflow::_work-table')
  @else
    <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No open tasks are assigned to you for these filters.') }}</div>
  @endif
  <div class="mt-3"><a href="{{ route('workflow.dashboard') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Dashboard') }}</a></div>
@endsection
