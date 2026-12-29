<?php

/**
 * SamlProvider - sign-in through the organisation's SAML 2.0 identity
 * provider (Shibboleth, university federations, Entra ID, ADFS, Keycloak),
 * slice 3 of federated sign-in (heratio#1474 item 3 / heratio#1531).
 *
 * SP-initiated only: Heratio sends an AuthnRequest (HTTP-Redirect) and the
 * provider posts a Response to /saml/acs (HTTP-POST). The pending request is
 * kept in the cache under its ID, not in the session (the provider posts
 * from another site, so a SameSite=lax session cookie does not come back),
 * and is used once: an unsolicited, replayed or forged response finds
 * nothing. The assertion must be signed with the provider certificate set
 * on the settings page; onelogin/php-saml checks the signature, issuer,
 * audience, destination, time window and InResponseTo.
 *
 * Decisions of Dr Johan Pieterse, 29 December 2026: existing, active
 * accounts only (matched on email, no account is created); the local
 * password login stays.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace App\Auth\Saml;

use AhgCore\Models\User;
use App\Auth\GroupMapper;
use AhgSettings\Services\SettingsService;
use Illuminate\Support\Facades\Cache;
use OneLogin\Saml2\Auth;
use OneLogin\Saml2\Response;
use OneLogin\Saml2\Settings;
use OneLogin\Saml2\Utils;

class SamlProvider
{
    /** A signed response is a few KB; anything far larger is refused unread. */
    public const MAX_RESPONSE_BYTES = 262144;

    private const PENDING_TTL = 600;

    public function __construct(private SettingsService $settings, private GroupMapper $groups) {}

    public function enabled(): bool
    {
        return $this->setting('samlEnabled') === '1' && $this->setting('samlIdpEntityId') !== ''
            && $this->setting('samlIdpSsoUrl') !== '' && $this->setting('samlIdpCert') !== '';
    }

    public function buttonLabel(): string
    {
        return $this->setting('samlButtonLabel') ?: __('Sign in through your institution (SAML)');
    }

    public static function entityId(): string
    {
        return url('/saml/metadata');
    }

    public static function acsUrl(): string
    {
        return url('/saml/acs');
    }

    /** Heratio's service provider metadata, for the identity provider's administrator. */
    public function metadata(): string
    {
        return (new Settings($this->config(), true))->getSPMetadata();
    }

    /** The provider's sign-in address for a new AuthnRequest; the request is remembered for 10 minutes. */
    public function loginUrl(string $next): string
    {
        $auth = new Auth($this->config());
        $url = $auth->login(null, [], false, false, true);
        Cache::put('saml.pending.'.$auth->getLastRequestID(), ['next' => $next], self::PENDING_TTL);

        return $url;
    }

    /**
     * Check the posted SAMLResponse and return the account it vouches for and
     * where to go next. Throws SamlException with a reason for the log.
     *
     * @return array{user: User, next: string}
     */
    public function userFromResponse(string $samlResponse): array
    {
        if ($samlResponse === '' || strlen($samlResponse) > self::MAX_RESPONSE_BYTES) {
            throw new SamlException('the response is empty or too large');
        }
        $xml = base64_decode($samlResponse, true);
        // ponytail: onelogin/php-saml 4.6 pins robrichards/xmlseclibs ^4, which has no cap on
        // RSAKeyValue key sizes (GHSA-c6f7-963g-57x7, CPU exhaustion; fixed in 5.0.3). The provider
        // certificate is pinned in the settings, so a key carried in the message is never needed:
        // refuse it before parsing. Drop this once php-saml accepts xmlseclibs 5.
        if ($xml === false || stripos($xml, 'RSAKeyValue') !== false) {
            throw new SamlException('the response is not base64 or carries its own RSA key');
        }
        $dom = Utils::loadXML(new \DOMDocument, $xml);
        $inResponseTo = $dom ? (string) $dom->documentElement->getAttribute('InResponseTo') : '';
        // One use only: a replayed or unsolicited response finds nothing.
        $pending = $inResponseTo !== '' ? Cache::pull('saml.pending.'.$inResponseTo) : null;
        if (! is_array($pending)) {
            throw new SamlException('the response does not answer a sign-in this site started');
        }

        $response = new Response(new Settings($this->config()), $samlResponse);
        if (! $response->isValid($inResponseTo)) {
            throw new SamlException('the response failed its checks: '.$response->getError());
        }

        $attribute = $this->setting('samlEmailAttribute');
        $email = trim((string) ($attribute === '' ? $response->getNameId() : (($response->getAttributes()[$attribute] ?? [])[0] ?? '')));
        if ($email === '' || ! str_contains($email, '@')) {
            throw new SamlException('the assertion has no email address ('.($attribute ?: 'NameID').'), so it cannot be matched to an account');
        }
        $user = User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->where('active', 1)->first();
        if (! $user) {
            throw new SamlException('no active account has the email address the identity provider gave');
        }
        if (($attr = $this->groups->attribute('saml')) !== '') {
            $this->groups->apply('saml', $user, (array) ($response->getAttributes()[$attr] ?? []));
        }

        return ['user' => $user, 'next' => (string) ($pending['next'] ?? '/')];
    }

    /** The onelogin/php-saml settings, built from the Heratio settings. */
    private function config(): array
    {
        return [
            'strict' => true,
            // Heratio's own address, so destination checks hold behind a proxy or under a sub-path.
            'baseurl' => rtrim(url('/'), '/').'/',
            'sp' => [
                'entityId' => self::entityId(),
                'assertionConsumerService' => ['url' => self::acsUrl(), 'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-POST'],
                'NameIDFormat' => 'urn:oasis:names:tc:SAML:1.1:nameid-format:unspecified',
            ],
            'idp' => [
                'entityId' => $this->setting('samlIdpEntityId'),
                'singleSignOnService' => ['url' => $this->setting('samlIdpSsoUrl'), 'binding' => 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect'],
                'x509cert' => $this->setting('samlIdpCert'),
            ],
            'security' => [
                'wantAssertionsSigned' => true,
                'rejectUnsolicitedResponsesWithInResponseTo' => true,
                'destinationStrictlyMatches' => true,
                'wantXMLValidation' => true,
                'requestedAuthnContext' => false,
                'signatureAlgorithm' => 'http://www.w3.org/2001/04/xmldsig-more#rsa-sha256',
                'digestAlgorithm' => 'http://www.w3.org/2001/04/xmlenc#sha256',
            ],
        ];
    }

    private function setting(string $name): string
    {
        // Not translatable text: kept in one culture, as the settings page saves it.
        return trim((string) $this->settings->getSetting($name, null, 'en'));
    }
}
