{{-- Import a guideline pack (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Import a pack'))

@section('content')
<h1>{{ __('Import a pack') }}</h1>
@include('reparative::_nav', ['here' => __('Import a pack')])

<p>{{ __('Upload a guideline list in the MicroPasts Cultural Sensitivity Auditor JSON or CSV format. A file exported from Heratio or from that tool imports unchanged. New category codes are added to the Dropdown Manager.') }}</p>
<form method="post" action="{{ route('reparative.packs.import.store') }}" enctype="multipart/form-data" class="row g-3">
  @csrf
  <div class="col-md-6"><label class="form-label" for="file">{{ __('Guideline file (.json or .csv)') }}</label><input class="form-control" type="file" id="file" name="file" accept=".json,.csv,application/json,text/csv" required></div>
  <div class="col-md-3"><label class="form-label" for="code">{{ __('Code (optional)') }}</label><input class="form-control" id="code" name="code" maxlength="100" pattern="[a-z0-9][a-z0-9-]*"></div>
  <div class="col-md-3"><label class="form-label" for="replace_id">{{ __('Replace the rules of') }}</label>
    <select class="form-select" id="replace_id" name="replace_id"><option value="">{{ __('Nothing: install as a new pack') }}</option>@foreach($packs as $p)<option value="{{ $p->id }}">{{ $p->name }} {{ $p->version }}</option>@endforeach</select></div>
  <div class="col-12"><button type="submit" class="btn atom-btn-white">{{ __('Import') }}</button></div>
</form>
@endsection
