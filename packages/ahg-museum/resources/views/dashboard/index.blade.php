@extends('theme::layouts.1col')
@section('title', 'Data Quality Dashboard')
@section('content')
<div class="container py-4">
<h1>{{ __('Data Quality Dashboard') }}</h1><div class="row g-3 mb-4"><div class="col-md-3"><div class="card" style="background:var(--ahg-primary);color:#fff"><div class="card-body text-center"><h2>{{ number_format($overallScore??0) }}%</h2><small>{{ __('Overall Score') }}</small></div></div></div><div class="col-md-3"><div class="card bg-info text-white"><div class="card-body text-center"><h2>{{ number_format($analyzedRecords??0) }}</h2><small>{{ __('Records Analyzed') }}</small></div></div></div><div class="col-md-3"><div class="card bg-warning text-dark"><div class="card-body text-center"><h2>{{ $overallGrade["grade"]??"N/A" }}</h2><small>{{ $overallGrade["label"]??"" }}</small></div></div></div><div class="col-md-3"><div class="card bg-success text-white"><div class="card-body text-center"><h2>{{ count($missingFieldCounts??[]) }}</h2><small>{{ __('Fields Tracked') }}</small></div></div></div></div>
<div class="card"><div class="card-header fw-bold">{{ __('Records missing each field') }}</div><div class="card-body p-0"><table class="table table-striped mb-0"><thead><tr><th>{{ __('Field') }}</th><th class="text-end">{{ __('Records missing it') }}</th><th></th></tr></thead><tbody>
@foreach($missingFields ?? [] as $column => $f)
<tr><td>{{ __($f['label']) }}</td><td class="text-end">{{ number_format($f['missing']) }}</td><td class="text-end">@if($f['missing'] > 0)<a href="{{ route('museum.missing-field', $column) }}" class="btn btn-sm atom-btn-white">{{ __('List records') }}</a>@endif</td></tr>
@endforeach
</tbody></table></div></div>
</div>
@endsection
