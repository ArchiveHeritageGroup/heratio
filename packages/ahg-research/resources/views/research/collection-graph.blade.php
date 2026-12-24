{{-- heratio#1791: relation graph of a research collection (evidence set) --}}
@extends('theme::layouts.2col')
@section('sidebar')@include('research::research._sidebar', ['sidebarActive' => 'collections'])@endsection
@section('title', __('Relation graph').' - '.($collection->name ?? ''))
@section('content')

<nav aria-label="{{ __('breadcrumb') }}">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('research.dashboard') }}">{{ __('Research') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('research.collections') }}">{{ __('Evidence Sets') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ url('/research/viewCollection?id='.$collection->id) }}">{{ $collection->name }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Relation graph') }}</li>
  </ol>
</nav>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h1 class="h2 mb-0">{{ __('Relation graph') }}</h1>
  <div class="d-flex gap-2 align-items-center flex-wrap">
    <label for="nodeSearch" class="visually-hidden">{{ __('Search nodes') }}</label>
    <input type="search" id="nodeSearch" class="form-control form-control-sm" style="width:180px;" placeholder="{{ __('Search nodes...') }}">
    <div class="form-check form-switch mb-0">
      <input class="form-check-input" type="checkbox" id="showAssertions">
      <label class="form-check-label small" for="showAssertions">{{ __('Show my assertions') }}</label>
    </div>
    <a id="graphmlLink" href="{{ route('research.collections.graph.graphml', $collection->id) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-download me-1"></i>{{ __('GraphML') }}</a>
  </div>
</div>

<p class="text-muted small">{{ __('The records in this evidence set, the authority records, subjects, places and genres linked to them, and the records they relate to, as recorded in the catalogue. Only records you are allowed to see are shown.') }}</p>

<div id="graphNotice" class="alert alert-info small py-2 d-none" role="status"></div>

<div class="card mb-3">
  <div class="card-body py-2">
    <div class="d-flex flex-wrap align-items-center gap-3" id="legend" aria-label="{{ __('Node types') }}"></div>
    <fieldset class="mt-2">
      <legend class="small text-muted mb-1 fs-6">{{ __('Relationship types') }}</legend>
      <div class="d-flex flex-wrap gap-3" id="edgeTypes"></div>
    </fieldset>
  </div>
</div>

<div class="row">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-body p-0 position-relative">
        <div id="graphContainer" style="width:100%; height:600px; background:#fafafa;" role="img" aria-label="{{ __('Relation graph of the evidence set') }}"></div>
        <div class="position-absolute bottom-0 end-0 p-2 d-flex gap-1">
          <button id="zoomIn" type="button" class="btn btn-sm btn-light border" aria-label="{{ __('Zoom in') }}" title="{{ __('Zoom in') }}"><i class="fas fa-plus"></i></button>
          <button id="zoomOut" type="button" class="btn btn-sm btn-light border" aria-label="{{ __('Zoom out') }}" title="{{ __('Zoom out') }}"><i class="fas fa-minus"></i></button>
          <button id="zoomReset" type="button" class="btn btn-sm btn-light border" aria-label="{{ __('Fit') }}" title="{{ __('Fit') }}"><i class="fas fa-expand"></i></button>
        </div>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <div class="card" id="detailPanel">
      <div class="card-header"><h2 class="h5 mb-0">{{ __('Node details') }}</h2></div>
      <div class="card-body" id="detailContent" aria-live="polite">
        <p class="text-muted mb-0">{{ __('Click a node to see details.') }}</p>
      </div>
    </div>
  </div>
</div>

<script src="{{ asset('vendor/d3/7/d3.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  var base = @json(route('research.collections.graph', $collection->id));
  var graphmlBase = @json(route('research.collections.graph.graphml', $collection->id));
  var t = {
    none: @json(__('There is nothing to show yet: add records to the evidence set, or the records in it have no recorded relations you may see.')),
    truncated: @json(__('The graph was cut at :n nodes to stay responsive. Use Expand on a node to add its neighbours.', ['n' => $nodeCap])),
    hidden: @json(__('Records in this set that you may not currently see are left out:')),
    open: @json(__('Open record')),
    expand: @json(__('Expand')),
    inSet: @json(__('In this evidence set')),
    connections: @json(__('Connections'))
  };
  var data = {nodes: [], edges: [], edge_types: {}};
  var offTypes = {};
  var svg, gAll, zoom, simulation, nodeEls, labelEls;
  var palette = ['#4e79a7', '#59a14f', '#76b7b2', '#b07aa1', '#9c755f', '#edc948', '#ff9da7', '#bab0ac'];
  var colourOf = {};
  function colour(n) {
    if (n.type === 'record') return n.in_set ? '#10373E' : '#f28e2c';
    if (n.type === 'claim') return '#999';
    if (!colourOf[n.type]) colourOf[n.type] = palette[Object.keys(colourOf).length % palette.length];
    return colourOf[n.type];
  }
  function shape(n) {
    if (n.type === 'record') return d3.symbolSquare;
    if (n.type === 'actor') return d3.symbolCircle;
    if (n.type === 'claim') return d3.symbolTriangle;
    return d3.symbolDiamond;
  }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function key(x) { return typeof x === 'object' ? x.id : x; }

  function query(extra) {
    var p = new URLSearchParams({format: 'json'});
    if (document.getElementById('showAssertions').checked) p.set('assertions', '1');
    Object.keys(extra || {}).forEach(function (k) { p.set(k, extra[k]); });
    return base + '?' + p.toString();
  }
  function load() {
    fetch(query(), {headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }).then(function (g) {
      data = g; render(); notice(g);
    });
    var gl = new URLSearchParams();
    if (document.getElementById('showAssertions').checked) gl.set('assertions', '1');
    document.getElementById('graphmlLink').href = graphmlBase + (gl.toString() ? '?' + gl.toString() : '');
  }
  function notice(g) {
    var msgs = [];
    if (g.truncated) msgs.push(t.truncated);
    if (g.hidden_records) msgs.push(t.hidden + ' ' + g.hidden_records + '.');
    var el = document.getElementById('graphNotice');
    el.textContent = msgs.join(' ');
    el.classList.toggle('d-none', msgs.length === 0);
  }
  function merge(g) {
    var have = {};
    data.nodes.forEach(function (n) { have[n.id] = true; });
    g.nodes.forEach(function (n) { if (!have[n.id]) data.nodes.push(n); });
    var e = {};
    data.edges.forEach(function (x) { e[key(x.source) + '|' + key(x.target) + '|' + x.type] = true; });
    g.edges.forEach(function (x) { if (!e[x.source + '|' + x.target + '|' + x.type]) data.edges.push(x); });
    Object.assign(data.edge_types, g.edge_types);
    if (g.truncated) data.truncated = true;
    render(); notice(data);
  }

  function controls() {
    var box = document.getElementById('edgeTypes');
    box.innerHTML = '';
    Object.keys(data.edge_types).forEach(function (k, i) {
      var id = 'et' + i;
      var w = document.createElement('div');
      w.className = 'form-check form-check-inline mb-0';
      w.innerHTML = '<input class="form-check-input" type="checkbox" id="' + id + '"' + (offTypes[k] ? '' : ' checked') + '>' +
        '<label class="form-check-label small" for="' + id + '">' + esc(data.edge_types[k]) + '</label>';
      w.querySelector('input').addEventListener('change', function () { offTypes[k] = !this.checked; render(); });
      box.appendChild(w);
    });
    var legend = document.getElementById('legend');
    legend.innerHTML = '';
    var seen = {};
    data.nodes.forEach(function (n) {
      var k = n.type + (n.type === 'record' ? (n.in_set ? '1' : '0') : '');
      if (seen[k]) return; seen[k] = true;
      var label = n.type === 'record' && n.in_set ? t.inSet : n.type_label;
      var path = d3.symbol().type(shape(n)).size(90)();
      var s = document.createElement('span');
      s.className = 'small';
      s.innerHTML = '<svg width="14" height="14" aria-hidden="true"><path transform="translate(7,7)" d="' + path + '" fill="' + colour(n) + '"/></svg> ' + esc(label);
      legend.appendChild(s);
    });
  }

  function render() {
    controls();
    var container = d3.select('#graphContainer');
    container.selectAll('*').remove();
    var edges = data.edges.filter(function (e) { return !offTypes[e.type]; });
    if (!data.nodes.length) { container.append('p').attr('class', 'text-muted p-4').text(t.none); return; }
    var width = document.getElementById('graphContainer').clientWidth, height = 600;
    svg = container.append('svg').attr('width', width).attr('height', height);
    gAll = svg.append('g');
    zoom = d3.zoom().scaleExtent([0.1, 5]).on('zoom', function (ev) { gAll.attr('transform', ev.transform); });
    svg.call(zoom);
    simulation = d3.forceSimulation(data.nodes)
      .force('link', d3.forceLink(edges).id(function (d) { return d.id; }).distance(110))
      .force('charge', d3.forceManyBody().strength(-260))
      .force('center', d3.forceCenter(width / 2, height / 2))
      .force('collision', d3.forceCollide().radius(16));
    var linkEls = gAll.append('g').selectAll('line').data(edges).enter().append('line')
      .attr('stroke', function (d) { return d.layer === 'assertion' ? '#b07aa1' : '#999'; })
      .attr('stroke-dasharray', function (d) { return d.layer === 'assertion' ? '4 3' : null; })
      .attr('stroke-opacity', 0.7);
    var edgeLabels = gAll.append('g').selectAll('text').data(edges).enter().append('text')
      .text(function (d) { return d.label || ''; }).attr('font-size', '9px').attr('fill', '#555').attr('text-anchor', 'middle');
    nodeEls = gAll.append('g').selectAll('path').data(data.nodes).enter().append('path')
      .attr('d', function (d) { return d3.symbol().type(shape(d)).size(d.in_set ? 320 : 170)(); })
      .attr('fill', colour).attr('stroke', '#fff').attr('stroke-width', 1.5).style('cursor', 'pointer')
      .call(d3.drag().on('start', function (e, d) { if (!e.active) simulation.alphaTarget(0.3).restart(); d.fx = d.x; d.fy = d.y; })
        .on('drag', function (e, d) { d.fx = e.x; d.fy = e.y; })
        .on('end', function (e, d) { if (!e.active) simulation.alphaTarget(0); d.fx = null; d.fy = null; }));
    labelEls = gAll.append('g').selectAll('text').data(data.nodes).enter().append('text')
      .text(function (d) { return d.label; }).attr('font-size', '10px').attr('dx', 12).attr('dy', 4);
    nodeEls.on('click', function (ev, d) {
      nodeEls.attr('stroke', '#fff').attr('stroke-width', 1.5);
      d3.select(this).attr('stroke', '#333').attr('stroke-width', 3);
      detail(d, edges);
    });
    simulation.on('tick', function () {
      linkEls.attr('x1', function (d) { return d.source.x; }).attr('y1', function (d) { return d.source.y; })
        .attr('x2', function (d) { return d.target.x; }).attr('y2', function (d) { return d.target.y; });
      edgeLabels.attr('x', function (d) { return (d.source.x + d.target.x) / 2; }).attr('y', function (d) { return (d.source.y + d.target.y) / 2; });
      nodeEls.attr('transform', function (d) { return 'translate(' + d.x + ',' + d.y + ')'; });
      labelEls.attr('x', function (d) { return d.x; }).attr('y', function (d) { return d.y; });
    });
    search();
  }

  function detail(node, edges) {
    var conns = edges.filter(function (e) { return key(e.source) === node.id || key(e.target) === node.id; });
    var h = '<h3 class="h6">' + esc(node.label) + '</h3>';
    h += '<p class="mb-1"><span class="badge text-bg-light border">' + esc(node.in_set ? t.inSet : node.type_label) + '</span></p>';
    if (conns.length) {
      h += '<h4 class="small mt-3">' + esc(t.connections) + ' (' + conns.length + ')</h4><ul class="list-unstyled small">';
      conns.forEach(function (e) {
        var other = key(e.source) === node.id ? e.target : e.source;
        var o = typeof other === 'object' ? other : data.nodes.find(function (n) { return n.id === other; });
        if (o) h += '<li><span class="badge text-bg-light border">' + esc(e.label) + '</span> ' + esc(o.label) + '</li>';
      });
      h += '</ul>';
    }
    h += '<div class="d-flex gap-2 mt-2">';
    if (node.url) h += '<a href="' + esc(node.url) + '" class="btn btn-sm btn-outline-primary">' + esc(t.open) + '</a>';
    if (node.expandable) h += '<button type="button" class="btn btn-sm btn-outline-secondary" id="expandBtn">' + esc(t.expand) + '</button>';
    h += '</div>';
    var panel = document.getElementById('detailContent');
    panel.innerHTML = h;
    var b = document.getElementById('expandBtn');
    if (b) b.addEventListener('click', function () {
      b.disabled = true;
      fetch(query({expand: node.id}), {headers: {Accept: 'application/json'}}).then(function (r) { return r.json(); }).then(merge);
    });
  }

  function search() {
    var term = document.getElementById('nodeSearch').value.toLowerCase();
    if (!nodeEls) return;
    var match = function (d) { return !term || (d.label || '').toLowerCase().indexOf(term) >= 0; };
    nodeEls.style('opacity', function (d) { return match(d) ? 1 : 0.15; });
    labelEls.style('opacity', function (d) { return match(d) ? 1 : 0.15; });
  }

  document.getElementById('zoomIn').addEventListener('click', function () { if (svg) svg.transition().call(zoom.scaleBy, 1.3); });
  document.getElementById('zoomOut').addEventListener('click', function () { if (svg) svg.transition().call(zoom.scaleBy, 0.7); });
  document.getElementById('zoomReset').addEventListener('click', function () { if (svg) svg.transition().call(zoom.transform, d3.zoomIdentity); });
  document.getElementById('nodeSearch').addEventListener('input', search);
  document.getElementById('showAssertions').addEventListener('change', load);
  load();
});
</script>
@endsection
