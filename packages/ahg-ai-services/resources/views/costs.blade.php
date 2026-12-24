{{--
  AI Services - Per-tenant / per-service cost dashboard (Issue #667 Phase 1).

  Reads from ahg_ai_call_cost via CostService::totals() to render:
    - one summary row per gated service for the selected window
    - an overall total
    - the 100 most recent call rows for spot-inspection
    - the current ahg_ai_pricing rates

  @copyright  Johan Pieterse / Plain Sailing Information Systems
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.1col')
@section('title', 'AI Costs')
@section('body-class', 'admin ai-services costs')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="mb-0"><i class="bi bi-currency-dollar"></i> {{ __('AI Cost Dashboard') }}</h1>
  <a href="{{ route('admin.ai.index') }}" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-1"></i>{{ __('Back to AI Services') }}
  </a>
</div>

<p class="text-muted">{{ __('Per-call inference cost, summed by service. Costs in USD are computed from') }} <code>ahg_ai_pricing</code> {{ __('at insert time; local or amortised models record 0.') }}</p>

<form method="get" class="row g-2 mb-4">
  <div class="col-auto">
    <label for="tenant_id" class="col-form-label">{{ __('Tenant ID') }}</label>
  </div>
  <div class="col-auto">
    <input id="tenant_id" name="tenant_id" type="number" min="0" value="{{ $tenantId !== null ? $tenantId : '' }}" placeholder="{{ __('all') }}" class="form-control form-control-sm">
  </div>
  <div class="col-auto">
    <label for="since" class="col-form-label">{{ __('Since') }}</label>
  </div>
  <div class="col-auto">
    <input id="since" name="since" type="datetime-local" value="{{ \Illuminate\Support\Carbon::parse($since)->format('Y-m-d\TH:i') }}" class="form-control form-control-sm">
  </div>
  <div class="col-auto">
    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-funnel me-1"></i>{{ __('Apply') }}</button>
  </div>
</form>

<div class="row mb-4">
  <div class="col-md-3">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase">{{ __('Total cost') }}</div>
        <div class="h3 mb-0">${{ number_format((float) ($overall['total_usd'] ?? 0), 4) }}</div>
        <div class="text-muted small">{{ __('USD over selected window') }}</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase">{{ __('Calls') }}</div>
        <div class="h3 mb-0">{{ number_format((int) ($overall['calls'] ?? 0)) }}</div>
        <div class="text-muted small">{{ __('inference dispatches') }}</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase">{{ __('Tokens') }}</div>
        <div class="h3 mb-0">{{ number_format((int) ($overall['tokens_in'] ?? 0) + (int) ($overall['tokens_out'] ?? 0)) }}</div>
        <div class="text-muted small">{{ __('in :input / out :output', ['input' => number_format((int) ($overall['tokens_in'] ?? 0)), 'output' => number_format((int) ($overall['tokens_out'] ?? 0))]) }}</div>
      </div>
    </div>
  </div>
  <div class="col-md-3">
    <div class="card shadow-sm h-100">
      <div class="card-body">
        <div class="text-muted small text-uppercase">{{ __('Energy (estimate)') }}</div>
        @if($overall['energy_wh'] === null)
          <div class="h3 mb-0">{{ __('Not estimated') }}</div>
          <div class="text-muted small">{{ __('no watts figure set - see below') }}</div>
        @else
          <div class="h3 mb-0">{{ number_format($overall['energy_wh'] / 1000, 3) }} kWh</div>
          <div class="text-muted small">{{ __('estimated, not measured - see below') }}</div>
        @endif
      </div>
    </div>
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-white"><strong><i class="bi bi-bar-chart me-2"></i>{{ __('By service') }}</strong></div>
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>{{ __('Service') }}</th>
          <th class="text-end">{{ __('Calls') }}</th>
          <th class="text-end">{{ __('Tokens in') }}</th>
          <th class="text-end">{{ __('Tokens out') }}</th>
          <th class="text-end">{{ __('Cost (USD)') }}</th>
          <th class="text-end">{{ __('Energy, kWh (estimate)') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($totalsByService as $svc => $t)
        <tr>
          <td><code>{{ $svc }}</code></td>
          <td class="text-end">{{ number_format((int) ($t['calls'] ?? 0)) }}</td>
          <td class="text-end">{{ number_format((int) ($t['tokens_in'] ?? 0)) }}</td>
          <td class="text-end">{{ number_format((int) ($t['tokens_out'] ?? 0)) }}</td>
          <td class="text-end">${{ number_format((float) ($t['total_usd'] ?? 0), 4) }}</td>
          <td class="text-end">{{ $t['energy_wh'] === null ? (($t['calls'] ?? 0) > 0 ? __('Not estimated') : '-') : number_format($t['energy_wh'] / 1000, 4) }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-white"><strong><i class="bi bi-lightning-charge me-2"></i>{{ __('By model, with estimated energy') }}</strong></div>
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>{{ __('Model') }}</th>
          <th class="text-end">{{ __('Calls') }}</th>
          <th class="text-end">{{ __('Call time (s)') }}</th>
          <th class="text-end">{{ __('GPU time (s)') }}</th>
          <th class="text-end">{{ __('Cost (USD)') }}</th>
          <th class="text-end">{{ __('Watts') }}</th>
          <th class="text-end">{{ __('Energy, kWh (estimate)') }}</th>
          <th class="text-end">{{ __('Wh per call') }}</th>
        </tr>
      </thead>
      <tbody>
        @forelse($byModel as $m)
        <tr>
          <td><code class="small">{{ $m['model_id'] }}</code></td>
          <td class="text-end">{{ number_format($m['calls']) }}</td>
          <td class="text-end">{{ number_format($m['duration_ms'] / 1000, 1) }}</td>
          <td class="text-end">{{ $m['gpu_calls'] > 0 ? number_format($m['gpu_ms'] / 1000, 1).' ('.trans_choice(':count call|:count calls', $m['gpu_calls']).')' : '-' }}</td>
          <td class="text-end">${{ number_format($m['total_usd'], 4) }}</td>
          <td class="text-end">{{ $m['watts'] !== null ? number_format($m['watts']) : '-' }}</td>
          <td class="text-end">{{ $m['energy_wh'] === null ? __('Not estimated') : number_format($m['energy_wh'] / 1000, 4) }}</td>
          <td class="text-end">{{ $m['energy_wh'] !== null && $m['calls'] > 0 ? number_format($m['energy_wh'] / $m['calls'], 3) : '-' }}</td>
        </tr>
        @empty
        <tr><td colspan="8" class="text-center text-muted py-3">{{ __('No inference calls recorded in this window.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="card-body border-top small">
    <p class="mb-2">{{ __('Energy is an estimate, not a measurement: a watts figure times the time of each call. Where the AI gateway reported the GPU time of a call, that time is used; otherwise the logged duration of the call is used, which includes queueing and network time and so overstates the GPU time. The watts figure covers the graphics card only, not the rest of the server or cooling. Use it to compare services and models, not as a meter reading.') }}</p>
    @if($energy['estimated_calls'] > 0)
      <p class="mb-2">{{ __(':duration of :estimated estimated calls in this window used the call duration, because the gateway did not report GPU time for them.', ['duration' => number_format($energy['duration_basis_calls']), 'estimated' => number_format($energy['estimated_calls'])]) }}</p>
    @endif
    @if($energy['not_estimated_calls'] > 0)
      <p class="mb-2">{{ trans_choice(':count call is not estimated: its model has no watts figure, or no time was logged.|:count calls are not estimated: their model has no watts figure, or no time was logged.', $energy['not_estimated_calls']) }}</p>
    @endif
    <form method="post" action="{{ route('admin.ai-services.cost.energy') }}">
      @csrf
      <div class="row g-2 align-items-center mb-2">
        <div class="col-auto"><label for="watts" class="col-form-label">{{ __('Site-wide watts figure') }}</label></div>
        <div class="col-auto"><input id="watts" name="watts" type="number" step="1" min="0" max="5000" value="{{ $energyWatts !== null ? (int) round($energyWatts) : '' }}" class="form-control form-control-sm" placeholder="{{ __('not set') }}"></div>
        <div class="col-auto text-muted">{{ __('Used for any model without its own figure. Leave empty for none: those calls are then shown as not estimated.') }}</div>
      </div>
      @php
        $wattModels = collect($byModel)->pluck('model_id')->merge(array_keys($modelWatts))->unique()->values();
      @endphp
      @if($wattModels->isNotEmpty())
        <table class="table table-sm mb-2 w-auto">
          <thead><tr><th>{{ __('Model') }}</th><th>{{ __('Watts for this model') }}</th></tr></thead>
          <tbody>
          @foreach($wattModels as $i => $model)
            <tr>
              <td><code class="small">{{ $model }}</code><input type="hidden" name="models[{{ $i }}][model]" value="{{ $model }}"></td>
              <td><label class="visually-hidden" for="mw-{{ $i }}">{{ __('Watts for :model', ['model' => $model]) }}</label>
                <input id="mw-{{ $i }}" name="models[{{ $i }}][watts]" type="number" step="1" min="0" max="5000" value="{{ isset($modelWatts[$model]) ? (int) round($modelWatts[$model]) : '' }}" class="form-control form-control-sm" placeholder="{{ __('site-wide') }}"></td>
            </tr>
          @endforeach
          </tbody>
        </table>
      @endif
      <button type="submit" class="btn btn-sm btn-primary">{{ __('Save') }}</button>
    </form>
    @error('watts')<div class="text-danger mt-1">{{ $message }}</div>@enderror
    @foreach($errors->get('models.*') as $msgs)<div class="text-danger mt-1">{{ implode(' ', $msgs) }}</div>@endforeach
    @if(session('status'))<div class="text-success mt-1">{{ session('status') }}</div>@endif
  </div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-header bg-white"><strong><i class="bi bi-clock-history me-2"></i>{{ __('Recent calls (last 100)') }}</strong></div>
  <div class="table-responsive">
    <table class="table table-sm table-hover mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>{{ __('Time') }}</th>
          <th>{{ __('Tenant') }}</th>
          <th>{{ __('Service') }}</th>
          <th>{{ __('Model') }}</th>
          <th class="text-end">{{ __('In') }}</th>
          <th class="text-end">{{ __('Out') }}</th>
          <th class="text-end">{{ __('ms') }}</th>
          <th class="text-end">{{ __('Cost') }}</th>
          <th>{{ __('Request') }}</th>
        </tr>
      </thead>
      <tbody>
        @forelse($recent as $row)
        <tr>
          <td class="small text-nowrap">{{ $row->called_at }}</td>
          <td>{{ $row->tenant_id }}</td>
          <td><code>{{ $row->service }}</code></td>
          <td><code class="small">{{ $row->model_id }}</code></td>
          <td class="text-end">{{ number_format((int) $row->tokens_in) }}</td>
          <td class="text-end">{{ number_format((int) $row->tokens_out) }}</td>
          <td class="text-end">{{ $row->duration_ms !== null ? number_format((int) $row->duration_ms) : '-' }}</td>
          <td class="text-end">{{ $row->cost_usd !== null ? '$' . number_format((float) $row->cost_usd, 4) : '-' }}</td>
          <td class="small text-muted">{{ $row->request_id ?? '-' }}</td>
        </tr>
        @empty
        <tr><td colspan="9" class="text-center text-muted py-3">{{ __('No inference calls recorded in this window.') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-header bg-white"><strong><i class="bi bi-tag me-2"></i>{{ __('Model pricing reference') }}</strong></div>
  <div class="table-responsive">
    <table class="table table-sm table-striped mb-0 align-middle">
      <thead class="table-light">
        <tr>
          <th>{{ __('Model') }}</th>
          <th class="text-end">{{ __('Input / 1k tokens') }}</th>
          <th class="text-end">{{ __('Output / 1k tokens') }}</th>
          <th>{{ __('Currency') }}</th>
          <th>{{ __('Notes') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($pricing as $p)
        <tr>
          <td><code>{{ $p->model_id }}</code></td>
          <td class="text-end">${{ number_format((float) $p->input_cost_per_1k_tokens, 6) }}</td>
          <td class="text-end">${{ number_format((float) $p->output_cost_per_1k_tokens, 6) }}</td>
          <td>{{ $p->currency }}</td>
          <td class="small text-muted">{{ $p->notes }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
