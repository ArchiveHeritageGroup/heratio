{{--
  Copyright (C) 2026 Johan Pieterse
  Plain Sailing Information Systems
  Email: johan@plainsailingisystems.co.za

  This file is part of Heratio.

  Heratio is free software: you can redistribute it and/or modify
  it under the terms of the GNU Affero General Public License as published by
  the Free Software Foundation, either version 3 of the License, or
  (at your option) any later version.
--}}
@extends('theme::layouts.1col')

@section('title', __('Search History'))

@section('content')
<h1>{{ __('Search History') }}</h1>

@if($history->isEmpty())
<div class="alert alert-info">{{ __('No search history yet.') }}</div>
@else
<div class="list-group">
  @foreach($history as $item)
  @php $params = json_decode((string) $item->search_params, true); $params = is_array($params) ? $params : []; @endphp
  <a href="{{ route('glam.browse') }}{{ $params ? '?'.http_build_query($params) : '' }}" class="list-group-item list-group-item-action">
    <strong>{{ $item->search_query ?: __('(Advanced)') }}</strong>
    <span class="badge bg-secondary">{{ __(':count results', ['count' => number_format((int) $item->result_count)]) }}</span>
    <br><small class="text-muted">{{ $item->created_at }}</small>
  </a>
  @endforeach
</div>
@endif
@endsection
