@extends('theme::layouts.1col')
@section('title', $scheme->title ?: $scheme->community_name)
@section('content')
{{-- heratio#1854: one community vocabulary. Everything listed here is already filtered by its ICIP conditions for the viewer. --}}
@php $conds = $conditions; @endphp
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('taxonomy.community.index') }}">{{ __('Community vocabularies') }}</a></li>
    <li class="breadcrumb-item active">{{ $scheme->title ?: $scheme->community_name }}</li>
  </ol></nav>
  <h1 class="h3">{{ $scheme->title ?: $scheme->community_name }}</h1>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <table class="table table-bordered table-sm">
    <tr><th style="width:12rem">{{ __('Community') }}</th><td>{{ $scheme->community_name }}</td></tr>
    @if($scheme->contact_name)<tr><th>{{ __('Contact') }}</th><td>{{ $scheme->contact_name }}@if($scheme->contact_email) - <a href="mailto:{{ $scheme->contact_email }}">{{ $scheme->contact_email }}</a>@endif</td></tr>@endif
    @if($scheme->languages)<tr><th>{{ __('Languages') }}</th><td>{{ $scheme->languages }}</td></tr>@endif
    @if($scheme->description)<tr><th>{{ __('Description and rules of use') }}</th><td>{!! nl2br(e($scheme->description)) !!}</td></tr>@endif
    <tr><th>{{ __('Export') }}</th><td>
      <a href="{{ route('term.export.skos.turtle', ['taxonomy' => $scheme->taxonomy_id]) }}">{{ __('SKOS (Turtle)') }}</a> |
      <a href="{{ route('term.export.skos', ['taxonomy' => $scheme->taxonomy_id]) }}">{{ __('SKOS (RDF/XML)') }}</a> |
      <a href="{{ route('taxonomy.community.api', $scheme->id) }}">{{ __('JSON') }}</a>
    </td></tr>
  </table>

  <h2 class="h5 mt-4">{{ __('Terms') }}</h2>
  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Term') }}</th><th>{{ __('Labels') }}</th><th>{{ __('Notes') }}</th><th>{{ __('Mapped to') }}</th></tr></thead>
    <tbody>
    @forelse($concepts as $c)
      <tr>
        <td>@if($c->slug)<a href="{{ route('term.show', $c->slug) }}">{{ $c->name }}</a>@else{{ $c->name }}@endif
          @if($canDecide)@include('ahg-term-taxonomy::partials.community-conditions', ['key' => 'term:'.$c->id])@endif</td>
        <td>@foreach($c->labels as $l)<div>{{ $l->label }}@if($l->language) <span class="badge bg-secondary">{{ $l->language }}</span>@endif <span class="text-muted small">{{ $opts['label_type'][$l->label_type] ?? $l->label_type }}</span>
          @if($canDecide)@include('ahg-term-taxonomy::partials.community-conditions', ['key' => 'label:'.$l->id])@endif</div>@endforeach</td>
        <td>@foreach($c->notes as $n)<div class="small">{{ $n->content }}@if($n->language) <span class="badge bg-secondary">{{ $n->language }}</span>@endif
          @if($canDecide)@include('ahg-term-taxonomy::partials.community-conditions', ['key' => 'note:'.$n->id])@endif</div>@endforeach</td>
        <td>@foreach($c->mappings as $m)<div><strong>{{ $opts['relation'][$m->relation] ?? $m->relation }}</strong>
          @if($m->term->slug)<a href="{{ route('term.show', $m->term->slug) }}">{{ $m->term->name }}</a>@else{{ $m->term->name }}@endif <span class="text-muted small">({{ $m->term->taxonomy }})</span>
          @if($canDecide)<form method="post" action="{{ route('taxonomy.community.mappings.remove', [$scheme->id, $m->id]) }}" class="d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-link p-0">{{ __('Remove') }}</button></form>@endif</div>@endforeach</td>
      </tr>
    @empty
      <tr><td colspan="4" class="text-muted">{{ __('No terms yet.') }}</td></tr>
    @endforelse
    </tbody>
  </table>

  @if($canPropose)
    <h2 class="h5 mt-4">{{ $canDecide ? __('Add') : __('Propose') }}</h2>
    @unless($canDecide)<p class="text-muted small">{{ __('What you propose is seen only by you and the reviewers until a custodian or archivist approves it.') }}</p>@endunless
    @php $termOpts = collect($concepts)->pluck('name', 'id')->all(); @endphp
    <div class="row g-3">
      <form method="post" action="{{ route('taxonomy.community.propose', $scheme->id) }}" class="col-md-6 border rounded p-2">
        @csrf <input type="hidden" name="kind" value="term">
        <h3 class="h6">{{ __('Term') }}</h3>
        <label class="form-label" for="pt-name">{{ __('Name') }}</label><input id="pt-name" name="name" class="form-control mb-1" required>
        <label class="form-label" for="pt-lang">{{ __('Language') }}</label><input id="pt-lang" name="language" class="form-control mb-1">
        <label class="form-label" for="pt-parent">{{ __('Broader term') }}</label><select id="pt-parent" name="parent_id" class="form-select mb-1"><option value="">-</option>@foreach($termOpts as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
        <label class="form-label" for="pt-note">{{ __('Scope note') }}</label><textarea id="pt-note" name="scope_note" class="form-control mb-2" rows="2"></textarea>
        <button class="btn btn-sm atom-btn-white">{{ $canDecide ? __('Add') : __('Propose') }}</button>
      </form>
      <form method="post" action="{{ route('taxonomy.community.propose', $scheme->id) }}" class="col-md-6 border rounded p-2">
        @csrf <input type="hidden" name="kind" value="label">
        <h3 class="h6">{{ __('Label') }}</h3>
        <label class="form-label" for="pl-term">{{ __('Term') }}</label><select id="pl-term" name="term_id" class="form-select mb-1" required>@foreach($termOpts as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
        <label class="form-label" for="pl-label">{{ __('Label') }}</label><input id="pl-label" name="label" class="form-control mb-1" required>
        <label class="form-label" for="pl-lang">{{ __('Language') }}</label><input id="pl-lang" name="language" class="form-control mb-1">
        <label class="form-label" for="pl-type">{{ __('Type') }}</label><select id="pl-type" name="label_type" class="form-select mb-2">@foreach($opts['label_type'] as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select>
        <button class="btn btn-sm atom-btn-white">{{ $canDecide ? __('Add') : __('Propose') }}</button>
      </form>
      <form method="post" action="{{ route('taxonomy.community.propose', $scheme->id) }}" class="col-md-6 border rounded p-2">
        @csrf <input type="hidden" name="kind" value="note">
        <h3 class="h6">{{ __('Note') }}</h3>
        <label class="form-label" for="pn-term">{{ __('Term') }}</label><select id="pn-term" name="term_id" class="form-select mb-1" required>@foreach($termOpts as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
        <label class="form-label" for="pn-type">{{ __('Type') }}</label><select id="pn-type" name="note_type" class="form-select mb-1">@foreach($opts['note_type'] as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select>
        <label class="form-label" for="pn-lang">{{ __('Language') }}</label><input id="pn-lang" name="language" class="form-control mb-1">
        <label class="form-label" for="pn-content">{{ __('Note') }}</label><textarea id="pn-content" name="content" class="form-control mb-2" rows="2" required></textarea>
        <button class="btn btn-sm atom-btn-white">{{ $canDecide ? __('Add') : __('Propose') }}</button>
      </form>
      <form method="post" action="{{ route('taxonomy.community.propose', $scheme->id) }}" class="col-md-6 border rounded p-2" data-cv-mapping>
        @csrf <input type="hidden" name="kind" value="mapping">
        <h3 class="h6">{{ __('Mapping to a standard heading or another vocabulary') }}</h3>
        <label class="form-label" for="pm-term">{{ __('Community term') }}</label><select id="pm-term" name="source_term_id" class="form-select mb-1" required>@foreach($termOpts as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
        <label class="form-label" for="pm-rel">{{ __('Relation') }}</label><select id="pm-rel" name="relation" class="form-select mb-1">@foreach($opts['relation'] as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select>
        <label class="form-label" for="pm-find">{{ __('Find the heading') }}</label><input id="pm-find" class="form-control mb-1" data-cv-find autocomplete="off">
        <label class="form-label" for="pm-target">{{ __('Heading') }}</label><select id="pm-target" name="target_term_id" class="form-select mb-2" required data-cv-target></select>
        <button class="btn btn-sm atom-btn-white">{{ $canDecide ? __('Add') : __('Propose') }}</button>
      </form>
    </div>
    <script>
      (function () {
        var f = document.querySelector('[data-cv-mapping]'); if (!f) return;
        var find = f.querySelector('[data-cv-find]'), target = f.querySelector('[data-cv-target]'), t;
        find.addEventListener('input', function () {
          clearTimeout(t);
          t = setTimeout(function () {
            fetch(@json(route('taxonomy.community.suggest')) + '?q=' + encodeURIComponent(find.value), {headers: {'Accept': 'application/json'}})
              .then(function (r) { return r.json(); }).then(function (d) {
                target.innerHTML = '';
                (d.standard || []).forEach(function (s) { target.add(new Option(s.name, s.id)); });
                (d.community || []).forEach(function (s) { target.add(new Option(s.name + ' (' + s.community_name + ')', s.id)); });
              });
          }, 250);
        });
      })();
    </script>
  @endif

  @if(!empty($pending))
    <h2 class="h5 mt-4">{{ __('Waiting for review') }}</h2>
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('Kind') }}</th><th>{{ __('Proposal') }}</th><th>{{ __('Proposed by') }}</th><th>{{ __('When') }}</th>@if($canDecide)<th>{{ __('Decision') }}</th>@endif</tr></thead>
      <tbody>
      @foreach($pending as $p)
        <tr><td>{{ $opts['kind'][$p->kind] ?? $p->kind }}</td>
          <td class="small">@foreach($p->data as $k => $v)<div><span class="text-muted">{{ $k }}:</span> {{ is_scalar($v) ? $v : json_encode($v) }}</div>@endforeach</td>
          <td>{{ $p->proposer }}</td><td>{{ $p->proposed_at }}</td>
          @if($canDecide)<td>
            <form method="post" action="{{ route('taxonomy.community.decide', $p->id) }}" class="d-flex gap-1 flex-wrap">@csrf
              <input name="decision_note" class="form-control form-control-sm" placeholder="{{ __('Note (optional)') }}" aria-label="{{ __('Decision note') }}">
              <button name="decision" value="approve" class="btn btn-sm atom-btn-white">{{ __('Approve') }}</button>
              <button name="decision" value="reject" class="btn btn-sm atom-btn-outline-danger">{{ __('Reject') }}</button>
            </form></td>@endif
        </tr>
      @endforeach
      </tbody>
    </table>
  @endif

  @if($canDecide)
    <h2 class="h5 mt-4">{{ __('ICIP conditions') }}</h2>
    <p class="text-muted small">{{ __('A term, label or note under a condition is shown only to administrators, editors, members of this vocabulary and stewards of the named ICIP community, in pages, the API and the SKOS export. Records indexed with the term stay visible.') }}</p>
    <form method="post" action="{{ route('taxonomy.community.conditions.add', $scheme->id) }}" class="row g-2 mb-3">
      @csrf
      <div class="col-md-4"><label class="form-label" for="cc-target">{{ __('Applies to') }}</label>
        <select id="cc-target" class="form-select" required onchange="var v=this.value.split(':');this.form.target_type.value=v[0];this.form.target_id.value=v[1];">
          <option value="">-</option>
          @foreach($concepts as $c)
            <option value="term:{{ $c->id }}">{{ __('Term') }}: {{ $c->name }}</option>
            @foreach($c->labels as $l)<option value="label:{{ $l->id }}">{{ __('Label') }}: {{ $l->label }}</option>@endforeach
            @foreach($c->notes as $n)<option value="note:{{ $n->id }}">{{ __('Note') }}: {{ \Illuminate\Support\Str::limit($n->content, 40) }}</option>@endforeach
          @endforeach
        </select>
        <input type="hidden" name="target_type"><input type="hidden" name="target_id"></div>
      <div class="col-md-3"><label class="form-label" for="cc-cond">{{ __('Condition') }}</label><select id="cc-cond" name="access_condition" class="form-select">@foreach($opts['condition'] as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></div>
      <div class="col-md-3"><label class="form-label" for="cc-comm">{{ __('ICIP community') }}</label><select id="cc-comm" name="icip_community_id" class="form-select"><option value="">-</option>@foreach($communities as $cid => $cname)<option value="{{ $cid }}" @selected($cid == $scheme->icip_community_id)>{{ $cname }}</option>@endforeach</select></div>
      <div class="col-md-2"><label class="form-label" for="cc-from">{{ __('From') }}</label><input id="cc-from" type="date" name="start_date" class="form-control"></div>
      <div class="col-md-2"><label class="form-label" for="cc-to">{{ __('To') }}</label><input id="cc-to" type="date" name="end_date" class="form-control"></div>
      <div class="col-md-8"><label class="form-label" for="cc-note">{{ __('Note') }}</label><input id="cc-note" name="note" class="form-control"></div>
      <div class="col-md-2 d-flex align-items-end"><button class="btn atom-btn-white w-100">{{ __('Add condition') }}</button></div>
    </form>

    <h2 class="h5 mt-4">{{ __('Members') }}</h2>
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('User') }}</th><th>{{ __('Role') }}</th></tr></thead>
      <tbody>@forelse($members as $m)<tr><td>{{ $m->username }}</td><td>{{ $opts['role'][$m->role] ?? $m->role }}</td></tr>@empty<tr><td colspan="2" class="text-muted">{{ __('No members yet.') }}</td></tr>@endforelse</tbody>
    </table>
    <form method="post" action="{{ route('taxonomy.community.members', $scheme->id) }}" class="row g-2 mb-3">
      @csrf
      <div class="col-md-5"><label class="form-label" for="cm-user">{{ __('User name') }}</label><input id="cm-user" name="username" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label" for="cm-role">{{ __('Role') }}</label><select id="cm-role" name="role" class="form-select">@foreach($opts['role'] as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach</select></div>
      <div class="col-md-3 d-flex align-items-end"><button class="btn atom-btn-white w-100">{{ __('Save member') }}</button></div>
    </form>

    @if(!empty($decided))
      <h2 class="h5 mt-4">{{ __('Decisions') }}</h2>
      <table class="table table-bordered table-sm">
        <thead><tr><th>{{ __('Kind') }}</th><th>{{ __('Proposal') }}</th><th>{{ __('Proposed by') }}</th><th>{{ __('Decision') }}</th><th>{{ __('Decided by') }}</th><th>{{ __('When') }}</th><th>{{ __('Note') }}</th></tr></thead>
        <tbody>
        @foreach($decided as $p)
          <tr><td>{{ $opts['kind'][$p->kind] ?? $p->kind }}</td><td class="small">{{ $p->data['name'] ?? $p->data['label'] ?? \Illuminate\Support\Str::limit($p->data['content'] ?? ($p->data['relation'] ?? ''), 60) }}</td>
            <td>{{ $p->proposer }}</td><td>{{ $opts['status'][$p->status] ?? $p->status }}</td><td>{{ $p->decider }}</td><td>{{ $p->decided_at }}</td><td>{{ $p->decision_note }}</td></tr>
        @endforeach
        </tbody>
      </table>
    @endif
  @endif
</div>
@endsection
