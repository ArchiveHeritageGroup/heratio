@extends('theme::layouts.1col')
@section('title', 'Missing Field Report')
@section('content')
<div class="container py-4">
<h1>{{ __('Missing Field: :value1', ['value1' => __($fieldName ?? '')]) }}</h1><p><a href="{{ route('museum.quality-dashboard') }}">{{ __('Back to Data Quality Dashboard') }}</a> <span class="text-muted ms-2">{{ __(':count records', ['count' => count($records ?? [])]) }}</span></p><div class="card"><div class="card-body p-0"><table class="table table-striped mb-0"><thead><tr><th>{{ __('Title') }}</th><th>{{ __('Identifier') }}</th><th>{{ __('Repository') }}</th><th>{{ __('Actions') }}</th></tr></thead><tbody>@forelse($records??[] as $r)<tr><td><a href="{{ route("museum.show",$r->slug??"") }}">{{ $r->title??"Untitled" }}</a></td><td>{{ $r->identifier??"" }}</td><td>{{ $r->repository_name??"" }}</td><td><a href="{{ route("museum.edit",$r->slug??"") }}" class="btn btn-sm atom-btn-white"><i class="fas fa-pencil-alt me-1"></i>{{ __('Edit') }}</a></td></tr>@empty<tr><td colspan="4" class="text-muted text-center py-3">{{ __('All records have this field.') }}</td></tr>@endforelse</tbody></table></div></div>
</div>
@endsection
