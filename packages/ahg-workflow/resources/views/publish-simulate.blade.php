@extends('theme::layouts.1col')
@section('title', 'Publish Simulation')
@section('body-class', 'workflow simulate')
@section('content')
  <div class="multiline-header d-flex align-items-center mb-3"><i class="fas fa-3x fa-play-circle me-3" aria-hidden="true"></i><div class="d-flex flex-column"><h1 class="mb-0">{{ __('Publish Readiness Simulation') }}</h1></div></div>
  <div class="card"><div class="card-header fw-semibold"><i class="fas fa-play-circle me-2"></i>{{ __('Gate Results') }}</div><div class="card-body">
    <p class="text-muted">{{ __('Nothing is published or saved by this page.') }}</p>
    @forelse($gates as $gate)
      @php [$bg, $icon] = ['pass' => ['bg-light', 'check-circle text-success'], 'warning' => ['bg-warning bg-opacity-10', 'exclamation-circle text-warning']][$gate->status] ?? ['bg-danger bg-opacity-10', 'times-circle text-danger']; @endphp
      <div class="d-flex align-items-center gap-2 mb-2 p-2 rounded {{ $bg }}">
        <i class="fas fa-{{ $icon }} fa-lg" aria-hidden="true"></i>
        <div><strong>{{ $gate->name }}</strong><span class="visually-hidden">: {{ __(ucfirst($gate->status)) }}</span>@if($gate->message)<br><small class="text-muted">{{ $gate->message }}</small>@endif</div>
      </div>
    @empty
      <p class="text-muted">{{ __('No gates configured.') }}</p>
    @endforelse
    <div class="mt-3"><span class="badge bg-{{ $allPassed ? 'success' : 'danger' }} fs-6">{{ $allPassed ? __('Ready to Publish') : __('Not Ready') }}</span></div>
  </div></div>

  <div class="card mt-3"><div class="card-header fw-semibold"><i class="fas fa-eye me-2" aria-hidden="true"></i>{{ __('What the public would see') }}</div><div class="card-body p-0">
    <table class="table table-bordered mb-0"><tbody>
      @foreach($preview as $label => $value)
        <tr><th style="width:220px">{{ $label }}</th><td>@if(filled($value)){!! nl2br(e($value)) !!}@else<span class="text-muted">-</span>@endif</td></tr>
      @endforeach
    </tbody></table>
  </div></div>
  <div class="mt-3">
    <a href="{{ route('workflow.publish-readiness', $objectId) }}" class="btn atom-btn-white"><i class="fas fa-clipboard-check me-1"></i> {{ __('Publish Readiness') }}</a>
    @if($slug)<a href="{{ url('/'.$slug) }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Back to record') }}</a>@endif
  </div>
@endsection
