@extends('theme::layouts.1col')
@section('title', $offer->reference)
@section('content')
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('transfer.index') }}">{{ __('Transfer offers') }}</a></li>
    <li class="breadcrumb-item active">{{ $offer->reference }}</li>
  </ol></nav>
  <h1 class="h3">{{ $offer->reference }} <small class="text-muted">{{ $statuses[$offer->status] ?? $offer->status }}</small></h1>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

  <table class="table table-bordered">
    <tbody>
      <tr><th style="width:14rem">{{ __('Title') }}</th><td>{{ $offer->title }}</td></tr>
      <tr><th>{{ __('Transferring body') }}</th><td>{{ $offer->body_name }}@if($offer->external_reference) ({{ $offer->external_reference }})@endif</td></tr>
      <tr><th>{{ __('Destination archive') }}</th><td>{{ $offer->destination_name ?: '-' }}</td></tr>
      @if($offer->custodial_history)<tr><th>{{ __('Custodial history') }}</th><td>{!! nl2br(e($offer->custodial_history)) !!}</td></tr>@endif
      @if($offer->rights_statement)<tr><th>{{ __('Rights and access') }}</th><td>{!! nl2br(e($offer->rights_statement)) !!}</td></tr>@endif
      @if($offer->disposal_authority)<tr><th>{{ __('Disposal authority') }}</th><td>{{ $offer->disposal_authority }}</td></tr>@endif
      @if($offer->decided_at)<tr><th>{{ __('Selection sent') }}</th><td>{{ $offer->decided_by_name ?: '-' }}, {{ $offer->decided_at }}@if($offer->transfer_due) - {{ __('transfer due by :date', ['date' => $offer->transfer_due]) }}@endif</td></tr>@endif
      @if($offer->package_sha256)<tr><th>{{ __('Package') }}</th><td><code>{{ $offer->package_sha256 }}</code></td></tr>@endif
      @if($offer->accession_id)<tr><th>{{ __('Accession') }}</th><td>@if($accessionSlug)<a href="{{ route('accession.show', $accessionSlug) }}">{{ __('Open the accession') }}</a>@endif @if($offer->aip_package_id) - {{ __('AIP package #:id', ['id' => $offer->aip_package_id]) }}@endif</td></tr>@endif
    </tbody>
  </table>
  <p><a href="{{ route('transfer.decision-file', $offer->id) }}">{{ __('Decision document (JSON)') }}</a></p>

  <h2 class="h5">{{ __('Manifest') }}</h2>
  <table class="table table-bordered table-sm">
    <thead><tr><th>#</th><th>{{ __('Reference') }}</th><th>{{ __('Title') }}</th><th>{{ __('Dates') }}</th><th>{{ __('Extent') }}</th><th>{{ __('Disposal authority') }}</th><th>{{ __('Decision') }}</th>@if($isStaff && in_array($offer->status, ['submitted', 'decided'], true))<th>{{ __('Decide') }}</th>@endif</tr></thead>
    <tbody>
    @foreach($lines as $l)
      <tr>
        <td>{{ $l->line_no }}</td><td>{{ $l->reference }}</td><td>{{ $l->title }}</td><td>{{ $l->date_range }}</td><td>{{ $l->extent }}</td><td>{{ $l->disposal_authority ?: $l->schedule_code }}</td>
        <td>
          @if($showOutcome && $l->decision)
            <strong>{{ $decisions[$l->decision] ?? $l->decision }}</strong>
            @if($l->reason)<br>{{ $reasons[$l->reason] ?? $l->reason }}@endif
            @if($l->reason_note)<br><span class="small">{{ $l->reason_note }}</span>@endif
            <br><span class="small text-muted">{{ $l->decided_by_name }}, {{ $l->decided_at }}</span>
            @if($l->return_note)<br><span class="small">{{ $l->return_note }}</span>@endif
            @if($l->department_answer)<br><span class="small">{{ __('Department answer') }}: {{ $l->department_answer }}</span>@endif
            @if(! $isStaff && $l->decision === 'query' && $offer->status === 'decided')
              <form method="post" action="{{ route('transfer.answer', [$offer->id, $l->id]) }}" class="mt-1">@csrf
                <label class="visually-hidden" for="answer-{{ $l->id }}">{{ __('Answer') }}</label>
                <textarea name="answer" id="answer-{{ $l->id }}" class="form-control form-control-sm" rows="2" required></textarea>
                <button class="btn btn-sm atom-btn-white mt-1">{{ __('Answer the query') }}</button></form>
            @endif
          @else - @endif
        </td>
        @if($isStaff && ($offer->status === 'submitted' || ($offer->status === 'decided' && $l->decision === 'query')))
          <td>
            <form method="post" action="{{ route('transfer.decide-line', [$offer->id, $l->id]) }}">@csrf
              <label class="visually-hidden" for="decision-{{ $l->id }}">{{ __('Decision') }}</label>
              <select name="decision" id="decision-{{ $l->id }}" class="form-select form-select-sm mb-1">@foreach($decisions as $code => $label)<option value="{{ $code }}" @selected($l->decision === $code)>{{ $label }}</option>@endforeach</select>
              <label class="visually-hidden" for="reason-{{ $l->id }}">{{ __('Reason') }}</label>
              <select name="reason" id="reason-{{ $l->id }}" class="form-select form-select-sm mb-1"><option value="">{{ __('Reason (required to decline)') }}</option>@foreach($reasons as $code => $label)<option value="{{ $code }}" @selected($l->reason === $code)>{{ $label }}</option>@endforeach</select>
              <label class="visually-hidden" for="note-{{ $l->id }}">{{ __('Note') }}</label>
              <input name="reason_note" id="note-{{ $l->id }}" class="form-control form-control-sm mb-1" placeholder="{{ __('Note or query') }}" value="{{ $l->reason_note }}">
              <button class="btn btn-sm atom-btn-white">{{ __('Save') }}</button>
            </form>
          </td>
        @elseif($isStaff && $offer->status === 'decided')<td></td>@endif
      </tr>
    @endforeach
    </tbody>
  </table>

  <div class="d-flex flex-wrap gap-2 mb-4">
    @if($isStaff && $offer->status === 'submitted')
      <form method="post" action="{{ route('transfer.send-decision', $offer->id) }}">@csrf<button class="btn atom-btn-white">{{ __('Send the selection to the department') }}</button></form>
    @endif
    @if($offer->status === 'decided')
      <form method="post" action="{{ route('transfer.package', $offer->id) }}">@csrf<button class="btn atom-btn-white">{{ __('Package the selected items') }}</button></form>
    @endif
    @if($offer->status === 'packaged')
      <form method="post" action="{{ route('transfer.transmit', $offer->id) }}">@csrf<button class="btn atom-btn-white">{{ __('Mark the transfer as sent') }}</button></form>
    @endif
    @if($isStaff && in_array($offer->status, ['packaged', 'transmitted', 'received'], true))
      <form method="post" action="{{ route('transfer.receive', $offer->id) }}">@csrf<button class="btn atom-btn-white">{{ __('Check the receipt against the selection') }}</button></form>
    @endif
    @if($isStaff && $offer->status === 'received')
      <form method="post" action="{{ route('transfer.close-receipt', $offer->id) }}">@csrf<button class="btn atom-btn-white">{{ __('Close the receipt') }}</button></form>
    @endif
    @if($isStaff && $offer->status === 'receipt_closed')
      <form method="post" action="{{ route('transfer.ingest', $offer->id) }}">@csrf<button class="btn atom-btn-white">{{ __('Ingest: make the accession and AIP') }}</button></form>
    @endif
  </div>

  @if($issues)
    <h2 class="h5">{{ __('Receipt discrepancies') }}</h2>
    <table class="table table-bordered table-sm">
      <thead><tr><th>{{ __('Item') }}</th><th>{{ __('Problem') }}</th><th>{{ __('Resolution') }}</th></tr></thead>
      <tbody>
      @foreach($issues as $i)
        <tr>
          <td>{{ $i->reference }}</td>
          <td>{{ ['missing' => __('Selected but not received'), 'unexpected' => __('Received but not selected'), 'checksum' => __('Checksum failed')][$i->kind] ?? $i->kind }}</td>
          <td>
            @if($i->resolved_at){{ $i->resolution }} <span class="small text-muted">({{ $i->resolved_by_name }}, {{ $i->resolved_at }})</span>
            @elseif($isStaff)
              <form method="post" action="{{ route('transfer.resolve-issue', [$offer->id, $i->id]) }}" class="d-flex gap-1">@csrf
                <label class="visually-hidden" for="res-{{ $i->id }}">{{ __('Resolution') }}</label>
                <input name="resolution" id="res-{{ $i->id }}" class="form-control form-control-sm" required>
                <button class="btn btn-sm atom-btn-white">{{ __('Record') }}</button></form>
            @else - @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
