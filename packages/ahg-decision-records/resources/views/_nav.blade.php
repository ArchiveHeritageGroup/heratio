<nav aria-label="{{ __('breadcrumb') }}">
  <ol class="breadcrumb">
    <li class="breadcrumb-item"><a href="{{ url('/admin') }}">{{ __('Admin') }}</a></li>
    <li class="breadcrumb-item"><a href="{{ route('decision-records.index') }}">{{ __('Decision records') }}</a></li>
    @isset($here)<li class="breadcrumb-item active" aria-current="page">{{ $here }}</li>@endisset
  </ol>
</nav>
<ul class="nav nav-tabs mb-3">
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('decision-records.index')) active @endif" href="{{ route('decision-records.index') }}">{{ __('Reports and requests') }}</a></li>
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('decision-records.systems*')) active @endif" href="{{ route('decision-records.systems') }}">{{ __('Decision systems') }}</a></li>
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('decision-records.holds')) active @endif" href="{{ route('decision-records.holds') }}">{{ __('Legal holds') }}</a></li>
  <li class="nav-item"><a class="nav-link @if(request()->routeIs('decision-records.handover')) active @endif" href="{{ route('decision-records.handover') }}">{{ __('Handover') }}</a></li>
</ul>
