@extends('theme::layouts.1col')
@section('title', 'Media Processing Test')
@section('body-class', 'admin media-settings test')
@section('title-block')<h1 class="mb-0"><i class="fas fa-vial me-2"></i>{{ __('Media Processing Test') }}</h1>@endsection
@section('content')
<div class="card"><div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Test Media Processing') }}</h5></div>
<div class="card-body">
  <p class="text-muted">{{ __('Checks the digital object of one record: that the file is in storage and readable, and which derivatives exist. Nothing is changed.') }}</p>
  <form method="post" action="{{ route('iiif.media-settings.test.run') }}">@csrf
    <div class="mb-3"><label for="object_id" class="form-label">{{ __('Object ID') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label><input type="number" name="object_id" id="object_id" class="form-control" min="1" required value="{{ old('object_id', $objectId ?? '') }}" placeholder="{{ __('Enter object ID to test') }}"></div>
    <button type="submit" class="btn atom-btn-white"><i class="fas fa-play me-1"></i>{{ __('Run Test') }}</button>
  </form>
  @isset($result)
    <div class="mt-4 alert alert-{{ ['success' => 'success', 'warning' => 'warning'][$result['status']] ?? 'danger' }}" role="status">{{ $result['message'] }}</div>
    @if($result['file'])
      <table class="table table-sm">
        @foreach($result['file'] as $label => $value)
          <tr><th scope="row" class="w-25">{{ $label }}</th><td>{{ $value }}</td></tr>
        @endforeach
        @foreach($result['derivatives'] as $derivative)
          <tr><th scope="row">{{ __('Derivative') }}</th><td>{{ $derivative['name'] }}
            <span class="badge bg-{{ $derivative['ok'] ? 'success' : 'danger' }}">{{ $derivative['ok'] ? __('Present') : __('Missing') }}</span></td></tr>
        @endforeach
      </table>
    @endif
  @endisset
</div></div>
@endsection
