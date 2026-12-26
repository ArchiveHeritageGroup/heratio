@extends('theme::layouts.1col')
@section('title', __('Transfer reports'))
@section('content')
<div class="container py-4">
  <nav aria-label="{{ __('breadcrumb') }}" class="mb-3"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('transfer.index') }}">{{ __('Transfer offers') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Reports') }}</li>
  </ol></nav>
  <h1 class="h3">{{ __('Transfer reports') }}</h1>
  <form method="get" class="row g-2 mb-3">
    <div class="col-auto"><label class="form-label" for="from">{{ __('From') }}</label><input type="date" name="from" id="from" class="form-control form-control-sm" value="{{ request('from') }}"></div>
    <div class="col-auto"><label class="form-label" for="to">{{ __('To') }}</label><input type="date" name="to" id="to" class="form-control form-control-sm" value="{{ request('to') }}"></div>
    <div class="col-auto align-self-end"><button class="btn btn-sm atom-btn-white">{{ __('Filter') }}</button></div>
  </form>

  <h2 class="h5">{{ __('Offers by department and status') }}</h2>
  <table class="table table-bordered table-sm"><thead><tr><th>{{ __('Transferring body') }}</th><th>{{ __('Status') }}</th><th>{{ __('Offers') }}</th></tr></thead><tbody>
    @forelse($report['by_body_status'] as $r)<tr><td>{{ $r->body }}</td><td>{{ $statuses[$r->status] ?? $r->status }}</td><td>{{ $r->total }}</td></tr>@empty<tr><td colspan="3" class="text-muted">-</td></tr>@endforelse
  </tbody></table>

  <h2 class="h5">{{ __('Take-on rate') }}</h2>
  <table class="table table-bordered table-sm"><thead><tr><th>{{ __('Transferring body') }}</th><th>{{ __('Lines decided') }}</th><th>{{ __('Taken on') }}</th><th>{{ __('Not taken on') }}</th><th>{{ __('Query') }}</th><th>{{ __('Rate') }}</th></tr></thead><tbody>
    @forelse($report['take_on'] as $r)<tr><td>{{ $r->body }}</td><td>{{ $r->decided }}</td><td>{{ $r->taken }}</td><td>{{ $r->declined }}</td><td>{{ $r->queried }}</td><td>{{ $r->decided ? round(100 * $r->taken / $r->decided) : 0 }}%</td></tr>@empty<tr><td colspan="6" class="text-muted">-</td></tr>@endforelse
  </tbody></table>

  <h2 class="h5">{{ __('Reasons for not taking on') }}</h2>
  <table class="table table-bordered table-sm"><thead><tr><th>{{ __('Reason') }}</th><th>{{ __('Lines') }}</th></tr></thead><tbody>
    @forelse($report['reasons'] as $r)<tr><td>{{ $reasons[$r->reason] ?? $r->reason }}</td><td>{{ $r->total }}</td></tr>@empty<tr><td colspan="2" class="text-muted">-</td></tr>@endforelse
  </tbody></table>

  <h2 class="h5">{{ __('Transfers overdue after selection') }}</h2>
  <table class="table table-bordered table-sm"><thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Transferring body') }}</th><th>{{ __('Due') }}</th></tr></thead><tbody>
    @forelse($report['overdue'] as $r)<tr><td><a href="{{ route('transfer.show', $r->id) }}">{{ $r->reference }}</a></td><td>{{ $r->body }}</td><td>{{ $r->transfer_due }}</td></tr>@empty<tr><td colspan="3" class="text-muted">-</td></tr>@endforelse
  </tbody></table>

  <h2 class="h5">{{ __('Receipts with discrepancies') }}</h2>
  <table class="table table-bordered table-sm"><thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Discrepancies') }}</th><th>{{ __('Unresolved') }}</th></tr></thead><tbody>
    @forelse($report['discrepancies'] as $r)<tr><td><a href="{{ route('transfer.show', $r->id) }}">{{ $r->reference }}</a></td><td>{{ $r->issues }}</td><td>{{ $r->unresolved }}</td></tr>@empty<tr><td colspan="3" class="text-muted">-</td></tr>@endforelse
  </tbody></table>
</div>
@endsection
