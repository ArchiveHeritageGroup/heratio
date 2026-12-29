@extends('theme::layouts.2col')
@section('title', 'LDAP authentication')
@section('body-class', 'admin settings')

@section('sidebar')
  @include('ahg-settings::_menu', ['menu' => $menu ?? []])
@endsection

@section('title-block')
  <h1>{{ __('LDAP authentication') }}</h1>
@endsection

@section('content')
    <form method="post" action="{{ route('settings.ldap') }}">
      @csrf
      <div class="accordion mb-3">
        <div class="accordion-item">
          <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#ldap-collapse">{{ __('LDAP authentication settings') }}</button></h2>
          <div id="ldap-collapse" class="accordion-collapse collapse show">
            <div class="accordion-body">
              <p class="text-muted">{{ __('When this is on, people can sign in with their directory username and password. The directory only proves the password: the person must already have an active Heratio account with the same email address. Heratio passwords keep working, so the local administrator can always sign in.') }}</p>
              <div class="form-check form-switch mb-3">
                <input type="hidden" name="settings[ldapEnabled]" value="0">
                <input class="form-check-input" type="checkbox" role="switch" id="ldapEnabled" name="settings[ldapEnabled]" value="1" {{ ($settings['ldapEnabled'] ?? '0') === '1' ? 'checked' : '' }}>
                <label class="form-check-label fw-bold" for="ldapEnabled">{{ __('Sign in through LDAP') }}</label>
              </div>
              <div class="mb-3">
                <label class="form-label">{{ __('Host') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <input type="text" name="settings[ldapHost]" class="form-control" value="{{ $settings['ldapHost'] ?? '' }}" placeholder="{{ __('ldap.example.com') }}">
              </div>
              <div class="mb-3">
                <label class="form-label">{{ __('Port') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="number" name="settings[ldapPort]" class="form-control" value="{{ $settings['ldapPort'] ?? '389' }}" style="max-width:200px;">
              </div>
              <div class="mb-3">
                <label class="form-label" for="ldapEncryption">{{ __('Encryption') }}</label>
                <select class="form-select" id="ldapEncryption" name="settings[ldapEncryption]" style="max-width:300px;">
                  @foreach (\AhgCore\Support\DropdownOptions::known('ldap_encryption', ['starttls' => __('StartTLS'), 'ldaps' => __('LDAPS (port 636)'), 'none' => __('None (test directories only)')]) as $code => $label)
                    <option value="{{ $code }}" {{ ($settings['ldapEncryption'] ?? 'starttls') === $code ? 'selected' : '' }}>{{ $label }}</option>
                  @endforeach
                </select>
                <div class="form-text">{{ __('Passwords travel to the directory, so use StartTLS or LDAPS outside a test directory.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label">{{ __('Base DN') }} <span class="badge bg-danger ms-1">{{ __('Required') }}</span></label>
                <input type="text" name="settings[ldapBaseDn]" class="form-control" value="{{ $settings['ldapBaseDn'] ?? '' }}" placeholder="{{ __('dc=example,dc=com') }}">
              </div>
              <div class="mb-3">
                <label class="form-label">{{ __('Bind Lookup Attribute') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="text" name="settings[ldapBindAttribute]" class="form-control" value="{{ $settings['ldapBindAttribute'] ?? 'uid' }}">
                <div class="form-text">{{ __('The attribute that holds the username people type, for example uid, sAMAccountName or userPrincipalName.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="ldapEmailAttribute">{{ __('Email attribute') }}</label>
                <input type="text" id="ldapEmailAttribute" name="settings[ldapEmailAttribute]" class="form-control" value="{{ $settings['ldapEmailAttribute'] ?? 'mail' }}" style="max-width:300px;">
                <div class="form-text">{{ __('Matched against the email address of the Heratio account.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="ldapServiceBindDn">{{ __('Service account DN') }} <span class="badge bg-secondary ms-1">{{ __('Optional') }}</span></label>
                <input type="text" id="ldapServiceBindDn" name="settings[ldapServiceBindDn]" class="form-control" value="{{ $settings['ldapServiceBindDn'] ?? '' }}" placeholder="{{ __('cn=heratio,ou=services,dc=example,dc=com') }}">
                <div class="form-text">{{ __('Fill this in when usernames are not part of the entry DN (Active Directory): Heratio then looks the person up with this account before checking their password. Leave it empty to bind directly as attribute=username,Base DN.') }}</div>
              </div>
              <div class="mb-3">
                <label class="form-label" for="ldapServiceBindPassword">{{ __('Service account password') }}</label>
                <input type="password" id="ldapServiceBindPassword" name="settings[ldapServiceBindPassword]" class="form-control" autocomplete="new-password" placeholder="{{ !empty($settings['ldapServiceBindPasswordSet']) ? __('Stored - leave blank to keep it') : '' }}" style="max-width:400px;">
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
