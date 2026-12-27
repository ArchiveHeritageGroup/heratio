@extends('theme::layouts.1col')

@section('title', __('Hologram export') . ' - ' . ($title ?: __('3D Model')))
@section('body-class', 'hologram-export')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0"><i class="fas fa-cube me-2"></i>{{ __('Hologram export') }}</h1>
  <div>
    @if(\Illuminate\Support\Facades\Route::has('help.article'))
      <a href="{{ route('help.article', 'hologram-export-user-guide') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-question-circle me-1"></i>{{ __('Help') }}</a>
    @endif
    @if($slug)
      <a href="{{ url('/'.$slug) }}" class="btn btn-sm atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to record') }}</a>
    @endif
  </div>
</div>

<p class="text-muted">{{ $title }} - {{ $model->original_filename ?: $model->filename }}</p>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())
  <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif

<div class="row">
  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header fw-bold">{{ __('New export') }}</div>
      <div class="card-body">
        <form method="post" action="{{ route('ahg.3d.hologram.store', $model->id) }}" id="holo-form">
          @csrf
          <div class="mb-3">
            <label class="form-label" for="export_type">{{ __('Display') }}</label>
            <select class="form-select" name="export_type" id="export_type" required>
              @foreach($types as $code => $t)
                <option value="{{ $code }}" @selected(old('export_type') === $code)>{{ __($t['label']) }}</option>
              @endforeach
            </select>
          </div>

          <div class="holo-video">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label" for="resolution">{{ __('Resolution') }}</label>
                <select class="form-select" name="resolution" id="resolution">
                  @foreach($resolutions as $code => $r)
                    <option value="{{ $code }}" @selected(old('resolution', '720') === (string) $code)>{{ __($r['label']) }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-3 mb-3">
                <label class="form-label" for="duration">{{ __('Length (s)') }}</label>
                <input type="number" class="form-control" name="duration" id="duration" min="4" max="{{ $maxDuration }}" value="{{ old('duration', 20) }}">
              </div>
              <div class="col-md-3 mb-3">
                <label class="form-label" for="seconds_per_turn">{{ __('One turn (s)') }}</label>
                <input type="number" class="form-control" name="seconds_per_turn" id="seconds_per_turn" min="4" max="{{ $maxTurn }}" value="{{ old('seconds_per_turn', 10) }}">
              </div>
            </div>
            <div class="form-text mb-3">{{ __('The video holds whole turns, so it loops without a jump; the length is rounded to the nearest whole turn.') }}</div>
            <div class="mb-3">
              <label class="form-label" for="caption">{{ __('Caption (optional)') }}</label>
              <input type="text" class="form-control" name="caption" id="caption" maxlength="120" value="{{ old('caption') }}">
            </div>
            <div class="form-check mb-2">
              <input class="form-check-input" type="checkbox" name="add_credit" id="add_credit" value="1" @checked(old('add_credit'))>
              <label class="form-check-label" for="add_credit">{{ __('Show the credit line in the caption') }}</label>
            </div>
            <div class="form-check mb-3 holo-pyramid">
              <input type="hidden" name="reflect" value="0">
              <input class="form-check-input" type="checkbox" name="reflect" id="reflect" value="1" @checked(old('reflect', '1') === '1')>
              <label class="form-check-label" for="reflect">{{ __('Prepare the four views so the reflections read the right way round') }}</label>
            </div>
          </div>

          <div class="mb-3 holo-quilt">
            <label class="form-label" for="quilt_preset">{{ __('Light-field display') }}</label>
            <select class="form-select" name="quilt_preset" id="quilt_preset">
              @foreach($quiltPresets as $code => $p)
                <option value="{{ $code }}" @selected(old('quilt_preset') === $code)>{{ __($p['label']) }}</option>
              @endforeach
            </select>
            <div class="form-text">{{ __('A display not listed is not supported until its quilt layout is added in the Dropdown Manager.') }}</div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label" for="lighting">{{ __('Lighting') }}</label>
              <select class="form-select" name="lighting" id="lighting" required>
                @foreach($lighting as $code => $l)
                  <option value="{{ $code }}" @selected(old('lighting') === $code)>{{ __($l['label']) }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label" for="elevation">{{ __('Camera height (degrees)') }}</label>
              <input type="number" class="form-control" name="elevation" id="elevation" min="0" max="40" value="{{ old('elevation', 10) }}">
            </div>
          </div>

          <p class="small text-muted mb-3">{{ __('Background: always pure black.') }} {{ __('Credit line:') }} {{ $credit ?: __('none recorded') }}</p>
          <button type="submit" class="btn atom-btn-white"><i class="fas fa-play me-1"></i>{{ __('Queue export') }}</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card mb-3">
      <div class="card-header fw-bold">{{ __('Exports') }}</div>
      <div class="card-body p-0">
        @if(empty($exports))
          <p class="p-3 mb-0 text-muted">{{ __('No exports yet.') }}</p>
        @else
          <table class="table table-sm mb-0">
            <thead><tr><th>{{ __('Display') }}</th><th>{{ __('Status') }}</th><th>{{ __('Size') }}</th><th></th></tr></thead>
            <tbody>
            @foreach($exports as $x)
              <tr data-holo-status="{{ in_array($x->status, ['queued', 'rendering'], true) ? route('ahg.3d.hologram.status', $x->id) : '' }}">
                <td>{{ __($types[$x->export_type]['label'] ?? $x->export_type) }}<br><small class="text-muted">{{ $x->created_at }}</small></td>
                <td>
                  {{ __($statuses[$x->status]['label'] ?? $x->status) }}
                  @if($x->status === 'failed' && $x->error_message)<br><small class="text-danger">{{ \Illuminate\Support\Str::limit($x->error_message, 160) }}</small>@endif
                </td>
                <td>{{ $x->output_size ? number_format($x->output_size / 1048576, 1).' MB' : '' }}</td>
                <td class="text-end text-nowrap">
                  @if($x->status === 'done')
                    <a href="{{ route('ahg.3d.hologram.download', $x->id) }}" class="btn btn-sm atom-btn-white" title="{{ __('Download') }}"><i class="fas fa-download"></i></a>
                  @endif
                  @if($x->status !== 'rendering')
                    <form method="post" action="{{ route('ahg.3d.hologram.destroy', $x->id) }}" class="d-inline">
                      @csrf
                      <button type="submit" class="btn btn-sm atom-btn-white" title="{{ __('Delete') }}"><i class="fas fa-trash"></i></button>
                    </form>
                  @endif
                </td>
              </tr>
            @endforeach
            </tbody>
          </table>
        @endif
      </div>
    </div>
    <p class="small text-muted">{{ __('These files were checked by their file properties only (size, format, frame count). They have not been tested on hologram display hardware.') }}</p>
  </div>
</div>

<script nonce="{{ csp_nonce() }}">
(function () {
  var type = document.getElementById('export_type');
  function sync() {
    var v = type.value;
    document.querySelectorAll('.holo-video').forEach(function (el) { el.hidden = v === 'quilt_image'; });
    document.querySelectorAll('.holo-quilt').forEach(function (el) { el.hidden = v !== 'quilt_image'; });
    document.querySelectorAll('.holo-pyramid').forEach(function (el) { el.hidden = v !== 'pyramid'; });
  }
  type.addEventListener('change', sync);
  sync();

  var rows = document.querySelectorAll('tr[data-holo-status]:not([data-holo-status=""])');
  if (!rows.length) { return; }
  var timer = setInterval(function () {
    rows.forEach(function (row) {
      fetch(row.getAttribute('data-holo-status'), {headers: {'Accept': 'application/json'}})
        .then(function (r) { return r.json(); })
        .then(function (j) { if (j.status === 'done' || j.status === 'failed') { clearInterval(timer); location.reload(); } })
        .catch(function () {});
    });
  }, 10000);
})();
</script>
@endsection
