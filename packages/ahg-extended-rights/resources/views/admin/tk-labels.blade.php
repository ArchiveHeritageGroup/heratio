@extends('theme::layouts.2col')

@section('title', __('Traditional Knowledge Labels'))
@section('body-class', 'admin rights-admin tk-labels')

@section('sidebar')
  @include('ahg-extended-rights::admin._sidebar')
@endsection

@section('title-block')
  <div class="d-flex justify-content-between align-items-center">
    <h1 class="mb-0"><i class="fas fa-tags me-2"></i>{{ __('Traditional Knowledge Labels') }}</h1>
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#assignModal">
      <i class="fas fa-plus me-1"></i> {{ __('Assign Label') }}
    </button>
  </div>
@endsection

@section('content')
  {{-- Available Labels --}}
  <div class="card mb-4">
    <div class="card-header">
      <h5 class="mb-0">{{ __('Available TK Labels') }}</h5>
    </div>
    <div class="card-body">
      <p class="text-muted mb-3">
        {{ __('Traditional Knowledge Labels are part of the') }} <a href="https://localcontexts.org" target="_blank">{{ __('Local Contexts') }}</a> {{ __('initiative to support Indigenous communities in the management of their cultural heritage and intellectual property.') }}
      </p>

      <div class="row">
        @php $currentCategory = ''; @endphp
        @foreach($tkLabels as $label)
          @if(($label->category ?? '') !== $currentCategory)
            @php $currentCategory = $label->category ?? ''; @endphp
            <div class="col-12 mt-3 mb-2">
              <h6 class="text-uppercase text-muted">
                @switch($currentCategory)
                  @case('tk') {{ __('Traditional Knowledge Labels') }} @break
                  @case('bc') {{ __('Biocultural Labels') }} @break
                  @case('attribution') {{ __('Attribution Labels') }} @break
                  @default {{ $currentCategory }}
                @endswitch
              </h6>
            </div>
          @endif

          <div class="col-md-6 col-lg-4 mb-3">
            <div class="d-flex align-items-start p-2 border rounded">
              <span class="badge me-3 text-white" style="background-color: {{ $label->color ?? '#6c757d' }}; min-width: 50px; padding: 8px;">
                {{ $label->code ?? '' }}
              </span>
              <div class="small">
                <strong>{{ $label->name ?? '' }}</strong>
                <br>
                <span class="text-muted">{{ $label->description ?? '' }}</span>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  {{-- Current Assignments --}}
  <div class="card">
    <div class="card-header">
      <h5 class="mb-0">{{ __('Label Assignments') }}</h5>
    </div>
    <div class="card-body p-0">
      <table class="table table-hover mb-0">
        <thead class="table-light">
          <tr>
            <th>{{ __('Label') }}</th>
            <th>{{ __('Object') }}</th>
            <th>{{ __('Community and notes') }}</th>
            <th>{{ __('Applied by') }}</th>
            <th>{{ __('Assigned') }}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse($assignments as $assign)
          <tr>
            <td>
              <span class="badge text-white" style="background-color: {{ $assign->color ?? '#6c757d' }};">
                {{ $assign->code ?? '' }}
              </span>
              {{ $assign->name ?? '' }}
            </td>
            <td>
              {{-- getTkLabelAssignments() returns object_slug and name (heratio#1587) --}}
              @if($assign->object_slug)<a href="{{ url($assign->object_slug) }}">{{ $assign->object_title ?: 'ID: ' . $assign->object_id }}</a>@else{{ $assign->object_title ?: 'ID: ' . $assign->object_id }}@endif
            </td>
            <td>{{ $assign->community_name ?: '-' }}</td>
            <td>
              {{ $assign->applied_by ? ucfirst($assign->applied_by) : '-' }}
            </td>
            <td>{{ $assign->created_at ? \Carbon\Carbon::parse($assign->created_at)->format('d M Y') : '-' }}</td>
            <td>
              <form method="POST" action="{{ route('ext-rights-admin.remove-tk-label') }}" class="d-inline"
                    onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Remove this TK Label assignment?')) }})">
                @csrf
                <input type="hidden" name="object_id" value="{{ $assign->object_id }}">
                <input type="hidden" name="label_id" value="{{ $assign->tk_label_id }}">
                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('Remove') }}" aria-label="{{ __('Remove') }}">
                  <i class="fas fa-times"></i>
                </button>
              </form>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="6" class="text-center text-muted py-4">{{ __('No TK Labels have been assigned yet.') }}</td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
  <div class="mt-3">{{ $assignments->links() }}</div>

{{-- Assign Modal --}}
<div class="modal fade" id="assignModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <form action="{{ route('ext-rights-admin.assign-tk-label') }}" method="post">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">{{ __('Assign TK Label') }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="form-label" for="er_object_id">{{ __('Object ID') }} <span class="text-danger">*</span></label>
              <input type="number" name="object_id" id="er_object_id" class="form-control" required value="{{ old('object_id') }}">
            </div>
            <div class="col-md-6 mb-3">
              <label class="form-label" for="er_tk_label_id">{{ __('TK Label') }} <span class="text-danger">*</span></label>
              <select name="tk_label_id" id="er_tk_label_id" class="form-select" required>
                <option value="">{{ __('- Select Label -') }}</option>
                @foreach($tkLabels as $label)
                <option value="{{ $label->id }}">{{ $label->code ?? '' }} - {{ $label->name ?? '' }}</option>
                @endforeach
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="er_community_name">{{ __('Community Name') }}</label>
            <input type="text" name="community_name" id="er_community_name" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label" for="er_community_contact">{{ __('Community Contact') }}</label>
            <textarea name="community_contact" id="er_community_contact" class="form-control" rows="2" placeholder="{{ __('Contact information for the community') }}"></textarea>
          </div>
          <div class="mb-3">
            <label class="form-label" for="er_custom_text">{{ __('Custom Text') }}</label>
            <textarea name="custom_text" id="er_custom_text" class="form-control" rows="2" placeholder="{{ __('Optional custom description from the community') }}"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
          <button type="submit" class="btn btn-primary">{{ __('Assign Label') }}</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection
