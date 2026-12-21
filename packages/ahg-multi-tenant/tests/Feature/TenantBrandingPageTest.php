<?php

namespace AhgMultiTenant\Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Support\ColourContrast;
use AhgMultiTenant\Services\TenantBranding;
use AhgMultiTenant\Services\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class TenantBrandingPageTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private function tenant(): int
    {
        return (int) DB::table('ahg_tenant')->insertGetId(['code' => 'tb'.random_int(1000, 999999), 'name' => 'Branding Test', 'is_default' => 0, 'status' => 'active', 'is_active' => 1, 'settings' => json_encode(['keep' => 'me']), 'created_at' => now(), 'updated_at' => now()]);
    }

    private function switch(string $key, string $value): void
    {
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value]);
        AhgSettingsService::clearCache();
    }

    public function test_branding_is_saved_and_shown_only_to_that_tenant(): void
    {
        $this->signInAsAdmin();
        [$tenant, $other] = [$this->tenant(), $this->tenant()];
        $url = route('tenant.branding', $tenant);
        $form = $this->formFromHtml($this->get($url)->assertOk()->getContent(), '/branding', asRendered: true);

        $this->post($form['action'], ['logo_url' => '/images/qa-logo.png', 'primary_color' => '#123456', 'header_bg_color' => '#ffff00'] + $form['fields'])
            ->assertSessionHasNoErrors()->assertRedirect($url);
        $this->assertSame('me', json_decode(DB::table('ahg_tenant')->where('id', $tenant)->value('settings'), true)['keep']);
        $this->assertSame('#123456', $this->formFromHtml($this->get($url)->getContent(), '/branding', asRendered: true)['fields']['primary_color']);

        $page = function (int $id, string $url) {
            app(TenantContext::class)->forget();

            return $this->withSession(['current_tenant_id' => $id])->get($url)->assertOk()->getContent();
        };
        $plain = route('tenant.superUsers');
        $this->switch('tenant_allow_branding', 'true');
        $this->switch('tenant_enabled', 'false');
        $this->assertStringNotContainsString('--ahg-primary:#123456', $page($tenant, $plain));

        $this->switch('tenant_enabled', 'true');
        $html = $page($tenant, $plain);
        $this->assertStringContainsString('--ahg-primary:#123456', $html);
        $this->assertStringContainsString('src="/images/qa-logo.png"', $html);
        $this->assertStringNotContainsString('--ahg-primary:#123456', $page($other, $plain));

        $this->switch('tenant_allow_branding', 'false');
        $this->assertStringNotContainsString('--ahg-primary:#123456', $page($tenant, $plain));
    }

    public function test_unsafe_values_are_refused_and_never_printed(): void
    {
        $this->signInAsAdmin();
        $tenant = $this->tenant();
        foreach (['javascript:alert(1)', 'data:text/html,x', '//evil.example/x.png', 'http://x.example/a.png', '/a" onerror="x', "https://x.example/a.png\n<script>"] as $bad) {
            $this->post(route('tenant.branding', $tenant), ['logo_url' => $bad])->assertSessionHasErrors('logo_url');
        }
        foreach (['red', '#12345', '#123456;}body{display:none', '</style><script>'] as $bad) {
            $this->post(route('tenant.branding', $tenant), ['primary_color' => $bad])->assertSessionHasErrors('primary_color');
        }
        // Written straight into the table, past the form.
        $this->assertSame([], TenantBranding::clean(['primary_color' => '</style><script>', 'logo_url' => 'javascript:x', 'custom_css' => 'x', 'link_color' => ['a']]));
    }

    public function test_text_stays_readable_on_the_chosen_colours(): void
    {
        foreach (['#ffff00', '#767676', '#123456', '#777777'] as $colour) {
            $css = TenantBranding::css(['header_bg_color' => $colour, 'header_text_color' => '#888888', 'primary_color' => $colour, 'button_color' => $colour, 'link_color' => $colour]);
            preg_match_all('/(--[\w-]+):(#\w+)/', $css, $m);
            $v = array_combine($m[1], $m[2]);
            $this->assertSame($colour, $v['--ahg-header-bg'], 'the chosen colour itself is kept');
            foreach (['header-bg' => 'header-text', 'card-header-bg' => 'card-header-text', 'footer-bg' => 'footer-text', 'btn-bg' => 'btn-text'] as $bg => $text) {
                $this->assertGreaterThanOrEqual(4.5, ColourContrast::ratio($v['--ahg-'.$bg], $v['--ahg-'.$text]), $colour.' '.$text);
            }
            $this->assertGreaterThanOrEqual(4.5, ColourContrast::ratio($v['--ahg-link-color'], '#ffffff'));
            $this->assertGreaterThanOrEqual(4.5, ColourContrast::ratio($v['--ahg-list-active-bg'], '#ffffff'));
            $this->assertGreaterThanOrEqual(4.5, ColourContrast::ratio($v['--ahg-primary'], '#ffffff'));
        }
    }

    public function test_the_header_takes_the_header_colour_or_the_main_colour(): void
    {
        $this->assertStringContainsString('--ahg-header-bg:#112233', TenantBranding::css(['primary_color' => '#112233']));
        $css = TenantBranding::css(['primary_color' => '#112233', 'header_bg_color' => '#445566']);
        $this->assertStringContainsString('--ahg-header-bg:#445566', $css);
        $this->assertStringContainsString('#top-bar.navbar{background:var(--ahg-header-bg) !important', $css);
        $this->assertStringNotContainsString('#top-bar', TenantBranding::css(['link_color' => '#112233']));
    }

    public function test_only_an_administrator_may_open_it(): void
    {
        $user = $this->signInAsAdmin();
        DB::table('acl_user_group')->where('user_id', $user->id)->update(['group_id' => 99]);
        AclService::forgetUser();
        $this->actingAs(User::findOrFail($user->id));
        $tenant = $this->tenant();
        $this->assertContains($this->get(route('tenant.branding', $tenant))->getStatusCode(), [302, 403]);
        $this->assertContains($this->post(route('tenant.branding', $tenant), ['primary_color' => '#123456'])->getStatusCode(), [302, 403]);
        $this->assertSame([], app(TenantBranding::class)->get($tenant));
    }
}
