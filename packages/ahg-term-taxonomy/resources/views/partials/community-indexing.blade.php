{{--
  heratio#1854: index a description with community and standard terms side by side.
  Include on the description edit form: @include('ahg-term-taxonomy::partials.community-indexing', ['objectId' => $io->id])
  Self-contained: it saves through its own JSON route, so it adds no fields to the host form.
--}}
@if(!empty($objectId) && \AhgTermTaxonomy\Services\CommunityVocabService::installed())
@php $cvTerms = (new \AhgTermTaxonomy\Services\CommunityVocabService())->recordTerms((int) $objectId, auth()->id()); @endphp
<fieldset class="border rounded p-2 mb-3" data-cv-index="{{ route('taxonomy.community.attach', (int) $objectId) }}">
  <legend class="h6 float-none w-auto px-1">{{ __('Community and standard subject terms') }}</legend>
  <div class="mb-2" data-cv-current>
    @forelse($cvTerms as $t)
      <span class="badge bg-secondary me-1">{{ $t->name }} ({{ $t->community_name }}) <button type="button" class="btn btn-sm btn-link text-white p-0" data-cv-detach="{{ $t->id }}" aria-label="{{ __('Remove') }}">x</button></span>
    @empty
      <span class="text-muted small">{{ __('No community terms on this description.') }}</span>
    @endforelse
  </div>
  <label class="form-label" for="cv-index-q">{{ __('Find a term') }}</label>
  <input id="cv-index-q" class="form-control" autocomplete="off" data-cv-q>
  <div class="row mt-2">
    <div class="col-md-6"><div class="small text-muted">{{ __('Standard headings (add these in the subject access points field)') }}</div><ul class="list-unstyled mb-0" data-cv-standard></ul></div>
    <div class="col-md-6"><div class="small text-muted">{{ __('Community terms') }}</div><ul class="list-unstyled mb-0" data-cv-community></ul></div>
  </div>
</fieldset>
<script>
(function () {
  var box = document.querySelector('[data-cv-index]'); if (!box || box.dataset.ready) return; box.dataset.ready = 1;
  var token = document.querySelector('meta[name="csrf-token"]'), q = box.querySelector('[data-cv-q]'), t;
  function post(termId, detach) {
    var body = new FormData(); body.append('term_id', termId); if (detach) body.append('detach', 1);
    return fetch(box.dataset.cvIndex, {method: 'POST', body: body, headers: {'Accept': 'application/json', 'X-CSRF-TOKEN': token ? token.content : ''}})
      .then(function (r) { return r.json(); }).then(function (d) {
        var cur = box.querySelector('[data-cv-current]'); cur.textContent = '';
        (d.terms || []).forEach(function (x) {
          var s = document.createElement('span'); s.className = 'badge bg-secondary me-1'; s.textContent = x.name + ' (' + x.community_name + ') ';
          var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-link text-white p-0'; b.textContent = 'x'; b.dataset.cvDetach = x.id; s.appendChild(b); cur.appendChild(s);
        });
      });
  }
  function item(list, label, id, note) {
    var li = document.createElement('li'), b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn-sm btn-link p-0 text-start'; b.textContent = label; b.onclick = function () { post(id); };
    li.appendChild(b); if (note) { var s = document.createElement('div'); s.className = 'small text-muted'; s.textContent = note; li.appendChild(s); } list.appendChild(li);
  }
  box.addEventListener('click', function (e) { if (e.target.dataset.cvDetach) post(e.target.dataset.cvDetach, true); });
  q.addEventListener('input', function () {
    clearTimeout(t);
    t = setTimeout(function () {
      fetch(@json(route('taxonomy.community.suggest')) + '?q=' + encodeURIComponent(q.value), {headers: {'Accept': 'application/json'}})
        .then(function (r) { return r.json(); }).then(function (d) {
          var st = box.querySelector('[data-cv-standard]'), cm = box.querySelector('[data-cv-community]'); st.textContent = ''; cm.textContent = '';
          (d.standard || []).forEach(function (x) { var li = document.createElement('li'); li.textContent = x.name; st.appendChild(li); });
          (d.community || []).forEach(function (x) { item(cm, x.name + ' (' + x.community_name + ')', x.id, (x.labels || []).concat(x.mapped || []).join('; ')); });
        });
    }, 250);
  });
})();
</script>
@endif
