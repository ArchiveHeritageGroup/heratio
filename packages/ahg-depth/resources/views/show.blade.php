{{-- Depth pop-out: one image - preview, accept or switch off, generate, upload (heratio#1857). --}}
@extends('theme::layouts.1col')
@section('title', __('Depth map'))

@section('content')
<h1>{{ __('Depth map') }}: {{ $title ?: '#'.$do->object_id }}</h1>
@include('ahg-depth::_nav', ['here' => $title ?: '#'.$do->object_id])

<p class="small">
  @if($slug)<a href="{{ url('/'.$slug) }}">{{ __('Open the record') }}</a> - @endif
  {{ __('Image') }}: <code>{{ $do->name }}</code>
</p>

@if($documentReason)
  <div class="alert alert-warning small">{{ $documentReason }}
    {{ ($row && $row->include_override) ? __('An archivist included it anyway.') : __('Excluded from the Depth view by default.') }}</div>
@endif
@if($restriction)<div class="alert alert-warning small">{{ $restriction }} {{ __('It is never sent to the AI gateway.') }}</div>@endif
@if($optOut)<div class="alert alert-info small">{{ $optOut }}</div>@endif

<div class="row g-3">
  <div class="col-lg-7">
    <h2 class="h5">{{ __('Preview') }}</h2>
    @if($preview && $preview['viewable'])
      @include('ahg-depth::_viewer', ['image' => $preview['image'], 'depth' => $preview['depth'], 'title' => $preview['title'], 'strength' => $preview['strength']])
    @else
      <p class="text-muted">{{ __('No depth map to preview yet.') }}</p>
    @endif
  </div>
  <div class="col-lg-5">
    <h2 class="h5">{{ __('Details') }}</h2>
    @if($row)
      <table class="table table-sm table-bordered small">
        <caption class="visually-hidden">{{ __('Depth map details') }}</caption>
        <tbody>
          <tr><th scope="row">{{ __('Status') }}</th><td>{{ __($lookups['status'][$row->status] ?? $row->status) }}</td></tr>
          <tr><th scope="row">{{ __('Review') }}</th><td>{{ __($lookups['review'][$row->review_status] ?? $row->review_status) }}</td></tr>
          <tr><th scope="row">{{ __('Source') }}</th><td>{{ $row->source ? __($lookups['source'][$row->source] ?? $row->source) : '' }}</td></tr>
          <tr><th scope="row">{{ __('Model') }}</th><td>{{ $row->model }} {{ $row->model_version }}</td></tr>
          <tr><th scope="row">{{ __('Licence') }}</th><td>{{ $row->model_licence }}</td></tr>
          <tr><th scope="row">{{ __('Receipt') }}</th><td>{{ $row->receipt_seq ? '#'.$row->receipt_seq : '' }}</td></tr>
          <tr><th scope="row">{{ __('Size') }}</th><td>{{ $row->width ? $row->width.' x '.$row->height : '' }}</td></tr>
          <tr><th scope="row">{{ __('Made') }}</th><td>{{ $row->generated_at }}</td></tr>
          @if($row->error)<tr><th scope="row">{{ __('Note') }}</th><td>{{ $row->error }}</td></tr>@endif
        </tbody>
      </table>
      <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach(['accept' => __('Accept and show'), 'disable' => __('Switch off'), 'reset' => __('Back to review')] as $action => $label)
          <form method="post" action="{{ route('depth.admin.review', ['id' => $do->id]) }}">@csrf
            <input type="hidden" name="action" value="{{ $action }}">
            <button type="submit" class="btn btn-sm atom-btn-white">{{ $label }}</button></form>
        @endforeach
        @if($documentReason && $row->include_override)
          <form method="post" action="{{ route('depth.admin.review', ['id' => $do->id]) }}">@csrf<input type="hidden" name="action" value="exclude"><button type="submit" class="btn btn-sm atom-btn-white">{{ __('Exclude again') }}</button></form>
        @endif
        <form method="post" action="{{ route('depth.admin.destroy', ['id' => $do->id]) }}">@csrf @method('DELETE')
          <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Remove depth map') }}</button></form>
      </div>
    @endif
    @if($documentReason && (! $row || ! $row->include_override))
      <form method="post" action="{{ route('depth.admin.review', ['id' => $do->id]) }}" class="mb-3">@csrf
        <input type="hidden" name="action" value="include">
        <button type="submit" class="btn btn-sm atom-btn-white">{{ __('Include this image anyway') }}</button>
        <div class="form-text">{{ __('For a photograph the rules took for a document.') }}</div>
      </form>
    @endif

    <h2 class="h6">{{ __('Make with AI') }}</h2>
    <form method="post" action="{{ route('depth.admin.generate', ['id' => $do->id]) }}" class="mb-3">@csrf
      <button type="submit" class="btn btn-sm atom-btn-white" @disabled($sendRefusal !== null)><i class="fas fa-magic me-1" aria-hidden="true"></i>{{ __('Make depth map now') }}</button>
      <div class="form-text">{{ $sendRefusal ?? ($gpuHours ? __('Sent through the AHG AI gateway and logged with a receipt.') : __('The GPUs are off at night; it is queued for the day.')) }}</div>
    </form>

    <h2 class="h6">{{ __('Upload a depth map') }}</h2>
    <form method="post" action="{{ route('depth.admin.upload', ['id' => $do->id]) }}" enctype="multipart/form-data">@csrf
      <label class="form-label small" for="depth_file">{{ __('Greyscale image, light = near, same shape as the photograph (PNG, JPEG or WebP, up to :kb KB)', ['kb' => $maxKb]) }}</label>
      <input type="file" class="form-control form-control-sm @error('depth_file') is-invalid @enderror" id="depth_file" name="depth_file" accept="image/png,image/jpeg,image/webp" required>
      @error('depth_file')<div class="invalid-feedback">{{ $message }}</div>@enderror
      <button type="submit" class="btn btn-sm atom-btn-white mt-2"><i class="fas fa-upload me-1" aria-hidden="true"></i>{{ __('Upload') }}</button>
    </form>
  </div>
</div>
@endsection
