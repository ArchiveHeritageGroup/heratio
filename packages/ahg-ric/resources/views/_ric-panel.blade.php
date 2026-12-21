{{-- Partial: RiC Explorer panel - visible when RiC view mode is active for this
     record, or when the host passes alwaysShow (e.g. the RiC-O record page,
     which IS the RiC view). #1425: the old guard read the session-global
     `ric_view_mode`, which the per-record RicViewModeService (v1.154.423)
     replaced - so it stopped rendering. Now it honours the per-record mode. --}}
@php
  $__ricPanelShow = !empty($resourceId) && (
      ($alwaysShow ?? false)
      || (class_exists(\AhgRic\Services\RicViewModeService::class)
          && \AhgRic\Services\RicViewModeService::isRic('information_object', (int) $resourceId))
      || session('ric_view_mode', config('ric.default_view', 'heratio')) === 'ric'
  );
@endphp
@if($__ricPanelShow)
<section id="ric-explorer-panel" class="card mb-3">
  <div class="card-header bg-success text-white d-flex justify-content-between align-items-center py-2">
    <h6 class="mb-0">
      <i class="fas fa-project-diagram me-2"></i>{{ __('RiC Explorer') }}
    </h6>
    <div class="btn-group btn-group-sm">
      <button type="button" class="btn btn-light btn-sm" id="ric-load-btn">
        <i class="fas fa-sync-alt me-1"></i>{{ __('Load') }}
      </button>
      <button type="button" class="btn btn-light btn-sm ric-view-btn active" data-view="2d">2D</button>
      <button type="button" class="btn btn-outline-light btn-sm ric-view-btn" data-view="3d">3D</button>
      <button type="button" class="btn btn-outline-light btn-sm ric-motion-btn"><i class="fas fa-pause" aria-hidden="true"></i> <span>{{ __('Pause movement') }}</span></button>
      <button type="button" class="btn btn-outline-light btn-sm" id="ric-fullscreen-btn" title="{{ __('Fullscreen') }}">
        <i class="fas fa-expand"></i>
      </button>
    </div>
  </div>

  <div class="card-body p-0">
    <div id="ric-mini-graph-container" style="height: 440px; position: relative; overflow: hidden; background: #1a1a2e;">
      <div id="ric-placeholder" style="display:flex; align-items:center; justify-content:center; height:100%; color:#fff;">
        <div class="text-center">
          <i class="fas fa-project-diagram fa-3x mb-2"></i>
          <p>{{ __('Click "Load" to view RiC relationships') }}</p>
        </div>
      </div>
      <div id="ric-loading" style="display:none; align-items:center; justify-content:center; height:100%;">
        <div class="spinner-border text-success"></div>
      </div>
      <div id="ric-graph-2d" style="position:absolute; top:0; left:0; width:100%; height:100%; display:none;"></div>
      <div id="ric-graph-3d" style="position:absolute; top:0; left:0; width:100%; height:100%; display:none;"></div>
      <div class="ric-legend" style="display:none;" id="ric-panel-legend"></div>
    </div>
  </div>
</section>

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

{{-- Drawn by the same code as the RiC Explorer page --}}
<link rel="stylesheet" href="/vendor/ahg-ric/css/ric-explorer.css?v={{ @filemtime(public_path('vendor/ahg-ric/css/ric-explorer.css')) }}">
<script src="{{ asset('vendor/ahg-ric/js/cytoscape.min.js') }}"></script>
<script src="{{ asset('vendor/three/r128/three.min.js') }}"></script>
<script src="{{ asset('vendor/ahg-theme-b5/js/three-spritetext.min.js') }}"></script>
<script src="{{ asset('vendor/ahg-theme-b5/js/3d-force-graph.min.js') }}"></script>
<script src="/vendor/ahg-ric/js/ric-icons.js?v={{ @filemtime(public_path('vendor/ahg-ric/js/ric-icons.js')) }}"></script>
<script src="/vendor/ahg-ric/js/ric-explorer.js?v={{ @filemtime(public_path('vendor/ahg-ric/js/ric-explorer.js')) }}"></script>
<script src="/vendor/ahg-ric/js/ric-graph-alive.js?v={{ @filemtime(public_path('vendor/ahg-ric/js/ric-graph-alive.js')) }}"></script>

<script>
(function() {
  var resourceId = {{ (int)$resourceId }};
  var graphData = null;
  var cy2d = null;
  var graph3d = null;
  var fsGraph = null;
  var currentView = '2d';

  // Movement starts still when the device asks for less motion; one Pause
  // covers the panel and the full screen view.
  var motionPaused = window.RicGraphAlive.calm();
  var alive = null, fsAlive = null;
  function draw(container, view, big) {
    var graph = view === '3d'
      ? window.RicExplorer.init3DGraph(container, graphData)
      : window.RicExplorer.init2DGraph(container, graphData, { nodeSize: big ? 30 : 24, fontSize: big ? '10px' : '9px', padding: big ? 30 : 20 });
    return { graph: graph, alive: graph ? window.RicGraphAlive[view === '3d' ? 'on3D' : 'on2D'](graph, motionPaused) : null };
  }
  function setMotion(paused) {
    motionPaused = paused;
    [alive, fsAlive].forEach(function(a) { if (a) a.pause(paused); });
    document.querySelectorAll('.ric-motion-btn').forEach(function(b) {
      b.querySelector('i').className = 'fas ' + (paused ? 'fa-play' : 'fa-pause');
      b.querySelector('span').textContent = paused ? @json(__('Play movement')) : @json(__('Pause movement'));
    });
  }

  function loadRicData() {
    document.getElementById('ric-placeholder').style.display = 'none';
    document.getElementById('ric-loading').style.display = 'flex';
    document.getElementById('ric-load-btn').disabled = true;

    fetch('{{ route("ric.public-data") }}?id=' + resourceId + '&_=' + Date.now())
      .then(function(r) { return r.json(); })
      .then(function(data) {
        document.getElementById('ric-loading').style.display = 'none';
        if (data.success && data.graphData && data.graphData.nodes && data.graphData.nodes.length > 0) {
          graphData = data.graphData;
          document.getElementById('ric-load-btn').innerHTML = '<i class="fas fa-check me-1"></i>' + graphData.nodes.length + ' ' + @json(__('nodes'));
          document.getElementById('ric-load-btn').classList.replace('btn-light', 'btn-success');
          var legend = document.getElementById('ric-panel-legend');
          legend.innerHTML = window.RicExplorer.legendHtml(graphData, @json(__('Related through context')));
          legend.style.display = 'block';
          showMiniGraph();
        } else {
          document.getElementById('ric-placeholder').innerHTML = '<div class="text-center text-warning"><i class="fas fa-info-circle fa-2x mb-2"></i><p>No data found</p></div>';
          document.getElementById('ric-placeholder').style.display = 'flex';
          document.getElementById('ric-load-btn').disabled = false;
        }
      })
      .catch(function(err) {
        document.getElementById('ric-loading').style.display = 'none';
        document.getElementById('ric-placeholder').innerHTML = '<div class="text-center text-danger"><p>Error: ' + err.message + '</p></div>';
        document.getElementById('ric-placeholder').style.display = 'flex';
        document.getElementById('ric-load-btn').disabled = false;
      });
  }

  function showMiniGraph() {
    var container2d = document.getElementById('ric-graph-2d');
    var container3d = document.getElementById('ric-graph-3d');

    if (currentView === '2d') {
      container3d.style.display = 'none';
      container2d.style.display = 'block';
      setTimeout(function() {
        if (cy2d) cy2d.destroy();
        container2d.innerHTML = '';
        var d = draw(container2d, '2d');
        cy2d = d.graph; alive = d.alive;
      }, 100);
    } else {
      container2d.style.display = 'none';
      container3d.style.display = 'block';
      setTimeout(function() {
        if (graph3d) {
          graph3d._destructor && graph3d._destructor();
          graph3d = null;
        }
        container3d.innerHTML = '';
        var d = draw(container3d, '3d');
        graph3d = d.graph; alive = d.alive;
      }, 100);
    }
  }

  function switchView(view) {
    currentView = view;
    document.querySelectorAll('.ric-view-btn').forEach(function(btn) {
      btn.classList.toggle('active', btn.dataset.view === view);
      btn.classList.toggle('btn-light', btn.dataset.view === view);
      btn.classList.toggle('btn-outline-light', btn.dataset.view !== view);
    });
    if (graphData) showMiniGraph();
  }

  function openFullscreen() {
    if (!graphData) return;
    var modal = document.getElementById('ric-fullscreen-modal');
    var container = document.getElementById('ric-fullscreen-graph');
    modal.style.display = 'block';
    container.innerHTML = '';

    setTimeout(function() {
      var d = draw(container, currentView, true);
      fsGraph = d.graph; fsAlive = d.alive;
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
      var d = draw(container, view, true);
      fsGraph = d.graph; fsAlive = d.alive;
    }, 100);
  }

  // Event listeners
  document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('ric-load-btn').addEventListener('click', loadRicData);
    document.querySelectorAll('.ric-motion-btn').forEach(function(b) {
      b.addEventListener('click', function() { setMotion(!motionPaused); });
    });
    setMotion(motionPaused);

    document.querySelectorAll('.ric-view-btn').forEach(function(btn) {
      btn.addEventListener('click', function() { switchView(this.dataset.view); });
    });

    document.getElementById('ric-fullscreen-btn').addEventListener('click', openFullscreen);
    document.getElementById('ric-close-fullscreen').addEventListener('click', closeFullscreen);

    document.querySelectorAll('.ric-fs-view-btn').forEach(function(btn) {
      btn.addEventListener('click', function() { switchFullscreenView(this.dataset.view); });
    });

    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') closeFullscreen();
    });
  });
})();
</script>
@endif
