@extends('ahg-theme-b5::layout')

@section('title', 'Declassification')

@section('content')
<div class="container-fluid mt-3">
  <nav aria-label="{{ __('breadcrumb') }}"><ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ route('security-clearance.dashboard') }}">{{ __('Security Dashboard') }}</a></li>
    <li class="breadcrumb-item active">{{ __('Declassification') }}</li>
  </ol></nav>

  <h1><i class="fas fa-unlock"></i> {{ __('Declassification') }}</h1>
  <p>{{ __('Object:') }} <strong>{{ $object->title ?? 'ID: ' . $object->id }}</strong></p>

  @if($currentClassification)
    <div class="alert alert-info">
      {{ __('Current classification:') }} <span class="badge" style="background-color: {{ $currentClassification->color ?? '#666' }}">{{ $currentClassification->name ?? '' }}</span>
    </div>
  @else
    <div class="alert alert-warning">{{ __('This object has no classification.') }}</div>
  @endif

  <form method="POST" action="{{ route('security-clearance.declassify-store') }}">
    @csrf
    <input type="hidden" name="object_id" value="{{ $object->id }}">

    <div class="card mb-4">
      <div class="card-header"><h5 class="mb-0">{{ __('Declassification Options') }}</h5></div>
      <div class="card-body">
        <div class="mb-3">
          <label class="form-label">{{ __('Downgrade To') }}</label>
          <select name="target_classification_id" class="form-select">
            <option value="0">{{ __('Public (remove classification)') }}</option>
            @foreach($classifications ?? [] as $cl)
              @if(($cl->level ?? 0) < ($currentClassification->level ?? 99))
              <option value="{{ $cl->id }}" style="color: {{ $cl->color ?? '#333' }}">{{ __(':name (Level :level)', ['name' => $cl->name, 'level' => $cl->level]) }}</option>
              @endif
            @endforeach
          </select>
        </div>

        <div class="mb-3">
          <label class="form-label">{{ __('Reason for Declassification') }}</label>
          <textarea name="reason" class="form-control @error('reason') is-invalid @enderror" rows="3" required>{{ old('reason') }}</textarea>
          @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

      </div>
    </div>

    <button type="submit" class="btn btn-success"><i class="fas fa-unlock"></i> {{ __('Declassify') }}</button>
    <a href="{{ route('acl.declassification') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
  </form>
</div>

@endsection
