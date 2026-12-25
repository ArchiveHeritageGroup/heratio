@extends('theme::layouts.1col')
@section('title', 'TIFF/PDF Merge Tool')
@section('body-class', 'admin preservation')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-preservation::_menu')</div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1><i class="fas fa-file-pdf me-2"></i>{{ __('TIFF/PDF Merge Tool') }}</h1>
      <a href="{{ route('preservation.tiffpdfmerge.browse') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-list me-1"></i>{{ __('Browse Jobs') }}</a>
    </div>
    <p class="text-muted">{{ __('Merge multiple TIFF or image files into a single PDF or multi-page TIFF document.') }}</p>

    @if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <form method="post" action="{{ Route::has('preservation.tiffpdfmerge.store') ? route('preservation.tiffpdfmerge.store') : '#' }}" enctype="multipart/form-data">
      @csrf
      @if(!empty($ioId))<input type="hidden" name="io" value="{{ $ioId }}">@endif
      <div class="card mb-3">
        <div class="card-header" style="background:var(--ahg-primary);color:#fff">{{ __('Merge Configuration') }}</div>
        <div class="card-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label">{{ __('Output Format') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
              <select name="output_format" class="form-select">
                <option value="pdf">PDF</option>
                <option value="tiff">{{ __('Multi-page TIFF') }}</option>
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label">{{ __('Output Filename') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
              <input type="text" name="output_filename" class="form-control" placeholder="{{ __('merged-output') }}">
            </div>
            <div class="col-12 mb-3">
              <label class="form-label">{{ __('Source Files') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
              <input type="file" name="files[]" class="form-control" multiple required accept=".tif,.tiff,.pdf,.jpg,.jpeg,.png">
              <div class="form-text">{{ __('Select TIFF, PDF, or image files to merge. Hold Ctrl/Cmd to select multiple.') }}</div>
              @isset($mergeSettings)
              <div class="form-text">{{ __('Up to :files files of :mb MB each, merged at :dpi DPI and :quality% quality. An administrator sets these in Settings > DAM tools.', ['files' => $mergeSettings['tiff_pdf_max_files'], 'mb' => $mergeSettings['tiff_pdf_max_file_mb'], 'dpi' => $mergeSettings['tiff_pdf_dpi'], 'quality' => $mergeSettings['tiff_pdf_quality']]) }}</div>
              @endisset
            </div>
            @if(!empty($ioId))
            <div class="col-12 mb-1">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="attach_to_record" value="1" id="attachToRecord" checked>
                <label class="form-check-label" for="attachToRecord">
                  {{ __('Attach the merged file to the archival record as a digital object') }}
                  <span class="text-muted">{{ __('(record #:id)', ['id' => $ioId]) }}</span>
                </label>
              </div>
            </div>
            @endif
          </div>
        </div>
      </div>
      <button type="submit" class="btn atom-btn-white"><i class="fas fa-cogs me-1"></i>{{ __('Start Merge') }}</button>
    </form>
  </div>
</div>
@endsection
