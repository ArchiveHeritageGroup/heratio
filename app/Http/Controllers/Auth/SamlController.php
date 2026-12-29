<?php

/**
 * SamlController - the addresses of single sign-on through SAML 2.0
 * (heratio#1474 item 3 / heratio#1531):
 *
 *   GET  /saml/login     sends the visitor to the identity provider
 *   POST /saml/acs       takes the provider's signed response and signs the visitor in
 *   GET  /saml/metadata  Heratio's service provider metadata, for the provider's administrator
 *
 * After the provider vouches for an account, the same steps as the password
 * form run (LoginController::finishSignIn): researcher approval, a new
 * session and the second factor. The visitor sees one general message when
 * it fails; the reason goes to the log.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace App\Http\Controllers\Auth;

use App\Auth\Saml\SamlProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SamlController extends LoginController
{
    public function redirect(Request $request, SamlProvider $saml)
    {
        abort_unless($saml->enabled(), 404);
        if (Auth::check()) {
            return redirect('/');
        }
        try {
            $url = $saml->loginUrl($this->safeNext($request, $request->query('next', '/')));
        } catch (\Throwable $e) {
            return $this->failed('[saml] could not start sign-in: '.$e->getMessage());
        }

        return redirect()->away($url);
    }

    public function acs(Request $request, SamlProvider $saml)
    {
        abort_unless($saml->enabled(), 404);
        try {
            ['user' => $user, 'next' => $next] = $saml->userFromResponse((string) $request->input('SAMLResponse', ''));
        } catch (\Throwable $e) {
            return $this->failed('[saml] sign-in refused: '.$e->getMessage());
        }

        Auth::login($user);
        Log::info('[saml] signed in through the identity provider', ['user_id' => $user->id]);

        return $this->finishSignIn($request, (string) $user->email, $next, false);
    }

    public function metadata(SamlProvider $saml)
    {
        try {
            return response($saml->metadata(), 200, ['Content-Type' => 'application/samlmetadata+xml']);
        } catch (\Throwable $e) {
            Log::warning('[saml] metadata could not be built: '.$e->getMessage());
            abort(404);
        }
    }

    private function failed(string $reason)
    {
        Log::warning(substr($reason, 0, 500));

        return redirect()->route('login')->withErrors(['email' => __('Single sign-on did not work. Sign in with your password, or ask an administrator.')]);
    }
}
