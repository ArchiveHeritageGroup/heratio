<?php

/**
 * heratio#1474 item 3 / heratio#1531 - single sign-on through SAML 2.0,
 * slice 3 of federated sign-in. Decisions of Dr Johan Pieterse,
 * 29 December 2026: existing active accounts only (matched by email), the
 * local password form stays.
 *
 * The identity provider is a key pair and certificate made in the test; the
 * responses are built and signed here with onelogin/php-saml's own signer.
 * No network.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgSettings\Services\SettingsService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OneLogin\Saml2\Utils;
use Tests\TestCase;

class SamlSignIn1531Test extends TestCase
{
    use DatabaseTransactions;

    private const IDP = 'https://idp.example.test/idp/shibboleth';

    private const SSO = 'https://idp.example.test/idp/profile/SAML2/Redirect/SSO';

    private const MAIL = 'urn:oid:0.9.2342.19200300.100.1.3';

    private string $keyPem;

    private string $certPem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        [$this->keyPem, $this->certPem] = self::keyAndCert();
        $this->configure(['samlEnabled' => '1', 'samlIdpEntityId' => self::IDP, 'samlIdpSsoUrl' => self::SSO,
            'samlIdpCert' => $this->certPem, 'samlEmailAttribute' => self::MAIL, 'samlButtonLabel' => 'Sign in with University ID',
            'oidcEnabled' => '0', 'ldapEnabled' => '0']);
        Cache::flush();
        // php-saml works out the address it was posted to from the server variables, as under nginx.
        $_SERVER['REQUEST_URI'] = '/saml/acs';
    }

    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_URI']);
        parent::tearDown();
    }

    /** @return array{0: string, 1: string} a private key and a self-signed certificate, PEM */
    private static function keyAndCert(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $cert = openssl_csr_sign(openssl_csr_new(['commonName' => 'idp.example.test'], $key), null, $key, 30);
        openssl_pkey_export($key, $keyPem);
        openssl_x509_export($cert, $certPem);

        return [$keyPem, $certPem];
    }

    private function configure(array $settings): void
    {
        $svc = app(SettingsService::class);
        foreach ($settings as $k => $v) {
            $svc->saveSetting($k, null, $v, 'en');
        }
    }

    private function user(string $email, int $active = 1): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'saml-'.$id, 'email' => $email, 'salt' => 'saml-salt', 'password_hash' => password_hash(sha1('saml-salt'.'local-pass'), PASSWORD_DEFAULT), 'active' => $active]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 99]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /** Start a sign-in and return the AuthnRequest ID the provider would answer. */
    private function start(): string
    {
        $res = $this->get('/saml/login?next=/admin');
        $res->assertRedirect();
        parse_str((string) parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $request = gzinflate(base64_decode($q['SAMLRequest']));
        $this->assertMatchesRegularExpression('/ID="([^"]+)"/', $request);
        preg_match('/ID="([^"]+)"/', $request, $m);

        return $m[1];
    }

    /** A provider response to $inResponseTo, base64; $o overrides parts of it. */
    private function response(string $inResponseTo, array $o = []): string
    {
        $now = time();
        $t = fn (int $s) => gmdate('Y-m-d\TH:i:s\Z', $s);
        $acs = url('/saml/acs');
        $issuer = $o['issuer'] ?? self::IDP;
        $audience = $o['audience'] ?? url('/saml/metadata');
        $notAfter = $t($o['notOnOrAfter'] ?? $now + 300);
        $mail = htmlspecialchars($o['mail'] ?? 'thandi@example.test');
        $assertion = '<saml:Assertion xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion" ID="_a'.bin2hex(random_bytes(8)).'" Version="2.0" IssueInstant="'.$t($now).'">'
            .'<saml:Issuer>'.$issuer.'</saml:Issuer>'
            .'<saml:Subject><saml:NameID Format="urn:oasis:names:tc:SAML:2.0:nameid-format:transient">_t123</saml:NameID>'
            .'<saml:SubjectConfirmation Method="urn:oasis:names:tc:SAML:2.0:cm:bearer"><saml:SubjectConfirmationData NotOnOrAfter="'.$notAfter.'" Recipient="'.$acs.'" InResponseTo="'.$inResponseTo.'"/></saml:SubjectConfirmation></saml:Subject>'
            .'<saml:Conditions NotBefore="'.$t($now - 60).'" NotOnOrAfter="'.$notAfter.'"><saml:AudienceRestriction><saml:Audience>'.$audience.'</saml:Audience></saml:AudienceRestriction></saml:Conditions>'
            .'<saml:AuthnStatement AuthnInstant="'.$t($now).'" SessionIndex="_s1"><saml:AuthnContext><saml:AuthnContextClassRef>urn:oasis:names:tc:SAML:2.0:ac:classes:PasswordProtectedTransport</saml:AuthnContextClassRef></saml:AuthnContext></saml:AuthnStatement>'
            .'<saml:AttributeStatement><saml:Attribute Name="'.self::MAIL.'" NameFormat="urn:oasis:names:tc:SAML:2.0:attrname-format:uri"><saml:AttributeValue>'.$mail.'</saml:AttributeValue></saml:Attribute>'
            .(isset($o['groups']) ? '<saml:Attribute Name="eduPersonEntitlement">'.implode('', array_map(fn ($g) => '<saml:AttributeValue>'.htmlspecialchars($g).'</saml:AttributeValue>', $o['groups'])).'</saml:Attribute>' : '')
            .'</saml:AttributeStatement>'
            .'</saml:Assertion>';
        if (! ($o['unsigned'] ?? false)) {
            $signed = new \DOMDocument;
            $signed->loadXML(Utils::addSign($assertion, $o['key'] ?? $this->keyPem, $o['cert'] ?? $this->certPem));
            // The signer puts ds:Signature first; the schema wants it after saml:Issuer.
            // The enveloped-signature transform leaves it out, so moving it keeps the signature valid.
            $root = $signed->documentElement;
            $sig = $root->getElementsByTagNameNS('http://www.w3.org/2000/09/xmldsig#', 'Signature')->item(0);
            $root->insertBefore($sig, $root->getElementsByTagNameNS('urn:oasis:names:tc:SAML:2.0:assertion', 'Issuer')->item(0)->nextSibling);
            $assertion = $signed->saveXML($root);
        }
        $xml = '<samlp:Response xmlns:samlp="urn:oasis:names:tc:SAML:2.0:protocol" xmlns:saml="urn:oasis:names:tc:SAML:2.0:assertion" ID="_r'.bin2hex(random_bytes(8)).'" Version="2.0" IssueInstant="'.$t($now).'" Destination="'.($o['destination'] ?? $acs).'" InResponseTo="'.$inResponseTo.'">'
            .'<saml:Issuer>'.$issuer.'</saml:Issuer>'
            .'<samlp:Status><samlp:StatusCode Value="urn:oasis:names:tc:SAML:2.0:status:Success"/></samlp:Status>'
            .$assertion.($o['extra'] ?? '').'</samlp:Response>';

        return base64_encode($xml);
    }

    private function assertRefused(string $samlResponse, string $reason): void
    {
        Log::spy();

        $this->post('/saml/acs', ['SAMLResponse' => $samlResponse])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertNull(Auth::id());
        Log::shouldHaveReceived('warning')->withArgs(fn ($m) => str_contains($m, $reason))->once();
    }

    public function test_login_sends_an_authn_request_to_the_provider(): void
    {
        $res = $this->get('/saml/login');

        $this->assertStringStartsWith(self::SSO.'?SAMLRequest=', (string) $res->headers->get('Location'));
        parse_str((string) parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $request = gzinflate(base64_decode($q['SAMLRequest']));
        $this->assertStringContainsString('AssertionConsumerServiceURL="'.url('/saml/acs').'"', $request);
        $this->assertStringContainsString('<saml:Issuer>'.url('/saml/metadata').'</saml:Issuer>', $request);
    }

    public function test_a_signed_response_signs_in_the_account_with_the_same_email(): void
    {
        $u = $this->user('Thandi@Example.test');
        $id = $this->start();

        $this->post('/saml/acs', ['SAMLResponse' => $this->response($id)])->assertRedirect('/admin');

        $this->assertSame($u->id, Auth::id());
    }

    public function test_a_replayed_or_unsolicited_response_is_refused(): void
    {
        $this->user('thandi@example.test');
        $id = $this->start();
        $response = $this->response($id);
        $this->post('/saml/acs', ['SAMLResponse' => $response])->assertRedirect('/admin');
        Auth::logout();

        Log::spy();
        foreach ([$response, $this->response('_never-requested')] as $refused) {
            $this->post('/saml/acs', ['SAMLResponse' => $refused])->assertRedirect(route('login'));
            $this->assertNull(Auth::id());
        }
        Log::shouldHaveReceived('warning')->withArgs(fn ($m) => str_contains($m, 'does not answer a sign-in this site started'))->twice();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badResponses')]
    public function test_a_response_that_fails_a_check_is_refused(string $case, string $reason): void
    {
        $this->user('thandi@example.test');
        $id = $this->start();
        [$otherKey, $otherCert] = self::keyAndCert();
        $o = match ($case) {
            'unsigned' => ['unsigned' => true],
            'other key' => ['key' => $otherKey, 'cert' => $otherCert],
            'other issuer' => ['issuer' => 'https://evil.example.test/idp'],
            'other audience' => ['audience' => 'https://another-sp.example.test'],
            'other destination' => ['destination' => 'https://another-sp.example.test/acs'],
            'expired' => ['notOnOrAfter' => time() - 600],
            'carries its own key' => ['extra' => '<ds:KeyValue xmlns:ds="http://www.w3.org/2000/09/xmldsig#"><ds:RSAKeyValue/></ds:KeyValue>'],
            'no account' => ['mail' => 'stranger@example.test'],
        };

        $this->assertRefused($this->response($id, $o), $reason);
    }

    public static function badResponses(): array
    {
        return [
            'unsigned assertion' => ['unsigned', 'failed its checks'],
            'signed with another key' => ['other key', 'failed its checks'],
            'other issuer' => ['other issuer', 'failed its checks'],
            'other audience' => ['other audience', 'failed its checks'],
            'other destination' => ['other destination', 'failed its checks'],
            'expired' => ['expired', 'failed its checks'],
            'carries its own RSA key' => ['carries its own key', 'carries its own RSA key'],
            'no account' => ['no account', 'no active account'],
        ];
    }

    public function test_group_mapping_reads_the_named_attribute(): void
    {
        $u = $this->user('thandi@example.test');
        $this->configure(['samlGroupMapEnabled' => '1', 'samlGroupAttribute' => 'eduPersonEntitlement', 'samlGroupMap' => 'urn:mace:example.test:archive = editor']);
        $id = $this->start();

        $this->post('/saml/acs', ['SAMLResponse' => $this->response($id, ['groups' => ['urn:mace:example.test:archive']])])->assertRedirect('/admin');

        $this->assertTrue(DB::table('acl_user_group')->where('user_id', $u->id)->where('group_id', 101)->exists());
    }

    public function test_inactive_account_is_refused(): void
    {
        $this->user('thandi@example.test', active: 0);
        $id = $this->start();

        $this->assertRefused($this->response($id), 'no active account');
    }

    public function test_login_page_shows_the_button_and_switching_off_closes_the_addresses(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in with University ID')->assertSee('name="password"', false);
        $this->get('/saml/metadata')->assertOk()->assertHeader('Content-Type', 'application/samlmetadata+xml')
            ->assertSee('entityID="'.url('/saml/metadata').'"', false)->assertSee('Location="'.url('/saml/acs').'"', false);

        $this->configure(['samlEnabled' => '0']);
        $this->get('/login')->assertDontSee('Sign in with University ID');
        $this->get('/saml/login')->assertNotFound();
        $this->post('/saml/acs', ['SAMLResponse' => 'x'])->assertNotFound();
    }

    public function test_settings_page_saves_and_checks_the_certificate(): void
    {
        $admin = $this->user('admin-saml@example.test');
        DB::table('acl_user_group')->where('user_id', $admin->id)->update(['group_id' => 100]);
        Cache::forget("acl_groups_{$admin->id}");
        $this->actingAs($admin);

        $this->get('/admin/settings/saml')->assertOk()->assertSee(url('/saml/acs'))->assertSee(url('/saml/metadata'));
        $this->post('/admin/settings/saml', ['settings' => ['samlEnabled' => '1', 'samlIdpEntityId' => self::IDP, 'samlIdpSsoUrl' => self::SSO,
            'samlIdpCert' => $this->certPem]])->assertRedirect(route('settings.saml'));
        $stored = app(SettingsService::class)->getSetting('samlIdpCert', null, 'en');
        $this->assertStringNotContainsString('BEGIN CERTIFICATE', $stored, 'stored as the bare base64 body');

        $this->post('/admin/settings/saml', ['settings' => ['samlIdpCert' => 'not a certificate']])->assertSessionHasErrors('settings.samlIdpCert');
        $this->post('/admin/settings/saml', ['settings' => ['samlIdpSsoUrl' => 'http://insecure.example.test']])->assertSessionHasErrors('settings.samlIdpSsoUrl');
    }
}
