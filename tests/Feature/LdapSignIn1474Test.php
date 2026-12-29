<?php

/**
 * heratio#1474 item 3 / heratio#1531 - LDAP sign-in, slice 1 of federated
 * sign-in. Decisions of Dr Johan Pieterse, 29 December 2026: existing active
 * accounts only (matched by email), local passwords keep working.
 *
 * The directory is a fake LdapClient: no network.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\SecretCrypto;
use AhgSettings\Services\SettingsService;
use App\Auth\Ldap\LdapAuthenticator;
use App\Auth\Ldap\LdapClient;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LdapSignIn1474Test extends TestCase
{
    use DatabaseTransactions;

    private FakeLdapClient $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $this->dir = new FakeLdapClient;
        $this->app->instance(LdapClient::class, $this->dir);
        $this->configure([
            'ldapEnabled' => '1', 'ldapHost' => 'ldap.example.test', 'ldapPort' => '389', 'ldapEncryption' => 'starttls',
            'ldapBaseDn' => 'ou=people,dc=example,dc=test', 'ldapBindAttribute' => 'uid', 'ldapEmailAttribute' => 'mail',
            'ldapServiceBindDn' => '', 'ldapServiceBindPassword' => '',
        ]);
        DB::table('login_attempt')->where('identifier', 'like', 'ldap-%')->delete();
    }

    private function configure(array $settings): void
    {
        $svc = app(SettingsService::class);
        foreach ($settings as $k => $v) {
            $svc->saveSetting($k, null, $v, 'en');
        }
    }

    private function user(string $email, int $active = 1, int $group = 99): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'ldap-'.$id, 'email' => $email, 'salt' => 'ldap-salt', 'password_hash' => password_hash(sha1('ldap-salt'.'local-pass'), PASSWORD_DEFAULT), 'active' => $active]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_direct_bind_signs_in_the_account_with_the_same_email(): void
    {
        $u = $this->user('Thandi.Ndlovu@example.test');
        $this->dir->entries['uid=tndlovu,ou=people,dc=example,dc=test'] = ['password' => 'dir-pass', 'mail' => ['thandi.ndlovu@example.test']];

        $this->post('/login', ['email' => 'tndlovu', 'password' => 'dir-pass'])->assertRedirect();

        $this->assertSame($u->id, Auth::id());
        $this->assertSame([['starttls', 'ldap.example.test', 389]], $this->dir->connects);
    }

    public function test_wrong_directory_password_does_not_sign_in(): void
    {
        $this->user('thandi@example.test');
        $this->dir->entries['uid=thandi,ou=people,dc=example,dc=test'] = ['password' => 'dir-pass', 'mail' => ['thandi@example.test']];

        $this->post('/login', ['email' => 'thandi', 'password' => 'wrong'])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_no_account_is_created_and_inactive_accounts_stay_out(): void
    {
        $this->dir->entries['uid=nobody,ou=people,dc=example,dc=test'] = ['password' => 'p', 'mail' => ['nobody@example.test']];
        $before = DB::table('user')->count();
        $this->post('/login', ['email' => 'nobody', 'password' => 'p']);
        $this->assertGuest();
        $this->assertSame($before, DB::table('user')->count());

        $this->user('sleeper@example.test', 0);
        $this->dir->entries['uid=sleeper,ou=people,dc=example,dc=test'] = ['password' => 'p', 'mail' => ['sleeper@example.test']];
        $this->post('/login', ['email' => 'sleeper', 'password' => 'p']);
        $this->assertGuest();
    }

    public function test_an_empty_password_never_reaches_the_directory(): void
    {
        $this->assertNull(app(LdapAuthenticator::class)->attempt('anyone', ''));
        $this->assertSame([], $this->dir->binds);
    }

    public function test_search_then_bind_uses_the_service_account_and_refuses_ambiguous_matches(): void
    {
        $u = $this->user('sipho@example.test');
        $this->configure(['ldapServiceBindDn' => 'cn=svc,dc=example,dc=test', 'ldapServiceBindPassword' => 'svc-pass', 'ldapBindAttribute' => 'sAMAccountName']);
        $this->dir->entries['cn=svc,dc=example,dc=test'] = ['password' => 'svc-pass'];
        $this->dir->entries['cn=Sipho M,ou=staff,dc=example,dc=test'] = ['password' => 'dir-pass', 'mail' => ['sipho@example.test'], 'samaccountname' => ['smabaso']];

        $this->assertSame($u->id, app(LdapAuthenticator::class)->attempt('smabaso', 'dir-pass')?->id);
        $this->assertSame('(sAMAccountName=smabaso)', $this->dir->filters[0]);

        $this->dir->entries['cn=Other,ou=staff,dc=example,dc=test'] = ['password' => 'x', 'mail' => ['o@example.test'], 'samaccountname' => ['smabaso']];
        $this->assertNull(app(LdapAuthenticator::class)->attempt('smabaso', 'dir-pass'));
    }

    public function test_usernames_are_escaped_in_the_dn_and_the_filter(): void
    {
        app(LdapAuthenticator::class)->attempt('a,b=c', 'p');
        $this->assertSame('uid=a\2cb\3dc,ou=people,dc=example,dc=test', $this->dir->binds[0]);

        $this->configure(['ldapServiceBindDn' => 'cn=svc,dc=example,dc=test', 'ldapServiceBindPassword' => 'svc-pass']);
        $this->dir->entries['cn=svc,dc=example,dc=test'] = ['password' => 'svc-pass'];
        app(LdapAuthenticator::class)->attempt('*)(uid=*', 'p');
        $this->assertSame('(uid=\2a\29\28uid=\2a)', end($this->dir->filters));
    }

    public function test_switched_off_never_contacts_the_directory(): void
    {
        $this->configure(['ldapEnabled' => '0']);
        $this->user('t@example.test');
        $this->post('/login', ['email' => 'tndlovu', 'password' => 'dir-pass']);
        $this->assertGuest();
        $this->assertSame([], $this->dir->connects);
    }

    public function test_local_passwords_keep_working_while_the_directory_is_on(): void
    {
        $u = $this->user('admin-local@example.test', 1, 100);
        $this->post('/login', ['email' => 'admin-local@example.test', 'password' => 'local-pass'])->assertRedirect();
        $this->assertSame($u->id, Auth::id());
        $this->assertSame([], $this->dir->connects, 'a good local password never asks the directory');
    }

    public function test_settings_page_stores_the_service_password_encrypted_and_never_shows_it(): void
    {
        $admin = $this->user('settings-admin@example.test', 1, 100);
        \AhgCore\Services\AclService::forgetUser();

        $this->actingAs($admin)->post(route('settings.ldap'), ['settings' => [
            'ldapEnabled' => '1', 'ldapHost' => 'dir.example.test', 'ldapEncryption' => 'bogus',
            'ldapBaseDn' => 'dc=example,dc=test', 'ldapServiceBindPassword' => 'S3CRET-SVC',
        ]])->assertRedirect();

        $raw = DB::table('setting')->join('setting_i18n', 'setting_i18n.id', '=', 'setting.id')
            ->where('setting.name', 'ldapServiceBindPassword')->where('setting_i18n.culture', 'en')->value('setting_i18n.value');
        $this->assertTrue(SecretCrypto::isEncrypted($raw));
        $this->assertSame('starttls', app(SettingsService::class)->getSetting('ldapEncryption', null, 'en'), 'an unknown encryption falls back to StartTLS');

        $this->actingAs($admin)->get(route('settings.ldap'))->assertOk()
            ->assertDontSee('S3CRET-SVC')->assertSee('Stored - leave blank to keep it')->assertSee('name="settings[ldapEnabled]"', false);

        $this->actingAs($admin)->post(route('settings.ldap'), ['settings' => ['ldapHost' => 'dir.example.test', 'ldapBaseDn' => 'dc=example,dc=test', 'ldapServiceBindPassword' => '']]);
        $this->assertSame('S3CRET-SVC', app(SettingsService::class)->getSetting('ldapServiceBindPassword', null, 'en'), 'blank keeps the stored password');
    }
}

/** A directory in memory: entries by DN, each with a password and attributes. */
class FakeLdapClient implements LdapClient
{
    public array $entries = [];

    public array $connects = [];

    public array $binds = [];

    public array $filters = [];

    public function connect(string $host, int $port, string $encryption): bool
    {
        $this->connects[] = [$encryption, $host, $port];

        return true;
    }

    public function bind(string $dn, string $password): bool
    {
        $this->binds[] = $dn;

        return $password !== '' && isset($this->entries[$dn]) && $this->entries[$dn]['password'] === $password;
    }

    public function search(string $baseDn, string $filter, array $attributes): array
    {
        $this->filters[] = $filter;
        if (! preg_match('/^\(([^=]+)=(.*)\)$/', $filter, $m)) {
            return [];
        }
        $attr = strtolower($m[1]);
        $out = [];
        foreach ($this->entries as $dn => $e) {
            if (in_array($m[2], $e[$attr] ?? [], true)) {
                $out[] = ['dn' => $dn] + $e;
            }
        }

        return $out;
    }

    public function read(string $dn, array $attributes): ?array
    {
        return isset($this->entries[$dn]) ? ['dn' => $dn] + $this->entries[$dn] : null;
    }

    public function close(): void {}
}
