@extends('theme::layouts.1col')

@section('title', 'Complaint Submitted Successfully')

@section('content')
<h1>{{ __('Complaint Submitted Successfully') }}</h1>

<div class="card">
  <div class="card-header" style="background:var(--ahg-primary);color:#fff">
    <h5 class="mb-0">{{ __('Complaint Submitted Successfully') }}</h5>
  </div>
  <div class="card-body">
    <p>{{ __('Thank you. Your complaint has been received and will be looked at by the privacy officer.') }}</p>
    @if(session('complaint_reference'))
    <p>{{ __('Your reference number is') }} <strong>{{ session('complaint_reference') }}</strong>. {{ __('Please quote it if you contact us about this complaint.') }}</p>
    @endif
  </div>
</div>
@endsection
