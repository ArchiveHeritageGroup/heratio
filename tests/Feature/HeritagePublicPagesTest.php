<?php

namespace Tests\Feature;

use Database\Factories\InformationObjectFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

/**
 * QA tick list 14 (ahg-heritage-manage), public side: the pages that returned
 * HTTP 500 (collection detail, explore category, entity by type/value), the
 * contribution workflow that could never save a row, and the contributor
 * verify link that changed data on GET.
 */
class HeritagePublicPagesTest extends TestCase
{
    use DatabaseTransactions;
    use MintsApiAdmin;

    private function admin(): \AhgCore\Models\User
    {
        $u = \AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id);
        $this->actingAs($u);

        return $u;
    }

    private function record(string $title): object
    {
        $io = InformationObjectFactory::new()->withI18n(['title' => $title])->create();
        $io->slug = 'qa-hp-'.uniqid();
        DB::table('slug')->updateOrInsert(['object_id' => $io->id], ['slug' => $io->slug]);

        return $io;
    }

    public function test_collection_detail_redirects_to_the_collection_instead_of_500(): void
    {
        $io = $this->record('QA featured');
        $id = DB::table('heritage_featured_collection')->insertGetId(['source_type' => 'archival', 'source_id' => $io->id, 'display_order' => 1, 'is_enabled' => 1]);
        $this->get('/heritage/collection/'.$id)->assertRedirect(route('glam.browse', ['ancestor' => $io->id, 'topLevel' => 0]));
        DB::table('heritage_featured_collection')->where('id', $id)->update(['is_enabled' => 0]);
        $this->get('/heritage/collection/'.$id)->assertNotFound();
    }

    public function test_collections_page_lists_featured_with_links(): void
    {
        $io = $this->record('QA collections card');
        DB::table('heritage_featured_collection')->insert(['source_type' => 'archival', 'source_id' => $io->id, 'title' => 'QA card title', 'display_order' => 1, 'is_enabled' => 1]);
        $this->get('/heritage/collections')->assertOk()->assertSee('QA card title')
            ->assertSee(e(route('glam.browse', ['ancestor' => $io->id, 'topLevel' => 0])), false);
    }

    public function test_explore_category_renders_terms_with_counts(): void
    {
        $io = $this->record('QA explore record');
        $termId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('term')->insert(['id' => $termId, 'taxonomy_id' => 35, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $termId, 'culture' => 'en', 'name' => 'QA Subject Term']);
        DB::table('object_term_relation')->insert(['id' => DB::table('object')->insertGetId(['class_name' => 'QubitObjectTermRelation', 'created_at' => now(), 'updated_at' => now()]), 'object_id' => $io->id, 'term_id' => $termId]);
        if (! DB::table('heritage_explore_category')->where('code', 'theme')->exists()) {
            DB::table('heritage_explore_category')->insert(['code' => 'theme', 'name' => 'Theme', 'source_type' => 'taxonomy', 'source_reference' => 'subject', 'is_enabled' => 1, 'display_order' => 4]);
        }
        $this->get('/heritage/explore/theme')->assertOk()->assertSee('QA Subject Term')->assertSee(e(route('heritage.search', ['q' => 'QA Subject Term'])), false);
        $this->getJson('/heritage/api/explore/theme/items')->assertOk()->assertJsonPath('success', true);
        $this->get('/heritage/explore?category=theme')->assertRedirect(route('heritage.explore-category', ['category' => 'theme']));
        $this->get('/heritage/explore/no-such-category')->assertNotFound();
    }

    public function test_entity_pages_render_by_type_value_and_by_id(): void
    {
        $io = $this->record('QA entity record');
        $a = DB::table('heritage_entity_graph_node')->insertGetId(['entity_type' => 'person', 'canonical_value' => 'QA Person', 'normalized_value' => 'qa person', 'occurrence_count' => 1, 'confidence_avg' => 0.95]);
        $b = DB::table('heritage_entity_graph_node')->insertGetId(['entity_type' => 'place', 'canonical_value' => 'QA Place', 'normalized_value' => 'qa place', 'occurrence_count' => 1]);
        DB::table('heritage_entity_graph_edge')->insert(['source_node_id' => $a, 'target_node_id' => $b, 'relationship_type' => 'co_occurrence', 'co_occurrence_count' => 3, 'weight' => 1]);
        DB::table('heritage_entity_graph_object')->insert(['node_id' => $a, 'object_id' => $io->id, 'mention_count' => 2, 'confidence' => 0.9]);
        DB::table('heritage_entity_graph_object')->insert(['node_id' => $b, 'object_id' => $io->id, 'mention_count' => 1, 'confidence' => 0.9]);

        $this->get('/heritage/entity/person/QA%20Person')->assertOk()->assertSee('QA entity record')->assertSee('QA Place')
            ->assertSee(e(route('heritage.entity-by-type-value', ['type' => 'place', 'value' => 'QA Place'])), false);
        $this->get('/heritage/entity/'.$a)->assertOk()->assertSee('QA Person');
        $this->get('/heritage/entity/person/Nobody%20Here')->assertNotFound();
    }

    public function test_contribution_submit_review_approve_points_profile_leaderboard(): void
    {
        $admin = $this->admin();
        $io = $this->record('QA contribute record');
        $this->get('/heritage/contribute/'.$io->slug)->assertOk()->assertSee('Transcription')
            ->assertSee('action="'.route('heritage.contribute-to-item', $io->slug).'"', false);
        $this->get('/heritage/contribute')->assertRedirect(route('heritage.search'));

        $this->post('/heritage/contribute/'.$io->slug, ['type_code' => 'transcription', 'content' => ['text' => 'QA transcribed text', 'notes' => 'QA note']])
            ->assertRedirect(route('heritage.my-contributions'));
        $c = DB::table('heritage_contribution')->where('information_object_id', $io->id)->first();
        $this->assertNotNull($c, 'contribution saved');
        $this->assertSame('pending', $c->status);
        $this->assertSame(['text' => 'QA transcribed text', 'notes' => 'QA note'], json_decode($c->content, true));
        $this->get('/heritage/my/contributions')->assertSee('QA contribute record')->assertSee('QA transcribed text');
        $this->get('/heritage/my/contributions?status=approved')->assertDontSee('QA transcribed text');

        $this->get('/heritage/review-queue')->assertSee('QA contribute record');
        $this->get('/heritage/review/'.$c->id)->assertOk()->assertSee('QA transcribed text');
        $this->get('/heritage/review/999999999')->assertNotFound();
        $this->post('/heritage/review/'.$c->id, ['decision' => 'approve', 'notes' => 'QA thanks'])->assertRedirect(route('heritage.review-queue'));

        $c2 = DB::table('heritage_contribution')->find($c->id);
        $points = (int) DB::table('heritage_contribution_type')->where('code', 'transcription')->value('points_value');
        $this->assertSame(['approved', 'QA thanks', $points], [$c2->status, $c2->review_notes, (int) $c2->points_awarded]);
        $contributor = DB::table('heritage_contributor')->find($c->contributor_id);
        $this->assertSame($points, (int) $contributor->points);
        $this->get('/heritage/contributor/'.$contributor->id)->assertOk()->assertSee('QA contribute record');
        $this->get('/heritage/contributor/profile')->assertOk();
        $this->get('/heritage/leaderboard')->assertOk()->assertSee(e($contributor->display_name), false);
        $this->get('/heritage/leaderboard?period=week')->assertOk()->assertSee(e($contributor->display_name), false);
        $this->post('/heritage/review/'.$c->id, ['decision' => 'reject'])->assertSessionHas('error');
    }

    public function test_contribution_reject_and_api_submit(): void
    {
        $this->admin();
        $io = $this->record('QA reject record');
        $this->postJson('/heritage/api/contribution/submit', ['item_id' => $io->id, 'type_code' => 'correction', 'content' => ['field' => 'title', 'suggestion' => 'QA better', 'reason' => 'typo']])
            ->assertOk()->assertJsonPath('success', true);
        $c = DB::table('heritage_contribution')->where('information_object_id', $io->id)->first();
        $this->post('/heritage/review/'.$c->id, ['decision' => 'reject', 'notes' => 'QA no']);
        $this->assertSame('rejected', DB::table('heritage_contribution')->where('id', $c->id)->value('status'));
    }

    public function test_create_account_leads_to_the_site_sign_up(): void
    {
        foreach (['1', '0'] as $on) {
            \App\Auth\SecuritySettings::class;
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'registration_enabled'], ['setting_value' => $on, 'setting_group' => 'security']);
            \Illuminate\Support\Facades\Cache::flush();
            if (\App\Auth\SecuritySettings::registrationEnabled()) {
                $this->get('/heritage/register')->assertRedirect(route('register'));
            } else {
                $this->get('/heritage/register')->assertRedirect(route('login'))->assertSessionHas('warning');
            }
        }
        $this->get('/heritage/verify/x')->assertNotFound();
    }

    public function test_my_access_requests_status_filter(): void
    {
        $admin = $this->admin();
        $io = $this->record('QA my request');
        DB::table('heritage_access_request')->insert(['user_id' => $admin->id, 'object_id' => $io->id, 'justification' => 'x', 'status' => 'denied', 'decision_notes' => 'QA denied note', 'created_at' => now()]);
        $this->get('/heritage/my/access-requests')->assertSee('QA my request')->assertSee('QA denied note');
        $this->get('/heritage/my/access-requests?status=pending')->assertDontSee('QA my request');
        $this->get('/heritage/my/access-requests?status=denied')->assertSee('QA my request');
    }
}
