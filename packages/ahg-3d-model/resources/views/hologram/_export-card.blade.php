{{--
  heratio#1859 - "Hologram export" card on a record with a 3D model.
  Include with ['objectId' => <io id>]. Renders nothing for guests, for records
  without a 3D model, or when exports are switched off. A signed-in user who
  may not export (rights or access) sees the reason instead of the link.
--}}
@auth
@php
  $__holoSvc = app(\Ahg3dModel\Services\Hologram\HologramExportService::class);
  $__holoModel = ($objectId ?? null) && $__holoSvc->enabled()
      ? \Illuminate\Support\Facades\DB::table('object_3d_model')->where('object_id', (int) $objectId)->orderByDesc('is_primary')->orderBy('id')->first()
      : null;
  [$__holoOk, $__holoWhy] = $__holoModel ? $__holoSvc->mayExport($__holoModel, auth()->user()) : [false, ''];
@endphp
@if($__holoModel)
  <div class="card mb-3">
    <div class="card-header fw-bold"><i class="fas fa-cube me-1"></i> {{ __('Hologram export') }}</div>
    <div class="card-body small">
      @if($__holoOk)
        <p class="mb-2">{{ __('Turntable videos on black for a Pepper\'s ghost glass, a four-sided pyramid or an LED fan, and a light-field quilt image.') }}</p>
        <a href="{{ route('ahg.3d.hologram.index', $__holoModel->id) }}" class="btn btn-sm atom-btn-white"><i class="fas fa-film me-1"></i>{{ __('Export for hologram display') }}</a>
      @else
        <p class="mb-0 text-muted">{{ $__holoWhy }}</p>
      @endif
    </div>
  </div>
@endif
@endauth
