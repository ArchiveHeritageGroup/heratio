{{-- heratio#1834: the document view of a master file. --}}
@extends('theme::layouts.1col')
@section('title', __('Document: :name', ['name' => $master->name]))

@section('content')
@php $mine = $lock && (int) $lock->user_id === (int) auth()->id(); @endphp
<h1 class="h3"><i class="fas fa-file-alt me-2" aria-hidden="true"></i>{{ $master->name }}</h1>
<p class="text-muted mb-3">
  @if($slug)<a href="{{ url('/'.$slug) }}">{{ $title ?: $slug }}</a> -@endif
  {{ __('Current version :v', ['v' => $currentVersion]) }}
  - <a href="{{ route('io.digitalobject.show', $master->id) }}">{{ __('Digital object page') }}</a>
</p>

@foreach(['success' => 'success', 'error' => 'danger'] as $k => $cls)
  @if(session($k))<div class="alert alert-{{ $cls }}" role="alert">{{ session($k) }}</div>@endif
@endforeach
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

<div class="row g-3">
<div class="col-lg-7">

<section class="card mb-3" aria-labelledby="dm-checkout">
  <div class="card-header"><h2 class="h6 mb-0" id="dm-checkout">{{ __('Check-out') }}</h2></div>
  <div class="card-body">
    @if(! $lock)
      <p class="mb-2">{{ __('Not checked out. Checking out stops anyone else replacing the file until you check it in.') }}</p>
      @if($canEdit)
        <form method="post" action="{{ route('io.digitalobject.checkout', $master->id) }}" class="d-flex gap-2">
          @csrf <input type="hidden" name="return" value="document">
          <input type="text" name="checkout_note" class="form-control" maxlength="1000" placeholder="{{ __('Why (optional)') }}" aria-label="{{ __('Check-out note') }}">
          <button class="btn atom-btn-white text-nowrap"><i class="fas fa-lock me-1" aria-hidden="true"></i>{{ __('Check out') }}</button>
        </form>
      @endif
    @else
      <p class="mb-2">{{ $mine
          ? __('You checked this file out on :when (version :v).', ['when' => $lock->checked_out_at, 'v' => $lock->version_at_checkout])
          : __('Checked out to :user on :when (version :v).', ['user' => $lock->username ?? '#'.$lock->user_id, 'when' => $lock->checked_out_at, 'v' => $lock->version_at_checkout]) }}
        @if($lock->note)<br><span class="small">{{ __('Note') }}: {{ $lock->note }}</span>@endif</p>
      @if($mine || $isAdmin)
        <a href="{{ route('io.digitalobject.checkout.download', $master->id) }}" class="btn btn-sm atom-btn-white mb-2"><i class="fas fa-download me-1" aria-hidden="true"></i>{{ __('Download master') }}</a>
        <form method="post" action="{{ route('io.digitalobject.checkin', $master->id) }}" enctype="multipart/form-data" class="row g-2 mb-2">
          @csrf <input type="hidden" name="return" value="document">
          <div class="col-12"><label class="form-label small mb-1" for="dm-file">{{ __('Check in the edited file') }}</label>
            <input type="file" id="dm-file" name="checkin_file" class="form-control form-control-sm" required></div>
          <div class="col-md-4"><select name="version_type" class="form-select form-select-sm" aria-label="{{ __('Kind of change') }}">
            <option value="minor">{{ __('Minor change') }}</option><option value="major">{{ __('Major change') }}</option></select></div>
          <div class="col-md-8"><input type="text" name="checkin_note" class="form-control form-control-sm" maxlength="1000" placeholder="{{ __('What changed (optional)') }}" aria-label="{{ __('Check-in note') }}"></div>
          <div class="col-12"><button class="btn btn-sm atom-btn-outline-success"><i class="fas fa-file-import me-1" aria-hidden="true"></i>{{ __('Check in') }}</button></div>
        </form>
        <form method="post" action="{{ route('io.digitalobject.checkout.cancel', $master->id) }}" class="d-inline">
          @csrf <input type="hidden" name="return" value="document">
          <button class="btn btn-sm atom-btn-outline-danger">{{ __('Cancel check-out') }}</button>
        </form>
      @endif
      @if($isAdmin && ! $mine)
        <form method="post" action="{{ route('media.document.break-lock', $master->id) }}" class="d-flex gap-2 mt-3">
          @csrf
          <input type="text" name="reason" class="form-control form-control-sm" required minlength="3" maxlength="900" placeholder="{{ __('Reason (required, kept in the audit log)') }}" aria-label="{{ __('Reason for breaking the check-out') }}">
          <button class="btn btn-sm btn-outline-danger text-nowrap">{{ __('Break check-out') }}</button>
        </form>
      @endif
    @endif
  </div>
</section>

<section class="card mb-3" aria-labelledby="dm-versions">
  <div class="card-header"><h2 class="h6 mb-0" id="dm-versions">{{ __('Versions') }}</h2></div>
  <div class="table-responsive">
  <table class="table table-sm align-middle mb-0">
    <thead><tr><th>{{ __('Version') }}</th><th>{{ __('By') }}</th><th>{{ __('When') }}</th><th>{{ __('Note') }}</th><th></th></tr></thead>
    <tbody>
    @foreach($versions as $v)
      <tr>
        <td>{{ $v->label }}@if($v->current) <span class="badge bg-success">{{ __('Current') }}</span>@endif</td>
        <td>{{ $v->username }}</td>
        <td class="text-nowrap small">{{ $v->created_at }}</td>
        <td class="small">{{ $v->note }}</td>
        <td class="text-end">
          @if($canEdit && ! $v->current && $v->id)
            <form method="post" action="{{ route('media.document.restore', $master->id) }}">
              @csrf <input type="hidden" name="version_id" value="{{ $v->id }}">
              <button class="btn btn-sm atom-btn-white" title="{{ __('Make this version current again, as a new version') }}">{{ __('Restore') }}</button>
            </form>
          @endif
        </td>
      </tr>
    @endforeach
    </tbody>
  </table>
  </div>
  @if($versions->count() > 1)
  <div class="card-body border-top">
    <form method="get" action="{{ route('media.document', $master->id) }}" class="row g-2 align-items-end">
      <div class="col-auto"><label class="form-label small mb-1" for="dm-a">{{ __('Compare') }}</label>
        <select id="dm-a" name="a" class="form-select form-select-sm">@foreach($versions as $v)<option value="{{ $v->label }}" @selected(($compared[0] ?? $versions->get(1)->label) === $v->label)>{{ $v->label }}</option>@endforeach</select></div>
      <div class="col-auto"><label class="form-label small mb-1" for="dm-b">{{ __('with') }}</label>
        <select id="dm-b" name="b" class="form-select form-select-sm">@foreach($versions as $v)<option value="{{ $v->label }}" @selected(($compared[1] ?? $versions->first()->label) === $v->label)>{{ $v->label }}</option>@endforeach</select></div>
      <div class="col-auto"><button class="btn btn-sm atom-btn-white">{{ __('Compare') }}</button></div>
    </form>
  </div>
  @endif
</section>

@if($compared)
<section class="card mb-3" aria-labelledby="dm-diff">
  <div class="card-header"><h2 class="h6 mb-0" id="dm-diff">{{ __('Changes from version :a to version :b', ['a' => $compared[0], 'b' => $compared[1]]) }}</h2></div>
  <div class="card-body">
    @if($diff === false)
      <p class="mb-0 text-muted">{{ __('No text to compare: one of these versions is not a PDF or text file, or has no readable text.') }}</p>
    @elseif($diff === [])
      <p class="mb-0 text-muted">{{ __('The text of the two versions is the same.') }}</p>
    @else
      <pre class="small mb-0 dm-diff" style="max-height:32rem;overflow:auto;white-space:pre-wrap">@foreach($diff as $l)@if($l['type'] === '@')<span class="d-block text-muted border-top mt-1">{{ $l['text'] }}</span>@elseif($l['type'] === '+')<ins class="d-block bg-success-subtle text-decoration-none"><span class="visually-hidden">{{ __('Added:') }} </span>+ {{ $l['text'] }}</ins>@elseif($l['type'] === '-')<del class="d-block bg-danger-subtle text-decoration-none"><span class="visually-hidden">{{ __('Removed:') }} </span>- {{ $l['text'] }}</del>@else<span class="d-block">  {{ $l['text'] }}</span>@endif @endforeach</pre>
    @endif
  </div>
</section>
@endif

@includeIf('ahg-media-processing::document._copies', ['master' => $master, 'currentVersion' => $currentVersion])

</div>
<div class="col-lg-5">

<section class="card mb-3" aria-labelledby="dm-state">
  <div class="card-header"><h2 class="h6 mb-0" id="dm-state">{{ __('Document state') }}</h2></div>
  <div class="card-body">
    <p class="mb-2"><span class="badge bg-secondary fs-6">{{ __($states[$state] ?? (string) $state) }}</span></p>
    @if($canEdit && $states)
      <form method="post" action="{{ route('media.document.state', $master->id) }}" class="row g-2">
        @csrf
        <div class="col-12"><label class="form-label small mb-1" for="dm-state-sel">{{ __('Change to') }}</label>
          <select id="dm-state-sel" name="state" class="form-select form-select-sm">@foreach($states as $code => $label)<option value="{{ $code }}" @selected($code === $state)>{{ __($label) }}</option>@endforeach</select></div>
        <div class="col-12"><input type="text" name="note" class="form-control form-control-sm" maxlength="1000" placeholder="{{ __('Note (optional)') }}" aria-label="{{ __('State change note') }}"></div>
        <div class="col-12"><button class="btn btn-sm atom-btn-white">{{ __('Save state') }}</button></div>
      </form>
    @endif
    @if($stateHistory->isNotEmpty())
      <ul class="list-unstyled small mt-3 mb-0">
        @foreach($stateHistory as $h)
          <li>{{ $h->changed_at }}: {{ __($states[$h->from_state] ?? (string) $h->from_state) }} &rarr; {{ __($states[$h->to_state] ?? $h->to_state) }} ({{ $h->username ?? '#'.$h->changed_by }})@if($h->note) - {{ $h->note }}@endif</li>
        @endforeach
      </ul>
    @endif
  </div>
</section>

<section class="card mb-3" aria-labelledby="dm-derivatives">
  <div class="card-header"><h2 class="h6 mb-0" id="dm-derivatives">{{ __('Derivatives') }}</h2></div>
  <div class="card-body">
    @if($derivatives->isEmpty())
      <p class="mb-0 text-muted">{{ __('No derivatives.') }}</p>
    @else
      <ul class="list-unstyled mb-2">
        @foreach($derivatives as $d)
          <li class="mb-1">{{ $d->kind }}:
            @if($d->source_version)
              {{ __('made from version :v', ['v' => $d->source_version]) }}
              @if($d->out_of_date)<span class="badge bg-warning text-dark">{{ __('Out of date') }}</span>@endif
            @else
              <span class="text-muted">{{ __('version not recorded') }}</span>
            @endif
          </li>
        @endforeach
      </ul>
      @if($canEdit)
        <form method="post" action="{{ route('media.document.regenerate', $master->id) }}">
          @csrf <button class="btn btn-sm atom-btn-white">{{ __('Regenerate from the current version') }}</button>
        </form>
      @endif
    @endif
  </div>
</section>

</div>
</div>
@endsection
