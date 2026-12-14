@extends('theme::layouts.2col')

@section('title', isset($orphanWork) ? __('Edit Orphan Work Search') : __('New Orphan Work Search'))
@section('body-class', 'admin rights-admin orphan-work-edit')

@section('sidebar')
  @include('ahg-extended-rights::admin._sidebar')
@endsection

@section('title-block')
  <h1 class="mb-0">
    <i class="fas fa-search me-2"></i>
    {{ isset($orphanWork) ? __('Orphan Work Due Diligence') : __('New Orphan Work Search') }}
  </h1>
@endsection

@section('content')
  <div class="row">
    <div class="col-lg-8">
      {{-- Main Form --}}
      <form method="post" action="{{ isset($orphanWork) ? route('ext-rights-admin.orphan-work-update', $orphanWork->id) : route('ext-rights-admin.orphan-work-create') }}" autocomplete="off">
        @csrf
        <div class="card mb-4">
          <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
            <h5 class="mb-0">{{ __('Work Details') }}</h5>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label" for="er_object_id">{{ __('Object ID') }} <span class="text-danger">*</span></label>
                <input type="number" name="object_id" id="er_object_id" class="form-control" required
                       value="{{ old('object_id', $orphanWork->object_id ?? request('object_id', '')) }}"
                       {{ isset($orphanWork) ? 'readonly' : '' }}>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="er_work_type">{{ __('Work Type') }} <span class="text-danger">*</span></label>
                <select name="work_type" id="er_work_type" class="form-select" required>
                  @foreach($formOptions['work_type_options'] as $value => $label)
                  <option value="{{ $value }}" {{ (old('work_type', $orphanWork->work_type ?? '')) === $value ? 'selected' : '' }}>
                    {{ $label }}
                  </option>
                  @endforeach
                </select>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label" for="er_search_jurisdiction">{{ __('Search Jurisdiction') }}</label>
                <input type="text" name="search_jurisdiction" id="er_search_jurisdiction" class="form-control"
                       value="{{ old('search_jurisdiction', $orphanWork->search_jurisdiction ?? '') }}" maxlength="10" placeholder="{{ __('Two-letter country code') }}">
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label" for="er_proposed_fee">{{ __('Proposed Fee (if any)') }}</label>
                <input type="number" name="proposed_fee" id="er_proposed_fee" class="form-control" step="0.01" min="0"
                       value="{{ old('proposed_fee', $orphanWork->proposed_fee ?? '') }}">
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label" for="er_search_started_date">{{ __('Search Started') }}</label>
                <input type="date" name="search_started_date" id="er_search_started_date" class="form-control" max="{{ date('Y-m-d') }}"
                       value="{{ old('search_started_date', substr((string) ($orphanWork->search_started_date ?? date('Y-m-d')), 0, 10)) }}">
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label" for="er_contact_response">{{ __('Contact response') }}</label>
              <textarea name="contact_response" id="er_contact_response" class="form-control" rows="2" placeholder="{{ __('Any reply from a possible rights holder') }}">{{ old('contact_response', $orphanWork->contact_response ?? '') }}</textarea>
            </div>
            <div class="mb-3">
              <label class="form-label" for="er_intended_use">{{ __('Intended Use') }}</label>
              <textarea name="intended_use" id="er_intended_use" class="form-control" rows="3">{{ old('intended_use', $orphanWork->intended_use ?? '') }}</textarea>
            </div>
            <div class="mb-3">
              <label class="form-label" for="er_notes">{{ __('Notes') }}</label>
              <textarea name="notes" id="er_notes" class="form-control" rows="3">{{ old('notes', $orphanWork->notes ?? '') }}</textarea>
            </div>
          </div>
        </div>

        <section class="actions mb-3 nav gap-2" style="background-color:#495057;border-radius:.375rem;padding:1rem;">
          <a href="{{ route('ext-rights-admin.orphan-works') }}" class="btn atom-btn-outline-light">{{ __('Cancel') }}</a>
          <button type="submit" class="btn atom-btn-outline-light"><i class="fas fa-save me-1"></i>{{ __('Save') }}</button>
        </section>
      </form>

      @if(isset($orphanWork))
      {{-- Search Steps --}}
      <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
          <h5 class="mb-0">{{ __('Search Steps') }}</h5>
          <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#addStepModal">
            <i class="fas fa-plus me-1"></i>{{ __('Add Step') }}
          </button>
        </div>
        <div class="card-body p-0">
          <table class="table table-hover mb-0">
            <thead class="table-light">
              <tr><th>{{ __('Date') }}</th><th>{{ __('Source') }}</th><th>{{ __('Search Terms') }}</th><th>{{ __('Results') }}</th></tr>
            </thead>
            <tbody>
              @forelse($searchSteps as $step)
              <tr>
                <td>{{ \Carbon\Carbon::parse($step->search_date)->format('d M Y') }}</td>
                <td>
                  <strong>{{ $formOptions['search_source_options'][$step->source_type] ?? ucfirst(str_replace('_', ' ', (string) $step->source_type)) }}</strong>
                  <br><small>{{ $step->source_name }}</small>
                  @if($step->source_url)
                    <br><a href="{{ $step->source_url }}" target="_blank" rel="noopener" class="small">
                      <i class="fas fa-external-link-alt"></i> {{ __('Link') }}
                    </a>
                  @endif
                </td>
                <td>{{ $step->search_terms ?: '-' }}</td>
                <td>
                  @if($step->results_found)
                    <span class="badge bg-success">{{ __('Found') }}</span>
                  @else
                    <span class="badge bg-secondary">{{ __('No results') }}</span>
                  @endif
                  @if($step->results_description)
                    <br><small>{{ $step->results_description }}</small>
                  @endif
                </td>
              </tr>
              @empty
              <tr>
                <td colspan="4" class="text-center text-muted py-4">{{ __('No search steps documented yet.') }}</td>
              </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
      @endif
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-4">
      @if(isset($orphanWork))
      <div class="card mb-4">
        <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
          <h5 class="mb-0">{{ __('Status') }}</h5>
        </div>
        <div class="card-body">
          @php
            $statusColor = match($orphanWork->status ?? '') {
              'in_progress' => 'warning', 'completed' => 'success', 'rights_holder_found' => 'info', 'abandoned' => 'secondary', default => 'light'
            };
          @endphp
          <p><span class="badge bg-{{ $statusColor }} fs-6">{{ $formOptions['orphan_work_status_options'][$orphanWork->status] ?? ucfirst(str_replace('_', ' ', (string) $orphanWork->status)) }}</span></p>

          <dl class="mb-0">
            <dt>{{ __('Search Started') }}</dt>
            <dd>{{ $orphanWork->search_started_date ? \Carbon\Carbon::parse($orphanWork->search_started_date)->format('d M Y') : '-' }}</dd>
            @if($orphanWork->search_completed_date ?? null)
            <dt>{{ __('Search Completed') }}</dt>
            <dd>{{ \Carbon\Carbon::parse($orphanWork->search_completed_date)->format('d M Y') }}</dd>
            @endif
          </dl>

          @if(($orphanWork->status ?? '') === 'in_progress')
          <hr>
          <form method="POST" action="{{ route('ext-rights-admin.complete-orphan-search', $orphanWork->id) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Mark search as complete (no rights holder found)?')) }})">
            @csrf
            <button type="submit" class="btn btn-success btn-sm w-100 mb-2"><i class="fas fa-check me-1"></i>{{ __('Complete Search') }}</button>
          </form>
          <form method="POST" action="{{ route('ext-rights-admin.complete-orphan-search', $orphanWork->id) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Mark as rights holder found?')) }})">
            @csrf
            <input type="hidden" name="rights_holder_found" value="1">
            <button type="submit" class="btn btn-info btn-sm w-100"><i class="fas fa-user-check me-1"></i>{{ __('Rights Holder Found') }}</button>
          </form>
          @endif
        </div>
      </div>
      @endif

      <div class="card">
        <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
          <h5 class="mb-0">{{ __('Recommended Sources') }}</h5>
        </div>
        <div class="card-body">
          <ul class="list-unstyled mb-0">
            <li class="mb-2"><i class="fas fa-database me-2 text-primary"></i>{{ __('Copyright registries') }}</li>
            <li class="mb-2"><i class="fas fa-users me-2 text-primary"></i>{{ __('Author/artist societies') }}</li>
            <li class="mb-2"><i class="fas fa-book me-2 text-primary"></i>{{ __('Publisher records') }}</li>
            <li class="mb-2"><i class="fas fa-archive me-2 text-primary"></i>{{ __('Library catalogs') }}</li>
            <li class="mb-2"><i class="fas fa-globe me-2 text-primary"></i>{{ __('Internet searches') }}</li>
            <li><i class="fas fa-newspaper me-2 text-primary"></i>{{ __('Newspaper archives') }}</li>
          </ul>
        </div>
      </div>
    </div>
  </div>

@if(isset($orphanWork))
{{-- Add Step Modal --}}
<div class="modal fade" id="addStepModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('ext-rights-admin.add-search-step', $orphanWork->id) }}" method="post">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">{{ __('Add Search Step') }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label" for="er_source_type">{{ __('Source Type') }} <span class="text-danger">*</span></label>
              <select name="source_type" id="er_source_type" class="form-select" required>
                @foreach($formOptions['search_source_options'] as $value => $label)
                <option value="{{ $value }}" @selected(old('source_type') === $value)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label" for="er_search_date">{{ __('Search Date') }} <span class="text-danger">*</span></label>
              <input type="date" name="search_date" id="er_search_date" class="form-control" required max="{{ date('Y-m-d') }}" value="{{ old('search_date', date('Y-m-d')) }}">
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="er_source_name">{{ __('Source Name') }} <span class="text-danger">*</span></label>
            <input type="text" name="source_name" id="er_source_name" class="form-control" required maxlength="255" value="{{ old('source_name') }}" placeholder="{{ __('e.g., a collecting society or the national library') }}">
          </div>
          <div class="mb-3">
            <label class="form-label" for="er_source_url">{{ __('Source URL') }}</label>
            <input type="url" name="source_url" id="er_source_url" class="form-control" value="{{ old('source_url') }}" placeholder="{{ __('https://...') }}">
          </div>
          <div class="mb-3">
            <label class="form-label" for="er_search_terms">{{ __('Search Terms Used') }}</label>
            <input type="text" name="search_terms" id="er_search_terms" class="form-control" value="{{ old('search_terms') }}" placeholder="{{ __('Keywords, names, titles searched') }}">
          </div>
          <div class="mb-3">
            <div class="form-check">
              <input type="checkbox" name="results_found" class="form-check-input" id="results_found" value="1" @checked(old('results_found'))>
              <label class="form-check-label" for="results_found">{{ __('Results found') }}</label>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="er_results_description">{{ __('Results Description') }}</label>
            <textarea name="results_description" id="er_results_description" class="form-control" rows="3" placeholder="{{ __('Describe what was found or document negative result') }}">{{ old('results_description') }}</textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn btn-primary">{{ __('Add Step') }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endif
@endsection
