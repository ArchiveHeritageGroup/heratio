{{-- Depth pop-out navigation (heratio#1857). --}}
<nav aria-label="{{ __('breadcrumb') }}">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/admin') }}">{{ __('Admin') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('depth.admin.index') }}">{{ __('Depth pop-out') }}</a></li>
    @isset($here)<li class="breadcrumb-item active" aria-current="page">{{ $here }}</li>@endisset
  </ol>
</nav>
<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('depth.admin.index', 'depth.admin.show')) active @endif" href="{{ route('depth.admin.index') }}">{{ __('Depth maps') }}</a></li>
  @if(\AhgCore\Services\AclService::canAdmin(auth()->id()))
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('depth.admin.settings')) active @endif" href="{{ route('depth.admin.settings') }}">{{ __('Settings') }}</a></li>
  @endif
  <li class="nav-item"><a class="nav-link" href="{{ url('/help/article/depth-pop-out-user-guide') }}">{{ __('Help') }}</a></li>
</ul>
