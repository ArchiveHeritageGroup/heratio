{{-- heratio#1798 - one kept lens result, as a table or a graph, checked again for whoever looks. --}}
@extends('theme::layouts.1col')
@section('title', __('Lens result'))

@section('content')
<div class="container-fluid py-3">
  <h1 class="h4">{{ __('Lens result') }}@if ($lens) - {{ $lens->title }}@endif</h1>
  <p class="text-muted small mb-1">{{ __('Result :id, revision :n, finished :when.', ['id' => $run->uuid, 'n' => $run->revision_number, 'when' => $run->finished_at]) }}</p>
  @if ($run->status === 'partial')
    <div class="alert alert-warning" role="status">{{ __('Partial: the run reached its limit (:limit) before it followed everything it was asked to.', ['limit' => $run->stopped]) }}</div>
  @endif
  <p class="small">{{ __('Shown under your own read rights: anything you may not see is left out.') }}</p>

  <nav aria-label="{{ __('Result views') }}" class="mb-3">
    <ul class="nav nav-tabs">
      <li class="nav-item"><a class="nav-link @if ($view === 'table') active @endif" @if ($view === 'table') aria-current="page" @endif href="{{ route('ric.lenses.result', $run->uuid) }}">{{ __('Table') }}</a></li>
      <li class="nav-item"><a class="nav-link @if ($view === 'graph') active @endif" @if ($view === 'graph') aria-current="page" @endif href="{{ route('ric.lenses.graph', $run->uuid) }}">{{ __('Graph') }}</a></li>
      @if ($mayManage)<li class="nav-item ms-auto"><a class="nav-link" href="{{ route('ric.lenses.show', $run->lens_id) }}">{{ __('Back to the lens') }}</a></li>@endif
    </ul>
  </nav>

  @if ($view === 'graph')
    <div id="lens-graph" role="img" aria-label="{{ __('Graph of :n entities and :m relations. The same result is in the Table view.', ['n' => count($result['nodes']), 'm' => count($result['edges'])]) }}"
         style="height:560px;border:1px solid #dee2e6;border-radius:4px"></div>
    <p class="small mt-2"><a href="{{ route('ric.lenses.result', $run->uuid) }}">{{ __('Read this result as a table') }}</a></p>
  @else
    <table class="table table-sm table-striped">
      <caption>{{ __('Entities (:n)', ['n' => count($result['nodes'])]) }}</caption>
      <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Type') }}</th><th scope="col">{{ __('Steps from a starting point') }}</th><th scope="col">{{ __('Identifier') }}</th></tr></thead>
      <tbody>
      @forelse ($result['nodes'] as $n)
        <tr>
          <th scope="row">@if ($n['slug'])<a href="{{ url('/'.$n['slug']) }}">{{ $n['label'] }}</a>@else{{ $n['label'] }}@endif</th>
          <td>{{ $n['class'] }}</td>
          <td>{{ $n['depth'] }}</td>
          <td><code>{{ $n['iri'] }}</code></td>
        </tr>
      @empty
        <tr><td colspan="4">{{ __('Nothing you may see was found.') }}</td></tr>
      @endforelse
      </tbody>
    </table>

    <table class="table table-sm table-striped">
      <caption>{{ __('Relations (:n)', ['n' => count($result['edges'])]) }}</caption>
      <thead><tr><th scope="col">{{ __('Subject') }}</th><th scope="col">{{ __('Relation') }}</th><th scope="col">{{ __('Object') }}</th><th scope="col">{{ __('Assertion kind') }}</th><th scope="col">{{ __('Review status') }}</th></tr></thead>
      <tbody>
      @forelse ($result['edges'] as $e)
        <tr>
          <td>{{ $e['subject_label'] }}</td>
          <td>{{ $predicates[$e['predicate']] ?? \AhgRic\Lens\LensDefinition::prefixed($e['predicate']) }}</td>
          <td>{{ $e['object_label'] }}</td>
          <td>{{ $e['kind'] }}</td>
          <td>{{ $e['status'] }}</td>
        </tr>
      @empty
        <tr><td colspan="5">{{ __('No relations.') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  @endif
</div>
@endsection

@if ($view === 'graph')
@push('js')
@php
  $graphNodes = array_map(fn ($n) => ['data' => ['id' => 'n'.$n['id'], 'label' => $n['label'], 'seed' => $n['depth'] === 0 ? 1 : 0]], $result['nodes']);
  $graphEdges = array_map(fn ($e) => ['data' => ['id' => $e['id'], 'source' => 'n'.$e['subject'], 'target' => 'n'.$e['object'], 'label' => $predicates[$e['predicate']] ?? $e['predicate']]], $result['edges']);
@endphp
<script src="/vendor/ahg-ric/js/cytoscape.min.js"></script>
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var nodes = {!! json_encode($graphNodes, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
  var edges = {!! json_encode($graphEdges, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
  if (typeof cytoscape === 'undefined') { return; }
  cytoscape({
    container: document.getElementById('lens-graph'),
    elements: nodes.concat(edges),
    layout: { name: nodes.length > 60 ? 'grid' : 'cose', animate: false },
    style: [
      { selector: 'node', style: { 'label': 'data(label)', 'font-size': 10, 'background-color': '#10373E', 'color': '#262626', 'text-wrap': 'ellipsis', 'text-max-width': 140 } },
      { selector: 'node[seed = 1]', style: { 'background-color': '#E1B34F', 'border-width': 2, 'border-color': '#10373E' } },
      { selector: 'edge', style: { 'label': 'data(label)', 'font-size': 8, 'curve-style': 'bezier', 'target-arrow-shape': 'triangle', 'width': 1.5, 'line-color': '#8a9a9c', 'target-arrow-color': '#8a9a9c' } }
    ]
  });
})();
</script>
@endpush
@endif
