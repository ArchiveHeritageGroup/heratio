@extends('theme::layouts.1col')
@section('title', 'File Plan')
@section('body-class', 'admin records')

@section('title-block')
<div class="d-flex justify-content-between align-items-center">
    <h1 class="mb-0">{{ __('File Plan') }}</h1>
    <div>
        <a href="{{ route('records.fileplan.functions') }}" class="btn btn-outline-primary btn-sm me-1">{{ __('Classes and functions') }}</a>
        <a href="{{ route('records.fileplan.import') }}" class="btn btn-outline-primary btn-sm me-1">
            <i class="fas fa-file-import"></i> {{ __('Import File Plan') }}
        </a>
        <a href="{{ route('records.fileplan.export', 'csv') }}" class="btn btn-outline-secondary btn-sm me-1">
            <i class="fas fa-file-csv"></i> {{ __('Export CSV') }}
        </a>
        <a href="{{ route('records.fileplan.export', 'json') }}" class="btn btn-outline-secondary btn-sm me-1">
            <i class="fas fa-file-code"></i> {{ __('Export JSON') }}
        </a>
        <a href="{{ route('records.fileplan.create') }}" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> {{ __('Create Node') }}
        </a>
    </div>
</div>
@endsection

@section('content')
<div class="row mb-3">
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body py-2">
                <div class="fs-4 fw-bold">{{ number_format($stats['total_nodes']) }}</div>
                <small class="text-muted">{{ __('Total Nodes') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body py-2">
                <div class="fs-4 fw-bold">{{ count($stats['by_department']) }}</div>
                <small class="text-muted">{{ __('Departments') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body py-2">
                <div class="fs-4 fw-bold">{{ number_format($stats['linked_records']) }}</div>
                <small class="text-muted">{{ __('Linked Records') }}</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-center">
            <div class="card-body py-2">
                <div class="fs-4 fw-bold">{{ count($stats['by_type']) }}</div>
                <small class="text-muted">{{ __('Node Types') }}</small>
            </div>
        </div>
    </div>
</div>

@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger">{{ session('error') }}</div>
@endif

@if(empty($tree))
    <div class="alert alert-info">
        {{ __('No file plan nodes found.') }} <a href="{{ route('records.fileplan.create') }}">{{ __('Create one') }}</a> or
        <a href="{{ route('records.fileplan.import') }}">{{ __('import a file plan') }}</a>.
    </div>
@else
    <div class="card">
        <div class="card-body">
            <ul class="list-unstyled mb-0" id="fileplan-tree">
                @foreach($tree as $node)
                    @include('ahg-records::fileplan._tree-node', ['node' => $node, 'level' => 0])
                @endforeach
            </ul>
        </div>
    </div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.fp-toggle').forEach(function(toggle) {
        toggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            var target = document.getElementById(this.getAttribute('data-target'));
            if (target) {
                target.classList.toggle('d-none');
                this.querySelector('i').classList.toggle('fa-caret-right');
                this.querySelector('i').classList.toggle('fa-caret-down');
            }
        });
    });
});
</script>
@endpush
@endsection
