{{--
  Browse Settings - browse-settings.blade.php
  Migrated from AtoM browseSettingsSuccess.php (ahgDisplayPlugin)
  Matches AtoM exactly: same fields, same names, same options, same layout
--}}
@extends('theme::layouts.master')

@section('title', 'Browse Settings')
@section('body-class', 'admin display browse-settings')

@section('breadcrumbs')
  <li class="breadcrumb-item"><a href="{{ route('home') }}">{{ __('Home') }}</a></li>
  <li class="breadcrumb-item"><a href="{{ route('glam.browse') }}">{{ __('GLAM Browse') }}</a></li>
  <li class="breadcrumb-item active" aria-current="page">{{ __('Settings') }}</li>
@endsection

@section('layout-content')
<div id="main-column" role="main">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center">
      <i class="fas fa-3x fa-cog me-3 text-primary" aria-hidden="true"></i>
      <div>
        <h1 class="mb-0">{{ __('Browse Settings') }}</h1>
        <span class="small text-muted">{{ __('Configure default browse behaviour and display preferences') }}</span>
      </div>
    </div>
  </div>

  @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show">
      <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
      <i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  @endif

  @if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
  @endif

  <div class="card">
    <div class="card-header" style="background:var(--ahg-primary);color:#fff">
      <h5 class="mb-0"><i class="fas fa-sliders-h me-2"></i>{{ __('Browse Preferences') }}</h5>
    </div>
    <div class="card-body">
      <form method="POST" action="{{ route('glam.browse.settings') }}">
        @csrf

        {{-- Default Display Options section --}}
        <h6 class="text-muted border-bottom pb-2 mb-3">{{ __('Default Display Options') }}</h6>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="default_view">{{ __('Default View') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select name="default_view" id="default_view" class="form-select">
              @foreach(['card' => __('Cards'), 'grid' => __('Grid'), 'table' => __('Table'), 'full' => __('Full width'), 'tile' => __('Marketplace-style tiles')] as $v => $label)
                <option value="{{ $v }}" @selected(old('default_view', \AhgDisplay\Repositories\UserBrowseSettingsRepository::viewKey($settings['default_view'] ?? null)) === $v)>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label" for="items_per_page">{{ __('Items Per Page') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select name="items_per_page" id="items_per_page" class="form-select">
              @foreach([10, 30, 50, 100] as $n)
                <option value="{{ $n }}" @selected(old('items_per_page', $settings['items_per_page'] ?? 30) == $n)>{{ $n }}</option>
              @endforeach
            </select>
          </div>
        </div>

        {{-- Default Sorting section --}}
        <h6 class="text-muted border-bottom pb-2 mb-3">{{ __('Default Sorting') }}</h6>

        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label" for="default_sort_field">{{ __('Sort By') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select name="default_sort_field" id="default_sort_field" class="form-select">
              @foreach(['lastUpdated' => __('Date created'), 'alphabetic' => __('Title'), 'identifier' => __('Identifier'), 'refcode' => __('Reference code'), 'startdate' => __('Start date'), 'enddate' => __('End date')] as $v => $label)
                <option value="{{ $v }}" @selected(old('default_sort_field', \AhgDisplay\Repositories\UserBrowseSettingsRepository::sortKey($settings['default_sort_field'] ?? null)) === $v)>{{ $label }}</option>
              @endforeach
            </select>
          </div>

          <div class="col-md-6 mb-3">
            <label class="form-label" for="default_sort_direction">{{ __('Direction') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
            <select name="default_sort_direction" id="default_sort_direction" class="form-select">
              <option value="desc" {{ ($settings['default_sort_direction'] ?? 'desc') === 'desc' ? 'selected' : '' }}>{{ __('Descending') }}</option>
              <option value="asc" {{ ($settings['default_sort_direction'] ?? '') === 'asc' ? 'selected' : '' }}>{{ __('Ascending') }}</option>
            </select>
          </div>
        </div>

        {{-- Additional Options section --}}
        <h6 class="text-muted border-bottom pb-2 mb-3">{{ __('Additional Options') }}</h6>

        <div class="mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="show_facets" name="show_facets"
                   value="1" {{ ($settings['show_facets'] ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="show_facets">
              {{ __('Show filter sidebar (facets)') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span>
            </label>
          </div>
        </div>

        <div class="mb-4">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remember_filters" name="remember_filters"
                   value="1" {{ ($settings['remember_filters'] ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="remember_filters">
              {{ __('Remember my last used filters') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span>
            </label>
          </div>
          <div class="form-text ms-4">
            {{ __('When enabled, your filter selections will be saved and applied automatically on your next visit.') }}
          </div>
        </div>

        {{-- Action buttons --}}
        <div class="d-flex gap-2">
          <button type="submit" class="btn atom-btn-outline-success">
            <i class="fas fa-check-lg me-1"></i> {{ __('Save Settings') }}
          </button>
          <a href="{{ route('glam.browse') }}" class="btn atom-btn-white">
            {{ __('Cancel') }}
          </a>
          <button type="button" class="btn atom-btn-outline-danger ms-auto" id="reset-settings">
            <i class="fas fa-undo me-1"></i> {{ __('Reset to Defaults') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

@push('js')
<script>
document.getElementById('reset-settings').addEventListener('click', function() {
  if (confirm(@json(__('Reset all browse settings to defaults?')))) {
    fetch('{{ route('glam.reset.settings') }}', {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Content-Type': 'application/json'
      }
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
      if (data.success) {
        window.location.reload();
      } else {
        alert('Failed to reset settings');
      }
    })
    .catch(function() {
      // Fallback: submit as form
      var form = document.createElement('form');
      form.method = 'POST';
      form.action = '{{ route('glam.reset.settings') }}';
      var csrf = document.createElement('input');
      csrf.type = 'hidden';
      csrf.name = '_token';
      csrf.value = '{{ csrf_token() }}';
      form.appendChild(csrf);
      document.body.appendChild(form);
      form.submit();
    });
  }
});
</script>
@endpush

@endsection
