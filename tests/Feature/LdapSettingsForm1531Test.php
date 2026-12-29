<?php
namespace Tests\Feature;

/**
 * LdapSettingsForm1531Test - the LDAP settings form saves and reads back its
 * fields; a blank service password keeps the stored one, which is never sent
 * to the form (heratio#1531).
 */
use AhgSettings\Services\LdapSettings;
use AhgSettings\Services\SettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
class LdapSettingsForm1531Test extends TestCase
{
    use DatabaseTransactions;
    public function test_save_and_read(): void
    {
        $l = new LdapSettings(app(SettingsService::class));
        $l->save(['ldapHost' => 'ldap.test', 'ldapEncryption' => 'bogus', 'ldapServiceBindPassword' => 's3cret'], true);
        $l->save(['ldapHost' => 'ldap.test', 'ldapEncryption' => 'ldaps', 'ldapServiceBindPassword' => ''], true);
        $f = $l->forForm();
        $this->assertSame('ldap.test', $f['ldapHost']);
        $this->assertSame('ldaps', $f['ldapEncryption']);
        $this->assertSame('1', $f['ldapEnabled']);
        $this->assertSame('389', $f['ldapPort']);
        $this->assertTrue($f['ldapServiceBindPasswordSet']);
        $this->assertArrayNotHasKey('ldapServiceBindPassword', $f);
        $this->assertSame('s3cret', app(SettingsService::class)->getSetting('ldapServiceBindPassword', null, 'en'));
    }
}
