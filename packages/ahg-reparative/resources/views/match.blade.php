{{-- Review one reparative match (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Review a match'))

@section('content')
@php
  $blurSeverities = \AhgReparative\Services\ReviewService::blurSeverities();
  $from = max(0, $m->start_offset - 400);
  $before = $fresh ? mb_strcut($text, $from, $m->start_offset - $from, 'UTF-8') : '';
  $after = $fresh ? mb_strcut($text, $m->end_offset, 400, 'UTF-8') : '';
@endphp
@include('reparative::_blur')
<h1>{{ __('Review a match') }}</h1>
@include('reparative::_nav', ['here' => __('Review a match')])

<div class="row g-4">
  <div class="col-lg-7">
    <h2 class="h5">{{ $types[$m->entity_type] ?? $m->entity_type }}:
      @if($record['url'])<a href="{{ $record['url'] }}">{{ $record['title'] }}</a>@else{{ $record['title'] }}@endif</h2>
    <p class="mb-1"><strong>{{ __('Field') }}:</strong> {{ \AhgReparative\Services\FieldCatalogue::fieldLabel($m->entity_type, $m->field_name) }}
      @if($m->culture)<span class="badge bg-light text-dark">{{ $m->culture }}</span>@endif
      <strong class="ms-2">{{ __('Status') }}:</strong> {{ __(\AhgReparative\Controllers\ReviewController::STATUSES[$m->status] ?? $m->status) }}</p>

    @if($fresh)
      @php $__more = $m->end_offset + 400 < strlen($text); @endphp
      <div class="border rounded p-3 bg-light mb-3" style="white-space:pre-wrap">{{ $from > 0 ? '... ' : '' }}{{ $before }} @include('reparative::_term', ['text' => $m->matched_text, 'severity' => $m->severity]) {{ $after }}{{ $__more ? ' ...' : '' }}</div>
    @else
      <div class="alert alert-warning">{{ __('The text has changed since it was scanned. Scan the record again before revising it.') }}</div>
    @endif

    <h3 class="h6">{{ __('Why it was flagged') }}</h3>
    <p class="mb-1">{{ $m->explanation ?: __('No explanation given in the guideline.') }}</p>
    <p class="small text-muted mb-1">{{ __('Category') }}: {{ $categories[$m->category] ?? $m->category }} - {{ __('Severity') }}: {{ $severities[$m->severity] ?? $m->severity }}
      - {{ __('Guideline') }}: {{ $m->pack_name }} {{ $m->pack_version }} / <code>{{ $m->rule_key }}</code></p>
    @if($m->citation)<p class="small text-muted">{{ __('Source') }}: {{ $m->citation }}</p>@endif
    @if($alternatives)
      <p class="mb-3"><strong>{{ __('Suggested alternatives') }}:</strong> {{ implode('; ', $alternatives) }}</p>
    @endif

    @if($suggestion)
      <div class="alert alert-info">
        <strong>{{ $suggestion['kind'] === 'note' ? __('AI suggested note') : __('AI suggested revision') }}</strong>
        <span class="small">({{ $m->ai_model }}, {{ $m->ai_suggested_at }})</span>
        <div class="small mb-1">{{ __('This is an AI-generated suggestion. Verify it against the source before using it.') }}</div>
        <div style="white-space:pre-wrap">{{ $suggestion['text'] }}</div>
      </div>
    @endif

    @if(in_array($m->status, ['open', 'deferred'], true))
    <form method="post" action="{{ route('reparative.decide', $m->id) }}" class="border rounded p-3">
      @csrf
      <div class="mb-3">
        <label class="form-label" for="revised_text">{{ __('Revised text (for accept or edit)') }}</label>
        <textarea class="form-control" id="revised_text" name="revised_text" rows="8" @disabled(! $fresh)>{{ old('revised_text', $proposal) }}</textarea>
        <div class="form-text">{{ __('The proposal replaces the words with the first suggested alternative. Change it as needed; the earlier text is kept in the record history.') }}</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="reason">{{ __('Reason') }}</label>
        <textarea class="form-control" id="reason" name="reason" rows="2" maxlength="2000">{{ old('reason') }}</textarea>
        <div class="form-text">{{ __('Required for "keep as is", for example: a quoted historical title.') }}</div>
      </div>
      <details class="mb-3" @if(old('note') || ($suggestion['kind'] ?? '') === 'note') open @endif>
        <summary>{{ __('Add a content note') }}</summary>
        <div class="row g-2 mt-1">
          <div class="col-md-4"><label class="form-label" for="note_type">{{ __('Note type') }}</label>
            <select class="form-select" id="note_type" name="note_type">@foreach($noteTypes as $c => $l)<option value="{{ $c }}" @selected(old('note_type') === $c)>{{ $l }}</option>@endforeach</select></div>
          <div class="col-md-8 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" id="note_public" name="note_public" value="1" @checked(old('note_public', true))><label class="form-check-label" for="note_public">{{ __('Show on the public record page') }}</label></div></div>
          <div class="col-12"><label class="form-label" for="note">{{ __('Note') }}</label>
            <textarea class="form-control" id="note" name="note" rows="3" maxlength="5000">{{ old('note', ($suggestion['kind'] ?? '') === 'note' ? $suggestion['text'] : '') }}</textarea></div>
        </div>
      </details>
      @if($suggestion)
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="ai_used" name="ai_used" value="1" @checked(old('ai_used', true))>
          <label class="form-check-label" for="ai_used">{{ __('I used the AI suggestion (recorded under the AI oversight policy)') }}</label></div>
      @endif
      <div class="d-flex flex-wrap gap-2">
        <button type="submit" name="outcome" value="accept" class="btn atom-btn-white" @disabled(! $fresh)>{{ $outcomes['accept'] ?? __('Accept revision') }}</button>
        <button type="submit" name="outcome" value="edit" class="btn atom-btn-white" @disabled(! $fresh)>{{ $outcomes['edit'] ?? __('Save my edited revision') }}</button>
        <button type="submit" name="outcome" value="keep" class="btn atom-btn-white">{{ $outcomes['keep'] ?? __('Keep as is') }}</button>
        <button type="submit" name="outcome" value="defer" class="btn atom-btn-white">{{ $outcomes['defer'] ?? __('Defer') }}</button>
      </div>
    </form>

    @if($aiEnabled)
      <form method="post" action="{{ route('reparative.suggest', $m->id) }}" class="mt-3 d-flex gap-2 align-items-center">
        @csrf
        @if($aiBlocked)
          <span class="small text-muted">{{ $aiBlocked }}</span>
        @else
          <span class="small">{{ __('Ask the AI gateway for:') }}</span>
          <button type="submit" name="kind" value="revision" class="btn btn-sm atom-btn-white">{{ __('A suggested revision') }}</button>
          <button type="submit" name="kind" value="note" class="btn btn-sm atom-btn-white">{{ __('A suggested note') }}</button>
        @endif
      </form>
    @endif
    @endif
  </div>

  <div class="col-lg-5">
    <h2 class="h5">{{ __('Decisions on this record') }}</h2>
    @include('reparative::_history-table', ['history' => $history, 'type' => $m->entity_type])
    <p><a href="{{ route('reparative.history', [$m->entity_type, $m->entity_id]) }}">{{ __('Full history, notes and exports') }}</a></p>
    <h2 class="h5">{{ __('Content notes') }}</h2>
    @forelse($notes as $n)
      <div class="border rounded p-2 mb-2 small"><strong>{{ $noteTypes[$n->note_type] ?? $n->note_type }}</strong> @if(! $n->is_public)<span class="badge bg-secondary">{{ __('Staff only') }}</span>@endif<br>{{ $n->note }}</div>
    @empty
      <p class="small text-muted">{{ __('None yet.') }}</p>
    @endforelse
  </div>
</div>
@endsection
