@extends('theme::layouts.1col')
@section('title', __('Shelf Scan'))
@section('content')
<div class="container py-4">
  <div class="d-flex align-items-center mb-3">
    <a href="{{ route('library.index') }}" class="btn btn-outline-secondary btn-sm me-3" title="{{ __('Back to Library Management') }}"><i class="fas fa-arrow-left"></i></a>
    <h1 class="mb-0"><i class="fas fa-camera me-2"></i>{{ __('Shelf Scan') }}</h1>
  </div>

  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

  <div class="card mb-4">
    <div class="card-header" style="background:var(--ahg-primary);color:#fff"><h5 class="mb-0">{{ __('Catalogue a bookcase from photos') }}</h5></div>
    <div class="card-body">
      <p class="text-muted small">{{ __('Upload photos of a bookcase, top shelves first. Heratio reads each spine, identifies the book and makes an unpublished library item draft for staff to confirm from the title page. Uploading photos under the name of an existing bookcase adds them to that scan and runs it again; its drafts are updated, not duplicated.') }}</p>
      <form method="POST" action="{{ route('library.shelf-scan.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="mb-3">
          <label class="form-label" for="ss-name">{{ __('Bookcase name') }}</label>
          <input type="text" id="ss-name" name="name" class="form-control" maxlength="255" required value="{{ old('name') }}" list="ss-names">
          <datalist id="ss-names">@foreach($jobs->pluck('name')->unique() as $n)<option value="{{ $n }}">@endforeach</datalist>
        </div>
        <div class="row g-3 mb-3">
          <div class="col-md-6">
            <label class="form-label" for="ss-collection">{{ __('Collection (identifier or slug, optional)') }}</label>
            <input type="text" id="ss-collection" name="collection" class="form-control" maxlength="255" value="{{ old('collection') }}">
            <div class="form-text">{{ __('Records already catalogued in this collection for a shelf position are matched, never duplicated, and new drafts are placed in it.') }}</div>
          </div>
          <div class="col-md-6">
            <label class="form-label" for="ss-prefix">{{ __('Identifier prefix (optional)') }}</label>
            <input type="text" id="ss-prefix" name="identifier_prefix" class="form-control" maxlength="100" pattern="[A-Za-z0-9._-]+" value="{{ old('identifier_prefix') }}">
            <div class="form-text">{{ __('Records are numbered PREFIX-S1-01 for shelf 1, position 1. Defaults to the collection identifier.') }}</div>
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="ss-photos">{{ __('Photos') }}</label>
          <input type="file" id="ss-photos" name="photos[]" class="form-control" accept="image/jpeg,image/png,image/tiff,image/webp" multiple required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fas fa-upload me-1"></i>{{ __('Upload and scan') }}</button>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><h5 class="mb-0">{{ __('Shelf scans') }}</h5></div>
    <div class="card-body p-0">
      <table class="table table-striped mb-0 align-middle">
        <thead><tr>
          <th>#</th><th>{{ __('Bookcase') }}</th><th>{{ __('Status') }}</th>
          <th class="text-end">{{ __('Positions') }}</th><th class="text-end">{{ __('Identified') }}</th>
          <th class="text-end">{{ __('Matched') }}</th><th class="text-end">{{ __('Drafts') }}</th><th>{{ __('Date') }}</th><th></th>
        </tr></thead>
        <tbody>
        @forelse($jobs as $j)
          <tr>
            <td><a href="{{ route('library.shelf-scan.show', $j->id) }}">{{ $j->id }}</a></td>
            <td>{{ $j->name }}</td>
            <td><span class="badge bg-secondary">{{ $jobStatus[$j->status] ?? $j->status }}</span></td>
            <td class="text-end">{{ $j->positions_count }}</td>
            <td class="text-end">{{ $j->identified_count }}</td>
            <td class="text-end">{{ $j->matched_count }}</td>
            <td class="text-end">{{ $j->draft_count }}</td>
            <td><small>{{ $j->created_at }}</small></td>
            <td class="text-end"><a href="{{ route('library.shelf-scan.review', $j->id) }}" class="btn btn-sm btn-outline-primary">{{ __('Review') }}</a></td>
          </tr>
        @empty
          <tr><td colspan="9" class="text-muted text-center py-3">{{ __('No shelf scans yet.') }}</td></tr>
        @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
