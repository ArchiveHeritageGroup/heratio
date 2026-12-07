{{-- Report Builder form, shared by create and edit. One panel per data source; only the chosen source's panel is submitted. --}}
@php
  $visibility = old('visibility', $report ? ((int) $report->is_public === 1 ? 'public' : ((int) $report->is_shared === 1 ? 'shared' : 'private')) : 'private');
  $current = old('data_source', $source);
@endphp

@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="card mb-3">
  <div class="card-header" style="background:var(--ahg-primary);color:#fff">{{ __('Report details') }}</div>
  <div class="card-body">
    <div class="mb-3">
      <label class="form-label" for="rb-name">{{ __('Report name') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
      <input type="text" id="rb-name" name="name" class="form-control" required maxlength="255" value="{{ old('name', $report->name ?? '') }}">
    </div>
    <div class="mb-3">
      <label class="form-label" for="rb-description">{{ __('Description') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
      <textarea id="rb-description" name="description" class="form-control" rows="2">{{ old('description', $report->description ?? '') }}</textarea>
    </div>
    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label" for="rb-category">{{ __('Category') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <select id="rb-category" name="category" class="form-select">
          @include('ahg-core::components.dropdown-options', ['options' => $categoryOptions, 'selected' => old('category', $report->category ?? null)])
        </select>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label" for="rb-visibility">{{ __('Visibility') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <select id="rb-visibility" name="visibility" class="form-select">
          <option value="private" @selected($visibility === 'private')>{{ __('Private - only me and administrators') }}</option>
          <option value="shared" @selected($visibility === 'shared')>{{ __('Shared - all report users') }}</option>
          <option value="public" @selected($visibility === 'public')>{{ __('Public - all report users') }}</option>
        </select>
      </div>
    </div>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header" style="background:var(--ahg-primary);color:#fff">{{ __('Data source') }}</div>
  <div class="card-body">
    <label class="form-label" for="rb-source">{{ __('What should the report list?') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
    <select id="rb-source" name="data_source" class="form-select" required>
      @foreach($sources as $key => $s)
        <option value="{{ $key }}" @selected($current === $key)>{{ $s['label'] }}</option>
      @endforeach
    </select>
    @foreach($sources as $key => $s)
      <div class="form-text rb-source-help {{ $current === $key ? '' : 'd-none' }}" data-source="{{ $key }}">{{ $s['description'] }}</div>
    @endforeach
  </div>
</div>

@foreach($sources as $key => $s)
  @php
    $isCurrent = $current === $key;
    $d = $isCurrent ? (old("def.$key") ?? $def) : null;
    $chosen = array_values((array) ($d['columns'] ?? $s['defaults']));
    $filters = array_values((array) ($d['filters'] ?? []));
    $sorts = array_values((array) ($d['sort'] ?? []));
    $filterRows = min($maxFilters, max(3, count($filters) + 1));
  @endphp
  <fieldset class="rb-panel {{ $isCurrent ? '' : 'd-none' }}" data-source="{{ $key }}" @disabled(! $isCurrent)>
    <div class="card mb-3">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">{{ __('Columns') }} - {{ $s['label'] }}</div>
      <div class="card-body">
        <p class="form-text mt-0">{{ __('Tick the columns to show. Change the numbers to set their order.') }}</p>
        <div class="row">
          @foreach($s['columns'] as $col => $c)
            @php $pos = array_search($col, $chosen, true); @endphp
            <div class="col-md-6 mb-2 d-flex align-items-center gap-2">
              <input type="number" min="1" max="99" class="form-control form-control-sm" style="width:4.5rem" name="def[{{ $key }}][position][{{ $col }}]" value="{{ $pos === false ? '' : $pos + 1 }}" aria-label="{{ __('Order of :column', ['column' => $c['label']]) }}">
              <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" id="rb-{{ $key }}-{{ $col }}" name="def[{{ $key }}][columns][]" value="{{ $col }}" @checked($pos !== false)>
                <label class="form-check-label" for="rb-{{ $key }}-{{ $col }}">{{ $c['label'] }}</label>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">{{ __('Filters') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></div>
      <div class="card-body">
        <p class="form-text mt-0">{{ __('Only rows that match every filter are listed. For dates use YYYY-MM-DD.') }}</p>
        @for($i = 0; $i < $filterRows; $i++)
          @php $f = $filters[$i] ?? []; @endphp
          <div class="row g-2 mb-2">
            <div class="col-md-4">
              <select name="def[{{ $key }}][filters][{{ $i }}][column]" class="form-select form-select-sm" aria-label="{{ __('Filter column') }}">
                <option value="">{{ __('- column -') }}</option>
                @foreach($s['columns'] as $col => $c)
                  <option value="{{ $col }}" @selected(($f['column'] ?? null) === $col)>{{ $c['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <select name="def[{{ $key }}][filters][{{ $i }}][operator]" class="form-select form-select-sm" aria-label="{{ __('Filter condition') }}">
                @foreach($operators as $op => $opLabel)
                  <option value="{{ $op }}" @selected(($f['operator'] ?? 'contains') === $op)>{{ $opLabel }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-5">
              <input type="text" name="def[{{ $key }}][filters][{{ $i }}][value]" class="form-control form-control-sm" value="{{ $f['value'] ?? '' }}" aria-label="{{ __('Filter value') }}">
            </div>
          </div>
        @endfor
      </div>
    </div>

    <div class="card mb-3">
      <div class="card-header" style="background:var(--ahg-primary);color:#fff">{{ __('Sort') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></div>
      <div class="card-body">
        @for($i = 0; $i < $maxSort; $i++)
          @php $so = $sorts[$i] ?? []; @endphp
          <div class="row g-2 mb-2">
            <div class="col-md-8">
              <select name="def[{{ $key }}][sort][{{ $i }}][column]" class="form-select form-select-sm" aria-label="{{ __('Sort by') }}">
                <option value="">{{ $i === 0 ? __('- default order -') : __('- then by -') }}</option>
                @foreach($s['columns'] as $col => $c)
                  <option value="{{ $col }}" @selected(($so['column'] ?? null) === $col)>{{ $c['label'] }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-4">
              <select name="def[{{ $key }}][sort][{{ $i }}][dir]" class="form-select form-select-sm" aria-label="{{ __('Sort direction') }}">
                <option value="asc" @selected(($so['dir'] ?? 'asc') === 'asc')>{{ __('Ascending') }}</option>
                <option value="desc" @selected(($so['dir'] ?? null) === 'desc')>{{ __('Descending') }}</option>
              </select>
            </div>
          </div>
        @endfor
      </div>
    </div>
  </fieldset>
@endforeach

@push('js')
<script>
document.addEventListener('DOMContentLoaded', function () {
  var select = document.getElementById('rb-source');
  if (!select) return;
  select.addEventListener('change', function () {
    document.querySelectorAll('.rb-panel').forEach(function (p) {
      var on = p.dataset.source === select.value;
      p.classList.toggle('d-none', !on);
      p.disabled = !on;
    });
    document.querySelectorAll('.rb-source-help').forEach(function (h) {
      h.classList.toggle('d-none', h.dataset.source !== select.value);
    });
  });
});
</script>
@endpush
