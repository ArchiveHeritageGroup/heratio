{{-- heratio#1800: handover document, filled in from the record, printable, and the form to record it signed. --}}
@extends('theme::layouts.1col')

@section('title', ($direction === 'out' ? __('Handover document') : __('Return document')).' - '.$subject['number'])

@section('content')
<div class="container-fluid py-4">
  @if(session('success'))<div class="alert alert-success d-print-none">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger d-print-none" role="alert"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <div class="d-flex justify-content-between align-items-center mb-3 d-print-none flex-wrap gap-2">
    <a href="{{ $subject['url'] }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to :number', ['number' => $subject['number']]) }}</a>
    <div class="d-flex gap-2">
      <a href="{{ route('loan.handover', [$subject['type'], $subject['id'], 'out']) }}" class="btn btn-sm {{ $direction === 'out' ? 'btn-primary' : 'btn-outline-primary' }}">{{ __('Handover') }}</a>
      <a href="{{ route('loan.handover', [$subject['type'], $subject['id'], 'return']) }}" class="btn btn-sm {{ $direction === 'return' ? 'btn-primary' : 'btn-outline-primary' }}">{{ __('Return') }}</a>
      <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="fas fa-print me-1"></i>{{ __('Print') }}</button>
    </div>
  </div>

  <article class="border rounded p-4 bg-white">
    <h1 class="h3">{{ $direction === 'out' ? __('Handover document') : __('Return document') }}</h1>
    <p class="text-muted mb-3">{{ $subject['title'] }} {{ $subject['number'] }}</p>

    <dl class="row">
      <dt class="col-sm-3">{{ __('Place') }}</dt><dd class="col-sm-9">{{ $subject['place'] ?: '-' }}</dd>
      <dt class="col-sm-3">{{ __('Responsible person') }}</dt><dd class="col-sm-9">{{ $subject['responsible'] ?: '-' }}</dd>
      <dt class="col-sm-3">{{ __('Period') }}</dt><dd class="col-sm-9">{{ $subject['from'] ?: '-' }} {{ __('to') }} {{ $subject['to'] ?: '-' }}</dd>
      @if($subject['conditions'] !== '')<dt class="col-sm-3">{{ __('Conditions of use') }}</dt><dd class="col-sm-9" style="white-space:pre-line">{{ $subject['conditions'] }}</dd>@endif
      @if($subject['insurance'] !== '')<dt class="col-sm-3">{{ __('Insurance') }}</dt><dd class="col-sm-9">{{ $subject['insurance'] }}</dd>@endif
    </dl>

    <form method="POST" action="{{ route('loan.handover.sign', [$subject['type'], $subject['id'], $direction]) }}" enctype="multipart/form-data">
      @csrf
      <table class="table table-bordered align-middle">
        <caption class="visually-hidden">{{ __('Items handed over') }}</caption>
        <thead><tr><th scope="col">{{ __('Item') }}</th><th scope="col">{{ __('Condition (latest report)') }}</th><th scope="col">{{ $direction === 'out' ? __('Remarks at handover') : __('Condition on return') }}</th></tr></thead>
        <tbody>
          @forelse($subject['items'] as $item)
            <tr>
              <td>
                @if($item['thumbnail'])<img src="{{ url($item['thumbnail']) }}" alt="" style="max-width:80px;max-height:80px" class="me-2 float-start">@endif
                <strong>{{ $item['title'] }}</strong>@if($item['identifier'])<br><span class="small text-muted">{{ $item['identifier'] }}</span>@endif
              </td>
              <td>
                @if($item['condition'])
                  {{ $item['condition']['rating'] ?: '-' }} <span class="small text-muted">({{ $item['condition']['date'] }})</span>
                  @if($item['condition']['summary'])<div class="small">{{ $item['condition']['summary'] }}</div>@endif
                @else
                  <span class="text-muted">{{ __('No condition report') }}</span>
                @endif
              </td>
              <td>
                <label class="visually-hidden" for="remarks-{{ $item['id'] }}">{{ __('Remarks for :title', ['title' => $item['title']]) }}</label>
                <textarea class="form-control form-control-sm" rows="2" id="remarks-{{ $item['id'] }}" name="remarks[{{ $item['id'] }}]">{{ old('remarks.'.$item['id']) }}</textarea>
              </td>
            </tr>
          @empty
            <tr><td colspan="3" class="text-muted">{{ __('No approved items.') }}</td></tr>
          @endforelse
        </tbody>
      </table>

      <p>{{ $wording }}</p>

      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <h2 class="h6">{{ $direction === 'out' ? __('Handed over by') : __('Returned by') }}</h2>
          <label class="form-label" for="handed_by_name">{{ __('Name') }}</label>
          <input type="text" class="form-control" id="handed_by_name" name="handed_by_name" value="{{ old('handed_by_name') }}" required>
          <label class="form-label mt-2" for="handed_by_date">{{ __('Date') }}</label>
          <input type="date" class="form-control" id="handed_by_date" name="handed_by_date" value="{{ old('handed_by_date', date('Y-m-d')) }}" required>
          <p class="mt-4 border-bottom">{{ __('Signature') }}</p>
        </div>
        <div class="col-md-6">
          <h2 class="h6">{{ $direction === 'out' ? __('Received by') : __('Received back by') }}</h2>
          <label class="form-label" for="received_by_name">{{ __('Name') }}</label>
          <input type="text" class="form-control" id="received_by_name" name="received_by_name" value="{{ old('received_by_name') }}" required>
          <label class="form-label mt-2" for="received_by_date">{{ __('Date') }}</label>
          <input type="date" class="form-control" id="received_by_date" name="received_by_date" value="{{ old('received_by_date', date('Y-m-d')) }}" required>
          <p class="mt-4 border-bottom">{{ __('Signature') }}</p>
        </div>
      </div>

      <div class="d-print-none border-top pt-3">
        @if($direction === 'return' && ! $signedOut)
          <div class="alert alert-warning">{{ __('Record the handover when the items went out first.') }}</div>
        @endif
        <label class="form-label" for="signed_copy">{{ __('Signed copy (PDF or image of the printed, signed document)') }}</label>
        <input type="file" class="form-control mb-2" id="signed_copy" name="signed_copy" accept=".pdf,.jpg,.jpeg,.png,.tif,.tiff" required>
        <button type="submit" class="btn btn-primary">{{ __('Record signed document') }}</button>
      </div>
    </form>
  </article>

  @if($records)
    <div class="card mt-4 d-print-none">
      <div class="card-header">{{ __('Recorded') }}</div>
      <ul class="list-group list-group-flush">
        @foreach($records as $r)
          <li class="list-group-item">
            <strong>{{ $r->direction === 'out' ? __('Handover') : __('Return') }}</strong>
            - {{ $r->status === 'signed' ? __('signed by :a and :b', ['a' => $r->handed_by_name, 'b' => $r->received_by_name]) : __('not signed: :reason', ['reason' => $r->waiver_reason]) }}
            <span class="small text-muted">{{ substr((string) $r->created_at, 0, 16) }}</span>
            @if($r->file_path)<a class="ms-2" href="{{ route('loan.handover.file', $r->id) }}">{{ __('Signed copy') }}</a>@endif
          </li>
        @endforeach
      </ul>
    </div>
  @endif
</div>
@endsection
