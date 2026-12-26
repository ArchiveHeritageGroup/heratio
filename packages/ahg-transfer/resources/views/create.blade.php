@extends('theme::layouts.1col')
@section('title', __('Submit a transfer offer'))
@section('content')
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('transfer.index') }}">{{ __('Transfer offers') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Submit an offer') }}</li>
  </ol></nav>
  <h1 class="h3">{{ __('Submit a transfer offer') }}</h1>
  <p class="text-muted">{{ __('Send the manifest first. No files move until the archive has decided which items it takes on.') }}</p>
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
  <form method="post" action="{{ route('transfer.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label" for="body_id">{{ __('Transferring body') }} <span class="text-danger">*</span></label>
        <select name="body_id" id="body_id" class="form-select" required>@foreach($bodies as $id => $name)<option value="{{ $id }}" @selected(old('body_id') == $id)>{{ $name }}</option>@endforeach</select></div>
      <div class="col-md-6"><label class="form-label" for="destination_id">{{ __('Destination archive') }}</label>
        <select name="destination_id" id="destination_id" class="form-select"><option value="">-</option>@foreach($destinations as $id => $name)<option value="{{ $id }}" @selected(old('destination_id') == $id)>{{ $name }}</option>@endforeach</select></div>
      <div class="col-md-8"><label class="form-label" for="title">{{ __('Title') }} <span class="text-danger">*</span></label><input name="title" id="title" class="form-control" required maxlength="500" value="{{ old('title') }}"></div>
      <div class="col-md-4"><label class="form-label" for="external_reference">{{ __('Your reference') }}</label><input name="external_reference" id="external_reference" class="form-control" maxlength="100" value="{{ old('external_reference') }}"></div>
      <div class="col-12"><label class="form-label" for="description">{{ __('Description') }}</label><textarea name="description" id="description" class="form-control" rows="2">{{ old('description') }}</textarea></div>
      <div class="col-md-6"><label class="form-label" for="custodial_history">{{ __('Custodial history') }}</label><textarea name="custodial_history" id="custodial_history" class="form-control" rows="3">{{ old('custodial_history') }}</textarea></div>
      <div class="col-md-6"><label class="form-label" for="rights_statement">{{ __('Rights and access') }}</label><textarea name="rights_statement" id="rights_statement" class="form-control" rows="3">{{ old('rights_statement') }}</textarea></div>
      <div class="col-md-6"><label class="form-label" for="disposal_authority">{{ __('Disposal authority') }}</label><input name="disposal_authority" id="disposal_authority" class="form-control" maxlength="255" value="{{ old('disposal_authority') }}"></div>
      <div class="col-md-6"><label class="form-label" for="manifest">{{ __('Manifest file (CSV or JSON)') }}</label><input type="file" name="manifest" id="manifest" class="form-control" accept=".csv,.json,.txt">
        <div class="form-text">{{ __('Columns: reference, title, dates, extent, format, disposal_authority, schedule_code, access_restrictions, condition, record_id.') }}</div></div>
    </div>
    <h2 class="h5 mt-4">{{ __('Or enter the lines') }}</h2>
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Title') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Extent') }}</th><th>{{ __('Disposal authority') }}</th><th>{{ __('Access restrictions') }}</th></tr></thead>
      <tbody>
        @for($i = 0; $i < 10; $i++)
          <tr>
            @foreach(['reference', 'title', 'date_range', 'extent', 'disposal_authority', 'access_restrictions'] as $f)
              <td><input name="lines[{{ $i }}][{{ $f }}]" class="form-control form-control-sm" aria-label="{{ $f }} {{ $i + 1 }}" value="{{ old('lines.'.$i.'.'.$f) }}"></td>
            @endforeach
          </tr>
        @endfor
      </tbody>
    </table>
    <button type="submit" class="btn atom-btn-white"><i class="fas fa-paper-plane me-1"></i>{{ __('Submit the offer') }}</button>
  </form>
</div>
@endsection
