@extends('theme::layouts.1col')
@section('title', __('Link museum objects'))
@section('body-class', 'edit museum')
@section('title-block')
  <h1>{{ __('Link museum objects') }}</h1>
  <p class="text-muted mb-0">{{ $actor->name }} @if($actor->dates)<span>({{ $actor->dates }})</span>@endif</p>
@endsection
@section('content')
  @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

  <p><a href="{{ url('/actor/'.$actor->slug) }}"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to the authority record') }}</a>
    @if(Route::has('actor.identifiers')) - <a href="{{ route('actor.identifiers', $actor->id) }}">{{ __('External authority identifiers (ULAN, Wikidata, VIAF)') }}</a>@endif
  </p>

  <form method="post" action="{{ route('museum.authority-link.store', $actor->slug) }}" class="card card-body mb-4">
    @csrf
    <div class="row g-3">
      <div class="col-md-8">
        <label class="form-label" for="link-identifiers">{{ __('Museum objects') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
        <textarea class="form-control @error('identifiers') is-invalid @enderror" id="link-identifiers" name="identifiers" rows="2" required maxlength="5000" placeholder="{{ __('Identifiers, separated by commas or one per line') }}">{{ old('identifiers') }}</textarea>
        @error('identifiers')<div class="invalid-feedback">{{ $message }}</div>@enderror
      </div>
      <div class="col-md-4">
        <label class="form-label" for="link-role">{{ __('Role') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
        <select class="form-select @error('role') is-invalid @enderror" id="link-role" name="role" required>
          @foreach($roles as $id => $name)
            <option value="{{ $id }}" @selected((string) old('role') === (string) $id)>{{ $name }}</option>
          @endforeach
        </select>
        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="form-text">{{ __('Roles are the event types, edited in the taxonomies.') }}</div>
      </div>
    </div>
    <div class="mt-3"><button type="submit" class="btn atom-btn-outline-success"><i class="fas fa-link me-1"></i>{{ __('Link') }}</button></div>
  </form>

  <h2 class="h5">{{ __('Linked museum objects') }}</h2>
  @if(empty($links))
    <p class="text-muted">{{ __('No museum objects are linked to this authority record yet.') }}</p>
  @else
    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle">
        <thead><tr><th>{{ __('Identifier') }}</th><th>{{ __('Object') }}</th><th>{{ __('Role') }}</th><th>{{ __('Actions') }}</th></tr></thead>
        <tbody>
          @foreach($links as $l)
            <tr>
              <td>{{ $l->identifier }}</td>
              <td>@if($l->slug)<a href="{{ route('museum.show', $l->slug) }}">{{ $l->title ?: __('[Untitled]') }}</a>@else{{ $l->title }}@endif</td>
              <td>{{ $l->role ?? '-' }}</td>
              <td>
                <form method="post" action="{{ route('museum.authority-link.delete', [$actor->slug, $l->event_id]) }}" class="d-inline" onsubmit="return confirm(@js(__('Remove this link?')));">@csrf
                  <button type="submit" class="btn btn-sm atom-btn-outline-danger">{{ __('Remove') }}</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
@endsection
