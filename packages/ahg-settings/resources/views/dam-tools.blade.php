@extends('theme::layouts.2col')
@section('title', 'Digital Asset Management Tools')
@section('body-class', 'admin settings')

@section('sidebar')
  @include('ahg-settings::_menu', ['menu' => $menu ?? []])
@endsection

@section('content')
<div class="mb-3">
      <a href="{{ route('settings.index') }}" class="btn atom-btn-white btn-sm"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to AHG Settings') }}</a>
    </div>

    <h1><i class="fas fa-photo-video text-info"></i> {{ __('Digital Asset Management Tools') }}</h1>
    <p class="text-muted">{{ __('Tools for managing digital assets, images, and documents') }}</p>

    <div class="mb-3">
      <a href="{{ route('preservation.tiffpdfmerge.index') }}" class="btn atom-btn-outline-success"><i class="fas fa-plus me-1"></i>{{ __('New Merge') }}</a>
    </div>

    <div class="card mb-4">
      <div class="card-header"><h5 class="mb-0"><i class="fas fa-layer-group me-2"></i>{{ __('TIFF/PDF merge defaults') }}</h5></div>
      <div class="card-body">
        <p class="text-muted small">{{ __('These settings apply to every new merge job.') }}</p>
        <form method="post" action="{{ route('settings.dam-tools.update') }}" class="row g-3">
          @csrf
          <div class="col-md-4">
            <label for="tiff_pdf_standard" class="form-label">{{ __('PDF standard') }}</label>
            <select name="tiff_pdf_standard" id="tiff_pdf_standard" class="form-select @error('tiff_pdf_standard') is-invalid @enderror">
              @foreach ($standards as $std)
                <option value="{{ $std }}" @selected(old('tiff_pdf_standard', $merge['tiff_pdf_standard']) === $std)>{{ $std === 'pdf' ? __('Standard PDF') : strtoupper(str_replace('pdfa-', 'PDF/A-', $std)) }}</option>
              @endforeach
            </select>
            @error('tiff_pdf_standard')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @unless ($pdfaSupported)
              <div class="form-text text-warning">{{ __('Ghostscript is not installed on this server, so PDF/A merges will fail until it is.') }}</div>
            @endunless
          </div>
          <div class="col-md-4">
            <label for="tiff_pdf_dpi" class="form-label">{{ __('Resolution (DPI)') }}</label>
            <input type="number" name="tiff_pdf_dpi" id="tiff_pdf_dpi" min="72" max="600" required class="form-control @error('tiff_pdf_dpi') is-invalid @enderror" value="{{ old('tiff_pdf_dpi', $merge['tiff_pdf_dpi']) }}">
            @error('tiff_pdf_dpi')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4">
            <label for="tiff_pdf_quality" class="form-label">{{ __('Image quality (%)') }}</label>
            <input type="number" name="tiff_pdf_quality" id="tiff_pdf_quality" min="10" max="100" required class="form-control @error('tiff_pdf_quality') is-invalid @enderror" value="{{ old('tiff_pdf_quality', $merge['tiff_pdf_quality']) }}">
            @error('tiff_pdf_quality')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4">
            <label for="tiff_pdf_max_files" class="form-label">{{ __('Maximum files per job') }}</label>
            <input type="number" name="tiff_pdf_max_files" id="tiff_pdf_max_files" min="1" max="500" required class="form-control @error('tiff_pdf_max_files') is-invalid @enderror" value="{{ old('tiff_pdf_max_files', $merge['tiff_pdf_max_files']) }}">
            @error('tiff_pdf_max_files')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-md-4">
            <label for="tiff_pdf_max_file_mb" class="form-label">{{ __('Maximum file size (MB)') }}</label>
            <input type="number" name="tiff_pdf_max_file_mb" id="tiff_pdf_max_file_mb" min="1" max="2000" required class="form-control @error('tiff_pdf_max_file_mb') is-invalid @enderror" value="{{ old('tiff_pdf_max_file_mb', $merge['tiff_pdf_max_file_mb']) }}">
            @error('tiff_pdf_max_file_mb')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">{{ __('The server upload limit also applies.') }}</div>
          </div>
          <div class="col-12">
            <button type="submit" class="btn atom-btn-outline-success"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
          </div>
        </form>
      </div>
    </div>

    <div class="row mt-4">
      <div class="col-md-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <i class="fas fa-images fa-3x text-success mb-3"></i>
            <h5>{{ __('Digital Objects') }}</h5>
            <p class="text-muted small">{{ __('Browse and manage all digital objects in the system.') }}</p>
            <a href="{{ url('/digitalobject/browse') }}" class="btn atom-btn-outline-success"><i class="fas fa-search me-1"></i>{{ __('Browse') }}</a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <i class="fas fa-tasks fa-3x text-info mb-3"></i>
            <h5>{{ __('Background Jobs') }}</h5>
            <p class="text-muted small">{{ __('View status of all processing jobs.') }}</p>
            <a href="{{ url('/admin/jobs') }}" class="btn atom-btn-outline-info"><i class="fas fa-list me-1"></i>{{ __('View Jobs') }}</a>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card h-100">
          <div class="card-body text-center">
            <i class="fas fa-cube fa-3x text-warning mb-3"></i>
            <h5>{{ __('3D Objects') }}</h5>
            <p class="text-muted small">{{ __('Manage 3D models and viewer settings.') }}</p>
            <a href="{{ route('admin.3d-models.settings') }}" class="btn atom-btn-outline-warning"><i class="fas fa-cog me-1"></i>{{ __('Settings') }}</a>
          </div>
        </div>
      </div>
    </div>
@endsection
