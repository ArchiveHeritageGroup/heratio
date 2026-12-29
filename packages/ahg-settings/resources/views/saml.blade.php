@extends('theme::layouts.2col')
@section('title', 'Single sign-on (SAML)')
@section('body-class', 'admin settings')

@section('sidebar')
  @include('ahg-settings::_menu', ['menu' => $menu ?? []])
@endsection

@section('title-block')
  <h1>{{ __('Single sign-on (SAML)') }}</h1>
@endsection

@section('content')
    @if ($errors->any())
      <div class="alert alert-danger">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
    @endif
    <form method="post" action="{{ route('settings.saml') }}">
      @csrf
      <div class="accordion mb-3">
        <div class="accordion-item">
          <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#saml-collapse">{{ __('SAML 2.0 settings') }}</button></h2>
          <div id="saml-collapse" class="accordion-collapse collapse show">
            <div class="accordion-body">
              <p class="text-muted">{{ __('When this is on, the login page shows a button that sends people to your institution\'s SAML identity provider (for example Shibboleth, a university federation, Microsoft Entra ID, ADFS or Keycloak). The provider only proves who the person is: they must already have an active Heratio account with the same email address. The password form stays, so the local administrator can always sign in.') }}</p>
              <div class="form-check form-switch mb-3">
                <input type="hidden" name="settings[samlEnabled]" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="samlEnabled" name="settings[samlEnabled]" value="1" {{ ($settings['samlEnabled'] ?? '0') === '1' ? 'checked' : '' }}>
                <label class="form-check-label fw-bold" for="samlEnabled">{{ __('Sign in through SAML 2.0') }}</label>
              </div>

              <h3 class="h6 mt-4">{{ __('Give these to the identity provider') }}</h3>
              <div class="mb-3">
                <label class="form-label" for="samlEntityId">{{ __('Service provider entity ID') }}</label>
                <input type="text" id="samlEntityId" class="form-control" value="{{ $entityId }}" readonly>
                <div class="form-text">{{ __('This address also serves Heratio\'s metadata, which most identity providers can read directly.') }} <a href="{{ $entityId }}" target="_blank" rel="noopener">{{ __('Open the metadata') }}</a></div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="samlAcsUrl">{{ __('Assertion consumer service (HTTP-POST)') }}</label>
                <input type="text" id="samlAcsUrl" class="form-control" value="{{ $acsUrl }}" readonly>
              </div>

              <h3 class="h6 mt-4">{{ __('From the identity provider') }}</h3>
              <div class="mb-3">
                <label class="form-label" for="samlIdpEntityId">{{ __('Identity provider entity ID') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <input type="text" id="samlIdpEntityId" name="settings[samlIdpEntityId]" class="form-control" value="{{ $settings['samlIdpEntityId'] ?? '' }}" placeholder="https://idp.example.org/idp/shibboleth">
              </div>
              <div class="mb-3">
                <label class="form-label" for="samlIdpSsoUrl">{{ __('Single sign-on address (HTTP-Redirect)') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <input type="url" id="samlIdpSsoUrl" name="settings[samlIdpSsoUrl]" class="form-control" value="{{ $settings['samlIdpSsoUrl'] ?? '' }}" placeholder="https://idp.example.org/idp/profile/SAML2/Redirect/SSO">
              </div>
              <div class="mb-3">
                <label class="form-label" for="samlIdpCert">{{ __('Signing certificate') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <textarea id="samlIdpCert" name="settings[samlIdpCert]" class="form-control font-monospace" rows="6" placeholder="-----BEGIN CERTIFICATE-----">{{ $settings['samlIdpCert'] ?? '' }}</textarea>
                <div class="form-text">{{ __('The X.509 certificate the provider signs its assertions with, found in its metadata. Heratio accepts only assertions signed with this certificate.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="samlEmailAttribute">{{ __('Email attribute') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="text" id="samlEmailAttribute" name="settings[samlEmailAttribute]" class="form-control" value="{{ $settings['samlEmailAttribute'] ?? '' }}" placeholder="urn:oid:0.9.2342.19200300.100.1.3">
                <div class="form-text">{{ __('The attribute matched against the email address of the Heratio account. Leave empty to use the NameID. Common names: urn:oid:0.9.2342.19200300.100.1.3 (Shibboleth mail), http://schemas.xmlsoap.org/ws/2005/05/identity/claims/emailaddress (Entra ID, ADFS), email (Keycloak).') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="samlButtonLabel">{{ __('Button label') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="text" id="samlButtonLabel" name="settings[samlButtonLabel]" class="form-control" value="{{ $settings['samlButtonLabel'] ?? '' }}" placeholder="{{ __('Sign in through your institution (SAML)') }}" style="max-width:400px;">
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
