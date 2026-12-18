{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('Processing Activities Register'))

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item active">{{ __('Processing Activities') }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-cogs me-2"></i>{{ __('Processing Activities Register') }}</h1>
            <p class="text-muted">{{ __('Record of Processing Activities (ROPA) under CDPA') }}</p>
        </div>
        <div class="col-auto">
            <a href="{{ route('ahgcdpa.processing-create') }}" class="btn atom-btn-white"><i class="fas fa-plus me-1"></i> {{ __('Add Activity') }}</a>
        </div>
    </div>

    @if($categories->isNotEmpty())
    <form method="get" class="row g-2 mb-3">
        <div class="col-auto">
            <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">{{ __('All categories') }}</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}" @selected(request('category') === $cat)>{{ ucfirst($cat) }}</option>
                @endforeach
            </select>
        </div>
    </form>
    @endif

    <div class="card">
        <div class="card-body p-0">
            @if($activities->isEmpty())
                <div class="p-4 text-center text-muted">
                    <i class="fas fa-cogs fa-3x mb-3"></i>
                    <p>{{ __('No processing activities registered.') }}</p>
                    <a href="{{ route('ahgcdpa.processing-create') }}" class="btn atom-btn-white">{{ __('Register Activity') }}</a>
                </div>
            @else
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Activity Name') }}</th><th>{{ __('Category') }}</th><th>{{ __('Legal Basis') }}</th><th>{{ __('Data Types') }}</th><th>{{ __('Flags') }}</th><th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $a)
                            <tr class="{{ ($a->is_active ?? 1) ? '' : 'table-secondary' }}">
                                <td><strong>{{ $a->name }}</strong></td>
                                <td>{{ ucfirst($a->category ?? '-') }}</td>
                                <td><span class="badge bg-secondary">{{ $a->legal_basis ?? '-' }}</span></td>
                                <td>{{ \Illuminate\Support\Str::limit($a->data_types ?? '', 40) }}</td>
                                <td>
                                    @if($a->cross_border)<span class="badge bg-info me-1" title="{{ __('Cross-border transfer') }}">CB</span>@endif
                                    @if($a->children_data)<span class="badge bg-warning text-dark me-1" title="{{ __('Children\'s data') }}">CD</span>@endif
                                    @if($a->biometric_data)<span class="badge bg-danger me-1" title="{{ __('Biometric data') }}">BD</span>@endif
                                    @if($a->health_data)<span class="badge bg-danger me-1" title="{{ __('Health data') }}">HD</span>@endif
                                </td>
                                <td><a href="{{ route('ahgcdpa.processing-edit', ['id' => $a->id]) }}" class="btn btn-sm atom-btn-white" title="{{ __('Edit') }}" aria-label="{{ __('Edit') }}"><i class="fas fa-edit"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
    <div class="mt-3">{{ $activities->links() }}</div>
</div>
@endsection
