{{--
  Repository Report - full ISDIAH field dump with column toggles
  Cloned from AtoM ahgReportsPlugin reportRepositorySuccess.blade.php

  @copyright  Johan Pieterse / Plain Sailing
  @license    AGPL-3.0-or-later
--}}
@extends('theme::layouts.2col')
@section('title', 'Browse Repository Report')
@section('body-class', 'admin reports')

@section('sidebar')
<section class="card mb-3">
  <div class="card-header"><h6 class="mb-0">{{ __('Filter options') }}</h6></div>
  <div class="card-body">
    <form method="get" action="{{ route('reports.repositories') }}">
      <div class="mb-3">
        <label class="form-label" for="rep-dateStart">{{ __('Date start') }}</label>
        <input type="date" id="rep-dateStart" name="dateStart" class="form-control form-control-sm" value="{{ $params['dateStart'] ?? '' }}">
      </div>
      <div class="mb-3">
        <label class="form-label" for="rep-dateEnd">{{ __('Date end') }}</label>
        <input type="date" id="rep-dateEnd" name="dateEnd" class="form-control form-control-sm" value="{{ $params['dateEnd'] ?? '' }}">
      </div>
      <div class="mb-3">
        <label class="form-label" for="rep-dateOf">{{ __('Date of') }}</label>
        <select id="rep-dateOf" name="dateOf" class="form-select form-select-sm">
          <option value="created_at" {{ ($params['dateOf'] ?? 'created_at') === 'created_at' ? 'selected' : '' }}>{{ __('Creation date') }}</option>
          <option value="updated_at" {{ ($params['dateOf'] ?? '') === 'updated_at' ? 'selected' : '' }}>{{ __('Modification date') }}</option>
        </select>
      </div>
      <div class="mb-3">
        <label class="form-label" for="rep-limit">{{ __('Results per page') }}</label>
        <select id="rep-limit" name="limit" class="form-select form-select-sm">
          @foreach([10, 20, 50, 100] as $lim)
            <option value="{{ $lim }}" {{ ($params['limit'] ?? 20) == $lim ? 'selected' : '' }}>{{ $lim }}</option>
          @endforeach
        </select>
      </div>
      <button type="submit" class="btn btn-primary btn-sm w-100 mb-2">{{ __('Search') }}</button>
      <button type="submit" name="export" value="csv" class="btn btn-outline-secondary btn-sm w-100">
        <i class="fas fa-download me-1"></i>{{ __('Export CSV') }}
      </button>
    </form>
  </div>
</section>
@endsection

@section('title-block')
<h1>{{ __('Browse Repository Report') }}</h1>
<div class="mb-3">
  <a href="{{ route('reports.dashboard') }}" class="btn btn-outline-secondary btn-sm">
    <i class="fas fa-arrow-left me-1"></i>{{ __('Back to Reports') }}
  </a>
</div>
@endsection

@section('content')
@if(isset($results) && count($results) > 0)
  <div class="alert alert-info">
    {{ __('Found :count results', ['count' => number_format($total)]) }}
  </div>

  <div class="mb-3" style="font-size:0.85rem">
    <strong>{{ __('Show/Hide Columns:') }}</strong><br>
    @php
    $columns = ['Identifier','Name','Desc Status','Desc Detail','Desc ID','Geocultural','Collecting','Buildings','Holdings','Finding Aids','Opening Times','Access','Disabled Access','Research','Reproduction','Public Facilities','Institution ID','Rules','Sources','Revision','Created'];
    @endphp
    @foreach($columns as $i => $col)
      <label><input type="checkbox" onclick="toggleColumn({{ $i }})" checked> {{ __($col) }}</label>
    @endforeach
  </div>

  <div class="table-responsive" style="max-height:600px;overflow:auto">
    <table id="reportTable" class="table table-bordered table-striped table-sm">
      <thead>
        <tr>
          <th>{{ __('Identifier') }}</th>
          <th>{{ __('Name') }}</th>
          <th>{{ __('Description Status') }}</th>
          <th>{{ __('Description Detail') }}</th>
          <th>{{ __('Description Identifier') }}</th>
          <th>{{ __('Geocultural Context') }}</th>
          <th>{{ __('Collecting Policies') }}</th>
          <th>{{ __('Buildings') }}</th>
          <th>{{ __('Holdings') }}</th>
          <th>{{ __('Finding Aids') }}</th>
          <th>{{ __('Opening Times') }}</th>
          <th>{{ __('Access Conditions') }}</th>
          <th>{{ __('Disabled Access') }}</th>
          <th>{{ __('Research Services') }}</th>
          <th>{{ __('Reproduction Services') }}</th>
          <th>{{ __('Public Facilities') }}</th>
          <th>{{ __('Description Institution Identifier') }}</th>
          <th>{{ __('Description Rules') }}</th>
          <th>{{ __('Description Sources') }}</th>
          <th>{{ __('Description Revision History') }}</th>
          <th>{{ __('Created') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($results as $item)
        <tr>
          <td>{{ $item->identifier ?: '-' }}</td>
          <td>@if($item->slug)<a href="{{ url('/repository/'.$item->slug) }}">{{ $item->authorized_form_of_name ?: __('[Untitled]') }}</a>@else{{ $item->authorized_form_of_name ?? '-' }}@endif</td>
          <td>{{ $item->desc_status ?? '-' }}</td>
          <td>{{ $item->desc_detail ?? '-' }}</td>
          <td>{{ $item->desc_identifier ?? '-' }}</td>
          <td>{{ $item->geocultural_context ?? '-' }}</td>
          <td>{{ $item->collecting_policies ?? '-' }}</td>
          <td>{{ $item->buildings ?? '-' }}</td>
          <td>{{ $item->holdings ?? '-' }}</td>
          <td>{{ $item->finding_aids ?? '-' }}</td>
          <td>{{ $item->opening_times ?? '-' }}</td>
          <td>{{ $item->access_conditions ?? '-' }}</td>
          <td>{{ $item->disabled_access ?? '-' }}</td>
          <td>{{ $item->research_services ?? '-' }}</td>
          <td>{{ $item->reproduction_services ?? '-' }}</td>
          <td>{{ $item->public_facilities ?? '-' }}</td>
          <td>{{ $item->desc_institution_identifier ?? '-' }}</td>
          <td>{{ $item->desc_rules ?? '-' }}</td>
          <td>{{ $item->desc_sources ?? '-' }}</td>
          <td>{{ $item->desc_revision_history ?? '-' }}</td>
          <td>{{ $item->created_at ?? '-' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  @include('ahg-reports::_pagination')
@else
  <div class="alert alert-warning">{{ __('No results found.') }}</div>
@endif

<script>
function toggleColumn(colNum) {
  var table = document.getElementById('reportTable');
  var rows = table.getElementsByTagName('tr');
  for (var i = 0; i < rows.length; i++) {
    var cell = rows[i].cells[colNum];
    if (cell) { cell.style.display = cell.style.display === 'none' ? '' : 'none'; }
  }
}
</script>
@endsection
