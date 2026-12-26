@extends('theme::layouts.1col')
@section('title', __('Transfer offers'))
@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">{{ __('Transfer offers') }}</h1>
    <div>
      @if($isStaff)<a href="{{ route('transfer.report') }}" class="btn btn-sm atom-btn-white">{{ __('Reports') }}</a>@endif
      @if(\AhgCore\Services\AclService::isAdministrator(auth()->user()))<a href="{{ route('transfer.setup') }}" class="btn btn-sm atom-btn-white">{{ __('Set-up') }}</a>@endif
      <a href="{{ route('transfer.create') }}" class="btn btn-sm atom-btn-white"><i class="fas fa-plus me-1"></i>{{ __('Submit an offer') }}</a>
    </div>
  </div>
  @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
  <form method="get" class="row g-2 mb-3">
    <div class="col-auto">
      <label class="visually-hidden" for="status">{{ __('Status') }}</label>
      <select name="status" id="status" class="form-select form-select-sm">
        <option value="">{{ __('Any status') }}</option>
        @foreach($statuses as $code => $label)<option value="{{ $code }}" @selected(request('status') === $code)>{{ $label }}</option>@endforeach
      </select>
    </div>
    <div class="col-auto"><button class="btn btn-sm atom-btn-white">{{ __('Filter') }}</button></div>
  </form>
  <table class="table table-bordered table-sm">
    <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Title') }}</th><th>{{ __('Transferring body') }}</th><th>{{ __('Destination') }}</th><th>{{ __('Lines') }}</th><th>{{ __('Status') }}</th><th>{{ __('Submitted') }}</th></tr></thead>
    <tbody>
      @forelse($rows as $r)
        <tr>
          <td><a href="{{ route('transfer.show', $r->id) }}">{{ $r->reference }}</a></td>
          <td>{{ $r->title }}</td><td>{{ $r->body_name }}</td><td>{{ $r->destination_name ?: '-' }}</td>
          <td>{{ $r->line_count }}</td><td>{{ $statuses[$r->status] ?? $r->status }}</td><td>{{ substr((string) $r->submitted_at, 0, 10) }}</td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-muted">{{ __('No transfer offers yet.') }}</td></tr>
      @endforelse
    </tbody>
  </table>
  {{ $rows->links() }}
</div>
@endsection
