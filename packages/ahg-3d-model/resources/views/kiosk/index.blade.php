@extends('theme::layouts.1col')

@section('title', __('3D kiosks'))
@section('body-class', 'settings model3d kiosks')

@section('content')
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h1><i class="fas fa-desktop me-2" aria-hidden="true"></i>{{ __('3D kiosks') }}</h1>
      <p class="text-muted mb-0">{{ __('Gallery screens that show 3D objects in window mode: the view follows the visitor\'s head so objects appear to come out of the screen.') }}</p>
    </div>
    <a href="{{ route('admin.3d-models.settings') }}" class="btn atom-btn-white"><i class="fas fa-cog me-1" aria-hidden="true"></i>{{ __('3D settings') }}</a>
  </div>

  @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

  <div class="card mb-4">
    <div class="card-header fw-semibold" style="background:var(--ahg-primary);color:#fff;">{{ __('Kiosks') }}</div>
    @if($kiosks->isEmpty())
      <div class="card-body"><p class="mb-0 text-muted">{{ __('No kiosks yet. Create one below.') }}</p></div>
    @else
      <table class="table table-sm mb-0">
        <caption class="visually-hidden">{{ __('3D kiosks') }}</caption>
        <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Screen') }}</th><th scope="col">{{ __('Objects') }}</th><th scope="col">{{ __('Status') }}</th><th scope="col"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead>
        <tbody>
          @foreach($kiosks as $k)
            <tr>
              <td><a href="{{ route('admin.3d-models.kiosks.edit', $k->id) }}">{{ $k->name }}</a></td>
              <td>{{ rtrim(rtrim((string) $k->screen_width_cm, '0'), '.') }} &times; {{ rtrim(rtrim((string) $k->screen_height_cm, '0'), '.') }} cm</td>
              <td>{{ $k->item_count }}</td>
              <td>{{ $k->is_active ? __('Active') : __('Off') }}</td>
              <td class="text-end">
                @if($k->is_active)<a class="btn btn-sm atom-btn-white" href="{{ route('ahg.3d.kiosk.show', $k->slug) }}" target="_blank" rel="noopener">{{ __('Open kiosk') }}</a>@endif
                <a class="btn btn-sm atom-btn-white" href="{{ route('admin.3d-models.kiosks.edit', $k->id) }}">{{ __('Edit') }}</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>

  <form method="POST" action="{{ route('admin.3d-models.kiosks.store') }}" class="card">
    @csrf
    <div class="card-header fw-semibold" style="background:var(--ahg-primary);color:#fff;">{{ __('New kiosk') }}</div>
    <div class="card-body">@include('ahg-3d-model::kiosk._form')</div>
    <div class="card-footer text-end"><button type="submit" class="btn atom-btn-white"><i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('Create kiosk') }}</button></div>
  </form>
@endsection
