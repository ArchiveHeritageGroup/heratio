{{-- A guideline pack's rules, with the add or edit rule form (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', $pack->name)

@section('content')
@php $r = $rule; $alts = $r ? implode("\n", json_decode((string) $r->alternatives, true) ?: []) : ''; $ctx = $r ? implode("\n", json_decode((string) $r->exempt_contexts, true) ?: []) : ''; @endphp
<h1>{{ $pack->name }} <small class="text-muted">{{ $pack->version }}</small></h1>
@include('reparative::_nav', ['here' => $pack->name])

<p class="small">{{ __('Code') }}: <code>{{ $pack->code }}</code> - {{ __('Market') }}: {{ $pack->market ?: '-' }} - {{ __('Language') }}: {{ $pack->language ?: '-' }} - {{ __('Licence') }}: {{ $pack->license ?: '-' }}<br>
  {{ __('Authors') }}: {{ $pack->authors ?: '-' }}@if($pack->attribution)<br>{{ $pack->attribution }}@endif</p>
<p class="d-flex gap-2"><a class="btn btn-sm atom-btn-white" href="{{ route('reparative.packs.edit', $pack->id) }}">{{ __('Edit pack details') }}</a>
  <a class="btn btn-sm atom-btn-white" href="{{ route('reparative.packs.export', [$pack->id, 'json']) }}">{{ __('Export JSON') }}</a>
  <a class="btn btn-sm atom-btn-white" href="{{ route('reparative.packs.export', [$pack->id, 'csv']) }}">{{ __('Export CSV') }}</a></p>

<table class="table table-sm table-bordered align-middle small">
  <thead><tr><th scope="col">{{ __('Rule') }}</th><th scope="col">{{ __('Term') }}</th><th scope="col">{{ __('Category') }}</th><th scope="col">{{ __('Severity') }}</th><th scope="col">{{ __('Alternatives') }}</th><th scope="col">{{ __('Active') }}</th><th scope="col"></th></tr></thead>
  <tbody>
    @forelse($rules as $x)
      <tr><td><code>{{ $x->rule_key }}</code></td><td>{{ $x->term }}</td><td>{{ $categories[$x->category] ?? $x->category }}</td><td>{{ $severities[$x->severity] ?? $x->severity }}</td>
        <td>{{ implode('; ', json_decode((string) $x->alternatives, true) ?: []) }}</td><td>{{ $x->is_active ? __('Yes') : __('No') }}</td>
        <td class="text-nowrap"><a href="{{ route('reparative.rules.edit', [$pack->id, $x->id]) }}">{{ __('Edit') }}</a>
          <form method="post" action="{{ route('reparative.rules.destroy', [$pack->id, $x->id]) }}" class="d-inline">@csrf @method('DELETE')<button type="submit" class="btn btn-link btn-sm text-danger p-0 ms-1">{{ __('Remove') }}</button></form></td></tr>
    @empty
      <tr><td colspan="7" class="text-muted">{{ __('No rules yet.') }}</td></tr>
    @endforelse
  </tbody>
</table>

<h2 class="h5">{{ $r ? __('Edit rule') : __('Add a rule') }}</h2>
<form method="post" action="{{ $r ? route('reparative.rules.update', [$pack->id, $r->id]) : route('reparative.rules.store', $pack->id) }}" class="row g-2 border rounded p-3">
  @csrf @if($r) @method('PUT') @endif
  <div class="col-md-3"><label class="form-label" for="rule_key">{{ __('Rule id') }}</label><input class="form-control form-control-sm" id="rule_key" name="rule_key" value="{{ old('rule_key', $r->rule_key ?? '') }}" maxlength="150" required></div>
  <div class="col-md-3"><label class="form-label" for="term">{{ __('Term') }}</label><input class="form-control form-control-sm" id="term" name="term" value="{{ old('term', $r->term ?? '') }}" maxlength="255" required></div>
  <div class="col-md-3"><label class="form-label" for="category">{{ __('Category') }}</label>
    <select class="form-select form-select-sm" id="category" name="category">@foreach($categories as $c => $l)<option value="{{ $c }}" @selected(old('category', $r->category ?? '') === $c)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-3"><label class="form-label" for="severity">{{ __('Severity') }}</label>
    <select class="form-select form-select-sm" id="severity" name="severity">@foreach($severities as $c => $l)<option value="{{ $c }}" @selected(old('severity', $r->severity ?? 'medium') === $c)>{{ $l }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label" for="pattern">{{ __('Pattern (blank: the term as a whole word)') }}</label><input class="form-control form-control-sm" id="pattern" name="pattern" value="{{ old('pattern', $r->pattern ?? '') }}" maxlength="2000"></div>
  <div class="col-md-6 d-flex align-items-end gap-3">
    <div class="form-check"><input class="form-check-input" type="checkbox" id="is_regex" name="is_regex" value="1" @checked(old('is_regex', $r->is_regex ?? false))><label class="form-check-label" for="is_regex">{{ __('Regular expression') }}</label></div>
    <div class="form-check"><input class="form-check-input" type="checkbox" id="case_sensitive" name="case_sensitive" value="1" @checked(old('case_sensitive', $r->case_sensitive ?? false))><label class="form-check-label" for="case_sensitive">{{ __('Case sensitive') }}</label></div>
    <div class="form-check"><input class="form-check-input" type="checkbox" id="exempt_in_quotes" name="exempt_in_quotes" value="1" @checked(old('exempt_in_quotes', $r->exempt_in_quotes ?? true))><label class="form-check-label" for="exempt_in_quotes">{{ __('Not inside quotation marks') }}</label></div>
    <div class="form-check"><input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $r->is_active ?? true))><label class="form-check-label" for="is_active">{{ __('Active') }}</label></div>
  </div>
  <div class="col-md-6"><label class="form-label" for="explanation">{{ __('Explanation') }}</label><textarea class="form-control form-control-sm" id="explanation" name="explanation" rows="3" maxlength="5000">{{ old('explanation', $r->explanation ?? '') }}</textarea></div>
  <div class="col-md-6"><label class="form-label" for="alternatives">{{ __('Suggested alternatives (one per line)') }}</label><textarea class="form-control form-control-sm" id="alternatives" name="alternatives" rows="3" maxlength="5000">{{ old('alternatives', $alts) }}</textarea></div>
  <div class="col-md-6"><label class="form-label" for="citation">{{ __('Citation') }}</label><input class="form-control form-control-sm" id="citation" name="citation" value="{{ old('citation', $r->citation ?? '') }}" maxlength="2000"></div>
  <div class="col-md-6"><label class="form-label" for="exempt_contexts">{{ __('Exempt contexts (regular expressions, one per line)') }}</label><textarea class="form-control form-control-sm" id="exempt_contexts" name="exempt_contexts" rows="2" maxlength="5000">{{ old('exempt_contexts', $ctx) }}</textarea></div>
  <div class="col-12"><button type="submit" class="btn btn-sm atom-btn-white">{{ __('Save rule') }}</button> @if($r)<a href="{{ route('reparative.packs.show', $pack->id) }}" class="ms-2">{{ __('Cancel') }}</a>@endif</div>
</form>
@endsection
