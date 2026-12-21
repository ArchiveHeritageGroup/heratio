@php
  $user = $themeData['user'] ?? null;
  $isAuthenticated = $themeData['isAuthenticated'] ?? false;
  $isAdmin = $themeData['isAdmin'] ?? false;
  $plugins = $themeData['enabledPluginMap'] ?? [];

  // Badge counts for authenticated users (PendingCountsService, cached; no queries here)
  $pending = $themeData['pending'] ?? \AhgThemeB5\Services\PendingCountsService::empty();
  $workflowTaskCount = $pending['spectrumTasks'];
  $pendingAccessCount = $pending['securityAccess'];
  $pendingResearcherCount = $pending['researchers'];
  $pendingBookingCount = $pending['bookings'];
@endphp

@if($isAuthenticated && $user)
{{-- Authenticated: user profile dropdown --}}
<div class="dropdown my-2">
  <button class="btn btn-sm atom-btn-secondary dropdown-toggle" type="button" id="user-menu" data-bs-toggle="dropdown" aria-expanded="false">
    {{-- AtoM #2411 equivalent: a long username is cut short, with the full name on hover. --}}
    <i class="fas fa-user me-1"></i><span class="d-inline-block text-truncate align-bottom" style="max-width: 12rem;" title="{{ $user->username }}">{{ $user->username }}</span>
  </button>
  <ul class="dropdown-menu dropdown-menu-lg-end mt-2" aria-labelledby="user-menu">

    {{-- Profile Section --}}
    <li><h6 class="dropdown-header"><i class="fas fa-user me-1"></i>{{ __('Profile') }}</h6></li>
    <li>
      <a class="dropdown-item" href="{{ url('/user/profile') }}">
        <i class="fas fa-id-card me-2"></i>{{ __('My Profile') }}
      </a>
    </li>
    <li>
      <a class="dropdown-item" href="{{ url('/user/password') }}">
        <i class="fas fa-key me-2"></i>{{ __('Change Password') }}
      </a>
    </li>
    @if(\Illuminate\Support\Facades\Route::has('api.keys') && ! \AhgCore\Services\AclService::isRepositoryScoped((int) $user->id))
    <li>
      <a class="dropdown-item" href="{{ route('api.keys') }}">
        <i class="fas fa-plug me-2"></i>{{ __('API keys') }}
      </a>
    </li>
    @endif
    @if(\AhgCore\Services\AclService::isAdministrator() || \AhgCore\Services\AclService::isEditor())
    <li>
      <a class="dropdown-item" href="{{ route('user.plugin-preferences') }}">
        <i class="fas fa-puzzle-piece me-2"></i>{{ __('My Plugins') }}
      </a>
    </li>
    @if(\Illuminate\Support\Facades\Route::has('condition.sync.index') && ! \AhgCore\Services\AclService::isAdministrator())
    {{-- Administrators have it under AHG Plugins; editors reach it here. --}}
    <li>
      <a class="dropdown-item" href="{{ route('condition.sync.index') }}">
        <i class="fas fa-sync me-2"></i>{{ __('Condition sync') }}
      </a>
    </li>
    @endif
    @endif

    {{-- Spectrum Tasks Section - hidden when Spectrum is disabled (its
         /admin/spectrum/* routes 404 via EnsureSpectrumEnabled). --}}
    @if(($spectrumEnabled ?? false) && ! \AhgCore\Services\AclService::isRepositoryScoped(auth()->id()))
    <li><hr class="dropdown-divider"></li>
    <li><h6 class="dropdown-header"><i class="fas fa-tasks me-1"></i>{{ __('Tasks') }}</h6></li>
    <li>
      <a class="dropdown-item d-flex justify-content-between align-items-center" href="{{ route('ahgspectrum.my-tasks') }}">
        <span><i class="fas fa-clipboard-list me-2"></i>{{ __('My Tasks') }}</span>
        @if($workflowTaskCount > 0)
          <span class="badge bg-danger">{{ $workflowTaskCount }}</span>
        @endif
      </a>
    </li>
    <li>
      <a class="dropdown-item" href="{{ route('ahgspectrum.dashboard') }}">
        <i class="fas fa-tachometer-alt me-2"></i>{{ __('Workflow Dashboard') }}
      </a>
    </li>
    @endif

    {{-- Research Section --}}
    <li><hr class="dropdown-divider"></li>
    <li><h6 class="dropdown-header"><i class="fas fa-book-reader me-1"></i>{{ __('Research') }}</h6></li>
    <li>
      <a class="dropdown-item" href="{{ \Illuminate\Support\Facades\Route::has('research.workspace') ? route('research.workspace') : url('/research/workspace') }}">
        <i class="fas fa-folder-open me-2"></i>{{ __('My Workspace') }}
      </a>
    </li>

    {{-- Favorites --}}
    <li>
      <a class="dropdown-item" href="{{ route('favorites.browse') }}">
        <i class="fas fa-heart me-2"></i>{{ __('My Favorites') }}
      </a>
    </li>

    {{-- Cart / Orders --}}
    <li>
      <a class="dropdown-item" href="{{ route('cart.orders') }}">
        <i class="fas fa-shopping-cart me-2"></i>{{ __('My Orders') }}
      </a>
    </li>

    {{-- Security Section --}}
    <li><hr class="dropdown-divider"></li>
    <li><h6 class="dropdown-header"><i class="fas fa-shield-alt me-1"></i>{{ __('Security') }}</h6></li>
    <li>
      <a class="dropdown-item" href="{{ route('security.my-requests') }}">
        <i class="fas fa-key me-2"></i>{{ __('My Access Requests') }}
      </a>
    </li>
    @if($isAdmin)
    <li>
      <a class="dropdown-item d-flex justify-content-between align-items-center" href="{{ route('security.pending-requests') }}">
        <span><i class="fas fa-clock me-2"></i>{{ __('Pending Requests') }}</span>
        @if($pendingAccessCount > 0)
          <span class="badge bg-warning text-dark">{{ $pendingAccessCount }}</span>
        @endif
      </a>
    </li>
    <li>
      <a class="dropdown-item" href="{{ route('acl.approvers') }}">
        <i class="fas fa-user-shield me-2"></i>{{ __('Manage Approvers') }}
      </a>
    </li>
    @endif

    {{-- Admin Notifications --}}
    @if($isAdmin && ($pendingResearcherCount > 0 || $pendingBookingCount > 0))
    <li><hr class="dropdown-divider"></li>
    <li><h6 class="dropdown-header"><i class="fas fa-bell me-1"></i>{{ __('Notifications') }}</h6></li>
    @if($pendingResearcherCount > 0)
    <li>
      <a class="dropdown-item d-flex justify-content-between align-items-center" href="{{ url('/research/researchers') }}">
        <span><i class="fas fa-user-clock me-2"></i>{{ __('Pending Researchers') }}</span>
        <span class="badge bg-warning text-dark">{{ $pendingResearcherCount }}</span>
      </a>
    </li>
    @endif
    @if($pendingBookingCount > 0)
    <li>
      <a class="dropdown-item d-flex justify-content-between align-items-center" href="{{ url('/research/bookings') }}">
        <span><i class="fas fa-calendar-check me-2"></i>{{ __('Pending Bookings') }}</span>
        <span class="badge bg-danger">{{ $pendingBookingCount }}</span>
      </a>
    </li>
    @endif
    @endif

    {{-- Logout --}}
    <li><hr class="dropdown-divider"></li>
    <li>
      @php
        $authMode = config('auth.external_mode');
        // CAS/OIDC routes are only present when that package is installed; fall back to the normal logout.
        if (in_array($authMode, ['cas', 'oidc'], true) && ! \Illuminate\Support\Facades\Route::has($authMode.'.logout')) {
            $authMode = null;
        }
      @endphp
      @if ($authMode === 'cas')
        <a href="{{ route('cas.logout') }}" class="dropdown-item text-danger">
          <i class="fas fa-sign-out-alt me-2"></i>{{ __('Logout') }}
        </a>
      @elseif ($authMode === 'oidc')
        <a href="{{ route('oidc.logout') }}" class="dropdown-item text-danger">
          <i class="fas fa-sign-out-alt me-2"></i>{{ __('Logout') }}
        </a>
      @else
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="dropdown-item text-danger">
            <i class="fas fa-sign-out-alt me-2"></i>{{ __('Logout') }}
          </button>
        </form>
      @endif
    </li>

  </ul>
</div>

@else
{{-- Unauthenticated: login dropdown --}}
@php
  $authMode = config('auth.external_mode'); // null, 'cas', or 'oidc'
  // CAS/OIDC routes are only present when that package is installed; fall back to the normal login.
  if (in_array($authMode, ['cas', 'oidc'], true) && ! \Illuminate\Support\Facades\Route::has($authMode.'.login')) {
      $authMode = null;
  }
@endphp

@if ($authMode === 'cas')
  {{-- CAS login mode - ported from ahgThemeB5Plugin/_userMenu.mod_cas.php --}}
  <div class="dropdown my-2">
    <button class="btn btn-sm atom-btn-secondary dropdown-toggle" type="button" id="user-menu" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
      <i class="fas fa-sign-in-alt me-1"></i>{{ __('Log in') }}
    </button>
    <div class="dropdown-menu dropdown-menu-lg-end mt-2" aria-labelledby="user-menu">
      <div>
        <h6 class="dropdown-header">{{ __('Have an account?') }}</h6>
      </div>
      <form method="POST" action="{{ route('cas.login') }}" class="mx-3 my-2">
        @csrf
        <button class="btn btn-sm atom-btn-secondary" type="submit">
          {{ __('Log in with CAS') }}
        </button>
      </form>
    </div>
  </div>

@elseif ($authMode === 'oidc')
  {{-- OIDC/SSO login mode - ported from ahgThemeB5Plugin/_userMenu.mod_ext_auth.php --}}
  <div class="dropdown my-2">
    <button class="btn btn-sm atom-btn-secondary dropdown-toggle" type="button" id="user-menu" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
      <i class="fas fa-sign-in-alt me-1"></i>{{ __('Log in') }}
    </button>
    <div class="dropdown-menu dropdown-menu-lg-end mt-2" aria-labelledby="user-menu">
      <div>
        <h6 class="dropdown-header">{{ __('Have an account?') }}</h6>
      </div>
      <form method="POST" action="{{ route('oidc.login') }}" class="mx-3 my-2">
        @csrf
        <button class="btn btn-sm atom-btn-secondary" type="submit">
          {{ __('Log in with SSO') }}
        </button>
      </form>
    </div>
  </div>

@else
  {{-- Standard login mode --}}
  <div class="dropdown my-2">
    <button class="btn btn-sm atom-btn-secondary dropdown-toggle" type="button" id="user-menu" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false">
      <i class="fas fa-sign-in-alt me-1"></i>{{ __('Log in') }}
    </button>
    <div class="dropdown-menu dropdown-menu-lg-end mt-2 p-3" aria-labelledby="user-menu" style="min-width: 280px;">
      <h6 class="dropdown-header px-0">{{ __('Have an account?') }}</h6>
      <form method="POST" action="{{ route('login') }}" class="mt-2">
        @csrf
        <div class="mb-3">
          <label class="form-label" for="nav-email">{{ __('Email') }}<span aria-hidden="true" class="text-primary ms-1" title="{{ __('This field is required.') }}"><strong>*</strong></span><span class="visually-hidden">{{ __('This field is required.') }}</span></label>
          <input type="text" data-login-activate="email" class="form-control-sm form-control" id="nav-email" autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false">
        </div>
        <div class="mb-3">
          <label class="form-label" for="nav-password">{{ __('Password') }}<span aria-hidden="true" class="text-primary ms-1" title="{{ __('This field is required.') }}"><strong>*</strong></span><span class="visually-hidden">{{ __('This field is required.') }}</span></label>
          <input type="text" data-login-activate="password" class="form-control-sm form-control" id="nav-password" autocomplete="off">
        </div>
        <button class="btn btn-sm atom-btn-secondary w-100 mt-2" type="submit">{{ __('Log in') }}</button>
      </form>
      <script nonce="{{ $cspNonce ?? '' }}">
      (function () {
        // Autofill hygiene: the email/password inputs render as a neutral
        // type="text" with no name, so the browser sees NO login form on page
        // load and stops offering / forcing a saved credential into every text
        // field (including the navbar search box). They become a real
        // email/password form only when the login dropdown opens or a field is
        // focused - i.e. exactly when the user actually wants to sign in.
        function activate() {
          var e = document.getElementById('nav-email');
          var p = document.getElementById('nav-password');
          if (e && e.dataset.loginActivate) {
            e.type = 'email'; e.name = 'email'; e.required = true;
            e.setAttribute('autocomplete', 'email'); delete e.dataset.loginActivate;
          }
          if (p && p.dataset.loginActivate) {
            p.type = 'password'; p.name = 'password'; p.required = true;
            p.setAttribute('autocomplete', 'current-password'); delete p.dataset.loginActivate;
          }
        }
        document.addEventListener('show.bs.dropdown', function (ev) {
          if (ev.target && ev.target.id === 'user-menu') { activate(); }
        });
        document.addEventListener('focusin', function (ev) {
          if (ev.target && ev.target.dataset && ev.target.dataset.loginActivate) { activate(); }
        });
      })();
      </script>

      {{-- Demo credentials - only on the public demo site (heratio.org). Gating on Show Branding
           alone printed the shared demo login on every install that kept branding on. --}}
      @if(\App\Support\MarketingSite::is())
      <div class="alert alert-info py-2 px-2 mt-2 mb-2 small">
        <strong>{{ __('Demo:') }}</strong> <code>louise@theahg.co.za</code> / <code>Password@123</code>
      </div>
      @endif

      <div class="text-center mt-2">
        <a href="{{ route('password.reset') }}" class="small text-muted">
          <i class="fas fa-key me-1"></i>{{ __('Forgot password?') }}
        </a>
      </div>

      <hr class="my-3">
      <div class="text-center">
        @if (\App\Auth\SecuritySettings::registrationEnabled())
        <a href="{{ route('register') }}" class="btn btn-sm atom-btn-secondary w-100 mb-2">
          <i class="fas fa-user-plus me-1"></i>{{ __('Register') }}
        </a>
        @endif
        <a href="{{ route('researcher.register') }}" class="btn btn-sm atom-btn-white w-100 mb-1">
          <i class="fas fa-user-graduate me-1"></i>{{ __('Register as Researcher') }}
        </a>
        <a href="{{ url('/research/dashboard') }}" class="small text-muted d-block mt-1">
          <i class="fas fa-book-reader me-1"></i>{{ __('View Research Services') }}
        </a>
      </div>
    </div>
  </div>
@endif
@endif
