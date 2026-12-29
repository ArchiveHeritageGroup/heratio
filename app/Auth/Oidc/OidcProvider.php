<?php

/**
 * OidcProvider - sign-in through the organisation's OpenID Connect identity
 * provider (heratio#1474 item 3 / heratio#1531).
 *
 * Authorisation code flow with PKCE (S256), a state value against forged
 * callbacks and a nonce against replayed ID tokens. The ID token is checked
 * against the provider's published keys (JWKS), and for issuer, audience,
 * expiry and nonce. Endpoints come from the provider's discovery document
 * ({issuer}/.well-known/openid-configuration).
 *
 * Decisions of 29 December 2026: existing, active accounts only (matched on
 * a verified email address, no account is created); the local administrator
 * login stays.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace App\Auth\Oidc;

use AhgCore\Models\User;
use App\Auth\GroupMapper;
use AhgSettings\Services\SettingsService;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class OidcProvider
{
    public function __construct(private SettingsService $settings, private GroupMapper $groups) {}

    public function enabled(): bool
    {
        return $this->setting('oidcEnabled') === '1' && $this->issuer() !== '' && $this->setting('oidcClientId') !== '';
    }

    public function buttonLabel(): string
    {
        return $this->setting('oidcButtonLabel') ?: __('Sign in with your organisation');
    }

    public static function redirectUri(): string
    {
        return url('/oidc/callback');
    }

    /** @return array{url:string, state:string, nonce:string, verifier:string} */
    public function authorization(): array
    {
        $state = bin2hex(random_bytes(16));
        $nonce = bin2hex(random_bytes(16));
        $verifier = self::b64url(random_bytes(32));
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->setting('oidcClientId'),
            'redirect_uri' => self::redirectUri(),
            'scope' => $this->setting('oidcScopes') ?: 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => self::b64url(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
        ]);
        $endpoint = (string) $this->discovery()['authorization_endpoint'];

        return ['url' => $endpoint.(str_contains($endpoint, '?') ? '&' : '?').$query, 'state' => $state, 'nonce' => $nonce, 'verifier' => $verifier];
    }

    /**
     * Exchange the code, check the ID token and return the account it vouches
     * for. Throws OidcException with a reason for the log when it fails.
     */
    public function userFromCode(string $code, string $verifier, string $nonce): User
    {
        $form = ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => self::redirectUri(),
            'client_id' => $this->setting('oidcClientId'), 'code_verifier' => $verifier];
        if (($secret = $this->setting('oidcClientSecret')) !== '') {
            $form['client_secret'] = $secret;
        }
        $res = Http::asForm()->acceptJson()->timeout(15)->post((string) $this->discovery()['token_endpoint'], $form);
        $idToken = $res->successful() ? (string) $res->json('id_token') : '';
        if ($idToken === '') {
            throw new OidcException('the token endpoint gave no ID token (HTTP '.$res->status().')');
        }

        $claims = $this->verify($idToken, $nonce);
        $email = trim((string) ($claims[$this->setting('oidcEmailClaim') ?: 'email'] ?? ''));
        if ($email === '') {
            throw new OidcException('the ID token has no email address, so it cannot be matched to an account');
        }
        if (($claims['email_verified'] ?? true) === false || ($claims['email_verified'] ?? null) === 'false') {
            throw new OidcException('the identity provider has not verified the email address');
        }
        $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->where('active', 1)->first();
        if (! $user) {
            throw new OidcException('no active account has the email address the identity provider gave');
        }
        if (($claim = $this->groups->attribute('oidc')) !== '') {
            $this->groups->apply('oidc', $user, (array) ($claims[$claim] ?? []));
        }

        return $user;
    }

    /** @return array<string, mixed> the ID token's claims, once every check has passed */
    private function verify(string $idToken, string $nonce): array
    {
        JWT::$leeway = 60;
        try {
            $keys = JWK::parseKeySet($this->jwks(), 'RS256');
            $claims = (array) JWT::decode($idToken, $keys);
        } catch (\Throwable $e) {
            throw new OidcException('the ID token failed its signature or time check: '.$e->getMessage());
        }
        $aud = (array) ($claims['aud'] ?? []);
        $clientId = $this->setting('oidcClientId');
        if (($claims['iss'] ?? '') !== (string) $this->discovery()['issuer']) {
            throw new OidcException('the ID token comes from another issuer');
        }
        if (! in_array($clientId, $aud, true) || (count($aud) > 1 && ($claims['azp'] ?? '') !== $clientId)) {
            throw new OidcException('the ID token was issued for another client');
        }
        if (! hash_equals($nonce, (string) ($claims['nonce'] ?? ''))) {
            throw new OidcException('the ID token nonce does not match this sign-in');
        }

        return $claims;
    }

    /** The discovery document, cached for an hour. */
    private function discovery(): array
    {
        $issuer = $this->issuer();

        return Cache::remember('oidc.discovery.'.sha1($issuer), 3600, function () use ($issuer) {
            $doc = Http::acceptJson()->timeout(10)->get($issuer.'/.well-known/openid-configuration')->json();
            foreach (['issuer', 'authorization_endpoint', 'token_endpoint', 'jwks_uri'] as $key) {
                if (! is_array($doc) || empty($doc[$key])) {
                    throw new OidcException("the discovery document has no {$key}");
                }
            }

            return $doc;
        });
    }

    /** The provider's signing keys, cached for an hour. */
    private function jwks(): array
    {
        $uri = (string) $this->discovery()['jwks_uri'];

        return Cache::remember('oidc.jwks.'.sha1($uri), 3600, fn () => (array) Http::acceptJson()->timeout(10)->get($uri)->json());
    }

    private function issuer(): string
    {
        return rtrim($this->setting('oidcIssuer'), '/');
    }

    private function setting(string $name): string
    {
        // Not translatable text: kept in one culture, as the settings page saves it.
        return trim((string) $this->settings->getSetting($name, null, 'en'));
    }

    private static function b64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
