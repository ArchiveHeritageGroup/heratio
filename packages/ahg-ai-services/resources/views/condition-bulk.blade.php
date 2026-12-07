{{--
 | Heratio - Bulk Condition Scan
 |
 | @author    Johan Pieterse <johan@theahg.co.za>
 | @copyright (c) Plain Sailing (Pty) Ltd t/a The Archive and Heritage Digital Commons Group
 | @license   GNU Affero General Public License v3.0 or later
 --}}
@extends('theme::layouts.2col')

@section('body-class', 'ai condition bulk')

@section('sidebar')
  <div class="sidebar-content">
    <div class="card mb-3">
      <div class="card-header py-2"><h6 class="mb-0">{{ __('Bulk Scan') }}</h6></div>
      <div class="card-body py-2 small">
        <p class="text-muted">{{ __('Not available yet: needs an AI gateway condition-assessment service.') }}</p>
        <a href="{{ route('admin.ai.condition.dashboard') }}" class="btn btn-sm btn-outline-secondary w-100">
          <i class="fas fa-arrow-left me-1"></i>{{ __('Back to Assessments') }}
        </a>
      </div>
    </div>
  </div>
@endsection

@section('title-block')
  <h1 class="h3 mb-0"><i class="fas fa-layer-group me-2"></i>{{ __('Bulk Condition Scan') }}</h1>
  <p class="text-muted small mb-3">{{ __('Scan multiple objects for condition assessment') }}</p>
@endsection

@section('content')
  {{-- Audit H-22: there is no AI gateway route for condition assessment yet
       (#1268), so no bulk scan can run. This page used to configure one and
       hand out a command that does not exist. --}}
  <div class="alert alert-secondary">
    <h2 class="h6"><i class="fas fa-ban me-1"></i>{{ __('Not available') }}</h2>
    <p class="mb-1">{{ __('Bulk AI condition scanning is not available yet: the AI gateway has no condition-assessment service.') }}</p>
    <p class="mb-0 small text-muted">{{ __('The scheduled AI Condition Scan job is disabled and does no work until that service exists. Condition reports can still be written by hand.') }}</p>
  </div>
@endsection
