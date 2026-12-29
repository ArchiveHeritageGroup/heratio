<?php

/**
 * heratio#1531 - group mapping for federated sign-in, the last part of
 * heratio#1474 item 3. Decision of Dr Johan Pieterse, 29 December 2026:
 * off by default, per provider; the local administrator login stays.
 *
 * Exercised through LDAP sign-in with the in-memory directory from
 * LdapSignIn1474Test; the OIDC and SAML hooks have a test each in their own
 * files.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgSettings\Services\SettingsService;
use App\Auth\GroupMapper;
use App\Auth\Ldap\LdapClient;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

require_once __DIR__.'/LdapSignIn1474Test.php';

class GroupMapping1531Test extends TestCase
{
    use DatabaseTransactions;

    private const DN = 'uid=lerato,ou=people,dc=example,dc=test';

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
            'ldapGroupMapEnabled' => '1', 'ldapGroupAttribute' => '',
            'ldapGroupMap' => "# archive staff\ncn=Archivists,ou=Groups,dc=example,dc=test = editor\nLibrary = contributor\nLIBRARY = contributor",
        ]);
        DB::table('login_attempt')->where('identifier', 'like', 'lerato%')->delete();
    }

    private function configure(array $settings): void
    {
        $svc = app(SettingsService::class);
        foreach ($settings as $k => $v) {
            $svc->saveSetting($k, null, $v, 'en');
        }
    }

    private function user(array $groups): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'lerato-'.$id, 'email' => 'lerato@example.test', 'salt' => 's', 'password_hash' => password_hash(sha1('s'.'local-pass'), PASSWORD_DEFAULT), 'active' => 1]);
        foreach ($groups as $g) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function groupsOf(User $u): array
    {
        return DB::table('acl_user_group')->where('user_id', $u->id)->orderBy('group_id')->pluck('group_id')->map(fn ($g) => (int) $g)->all();
    }

    private function signIn(array $memberOf): void
    {
        $this->dir->entries[self::DN] = ['password' => 'dir-pass', 'mail' => ['lerato@example.test'], 'memberof' => $memberOf];
        $this->post('/login', ['email' => 'lerato', 'password' => 'dir-pass'])->assertRedirect();
        Auth::logout();
    }

    public function test_mapped_groups_are_added_and_removed_and_others_left_alone(): void
    {
        // 103 (translator) is not in the map: it must survive every sign-in.
        $u = $this->user([99, 103]);

        $this->signIn(['cn=Archivists,ou=Groups,dc=example,dc=test', 'cn=Library,ou=Groups,dc=example,dc=test']);
        $this->assertSame([99, 101, 102, 103], $this->groupsOf($u), 'full DN and first value both match; a repeated line adds nothing twice');

        $this->signIn(['cn=Library,ou=Groups,dc=example,dc=test']);
        $this->assertSame([99, 102, 103], $this->groupsOf($u), 'editor removed once the directory drops Archivists');

        $this->signIn([]);
        $this->assertSame([99, 103], $this->groupsOf($u));
    }

    public function test_administrator_is_never_touched_and_mapping_off_changes_nothing(): void
    {
        $u = $this->user([99, 100]);
        $this->signIn([]);
        $this->assertSame([99, 100], $this->groupsOf($u), 'administrator stays though the directory lists nothing');

        $this->configure(['ldapGroupMapEnabled' => '0']);
        $v = $this->user([99]);
        $this->dir->entries[self::DN] = ['password' => 'dir-pass', 'mail' => ['lerato@example.test'], 'memberof' => ['cn=Archivists,ou=Groups,dc=example,dc=test']];
        DB::table('user')->where('id', $u->id)->update(['email' => 'other@example.test']);
        $this->post('/login', ['email' => 'lerato', 'password' => 'dir-pass'])->assertRedirect();
        $this->assertSame([99], $this->groupsOf($v), 'off by default: no change');
    }

    public function test_the_map_refuses_protected_unknown_and_malformed_lines(): void
    {
        $errors = GroupMapper::parse("staff = administrator\nstaff = 100\nstaff = authenticated\nstaff = no-such-group\njust text\n= editor\nok = Editor\n# note")['errors'];

        $this->assertCount(6, $errors);
        $this->assertSame(['ok' => [101]], GroupMapper::parse('OK = Editor')['map']);
    }

    public function test_settings_pages_save_the_block_and_reject_a_bad_map(): void
    {
        $admin = $this->user([99, 100]);
        DB::table('user')->where('id', $admin->id)->update(['email' => 'admin-gm@example.test']);
        $this->actingAs($admin);

        foreach (['ldap', 'oidc', 'saml'] as $p) {
            $this->get("/admin/settings/{$p}")->assertOk()->assertSee('Group mapping')->assertSee("settings[{$p}GroupMap]", false);
            $this->post("/admin/settings/{$p}", ['settings' => ["{$p}GroupMapEnabled" => '1', "{$p}GroupAttribute" => 'groups', "{$p}GroupMap" => 'staff = editor']])
                ->assertSessionHasNoErrors()->assertRedirect(route("settings.{$p}"));
            $this->assertSame('staff = editor', app(SettingsService::class)->getSetting("{$p}GroupMap", null, 'en'));
            $this->assertSame('1', app(SettingsService::class)->getSetting("{$p}GroupMapEnabled", null, 'en'));
            $this->post("/admin/settings/{$p}", ['settings' => ["{$p}GroupMap" => 'staff = administrator']])->assertSessionHasErrors("settings.{$p}GroupMap");
        }
    }
}
