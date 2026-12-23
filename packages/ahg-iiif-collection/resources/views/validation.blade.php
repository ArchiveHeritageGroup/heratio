@extends('theme::layouts.1col')
@section('title', __('IIIF validation'))
@section('body-class', 'admin iiif')
@section('title-block')<h1>{{ __('IIIF validation') }}</h1>@endsection
@php
  $checkLabels = [
    'derivatives_exist' => __('Image files on disk'),
    'label_present' => __('Manifest label'),
    'has_canvases' => __('Canvases with images'),
    'thumbnail_present' => __('Thumbnail'),
    'rights_present' => __('Rights statement'),
    'required_statement' => __('Attribution'),
    'image_service' => __('Image server'),
  ];
  $levelLabels = ['required' => __('Required'), 'recommended' => __('Recommended'), 'health' => __('Health')];
  $tone = ['passed' => 'success', 'warning' => 'warning', 'failed' => 'danger'];
  $statusLabels = ['passed' => __('Passed'), 'warning' => __('Warning'), 'failed' => __('Failed')];
  $r = $summary['records'];
@endphp
@section('content')
  @if(session('notice'))<div class="alert alert-success" role="status">{{ session('notice') }}</div>@endif

  <p class="text-muted">{{ __('Checks that each record\'s IIIF manifest is complete and that its image files and the image server are there. A failed required check means viewers cannot show the record properly; a warning means something recommended is missing.') }}</p>

  @if($v = session('validated'))
    <div class="card mb-4 border-{{ $tone[$v['status']] }}" id="validated">
      <div class="card-header fw-semibold">
        {{ __('Result for :record', ['record' => $v['ref']]) }}
        <span class="badge bg-{{ $tone[$v['status']] }} ms-2">{{ $statusLabels[$v['status']] }}</span>
        @if($v['slug'])<a href="{{ url('/'.$v['slug']) }}" class="ms-2 small">{{ __('Open record') }}</a>@endif
      </div>
      <ul class="list-group list-group-flush">
        @foreach($v['checks'] as $c => $res)
          <li class="list-group-item d-flex gap-2"><span class="badge bg-{{ $tone[$res['status']] }} align-self-start">{{ $statusLabels[$res['status']] }}</span><span><strong>{{ $checkLabels[$c] ?? $c }}</strong> - {{ $res['details'] }}</span></li>
        @endforeach
      </ul>
    </div>
  @endif

  <div class="row g-3 mb-4">
    @foreach([['total', __('Records checked'), 'secondary'], ['passed', __('Passed'), 'success'], ['warning', __('With warnings'), 'warning'], ['failed', __('Failed'), 'danger']] as [$k, $label, $t])
      <div class="col-6 col-md-3"><div class="card text-center h-100 border-{{ $t }}"><div class="card-body py-3"><div class="fs-3 fw-bold">{{ (int) ($r->$k ?? 0) }}</div><div class="text-muted small">{{ $label }}</div></div></div></div>
    @endforeach
  </div>
  <p class="small text-muted">{{ __('Last run: :when. Records with image files not checked yet: :n.', ['when' => $r->last_run ?? __('never'), 'n' => $summary['unchecked']]) }}</p>

  <div class="row g-3 mb-4">
    <div class="col-md-7">
      <form method="post" action="{{ route('iiif.validation.run') }}" class="card card-body">
        @csrf
        <label class="form-label fw-semibold" for="iiif-record">{{ __('Check one record') }}</label>
        <div class="input-group">
          <input type="text" class="form-control @error('record') is-invalid @enderror" id="iiif-record" name="record" value="{{ old('record') }}" placeholder="{{ __('Identifier, slug or object ID') }}" required maxlength="255">
          <button type="submit" class="btn atom-btn-white">{{ __('Validate') }}</button>
          @error('record')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
      </form>
    </div>
    <div class="col-md-5">
      <form method="post" action="{{ route('iiif.validation.unchecked') }}" class="card card-body">
        @csrf
        <span class="fw-semibold mb-2">{{ __('Check records not checked yet') }}</span>
        <button type="submit" class="btn atom-btn-white" @disabled($summary['unchecked'] === 0)>{{ __('Validate the next 50') }}</button>
        <span class="form-text">{{ __('For all of them, run: php artisan ahg:iiif-validate') }}</span>
      </form>
    </div>
  </div>

  <h2 class="h5">{{ __('Checks') }}</h2>
  <div class="table-responsive mb-4">
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('Check') }}</th><th>{{ __('Level') }}</th><th>{{ __('Failed') }}</th><th>{{ __('Warnings') }}</th></tr></thead>
      <tbody>
        @foreach($checks as $c => $level)
          <tr><td>{{ $checkLabels[$c] }}</td><td>{{ $levelLabels[$level] }}</td><td>{{ (int) ($summary['byCheck'][$c]['failed'] ?? 0) }}</td><td>{{ (int) ($summary['byCheck'][$c]['warning'] ?? 0) }}</td></tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <h2 class="h5">{{ __('Recent problems') }}</h2>
  @if($summary['problems']->isEmpty())
    <p class="text-muted">{{ __('No failures or warnings.') }}</p>
  @else
    <div class="table-responsive">
      <table class="table table-bordered table-sm align-middle">
        <thead><tr><th>{{ __('Record') }}</th><th>{{ __('Check') }}</th><th>{{ __('Result') }}</th><th>{{ __('Details') }}</th><th>{{ __('Checked') }}</th></tr></thead>
        <tbody>
          @foreach($summary['problems'] as $p)
            <tr>
              <td>@if($p->slug)<a href="{{ url('/'.$p->slug) }}">{{ $p->title ?: $p->identifier ?: $p->slug }}</a>@else{{ $p->object_id }}@endif @if($p->identifier)<br><span class="small text-muted">{{ $p->identifier }}</span>@endif</td>
              <td>{{ $checkLabels[$p->validation_type] ?? $p->validation_type }}</td>
              <td><span class="badge bg-{{ $tone[$p->status] ?? 'secondary' }}">{{ $statusLabels[$p->status] ?? $p->status }}</span></td>
              <td class="small">{{ $p->details }}</td>
              <td class="text-nowrap small">{{ $p->validated_at }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @endif
@endsection
