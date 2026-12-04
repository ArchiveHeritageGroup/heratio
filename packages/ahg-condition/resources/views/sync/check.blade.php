{{--
  Condition sync (ConAss) - one synced assessment: the template fields as
  captured, photos with the app's annotations drawn, and the final reports
  that cover it. Staff only.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@extends('theme::layouts.1col')

@section('title', __('ConAss assessment'))
@section('body-class', 'admin condition')

@section('content')
<div class="container-fluid py-4">
  <p>
    @if ($slug)
      <a href="{{ url('/'.$slug) }}">&larr; {{ $title ?: __('Back to the record') }}</a>
      <span class="text-muted mx-2">|</span>
    @endif
    <a href="{{ route('condition.sync.index') }}">{{ __('Condition sync') }}</a>
  </p>
  <h1 class="h2 mb-1">{{ $title ?: __('Untitled record') }}</h1>
  <p class="text-muted mb-3">
    {{ __('Assessed :date by :who', ['date' => $check->check_date, 'who' => $check->checked_by ?: '-']) }}
    @if ($slug) &middot; <a href="{{ url('/'.$slug) }}">{{ __('Open the record') }}</a>@endif
    @if ($template) &middot; {{ __('Field dictionary :code version :v', ['code' => $template->code, 'v' => $template->version]) }}@endif
  </p>
  <p>
    <span class="badge bg-secondary">{{ __('Condition') }}: {{ $check->overall_condition ?? '-' }}</span>
    <span class="badge bg-secondary">{{ __('Treatment priority') }}: {{ $check->treatment_priority ?? '-' }}</span>
    @if ($link)<code class="ms-2 small">{{ $link->external_id }}</code>@endif
  </p>

  @foreach ($fields as $section => $rows)
    <h2 class="h5 mt-4">{{ $section }}</h2>
    <table class="table table-sm table-bordered">
      <tbody>
        @foreach ($rows as $f)
          @php($v = $f->field_value)
          @php($list = is_string($v) && str_starts_with(ltrim($v), '[') ? json_decode($v, true) : null)
          <tr><th class="w-25">{{ $f->field_label }}</th><td>{{ is_array($list) ? implode(', ', array_map('strval', $list)) : $v }}</td></tr>
        @endforeach
      </tbody>
    </table>
  @endforeach

  <h2 class="h5 mt-4">{{ __('Photos') }}</h2>
  <div class="row g-3">
    @forelse ($photos as $p)
      @php($marks = json_decode((string) $p->annotations, true) ?: [])
      <div class="col-md-6 col-xl-4">
        <figure class="mb-0">
          <div class="position-relative">
            <img src="{{ route('condition.sync.photo', $p->id) }}" alt="{{ $p->caption ?: __('Condition photo') }}" class="img-fluid w-100" loading="lazy">
            {{-- ConAss stores marks as fractions of the photo (0 to 1). --}}
            <svg class="position-absolute top-0 start-0 w-100 h-100" viewBox="0 0 1 1" preserveAspectRatio="none" aria-hidden="true" style="pointer-events:none">
              @foreach ($marks as $m)
                @php($pts = is_string($m['points_json'] ?? null) ? (json_decode($m['points_json'], true) ?: []) : (array) ($m['points'] ?? []))
                @if (($m['kind'] ?? '') === 'circle' && isset($m['x'], $m['y'], $m['r']))
                  <ellipse cx="{{ (float) $m['x'] }}" cy="{{ (float) $m['y'] }}" rx="{{ (float) $m['r'] }}" ry="{{ (float) $m['r'] * (($p->width && $p->height) ? $p->width / $p->height : 1) }}" fill="none" stroke="#ff2d2d" stroke-width="0.006" vector-effect="non-scaling-stroke"/>
                @elseif (($m['kind'] ?? '') === 'rectangle' && count($pts) === 2)
                  {{-- Two opposite corners, in either order. --}}
                  @php($xs = [(float) ($pts[0]['x'] ?? $pts[0][0] ?? 0), (float) ($pts[1]['x'] ?? $pts[1][0] ?? 0)])
                  @php($ys = [(float) ($pts[0]['y'] ?? $pts[0][1] ?? 0), (float) ($pts[1]['y'] ?? $pts[1][1] ?? 0)])
                  <rect x="{{ min($xs) }}" y="{{ min($ys) }}" width="{{ abs($xs[1] - $xs[0]) }}" height="{{ abs($ys[1] - $ys[0]) }}" fill="none" stroke="#ff2d2d" stroke-width="2" vector-effect="non-scaling-stroke"/>
                @elseif ($pts)
                  <polyline points="{{ implode(' ', array_map(fn ($pt) => (float) ($pt['x'] ?? $pt[0] ?? 0).','.(float) ($pt['y'] ?? $pt[1] ?? 0), $pts)) }}" fill="none" stroke="#ff2d2d" stroke-width="2" vector-effect="non-scaling-stroke"/>
                @endif
              @endforeach
            </svg>
            @foreach ($marks as $i => $m)
              @php($pts = is_string($m['points_json'] ?? null) ? (json_decode($m['points_json'], true) ?: []) : (array) ($m['points'] ?? []))
              @php($lx = $pts ? min(array_map(fn ($pt) => (float) ($pt['x'] ?? $pt[0] ?? 0), $pts)) : (float) ($m['x'] ?? 0) - (float) ($m['r'] ?? 0))
              @php($ly = $pts ? min(array_map(fn ($pt) => (float) ($pt['y'] ?? $pt[1] ?? 0), $pts)) : (float) ($m['y'] ?? 0) - (float) ($m['r'] ?? 0) * (($p->width && $p->height) ? $p->width / $p->height : 1))
              <span class="position-absolute badge bg-danger text-wrap text-start" style="left:{{ max(0, min(95, $lx * 100)) }}%;top:{{ max(0, min(95, $ly * 100)) }}%;max-width:40%;font-weight:normal">{{ $i + 1 }}@if (!empty($m['comment'])). {{ $m['comment'] }}@endif</span>
            @endforeach
          </div>
          <figcaption class="small mt-1">
            <strong>{{ $p->caption }}</strong> <span class="text-muted">{{ $p->photo_type }} {{ $p->photo_date }}</span>
            @foreach ($marks as $i => $m)
              @if (!empty($m['comment']))<div>{{ $i + 1 }}. {{ $m['comment'] }} <span class="text-muted">({{ $m['kind'] ?? '' }})</span></div>@endif
            @endforeach
          </figcaption>
        </figure>
      </div>
    @empty
      <p class="text-muted">{{ __('No photos.') }}</p>
    @endforelse
  </div>

  <h2 class="h5 mt-4">{{ __('Final reports') }}</h2>
  <ul>
    @forelse ($reports as $r)
      <li><a href="{{ route('condition.sync.report', $r->id) }}">{{ $r->title ?: $r->original_filename }}</a>
        <span class="text-muted">{{ $r->report_type }}, {{ $r->generated_at }}{{ $r->is_current ? '' : ', '.__('earlier version') }}</span></li>
    @empty
      <li class="text-muted">{{ __('No final report covers this assessment yet.') }}</li>
    @endforelse
  </ul>
</div>
@endsection
