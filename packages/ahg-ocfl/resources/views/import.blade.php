{{--
  Import OCFL (heratio#1789): OCFL 1.1 objects made by other systems, for
  example FileSquid, waiting in the OCFL drop folder. Importing checks the
  object's inventory, digests and fixity first and refuses a broken object.
--}}
@extends('theme::layouts.1col')
@section('title', __('Import OCFL objects'))

@section('content')
<h1>{{ __('Import OCFL objects') }}</h1>

<nav aria-label="{{ __('breadcrumb') }}">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/admin') }}">{{ __('Admin') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('ingest.index') }}">{{ __('Ingestion Manager') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Import OCFL objects') }}</li>
  </ol>
</nav>

<p>{{ __('Each OCFL object becomes a description with its current files as digital objects. Earlier versions and their digests are recorded, the metadata.md record is mapped to description fields, and a PROV-O history in the object is kept as provenance supplied by the depositor. An object whose digests do not match is refused and nothing is stored.') }}</p>
<p class="text-muted small">{{ __('Drop folder') }}: <code>{{ $inbox }}</code></p>

@if ($errors->any())
  <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif

<h2 class="h5 mt-4">{{ __('Waiting in the drop folder') }}</h2>
@if ($objects === [])
  <p>{{ __('No OCFL objects in the drop folder. Copy an object, or a storage root, into it and reload this page; or run php artisan ocfl:import on the server.') }}</p>
@else
  <form method="post" action="{{ route('ingest.ocfl.import') }}" class="mb-4">
    @csrf
    <table class="table table-sm table-bordered align-middle">
      <thead><tr><th scope="col"></th><th scope="col">{{ __('Folder') }}</th><th scope="col">{{ __('OCFL object id') }}</th><th scope="col">{{ __('Head version') }}</th></tr></thead>
      <tbody>
        @foreach ($objects as $i => $o)
          <tr>
            <td><input class="form-check-input" type="radio" name="object" id="ocfl-obj-{{ $i }}" value="{{ $o['path'] }}" @checked($i === 0) required></td>
            <td><label for="ocfl-obj-{{ $i }}">{{ $o['path'] }}</label></td>
            <td>{{ $o['id'] ?? __('(inventory unreadable)') }}</td>
            <td>{{ $o['head'] ?? '-' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
    <div class="row g-3">
      <div class="col-md-4">
        <label for="ocfl-parent" class="form-label">{{ __('Parent description id') }}</label>
        <input type="number" min="1" class="form-control" id="ocfl-parent" name="parent_id" value="{{ old('parent_id') }}" placeholder="{{ __('Top level') }}">
      </div>
      <div class="col-md-4">
        <label for="ocfl-repository" class="form-label">{{ __('Repository id') }}</label>
        <input type="number" min="1" class="form-control" id="ocfl-repository" name="repository_id" value="{{ old('repository_id') }}">
      </div>
      <div class="col-md-4">
        <label for="ocfl-accession" class="form-label">{{ __('Accession number') }}</label>
        <input type="text" maxlength="255" class="form-control" id="ocfl-accession" name="accession" value="{{ old('accession') }}">
        <div class="form-text">{{ __('Optional. Created when it does not exist yet.') }}</div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary mt-3">{{ __('Check and import') }}</button>
  </form>
@endif

<h2 class="h5 mt-4">{{ __('Imported objects') }}</h2>
@if ($recent === [])
  <p>{{ __('Nothing imported yet.') }}</p>
@else
  <table class="table table-sm table-bordered">
    <thead><tr><th scope="col">{{ __('OCFL object id') }}</th><th scope="col">{{ __('Record') }}</th><th scope="col">{{ __('Versions') }}</th><th scope="col">{{ __('History documents') }}</th><th scope="col">{{ __('Imported') }}</th></tr></thead>
    <tbody>
      @foreach ($recent as $r)
        <tr>
          <td><code>{{ $r->ocfl_object_id }}</code></td>
          <td>@if ($r->slug)<a href="{{ url('/'.$r->slug) }}">{{ $r->title ?: $r->slug }}</a>@else {{ $r->information_object_id }} @endif</td>
          <td>{{ $r->head_version }} ({{ $r->version_count }})</td>
          <td>{{ $r->provenance_documents }}</td>
          <td>{{ $r->created_at }}</td>
        </tr>
      @endforeach
    </tbody>
  </table>
@endif
@endsection
