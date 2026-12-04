{{--
  "Open in Graph Explorer" button. The RiC panels linked to /explorer, which no
  route serves (404). This opens the public graph explorer on the page's own
  node, or on its landing page for kinds the explorer has no node type for.

  @include('ahg-ric::_graph-explorer-link', ['gxType' => 'record'])   record | actor | term | null
  @include('ahg-ric::_graph-explorer-link', ['resourceId' => $id])     type and slug from the object
  Optional: 'gxSlug' (default: the last segment of the page address),
            'gxClass' (button classes), 'gxLabel'.

  Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
  This file is part of Heratio. AGPL-3.0-or-later.
--}}
@php
  $gxType = $gxType ?? null;
  $gxSlug = $gxSlug ?? null;
  if (! empty($resourceId)) {
      $gxClassName = \Illuminate\Support\Facades\DB::table('object')->where('id', (int) $resourceId)->value('class_name');
      $gxType = match (true) {
          $gxClassName === 'QubitInformationObject' => 'record',
          in_array($gxClassName, ['QubitActor', 'QubitRepository', 'QubitDonor', 'QubitRightsHolder'], true) => 'actor',
          $gxClassName === 'QubitTerm' => 'term',
          default => null,
      };
      $gxSlug = $gxType ? \Illuminate\Support\Facades\DB::table('slug')->where('object_id', (int) $resourceId)->value('slug') : null;
  }
  if ($gxType && ! $gxSlug) {
      $gxSlug = \Illuminate\Support\Arr::last(explode('/', trim(request()->path(), '/')));
  }
  $gxHref = null;
  if ($gxType && $gxSlug && preg_match('/^[A-Za-z0-9][A-Za-z0-9\-_]*$/', $gxSlug) && \Illuminate\Support\Facades\Route::has('graph-explorer.show')) {
      $gxHref = route('graph-explorer.show', ['type' => $gxType, 'slug' => $gxSlug]);
  } elseif (\Illuminate\Support\Facades\Route::has('graph-explorer.index')) {
      $gxHref = route('graph-explorer.index');
  }
@endphp
@if ($gxHref)
<a href="{{ $gxHref }}" class="{{ $gxClass ?? 'btn btn-sm btn-outline-success w-100 mb-2' }}"><i class="fas fa-project-diagram me-1"></i>{{ $gxLabel ?? __('Open in Graph Explorer') }}</a>
@endif
