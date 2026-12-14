{{-- Rights Admin Sidebar - migrated from AtoM _sidebar.php --}}
<div class="list-group mb-3">
  <a href="{{ route('ext-rights-admin.index') }}" class="list-group-item list-group-item-action {{ request()->routeIs('ext-rights-admin.index') ? 'active' : '' }}">
    <i class="fas fa-tachometer-alt me-2"></i>{{ __('Dashboard') }}
  </a>
  <a href="{{ route('ext-rights-admin.embargoes') }}" class="list-group-item list-group-item-action {{ request()->routeIs('ext-rights-admin.embargoes', 'ext-rights-admin.embargo-*') ? 'active' : '' }}">
    <i class="fas fa-clock me-2"></i>{{ __('Embargoes') }}
  </a>
  <a href="{{ route('ext-rights-admin.orphan-works') }}" class="list-group-item list-group-item-action {{ request()->routeIs('ext-rights-admin.orphan-works', 'ext-rights-admin.orphan-work-*') ? 'active' : '' }}">
    <i class="fas fa-search me-2"></i>{{ __('Orphan Works') }}
  </a>
  <a href="{{ route('ext-rights-admin.tk-labels') }}" class="list-group-item list-group-item-action {{ request()->routeIs('ext-rights-admin.tk-labels') ? 'active' : '' }}">
    <i class="fas fa-tags me-2"></i>{{ __('TK Labels') }}
  </a>
  <a href="{{ route('ext-rights-admin.statements') }}" class="list-group-item list-group-item-action {{ request()->routeIs('ext-rights-admin.statements') ? 'active' : '' }}">
    <i class="fas fa-balance-scale me-2"></i>{{ __('Statements & Licenses') }}
  </a>
  @if (Route::has('records.schedules.index'))
  {{-- Retention and disposal live in Records Management (one system since Dec 2026). --}}
  <a href="{{ route('records.schedules.index') }}" class="list-group-item list-group-item-action">
    <i class="fas fa-calendar-alt me-2"></i>{{ __('Retention & Disposal') }}
  </a>
  @endif
</div>

<h6 class="text-muted px-1 mb-2">{{ __('Reports') }}</h6>
<div class="list-group mb-3">
  <a href="{{ route('ext-rights-admin.report', ['type' => 'summary']) }}" class="list-group-item list-group-item-action {{ request()->routeIs('ext-rights-admin.report') ? 'active' : '' }}">
    <i class="fas fa-chart-bar me-2"></i>{{ __('Summary') }}
  </a>
  <a href="{{ route('ext-rights-admin.report', ['type' => 'embargoes', 'export' => 'csv']) }}" class="list-group-item list-group-item-action">
    <i class="fas fa-download me-2"></i>{{ __('Export Embargoes') }}
  </a>
  <a href="{{ route('ext-rights-admin.report', ['type' => 'tk_labels', 'export' => 'csv']) }}" class="list-group-item list-group-item-action">
    <i class="fas fa-download me-2"></i>{{ __('Export TK Labels') }}
  </a>
</div>

<h6 class="text-muted px-1 mb-2">{{ __('Actions') }}</h6>
<div class="list-group mb-3">
  <form method="POST" action="{{ route('ext-rights-admin.process-expired') }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Process all expired embargoes?')) }})">
    @csrf
    <button type="submit" class="list-group-item list-group-item-action border-0">
      <i class="fas fa-sync me-2"></i>{{ __('Process Expired') }}
    </button>
  </form>
</div>
