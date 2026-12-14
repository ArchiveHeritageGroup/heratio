{{-- Partial: user and date filter. Reads the request, posts back to the same page. --}}
<form method="get" class="row g-2 align-items-end mb-3">
  @unless($hideUser ?? false)
    <div class="col-auto">
      <label class="form-label small mb-0" for="af-user">{{ __('Username') }}</label>
      <input type="text" id="af-user" name="username" class="form-control form-control-sm" value="{{ request('username') }}">
    </div>
  @endunless
  <div class="col-auto">
    <label class="form-label small mb-0" for="af-from">{{ __('From Date') }}</label>
    <input type="date" id="af-from" name="from_date" class="form-control form-control-sm" value="{{ request('from_date') }}">
  </div>
  <div class="col-auto">
    <label class="form-label small mb-0" for="af-to">{{ __('To Date') }}</label>
    <input type="date" id="af-to" name="to_date" class="form-control form-control-sm" value="{{ request('to_date') }}">
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Apply Filters') }}</button>
    <a href="{{ url()->current() }}" class="btn btn-sm atom-btn-white">{{ __('Clear') }}</a>
  </div>
</form>
