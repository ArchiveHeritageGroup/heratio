<?php

/**
 * MuseumPagesLinksTest - the buttons, links, filters and endpoints of the
 * museum screens (docs/qa/tick-lists/02-ahg-museum.md): every link on the
 * record page, dashboard, reports and browse opens a page that answers and is
 * about the right record; the data-changing buttons change the data; the
 * quality-dashboard drill-down lists the records that miss the field; the
 * multi-file import opens the working importer.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MuseumPagesLinksTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->withoutMiddleware([VerifyCsrfToken::class]);
        $this->tmp = sys_get_temp_dir().'/mpl-'.uniqid();
        mkdir($this->tmp, 0777, true);
        config(['heratio.storage_path' => $this->tmp, 'heratio.uploads_path' => $this->tmp]);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'mpl-'.$id, 'email' => uniqid('mpl-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->tmp));
        parent::tearDown();
    }

    private function web()
    {
        return $this->actingAs($this->admin);
    }

    /** A museum record made through the form; returns [id, slug, title]. */
    private function record(array $extra = []): array
    {
        $title = 'QA museum links '.uniqid();
        $this->web()->post('/museum/store', array_merge(['title' => $title, 'work_type' => 'QA bowl', 'object_number' => 'QA-MPL-'.uniqid(),
            'creator_display' => 'QA Potter', 'materials' => 'QA clay', 'techniques' => 'QA coiling', 'style' => 'QA Iron Age',
            'period' => 'QA 1200s', 'condition_summary' => 'good', 'saveAnyway' => '1'], $extra))
            ->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug'), $title];
    }

    private function hrefs(string $html): array
    {
        preg_match_all('/href="([^"#][^"]*)"/', $html, $m);

        return array_values(array_unique(array_map(fn ($h) => html_entity_decode($h), $m[1])));
    }

    private function path(string $href): string
    {
        $p = parse_url($href);

        return ($p['path'] ?? '/').(isset($p['query']) ? '?'.$p['query'] : '');
    }

    // ---------------------------------------------------------------- S14 record page

    /**
     * Every link on the record page that points at this record (by slug or id)
     * opens a page that answers; the record's own pages name the record.
     */
    public function test_record_page_links_open_pages_about_this_record(): void
    {
        [$id, $slug, $title] = $this->record();
        $html = $this->web()->get('/museum/'.$slug)->assertOk()->getContent();

        $mine = array_filter($this->hrefs($html), fn ($h) => (str_contains($h, $slug) || preg_match('/[=\/]'.$id.'(\D|$)/', $h))
            && ! str_contains($h, '/uploads/') && ! str_starts_with($h, 'mailto:')
            // Known, owned by other packages (see the tick list): the valuation form
            // takes gallery artworks only, and NER Review ignores object_id.
            && ! str_contains($h, '/gallery/valuations/create') && ! str_contains($h, '/ai/ner/review'));
        $this->assertGreaterThan(40, count($mine), 'the record page links to its own pages');

        $broken = [];
        foreach ($mine as $href) {
            $res = $this->web()->get($this->path($href));
            $status = $res->getStatusCode();
            $body = $status === 200 && str_contains((string) $res->headers->get('Content-Type'), 'html') ? $res->getContent() : null;
            // A page about the record names it; a create form opened from it carries its id.
            $about = $body === null || str_contains($body, e($title)) || str_contains($body, $slug) || str_contains($body, 'value="'.$id.'"');
            if ($status >= 400 || ! $about) {
                $broken[] = $href.' => '.$status;
            }
        }
        $this->assertSame([], $broken, 'every own link answers and is about this record');
    }

    public function test_edit_links_open_the_edit_form_with_stored_values(): void
    {
        [$id, $slug, $title] = $this->record();
        $html = $this->web()->get('/museum/'.$slug)->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(5, substr_count($html, 'href="'.route('museum.edit', $slug)), 'one Edit link per filled section plus Edit');
        $this->web()->get('/museum/'.$slug.'/edit')->assertOk()->assertSee('value="'.e($title).'"', false)->assertSee('value="QA bowl"', false);
    }

    public function test_delete_removes_the_record_and_returns_to_browse(): void
    {
        [$id, $slug] = $this->record();
        $this->web()->post('/museum/'.$slug.'/delete')->assertRedirect(route('museum.browse'))->assertSessionHas('success');
        $this->assertFalse(DB::table('information_object')->where('id', $id)->exists());
        $this->assertFalse(DB::table('museum_metadata')->where('object_id', $id)->exists());
    }

    public function test_add_new_and_duplicate_open_the_add_form_with_context(): void
    {
        [$id, $slug] = $this->record();
        $html = $this->web()->get('/museum/'.$slug)->getContent();
        $this->assertStringContainsString('/museum/add?parent_id='.$id, $html);
        $this->web()->get('/museum/add?parent_id='.$id)->assertOk()->assertSee('name="parent_id" value="'.$id.'"', false);
        $copy = $this->web()->get('/museum/add?parent_id='.$id.'&copy_from='.$id)->assertOk()->getContent();
        $this->assertStringContainsString('value="QA bowl"', $copy, 'Duplicate fills the form from the record');
        $this->assertStringContainsString('action="'.route('museum.store').'"', $copy, 'and saves a new record');
        $this->assertStringNotContainsString(DB::table('information_object')->where('id', $id)->value('identifier'), $copy, 'without the identifier');

        $title = 'QA child '.uniqid();
        $this->web()->post('/museum/store', ['title' => $title, 'work_type' => 'QA lid', 'parent_id' => $id, 'saveAnyway' => '1'])->assertRedirect()->assertSessionHasNoErrors();
        $child = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertSame($id, (int) DB::table('information_object')->where('id', $child)->value('parent_id'), 'Add new makes a child of the record');
    }

    public function test_attach_more_files_adds_an_attachment(): void
    {
        if (! \AhgCore\Services\AttachedDigitalObjectService::available()) {
            $this->markTestSkipped('attachments table not installed');
        }
        [$id, $slug] = $this->record();
        $im = imagecreatetruecolor(30, 20);
        imagejpeg($im, $this->tmp.'/side.jpg');
        $this->web()->post('/informationobject/'.$slug.'/attachments', [
            'attachments' => [new UploadedFile($this->tmp.'/side.jpg', 'side.jpg', 'image/jpeg', null, true)],
            'role' => 'QA verso', 'caption' => 'QA back of bowl',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertTrue(DB::table('information_object_digital_object')->where('information_object_id', $id)->exists());
    }

    public function test_view_mode_switch_saves_the_choice(): void
    {
        [$id, $slug] = $this->record();
        $this->web()->from('/museum/'.$slug)->post('/ric-api/view-mode', ['mode' => 'ric', 'entity_type' => 'museum', 'object_id' => $id])->assertRedirect();
        $this->web()->get('/museum/'.$slug)->assertOk()->assertSee('RiC', false);
        $this->web()->from('/museum/'.$slug)->post('/ric-api/view-mode', ['mode' => 'heratio', 'entity_type' => 'museum', 'object_id' => $id])->assertRedirect();
    }

    public function test_calculate_dates_answers_with_a_message(): void
    {
        [$id, $slug] = $this->record();
        $this->web()->from('/museum/'.$slug)->post('/informationobject/'.$slug.'/calculate-dates')->assertRedirect();
    }

    public function test_import_digital_objects_opens_the_working_importer(): void
    {
        [$id, $slug] = $this->record();
        $this->assertStringContainsString(route('io.multiFileUpload', $slug), $this->web()->get('/museum/'.$slug)->getContent());
        $this->web()->get('/museum/'.$slug.'/multi-upload')->assertRedirect(route('io.multiFileUpload', $slug));
        // The old museum form posted here and was told "Files uploaded." with nothing saved.
        $this->web()->post('/museum/'.$slug.'/multi-upload', ['files' => []])->assertRedirect(route('io.multiFileUpload', $slug))->assertSessionMissing('success');
        $this->web()->get(route('io.multiFileUpload', $slug))->assertOk();

        // The importer: stage one file, then submit; one child record with the file.
        $im = imagecreatetruecolor(30, 20);
        imagejpeg($im, $this->tmp.'/page.jpg');
        $staged = $this->web()->post(route('io.multiFileUpload.store', $slug), ['files' => [new UploadedFile($this->tmp.'/page.jpg', 'page.jpg', 'image/jpeg', null, true)]])
            ->assertOk()->json('files.0.tmpName');
        $this->assertNotEmpty($staged);
        $this->web()->post(route('io.multiFileUpload.post', $slug), ['title' => 'QA part %dd%', 'files' => [['tmpName' => $staged, 'name' => 'page.jpg']]])->assertRedirect();
        $child = DB::table('information_object')->where('parent_id', $id)->value('id');
        $this->assertNotNull($child, 'a child record was made');
        $this->assertTrue(DB::table('digital_object')->where('object_id', $child)->exists(), 'with the file as its digital object');
    }

    // ---------------------------------------------------------------- S3 browse

    public function test_browse_filters_apply_clear_and_combine(): void
    {
        [$id, $slug, $title] = $this->record(['creation_date_earliest' => '1210-01-01', 'creation_date_latest' => '1290-12-31']);
        [, , $other] = $this->record(['work_type' => 'QA spear']);

        $see = fn (array $q) => $this->web()->get('/museum/browse?'.http_build_query($q + ['limit' => 200]))->assertOk()->getContent();
        $all = $see([]);
        $this->assertStringContainsString(e($title), $all);
        $this->assertStringContainsString(e($other), $all);

        $this->assertStringNotContainsString(e($other), $see(['subquery' => $title]), 'search narrows');
        $this->assertStringContainsString(e($title), $see(['subquery' => $title]));
        $ident = DB::table('information_object')->where('id', $id)->value('identifier');
        $byId = $see(['id_search' => $ident]);
        $this->assertStringContainsString(e($title), $byId, 'identifier search finds it');
        $this->assertStringNotContainsString(e($other), $byId);
        $this->assertStringContainsString(e($title), $see(['date_from' => '1200-01-01', 'date_to' => '1300-12-31']), 'date range includes it');
        $this->assertStringNotContainsString(e($title), $see(['date_from' => '1500-01-01']), 'date range excludes it');
        $facet = $see(['work_type' => 'QA spear']);
        $this->assertStringContainsString(e($other), $facet, 'work type facet narrows');
        $this->assertStringNotContainsString(e($title), $facet);
        $this->assertStringContainsString('/museum/browse?', $all, 'facet and pager links stay on browse');
        $this->assertStringNotContainsString(route('museum.show', $slug).'"', $see(['work_type' => 'QA spear', 'subquery' => $title]), 'filters combine');
        $this->assertStringContainsString(route('museum.create'), $all, 'Add new is offered');
        $this->assertStringContainsString(route('museum.show', $slug), $all, 'row links open the record');
        foreach (['alphabetic', 'lastUpdated', 'identifier', 'workType', 'creator'] as $sort) {
            $this->web()->get('/museum/browse?sort='.$sort)->assertOk();
        }
    }

    public function test_browse_reads_the_values_the_form_saves(): void
    {
        [, , $z] = $this->record(['creator_display' => 'QA Zed Maker', 'school_group' => 'QA Zed school', 'location_within_repository' => 'QA shelf 9']);
        [$old, , $a] = $this->record(['creator_display' => '']);
        DB::table('museum_metadata')->where('object_id', $old)->update(['creator_identity' => 'QA Abe Maker']);   // an imported record
        $see = fn (array $q) => $this->web()->get('/museum/browse?'.http_build_query($q + ['limit' => 200]))->assertOk()->getContent();

        $list = $see(['subquery' => 'Maker', 'sort' => 'creator', 'sortDir' => 'asc']);
        $this->assertStringContainsString(e($z), $list, 'search finds a creator typed on the form');
        $this->assertStringContainsString(e($a), $list, 'and an imported one');
        $this->assertLessThan(strpos($list, e($z)), strpos($list, e($a)), 'sorted by creator');
        foreach (['creator_identity' => 'QA Zed Maker', 'school' => 'QA Zed school'] as $facet => $value) {
            $html = $see([$facet => $value]);
            $this->assertStringContainsString(e($z), $html, $facet.' filter');
            $this->assertStringNotContainsString(e($a), $html);
            $this->assertStringContainsString($value, $see([]), $facet.' offered in the filter list');
        }
        $this->assertStringContainsString(e($z), $see(['subquery' => 'QA shelf 9']));
    }

    // ---------------------------------------------------------------- S4-S13 dashboards and reports

    public function test_dashboard_and_report_links_open_their_pages(): void
    {
        // Values as the form saves them, not written into the older columns by hand.
        [$id, $slug, $title] = $this->record(['creator_display' => "QA O'Potter", 'school_group' => 'QA school', 'dimensions_display' => '12 x 9 cm']);
        DB::table('provenance_entry')->insert(['information_object_id' => $id, 'sequence' => 1, 'owner_name' => 'QA First Owner', 'owner_type' => 'person', 'created_at' => now()]);

        $dash = $this->web()->get('/museum/dashboard')->assertOk()->getContent();
        foreach (['/museum/add', '/glam/browse?type=museum', '/museum/reports', '/museum/quality-dashboard', '/exhibition/dashboard'] as $p) {
            $this->assertStringContainsString($p, $dash);
            $this->web()->get($p)->assertSuccessful();
        }
        $this->assertStringContainsString(route('museum.show', $slug), $dash, 'recent row link');
        $this->assertStringContainsString(route('museum.edit', $slug), $dash, 'recent row edit link');

        $reports = ['objects' => $title, 'creators' => "QA O'Potter", 'condition' => $title, 'provenance' => $title, 'style-period' => 'QA Iron Age', 'materials' => $title];
        $index = $this->web()->get('/museum/reports')->assertOk()->getContent();
        $this->assertStringContainsString('/glam/browse', $index, 'Back to Browse');
        foreach ($reports as $report => $text) {
            $this->assertStringContainsString('/museum/reports/'.$report, $index);
            $page = $this->web()->get('/museum/reports/'.$report)->assertOk()->getContent();
            $this->assertStringContainsString(e($text), $page, "the {$report} report lists the record");
            $this->assertStringContainsString(route('museum.reports'), $page, "the {$report} report links back");
            $this->assertStringNotContainsString('&amp;#039;', $page, "the {$report} report escapes once");
        }
        $this->assertStringContainsString('QA school', $this->web()->get('/museum/reports/creators')->getContent());
        $this->assertStringContainsString('12 x 9 cm', $this->web()->get('/museum/reports/materials')->getContent());
        $this->assertStringContainsString('QA First Owner', $this->web()->get('/museum/reports/provenance')->getContent());
        $this->assertStringContainsString('>Good<', $this->web()->get('/museum/reports/condition')->getContent(), 'condition label');
    }

    public function test_quality_dashboard_drill_down_lists_the_records_missing_the_field(): void
    {
        [, $slug, $title] = $this->record(['creator_display' => '']);
        [, , $title2] = $this->record();   // its creator is in creator_display, where the form saves it

        $dash = $this->web()->get('/museum/quality-dashboard')->assertOk()->getContent();
        $this->assertStringContainsString(route('museum.missing-field', 'creator_identity'), $dash, 'the dashboard links each field to its drill-down');

        $page = $this->web()->get(route('museum.missing-field', 'creator_identity'))->assertOk()->getContent();
        $this->assertStringContainsString(e($title), $page, 'the record without a creator is listed');
        $this->assertStringNotContainsString(e($title2), $page, 'the record with a creator is not');
        $this->assertStringContainsString(route('museum.show', $slug), $page);
        $this->assertStringContainsString(route('museum.edit', $slug), $page);
        $this->web()->get(route('museum.missing-field', 'not_a_field'))->assertNotFound();
    }

    /** These pages showed zeros for every object. */
    public function test_former_placeholder_pages_lead_to_the_working_ones(): void
    {
        [$id, $slug, $title] = $this->record();
        foreach (['condition-report' => '/condition/'.$slug, 'loan-dashboard' => '/loan?object_id='.$id, 'grap-dashboard' => null] as $page => $target) {
            $res = $this->web()->get("/museum/$slug/$page")->assertRedirect();
            if ($target) {
                $this->assertStringEndsWith($target, (string) $res->headers->get('Location'));
            }
            $this->web()->followingRedirects()->get("/museum/$slug/$page")->assertOk();
            $this->web()->get("/museum/no-such-object/$page")->assertNotFound();
        }
        $this->web()->get("/museum/$slug/getty-links")->assertNotFound();
    }

    public function test_comparison_shows_both_objects_with_their_creators(): void
    {
        [, $one, $t1] = $this->record(['creator_display' => 'QA Maker One']);
        [, $two, $t2] = $this->record(['creator_display' => 'QA Maker Two']);
        $html = $this->web()->get("/museum/$one/object-comparison?with=$two")->assertOk()->getContent();
        foreach ([$t1, $t2, 'QA Maker One', 'QA Maker Two'] as $text) {
            $this->assertStringContainsString(e($text), $html);
        }
    }

    public function test_request_to_publish_form_saves_and_withholds_drafts(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        [$id, $slug, $title] = $this->record();
        DB::table('status')->where('object_id', $id)->where('type_id', 158)->update(['status_id' => 159]);
        $this->web()->get("/publish-request/for/$slug")->assertOk()->assertSee($title);
        $this->web()->post('/publish-request', ['information_object_id' => $id, 'submitter_email' => 'not-an-email'])->assertSessionHasErrors('submitter_email');
        $this->web()->post('/publish-request', ['information_object_id' => $id, 'submitter_name' => 'QA Asker',
            'submitter_email' => 'qa@example.test', 'message_text' => 'QA please'])->assertRedirectContains('/publish-request/receipt/');
        $this->assertDatabaseHas('ahg_publish_request', ['information_object_id' => $id, 'submitter_name' => 'QA Asker', 'message_text' => 'QA please']);

        auth()->logout();
        AclService::forgetUser();
        $this->get("/publish-request/for/$slug")->assertNotFound();
        $this->get('/publish-request/for/no-such-object')->assertNotFound();
    }

    public function test_summary_and_translate_pages_open_for_a_museum_object(): void
    {
        [$id, $slug, $title] = $this->record();
        $this->web()->get(route('io.ai.summarize', $id))->assertOk()->assertSee($title);
        $this->web()->get(route('ahgtranslation.translate', $slug))->assertOk()->assertSee($title);
    }

    // ---------------------------------------------------------------- endpoints

    public function test_lookup_endpoints_and_cidoc_export(): void
    {
        [$id, $slug, $title] = $this->record();
        $this->web()->get('/api/museum/vocabulary-search')->assertStatus(400);
        $this->web()->get('/api/museum/authority-search?q=QA')->assertOk()->assertHeader('Content-Type', 'application/json');
        $this->web()->get('/museum/cidoc-export')->assertOk();
        $res = $this->web()->post('/museum/cidoc-export', ['format' => 'jsonld', 'slug' => $slug])->assertOk();
        $this->assertStringContainsString('attachment; filename="cidoc-crm-'.$id.'.jsonld"', (string) $res->headers->get('Content-Disposition'));
        $this->assertStringContainsString('E22', $res->getContent());
    }
}
