<?php

namespace Tests\Feature;

use Database\Factories\InformationObjectFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

/**
 * QA tick list 14 (ahg-heritage-manage), admin side: the screens that were
 * stubs passing an empty collection, and whose forms posted to GET-only
 * routes. Each test saves through the real form route and reads the row back.
 */
class HeritagePortalAdminTest extends TestCase
{
    use DatabaseTransactions;
    use MintsApiAdmin;

    private function admin()
    {
        // AhgCore's User: the theme menus call isEditor() on the signed-in user.
        $u = \AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id);
        $this->actingAs($u);

        return $u;
    }

    private function record(string $title = 'QA heritage record'): object
    {
        $io = InformationObjectFactory::new()->withI18n(['title' => $title])->create();
        $slug = 'qa-heritage-'.uniqid();
        DB::table('slug')->updateOrInsert(['object_id' => $io->id], ['slug' => $slug]);
        $io->slug = $slug;

        return $io;
    }

    public function test_admin_screens_render(): void
    {
        $this->admin();
        foreach ([
            '/heritage/admin/access-requests', '/heritage/admin/embargoes', '/heritage/admin/featured-collections',
            '/heritage/admin/features', '/heritage/admin/hero-slides', '/heritage/admin/popia', '/heritage/admin/users',
            '/heritage/analytics/alerts', '/heritage/custodian/batch', '/heritage/custodian/history', '/heritage/admin/config',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_featured_collection_add_toggle_remove(): void
    {
        $this->admin();
        $io = $this->record('QA featured fonds');
        $this->get('/heritage/admin/featured-collections')->assertOk()->assertSee('QA featured fonds');

        $this->post('/heritage/admin/featured-collections', [
            'featured_action' => 'add', 'source_type' => 'archival', 'source_id' => $io->id,
            'title' => 'QA override', 'description' => 'QA desc', 'display_order' => 7,
        ])->assertRedirect('/heritage/admin/featured-collections');
        $row = DB::table('heritage_featured_collection')->where('source_type', 'archival')->where('source_id', $io->id)->first();
        $this->assertSame('QA override', $row->title);
        $this->assertSame('QA desc', $row->description);
        $this->assertSame(7, (int) $row->display_order);
        $this->get('/heritage/admin/featured-collections')->assertSee('QA override');

        // duplicate refused
        $this->post('/heritage/admin/featured-collections', ['featured_action' => 'add', 'source_type' => 'archival', 'source_id' => $io->id]);
        $this->assertSame(1, DB::table('heritage_featured_collection')->where('source_id', $io->id)->count());

        $this->post('/heritage/admin/featured-collections', ['featured_action' => 'toggle', 'featured_id' => $row->id])->assertRedirect();
        $this->assertSame(0, (int) DB::table('heritage_featured_collection')->where('id', $row->id)->value('is_enabled'));
        $this->post('/heritage/admin/featured-collections', ['featured_action' => 'remove', 'featured_id' => $row->id])->assertRedirect();
        $this->assertFalse(DB::table('heritage_featured_collection')->where('id', $row->id)->exists());
    }

    public function test_feature_toggle_flips(): void
    {
        $this->admin();
        $f = DB::table('heritage_feature_toggle')->whereNull('institution_id')->first();
        $this->assertNotNull($f, 'seeded feature toggles expected');
        $this->get('/heritage/admin/features')->assertSee($f->feature_code);
        $this->post('/heritage/admin/features', ['feature_code' => $f->feature_code, 'toggle_action' => 'toggle'])->assertRedirect();
        $this->assertSame(1 - (int) $f->is_enabled, (int) DB::table('heritage_feature_toggle')->where('id', $f->id)->value('is_enabled'));
    }

    public function test_hero_slide_create_read_update_clear_toggle_delete(): void
    {
        $this->admin();
        config(['heratio.uploads_path' => sys_get_temp_dir().'/qa-hero-'.uniqid()]);
        $file = UploadedFile::fake()->image('qa.png', 20, 20);
        $this->post('/heritage/admin/hero-slides', [
            'slide_action' => 'create', 'hero_image' => $file, 'title' => 'QA slide', 'subtitle' => 'QA sub',
            'image_alt' => 'QA alt', 'description' => 'QA description', 'overlay_type' => 'solid', 'overlay_color' => '#112233',
            'overlay_opacity' => '0.3', 'text_position' => 'center', 'display_duration' => 9, 'display_order' => 5,
            'cta_text' => 'Go', 'cta_url' => '/heritage', 'cta_style' => 'light', 'source_collection' => 'QA src',
            'photographer_credit' => 'QA credit', 'ken_burns' => 1, 'is_enabled' => 1, 'start_date' => '2026-01-01', 'end_date' => '2026-12-31',
        ])->assertRedirect('/heritage/admin/hero-slides')->assertSessionHasNoErrors();
        $s = DB::table('heritage_hero_slide')->where('title', 'QA slide')->first();
        $this->assertNotNull($s);
        $this->assertStringStartsWith('/uploads/heritage/hero/hero_', $s->image_path);
        foreach (['subtitle' => 'QA sub', 'image_alt' => 'QA alt', 'overlay_type' => 'solid', 'overlay_color' => '#112233', 'text_position' => 'center',
            'cta_text' => 'Go', 'cta_url' => '/heritage', 'cta_style' => 'light', 'source_collection' => 'QA src', 'photographer_credit' => 'QA credit',
            'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'description' => 'QA description'] as $k => $v) {
            $this->assertSame($v, (string) $s->$k, $k);
        }
        $this->assertSame([9, 5, 1, 1], [(int) $s->display_duration, (int) $s->display_order, (int) $s->ken_burns, (int) $s->is_enabled]);
        $this->get('/heritage/admin/hero-slides')->assertSee('QA slide');
        $this->get('/heritage/admin/hero-slides?edit='.$s->id)->assertSee('value="QA sub"', false)->assertSee('value="QA credit"', false);

        // update: change title, clear subtitle, untick ken burns; image kept
        $this->post('/heritage/admin/hero-slides', [
            'slide_action' => 'update', 'slide_id' => $s->id, 'title' => 'QA slide 2', 'subtitle' => '', 'image_alt' => 'QA alt',
            'overlay_type' => 'solid', 'text_position' => 'center', 'cta_style' => 'light', 'photographer_credit' => 'QA credit', 'is_enabled' => 1,
        ])->assertSessionHasNoErrors();
        $u = DB::table('heritage_hero_slide')->find($s->id);
        $this->assertSame('QA slide 2', $u->title);
        $this->assertNull($u->subtitle);
        $this->assertSame('QA credit', $u->photographer_credit);
        $this->assertSame(0, (int) $u->ken_burns);
        $this->assertSame($s->image_path, $u->image_path);

        $this->post('/heritage/admin/hero-slides', ['slide_action' => 'toggle', 'slide_id' => $s->id]);
        $this->assertSame(0, (int) DB::table('heritage_hero_slide')->where('id', $s->id)->value('is_enabled'));
        $this->post('/heritage/admin/hero-slides', ['slide_action' => 'delete', 'slide_id' => $s->id]);
        $this->assertFalse(DB::table('heritage_hero_slide')->where('id', $s->id)->exists());

        // a value not in the Dropdown Manager list is refused
        $this->post('/heritage/admin/hero-slides', ['slide_action' => 'create', 'image_url' => 'https://example.test/a.jpg', 'cta_style' => 'bogus'])
            ->assertSessionHasErrors('cta_style');
    }

    public function test_popia_filters_and_resolve(): void
    {
        $this->admin();
        $io = $this->record('QA popia record');
        $a = DB::table('heritage_popia_flag')->insertGetId(['object_id' => $io->id, 'flag_type' => 'health', 'severity' => 'critical', 'description' => 'QA crit', 'is_resolved' => 0, 'created_at' => now()]);
        DB::table('heritage_popia_flag')->insert(['object_id' => $io->id, 'flag_type' => 'children', 'severity' => 'low', 'description' => 'QA low', 'is_resolved' => 0, 'created_at' => now()]);

        $this->get('/heritage/admin/popia')->assertSee('QA crit')->assertSee('QA low');
        $this->get('/heritage/admin/popia?severity=critical')->assertSee('QA crit')->assertDontSee('QA low');
        $this->get('/heritage/admin/popia?flag_type=children')->assertSee('QA low')->assertDontSee('QA crit');
        $this->get('/heritage/admin/popia?severity=critical&flag_type=children')->assertDontSee('QA low')->assertDontSee('QA crit');

        $this->post('/heritage/admin/popia', ['form_action' => 'resolve', 'flag_id' => $a, 'resolution_notes' => 'QA redacted'])->assertRedirect('/heritage/admin/popia');
        $f = DB::table('heritage_popia_flag')->find($a);
        $this->assertSame(1, (int) $f->is_resolved);
        $this->assertSame('QA redacted', $f->resolution_notes);
        $this->get('/heritage/admin/popia')->assertDontSee('QA crit');
    }

    public function test_users_search_filter_and_assign_trust(): void
    {
        $admin = $this->admin();
        $level = DB::table('heritage_trust_level')->where('code', 'trusted')->first();
        $this->get('/heritage/admin/users')->assertOk()->assertSee($level->name);
        $name = DB::table('user')->where('id', $admin->id)->value('username');
        $this->get('/heritage/admin/users?search='.$name)->assertSee($name);

        $this->post('/heritage/admin/users', ['user_id' => $admin->id, 'trust_level_id' => $level->id, 'expires_at' => '2027-01-01', 'notes' => 'QA trust'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $t = DB::table('heritage_user_trust')->where('user_id', $admin->id)->first();
        $this->assertSame($level->id, (int) $t->trust_level_id);
        $this->assertSame('QA trust', $t->notes);
        $this->get('/heritage/admin/users?trust_level=trusted&search='.$name)->assertSee($name);
        $this->get('/heritage/admin/users?trust_level=custodian&search='.$name)->assertDontSee('<strong>'.$name.'</strong>', false);
    }

    public function test_access_request_purposes_submit_approve_deny(): void
    {
        $admin = $this->admin();
        $io = $this->record('QA access record');
        $purpose = DB::table('heritage_purpose')->where('requires_approval', 1)->where('is_enabled', 1)->first();
        $this->assertNotNull($purpose);

        // was an empty list: purposes are read from heritage_purpose
        $this->get('/heritage/access/request/'.$io->slug)->assertOk()->assertSee($purpose->name);
        $this->get('/heritage/request-access/'.$io->id)->assertRedirect('/heritage/access/request/'.$io->slug);

        $this->post('/heritage/access/request/'.$io->slug, [
            'purpose_id' => $purpose->id, 'justification' => 'QA because', 'research_description' => 'QA project', 'institution_affiliation' => 'QA Uni',
        ])->assertRedirect('/heritage/my/access-requests');
        $r = DB::table('heritage_access_request')->where('object_id', $io->id)->first();
        $this->assertSame(['pending', 'QA because', 'QA project', 'QA Uni'], [$r->status, $r->justification, $r->research_description, $r->institution_affiliation]);
        $this->get('/heritage/my/access-requests')->assertSee('QA access record');
        $this->get('/heritage/admin/access-requests')->assertSee('QA access record')->assertSee('QA because');

        $this->post('/heritage/admin/access-requests', ['request_id' => $r->id, 'decision' => 'approve', 'valid_until' => '2027-03-01', 'notes' => 'ok'])->assertRedirect();
        $r2 = DB::table('heritage_access_request')->find($r->id);
        $this->assertSame('approved', $r2->status);
        $this->assertSame('2027-03-01', (string) $r2->valid_until);
        $this->assertSame($admin->id, (int) $r2->decision_by);

        $id = DB::table('heritage_access_request')->insertGetId(['user_id' => $admin->id, 'object_id' => $io->id, 'justification' => 'x', 'status' => 'pending', 'created_at' => now()]);
        $this->post('/heritage/admin/access-requests', ['request_id' => $id, 'decision' => 'deny'])->assertSessionHasErrors('notes');
        $this->post('/heritage/admin/access-requests', ['request_id' => $id, 'decision' => 'deny', 'notes' => 'QA no']);
        $this->assertSame('denied', DB::table('heritage_access_request')->where('id', $id)->value('status'));
    }

    public function test_embargo_list_reads_the_one_embargo_table_and_lifts(): void
    {
        $this->admin();
        $io = $this->record('QA embargoed record');
        $id = DB::table('embargo')->insertGetId(['object_id' => $io->id, 'embargo_type' => 'full', 'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDays(10)->toDateString(), 'auto_release' => 1, 'status' => 'active', 'is_active' => 1, 'created_at' => now()]);
        $this->get('/heritage/admin/embargoes')->assertSee('QA embargoed record');
        $this->post('/heritage/admin/embargoes', ['form_action' => 'remove', 'embargo_id' => $id])->assertRedirect('/heritage/admin/embargoes');
        $this->assertSame('lifted', DB::table('embargo')->where('id', $id)->value('status'));
        $this->get('/heritage/admin/embargoes')->assertDontSee('QA embargoed record');
    }

    public function test_alerts_filter_and_dismiss(): void
    {
        $this->admin();
        $a = DB::table('heritage_analytics_alert')->insertGetId(['alert_type' => 'system', 'category' => 'system', 'severity' => 'critical', 'title' => 'QA critical alert', 'is_dismissed' => 0, 'created_at' => now()]);
        DB::table('heritage_analytics_alert')->insert(['alert_type' => 'content_quality', 'category' => 'content', 'severity' => 'info', 'title' => 'QA info alert', 'is_dismissed' => 0, 'created_at' => now()]);
        $this->get('/heritage/analytics/alerts')->assertSee('QA critical alert')->assertSee('QA info alert');
        $this->get('/heritage/analytics/alerts?severity=critical')->assertSee('QA critical alert')->assertDontSee('QA info alert');
        $this->get('/heritage/analytics/alerts?type=content_quality')->assertSee('QA info alert')->assertDontSee('QA critical alert');
        $this->post('/heritage/analytics/alerts/dismiss')->assertRedirect();
        $this->get('/heritage/analytics/alerts')->assertDontSee('QA info alert')->assertSee('QA critical alert');
        $this->post('/heritage/analytics/alerts/dismiss', ['alert_id' => $a]);
        $this->assertSame(1, (int) DB::table('heritage_analytics_alert')->where('id', $a)->value('is_dismissed'));
    }

    public function test_custodian_item_batch_history(): void
    {
        $this->admin();
        $io = $this->record('QA custodian record');
        DB::table('ahg_audit_log')->insert(['uuid' => (string) \Illuminate\Support\Str::uuid(), 'action' => 'edit', 'entity_type' => 'information_object', 'entity_id' => $io->id,
            'entity_title' => 'QA custodian record', 'entity_slug' => $io->slug, 'username' => 'qa-user', 'status' => 'success', 'created_at' => now()]);

        $this->get('/heritage/custodian/item/'.$io->id)->assertOk()->assertSee('QA custodian record')->assertSee('qa-user')
            ->assertSee(route('informationobject.edit', $io->slug), false);
        $this->get('/heritage/custodian/'.$io->slug)->assertOk()->assertSee('QA custodian record');
        $this->get('/heritage/custodian/item/999999999')->assertNotFound();
        $this->get('/heritage/custodian/history?search=qa-user')->assertSee('QA custodian record');
        $this->get('/heritage/custodian/history?action_type=delete&search=qa-user')->assertDontSee('QA custodian record');
        $this->get('/heritage/custodian/history?date_from=2000-01-01&date_to=2000-01-02&search=qa-user')->assertDontSee('QA custodian record');
        $this->get('/heritage/custodian/batch')->assertOk();
        $this->get('/heritage/custodian/batch?status=failed')->assertOk();
    }

    public function test_dropdown_lists_on_config_and_accounting_forms(): void
    {
        $this->admin();
        DB::table('ahg_dropdown')->where('taxonomy', 'heritage_hero_effect')->where('code', 'fade')->update(['label' => 'QA Fade label']);
        $this->get('/heritage/admin/config')->assertSee('QA Fade label');
        $this->post('/heritage/admin/config', ['hero_effect' => 'bogus'])->assertSessionHasErrors('hero_effect');
        $this->get('/admin/heritage/oci/create')->assertOk()->assertSee('value="disposal"', false);
    }
}
