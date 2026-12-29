@extends('theme::layouts.2col')
@section('title', 'Single sign-on (OIDC)')
@section('body-class', 'admin settings')

@section('sidebar')
  @include('ahg-settings::_menu', ['menu' => $menu ?? []])
@endsection

@section('title-block')
  <h1>{{ __('Single sign-on (OIDC)') }}</h1>
@endsection

@section('content')
    @if ($errors->any())
      <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <form method="post" action="{{ route('settings.oidc') }}">
      @csrf
      <div class="accordion mb-3">
        <div class="accordion-item">
          <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#oidc-collapse">{{ __('OpenID Connect settings') }}</button></h2>
          <div id="oidc-collapse" class="accordion-collapse collapse show">
            <div class="accordion-body">
              <p class="text-muted">{{ __('When this is on, the login page shows a button that sends people to your organisation\'s identity provider (for example Microsoft Entra ID, Google Workspace, Okta or Keycloak). The provider only proves who the person is: they must already have an active Heratio account with the same email address. The password form stays, so the local administrator can always sign in.') }}</p>
              <div class="form-check form-switch mb-3">
                <input type="hidden" name="settings[oidcEnabled]" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="oidcEnabled" name="settings[oidcEnabled]" value="1" {{ ($settings['oidcEnabled'] ?? '0') === '1' ? 'checked' : '' }}>
                <label class="form-check-label fw-bold" for="oidcEnabled">{{ __('Sign in through OpenID Connect') }}</label>
              </div>
              <div class="mb-3">
                <label class="form-label" for="oidcRedirectUri">{{ __('Redirect URI') }}</label>
                <input type="text" id="oidcRedirectUri" class="form-control" value="{{ $redirectUri }}" readonly>
                <div class="form-text">{{ __('Register this address with the identity provider when you create the application there.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="oidcIssuer">{{ __('Issuer') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <input type="url" id="oidcIssuer" name="settings[oidcIssuer]" class="form-control" value="{{ $settings['oidcIssuer'] ?? '' }}" placeholder="https://login.example.org/realms/staff">
                <div class="form-text">{{ __('The provider\'s issuer address. Heratio reads the rest from its discovery document (/.well-known/openid-configuration).') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="oidcClientId">{{ __('Client ID') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <input type="text" id="oidcClientId" name="settings[oidcClientId]" class="form-control" value="{{ $settings['oidcClientId'] ?? '' }}" style="max-width:500px;">
              </div>
              <div class="mb-3">
                <label class="form-label" for="oidcClientSecret">{{ __('Client secret') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="password" id="oidcClientSecret" name="settings[oidcClientSecret]" class="form-control" autocomplete="new-password" placeholder="{{ !empty($settings['oidcClientSecretSet']) ? __('Stored - leave blank to keep it') : '' }}" style="max-width:500px;">
                <div class="form-text">{{ __('Leave empty for a public client; sign-in always uses PKCE.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="oidcScopes">{{ __('Scopes') }}</label>
                <input type="text" id="oidcScopes" name="settings[oidcScopes]" class="form-control" value="{{ $settings['oidcScopes'] ?? 'openid email profile' }}" style="max-width:500px;">
              </div>
              <div class="mb-3">
                <label class="form-label" for="oidcEmailClaim">{{ __('Email claim') }}</label>
                <input type="text" id="oidcEmailClaim" name="settings[oidcEmailClaim]" class="form-control" value="{{ $settings['oidcEmailClaim'] ?? 'email' }}" style="max-width:300px;">
                <div class="form-text">{{ __('The ID token claim matched against the email address of the Heratio account, for example email or preferred_username.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="oidcButtonLabel">{{ __('Button label') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="text" id="oidcButtonLabel" name="settings[oidcButtonLabel]" class="form-control" value="{{ $settings['oidcButtonLabel'] ?? '' }}" placeholder="{{ __('Sign in with your organisation') }}" style="max-width:400px;">
              </div>
            </div>
          </div>
        </div>
      </div>

      @include('ahg-settings::_group-mapping')

      <section class="actions mb-3">
        <input class="btn atom-btn-outline-success" type="submit" value="{{ __('Save') }}">
      </section>
    </form>
@endsection
