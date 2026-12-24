{{-- heratio#1800: Request to Exhibit receipt - opened by its private link. Status and dates only. --}}
@extends('theme::layouts.1col')

@section('title', __('Request :number', ['number' => $request->request_number]))

@section('content')
<div class="container py-4" style="max-width:760px">
  @include('ahg-artwork-request::_flash')

  <h1 class="h3 mb-1">{{ __('Request to Exhibit') }} {{ $request->request_number }}</h1>
  <p class="text-muted">{{ __('Keep this page\'s address: it is the only way to follow this request without an account.') }}</p>

  <dl class="row">
    <dt class="col-sm-4">{{ __('Status') }}</dt>
    <dd class="col-sm-8"><span class="badge bg-{{ in_array($request->status, ['approved', 'fulfilled']) ? 'success' : ($request->status === 'declined' ? 'danger' : 'secondary') }}">{{ __(ucfirst($request->status)) }}</span></dd>
    <dt class="col-sm-4">{{ __('Sent') }}</dt><dd class="col-sm-8">{{ substr((string) $request->created_at, 0, 10) }}</dd>
    <dt class="col-sm-4">{{ __('Period asked for') }}</dt><dd class="col-sm-8">{{ $request->requested_from }} {{ __('to') }} {{ $request->requested_to }}</dd>
    @if($request->reviewed_at)<dt class="col-sm-4">{{ __('Decided') }}</dt><dd class="col-sm-8">{{ substr((string) $request->reviewed_at, 0, 10) }}</dd>@endif
  </dl>

  <table class="table table-bordered">
    <caption class="visually-hidden">{{ __('Items on this request') }}</caption>
    <thead><tr><th scope="col">{{ __('Item') }}</th><th scope="col">{{ __('Decision') }}</th></tr></thead>
    <tbody>
      @foreach($items as $i)
        <tr><td>{{ $i->object_title }}@if($i->object_identifier) <span class="text-muted">{{ $i->object_identifier }}</span>@endif</td>
            <td>{{ __(ucfirst($i->status)) }}</td></tr>
      @endforeach
    </tbody>
  </table>
</div>
@endsection
