@extends('theme::layouts.1col')

@section('title', __('Print Labels'))

@section('content')
{{-- With a record (?slug=) the controller forwards to /label/{slug}, which
     draws barcodes on the server. Without one there is nothing to print. --}}
<div class="alert alert-info">
    {{ __('Select a record to print labels for.') }}
</div>
@endsection
