@extends('theme::layouts.1col')

@section('title', __('3D kiosk: :name', ['name' => $kiosk->name]))
@section('body-class', 'settings model3d kiosks')

@section('content')
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1><i class="fas fa-desktop me-2" aria-hidden="true"></i>{{ $kiosk->name }}</h1>
    <div class="d-flex gap-2">
      @if($kiosk->is_active)<a class="btn atom-btn-white" href="{{ route('ahg.3d.kiosk.show', $kiosk->slug) }}" target="_blank" rel="noopener"><i class="fas fa-play me-1" aria-hidden="true"></i>{{ __('Open kiosk') }}</a>@endif
      <a class="btn atom-btn-white" href="{{ route('admin.3d-models.kiosks') }}">{{ __('All kiosks') }}</a>
    </div>
  </div>

  @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
  @if($errors->has('digital_object_id'))<div class="alert alert-danger" role="alert">{{ $errors->first('digital_object_id') }}</div>@endif

  @if($kiosk->is_active)
    <p class="small">{{ __('Kiosk address (open it full screen on the gallery computer):') }} <code>{{ route('ahg.3d.kiosk.show', $kiosk->slug) }}</code></p>
  @endif

  <div class="row">
    <div class="col-lg-7">
      <form method="POST" action="{{ route('admin.3d-models.kiosks.update', $kiosk->id) }}" class="card mb-4">
        @csrf
        <div class="card-header fw-semibold" style="background:var(--ahg-primary);color:#fff;">{{ __('Calibration and behaviour') }}</div>
        <div class="card-body">
          @include('ahg-3d-model::kiosk._form')
          <p class="form-text mt-3 mb-0">{{ __('Measure the visible picture area, not the frame. The webcam is assumed to sit at the top centre of the screen.') }}</p>
        </div>
        <div class="card-footer text-end"><button type="submit" class="btn atom-btn-white"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('Save') }}</button></div>
      </form>
      <form method="POST" action="{{ route('admin.3d-models.kiosks.delete', $kiosk->id) }}" data-confirm="{{ __('Delete this kiosk and its playlist?') }}">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>{{ __('Delete kiosk') }}</button>
      </form>
    </div>

    <div class="col-lg-5">
      <div class="card mb-4">
        <div class="card-header fw-semibold" style="background:var(--ahg-primary);color:#fff;">{{ __('Playlist') }}</div>
        @if($items->isEmpty())
          <div class="card-body"><p class="text-muted mb-0">{{ __('No objects yet.') }}</p></div>
        @else
          <ol class="list-group list-group-flush list-group-numbered">
            @foreach($items as $it)
              <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                <div class="me-auto">{{ $it->title ?: $it->name }}<div class="small text-muted">{{ $it->name }}</div></div>
                <form method="POST" action="{{ route('admin.3d-models.kiosks.items.move', [$kiosk->id, $it->id]) }}">@csrf<input type="hidden" name="direction" value="up"><button type="submit" class="btn btn-sm atom-btn-white" title="{{ __('Move up') }}"><i class="fas fa-arrow-up" aria-hidden="true"></i><span class="visually-hidden">{{ __('Move up') }}</span></button></form>
                <form method="POST" action="{{ route('admin.3d-models.kiosks.items.move', [$kiosk->id, $it->id]) }}">@csrf<input type="hidden" name="direction" value="down"><button type="submit" class="btn btn-sm atom-btn-white" title="{{ __('Move down') }}"><i class="fas fa-arrow-down" aria-hidden="true"></i><span class="visually-hidden">{{ __('Move down') }}</span></button></form>
                <form method="POST" action="{{ route('admin.3d-models.kiosks.items.delete', [$kiosk->id, $it->id]) }}">@csrf<button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Remove') }}"><i class="fas fa-times" aria-hidden="true"></i><span class="visually-hidden">{{ __('Remove') }}</span></button></form>
              </li>
            @endforeach
          </ol>
        @endif
        <form method="POST" action="{{ route('admin.3d-models.kiosks.items.add', $kiosk->id) }}" class="card-body border-top">
          @csrf
          <label class="form-label" for="k-add">{{ __('Add a 3D model or Gaussian splat') }}</label>
          <select class="form-select mb-2" id="k-add" name="digital_object_id" required>
            <option value="">{{ __('Choose...') }}</option>
            @foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->title ?: $c->name }} ({{ $c->name }})</option>@endforeach
          </select>
          <button type="submit" class="btn btn-sm atom-btn-white"><i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('Add to playlist') }}</button>
          <p class="form-text mb-0">{{ __('Only objects that the public may see are shown on the kiosk.') }}</p>
        </form>
      </div>
    </div>
  </div>
@endsection
