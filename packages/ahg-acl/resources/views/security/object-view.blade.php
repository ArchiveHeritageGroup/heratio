@extends('theme::layouts.1col')
@section('title', 'Object Security')
@section('content')
<div class="container py-4">
<h1><i class="fas fa-lock me-2"></i>{{ __('Object Security Details') }}</h1><div class="card"><div class="card-header"><h5 class="mb-0">{{ $object->title??"Untitled" }}</h5></div><div class="card-body">@if($objectClassification??null)<p><strong>{{ __('Classification:') }}</strong> <span class="badge" style="background-color:{{ $objectClassification->color??"#999" }}">{{ $objectClassification->name??"" }}</span></p><p><strong>{{ __('Classified By:') }}</strong> {{ $objectClassification->classified_by_name??"System" }}</p><p><strong>{{ __('Date:') }}</strong> {{ $objectClassification->classified_at??"" }}</p><a href="{{ route('security-clearance.declassification', ['id' => $object->id]) }}" class="btn btn-sm btn-outline-success"><i class="fas fa-unlock me-1"></i>{{ __('Declassify') }}</a>@else<div class="alert alert-info">{{ __('Not classified.') }}</div>@endif</div></div>
</div>
@endsection
