<nav aria-label="{{ __('breadcrumb') }}">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="{{ url('/admin') }}">{{ __('Admin') }}</a></li>
        <li class="breadcrumb-item"><a href="{{ route('scan.dashboard') }}">{{ __('Scan') }}</a></li>
        @isset($crawl)
            <li class="breadcrumb-item"><a href="{{ route('scan.drive.index') }}">{{ __('Shared drives') }}</a></li>
            <li class="breadcrumb-item active" aria-current="page">{{ $crawl->name }}</li>
        @else
            <li class="breadcrumb-item active" aria-current="page">{{ __('Shared drives') }}</li>
        @endisset
    </ol>
</nav>
@if(session('notice'))
    <div class="alert alert-success">{{ session('notice') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
