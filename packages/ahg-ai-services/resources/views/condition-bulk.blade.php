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
        <p class="text-muted">{{ __('Bulk scans run as a scheduled job, not from this page.') }}</p>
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
  {{-- heratio#1865: the scan runs through the AI gateway as a command or a
       scheduled job; every result waits for review. --}}
  @if ($unavailable)
    <div class="alert alert-warning">{{ $unavailable }}</div>
  @endif
  <div class="card">
    <div class="card-body">
      <p>{{ __('A bulk scan sends the newest image of each record that has not been assessed yet to the AI model through the AI gateway. Every result is stored as a proposal with the status Pending: nothing changes on a record or a condition report until a reviewer confirms it.') }}</p>
      <p>{{ __('Records with AI processing switched off, and records under a community protocol, are skipped.') }}</p>
      <p class="mb-1">{{ __('Run it on the server:') }}</p>
      <pre class="bg-light p-2 small mb-3">php artisan ahg:ai-condition-scan --limit=50 [--repository=ID] [--confidence=0.5] [--dry-run]</pre>
      <p class="mb-0">{{ __('Or switch on the AI Condition Scan job under Scheduled jobs. It is off by default and set to weekdays at 10:00, because AI work runs in the day.') }}</p>
    </div>
  </div>
@endsection
