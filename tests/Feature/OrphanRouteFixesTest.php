<?php

/**
 * Orphaned-routes audit (v1.172.30) fixes: custom fields can be reordered
 * from their list (A-02), the disposition queue shows its records and offers
 * the destruction certificate (A-26), and an authority record's Rename button
 * opens the rename page rather than the plain edit form (A-28).
 */

namespace Tests\Feature;

use AhgCustomFields\Services\CustomFieldService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrphanRouteFixesTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdmin();
    }

    public function test_custom_fields_move_up_and_down_within_their_entity_type(): void
    {
        $svc = app(CustomFieldService::class);
        $key = 'ord'.bin2hex(random_bytes(3));
        $ids = [];
        foreach (['a', 'b', 'c'] as $n => $l) {
            $ids[$l] = $svc->createDefinition(['field_key' => $key.$l, 'field_label' => 'Zz order '.$l, 'field_type' => 'text', 'entity_type' => 'actor', 'sort_order' => 9000 + $n]);
        }
        $order = fn () => DB::table('custom_field_definition')->whereIn('id', $ids)->orderBy('sort_order')->pluck('field_label')->all();

        $this->get(route('customFields.index'))->assertOk()->assertSee('name="direction" value="up"', false);
        $this->post(route('customFields.reorder'), ['id' => $ids['c'], 'direction' => 'up'])->assertRedirect(route('customFields.index'));
        $this->assertSame(['Zz order a', 'Zz order c', 'Zz order b'], $order());
        $this->post(route('customFields.reorder'), ['id' => $ids['a'], 'direction' => 'down']);
        $this->assertSame(['Zz order c', 'Zz order a', 'Zz order b'], $order());
    }

    public function test_disposition_queue_shows_the_record_and_offers_a_certificate(): void
    {
        if (! Schema::hasTable('integrity_disposition_queue')) {
            $this->markTestSkipped('integrity tables not installed');
        }
        $io = (new \App\Services\Import\DescriptionImporter('en', 'import-as-new'))->importRow(['title' => 'Due for disposal', 'identifier' => 'DSP-'.bin2hex(random_bytes(3))]);
        $policy = DB::table('integrity_retention_policy')->insertGetId(['name' => 'Seven year rule']);
        foreach (['ready', 'held'] as $status) {
            DB::table('integrity_disposition_queue')->insert(['policy_id' => $policy, 'information_object_id' => $io, 'status' => $status]);
        }
        $ready = DB::table('integrity_disposition_queue')->where('information_object_id', $io)->where('status', 'ready')->value('id');
        $held = DB::table('integrity_disposition_queue')->where('information_object_id', $io)->where('status', 'held')->value('id');

        $html = $this->get(route('integrity.disposition'))->assertOk()->getContent();
        $this->assertStringContainsString('Due for disposal', $html);
        $this->assertStringContainsString('Seven year rule', $html);
        $this->assertStringContainsString(route('integrity.certificates.generate', $ready), $html);
        $this->assertStringNotContainsString(route('integrity.certificates.generate', $held), $html, 'a held item gets no certificate');
        $this->get(route('integrity.certificates.generate', $ready))->assertOk()->assertSee('Due for disposal');
    }

    public function test_authority_rename_button_opens_the_rename_page(): void
    {
        $id = (new \AhgActorManage\Services\ActorService('en'))->create(['authorized_form_of_name' => 'Rename Target '.bin2hex(random_bytes(3))]);
        $slug = DB::table('slug')->where('object_id', $id)->value('slug');

        $this->get(route('actor.show', $slug))->assertOk()
            ->assertSee('href="'.route('actor.rename', $slug).'"', false)
            ->assertDontSee('?rename=1', false);
        $this->get(route('actor.rename', $slug))->assertOk();
    }

    public function test_ai_services_page_links_face_detection_status(): void
    {
        $this->get(route('admin.ai.index'))->assertOk()->assertSee('href="'.route('admin.ai-services.face-detect').'"', false);
        $this->get(route('admin.ai-services.face-detect'))->assertOk();
    }

    /** Screens retired by the orphaned-routes audit: they showed only empty tables or zeros. */
    public function test_retired_empty_screens_are_gone(): void
    {
        foreach (['acl.security-audit-object-access', 'acl.compartment-access', 'acl.security-compliance',
            'iiif.validation-dashboard',
            // job.queue-batches, job.queue-browse, job.report, museum.authority-link and
            // actor.split were rebuilt with real data in Heratio 2.0 (heratio#1812 to #1816),
            // and admin.ai.condition.clients / .history (heratio#1808, heratio#1809).
            'iiif.media-settings.queue', 'museum.authority-link-store', 'museum.authority-unlink',
            'actor.api.split.execute',
            'dam.edit-iptc', 'dam.index', 'dedupe.config', 'dedupe.dashboard', 'dedupe.function-browse',
            'dedupe.functions', 'dedupe.identifiers', 'dedupe.occupations', 'dedupe.workqueue',
            'donor.index', 'donor.view', 'researcher.browse', 'researcher.add', 'researcher.edit',
            'researcher.view', 'researcher.delete', 'request-publish.edit-request',
            'workflow.admin.step.edit-form'] as $name) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($name), $name);
        }
    }

    public function test_integrity_dashboard_links_every_integrity_screen(): void
    {
        $html = $this->get(route('integrity.index'))->assertOk()->getContent();
        foreach (['runs', 'disposition', 'certificates', 'retention-events', 'declarations', 'vital-records'] as $screen) {
            $this->assertStringContainsString('href="'.route('integrity.'.$screen).'"', $html, $screen);
            $this->get(route('integrity.'.$screen))->assertOk();
        }
    }
}
