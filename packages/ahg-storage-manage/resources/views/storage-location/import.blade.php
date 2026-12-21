{{-- heratio#1819 - storage locations from a CSV file --}}
@extends('theme::layouts.1col')

@section('title', __('Import storage locations'))
@section('body-class', 'import storagelocation')

@section('content')
  <h1>{{ __('Import storage locations') }}</h1>

  @if ($errors->any())
    <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>
  @endif

  @if ($report)
    @if ($report['errors'])
      <div class="alert alert-danger" role="alert">
        <p class="mb-2"><strong>{{ __('Nothing was saved. Correct the file and try again.') }}</strong></p>
        <ul class="mb-0">@foreach ($report['errors'] as $error)<li>{{ $error }}</li>@endforeach</ul>
      </div>
    @else
      <div class="alert alert-{{ $report['saved'] ? 'success' : 'info' }}" role="status">
        <strong>{{ $report['saved'] ? __('The locations were saved.') : __('The file is correct. Nothing was saved yet.') }}</strong>
        <ul class="mb-0">
          <li>{{ $report['saved'] ? __('Locations added: :count', ['count' => count($report['created'])]) : __('Locations that will be added: :count', ['count' => count($report['created'])]) }}</li>
          <li>{{ __('Already there and left as they are: :count', ['count' => $report['existing']]) }}</li>
        </ul>
        @if ($report['saved'])<a href="{{ route('storagelocation.browse') }}">{{ __('Storage locations') }}</a>@else{{ __('To save them, choose the file again and untick "Only check the file".') }}@endif
      </div>
    @endif
    @if ($report['ignored'])
      <div class="alert alert-warning">{{ __('These columns are not used: :list', ['list' => implode(', ', $report['ignored'])]) }}</div>
    @endif
  @endif

  <form method="post" action="{{ route('storagelocation.import.process') }}" enctype="multipart/form-data" class="card mb-4">
    @csrf
    <div class="card-body">
      <div class="mb-3">
        <label for="sl-file" class="form-label">{{ __('CSV file') }}</label>
        <input type="file" id="sl-file" name="file" accept=".csv,text/csv" class="form-control" required>
        <div class="form-text">{{ __('UTF-8, up to :limit rows.', ['limit' => $limit]) }}</div>
      </div>
      <div class="form-check mb-3">
        <input type="hidden" name="check_only" value="0">
        <input type="checkbox" id="sl-check" name="check_only" value="1" class="form-check-input" @checked(! $report || $report['errors'] || $report['saved'])>
        <label for="sl-check" class="form-check-label">{{ __('Only check the file, save nothing') }}</label>
      </div>
      <button type="submit" class="btn btn-primary">{{ __('Continue') }}</button>
      <a href="{{ route('storagelocation.browse') }}" class="btn btn-outline-secondary">{{ __('Cancel') }}</a>
    </div>
  </form>

  <h2 class="h5">{{ __('Columns') }}</h2>
  <p><a href="{{ route('storagelocation.import.sample') }}"><i class="fas fa-download me-1"></i>{{ __('Download a sample CSV file') }}</a></p>
  <div class="table-responsive">
    <table class="table table-bordered">
      <thead><tr><th>{{ __('Column') }}</th><th>{{ __('What to enter') }}</th></tr></thead>
      <tbody>
        <tr><td><code>name</code></td><td>{{ __('Required. The name of the location.') }}</td></tr>
        <tr><td><code>locationType</code></td><td>{{ __('Required. One of: :list.', ['list' => implode(', ', $types)]) }}</td></tr>
        <tr><td><code>legacyId</code></td><td>{{ __('Your own number for the row, used once in the file.') }}</td></tr>
        <tr><td><code>parentId</code></td><td>{{ __('The legacyId of the location this one is in. Leave empty for a building or other top level location.') }}</td></tr>
        <tr><td><code>parentName</code></td><td>{{ __('Instead of parentId: the name of the location this one is in, from this file or already in the system.') }}</td></tr>
        <tr><td><code>capacityValue</code>, <code>capacityUnit</code></td><td>{{ __('How much it holds, for example 40 and boxes. Units: :list.', ['list' => implode(', ', $units)]) }}</td></tr>
        <tr><td><code>description</code>, <code>notes</code></td><td>{{ __('Free text.') }}</td></tr>
      </tbody>
    </table>
  </div>
@endsection
