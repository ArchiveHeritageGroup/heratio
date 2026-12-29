@extends('theme::layouts.1col')

@section('title', __('Log in') . ' - ' . ($themeData['siteTitle'] ?? 'Heratio'))
@section('body-class', 'user login')

@section('content')

  @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
      @foreach($errors->all() as $error)
        <div>{{ $error }}</div>
      @endforeach
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
    </div>
  @endif

  @if(session('warning'))
    <div class="alert alert-warning alert-dismissible fade show" role="alert">
      {{ session('warning') }}
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Close') }}"></button>
    </div>
  @endif

  <form method="POST" action="{{ route('login') }}">
    @csrf
    <input type="hidden" name="next" value="{{ $next ?? '' }}">

    <div class="accordion mb-3">
      <div class="accordion-item">
        <h2 class="accordion-header" id="login-heading">
          <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#login-collapse" aria-expanded="true" aria-controls="login-collapse">
            @if($message ?? null)
              {{ $message }}
            @else
              {{ __('Log in') }}
            @endif
          </button>
        </h2>
        <div id="login-collapse" class="accordion-collapse collapse show" aria-labelledby="login-heading">
          <div class="accordion-body">
            <div class="mb-3">
              {{-- heratio#1531: with LDAP sign-in on, people may type a directory username, not only an email. --}}
              @php($directory = app(\App\Auth\Ldap\LdapAuthenticator::class)->enabled())
              <label for="email" class="form-label">{{ $directory ? __('Email or username') : __('Email') }}</label>
              <input type="{{ $directory ? 'text' : 'email' }}" class="form-control" id="email" name="email"
                     value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="mb-3">
              <label for="password" class="form-label">{{ __('Password') }}</label>
              <input type="password" class="form-control" id="password" name="password"
                     required autocomplete="current-password">
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
      <button type="submit" class="btn atom-btn-outline-success">
        <i class="fas fa-sign-in-alt me-1"></i> {{ __('Log in') }}
      </button>
      <a href="{{ route('password.reset') }}" class="text-muted">
        <i class="fas fa-key me-1"></i> {{ __('Forgot password?') }}
      </a>
    </div>
  </form>

  {{-- heratio#1531: single sign-on, beside the password form (the local login stays). --}}
  @php($oidc = app(\App\Auth\Oidc\OidcProvider::class))
  @if ($oidc->enabled())
    <div class="mb-3">
      <a href="{{ route('oidc.redirect', array_filter(['next' => $next ?? ''])) }}" class="btn atom-btn-white w-100">
        <i class="fas fa-building me-1"></i> {{ $oidc->buttonLabel() }}
      </a>
    </div>
  @endif
  @php($saml = app(\App\Auth\Saml\SamlProvider::class))
  @if ($saml->enabled())
    <div class="mb-3">
      <a href="{{ route('saml.login', array_filter(['next' => $next ?? ''])) }}" class="btn atom-btn-white w-100">
        <i class="fas fa-university me-1"></i> {{ $saml->buttonLabel() }}
      </a>
    </div>
  @endif

  <hr class="my-4">

  {{-- User Registration (only when an administrator has turned it on) --}}
  @if (\App\Auth\SecuritySettings::registrationEnabled())
  <div class="card border-primary mb-3">
    <div class="card-body text-center">
      <h5 class="card-title"><i class="fas fa-user-plus text-primary me-2"></i>{{ __('New User?') }}</h5>
      <p class="card-text text-muted">
        {{ __('Register for an account to access archival materials and services.') }}
      </p>
      <a href="{{ route('register') }}" class="btn btn-primary">
        <i class="fas fa-user-plus me-2"></i> {{ __('Register') }}
      </a>
    </div>
  </div>
  @endif

  {{-- Researcher Registration --}}
  <div class="card border-success mb-3">
    <div class="card-body text-center">
      <h5 class="card-title"><i class="fas fa-user-graduate text-success me-2"></i>{{ __('New Researcher?') }}</h5>
      <p class="card-text text-muted">
        {{ __('Register to access the reading room, request archival materials, and save your research.') }}
      </p>
      <a href="{{ route('researcher.register') }}" class="btn btn-success">
        <i class="fas fa-user-plus me-2"></i> {{ __('Register as Researcher') }}
      </a>
    </div>
  </div>

  {{-- Research Services Link --}}
  <div class="text-center mt-3">
    <a href="{{ url('/research/dashboard') }}" class="text-muted">
      <i class="fas fa-book-reader me-1"></i> {{ __('View Research Services') }}
    </a>
  </div>

@endsection
