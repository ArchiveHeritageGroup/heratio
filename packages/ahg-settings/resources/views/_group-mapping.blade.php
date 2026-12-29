{{-- heratio#1531: group mapping, shared by the LDAP, OIDC and SAML settings pages. Needs $groupMap from GroupMapSettings::forForm(). --}}
@php($p = $groupMap['provider'])
<div class="accordion mb-3">
  <div class="accordion-item">
    <h2 class="accordion-header"><button class="accordion-button {{ $groupMap['enabled'] ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $p }}-groups-collapse">{{ __('Group mapping') }}</button></h2>
    <div id="{{ $p }}-groups-collapse" class="accordion-collapse collapse {{ $groupMap['enabled'] ? 'show' : '' }}">
      <div class="accordion-body">
        <p class="text-muted">{{ __('When this is on, each sign-in brings the person\'s Heratio groups in line with the groups the identity provider reports. Only the Heratio groups named in the map are added or removed; every other membership stays as it is. The administrator group cannot be mapped: administrator rights are always given in Heratio.') }}</p>
        <div class="form-check form-switch mb-3">
          <input type="hidden" name="settings[{{ $p }}GroupMapEnabled]" value="0">
          <input class="form-check-input" type="checkbox" role="switch" id="{{ $p }}GroupMapEnabled" name="settings[{{ $p }}GroupMapEnabled]" value="1" {{ $groupMap['enabled'] ? 'checked' : '' }}>
          <label class="form-check-label fw-bold" for="{{ $p }}GroupMapEnabled">{{ __('Map provider groups to Heratio groups') }}</label>
        </div>
        <div class="mb-3">
          <label class="form-label" for="{{ $p }}GroupAttribute">{{ __('Group attribute') }}</label>
          <input type="text" id="{{ $p }}GroupAttribute" name="settings[{{ $p }}GroupAttribute]" class="form-control" value="{{ $groupMap['attribute'] }}" placeholder="{{ $groupMap['defaultAttribute'] }}" style="max-width:500px;">
          <div class="form-text">{{ __('Where the provider lists the person\'s groups, for example memberOf (LDAP), groups (OpenID Connect) or the name of the SAML attribute.') }}@if ($groupMap['defaultAttribute'] !== '') {{ __('Empty means :attr.', ['attr' => $groupMap['defaultAttribute']]) }}@endif</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="{{ $p }}GroupMap">{{ __('Map') }}</label>
          <textarea id="{{ $p }}GroupMap" name="settings[{{ $p }}GroupMap]" class="form-control font-monospace" rows="5" placeholder="cn=Archivists,ou=Groups,dc=example,dc=org = editor&#10;library-staff = contributor">{{ $groupMap['map'] }}</textarea>
          <div class="form-text">{{ __('One line per mapping: provider group = Heratio group (its name or number). Capitals are ignored. For an LDAP group, the full DN or its first value (Archivists) both work. Lines starting with # are notes.') }}</div>
        </div>
      </div>
    </div>
  </div>
</div>
