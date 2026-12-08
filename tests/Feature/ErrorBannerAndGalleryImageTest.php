<?php

/**
 * 8 Dec 2026, before the NWU demo:
 * - Settings > Email > Error Alert Configuration never saved or loaded its values,
 *   and who sees the red error banner (error_banner_users) could not be set on screen.
 * - The gallery artwork page built image addresses as "/uploads/" + a path that
 *   already starts with "/uploads/", so the image never showed.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use AhgThemeB5\Services\PendingCountsService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ErrorBannerAndGalleryImageTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function admin(string $email): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'eb-'.$id, 'email' => $email, 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    public function test_error_alert_card_saves_and_reloads_including_banner_users(): void
    {
        $this->actingAs($this->admin(uniqid('a', true).'@example.test'));
        $this->post('/admin/ahgSettings/email', ['error_alert' => [
            'error_alert_enabled' => '0', 'error_alert_throttle_ttl' => '600', 'error_alert_daily_cap' => '20',
            'error_alert_env_gate' => '1', 'error_banner_users' => ' Boss@Example.test ; second@example.test, boss@example.test',
        ]])->assertRedirect();

        $get = fn ($k) => DB::table('ahg_settings')->where('setting_key', $k)->value('setting_value');
        $this->assertSame('boss@example.test,second@example.test', $get('error_banner_users'));
        $this->assertSame('600', $get('error_alert_throttle_ttl'));
        $this->assertSame('20', $get('error_alert_daily_cap'));
        $this->assertSame('0', $get('error_alert_enabled'));

        $page = $this->get('/admin/ahgSettings/email');
        $page->assertOk()->assertSee('Show the error banner to')->assertSee('boss@example.test,second@example.test', false)->assertSee('value="600"', false);
    }

    public function test_an_invalid_banner_address_is_refused(): void
    {
        $this->actingAs($this->admin(uniqid('a', true).'@example.test'));
        $this->post('/admin/ahgSettings/email', ['error_alert' => ['error_banner_users' => 'not-an-email']])
            ->assertSessionHasErrors('error_alert.error_banner_users');
    }

    public function test_only_listed_administrators_see_the_banner(): void
    {
        $listed = $this->admin('listed-'.uniqid().'@example.test');
        $other = $this->admin('other-'.uniqid().'@example.test');
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'error_banner_users'], ['setting_value' => strtolower($listed->email), 'setting_group' => 'notifications']);
        AhgSettingsService::clearCache();

        $svc = app(PendingCountsService::class);
        $this->assertTrue($svc->forUser($listed, true)['seesErrorBanner']);
        $this->assertFalse(app(PendingCountsService::class)->forUser($other, true)['seesErrorBanner']);

        DB::table('ahg_settings')->where('setting_key', 'error_banner_users')->update(['setting_value' => '']);
        AhgSettingsService::clearCache();
        app()->forgetInstance(PendingCountsService::class);   // the service memoises per request
        $this->assertTrue(app(PendingCountsService::class)->forUser($other, true)['seesErrorBanner'], 'empty = every administrator');
    }

    public function test_gallery_artwork_page_shows_its_image_with_a_correct_address(): void
    {
        $admin = $this->admin(uniqid('g', true).'@example.test');
        $this->actingAs($admin);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'IMG-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'ZZ image test']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zz-img-'.$id]);
        DB::table('display_object_config')->insert(['object_id' => $id, 'object_type' => 'gallery']);
        $master = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert(['id' => $master, 'object_id' => $id, 'usage_id' => 140, 'name' => 'master_zz.png', 'path' => '/uploads/r/'.$id.'/', 'mime_type' => 'image/png', 'media_type_id' => 136]);
        $ref = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert(['id' => $ref, 'parent_id' => $master, 'usage_id' => 141, 'name' => 'reference_zz.jpg', 'path' => '/uploads/r/'.$id.'/', 'mime_type' => 'image/jpeg', 'media_type_id' => 136]);

        $html = $this->get('/gallery/zz-img-'.$id)->assertOk()->getContent();
        $this->assertStringNotContainsString('/uploads//uploads/', $html, 'no doubled /uploads/ prefix');
        $this->assertStringContainsString('/uploads/r/'.$id.'/', $html, 'the image address is on the page');
        $this->assertStringContainsString('Deep Zoom', $html, 'the shared viewer is used');
    }
}
