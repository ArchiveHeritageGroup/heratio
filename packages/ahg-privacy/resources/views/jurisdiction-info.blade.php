{{--
    Privacy Jurisdiction - Heratio

    Copyright (C) 2026 Johan Pieterse
    Plain Sailing Information Systems
    Email: johan@plainsailingisystems.co.za

    This file is part of Heratio.

    Heratio is free software: you can redistribute it and/or modify
    it under the terms of the GNU Affero General Public License as published by
    the Free Software Foundation, either version 3 of the License, or
    (at your option) any later version.

    Heratio is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU Affero General Public License for more details.

    You should have received a copy of the GNU Affero General Public License
    along with Heratio. If not, see <https://www.gnu.org/licenses/>.
--}}
@extends('theme::layouts.1col')

@section('title', $jurisdiction->name)

@section('content')
@php $severityClasses = ['error' => 'danger', 'warning' => 'warning', 'info' => 'info']; @endphp
<div class="container-fluid py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h2 mb-0">@if($jurisdiction->icon)<span class="fi fi-{{ $jurisdiction->icon }} me-2"></span>@endif{{ $jurisdiction->name }}</h1>
            <p class="text-muted mb-0">{{ $jurisdiction->full_name }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('ahgprivacy.jurisdictions') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to Jurisdictions') }}</a>
            <a href="{{ route('ahgprivacy.jurisdiction-edit', ['id' => $jurisdiction->id]) }}" class="btn atom-btn-white"><i class="fas fa-edit me-1"></i>{{ __('Edit') }}</a>
            @if($jurisdiction->is_active)<span class="btn btn-success disabled"><i class="fas fa-check me-1"></i>{{ __('Active') }}</span>@endif
        </div>
    </div>

    <div class="row">
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('Jurisdiction Details') }}</h5></div>
                <div class="card-body">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted">{{ __('Code') }}</td><td><code>{{ $jurisdiction->code }}</code></td></tr>
                        <tr><td class="text-muted">{{ __('Country') }}</td><td>{{ $jurisdiction->country }}</td></tr>
                        <tr><td class="text-muted">{{ __('Region') }}</td><td>{{ $jurisdiction->region }}</td></tr>
                        <tr><td class="text-muted">{{ __('Effective Date') }}</td><td>{{ $jurisdiction->effective_date ? \Illuminate\Support\Carbon::parse($jurisdiction->effective_date)->format('d M Y') : '-' }}</td></tr>
                        @if($jurisdiction->related_laws)<tr><td class="text-muted">{{ __('Related Laws') }}</td><td>{{ $jurisdiction->related_laws }}</td></tr>@endif
                    </table>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-clock me-2"></i>{{ __('Response Deadlines') }}</h5></div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6"><div class="display-4 text-primary">{{ $jurisdiction->dsar_days }}</div><small class="text-muted">{{ __('DSAR Response Days') }}</small></div>
                        <div class="col-6"><div class="display-4 text-danger">{{ $jurisdiction->breach_hours ?: '-' }}</div><small class="text-muted">{{ __('Breach Notification Hours') }}</small></div>
                    </div>
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-landmark me-2"></i>{{ __('Regulator') }}</h5></div>
                <div class="card-body">
                    <p class="mb-2"><strong>{{ $jurisdiction->regulator ?: '-' }}</strong></p>
                    @if($jurisdiction->regulator_url && preg_match('#^https?://#i', $jurisdiction->regulator_url))
                    <a href="{{ $jurisdiction->regulator_url }}" target="_blank" rel="noopener" class="btn btn-sm atom-btn-white"><i class="fas fa-external-link-alt me-1"></i>{{ __('Visit Website') }}</a>
                    @endif
                </div>
            </div>
            <div class="card mt-3">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-list me-2"></i>{{ __('Loaded for this jurisdiction') }}</h5></div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 mb-2"><strong class="text-primary">{{ count($lawfulBases) }}</strong><br><small class="text-muted">{{ __('Lawful Bases') }}</small></div>
                        <div class="col-6 mb-2"><strong class="text-info">{{ count($specialCategories) }}</strong><br><small class="text-muted">{{ __('Special Categories') }}</small></div>
                        <div class="col-6 mb-2"><strong class="text-success">{{ count($requestTypes) }}</strong><br><small class="text-muted">{{ __('Request Types') }}</small></div>
                        <div class="col-6 mb-2"><strong class="text-warning">{{ count($complianceRules) }}</strong><br><small class="text-muted">{{ __('Compliance Rules') }}</small></div>
                    </div>
                    @if($usage['dsars'] > 0 || $usage['breaches'] > 0)
                    <p class="mb-1 small text-muted mt-2">{{ __('Usage') }}:</p>
                    <span class="badge bg-primary me-1">{{ $usage['dsars'] }} {{ __('DSARs') }}</span>
                    <span class="badge bg-danger">{{ $usage['breaches'] }} {{ __('Breaches') }}</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            @if(count($lawfulBases) + count($specialCategories) + count($requestTypes) + count($complianceRules) === 0)
            <div class="alert alert-info"><i class="fas fa-info-circle me-2"></i>{{ __('No lawful bases, special categories, request types or compliance rules are loaded for this jurisdiction.') }}</div>
            @endif

            @if(count($lawfulBases))
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-balance-scale me-2"></i>{{ __('Lawful Bases') }}</h5></div>
                <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('Code') }}</th><th>{{ __('Name') }}</th><th>{{ __('Legal Reference') }}</th><th class="text-center">{{ __('Consent') }}</th><th class="text-center">{{ __('LIA') }}</th></tr></thead>
                    <tbody>
                    @foreach($lawfulBases as $lb)
                        <tr>
                            <td><code>{{ $lb->code }}</code></td>
                            <td><strong>{{ $lb->name }}</strong>@if($lb->description)<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($lb->description, 100) }}</small>@endif</td>
                            <td><small>{{ $lb->legal_reference ?: '-' }}</small></td>
                            <td class="text-center">@if($lb->requires_consent)<i class="fas fa-check text-success" title="{{ __('Yes') }}"></i>@else<i class="fas fa-minus text-muted"></i>@endif</td>
                            <td class="text-center">@if($lb->requires_lia)<i class="fas fa-check text-warning" title="{{ __('Yes') }}"></i>@else<i class="fas fa-minus text-muted"></i>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div></div>
            </div>
            @endif

            @if(count($specialCategories))
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-shield-alt me-2"></i>{{ __('Special Categories of Data') }}</h5></div>
                <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('Code') }}</th><th>{{ __('Category') }}</th><th>{{ __('Legal Reference') }}</th><th class="text-center">{{ __('Explicit Consent') }}</th></tr></thead>
                    <tbody>
                    @foreach($specialCategories as $sc)
                        <tr>
                            <td><code>{{ $sc->code }}</code></td>
                            <td><strong>{{ $sc->name }}</strong>@if($sc->description)<br><small class="text-muted">{{ $sc->description }}</small>@endif</td>
                            <td><small>{{ $sc->legal_reference ?: '-' }}</small></td>
                            <td class="text-center">@if($sc->requires_explicit_consent)<i class="fas fa-exclamation-triangle text-danger" title="{{ __('Yes') }}"></i>@else<i class="fas fa-minus text-muted"></i>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div></div>
            </div>
            @endif

            @if(count($requestTypes))
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-file-alt me-2"></i>{{ __('Data Subject Request Types') }}</h5></div>
                <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('Code') }}</th><th>{{ __('Request Type') }}</th><th>{{ __('Legal Reference') }}</th><th class="text-center">{{ __('Response Days') }}</th><th class="text-center">{{ __('Fee Allowed') }}</th></tr></thead>
                    <tbody>
                    @foreach($requestTypes as $rt)
                        <tr>
                            <td><code>{{ $rt->code }}</code></td>
                            <td><strong>{{ $rt->name }}</strong>@if($rt->description)<br><small class="text-muted">{{ $rt->description }}</small>@endif</td>
                            <td><small>{{ $rt->legal_reference ?: '-' }}</small></td>
                            <td class="text-center"><span class="badge bg-primary">{{ $rt->response_days ?? $jurisdiction->dsar_days }}</span></td>
                            <td class="text-center">@if($rt->fee_allowed)<i class="fas fa-check text-success" title="{{ __('Yes') }}"></i>@else<i class="fas fa-times text-muted"></i>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div></div>
            </div>
            @endif

            @if(count($complianceRules))
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0"><i class="fas fa-clipboard-check me-2"></i>{{ __('Compliance Rules') }}</h5></div>
                <div class="card-body p-0"><div class="table-responsive"><table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>{{ __('Code') }}</th><th>{{ __('Category') }}</th><th>{{ __('Rule') }}</th><th>{{ __('Legal Ref') }}</th><th class="text-center">{{ __('Severity') }}</th></tr></thead>
                    <tbody>
                    @foreach($complianceRules as $rule)
                        <tr>
                            <td><code class="small">{{ $rule->code }}</code></td>
                            <td><span class="badge bg-secondary">{{ $rule->category }}</span></td>
                            <td><strong>{{ $rule->name }}</strong>@if($rule->description)<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($rule->description, 80) }}</small>@endif</td>
                            <td><small>{{ $rule->legal_reference ?: '-' }}</small></td>
                            <td class="text-center"><span class="badge bg-{{ $severityClasses[$rule->severity] ?? 'secondary' }}">{{ $rule->severity }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div></div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
