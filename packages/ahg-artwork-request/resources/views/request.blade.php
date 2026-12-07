{{-- Artwork placement request form (#1459) --}}
@extends('theme::layouts.1col')

@section('title', 'Request an artwork')

@section('content')
<div class="container-fluid py-4">
  <h1 class="h3 mb-3"><i class="fas fa-palette me-2"></i>{{ __('Request an artwork for placement') }}</h1>

  <p class="text-muted">{{ __('Ask to place one or more works in an office or shared space. The gallery is notified and records the decision - the conversation itself stays with people.') }}</p>

  @if(!empty($formErrors))
    <div class="alert alert-danger">
      <ul class="mb-0">
        @foreach($formErrors as $e)<li>{{ $e }}</li>@endforeach
      </ul>
    </div>
  @endif

  <form method="post" action="{{ route('artwork-request.new') }}" id="artworkRequestForm">
    @csrf

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card mb-3">
          <div class="card-header">{{ __('Works') }}</div>
          <div class="card-body">
            <label class="form-label" for="workSearch">{{ __('Find a work') }}</label>
            <input type="search" class="form-control" id="workSearch" autocomplete="off"
                   placeholder="{{ __('Type part of a title or identifier') }}" aria-describedby="workSearchHelp"
                   role="combobox" aria-expanded="false" aria-controls="workResults">
            <div class="form-text" id="workSearchHelp">{{ __('Pick a work from the list to add it. Add as many as you need.') }}</div>
            <div class="list-group mt-1" id="workResults" role="listbox"></div>

            <ul class="list-group mt-3" id="worksList">
              @foreach($works as $w)
                <li class="list-group-item d-flex justify-content-between align-items-start" data-object-id="{{ $w->id }}">
                  <input type="hidden" name="object_ids[]" value="{{ $w->id }}">
                  <div>
                    <div>{{ $w->title ?: __('(untitled)') }} @if(!$w->exists)<span class="badge bg-danger">{{ __('no such record') }}</span>@endif</div>
                    <div class="small text-muted">{{ $w->identifier ?: '#'.$w->id }}</div>
                  </div>
                  <div class="text-end">
                    <span class="availability small text-muted d-block">&nbsp;</span>
                    <button type="button" class="btn btn-link btn-sm p-0 remove-work">{{ __('Remove') }}</button>
                  </div>
                </li>
              @endforeach
            </ul>
            <p class="text-muted small mt-2 mb-0 {{ empty($works) ? '' : 'd-none' }}" id="noWorks">{{ __('No works chosen yet.') }}</p>

            <details class="mt-3">
              <summary class="small">{{ __('Add by record number instead') }}</summary>
              <label class="form-label mt-2" for="object_ids_manual">{{ __('Record number(s)') }}</label>
              <input type="text" class="form-control" id="object_ids_manual" name="object_ids_manual" value=""
                     placeholder="{{ __('e.g. 12345 12346') }}" aria-describedby="idsHelp">
              <div class="form-text" id="idsHelp">{{ __('Only needed if the search above does not work for you. Separate numbers with spaces or commas.') }}</div>
            </details>
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-header">{{ __('Placement') }}</div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-md-6"><label class="form-label" for="placement_building">{{ __('Building') }}</label>
                <input type="text" class="form-control" id="placement_building" name="placement_building" value="{{ $values['placement_building'] }}"></div>
              <div class="col-md-3"><label class="form-label" for="placement_floor">{{ __('Floor') }}</label>
                <input type="text" class="form-control" id="placement_floor" name="placement_floor" value="{{ $values['placement_floor'] }}"></div>
              <div class="col-md-3"><label class="form-label" for="placement_room">{{ __('Room') }}</label>
                <input type="text" class="form-control" id="placement_room" name="placement_room" value="{{ $values['placement_room'] }}"></div>
              <div class="col-md-6"><label class="form-label" for="placement_occupant">{{ __('Occupant') }}</label>
                <input type="text" class="form-control" id="placement_occupant" name="placement_occupant" value="{{ $values['placement_occupant'] }}"></div>
              <div class="col-md-6"><label class="form-label" for="department">{{ __('Department') }}</label>
                <input type="text" class="form-control" id="department" name="department" value="{{ $values['department'] }}"></div>
              <div class="col-12"><label class="form-label" for="placement_notes">{{ __('Placement notes') }}</label>
                <textarea class="form-control" id="placement_notes" name="placement_notes" rows="2">{{ $values['placement_notes'] }}</textarea></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card mb-3">
          <div class="card-header">{{ __('When and why') }}</div>
          <div class="card-body">
            <div class="row g-3">
              <div class="col-6"><label class="form-label" for="requested_from">{{ __('From') }}</label>
                <input type="date" class="form-control" id="requested_from" name="requested_from" value="{{ $values['requested_from'] }}"></div>
              <div class="col-6"><label class="form-label" for="requested_to">{{ __('To') }}</label>
                <input type="date" class="form-control" id="requested_to" name="requested_to" value="{{ $values['requested_to'] }}"></div>
              <div class="col-12"><label class="form-label" for="purpose">{{ __('Purpose') }}</label>
                <select class="form-select" id="purpose" name="purpose">
                  <option value="">{{ __('- choose -') }}</option>
                  @foreach($purposes as $k => $lbl)
                    <option value="{{ $k }}" @selected($values['purpose'] === (string) $k)>{{ $lbl }}</option>
                  @endforeach
                </select></div>
              <div class="col-12"><label class="form-label" for="justification">{{ __('Justification') }}</label>
                <textarea class="form-control" id="justification" name="justification" rows="4">{{ $values['justification'] }}</textarea></div>
            </div>
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-paper-plane me-1"></i> {{ __('Submit request') }}</button>
        </div>
        <p class="form-text mt-2">{{ __('Availability is shown as a warning only. A clash does not stop you asking - the gallery decides.') }}</p>
      </div>
    </div>
  </form>
</div>

<script>
// Live availability: warn as works + dates change. Progressive - the form
// submits fine without this running.
(function () {
  var form = document.getElementById('artworkRequestForm');
  if (!form) return;
  var url = @json(route('artwork-request.availability'));

  function check() {
    var from = document.getElementById('requested_from').value;
    var to = document.getElementById('requested_to').value;
    if (!from || !to) return;
    document.querySelectorAll('#worksList li[data-object-id]').forEach(function (li) {
      var id = li.getAttribute('data-object-id');
      var cell = li.querySelector('.availability');
      fetch(url + '?object_id=' + encodeURIComponent(id) + '&from=' + from + '&to=' + to,
            { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (d.free) { cell.className = 'availability small text-success'; cell.textContent = 'Free'; }
          else {
            cell.className = 'availability small text-warning';
            cell.textContent = (d.conflicts || []).map(function (c) { return c.detail; }).join('; ') || 'Clash';
          }
        }).catch(function () {});
    });
  }
  ['requested_from', 'requested_to'].forEach(function (idf) {
    var el = document.getElementById(idf);
    if (el) el.addEventListener('change', check);
  });

  // Work picker: search by title or identifier, click to add.
  var list = document.getElementById('worksList');
  var none = document.getElementById('noWorks');
  var search = document.getElementById('workSearch');
  var results = document.getElementById('workResults');
  var worksUrl = @json(route('artwork-request.works'));
  var timer = null;

  function refreshEmpty() {
    none.classList.toggle('d-none', list.children.length > 0);
  }

  function addWork(w) {
    if (list.querySelector('li[data-object-id="' + w.id + '"]')) return;
    var li = document.createElement('li');
    li.className = 'list-group-item d-flex justify-content-between align-items-start';
    li.setAttribute('data-object-id', w.id);
    var hidden = document.createElement('input');
    hidden.type = 'hidden'; hidden.name = 'object_ids[]'; hidden.value = w.id;
    var text = document.createElement('div');
    var t = document.createElement('div'); t.textContent = w.title;
    var i = document.createElement('div'); i.className = 'small text-muted'; i.textContent = w.identifier || ('#' + w.id);
    text.appendChild(t); text.appendChild(i);
    var right = document.createElement('div'); right.className = 'text-end';
    var av = document.createElement('span'); av.className = 'availability small text-muted d-block'; av.innerHTML = '&nbsp;';
    var rm = document.createElement('button'); rm.type = 'button'; rm.className = 'btn btn-link btn-sm p-0 remove-work';
    rm.textContent = @json(__('Remove'));
    right.appendChild(av); right.appendChild(rm);
    li.appendChild(hidden); li.appendChild(text); li.appendChild(right);
    list.appendChild(li);
    refreshEmpty();
    check();
  }

  list.addEventListener('click', function (e) {
    if (e.target.classList.contains('remove-work')) {
      e.target.closest('li').remove();
      refreshEmpty();
    }
  });

  function showResults(rows) {
    results.innerHTML = '';
    rows.forEach(function (w) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'list-group-item list-group-item-action'; b.setAttribute('role', 'option');
      b.textContent = w.title + (w.identifier ? ' - ' + w.identifier : '');
      b.addEventListener('click', function () {
        addWork(w); results.innerHTML = ''; search.value = ''; search.setAttribute('aria-expanded', 'false'); search.focus();
      });
      results.appendChild(b);
    });
    if (!rows.length && search.value.trim().length >= 2) {
      var p = document.createElement('div'); p.className = 'list-group-item text-muted small';
      p.textContent = @json(__('No works match that.'));
      results.appendChild(p);
    }
    search.setAttribute('aria-expanded', results.children.length ? 'true' : 'false');
  }

  search.addEventListener('input', function () {
    clearTimeout(timer);
    var q = search.value.trim();
    if (q.length < 2) { results.innerHTML = ''; return; }
    timer = setTimeout(function () {
      fetch(worksUrl + '?q=' + encodeURIComponent(q), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(showResults)
        .catch(function () {});
    }, 250);
  });
  // Enter in the search box must not submit the whole form.
  search.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });

  check();
})();
</script>
@endsection
