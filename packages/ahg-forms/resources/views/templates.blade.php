@extends('theme::layouts.1col')

@section('title', __('Form Templates'))

@section('content')
<div class="row mb-4">
  <div class="col">
    <h1><i class="fas fa-list me-2"></i>{{ __('Form Templates') }}</h1>
    <p class="text-muted">{{ __('Manage all form templates') }}</p>
  </div>
  <div class="col-auto">
    <a href="{{ route('forms.template.create') }}" class="btn btn-primary">
      <i class="fas fa-plus me-1"></i> {{ __('New Template') }}
    </a>
    <a href="{{ route('forms.index') }}" class="btn btn-outline-secondary">
      <i class="fas fa-arrow-left me-1"></i> {{ __('Back') }}
    </a>
  </div>
</div>

<form method="get" action="{{ route('forms.templates') }}" class="row mb-3">
  <div class="col-md-4">
    <label for="type" class="visually-hidden">{{ __('Type') }}</label>
    <select name="type" id="type" class="form-select" onchange="this.form.submit()">
      <option value="">{{ __('All Types') }}</option>
      @foreach($types as $t)
        <option value="{{ $t }}" @selected($type === $t)>{{ __(ucfirst(str_replace('_', ' ', $t))) }}</option>
      @endforeach
    </select>
  </div>
  <noscript><div class="col-auto"><button type="submit" class="btn btn-outline-secondary">{{ __('Filter') }}</button></div></noscript>
</form>

<div class="card">
  <div class="card-body p-0">
    @if($templates->isEmpty())
      <div class="p-4 text-center text-muted">
        <i class="fas fa-inbox fa-3x mb-3"></i>
        <p>{{ __('No form templates found.') }}</p>
      </div>
    @else
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>{{ __('Name') }}</th>
            <th>{{ __('Type') }}</th>
            <th>{{ __('Fields') }}</th>
            <th>{{ __('Status') }}</th>
            <th>{{ __('Actions') }}</th>
          </tr>
        </thead>
        <tbody>
          @foreach($templates as $template)
            <tr>
              <td>
                <strong>{{ $template->name }}</strong>
                @if($template->is_system)<span class="badge bg-secondary">{{ __('System') }}</span>@endif
                @if($template->is_default)<span class="badge bg-primary">{{ __('Default') }}</span>@endif
                @if($template->description)
                  <br><small class="text-muted">{{ $template->description }}</small>
                @endif
              </td>
              <td><span class="badge bg-info">{{ __(ucfirst(str_replace('_', ' ', $template->form_type))) }}</span></td>
              <td>{{ (int) $template->field_count }}</td>
              <td>
                @if($template->is_active)
                  <span class="badge bg-success">{{ __('Active') }}</span>
                @else
                  <span class="badge bg-warning text-dark">{{ __('Inactive') }}</span>
                @endif
              </td>
              <td>
                <div class="btn-group btn-group-sm">
                  <a href="{{ route('forms.builder', $template->id) }}" class="btn btn-outline-primary" title="{{ __('Edit Fields') }}" aria-label="{{ __('Edit Fields') }}">
                    <i class="fas fa-edit"></i>
                  </a>
                  <a href="{{ route('forms.preview', $template->id) }}" class="btn btn-outline-secondary" title="{{ __('Preview') }}" aria-label="{{ __('Preview') }}">
                    <i class="fas fa-eye"></i>
                  </a>
                  <a href="{{ route('forms.template.export', $template->id) }}" class="btn btn-outline-success" title="{{ __('Export') }}" aria-label="{{ __('Export') }}">
                    <i class="fas fa-download"></i>
                  </a>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif
  </div>
</div>
@endsection
