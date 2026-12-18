{{-- Watermark Trace - Migrated from AtoM: ahgSecurityClearancePlugin/modules/securityClearance/templates/traceWatermarkSuccess.php --}}
@extends('theme::layouts.1col')

@section('title', 'Trace Watermark')

@section('content')

<h1><i class="fas fa-search"></i> {{ __('Trace Watermark') }}</h1>

<div class="card mb-4">
  <div class="card-body">
    <form method="post" action="{{ route('acl.trace-watermark-result') }}">
      @csrf
      <div class="row">
        <div class="col-md-8">
          <input type="text" name="watermark_code" class="form-control @error('watermark_code') is-invalid @enderror"
                 placeholder="{{ __('Enter watermark code (12 characters)') }}"
                 value="{{ $searchCode ?? '' }}" pattern="[A-Z0-9]{12}">
        </div>
        <div class="col-md-4">
          <button type="submit" class="btn btn-primary w-100">
            <i class="fas fa-search"></i> {{ __('Trace') }}
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

@if(isset($watermark))
  @if($watermark)
  <div class="card">
    <div class="card-header bg-success text-white">
      <h5 class="mb-0"><i class="fas fa-check-circle"></i> {{ __('Watermark Found') }}</h5>
    </div>
    <div class="card-body">
      <table class="table table-borderless">
        <tr>
          <th width="25%">{{ __('Watermark Code') }}</th>
          <td><code>{{ $watermark->watermark_code }}</code></td>
        </tr>
        <tr>
          <th>{{ __('Downloaded By') }}</th>
          <td>
            <a href="{{ route('acl.user-security', ['id' => $watermark->user_id]) }}">
              {{ $watermark->username }}
            </a>
            ({{ $watermark->email }})
          </td>
        </tr>
        <tr>
          <th>{{ __('Object') }}</th>
          <td>
            @if($watermark->object_id)
            <a href="{{ route('acl.object-view', ['id' => $watermark->object_id]) }}">
              {{ $watermark->object_title ?? 'ID: ' . $watermark->object_id }}
            </a>
            @else
            -
            @endif
          </td>
        </tr>
        <tr>
          <th>{{ __('Download Date') }}</th>
          <td>{{ date('Y-m-d H:i:s', strtotime($watermark->created_at)) }}</td>
        </tr>
        <tr>
          <th>{{ __('IP Address') }}</th>
          <td>{{ $watermark->ip_address ?? '-' }}</td>
        </tr>
        <tr>
          <th>{{ __('Watermark Text') }}</th>
          <td><code>{{ $watermark->watermark_text }}</code></td>
        </tr>
        @if($watermark->file_hash ?? null)
        <tr>
          <th>{{ __('File Hash') }}</th>
          <td><code>{{ $watermark->file_hash }}</code></td>
        </tr>
        @endif
      </table>
    </div>
  </div>
  @else
  <div class="alert alert-warning">
    <i class="fas fa-exclamation-triangle"></i>
    {{ __('No watermark found with code: :code', ['code' => $searchCode]) }}
  </div>
  @endif
@endif

@endsection
