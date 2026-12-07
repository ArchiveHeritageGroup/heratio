@extends('theme::layouts.1col')

@section('title', __('Assign a barcode'))

@section('content')
<h1><i class="fas fa-barcode me-2"></i>{{ __('Assign a barcode') }}</h1>
<p class="lead">{{ $record->title ?: $record->identifier ?: $record->slug }}
  @if($record->identifier)<span class="text-muted small ms-2">{{ $record->identifier }}</span>@endif
</p>

@if (session('success'))
  <div class="alert alert-success" role="status">{{ session('success') }}</div>
@endif

<div class="row">
  <div class="col-lg-6">
    <form method="post" action="{{ route('ahgspectrum.barcode-assign') }}" class="card mb-3" autocomplete="off">
      @csrf
      <input type="hidden" name="object_id" value="{{ $record->id }}">
      <div class="card-body">
        <label for="barcode" class="form-label fw-semibold">{{ __('Barcode') }}</label>
        <input type="text" name="barcode" id="barcode" maxlength="255" required autofocus
               class="form-control form-control-lg @error('barcode') is-invalid @enderror" value="{{ old('barcode') }}"
               aria-describedby="barcodeHelp">
        @error('barcode')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div id="barcodeHelp" class="form-text">{{ __('Scan a pre-printed barcode sticker, or type a code. Each code can belong to one record only.') }}</div>

        <label for="label" class="form-label mt-3">{{ __('Note') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
        <input type="text" name="label" id="label" maxlength="255" class="form-control" value="{{ old('label') }}">

        <button type="submit" class="btn btn-primary mt-3"><i class="fas fa-save me-1"></i>{{ __('Assign') }}</button>
        <a href="{{ route('ahglabel.index', $record->slug) }}" class="btn btn-outline-secondary mt-3">{{ __('Back to the label') }}</a>
      </div>
    </form>
  </div>

  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">{{ __('Barcodes on this record') }}</div>
      <ul class="list-group list-group-flush">
        @forelse ($barcodes as $b)
          <li class="list-group-item d-flex justify-content-between">
            <span><code>{{ $b->barcode }}</code>@if($b->label) <span class="text-muted small">{{ $b->label }}</span>@endif</span>
            @if($b->is_primary)<span class="badge bg-success">{{ __('Printed on labels') }}</span>@endif
          </li>
        @empty
          <li class="list-group-item text-muted">{{ __('None yet. Labels print the identifier until one is assigned.') }}</li>
        @endforelse
      </ul>
    </div>
  </div>
</div>
@endsection
