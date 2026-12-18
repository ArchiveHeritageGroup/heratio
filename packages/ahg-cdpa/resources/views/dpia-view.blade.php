{{-- Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems - johan@plainsailingisystems.co.za
     This file is part of Heratio. Licensed under the GNU Affero General Public License v3+. --}}
@extends('theme::layouts.1col')

@section('title', __('DPIA'))

@section('content')
@php
    $fmt = fn ($d, $f = 'j F Y') => $d ? \Illuminate\Support\Carbon::parse($d)->format($f) : '-';
    $riskColors = ['low' => 'success', 'medium' => 'warning', 'high' => 'danger', 'critical' => 'dark'];
    $statusColors = ['draft' => 'secondary', 'in_progress' => 'warning', 'pending' => 'warning', 'completed' => 'info', 'approved' => 'success', 'rejected' => 'danger'];
@endphp
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col">
            <nav aria-label="{{ __('breadcrumb') }}">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.index') }}">CDPA</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('ahgcdpa.dpia') }}">{{ __('DPIAs') }}</a></li>
                    <li class="breadcrumb-item active">{{ $dpia->name }}</li>
                </ol>
            </nav>
            <h1><i class="fas fa-clipboard-check me-2"></i>{{ $dpia->name }}</h1>
            @if($dpia->activity_name)<p class="text-muted">{{ __('Processing activity') }}: {{ $dpia->activity_name }}</p>@endif
        </div>
        <div class="col-auto"><a href="{{ route('ahgcdpa.dpia') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}</a></div>
    </div>

    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul></div>@endif

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-4"><div class="card-header"><h5 class="mb-0">{{ __('Description') }}</h5></div><div class="card-body">{!! nl2br(e($dpia->description ?: '-')) !!}</div></div>
            <div class="card mb-4"><div class="card-header"><h5 class="mb-0">{{ __('Necessity & Proportionality Assessment') }}</h5></div><div class="card-body">{!! nl2br(e($dpia->necessity_assessment ?: '-')) !!}</div></div>
            <div class="card mb-4">
                <div class="card-header"><h5 class="mb-0">{{ __('Details') }}</h5></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __('Assessor') }}</dt><dd class="col-sm-8">{{ $dpia->assessor_name ?: '-' }}</dd>
                        <dt class="col-sm-4">{{ __('Assessment date') }}</dt><dd class="col-sm-8">{{ $fmt($dpia->assessment_date) }}</dd>
                        <dt class="col-sm-4">{{ __('Next review') }}</dt><dd class="col-sm-8">{{ $fmt($dpia->next_review_date) }}</dd>
                        <dt class="col-sm-4">{{ __('Created') }}</dt><dd class="col-sm-8">{{ $fmt($dpia->created_at, 'j F Y H:i') }}</dd>
                        @if($dpia->dpo_approval)
                        <dt class="col-sm-4">{{ __('DPO approved') }}</dt><dd class="col-sm-8">{{ $fmt($dpia->dpo_approval_date) }}</dd>
                        @endif
                        <dt class="col-sm-4">{{ __('Risks identified') }}</dt><dd class="col-sm-8">{!! nl2br(e($dpia->risks_identified ?: '-')) !!}</dd>
                        <dt class="col-sm-4">{{ __('Mitigation measures') }}</dt><dd class="col-sm-8">{!! nl2br(e($dpia->mitigation_measures ?: '-')) !!}</dd>
                        <dt class="col-sm-4">{{ __('DPO comments') }}</dt><dd class="col-sm-8">{!! nl2br(e($dpia->dpo_comments ?: '-')) !!}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="mb-0">{{ __('Update assessment') }}</h5></div>
                <div class="card-body">
                    <form method="post" action="{{ route('ahgcdpa.dpia-view', ['id' => $dpia->id]) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label" for="status">{{ __('Status') }}</label><select name="status" id="status" class="form-select">@include('ahg-core::components.dropdown-options', ['options' => $statusOptions, 'selected' => old('status', $dpia->status)])</select></div>
                            <div class="col-md-4"><label class="form-label" for="risk_level">{{ __('Risk level') }}</label><select name="risk_level" id="risk_level" class="form-select"><option value="">{{ __('Select...') }}</option>@include('ahg-core::components.dropdown-options', ['options' => $riskOptions, 'selected' => old('risk_level', $dpia->risk_level)])</select></div>
                            <div class="col-md-4"><label class="form-label" for="residual_risk_level">{{ __('Residual risk') }}</label><select name="residual_risk_level" id="residual_risk_level" class="form-select"><option value="">{{ __('Select...') }}</option>@include('ahg-core::components.dropdown-options', ['options' => $residualRiskOptions, 'selected' => old('residual_risk_level', $dpia->residual_risk_level)])</select></div>
                            <div class="col-12"><label class="form-label" for="risks_identified">{{ __('Risks identified') }}</label><textarea name="risks_identified" id="risks_identified" rows="3" class="form-control">{{ old('risks_identified', $dpia->risks_identified) }}</textarea></div>
                            <div class="col-12"><label class="form-label" for="mitigation_measures">{{ __('Mitigation measures') }}</label><textarea name="mitigation_measures" id="mitigation_measures" rows="3" class="form-control">{{ old('mitigation_measures', $dpia->mitigation_measures) }}</textarea></div>
                            <div class="col-md-4 form-check ms-2"><input type="checkbox" name="dpo_approval" value="1" id="dpo_approval" class="form-check-input" @checked(old('dpo_approval', $dpia->dpo_approval))><label class="form-check-label" for="dpo_approval">{{ __('Approved by the DPO') }}</label></div>
                            <div class="col-md-4"><label class="form-label" for="dpo_approval_date">{{ __('Approval date') }}</label><input type="date" name="dpo_approval_date" id="dpo_approval_date" class="form-control" value="{{ old('dpo_approval_date', $dpia->dpo_approval_date ? substr($dpia->dpo_approval_date, 0, 10) : '') }}"></div>
                            <div class="col-md-3"><label class="form-label" for="next_review_date">{{ __('Next review') }}</label><input type="date" name="next_review_date" id="next_review_date" class="form-control" value="{{ old('next_review_date', $dpia->next_review_date ? substr($dpia->next_review_date, 0, 10) : '') }}"></div>
                            <div class="col-12"><label class="form-label" for="dpo_comments">{{ __('DPO comments') }}</label><textarea name="dpo_comments" id="dpo_comments" rows="2" class="form-control">{{ old('dpo_comments', $dpia->dpo_comments) }}</textarea></div>
                        </div>
                        <button type="submit" class="btn atom-btn-white mt-3"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
                    </form>
                </div>
            </div>
            @include('cdpa::_audit-trail')
        </div>

        <div class="col-lg-4">
            <div class="card mb-4"><div class="card-header"><h5 class="mb-0">{{ __('Risk Level') }}</h5></div><div class="card-body text-center"><span class="badge bg-{{ $riskColors[$dpia->risk_level] ?? 'secondary' }} fs-4 px-4 py-3">{{ $riskOptions[$dpia->risk_level] ?? ucfirst($dpia->risk_level ?? __('Unknown')) }}</span>
                @if($dpia->residual_risk_level)<p class="small text-muted mt-2 mb-0">{{ __('Residual') }}: {{ $residualRiskOptions[$dpia->residual_risk_level] ?? ucfirst($dpia->residual_risk_level) }}</p>@endif
            </div></div>
            <div class="card"><div class="card-header"><h5 class="mb-0">{{ __('Status') }}</h5></div><div class="card-body text-center"><span class="badge bg-{{ $statusColors[$dpia->status] ?? 'secondary' }} fs-5 px-4 py-2">{{ $statusOptions[$dpia->status] ?? ucfirst($dpia->status ?? __('Draft')) }}</span></div></div>
        </div>
    </div>
</div>
@endsection
