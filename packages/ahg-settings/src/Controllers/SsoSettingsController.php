<?php

/**
 * SsoSettingsController - the single sign-on settings page
 * (/admin/settings/oidc, heratio#1474 item 3 / heratio#1531).
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgSettings\Controllers;

use AhgSettings\Services\OidcSettings;
use Illuminate\Http\Request;

class SsoSettingsController extends SettingsControllerBase
{
    public function oidc(Request $request)
    {
        $oidc = new OidcSettings($this->service);
        if ($request->isMethod('post')) {
            $request->validate([
                'settings.oidcIssuer' => 'nullable|url:https|max:500',
                'settings.oidcClientId' => 'nullable|string|max:255',
                'settings.oidcClientSecret' => 'nullable|string|max:1000',
                'settings.oidcScopes' => 'nullable|string|max:255',
                'settings.oidcEmailClaim' => 'nullable|string|max:100',
                'settings.oidcButtonLabel' => 'nullable|string|max:100',
            ]);
            $oidc->save((array) $request->input('settings', []), $request->boolean('settings.oidcEnabled'));

            return redirect()->route('settings.oidc')->with('success', __('Single sign-on settings saved.'));
        }

        return view('ahg-settings::oidc', [
            'settings' => $oidc->forForm(),
            'menu' => $this->buildMenu('oidc'),
            'redirectUri' => \App\Auth\Oidc\OidcProvider::redirectUri(),
        ]);
    }
}
