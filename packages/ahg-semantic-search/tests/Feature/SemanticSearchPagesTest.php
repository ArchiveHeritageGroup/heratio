<?php

/**
 * The semantic search history, search log, sync log, term and search
 * template pages show their records. They used to be placeholders ("Content
 * for ..." or a hard-coded empty table), and the history, search log and
 * template handlers read tables that hold no such data.
 */

namespace AhgSemanticSearch\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SemanticSearchPagesTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['search_history', 'search_template', 'ahg_semantic_search_log', 'ahg_thesaurus_term', 'ahg_thesaurus_synonym', 'ahg_thesaurus_sync_log'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} not installed");
            }
        }
        $this->userId = (int) $this->signInAsAdmin()->id;
    }

    public function test_history_shows_only_the_signed_in_users_searches(): void
    {
        DB::table('search_history')->insert([
            ['user_id' => $this->userId, 'search_query' => 'zebra-mine-query', 'search_params' => json_encode(['subquery' => 'zebra']), 'result_count' => 17, 'created_at' => now()],
            ['user_id' => $this->userId + 100000, 'search_query' => 'someone-elses-query', 'search_params' => null, 'result_count' => 3, 'created_at' => now()],
        ]);

        $this->get(route('semantic-search.history'))->assertOk()
            ->assertSee('zebra-mine-query')->assertSee('17 results')
            ->assertSee(route('glam.browse').'?subquery=zebra', false)
            ->assertDontSee('someone-elses-query')->assertDontSee('Content for');
    }

    public function test_search_logs_show_recent_and_popular_searches(): void
    {
        DB::table('ahg_semantic_search_log')->insert([
            ['original_query' => 'kraal-pottery', 'expanded_query' => 'kraal-pottery ceramics vessel', 'result_count' => 42, 'search_time_ms' => 315, 'created_at' => now()],
            ['original_query' => 'kraal-pottery', 'expanded_query' => null, 'result_count' => 0, 'search_time_ms' => null, 'created_at' => now()],
        ]);

        $this->get(route('semantic-search.searchLogs'))->assertOk()
            ->assertSee('Popular Searches')->assertSee('kraal-pottery')->assertSee('ceramics vessel')
            ->assertSee('315ms')->assertSee('42')
            ->assertDontSee('No search logs found')->assertDontSee('No records found.');
    }

    public function test_sync_logs_show_each_run(): void
    {
        DB::table('ahg_thesaurus_sync_log')->insert([
            'source' => 'wordnet', 'sync_type' => 'term_specific', 'status' => 'failed',
            'terms_processed' => 9876, 'terms_added' => 5432, 'terms_updated' => 11, 'synonyms_added' => 2468,
            'errors' => 'Upstream thesaurus timed out', 'started_at' => '2026-12-01 10:00:00',
            'completed_at' => '2026-12-01 10:02:05', 'created_at' => now(),
        ]);

        $this->get(route('semantic-search.syncLogs'))->assertOk()
            ->assertSee('Synchronization History')->assertSee('5,432')->assertSee('2,468')
            ->assertSee('Failed')->assertSee('2m 5s')->assertSee('Upstream thesaurus timed out')
            ->assertDontSee('No records found.');
    }

    public function test_term_page_shows_details_and_synonyms(): void
    {
        $termId = DB::table('ahg_thesaurus_term')->insertGetId([
            'term' => 'quillwork-test', 'normalized_term' => 'quillwork-test', 'language' => 'en', 'source' => 'atom',
            'source_id' => 'EXT-4711', 'domain' => 'museum', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('ahg_thesaurus_synonym')->insert([
            'term_id' => $termId, 'synonym_text' => 'porcupine-embroidery', 'relationship_type' => 'related',
            'weight' => 0.75, 'source' => 'local', 'is_bidirectional' => 1, 'is_active' => 1, 'created_at' => now(),
        ]);

        $this->get(route('semantic-search.term.view', ['id' => $termId]))->assertOk()
            ->assertSee('quillwork-test')->assertSee('EXT-4711')->assertSee('Taxonomy terms')
            ->assertSee('porcupine-embroidery')->assertSee('0.75')->assertSee('Synonyms (1)')
            ->assertSee(route('semantic-search.terms'), false)
            ->assertDontSee('>Atom<', false)->assertDontSee('No records found.');
    }

    public function test_templates_page_groups_templates_by_category(): void
    {
        DB::table('search_template')->insert([
            'name' => 'Glass plate negatives', 'slug' => 'glass-plate-test-'.uniqid(), 'search_params' => json_encode(['mediatype' => 'image']),
            'icon' => 'fa-camera', 'color' => 'success', 'entity_type' => 'informationobject', 'category' => 'Test Formats Category',
            'is_featured' => 1, 'is_active' => 0, 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get(route('semantic-search.admin.templates'))->assertOk()
            ->assertSee('Test Formats Category')->assertSee('Glass plate negatives')->assertSee('fa-camera')
            ->assertDontSee('No records found.');
    }

    public function test_template_editor_creates_and_updates_templates(): void
    {
        $this->get(route('semantic-search.admin.templates'))->assertOk()
            ->assertSee(route('semantic-search.admin.template.edit'), false);

        $form = ['name' => 'Glass plate negatives XQ', 'category' => 'By Format XQ', 'entity_type' => 'informationobject', 'search_params' => '{"sq0":"glass plate"}', 'icon' => 'fa-camera', 'color' => 'info', 'sort_order' => 3, 'is_active' => 1, 'is_featured' => 1];
        $this->post(route('semantic-search.admin.template.edit'), $form)->assertRedirect(route('semantic-search.admin.templates'));
        $row = DB::table('search_template')->where('name', 'Glass plate negatives XQ')->first();
        $this->assertNotNull($row);
        $this->assertSame('glass-plate-negatives-xq', $row->slug);
        $this->assertSame(1, (int) $row->is_featured);
        $this->assertSame(0, (int) $row->show_on_homepage);

        // The same name again gets a numbered slug.
        $this->post(route('semantic-search.admin.template.edit'), $form)->assertRedirect();
        $this->assertTrue(DB::table('search_template')->where('slug', 'glass-plate-negatives-xq-2')->exists());

        // The list links to the editor, which shows the saved values.
        $this->get(route('semantic-search.admin.templates'))->assertSee(route('semantic-search.admin.template.edit', $row->id), false);
        $this->get(route('semantic-search.admin.template.edit', $row->id))->assertOk()->assertSee('Glass plate negatives XQ');

        // Update, clearing a tick box.
        $this->post(route('semantic-search.admin.template.edit', $row->id), ['name' => 'Glass negatives XQ', 'slug' => 'glass-plate-negatives-xq', 'search_params' => '{"sq0":"glass"}', 'is_active' => 1])->assertRedirect();
        $row = DB::table('search_template')->where('id', $row->id)->first();
        $this->assertSame('Glass negatives XQ', $row->name);
        $this->assertSame(0, (int) $row->is_featured);

        // Invalid input is refused with messages.
        $this->post(route('semantic-search.admin.template.edit', $row->id), ['name' => '', 'search_params' => 'not json', 'slug' => 'glass-plate-negatives-xq-2'])
            ->assertSessionHasErrors(['name', 'search_params', 'slug']);

        $this->get(route('semantic-search.admin.template.edit', 999999999))->assertNotFound();
    }

    public function test_discovery_page_links_staff_to_the_connections_report(): void
    {
        if (! Schema::hasTable('ahg_scholarship_discovery')) {
            $this->markTestSkipped('ahg_scholarship_discovery not installed');
        }
        $now = now();
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $now, 'updated_at' => $now]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => 'Harbour survey letters']);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'harbour-survey-'.$io]);
        $id = DB::table('ahg_scholarship_discovery')->insertGetId([
            'information_object_id' => $io, 'title' => 'Harbour survey letters', 'connection_count' => 2, 'confidence' => 50,
            'evidence' => json_encode(['record' => ['id' => $io, 'title' => 'Harbour survey letters', 'slug' => 'harbour-survey-'.$io]]),
            'generated_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);

        $report = route('semantic-search.scholarship.show', ['objectId' => $io]);
        $this->get(route('scholarship.discoveries.show', ['id' => $id]))->assertOk()->assertSee($report, false);
        $this->get($report)->assertOk()->assertSee('Harbour survey letters');
    }
}
