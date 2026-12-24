@extends('theme::layouts.1col')
@section('title', __('Classifier proposals').' - '.$crawl->name)

@section('content')
<h1>{{ __('Classifier proposals') }}</h1>
@include('ahg-scan::admin.drive._nav')

<p>{{ __('The classifier proposes a document type, a file plan entry, a retention class and an access level for each file. Records-management classification rules are tried first; the files no rule decides go to the language model through the AI gateway, one question per file. Nothing is ingested until a person accepts a proposal.') }}</p>
@unless($hasFileplan)
  <div class="alert alert-info">{{ __('No file plan is set up in records management, so only the document type and access level are proposed. Import or build the file plan first to get file plan entries and retention classes as well.') }}</div>
@endunless

<div class="card mb-3"><div class="card-body">
  <p class="mb-2">
    {{ trans_choice(':count open file has no proposal yet.|:count open files have no proposal yet.', $remaining) }}
    {{ __('Each run classifies up to :n files, and runs only between :w.', ['n' => $maxFiles, 'w' => $window]) }}
  </p>
  <form method="post" action="{{ route('scan.drive.classify', $crawl->id) }}" class="d-inline">@csrf
    <button class="btn btn-primary" @disabled(! $inWindow || $remaining === 0)><i class="fas fa-robot me-1"></i>{{ __('Run the classifier') }}</button>
  </form>
  @unless($inWindow)<span class="ms-2 text-muted">{{ __('Outside the hours the AI servers are on.') }}</span>@endunless
  <details class="mt-3"><summary>{{ __('Classifier settings') }}</summary>
    <form method="post" action="{{ route('scan.drive.classify.settings') }}" class="row g-2 mt-1">@csrf
      <div class="col-md-3"><label class="form-label" for="cs-max">{{ __('Files per run') }}</label>
        <input class="form-control" id="cs-max" name="max_files" type="number" min="1" max="5000" value="{{ $maxFiles }}" required></div>
      <div class="col-md-3"><label class="form-label" for="cs-hours">{{ __('Hours (from-to)') }}</label>
        <input class="form-control" id="cs-hours" name="hours" value="{{ \AhgCore\Services\AhgSettingsService::get('drive_classify_hours', '06:00-18:00') }}" required></div>
      <div class="col-md-4"><label class="form-label" for="cs-tz">{{ __('Time zone') }}</label>
        <input class="form-control" id="cs-tz" name="timezone" value="{{ \AhgCore\Services\AhgSettingsService::get('drive_classify_timezone', 'Africa/Johannesburg') }}" required></div>
      <div class="col-md-2 align-self-end"><button class="btn btn-outline-secondary w-100">{{ __('Save') }}</button></div>
    </form>
  </details>
</div></div>

<div class="row g-3 mb-3">
  <div class="col-lg-6">
    <form method="get" class="row g-2 align-items-end">
      <div class="col-5"><label class="form-label" for="f-min">{{ __('Confidence at least') }}</label>
        <input class="form-control" id="f-min" name="min" type="number" step="0.05" min="0" max="1" value="{{ $min }}"></div>
      <div class="col-5"><label class="form-label" for="f-status">{{ __('How it was decided') }}</label>
        <select class="form-select" id="f-status" name="status"><option value="">{{ __('Any') }}</option>
          @foreach($statuses as $code => $label)<option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>@endforeach
        </select></div>
      <div class="col-2"><button class="btn btn-outline-secondary w-100">{{ __('Filter') }}</button></div>
    </form>
  </div>
  <div class="col-lg-6">
    <form method="post" action="{{ route('scan.drive.proposals.accept', $crawl->id) }}" class="row g-2 align-items-end">@csrf
      <div class="col-4"><label class="form-label" for="a-min">{{ __('Accept at or above') }}</label>
        <input class="form-control" id="a-min" name="min" type="number" step="0.05" min="0" max="1" value="1" required></div>
      <div class="col-5"><label class="form-label" for="a-type">{{ __('Document type') }}</label>
        <select class="form-select" id="a-type" name="record_type"><option value="">{{ __('Any') }}</option>
          @foreach($types as $code => $label)<option value="{{ $code }}">{{ $label }}</option>@endforeach
        </select></div>
      <div class="col-3"><button class="btn btn-success w-100">{{ __('Accept') }}</button></div>
    </form>
    <p class="form-text">{{ __('Accepts pending proposals only. Accepted files still need a destination before they can be ingested.') }}
      {{ __('Rule decisions have confidence 1. The language model rates its own answers and is not calibrated: in testing it gave 0.9 to wrong answers as well as right ones, so check a sample of its proposals before accepting them in bulk.') }}</p>
  </div>
</div>

<table class="table table-sm">
  <thead><tr>
    <th>{{ __('File') }}</th><th>{{ __('Document type') }}</th><th>{{ __('File plan') }}</th><th>{{ __('Retention') }}</th>
    <th>{{ __('Access') }}</th><th class="text-end">{{ __('Confidence') }}</th><th>{{ __('Reason') }}</th><th>{{ __('Decision') }}</th>
  </tr></thead>
  <tbody>
  @forelse($proposals as $p)
    <tr>
      <td class="font-monospace small">{{ $p->path }}</td>
      <td>{{ $p->proposed_record_type ? ($types[$p->proposed_record_type] ?? $p->proposed_record_type) : '-' }}</td>
      <td>{{ $p->fileplan_code ? $p->fileplan_code.' '.$p->fileplan_title : '-' }}</td>
      <td>{{ $p->class_ref ? $p->class_ref.' '.$p->class_title : '-' }}</td>
      <td>{{ $p->proposed_access ? ($access[$p->proposed_access] ?? $p->proposed_access) : '-' }}</td>
      <td class="text-end">{{ $p->proposed_confidence !== null ? number_format((float) $p->proposed_confidence, 2) : '-' }}</td>
      <td class="small">{{ $statuses[$p->classify_status] ?? $p->classify_status }}: {{ $p->proposal_reason }}</td>
      <td>{{ $decisions[$p->decision] ?? $p->decision }}</td>
    </tr>
  @empty
    <tr><td colspan="8" class="text-muted">{{ __('No proposals yet.') }}</td></tr>
  @endforelse
  </tbody>
</table>
{{ $proposals->links() }}
@endsection
