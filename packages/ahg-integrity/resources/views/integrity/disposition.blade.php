@extends('theme::layouts.1col')
@section('title', 'Integrity - Disposition')
@section('body-class', 'admin integrity disposition')
@section('title-block')
  <div class="multiline-header d-flex align-items-center mb-3">
    <i class="fas fa-3x fa-shield-alt me-3" aria-hidden="true"></i>
    <div class="d-flex flex-column"><h1 class="mb-0">{{ __('Disposition') }}</h1><span class="small text-muted">{{ __('Digital object integrity management') }}</span></div>
  </div>
@endsection
@section('content')
<div class="card">
  <div class="card-header" style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);"><h5 class="mb-0">{{ __('Disposition Actions') }}</h5></div>
  <div class="card-body p-0">
    @if(isset($dispositions) && count($dispositions) > 0)
    <table class="table table-striped table-hover mb-0">
      <thead><tr style="background-color:var(--ahg-card-header-bg, #005837);color:var(--ahg-card-header-text, #fff);">
        <th>{{ __('Record') }}</th><th>{{ __('Policy') }}</th><th>{{ __('Eligible') }}</th><th>{{ __('Status') }}</th><th>{{ __('Reviewed') }}</th><th></th>
      </tr></thead>
      <tbody>
        @foreach($dispositions as $d)
          <tr>
            <td>
              @if($d->slug)<a href="{{ url('/'.$d->slug) }}">{{ $d->title ?: '#'.$d->information_object_id }}</a>@else{{ $d->title ?: '#'.$d->information_object_id }}@endif
            </td>
            <td>{{ $d->policy_name ?? '' }}</td>
            <td>{{ $d->eligible_at ?? '' }}</td>
            <td>{{ __(ucfirst(str_replace('_', ' ', $d->status ?? ''))) }}</td>
            <td>{{ trim(($d->reviewed_by ?? '').' '.($d->reviewed_at ?? '')) }}</td>
            <td class="text-end">
              @if(in_array($d->status, ['ready', 'approved'], true))
                <a href="{{ route('integrity.certificates.generate', $d->id) }}" class="btn btn-sm atom-btn-white"><i class="fas fa-file-signature me-1"></i>{{ __('Generate certificate') }}</a>
              @endif
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    @else<div class="text-center py-4 text-muted">{{ __('No disposition records found.') }}</div>@endif
  </div>
</div>
<div class="mt-3"><a href="{{ route('integrity.index') }}" class="btn atom-btn-white"><i class="fas fa-arrow-left me-1"></i>{{ __('Back to Dashboard') }}</a></div>
@endsection
