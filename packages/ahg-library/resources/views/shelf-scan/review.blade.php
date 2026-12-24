@extends('theme::layouts.1col')
@section('title', __('Shelf Scan Review').' #'.$job->id)
@section('content')
<div class="container-fluid py-4">
  <div class="d-flex align-items-center mb-3">
    <a href="{{ route('library.shelf-scan.show', $job->id) }}" class="btn btn-outline-secondary btn-sm me-3" title="{{ __('Back to the shelf scan') }}"><i class="fas fa-arrow-left"></i></a>
    <h1 class="mb-0"><i class="fas fa-list-check me-2"></i>{{ __('Review') }}: {{ $job->name }}</h1>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  <p class="text-muted small">{{ __('Each row shows what is printed on the spine beside the identification of the work. Confirm a row from the title page of the book in hand; the draft stays unpublished until it is published in the usual way.') }}</p>

  <ul class="nav nav-pills mb-3">
    @foreach(['pending' => __('Pending'), 'to_check' => __('To check'), 'confirmed' => __('Confirmed'), 'rejected' => __('Rejected'), 'all' => __('All')] as $f => $label)
      <li class="nav-item"><a class="nav-link {{ $filter === $f ? 'active' : '' }}" href="{{ route('library.shelf-scan.review', [$job->id, 'filter' => $f]) }}">{{ $label }}</a></li>
    @endforeach
  </ul>

  @forelse($spines as $s)
    <div class="card mb-3" id="spine-{{ $s->id }}">
      <div class="card-header d-flex justify-content-between align-items-center">
        <strong>{{ __('Shelf :shelf, position :position', ['shelf' => $s->shelf, 'position' => $s->position]) }}</strong>
        <span>
          @if($s->to_check)<span class="badge bg-warning text-dark" title="{{ $s->to_check_reason }}">{{ __('To check') }}</span>@endif
          <span class="badge bg-secondary">{{ $reviewStatus[$s->status] ?? $s->status }}</span>
          @if($s->existing_match)<span class="badge bg-info text-dark">{{ __('Already catalogued') }}</span>@endif
          @if($s->draft_slug)<a href="{{ route('library.show', $s->draft_slug) }}" class="ms-2 small">{{ $s->existing_match ? __('Record') : __('Draft') }}</a>@endif
        </span>
      </div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-md-1 text-center">
            @if($s->crop_path)
              <a href="{{ route('library.shelf-scan.spine-crop', $s->id) }}" target="_blank" rel="noopener"><img src="{{ route('library.shelf-scan.spine-crop', $s->id) }}" alt="{{ __('Spine photo, shelf :shelf position :position', ['shelf' => $s->shelf, 'position' => $s->position]) }}" class="img-fluid border" style="max-height:320px" loading="lazy"></a>
            @else
              <span class="text-muted small">{{ __('No crop') }}</span>
            @endif
          </div>
          <div class="col-md-4">
            <h6>{{ __('As read from the spine') }}</h6>
            <dl class="row small mb-0">
              <dt class="col-4">{{ __('Title') }}</dt><dd class="col-8">{{ $s->read_title ?: '-' }}</dd>
              <dt class="col-4">{{ __('Author') }}</dt><dd class="col-8">{{ $s->read_author ?: '-' }}</dd>
              <dt class="col-4">{{ __('Imprint') }}</dt><dd class="col-8">{{ $s->read_imprint ?: '-' }}</dd>
              <dt class="col-4">{{ __('Other marks') }}</dt><dd class="col-8">{{ $s->read_other ?: '-' }}</dd>
              <dt class="col-4">{{ __('Photo') }}</dt><dd class="col-8">{{ $s->photo }}</dd>
              <dt class="col-4">{{ __('Open Library') }}</dt>
              <dd class="col-8">@if($s->ol_key)<a href="https://openlibrary.org{{ $s->ol_key }}" target="_blank" rel="noopener">{{ $s->ol_key }}</a> ({{ __('score :score', ['score' => $s->match_score]) }}@if($s->ol_first_year), {{ __('first year :year, for comparison only', ['year' => $s->ol_first_year]) }}@endif)@else - @endif</dd>
              @if($s->to_check_reason)<dt class="col-4">{{ __('To check') }}</dt><dd class="col-8">{{ $s->to_check_reason }}</dd>@endif
              @foreach((array) json_decode((string) $s->differences, true) as $field => $d)
                <dt class="col-4">{{ __('Differs: :field', ['field' => $field]) }}</dt>
                <dd class="col-8">{{ __('Record') }}: {{ $d['record'] ?? '' }}<br>{{ __('Scan') }}: {{ $d['scan'] ?? '' }}</dd>
              @endforeach
            </dl>
          </div>
          <div class="col-md-7">
            <h6>{{ __('Identified') }}</h6>
            <form method="POST" action="{{ route('library.shelf-scan.spine-update', $s->id) }}">
              @csrf
              <div class="row g-2">
                <div class="col-12"><label class="form-label small mb-0" for="t{{ $s->id }}">{{ __('Title') }}</label><input id="t{{ $s->id }}" name="id_title" class="form-control form-control-sm" maxlength="1000" value="{{ $s->id_title }}"></div>
                <div class="col-md-6"><label class="form-label small mb-0" for="a{{ $s->id }}">{{ __('Author') }}</label><input id="a{{ $s->id }}" name="id_author" class="form-control form-control-sm" maxlength="255" value="{{ $s->id_author }}"></div>
                <div class="col-md-3"><label class="form-label small mb-0" for="d{{ $s->id }}">{{ __('Author dates') }}</label><input id="d{{ $s->id }}" name="id_author_dates" class="form-control form-control-sm" maxlength="50" value="{{ $s->id_author_dates }}"></div>
                <div class="col-md-3"><label class="form-label small mb-0" for="y{{ $s->id }}">{{ __('First published') }}</label><input id="y{{ $s->id }}" name="id_first_year" class="form-control form-control-sm" maxlength="10" value="{{ $s->id_first_year }}"></div>
                <div class="col-md-6"><label class="form-label small mb-0" for="p{{ $s->id }}">{{ __('First publisher') }}</label><input id="p{{ $s->id }}" name="id_publisher" class="form-control form-control-sm" maxlength="255" value="{{ $s->id_publisher }}"></div>
                <div class="col-md-3"><label class="form-label small mb-0" for="l{{ $s->id }}">{{ __('Language') }}</label><input id="l{{ $s->id }}" name="id_language" class="form-control form-control-sm" maxlength="50" value="{{ $s->id_language }}"></div>
                <div class="col-md-3"><label class="form-label small mb-0" for="g{{ $s->id }}">{{ __('Reading') }}</label>
                  <select id="g{{ $s->id }}" name="legibility" class="form-select form-select-sm">
                    @foreach($legibility as $code => $label)<option value="{{ $code }}" @selected($s->legibility === $code)>{{ $label }}</option>@endforeach
                  </select></div>
                <div class="col-12"><label class="form-label small mb-0" for="n{{ $s->id }}">{{ __('Notes') }}</label><textarea id="n{{ $s->id }}" name="id_notes" rows="2" class="form-control form-control-sm" maxlength="5000">{{ $s->id_notes }}</textarea></div>
              </div>
              <div class="mt-2 d-flex gap-2">
                <button name="action" value="confirm" class="btn btn-sm btn-success"><i class="fas fa-check me-1"></i>{{ __('Confirm') }}</button>
                <button name="action" value="save" class="btn btn-sm btn-outline-primary">{{ __('Save') }}</button>
                <button name="action" value="reject" class="btn btn-sm btn-outline-danger">{{ __('Reject') }}</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  @empty
    <p class="text-muted">{{ __('Nothing in this list.') }}</p>
  @endforelse

  {{ $spines->links() }}
</div>
@endsection
