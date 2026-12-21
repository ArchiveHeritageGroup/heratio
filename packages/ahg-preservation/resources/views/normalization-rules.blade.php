@extends('theme::layouts.1col')
@section('title', 'Normalization Rules')
@section('body-class', 'admin preservation')

@section('content')
<div class="row">
  <div class="col-md-3">@include('ahg-preservation::_menu')</div>
  <div class="col-md-9">
    <div class="d-flex justify-content-between align-items-center mb-3">
      <h1 class="mb-0"><i class="fas fa-list-check me-2"></i>{{ __('Normalization Rules') }}</h1>
      <a href="{{ route('preservation.conversion') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sync-alt me-1"></i>{{ __('Conversions') }}</a>
    </div>
    <p class="text-muted">{{ __('The format policy registry: each rule maps a source format to a preservation master or access copy and the tool that produces it. Used automatically on ingest (when Normalize is ticked) and by the ahg:normalize-existing command.') }}</p>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

    {{-- #1385 Phase 4 - tool-dependency preflight / health surface --}}
    <div class="card mb-4">
      <div class="card-header d-flex align-items-center"><i class="fas fa-stethoscope me-2"></i><strong>{{ __('Tool availability (this host)') }}</strong></div>
      <div class="card-body">
        @if(($missingToolRules ?? 0) > 0)
        <div class="alert alert-warning py-2 mb-3">
          <i class="fas fa-triangle-exclamation me-1"></i>
          <strong>{{ $missingToolRules }}</strong> {{ __('active rule(s) reference a tool that is not installed on this host - those formats are silently skipped on ingest.') }}
        </div>
        @endif
        <div class="d-flex flex-wrap gap-2">
          @foreach(($toolHealth ?? []) as $tool => $h)
          <span class="badge bg-{{ $h['available'] ? 'success' : 'danger' }} d-inline-flex align-items-center">
            <i class="fas fa-{{ $h['available'] ? 'check' : 'xmark' }} me-1"></i>
            {{ $tool }} <span class="opacity-75 ms-1">({{ $h['bin'] ?? '?' }})</span>
          </span>
          @endforeach
        </div>
        <p class="text-muted small mb-0 mt-2">{{ __('Install any missing binaries (ImageMagick / FFmpeg / Ghostscript / LibreOffice) on the worker host, then refresh.') }}</p>
      </div>
    </div>

    <div class="card mb-4">
      <div class="card-header"><strong>{{ __('Add rule') }}</strong></div>
      <div class="card-body">
        <form method="post" action="{{ route('preservation.normalization-rules.store') }}" class="row g-2 align-items-end">
          @csrf
          <div class="col-md-3">
            <label class="form-label small mb-0">{{ __('Source MIME') }}</label>
            <input name="source_mime" class="form-control form-control-sm" placeholder="{{ __('image/jpeg') }}">
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-0">{{ __('Purpose') }}</label>
            <select name="purpose" class="form-select form-select-sm">
              <option value="preservation">{{ __('preservation') }}</option>
              <option value="access">{{ __('access') }}</option>
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-0">{{ __('Target format') }}</label>
            <input name="target_format" class="form-control form-control-sm" placeholder="TIFF" required>
          </div>
          <div class="col-md-1">
            <label class="form-label small mb-0">{{ __('Ext') }}</label>
            <input name="target_ext" class="form-control form-control-sm" placeholder="{{ __('tiff') }}" required>
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-0">{{ __('Target MIME') }}</label>
            <input name="target_mime" class="form-control form-control-sm" placeholder="{{ __('image/tiff') }}">
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-0">{{ __('Tool') }}</label>
            <select name="tool" class="form-select form-select-sm">
              @foreach(['imagemagick','ghostscript','ffmpeg','libreoffice'] as $t)
                <option value="{{ strtolower($t) }}">{{ $t }}</option>
              @endforeach
            </select>
          </div>
          <div class="col-md-2">
            <label class="form-label small mb-0">{{ __('PRONOM (opt)') }}</label>
            <input name="source_pronom" class="form-control form-control-sm" placeholder="{{ __('fmt/43') }}">
          </div>
          <div class="col-md-1">
            <label class="form-label small mb-0">{{ __('Priority') }}</label>
            <input name="priority" type="number" value="100" class="form-control form-control-sm">
          </div>
          <div class="col-md-2 form-check ms-2">
            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="add_active" checked>
            <label class="form-check-label small" for="add_active">{{ __('Active') }}</label>
          </div>
          <div class="col-md-2">
            <button class="btn btn-primary btn-sm w-100"><i class="fas fa-plus me-1"></i>{{ __('Add') }}</button>
          </div>
        </form>
      </div>
    </div>

    <table class="table table-sm table-hover align-middle">
      <thead>
        <tr>
          <th>{{ __('Source') }}</th><th>{{ __('Purpose') }}</th><th>{{ __('Target') }}</th>
          <th>{{ __('Tool') }}</th><th>{{ __('Prio') }}</th><th>{{ __('Active') }}</th><th class="text-end">{{ __('Actions') }}</th>
        </tr>
      </thead>
      <tbody>
        @forelse($rules as $r)
        <tr>
          <td><code>{{ $r->source_mime ?: $r->source_pronom ?: '-' }}</code></td>
          <td><span class="badge bg-{{ $r->purpose === 'access' ? 'info' : 'success' }}">{{ $r->purpose }}</span></td>
          <td>{{ $r->target_format }} <span class="text-muted">.{{ $r->target_ext }}</span></td>
          <td>
            {{ $r->tool }}
            @if(! ($r->tool_available ?? true))
              <i class="fas fa-triangle-exclamation text-danger ms-1" title="{{ __('Tool not installed on this host') }}"></i>
            @endif
          </td>
          <td>{{ $r->priority }}</td>
          <td>@if($r->is_active)<span class="badge bg-success">{{ __('yes') }}</span>@else<span class="badge bg-secondary">{{ __('no') }}</span>@endif</td>
          <td class="text-end text-nowrap">
            <button type="button" class="btn btn-outline-primary btn-sm" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}" data-bs-toggle="collapse" data-bs-target="#rule-edit-{{ $r->id }}" aria-expanded="false" aria-controls="rule-edit-{{ $r->id }}"><i class="fas fa-pencil-alt"></i></button>
            <form method="post" action="{{ route('preservation.normalization-rules.toggle', $r->id) }}" class="d-inline">@csrf
              <button class="btn btn-outline-secondary btn-sm" title="{{ __('Toggle') }}"><i class="fas fa-power-off"></i></button>
            </form>
            <form method="post" action="{{ route('preservation.normalization-rules.delete', $r->id) }}" class="d-inline" onsubmit="return confirm('{{ __('Delete this rule?') }}')">@csrf
              <button class="btn btn-outline-danger btn-sm" title="{{ __('Delete') }}"><i class="fas fa-trash"></i></button>
            </form>
          </td>
        </tr>
        <tr class="collapse" id="rule-edit-{{ $r->id }}">
          <td colspan="7">
            <form method="post" action="{{ route('preservation.normalization-rules.update', $r->id) }}" class="row g-2 align-items-end">
              @csrf
              <div class="col-md-3">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-mime">{{ __('Source MIME') }}</label>
                <input id="rule-{{ $r->id }}-mime" name="source_mime" maxlength="100" value="{{ $r->source_mime }}" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-pronom">{{ __('PRONOM (opt)') }}</label>
                <input id="rule-{{ $r->id }}-pronom" name="source_pronom" maxlength="50" value="{{ $r->source_pronom }}" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-purpose">{{ __('Purpose') }}</label>
                <select id="rule-{{ $r->id }}-purpose" name="purpose" class="form-select form-select-sm">
                  <option value="preservation" @selected($r->purpose === 'preservation')>{{ __('preservation') }}</option>
                  <option value="access" @selected($r->purpose === 'access')>{{ __('access') }}</option>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-format">{{ __('Target format') }}</label>
                <input id="rule-{{ $r->id }}-format" name="target_format" maxlength="50" value="{{ $r->target_format }}" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-1">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-ext">{{ __('Ext') }}</label>
                <input id="rule-{{ $r->id }}-ext" name="target_ext" maxlength="12" value="{{ $r->target_ext }}" class="form-control form-control-sm" required>
              </div>
              <div class="col-md-2">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-tmime">{{ __('Target MIME') }}</label>
                <input id="rule-{{ $r->id }}-tmime" name="target_mime" maxlength="100" value="{{ $r->target_mime }}" class="form-control form-control-sm">
              </div>
              <div class="col-md-2">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-tool">{{ __('Tool') }}</label>
                <select id="rule-{{ $r->id }}-tool" name="tool" class="form-select form-select-sm">
                  @foreach(['imagemagick','ghostscript','ffmpeg','libreoffice'] as $t)
                    <option value="{{ $t }}" @selected($r->tool === $t)>{{ $t }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label small mb-0" for="rule-{{ $r->id }}-priority">{{ __('Priority') }}</label>
                <input id="rule-{{ $r->id }}-priority" name="priority" type="number" min="1" max="9999" value="{{ $r->priority }}" class="form-control form-control-sm">
              </div>
              <div class="col-md-2 form-check ms-2">
                <input type="checkbox" name="is_active" value="1" class="form-check-input" id="rule-{{ $r->id }}-active" @checked($r->is_active)>
                <label class="form-check-label small" for="rule-{{ $r->id }}-active">{{ __('Active') }}</label>
              </div>
              <div class="col-md-2">
                <button class="btn btn-primary btn-sm w-100">{{ __('Save') }}</button>
              </div>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center text-muted py-3">{{ __('No rules yet.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
