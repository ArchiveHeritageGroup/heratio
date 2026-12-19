{{-- Project Collaborators --}}
@extends('theme::layouts.2col')

@section('sidebar')
    @include('research::research._sidebar', ['sidebarActive' => 'projects'])
@endsection

@section('title', 'Project Collaborators')

@section('content')
<nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ route('research.dashboard') }}">{{ __('Research') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('research.viewProject', $project->id ?? 0) }}">{{ $project->title ?? '' }}</a></li>
        <li class="breadcrumb-item active">{{ __('Collaborators') }}</li>
    </ol>
</nav>


<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2"><i class="fas fa-users text-primary me-2"></i>{{ __('Collaborators') }}</h1>
    <a href="{{ route('research.viewProject', $project->id ?? 0) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>{{ __('Back') }}</a>
</div>

<div class="card">
    <div class="card-body p-0">
        @if(!empty($collaborators) && count($collaborators) > 0)
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($collaborators as $c)
                    <tr>
                        <td><strong>{{ ($c->first_name ?? '') . ' ' . ($c->last_name ?? '') }}</strong></td>
                        <td>{{ $c->email ?? '' }}</td>
                        <td>
                            <span class="badge bg-{{ match($c->role ?? '') { 'admin' => 'danger', 'editor' => 'warning', 'reviewer' => 'info', default => 'secondary' } }}">{{ ucfirst($c->role ?? 'contributor') }}</span>
                        </td>
                        <td>
                            <span class="badge bg-{{ match($c->status ?? '') { 'active' => 'success', 'invited' => 'info', default => 'warning' } }}">{{ __(ucfirst(str_replace('_', ' ', $c->status ?? 'pending'))) }}</span>
                        </td>
                        <td>
                            @if(($c->role ?? '') !== 'owner' && ($project->owner_id ?? 0) == ($researcher->id ?? -1))
                            {{-- Only the owner removes; the project page action enforces it as well. --}}
                            <form method="POST" action="{{ route('research.viewProject', $project->id) }}" class="d-inline" onsubmit="return confirm({{ json_encode(__('Remove this collaborator?')) }})">
                                @csrf
                                <input type="hidden" name="form_action" value="remove_collaborator">
                                <input type="hidden" name="collaborator_researcher_id" value="{{ $c->researcher_id }}">
                                <button class="btn btn-sm btn-outline-danger" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}"><i class="fas fa-times"></i></button>
                            </form>
                            @elseif(($c->role ?? '') === 'owner' || ($c->researcher_id ?? 0) == ($project->owner_id ?? -1))
                            <span class="badge bg-primary">{{ __('Owner') }}</span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="text-center py-4 text-muted">
            <i class="fas fa-users fa-2x mb-2 opacity-50"></i>
            <p>{{ __('No collaborators yet.') }}</p>
        </div>
        @endif
    </div>
</div>
@endsection
