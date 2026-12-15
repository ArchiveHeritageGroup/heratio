@extends('theme::layouts.1col')
@section('title', 'Serials')
@section('content')
<div class="container py-4">
<div class="d-flex align-items-center mb-3"><a href="{{ route('library.index') }}" class="btn btn-outline-secondary btn-sm me-3" title="{{ __('Back to Library') }}"><i class="fas fa-arrow-left"></i></a><h1 class="mb-0"><i class="fas fa-newspaper me-2"></i>{{ __('Serials') }}</h1><a href="{{ route('library.serial-overdue-claims') }}" class="btn btn-outline-secondary btn-sm ms-auto"><i class="fas fa-exclamation-circle me-1"></i>{{ __('Overdue claims') }}</a></div><div class="card"><div class="card-body p-0"><table class="table table-striped mb-0"><thead><tr><th>{{ __('Title') }}</th><th>{{ __('ISSN') }}</th><th>{{ __('Frequency') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Issues') }}</th></tr></thead><tbody>@forelse($serials??[] as $s)<tr><td><a href="{{ route("library.serial-view",$s->id??0) }}"><strong>{{ $s->title??"" }}</strong></a></td><td><code>{{ $s->issn??"" }}</code></td><td>{{ $s->frequency??"" }}</td><td><span class="badge bg-{{ ($s->status??"")=="active"?"success":"secondary" }}">{{ ucfirst($s->status??"") }}</span></td><td class="text-end">{{ $s->issue_count??0 }}</td></tr>@empty<tr><td colspan="5" class="text-muted text-center py-3">{{ __('No serials.') }}</td></tr>@endforelse</tbody></table></div></div>
</div>
@endsection
