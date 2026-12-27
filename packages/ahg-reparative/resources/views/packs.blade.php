{{-- Guideline packs (heratio#1862). --}}
@extends('theme::layouts.1col')
@section('title', __('Guideline packs'))

@section('content')
<h1>{{ __('Guideline packs') }}</h1>
@include('reparative::_nav', ['here' => __('Guideline packs')])

<p>{{ __('A pack is a list of terms with explanations, alternatives and sources. Heratio ships a neutral starter pack. Packs for a market or language are installed beside it; each carries its own authors and version, and must be written and reviewed with the source communities and subject experts it concerns.') }}</p>
<p class="d-flex gap-2">
  <a class="btn atom-btn-white" href="{{ route('reparative.packs.create') }}">{{ __('New pack') }}</a>
  <a class="btn atom-btn-white" href="{{ route('reparative.packs.import') }}">{{ __('Import a pack (MicroPasts JSON or CSV)') }}</a>
</p>
<form method="post" action="{{ route('reparative.packs.sync') }}" class="mb-3">@csrf<button class="btn btn-sm atom-btn-white" type="submit">{{ __('Install registered packs not installed yet') }}</button></form>

<table class="table table-sm table-bordered align-middle">
  <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Code') }}</th><th scope="col">{{ __('Version') }}</th><th scope="col">{{ __('Market') }}</th><th scope="col">{{ __('Language') }}</th><th scope="col">{{ __('Authors') }}</th><th scope="col">{{ __('Rules') }}</th><th scope="col">{{ __('Active') }}</th><th scope="col"></th></tr></thead>
  <tbody>
    @forelse($packs as $p)
      <tr><td>{{ $p->name }}@if($p->is_core) <span class="badge bg-secondary">{{ __('Core') }}</span>@endif</td><td><code>{{ $p->code }}</code></td><td>{{ $p->version }}</td>
        <td>{{ $p->market }}</td><td>{{ $p->language }}</td><td class="small">{{ \Illuminate\Support\Str::limit((string) $p->authors, 80) }}</td><td>{{ $p->rule_count }}</td>
        <td>{{ $p->is_active ? __('Yes') : __('No') }}</td>
        <td class="text-nowrap"><a href="{{ route('reparative.packs.show', $p->id) }}">{{ __('Rules') }}</a> -
          <a href="{{ route('reparative.packs.export', [$p->id, 'json']) }}">JSON</a> - <a href="{{ route('reparative.packs.export', [$p->id, 'csv']) }}">CSV</a></td></tr>
    @empty
      <tr><td colspan="9" class="text-muted">{{ __('No packs installed.') }}</td></tr>
    @endforelse
  </tbody>
</table>
@endsection
