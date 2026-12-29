<?php

/**
 * heratio#1474 item 3 / heratio#1531 - single sign-on through OpenID
 * Connect, slice 2 of federated sign-in. Decisions of Dr Johan Pieterse,
 * 29 December 2026: existing active accounts only (matched by email), the
 * local password form stays.
 *
 * The identity provider is faked with Http::fake and an RSA key made in the
 * test: no network.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgSettings\Services\SettingsService;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OidcSignIn1531Test extends TestCase
{
    use DatabaseTransactions;

    private const ISSUER = 'https://idp.example.test/realms/staff';

    private $key;

    private array $tokenClaims = [];

    private ?string $tokenOverride = null;

    private ?string $nonce = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->configure(['oidcEnabled' => '1', 'oidcIssuer' => self::ISSUER, 'oidcClientId' => 'heratio-test',
            'oidcClientSecret' => '', 'oidcScopes' => 'openid email profile', 'oidcEmailClaim' => 'email', 'oidcButtonLabel' => 'Sign in with Staff ID',
            'ldapEnabled' => '0']);
        Cache::flush();
        $this->key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $rsa = openssl_pkey_get_details($this->key)['rsa'];
        $b64 = fn ($v) => rtrim(strtr(base64_encode($v), '+/', '-_'), '=');
        $jwks = ['keys' => [['kty' => 'RSA', 'kid' => 'k1', 'use' => 'sig', 'alg' => 'RS256', 'n' => $b64($rsa['n']), 'e' => $b64($rsa['e'])]]];

        Http::fake(function ($request) use ($jwks) {
            return match (true) {
                str_ends_with($request->url(), '/.well-known/openid-configuration') => Http::response(['issuer' => self::ISSUER,
                    'authorization_endpoint' => self::ISSUER.'/auth', 'token_endpoint' => self::ISSUER.'/token', 'jwks_uri' => self::ISSUER.'/certs']),
                str_ends_with($request->url(), '/certs') => Http::response($jwks),
                str_ends_with($request->url(), '/token') => Http::response(['id_token' => $this->tokenOverride ?? $this->idToken()]),
                default => Http::response('', 404),
            };
        });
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
        DB::table('user')->insert(['id' => $id, 'username' => 'oidc-'.$id, 'email' => $email, 'salt' => 'oidc-salt', 'password_hash' => password_hash(sha1('oidc-salt'.'local-pass'), PASSWORD_DEFAULT), 'active' => $active]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 99]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /** The ID token the fake provider issues, for the nonce of the current sign-in. */
    private function idToken(): string
    {
        $claims = array_merge(['iss' => self::ISSUER, 'aud' => 'heratio-test', 'sub' => 'staff-1', 'iat' => time(), 'exp' => time() + 300,
            'nonce' => $this->nonce, 'email' => 'naledi@example.test', 'email_verified' => true], $this->tokenClaims);

        return JWT::encode($claims, $this->key, 'RS256', 'k1');
    }

    /** Start a sign-in and return the state the provider would send back. */
    private function start(): string
    {
        $res = $this->get('/oidc/redirect?next=/admin');
        $res->assertRedirect();
        parse_str((string) parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->nonce = $q['nonce'];

        return $q['state'];
    }

    public function test_redirect_uses_pkce_state_and_nonce(): void
    {
        $res = $this->get('/oidc/redirect');

        $location = (string) $res->headers->get('Location');
        $this->assertStringStartsWith(self::ISSUER.'/auth?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $q);
        $this->assertSame('code', $q['response_type']);
        $this->assertSame('S256', $q['code_challenge_method']);
        $this->assertSame(url('/oidc/callback'), $q['redirect_uri']);
        $pending = session('oidc');
        $this->assertSame($pending['state'], $q['state']);
        $this->assertSame($pending['nonce'], $q['nonce']);
        $this->assertSame(rtrim(strtr(base64_encode(hash('sha256', $pending['verifier'], true)), '+/', '-_'), '='), $q['code_challenge']);
    }

    public function test_callback_signs_in_the_account_with_the_same_email(): void
    {
        $u = $this->user('Naledi@Example.test');
        $state = $this->start();

        $this->get('/oidc/callback?code=abc&state='.$state)->assertRedirect('/admin');

        $this->assertSame($u->id, Auth::id());
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/token') && $r['code_verifier'] !== null && $r['code'] === 'abc');
    }

    public function test_wrong_state_and_replayed_callback_are_refused(): void
    {
        $this->user('naledi@example.test');
        $state = $this->start();

        $this->get('/oidc/callback?code=abc&state=forged')->assertRedirect(route('login'));
        $this->assertNull(Auth::id());
        // The pending sign-in was used up by the forged attempt.
        $this->get('/oidc/callback?code=abc&state='.$state)->assertRedirect(route('login'));
        $this->assertNull(Auth::id());
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badTokens')]
    public function test_a_token_that_fails_a_check_is_refused(array $claims, string $reason): void
    {
        $this->user('naledi@example.test');
        $this->tokenClaims = $claims;
        $state = $this->start();
        \Illuminate\Support\Facades\Log::spy();

        $this->get('/oidc/callback?code=abc&state='.$state)->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertNull(Auth::id());
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->withArgs(fn ($m) => str_contains($m, $reason))->once();
    }

    public static function badTokens(): array
    {
        return [
            'other issuer' => [['iss' => 'https://evil.example.test'], 'another issuer'],
            'other client' => [['aud' => 'someone-else'], 'another client'],
            'wrong nonce' => [['nonce' => 'replayed'], 'nonce does not match'],
            'expired' => [['exp' => time() - 3600, 'iat' => time() - 7200], 'signature or time check'],
            'email not verified' => [['email_verified' => false], 'not verified'],
            'no account' => [['email' => 'stranger@example.test'], 'no active account'],
        ];
    }

    public function test_a_token_signed_with_another_key_is_refused(): void
    {
        $this->user('naledi@example.test');
        $state = $this->start();
        $other = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->tokenOverride = JWT::encode(['iss' => self::ISSUER, 'aud' => 'heratio-test', 'exp' => time() + 300,
            'nonce' => $this->nonce, 'email' => 'naledi@example.test'], $other, 'RS256', 'k1');

        \Illuminate\Support\Facades\Log::spy();

        $this->get('/oidc/callback?code=abc&state='.$state)->assertRedirect(route('login'));

        $this->assertNull(Auth::id());
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->withArgs(fn ($m) => str_contains($m, 'signature or time check'))->once();
    }

    public function test_group_mapping_reads_the_groups_claim(): void
    {
        $u = $this->user('naledi@example.test');
        $this->configure(['oidcGroupMapEnabled' => '1', 'oidcGroupAttribute' => '', 'oidcGroupMap' => "Archive-Staff = editor
Library = contributor"]);
        $this->tokenClaims = ['groups' => ['archive-staff']];
        $state = $this->start();

        $this->get('/oidc/callback?code=abc&state='.$state)->assertRedirect('/admin');

        $groups = DB::table('acl_user_group')->where('user_id', $u->id)->pluck('group_id')->map(fn ($g) => (int) $g)->all();
        $this->assertContains(101, $groups);
        $this->assertNotContains(102, $groups);
    }

    public function test_inactive_account_is_refused(): void
    {
        $this->user('naledi@example.test', active: 0);
        $state = $this->start();

        $this->get('/oidc/callback?code=abc&state='.$state);

        $this->assertNull(Auth::id());
    }

    public function test_login_page_shows_the_button_and_keeps_the_password_form(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in with Staff ID')->assertSee('name="password"', false)->assertSee('type="email"', false);

        $this->configure(['oidcEnabled' => '0']);
        $this->get('/login')->assertDontSee('Sign in with Staff ID');
        $this->get('/oidc/redirect')->assertNotFound();
        $this->get('/oidc/callback?code=x&state=y')->assertNotFound();
    }

    public function test_login_field_takes_a_username_when_ldap_is_on(): void
    {
        $this->configure(['ldapEnabled' => '1', 'ldapHost' => 'ldap.example.test', 'ldapBaseDn' => 'dc=example,dc=test']);

        $this->get('/login')->assertSee('type="text" class="form-control" id="email"', false)->assertSee('Email or username');
    }

    public function test_settings_page_keeps_the_client_secret_write_only(): void
    {
        $admin = $this->user('admin-oidc@example.test');
        DB::table('acl_user_group')->where('user_id', $admin->id)->update(['group_id' => 100]);
        Cache::forget("acl_groups_{$admin->id}");
        $this->actingAs($admin);

        $this->post('/admin/settings/oidc', ['settings' => ['oidcEnabled' => '1', 'oidcIssuer' => self::ISSUER.'/', 'oidcClientId' => 'heratio-test',
            'oidcClientSecret' => 'top-secret-value']])->assertRedirect(route('settings.oidc'));
        $this->post('/admin/settings/oidc', ['settings' => ['oidcEnabled' => '1', 'oidcIssuer' => self::ISSUER, 'oidcClientId' => 'heratio-test',
            'oidcClientSecret' => '']])->assertRedirect(route('settings.oidc'));

        $svc = app(SettingsService::class);
        $this->assertSame('top-secret-value', $svc->getSetting('oidcClientSecret', null, 'en'), 'a blank keeps the stored secret');
        $this->assertNotSame('top-secret-value', DB::table('setting as s')->join('setting_i18n as i', 'i.id', '=', 's.id')
            ->where('s.name', 'oidcClientSecret')->value('i.value'), 'stored encrypted');
        $this->assertSame(self::ISSUER, $svc->getSetting('oidcIssuer', null, 'en'));
        $this->get('/admin/settings/oidc')->assertOk()->assertDontSee('top-secret-value')->assertSee(url('/oidc/callback'))->assertSee('Stored - leave blank to keep it');

        $this->post('/admin/settings/oidc', ['settings' => ['oidcIssuer' => 'http://insecure.example.test']])->assertSessionHasErrors('settings.oidcIssuer');
    }
}
