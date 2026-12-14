{{--
  Donor Report - browse donors with contact info
  Cloned from AtoM ahgReportsPlugin reportDonorSuccess.blade.php

  @copyright  Johan Pieterse / Plain Sailing
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')
@section('title', 'Browse Donor Report')
@section('body-class', 'admin reports')

@section('sidebar')
<section class="card mb-3">
  <div class="card-header"><h6 class="mb-0">{{ __('Filter options') }}</h6></div>
  <div class="card-body">
    <form method="get" action="{{ route('reports.donors') }}">
      <div class="mb-3">
        <label class="form-label" for="rep-dateStart">{{ __('Date start') }}</label>
        <input type="date" id="rep-dateStart" name="dateStart" class="form-control form-control-sm" value="{{ $params['dateStart'] ?? '' }}">
      </div>
      <div class="mb-3">
        <label class="form-label" for="rep-dateEnd">{{ __('Date end') }}</label>
        <input type="date" id="rep-dateEnd" name="dateEnd" class="form-control form-control-sm" value="{{ $params['dateEnd'] ?? '' }}">
      </div>
      <div class="mb-3">
        <label class="form-label" for="rep-limit">{{ __('Results per page') }}</label>
        <select id="rep-limit" name="limit" class="form-select form-select-sm">
          @foreach([10, 20, 50, 100] as $lim)
            <option value="{{ $lim }}" {{ ($params['limit'] ?? 20) == $lim ? 'selected' : '' }}>{{ $lim }}</option>
          @endforeach
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm w-100 mb-2"><i class="fas fa-search me-1"></i>{{ __('Search') }}</button>
      <button type="submit" name="export" value="csv" class="btn btn-success btn-sm w-100">
        <i class="fas fa-download me-1"></i>{{ __('Export CSV') }}
      </button>
    </form>
  </div>
</section>
@endsection

@section('title-block')
<div class="d-flex justify-content-between align-items-center">
  <h1>{{ __('Browse Donor Report') }}</h1>
  <a href="{{ route('reports.dashboard') }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
</div>
@endsection

@section('content')
@if(isset($results) && count($results) > 0)
  <div class="alert alert-info">{{ __('Found :count results', ['count' => number_format($total)]) }}</div>

  <div class="table-responsive">
    <table id="reportTable" class="table table-bordered table-striped table-sm">
      <thead class="table-dark">
        <tr>
          <th>{{ __('Name') }}</th>
          <th>{{ __('Email') }}</th>
          <th>{{ __('Telephone') }}</th>
          <th>{{ __('City') }}</th>
          <th>{{ __('Created') }}</th>
          <th>{{ __('Updated') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($results as $item)
        <tr>
          <td>@if($item->slug)<a href="{{ url('/donor/'.$item->slug) }}">{{ $item->authorized_form_of_name ?: __('[Untitled]') }}</a>@else{{ $item->authorized_form_of_name ?? '-' }}@endif</td>
          <td>{{ $item->email ?? '-' }}</td>
          <td>{{ $item->telephone ?? '-' }}</td>
          <td>{{ $item->city ?? '-' }}</td>
          <td>{{ $item->created_at ? \Carbon\Carbon::parse($item->created_at)->format('Y-m-d') : '-' }}</td>
          <td>{{ $item->updated_at ? \Carbon\Carbon::parse($item->updated_at)->format('Y-m-d') : '-' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @include('ahg-reports::_pagination')
@else
  <div class="alert alert-warning">{{ __('No results found. Use the filter options to search for donors.') }}</div>
@endif

@endsection
