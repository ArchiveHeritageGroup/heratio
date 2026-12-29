<?php

/**
 * SsoSettingsController - the single sign-on settings pages
 * (/admin/settings/oidc and /admin/settings/saml, heratio#1474 item 3 / heratio#1531).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgSettings\Controllers;

use AhgSettings\Services\GroupMapSettings;
use AhgSettings\Services\OidcSettings;
use AhgSettings\Services\SamlSettings;
use Illuminate\Http\Request;

class SsoSettingsController extends SettingsControllerBase
{
    public function oidc(Request $request)
    {
        $oidc = new OidcSettings($this->service);
        $groups = new GroupMapSettings($this->service, 'oidc');
        if ($request->isMethod('post')) {
            $request->validate($groups->rules() + [
                'settings.oidcIssuer' => 'nullable|url:https|max:500',
                'settings.oidcClientId' => 'nullable|string|max:255',
                'settings.oidcClientSecret' => 'nullable|string|max:1000',
                'settings.oidcScopes' => 'nullable|string|max:255',
                'settings.oidcEmailClaim' => 'nullable|string|max:100',
                'settings.oidcButtonLabel' => 'nullable|string|max:100',
            ]);
            $oidc->save((array) $request->input('settings', []), $request->boolean('settings.oidcEnabled'));
            $groups->save((array) $request->input('settings', []));

            return redirect()->route('settings.oidc')->with('success', __('Single sign-on settings saved.'));
        }

        return view('ahg-settings::oidc', [
            'settings' => $oidc->forForm(),
            'menu' => $this->buildMenu('oidc'),
            'redirectUri' => \App\Auth\Oidc\OidcProvider::redirectUri(),
            'groupMap' => $groups->forForm(),
        ]);
    }

    public function saml(Request $request)
    {
        $saml = new SamlSettings($this->service);
        $groups = new GroupMapSettings($this->service, 'saml');
        if ($request->isMethod('post')) {
            $request->validate($groups->rules() + [
                'settings.samlIdpEntityId' => 'nullable|string|max:500',
                'settings.samlIdpSsoUrl' => 'nullable|url:https|max:500',
                'settings.samlIdpCert' => ['nullable', 'string', 'max:20000', function ($attribute, $value, $fail) {
                    if (trim((string) $value) !== '' && ! SamlSettings::isCertificate((string) $value)) {
                        $fail(__('The certificate could not be read. Paste the X.509 signing certificate of the identity provider.'));
                    }
                }],
                'settings.samlEmailAttribute' => 'nullable|string|max:255',
                'settings.samlButtonLabel' => 'nullable|string|max:100',
            ]);
            $saml->save((array) $request->input('settings', []), $request->boolean('settings.samlEnabled'));
            $groups->save((array) $request->input('settings', []));

            return redirect()->route('settings.saml')->with('success', __('Single sign-on settings saved.'));
        }

        return view('ahg-settings::saml', [
            'settings' => $saml->forForm(),
            'menu' => $this->buildMenu('saml'),
            'entityId' => \App\Auth\Saml\SamlProvider::entityId(),
            'acsUrl' => \App\Auth\Saml\SamlProvider::acsUrl(),
            'groupMap' => $groups->forForm(),
        ]);
    }
}
