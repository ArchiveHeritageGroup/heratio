{{-- Reparative description review navigation (heratio#1862). --}}
<nav aria-label="{{ __('breadcrumb') }}">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/admin') }}">{{ __('Admin') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('reparative.index') }}">{{ __('Reparative description') }}</a></li>
    @isset($here)<li class="breadcrumb-item active" aria-current="page">{{ $here }}</li>@endisset
  </ol>
</nav>
<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('reparative.index')) active @endif" href="{{ route('reparative.index') }}">{{ __('Overview and scans') }}</a></li>
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('reparative.queue', 'reparative.match')) active @endif" href="{{ route('reparative.queue') }}">{{ __('Review queue') }}</a></li>
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('reparative.notes')) active @endif" href="{{ route('reparative.notes') }}">{{ __('Content notes') }}</a></li>
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('reparative.reports')) active @endif" href="{{ route('reparative.reports') }}">{{ __('Reports') }}</a></li>
  @if(\AhgCore\Services\AclService::canAdmin(auth()->id()))
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('reparative.packs*', 'reparative.rules*')) active @endif" href="{{ route('reparative.packs') }}">{{ __('Guideline packs') }}</a></li>
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('reparative.settings')) active @endif" href="{{ route('reparative.settings') }}">{{ __('Settings') }}</a></li>
  @endif
</ul>
