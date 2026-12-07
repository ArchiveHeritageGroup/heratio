@extends('theme::layouts.1col')
@section('title', 'Gallery Valuations')
@section('body-class', 'gallery valuations')
@section('title-block')<h1 class="mb-0"><i class="fas fa-coins me-2"></i>{{ __('Valuations') }}@if(!empty($artwork)) <small class="text-muted">- {{ $artwork->title ?: __('[Untitled]') }}</small>@endif</h1>@endsection
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="mb-3 d-flex gap-2 flex-wrap">
  @auth<a href="{{ route('gallery.valuations.create', array_filter(['object_id' => $artwork->id ?? null])) }}" class="btn atom-btn-white"><i class="fas fa-plus me-1"></i>{{ __('Create Valuation') }}</a>@endauth
  @if(!empty($artwork))
    <a href="{{ url('/gallery/' . $artwork->slug) }}" class="btn atom-btn-white"><i class="fas fa-palette me-1"></i>{{ __('Back to artwork') }}</a>
    <a href="{{ route('gallery.valuations') }}" class="btn atom-btn-white">{{ __('All valuations') }}</a>
  @endif
</div>
<div class="card">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Valuation Records') }}</h5></div>
  <div class="card-body p-0">
    @if(isset($valuations) && count($valuations) > 0)
    <div class="table-responsive">
    <table class="table table-striped table-hover mb-0"><thead><tr style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><th>{{ __('Artwork') }}</th><th>{{ __('Type') }}</th><th class="text-end">{{ __('Value') }}</th><th>{{ __('Date') }}</th><th>{{ __('Valid Until') }}</th><th>{{ __('Appraiser') }}</th><th>{{ __('Current') }}</th><th>{{ __('Actions') }}</th></tr></thead>
    <tbody>@foreach($valuations as $v)<tr>
      <td>@if($v->artwork_slug)<a href="{{ url('/gallery/' . $v->artwork_slug) }}">{{ $v->artwork_title ?: __('[Untitled]') }}</a>@else{{ $v->artwork_title ?: '-' }}@endif @if($v->artwork_identifier)<br><small class="text-muted">{{ $v->artwork_identifier }}</small>@endif</td>
      <td>{{ __($typeLabels[$v->valuation_type] ?? ucfirst(str_replace('_', ' ', (string) $v->valuation_type))) }}</td>
      <td class="text-end text-nowrap">{{ $v->currency }} {{ number_format((float) $v->value_amount, 2) }}</td>
      <td class="text-nowrap">{{ $v->valuation_date ?? '-' }}</td>
      <td class="text-nowrap">{{ $v->valid_until ?? '-' }}</td>
      <td>{{ $v->appraiser_name ?: '-' }}@if($v->appraiser_organization)<br><small class="text-muted">{{ $v->appraiser_organization }}</small>@endif</td>
      <td>@if($v->is_current)<span class="badge bg-success">{{ __('Yes') }}</span>@else<span class="badge bg-secondary">{{ __('No') }}</span>@endif</td>
      <td class="text-nowrap">@auth
        <a href="{{ route('gallery.valuations.edit', $v->id) }}" class="btn btn-sm atom-btn-white">{{ __('Edit') }}</a>
        <form method="post" action="{{ route('gallery.valuations.destroy', $v->id) }}" class="d-inline" onsubmit="return confirm(@js(__('Delete this valuation?')));">@csrf<button type="submit" class="btn btn-sm atom-btn-outline-danger">{{ __('Delete') }}</button></form>
      @endauth</td>
    </tr>@if($v->notes)<tr><td colspan="8" class="small text-muted border-top-0 pt-0">{{ $v->notes }}</td></tr>@endif @endforeach</tbody></table>
    </div>
    @else<div class="text-center py-4 text-muted">{{ __('No valuation records found.') }}</div>@endif
  </div>
</div>
@endsection
