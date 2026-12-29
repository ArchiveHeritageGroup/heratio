<?php

/**
 * OidcController - the two addresses of single sign-on through OpenID
 * Connect (heratio#1474 item 3 / heratio#1531):
 *
 *   GET /oidc/redirect  sends the visitor to the identity provider
 *   GET /oidc/callback  takes the provider's answer and signs the visitor in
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

use App\Auth\Oidc\OidcProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class OidcController extends LoginController
{
    public function redirect(Request $request, OidcProvider $oidc)
    {
        abort_unless($oidc->enabled(), 404);
        if (Auth::check()) {
            return redirect('/');
        }
        try {
            $auth = $oidc->authorization();
        } catch (\Throwable $e) {
            return $this->failed('[oidc] could not start sign-in: '.$e->getMessage());
        }
        $request->session()->put('oidc', [
            'state' => $auth['state'], 'nonce' => $auth['nonce'], 'verifier' => $auth['verifier'],
            'next' => $this->safeNext($request, $request->query('next', '/')),
        ]);

        return redirect()->away($auth['url']);
    }

    public function callback(Request $request, OidcProvider $oidc)
    {
        abort_unless($oidc->enabled(), 404);
        // One use only: a replayed callback finds nothing in the session.
        $pending = (array) $request->session()->pull('oidc', []);
        if ($request->filled('error')) {
            return $this->failed('[oidc] the identity provider refused: '.substr((string) $request->query('error'), 0, 100));
        }
        if (empty($pending['state']) || ! hash_equals($pending['state'], (string) $request->query('state', ''))) {
            return $this->failed('[oidc] callback without a matching state');
        }
        try {
            $user = $oidc->userFromCode((string) $request->query('code', ''), $pending['verifier'], $pending['nonce']);
        } catch (\Throwable $e) {
            return $this->failed('[oidc] sign-in refused: '.$e->getMessage());
        }

        Auth::login($user);
        Log::info('[oidc] signed in through the identity provider', ['user_id' => $user->id]);

        return $this->finishSignIn($request, (string) $user->email, $pending['next'] ?? '/', false);
    }

    private function failed(string $reason)
    {
        Log::warning($reason);

        return redirect()->route('login')->withErrors(['email' => __('Single sign-on did not work. Sign in with your password, or ask an administrator.')]);
    }
}
