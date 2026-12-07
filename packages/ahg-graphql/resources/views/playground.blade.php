@extends('ahg-theme-b5::layout')

@section('title', 'GraphQL Playground')

@section('content')
<div class="container-fluid mt-3">
  <h1><i class="fas fa-project-diagram"></i> {{ __('GraphQL Playground') }}</h1>
  {{-- Audit H-23: say plainly what this is. --}}
  <div class="alert alert-info small">
    {{ __('Limited query interface, not full GraphQL: it answers one query from the list below and always returns that query\'s fixed fields. Field selections, multiple queries, fragments and aliases are ignored. Only limit and offset are read from Variables. For anything else use the REST API v2.') }}
  </div>

  <div class="row">
    {{-- Query Editor --}}
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between">
          <h5 class="mb-0">{{ __('Query') }}</h5>
          <button class="btn btn-sm btn-primary" id="runQuery"><i class="fas fa-play"></i> {{ __('Run') }}</button>
        </div>
        <div class="card-body p-0">
          <textarea id="queryEditor" class="form-control" rows="15" style="font-family: monospace; font-size: 0.85em; border: none; resize: vertical;">{ informationObjects }</textarea>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header"><h6 class="mb-0">{{ __('Variables (JSON)') }}</h6></div>
        <div class="card-body p-0">
          <textarea id="variablesEditor" class="form-control" rows="3" style="font-family: monospace; font-size: 0.85em; border: none;">{"limit": 10, "offset": 0}</textarea>
        </div>
      </div>
    </div>

    {{-- Results --}}
    <div class="col-md-6">
      <div class="card mb-3">
        <div class="card-header d-flex justify-content-between">
          <h5 class="mb-0">{{ __('Result') }}</h5>
          <span id="queryTime" class="text-muted small"></span>
        </div>
        <div class="card-body p-0">
          <pre id="resultOutput" style="min-height: 300px; max-height: 500px; overflow: auto; margin: 0; padding: 1rem; font-size: 0.85em; background: #f8f9fa;"></pre>
        </div>
      </div>
    </div>
  </div>

  {{-- Schema Reference --}}
  <div class="card">
    <div class="card-header"><h5 class="mb-0">{{ __('Schema Reference') }}</h5></div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6">
          <h6>{{ __('Queries') }}</h6>
          <table class="table table-sm">
            @foreach($schema['queries'] ?? [] as $query => $returnType)
            <tr>
              <td><code>{{ $query }}</code></td>
              <td><span class="badge bg-info">{{ $returnType }}</span></td>
            </tr>
            @endforeach
          </table>
        </div>
        <div class="col-md-6">
          <h6>{{ __('Types') }}</h6>
          @foreach($schema['types'] ?? [] as $type)
          <div class="mb-2">
            <strong>{{ $type['name'] }}</strong>
            <div class="small text-muted">{{ implode(', ', $type['fields'] ?? []) }}</div>
          </div>
          @endforeach
        </div>
      </div>

      <h6 class="mt-3">{{ __('Example Queries') }}</h6>
      <div class="row">
        <div class="col-md-4">
          <button class="btn btn-sm btn-outline-secondary example-query mb-1" data-query='{ informationObjects }'>{{ __('List IOs') }}</button>
          <button class="btn btn-sm btn-outline-secondary example-query mb-1" data-query='{ informationObject(id: 2) }'>{{ __('Get IO by ID') }}</button>
        </div>
        <div class="col-md-4">
          <button class="btn btn-sm btn-outline-secondary example-query mb-1" data-query='{ actors }'>{{ __('List Actors') }}</button>
          <button class="btn btn-sm btn-outline-secondary example-query mb-1" data-query='{ actor(id: 2) }'>{{ __('Get Actor by ID') }}</button>
        </div>
        <div class="col-md-4">
          <button class="btn btn-sm btn-outline-secondary example-query mb-1" data-query='{ repositories }'>{{ __('List Repositories') }}</button>
          <button class="btn btn-sm btn-outline-secondary example-query mb-1" data-query='{ __schema }'>{{ __('Query list') }}</button>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
const endpoint = '{{ route("ahggraphql.execute") }}';
const csrfToken = '{{ csrf_token() }}';

document.getElementById('runQuery').addEventListener('click', runQuery);
document.getElementById('queryEditor').addEventListener('keydown', function(e) {
  if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); runQuery(); }
});

document.querySelectorAll('.example-query').forEach(btn => {
  btn.addEventListener('click', function() {
    document.getElementById('queryEditor').value = this.dataset.query;
    runQuery();
  });
});

function runQuery() {
  const query = document.getElementById('queryEditor').value;
  const variables = document.getElementById('variablesEditor').value;
  const output = document.getElementById('resultOutput');
  const timeEl = document.getElementById('queryTime');

  output.textContent = 'Loading...';
  const start = performance.now();

  fetch(endpoint, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
    body: JSON.stringify({ query: query, variables: variables })
  })
  .then(r => r.json())
  .then(data => {
    const elapsed = Math.round(performance.now() - start);
    timeEl.textContent = elapsed + 'ms';
    output.textContent = JSON.stringify(data, null, 2);
  })
  .catch(err => {
    output.textContent = 'Error: ' + err.message;
    timeEl.textContent = '';
  });
}
</script>
@endpush
@endsection
