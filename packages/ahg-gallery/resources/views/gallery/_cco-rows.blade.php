{{-- Rows of CCO fields for one section of the artwork page. Expects $rows (label => value, from CcoShowFields::rows). --}}
@foreach($rows as $ccoLabel => $ccoValue)
  <div class="field text-break row g-0">
    <h3 class="h6 lh-base m-0 text-muted col-3 border-end text-end p-2">{{ $ccoLabel }}</h3>
    <div class="col-9 p-2">{!! nl2br(e($ccoValue)) !!}</div>
  </div>
@endforeach
