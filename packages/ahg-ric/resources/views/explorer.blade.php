@extends('theme::layouts.1col')

@section('title', 'RiC Explorer')
@section('body-class', 'admin ric')

@push('css')
<link rel="stylesheet" href="/vendor/ahg-ric/css/ric-explorer.css?v={{ @filemtime(public_path('vendor/ahg-ric/css/ric-explorer.css')) }}">
@endpush

@section('content')
  <div class="multiline-header d-flex align-items-center mb-3">
    <i class="fas fa-3x fa-project-diagram me-3" aria-hidden="true"></i>
    <div class="d-flex flex-column">
      <h1 class="mb-0">{{ __('RiC Explorer') }}</h1>
      <span class="small text-muted">{{ __('Records in Contexts - Graph Visualization') }}</span>
    </div>
    @auth
      <a href="{{ route('ric.lenses.index') }}" class="btn btn-sm btn-outline-secondary ms-auto">{{ __('Contextual lenses') }}</a>
    @endauth
  </div>

  {{-- Search / Autocomplete Bar --}}
  <div class="card mb-3">
    <div class="card-body py-2">
      <div class="row align-items-center">
        <div class="col-md-8">
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" id="ric-autocomplete-input" class="form-control" aria-label="{{ __('Search the graph') }}"
                   placeholder="{{ __('Search records, people, organisations, subjects or places...') }}" autocomplete="off" />
          </div>
          <div id="ric-autocomplete-dropdown" class="list-group position-absolute shadow-sm" style="display:none; z-index:1050; max-height:300px; overflow-y:auto; width:calc(100% - 2rem);"></div>
          <div class="form-check form-switch small mt-1 mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="ric-add-mode">
            <label class="form-check-label" for="ric-add-mode">{{ __('Add to the graph on screen instead of replacing it') }}</label>
          </div>
        </div>
        <div class="col-md-4 text-end mt-2 mt-md-0">
          <div class="btn-group btn-group-sm">
            <a href="#" class="btn atom-btn-secondary" id="ric-back-to-record-btn" style="display:none">
              <i class="fas fa-arrow-left me-1"></i> {{ __('Back to Record') }}
            </a>
            <button type="button" class="btn atom-btn-secondary" id="ric-clear-graph-btn" title="{{ __('Clear graph') }}">
              <i class="fas fa-eraser me-1" aria-hidden="true"></i> {{ __('Clear graph') }}
            </button>
            <button type="button" class="btn atom-btn-secondary" id="ric-load-overview-btn">
              <i class="fas fa-globe me-1"></i> {{ __('Overview') }}
            </button>
            <button type="button" class="btn atom-btn-secondary ric-view-btn active" data-view="2d">2D</button>
            <button type="button" class="btn atom-btn-secondary ric-view-btn" data-view="3d">3D</button>
            <button type="button" class="btn atom-btn-secondary ric-view-btn" data-view="timeline"><i class="fas fa-stream me-1"></i>{{ __('Timeline') }}</button>
            <button type="button" class="btn atom-btn-secondary" id="ric-fullscreen-btn" title="{{ __('Fullscreen') }}">
              <i class="fas fa-expand"></i>
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- Graph Container --}}
  <div class="card mb-3 ric-explorer-page">
    <div class="card-header d-flex justify-content-between align-items-center" style="background:var(--ahg-primary);color:#fff">
      <span><i class="fas fa-project-diagram me-1"></i> {{ __('Graph View') }}</span>
      <span class="d-flex align-items-center gap-2">
        <span class="btn-group btn-group-sm" role="group" aria-label="{{ __('Graph view controls') }}">
          <button type="button" class="btn btn-light ric-zoom-btn" id="ric-zoom-in" aria-label="{{ __('Zoom in') }}" title="{{ __('Zoom in') }}"><i class="fas fa-search-plus" aria-hidden="true"></i></button>
          <button type="button" class="btn btn-light ric-zoom-btn" id="ric-zoom-out" aria-label="{{ __('Zoom out') }}" title="{{ __('Zoom out') }}"><i class="fas fa-search-minus" aria-hidden="true"></i></button>
          <button type="button" class="btn btn-light" id="ric-zoom-fit" aria-label="{{ __('Fit to screen') }}" title="{{ __('Fit to screen') }}"><i class="fas fa-compress-arrows-alt" aria-hidden="true"></i></button>
          <button type="button" class="btn btn-light ric-motion-btn"><i class="fas fa-pause" aria-hidden="true"></i> <span>{{ __('Pause movement') }}</span></button>
        </span>
        <span id="ric-node-count" class="badge bg-light text-dark">{{ __('0 nodes') }}</span>
      </span>
    </div>
    <div class="card-body p-0">
      <div class="ric-graph-main" style="position:relative; height:500px; background:#1a1a2e;">
        <div id="ric-explorer-placeholder" style="display:flex; align-items:center; justify-content:center; height:100%; color:#fff;">
          <div class="text-center">
            <i class="fas fa-project-diagram fa-3x mb-2"></i>
            <p>{{ __('Search for a record above, or click "Overview" to visualize the graph') }}</p>
          </div>
        </div>
        <div id="ric-explorer-loading" style="display:none; align-items:center; justify-content:center; height:100%;">
          <div class="spinner-border text-success"></div>
        </div>
        <div id="ric-explorer-graph-2d" style="position:absolute; top:0; left:0; width:100%; height:100%; display:none;"></div>
        <div id="ric-explorer-graph-3d" style="position:absolute; top:0; left:0; width:100%; height:100%; display:none;"></div>

        {{-- Legend --}}
        <div class="ric-legend" style="display:none;" id="ric-explorer-legend"></div>

        {{-- Node menu: opens at a clicked node (heratio#1806) --}}
        <div id="ric-node-menu" class="card shadow-sm" role="menu" style="display:none; position:absolute; z-index:20; min-width:12rem; max-width:18rem;">
          <div class="card-header py-1 px-2 small fw-semibold text-truncate" id="ric-node-menu-title"></div>
          <div class="list-group list-group-flush small">
            <button type="button" class="list-group-item list-group-item-action py-1" role="menuitem" id="ric-node-menu-details"><i class="fas fa-info-circle me-2" aria-hidden="true"></i>{{ __('Details') }}</button>
            <a class="list-group-item list-group-item-action py-1" role="menuitem" id="ric-node-menu-open" target="_blank" rel="noopener"><i class="fas fa-external-link-alt me-2" aria-hidden="true"></i>{{ __('Open page') }}</a>
            <button type="button" class="list-group-item list-group-item-action py-1" role="menuitem" id="ric-node-menu-expand"><i class="fas fa-expand-arrows-alt me-2" aria-hidden="true"></i>{{ __('Expand') }}</button>
          </div>
          <div class="px-2 py-1 small text-muted" id="ric-node-menu-status" aria-live="polite" style="display:none;"></div>
        </div>
      </div>
    </div>
  </div>

  {{-- Records in the graph (heratio#1806) --}}
  <div id="ric-context-list" class="card mb-3" style="display:none;">
    <div class="card-header" style="background:var(--ahg-primary);color:#fff">
      <i class="fas fa-link me-1" aria-hidden="true"></i> {{ __('Records in this graph') }}
    </div>
    <div class="card-body">
      <p class="small text-muted mb-2">{{ __('The records on the graph. Records joined by a dashed line share a creator, place, holder or year with a record you started from; what they share is shown under the title.') }}</p>
      <div id="ric-context-items" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(16rem, 1fr)); gap:.75rem;"></div>
    </div>
  </div>

  {{-- Node Info Panel --}}
  <div id="ric-node-info" class="card mb-3" style="display:none;">
    <div class="card-header" style="background:var(--ahg-primary);color:#fff">
      <i class="fas fa-info-circle me-1"></i> <span id="ric-node-info-title">{{ __('Node Details') }}</span>
    </div>
    <div class="card-body ric-node-info" id="ric-node-info-body"></div>
  </div>

  {{-- Back to Dashboard --}}
  <div class="mb-3">
    <a href="{{ route('ric.index') }}" class="btn atom-btn-secondary">
      <i class="fas fa-arrow-left me-1"></i> {{ __('Back to RiC Dashboard') }}
    </a>
    <a href="{{ route('ric.semantic-search') }}" class="btn atom-btn-secondary">
      <i class="fas fa-brain me-1"></i> {{ __('Semantic Search') }}
    </a>
  </div>

  {{-- New Entity Modal --}}
  <div class="modal fade" id="ricCreateEntityModal" tabindex="-1" aria-labelledby="ricCreateEntityLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content" style="background:#2a2a3e; color:#e0e0e0;">
        <div class="modal-header" style="border-color:#444;">
          <h5 class="modal-title" id="ricCreateEntityLabel"><i class="fas fa-plus me-2"></i>{{ __('New RiC Entity') }}</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label small">{{ __('Entity Type') }}</label>
            <select id="ric-create-type" class="form-select form-select-sm" style="background:#1a1a2e; color:#e0e0e0; border-color:#444;">
              <option value="RecordSet">{{ __('RecordSet (Fonds/Collection)') }}</option>
              <option value="Record" selected>{{ __('Record (Item/File)') }}</option>
              <option value="RecordPart">{{ __('RecordPart') }}</option>
              <option value="Person">{{ __('Person') }}</option>
              <option value="CorporateBody">{{ __('CorporateBody') }}</option>
              <option value="Family">{{ __('Family') }}</option>
              <option value="Place">{{ __('Place') }}</option>
              <option value="Activity">{{ __('Activity') }}</option>
              <option value="Event">{{ __('Event') }}</option>
              <option value="Concept">{{ __('Concept/Term') }}</option>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label small">{{ __('Name / Title') }} <span class="text-danger">*</span></label>
            <input type="text" id="ric-create-name" class="form-control form-control-sm" style="background:#1a1a2e; color:#e0e0e0; border-color:#444;" placeholder="{{ __('Enter entity name') }}">
          </div>
          <div class="mb-3">
            <label class="form-label small">{{ __('Identifier') }}</label>
            <input type="text" id="ric-create-identifier" class="form-control form-control-sm" style="background:#1a1a2e; color:#e0e0e0; border-color:#444;" placeholder="{{ __('Optional identifier') }}">
          </div>
          <div class="mb-3">
            <label class="form-label small">{{ __('Description') }}</label>
            <textarea id="ric-create-description" class="form-control form-control-sm" rows="3" style="background:#1a1a2e; color:#e0e0e0; border-color:#444;" placeholder="{{ __('Optional description') }}"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label small">{{ __('Parent URI') }} <span class="text-muted">{{ __('(link to existing entity)') }}</span></label>
            <input type="text" id="ric-create-parent" class="form-control form-control-sm" style="background:#1a1a2e; color:#e0e0e0; border-color:#444;" placeholder="{{ __('Optional parent URI') }}">
          </div>
          <div id="ric-create-result" style="display:none;"></div>
        </div>
        <div class="modal-footer" style="border-color:#444;">
          <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="button" class="btn btn-sm btn-success" id="ric-create-submit" onclick="submitCreateEntity()">
            <i class="fas fa-plus me-1"></i>{{ __('Create Entity') }}
          </button>
        </div>
      </div>
    </div>
  </div>

  {{-- Fullscreen Modal --}}
  <div id="ric-fullscreen-modal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:#1a1a2e; z-index:9999;">
    <div style="position:absolute; top:15px; right:15px; z-index:10001;">
      <div class="btn-group btn-group-sm">
        <button type="button" class="btn btn-light ric-fs-view-btn active" data-view="2d">2D</button>
        <button type="button" class="btn btn-light ric-fs-view-btn" data-view="3d">3D</button>
        <button type="button" class="btn btn-light ric-motion-btn"><i class="fas fa-pause" aria-hidden="true"></i> <span>{{ __('Pause movement') }}</span></button>
      </div>
      <button type="button" class="btn btn-danger btn-sm ms-2" id="ric-close-fullscreen">
        <i class="fas fa-times"></i> {{ __('Close') }}
      </button>
    </div>
    <div id="ric-fullscreen-graph" style="width:100%; height:100%;"></div>
  </div>
@endsection

@push('js')
<script src="/vendor/ahg-ric/js/cytoscape.min.js"></script>
<script src="{{ asset('vendor/three/r128/three.min.js') }}"></script>
<script src="{{ asset('vendor/ahg-theme-b5/js/three-spritetext.min.js') }}"></script>
<script src="{{ asset('vendor/ahg-theme-b5/js/3d-force-graph.min.js') }}"></script>
<script src="/vendor/ahg-ric/js/ric-icons.js?v={{ @filemtime(public_path('vendor/ahg-ric/js/ric-icons.js')) }}"></script>
<script src="/vendor/ahg-ric/js/ric-explorer.js?v={{ @filemtime(public_path('vendor/ahg-ric/js/ric-explorer.js')) }}"></script>
<script src="/vendor/ahg-ric/js/ric-graph-alive.js?v={{ @filemtime(public_path('vendor/ahg-ric/js/ric-graph-alive.js')) }}"></script>
<script>
(function() {
  'use strict';

  var graphData = null;
  var cy2d = null;
  var graph3d = null;
  var fsGraph = null;

  // Movement on the graph (heratio#1820). Starts still when the device asks
  // for reduced motion; one Pause covers the page and the full screen view.
  var motionPaused = window.RicGraphAlive.calm();
  var alive = null, fsAlive = null;
  function enliven(graph, is3d) {
    return graph ? window.RicGraphAlive[is3d ? 'on3D' : 'on2D'](graph, motionPaused) : null;
  }
  function setMotion(paused) {
    motionPaused = paused;
    [alive, fsAlive].forEach(function(a) { if (a) a.pause(paused); });
    document.querySelectorAll('.ric-motion-btn').forEach(function(b) {
      b.querySelector('i').className = 'fas ' + (paused ? 'fa-play' : 'fa-pause');
      b.querySelector('span').textContent = paused ? @json(__('Play movement')) : @json(__('Pause movement'));
    });
  }
  document.querySelectorAll('.ric-motion-btn').forEach(function(b) {
    b.addEventListener('click', function() { setMotion(!motionPaused); });
  });
  setMotion(motionPaused);
  var currentView = '2d';
  var autocompleteTimeout = null;

  var autocompleteInput = document.getElementById('ric-autocomplete-input');
  var autocompleteDropdown = document.getElementById('ric-autocomplete-dropdown');

  // Autocomplete
  autocompleteInput.addEventListener('input', function() {
    var q = this.value.trim();
    clearTimeout(autocompleteTimeout);
    if (q.length < 2) {
      autocompleteDropdown.style.display = 'none';
      return;
    }
    autocompleteTimeout = setTimeout(function() {
      fetch('{{ route("ric.autocomplete") }}?q=' + encodeURIComponent(q))
        .then(function(r) { return r.json(); })
        .then(function(items) {
          if (!items || items.length === 0) {
            autocompleteDropdown.style.display = 'none';
            return;
          }
          var html = '';
          items.forEach(function(item) {
            html += '<a href="#" class="list-group-item list-group-item-action ric-ac-item" data-id="' + item.id + '">';
            html += '<div class="d-flex justify-content-between">';
            html += '<span>' + escapeHtml(item.title) + '</span>';
            if (item.lod || item.kind) html += '<span class="badge bg-info">' + escapeHtml(item.lod || item.kind) + '</span>';
            html += '</div>';
            if (item.identifier) html += '<small class="text-muted">' + escapeHtml(item.identifier) + '</small>';
            html += '</a>';
          });
          autocompleteDropdown.innerHTML = html;
          autocompleteDropdown.style.display = 'block';

          autocompleteDropdown.querySelectorAll('.ric-ac-item').forEach(function(el) {
            el.addEventListener('click', function(e) {
              e.preventDefault();
              autocompleteDropdown.style.display = 'none';
              autocompleteInput.value = el.querySelector('span').textContent;
              loadGraphData(this.dataset.id);
            });
          });
        })
        .catch(function() {
          autocompleteDropdown.style.display = 'none';
        });
    }, 250);
  });

  // Close dropdown on outside click
  document.addEventListener('click', function(e) {
    if (!autocompleteDropdown.contains(e.target) && e.target !== autocompleteInput) {
      autocompleteDropdown.style.display = 'none';
    }
  });

  // Add a starting point to the graph on screen (heratio#1806): its own graph
  // is merged in and the node stays marked as a starting point.
  function addGraphData(id) {
    var status = document.getElementById('ric-node-count');
    status.textContent = @json(__('Loading...'));
    fetch('{{ route("ric.data") }}?id=' + encodeURIComponent(id) + '&_=' + Date.now())
      .then(function(r) { return r.json(); })
      .then(function(data) {
        var extra = data && data.graphData;
        if (extra && extra.nodes) {
          var root = extra.nodes.filter(function(n) { return n.central; })[0];
          window.RicExplorer.mergeGraph(graphData, extra);
          if (root) graphData.nodes.forEach(function(n) { if (n.id === root.id) n.central = true; });
        }
        status.textContent = graphData.nodes.length + ' nodes';
        renderLegend();
        renderContextList();
        showGraph();
      })
      .catch(function() { status.textContent = graphData.nodes.length + ' nodes'; });
  }

  // Empty the canvas, so the next search starts a new graph.
  var placeholderHtml = document.getElementById('ric-explorer-placeholder').innerHTML;
  function clearGraph() {
    hideGraphContainers();
    if (cy2d) { cy2d.destroy(); cy2d = null; }
    if (graph3d && graph3d._destructor) graph3d._destructor();
    graph3d = null;
    alive = null;
    graphData = null;
    document.getElementById('ric-explorer-legend').style.display = 'none';
    document.getElementById('ric-context-list').style.display = 'none';
    document.getElementById('ric-node-info').style.display = 'none';
    document.getElementById('ric-node-count').textContent = @json(__('0 nodes'));
    var ph = document.getElementById('ric-explorer-placeholder');
    ph.innerHTML = placeholderHtml;
    ph.style.display = 'flex';
  }

  // Load graph data for a record (or add it, when the switch is on)
  function loadGraphData(recordId) {
    if (graphData && recordId !== 'overview' && document.getElementById('ric-add-mode').checked) {
      addGraphData(recordId);
      return;
    }
    document.getElementById('ric-explorer-placeholder').style.display = 'none';
    document.getElementById('ric-explorer-loading').style.display = 'flex';
    hideGraphContainers();

    fetch('{{ route("ric.data") }}?id=' + encodeURIComponent(recordId) + '&_=' + Date.now())
      .then(function(r) { if (!r.ok) throw new Error(r.status === 404 ? @json(__('This record is not available to you.')) : @json(__('The graph could not be loaded.'))); return r.json(); })
      .then(function(data) {
        document.getElementById('ric-explorer-loading').style.display = 'none';
        if (data.success && data.graphData && data.graphData.nodes && data.graphData.nodes.length > 0) {
          graphData = data.graphData;
          document.getElementById('ric-node-count').textContent = graphData.nodes.length + ' nodes';
          renderLegend();
          renderContextList();
          document.getElementById('ric-node-info').style.display = 'none';
          showGraph();
        } else {
          document.getElementById('ric-explorer-placeholder').innerHTML = '<div class="text-center text-warning"><i class="fas fa-info-circle fa-2x mb-2"></i><p>No graph data found for this record</p></div>';
          document.getElementById('ric-explorer-placeholder').style.display = 'flex';
        }
      })
      .catch(function(err) {
        document.getElementById('ric-explorer-loading').style.display = 'none';
        document.getElementById('ric-explorer-placeholder').innerHTML = '<div class="text-center text-danger"><p>' + escapeHtml(err.message) + '</p></div>';
        document.getElementById('ric-explorer-placeholder').style.display = 'flex';
      });
  }

  function hideGraphContainers() {
    closeNodeMenu();
    document.getElementById('ric-explorer-graph-2d').style.display = 'none';
    document.getElementById('ric-explorer-graph-3d').style.display = 'none';
  }

  function showGraph() {
    var container2d = document.getElementById('ric-explorer-graph-2d');
    var container3d = document.getElementById('ric-explorer-graph-3d');

    if (currentView === '2d') {
      container3d.style.display = 'none';
      container2d.style.display = 'block';
      setTimeout(function() {
        if (cy2d) { cy2d.destroy(); cy2d = null; }
        container2d.innerHTML = '';
        cy2d = window.RicExplorer.init2DGraph(container2d, graphData, { nodeSize: 25, fontSize: '9px', onNodeSelect: openNodeMenu, onBackgroundTap: closeNodeMenu });
        alive = enliven(cy2d, false);
      }, 100);
    } else {
      container2d.style.display = 'none';
      container3d.style.display = 'block';
      setTimeout(function() {
        if (graph3d) {
          if (graph3d._destructor) graph3d._destructor();
          graph3d = null;
        }
        container3d.innerHTML = '';
        graph3d = window.RicExplorer.init3DGraph(container3d, graphData, { onNodeSelect: openNodeMenu, onBackgroundTap: closeNodeMenu });
        alive = enliven(graph3d, true);
      }, 100);
    }
  }

  // View switching
  function switchView(view) {
    currentView = view;
    document.querySelectorAll('.ric-view-btn').forEach(function(btn) {
      btn.classList.toggle('active', btn.dataset.view === view);
    });
    syncZoomButtons();
    if (graphData) showGraph();
  }

  // Fullscreen
  function openFullscreen() {
    if (!graphData) return;
    var modal = document.getElementById('ric-fullscreen-modal');
    var container = document.getElementById('ric-fullscreen-graph');
    modal.style.display = 'block';
    container.innerHTML = '';

    setTimeout(function() {
      if (currentView === '2d') {
        fsGraph = window.RicExplorer.init2DGraph(container, graphData, { nodeSize: 30, fontSize: '10px', nodeRepulsion: 8000, padding: 30 });
        fsAlive = enliven(fsGraph, false);
      } else {
        fsGraph = window.RicExplorer.init3DGraph(container, graphData);
        fsAlive = enliven(fsGraph, true);
      }
      document.querySelectorAll('.ric-fs-view-btn').forEach(function(btn) {
        btn.classList.toggle('active', btn.dataset.view === currentView);
      });
    }, 200);
  }

  function closeFullscreen() {
    document.getElementById('ric-fullscreen-modal').style.display = 'none';
    var container = document.getElementById('ric-fullscreen-graph');
    if (fsGraph) {
      if (fsGraph.destroy) fsGraph.destroy();
      if (fsGraph._destructor) fsGraph._destructor();
      fsGraph = null;
      fsAlive = null;
    }
    container.innerHTML = '';
  }

  function switchFullscreenView(view) {
    currentView = view;
    var container = document.getElementById('ric-fullscreen-graph');
    if (fsGraph) {
      if (fsGraph.destroy) fsGraph.destroy();
      if (fsGraph._destructor) fsGraph._destructor();
      fsGraph = null;
      fsAlive = null;
    }
    container.innerHTML = '';

    document.querySelectorAll('.ric-fs-view-btn').forEach(function(btn) {
      btn.classList.toggle('active', btn.dataset.view === view);
    });

    setTimeout(function() {
      if (view === '2d') {
        fsGraph = window.RicExplorer.init2DGraph(container, graphData, { nodeSize: 30, fontSize: '10px' });
        fsAlive = enliven(fsGraph, false);
      } else {
        fsGraph = window.RicExplorer.init3DGraph(container, graphData);
        fsAlive = enliven(fsGraph, true);
      }
    }, 100);
  }

  // Legend: only the entity types in this graph, in the shapes and colours
  // drawn, plus the dashed line when records sharing context are shown.
  function renderLegend() {
    var legend = document.getElementById('ric-explorer-legend');
    legend.innerHTML = window.RicExplorer.legendHtml(graphData, @json(__('Related through context')));
    legend.style.display = 'block';
  }

  // Side list of the records reached through shared context, with the node
  // each one shares and its thumbnail when the record has an image.
  function renderContextList() {
    var box = document.getElementById('ric-context-list');
    var items = document.getElementById('ric-context-items');
    var byId = {};
    (graphData.nodes || []).forEach(function(n) { byId[n.id] = n; });
    var shares = {};
    (graphData.edges || []).forEach(function(e) {
      if (!e.context || !byId[e.target]) return;
      (shares[e.source] = shares[e.source] || []).push(byId[e.target].label);
    });
    var isRecord = /^(RecordSet|Record|RecordPart)$/;
    var rows = (graphData.nodes || []).filter(function(n) {
      return n.context || isRecord.test(window.RicExplorer.getEffectiveType(n));
    }).slice(0, 60);
    if (!rows.length) { box.style.display = 'none'; items.innerHTML = ''; return; }
    items.innerHTML = rows.map(function(n) {
      var url = window.RicExplorer.nodeUrl(n);
      var img = n.thumbnail
        ? '<img src="' + escapeHtml(n.thumbnail) + '" alt="" width="56" height="56" loading="lazy" style="object-fit:cover;border-radius:4px;flex:none">'
        : '<span class="d-inline-flex align-items-center justify-content-center bg-light text-muted" style="width:56px;height:56px;border-radius:4px;flex:none"><i class="fas fa-file-alt" aria-hidden="true"></i></span>';
      var title = url ? '<a href="' + escapeHtml(url) + '">' + escapeHtml(n.label) + '</a>' : escapeHtml(n.label);
      return '<div class="d-flex gap-2 align-items-start">' + img + '<div class="small"><div class="fw-semibold">' + title + '</div>'
        + (shares[n.id] ? '<div class="text-muted">' + escapeHtml(@json(__('Shares:'))) + ' ' + escapeHtml(shares[n.id].join(', ')) + '</div>' : '')
        + (n.central ? '<div class="text-muted">' + escapeHtml(@json(__('Starting point'))) + '</div>' : '')
        + '</div></div>';
    }).join('');
    box.style.display = 'block';
  }

  // Zoom and fit. In 3D only fit applies; the mouse wheel still zooms.
  function zoomBy(factor) {
    if (currentView !== '2d' || !cy2d) return;
    var c = document.getElementById('ric-explorer-graph-2d');
    cy2d.zoom({ level: cy2d.zoom() * factor, renderedPosition: { x: c.clientWidth / 2, y: c.clientHeight / 2 } });
  }
  function fitGraph() {
    if (currentView === '2d' && cy2d) { cy2d.resize(); cy2d.fit(undefined, 24); }
    else if (graph3d && graph3d.zoomToFit) { graph3d.zoomToFit(400, 20); }
  }
  function syncZoomButtons() {
    document.querySelectorAll('.ric-zoom-btn').forEach(function(b) { b.style.display = currentView === '2d' ? '' : 'none'; });
  }
  document.getElementById('ric-zoom-in').addEventListener('click', function() { zoomBy(1.25); });
  document.getElementById('ric-zoom-out').addEventListener('click', function() { zoomBy(0.8); });
  document.getElementById('ric-zoom-fit').addEventListener('click', fitGraph);

  // Node menu: Details, Open page and Expand, at the clicked node.
  var menuNode = null;
  function openNodeMenu(node, pos) {
    if (!node) return;
    menuNode = node;
    var menu = document.getElementById('ric-node-menu');
    var wrap = menu.parentElement;
    document.getElementById('ric-node-menu-title').textContent = node.label || '';
    var url = window.RicExplorer.nodeUrl(node);
    var open = document.getElementById('ric-node-menu-open');
    open.style.display = url ? '' : 'none';
    if (url) open.href = url;
    document.getElementById('ric-node-menu-expand').style.display = window.RicExplorer.canExpand(node) ? '' : 'none';
    var status = document.getElementById('ric-node-menu-status');
    status.style.display = 'none';
    status.textContent = '';
    menu.style.display = 'block';
    // Next to the node, kept inside the canvas.
    var x = pos ? pos.x + 12 : 12, y = pos ? pos.y + 12 : 12;
    menu.style.left = Math.max(4, Math.min(x, wrap.clientWidth - menu.offsetWidth - 4)) + 'px';
    menu.style.top = Math.max(4, Math.min(y, wrap.clientHeight - menu.offsetHeight - 4)) + 'px';
    document.getElementById('ric-node-menu-details').focus();
  }
  function closeNodeMenu() {
    document.getElementById('ric-node-menu').style.display = 'none';
    menuNode = null;
  }

  // Expand: fetch the node's own graph and add what is new around it.
  function expandNode(node) {
    var id = window.RicExplorer.entityId(node);
    var status = document.getElementById('ric-node-menu-status');
    status.style.display = 'block';
    status.textContent = @json(__('Loading...'));
    fetch('{{ route("ric.data") }}?id=' + encodeURIComponent(id) + '&_=' + Date.now())
      .then(function(r) { return r.json(); })
      .then(function(data) {
        var added = window.RicExplorer.mergeGraph(graphData, data && data.graphData);
        if (!added.nodes.length && !added.edges.length) {
          status.textContent = @json(__('Nothing more to add from here.'));
          return;
        }
        closeNodeMenu();
        document.getElementById('ric-node-count').textContent = graphData.nodes.length + ' nodes';
        renderLegend();
        renderContextList();
        if (currentView === '2d' && cy2d) {
          window.RicExplorer.addTo2DGraph(cy2d, added, node.id);
        } else {
          showGraph();
        }
      })
      .catch(function() { status.textContent = @json(__('Could not load the links for this node.')); });
  }

  document.getElementById('ric-node-menu-details').addEventListener('click', function() {
    var n = menuNode; closeNodeMenu(); showNodeInfo(n);
  });
  document.getElementById('ric-node-menu-open').addEventListener('click', function() { closeNodeMenu(); });
  document.getElementById('ric-node-menu-expand').addEventListener('click', function() {
    if (menuNode) expandNode(menuNode);
  });

  // Node Details panel, filled when a node is clicked in the 2D or 3D view.
  function showNodeInfo(node) {
    if (!node) return;
    var url = window.RicExplorer.nodeUrl(node);
    var type = window.RicExplorer.getEffectiveType(node);
    document.getElementById('ric-node-info-title').textContent = node.label || @json(__('Node Details'));
    var html = '<dl class="row mb-0">'
      + '<dt class="col-sm-3">' + escapeHtml(@json(__('Type'))) + '</dt><dd class="col-sm-9">' + escapeHtml(type === 'default' ? @json(__('Other')) : type) + '</dd>'
      + (node.detail ? '<dt class="col-sm-3">' + escapeHtml(@json(__('Dates'))) + '</dt><dd class="col-sm-9">' + escapeHtml(node.detail) + '</dd>' : '')
      + '<dt class="col-sm-3">' + escapeHtml(@json(__('Identifier'))) + '</dt><dd class="col-sm-9 text-break"><code>' + escapeHtml(node.id) + '</code></dd>'
      + '</dl>';
    if (thumbFor(node)) {
      html = '<img src="' + escapeHtml(thumbFor(node)) + '" alt="" width="96" height="96" loading="lazy" class="float-end ms-2 mb-2" style="object-fit:cover;border-radius:4px">' + html;
    }
    if (url) {
      var isRec = /^(RecordSet|Record|RecordPart)$/.test(type);
      html += '<a class="btn btn-sm atom-btn-secondary mt-2" href="' + escapeHtml(url) + '" target="_blank" rel="noopener"><i class="fas fa-external-link-alt me-1"></i>' + escapeHtml(isRec ? @json(__('View record')) : @json(__('Open page'))) + '</a>';
    }
    if (window.RicExplorer.canExpand(node)) {
      html += ' <button type="button" class="btn btn-sm atom-btn-secondary mt-2" id="ric-node-info-expand"><i class="fas fa-expand-arrows-alt me-1" aria-hidden="true"></i>' + escapeHtml(@json(__('Expand'))) + '</button>';
    }
    document.getElementById('ric-node-info-body').innerHTML = html;
    var expandBtn = document.getElementById('ric-node-info-expand');
    if (expandBtn) expandBtn.addEventListener('click', function() { expandNode(node); });
    var panel = document.getElementById('ric-node-info');
    panel.style.display = 'block';
    panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function thumbFor(node) {
    return node && node.thumbnail ? node.thumbnail : null;
  }

  function escapeHtml(text) {
    if (!text) return '';
    var div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Event listeners
  document.querySelectorAll('.ric-view-btn').forEach(function(btn) {
    btn.addEventListener('click', function() { switchView(this.dataset.view); });
  });

  document.getElementById('ric-fullscreen-btn').addEventListener('click', openFullscreen);
  document.getElementById('ric-close-fullscreen').addEventListener('click', closeFullscreen);

  document.querySelectorAll('.ric-fs-view-btn').forEach(function(btn) {
    btn.addEventListener('click', function() { switchFullscreenView(this.dataset.view); });
  });

  document.getElementById('ric-clear-graph-btn').addEventListener('click', clearGraph);

  document.getElementById('ric-load-overview-btn').addEventListener('click', function() {
    loadGraphData('overview');
  });

  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { closeNodeMenu(); closeFullscreen(); }
  });

  // Enter key on autocomplete input
  autocompleteInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      autocompleteDropdown.style.display = 'none';
      var firstItem = autocompleteDropdown.querySelector('.ric-ac-item');
      if (firstItem) {
        loadGraphData(firstItem.dataset.id);
      }
    }
  });

  // Auto-load entity from URL parameter ?id=X - or fall back to the global
  // overview graph if no id is supplied. Without this fallback, the page just
  // shows a "click Overview" placeholder and looks empty by default.
  var urlParams = new URLSearchParams(window.location.search);
  var initialId = urlParams.get('id');
  if (initialId) {
    loadGraphData(initialId);
    var backBtn = document.getElementById('ric-back-to-record-btn');
    @if(request()->has('id'))
      @php $explorerSlug = \Illuminate\Support\Facades\DB::table('slug')->where('object_id', request('id'))->value('slug'); @endphp
      @if($explorerSlug)
        backBtn.href = '/{{ $explorerSlug }}';
        backBtn.style.display = '';
      @endif
    @endif
  } else {
    loadGraphData('overview');
  }
})();

// ── New Entity ──
window.openCreateForm = function() {
  var modal = new bootstrap.Modal(document.getElementById('ricCreateEntityModal'));
  document.getElementById('ric-create-result').style.display = 'none';
  document.getElementById('ric-create-name').value = '';
  document.getElementById('ric-create-identifier').value = '';
  document.getElementById('ric-create-description').value = '';
  document.getElementById('ric-create-parent').value = '';
  modal.show();
};

window.submitCreateEntity = function() {
  var name = document.getElementById('ric-create-name').value.trim();
  if (!name) { alert('Name is required'); return; }

  var btn = document.getElementById('ric-create-submit');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Creating...';

  fetch('{{ route("ric.create-entity") }}', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
    },
    body: JSON.stringify({
      type: document.getElementById('ric-create-type').value,
      name: name,
      identifier: document.getElementById('ric-create-identifier').value.trim(),
      description: document.getElementById('ric-create-description').value.trim(),
      parent_uri: document.getElementById('ric-create-parent').value.trim(),
    }),
  })
  .then(function(r) { return r.json(); })
  .then(function(data) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-plus me-1"></i>Create Entity';
    var resultDiv = document.getElementById('ric-create-result');
    resultDiv.style.display = '';

    if (data.success) {
      resultDiv.innerHTML = '<div class="alert alert-success py-2 mb-0"><i class="fas fa-check me-1"></i>Created: <strong>' + data.name + '</strong> (' + data.type + ')<br><code style="font-size:0.75rem">' + data.uri + '</code></div>';
      // Load the new entity in the graph
      setTimeout(function() {
        bootstrap.Modal.getInstance(document.getElementById('ricCreateEntityModal')).hide();
        if (typeof loadEntityById === 'function') loadEntityById(data.uri);
      }, 1500);
    } else {
      resultDiv.innerHTML = '<div class="alert alert-danger py-2 mb-0"><i class="fas fa-times me-1"></i>' + (data.error || 'Failed') + '</div>';
    }
  })
  .catch(function(err) {
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-plus me-1"></i>Create Entity';
    alert('Error: ' + err.message);
  });
};
</script>
@endpush
