<?php

/**
 * UnlinkedPagesLinksTest - working pages that nothing linked to are reachable:
 * each link is on its page for the users who can open the target, is not there
 * for others, and the target answers. The two edit forms save what they show.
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
use Database\Factories\ActorFactory;
use Database\Factories\InformationObjectFactory;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class UnlinkedPagesLinksTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([VerifyCsrfToken::class]);
        Http::fake(['*' => Http::response('', 503)]);
    }

    /** A signed-in user in no group, allowed only the given actions. */
    private function signInAsUser(string ...$actions): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'upl-'.$id, 'email' => uniqid('upl-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        foreach (['read', ...$actions] as $action) {
            DB::table('acl_permission')->insert(['user_id' => $id, 'action' => $action, 'grant_deny' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }
        AclService::forgetUser();
        $user = User::findOrFail($id);
        $this->actingAs($user);

        return $user;
    }

    /** @return array{0:int, 1:string} id and slug of a published description */
    private function record(string $title): array
    {
        $io = InformationObjectFactory::new()->withI18n(['title' => $title])->create();

        return [(int) $io->id, (string) DB::table('slug')->where('object_id', $io->id)->value('slug')];
    }

    private function museumRecord(string $title, bool $published = true): string
    {
        [$id, $slug] = $this->record($title);
        DB::table('museum_metadata')->insert(['object_id' => $id, 'work_type' => 'Basket']);
        if (! $published) {
            DB::table('status')->where('object_id', $id)->where('type_id', 158)->update(['status_id' => 159]);
        }

        return $slug;
    }

    public function test_a_journal_issue_is_edited_by_its_owner_and_keeps_every_field(): void
    {
        $owner = $this->signInAsUser();
        $researcher = (int) DB::table('research_researcher')->insertGetId(['user_id' => $owner->id, 'first_name' => 'Ada', 'last_name' => 'Owner', 'email' => $owner->email, 'status' => 'approved']);
        $journal = (int) DB::table('research_journal')->insertGetId(['researcher_id' => $researcher, 'kind' => 'journal', 'title' => 'Journal of salt works', 'status' => 'draft']);
        $before = ['volume' => '3', 'number' => '2', 'title' => 'Brine & "pans"', 'issue_date' => '2025-02-01', 'description' => "First line\nSecond line", 'status' => 'published', 'sort_order' => 4];
        $issue = (int) DB::table('research_journal_issue')->insertGetId(['journal_id' => $journal] + $before);
        $show = route('research.journal-builder.show', $journal);
        $update = route('research.journal-builder.issue-update', $issue);
        $row = fn () => array_intersect_key((array) DB::table('research_journal_issue')->find($issue), $before);

        // Saved as it stands, nothing changes: every field the service writes is on the form, prefilled.
        $form = $this->formFromHtml(Str::after($this->get($show)->assertOk()->getContent(), '<details'), "/issue/{$issue}", asRendered: true);
        $this->assertSame('PUT', $form['method']);
        $this->put($form['action'], $form['fields'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals($before, $row());

        $this->put($update, ['number' => '7', 'status' => 'draft'] + $form['fields'])->assertSessionHasNoErrors();
        $this->assertEquals(['number' => '7', 'status' => 'draft'] + $before, $row());

        $this->signInAsUser();
        $this->get($show)->assertForbidden();
        $this->put($update, $form['fields'])->assertForbidden();
    }

    public function test_a_budget_is_deleted_only_by_a_user_with_the_delete_right(): void
    {
        $budget = (int) DB::table('library_budget')->insertGetId(['budget_code' => 'UPL'.uniqid(), 'fund_name' => "Reader's fund", 'fiscal_year' => '2026', 'allocated_amount' => 100]);
        $show = route('library.acquisition-budget', $budget);
        $delete = route('library.acquisition-budget-destroy', $budget);
        $form = 'name="_method" value="DELETE"';

        $this->signInAsUser();
        $this->get($show)->assertOk()->assertDontSee($form, false);
        $this->delete($delete)->assertForbidden();

        $this->signInAsUser('delete');
        $this->get($show)->assertOk()->assertSee($form, false)->assertDontSee("Reader's fund?')", false);

        DB::table('library_budget')->where('id', $budget)->update(['spent_amount' => 5]);
        $this->delete($delete)->assertSessionHas('error');
        $this->assertTrue(DB::table('library_budget')->where('id', $budget)->exists(), 'money was spent from it');

        DB::table('library_budget')->where('id', $budget)->update(['spent_amount' => 0]);
        $this->delete($delete)->assertRedirect(route('library.acquisition-budgets'));
        $this->assertFalse(DB::table('library_budget')->where('id', $budget)->exists());
    }

    public function test_a_normalization_rule_is_edited_and_keeps_every_field(): void
    {
        $before = ['source_mime' => 'image/x-upl', 'source_pronom' => 'fmt/43', 'purpose' => 'access', 'target_format' => 'JPEG', 'target_ext' => 'jpg', 'target_mime' => 'image/jpeg', 'tool' => 'ghostscript', 'priority' => 42, 'is_active' => 0];
        $rule = (int) DB::table('preservation_normalization_rule')->insertGetId($before);
        $page = route('preservation.normalization-rules');
        $row = fn () => array_intersect_key((array) DB::table('preservation_normalization_rule')->find($rule), $before);

        $this->signInAsAdmin();
        $html = $this->get($page)->assertOk()->assertSee("id=\"rule-edit-{$rule}\"", false)->getContent();
        $form = $this->formFromHtml(Str::after($html, "id=\"rule-edit-{$rule}\""), "/normalization-rules/{$rule}", asRendered: true);
        $this->post($form['action'], $form['fields'])->assertSessionHasNoErrors()->assertRedirect($page);
        $this->assertEquals($before, $row());

        $this->post($form['action'], ['priority' => '9', 'is_active' => '1'] + $form['fields'])->assertSessionHasNoErrors();
        $this->assertEquals(['priority' => 9, 'is_active' => 1] + $before, $row());

        $this->signInAsUser();
        $this->get($page)->assertForbidden();
        $this->post($form['action'], $form['fields'])->assertForbidden();
    }

    public function test_heritage_analytics_links_to_content_insights(): void
    {
        $target = route('heritage.analytics-content');
        $this->signInAsAdmin();
        $html = $this->get(route('heritage.analytics'))->assertOk()->getContent();
        $this->assertGreaterThanOrEqual(2, substr_count($html, 'href="'.$target.'"'), 'the button and the sidebar entry');
        $this->get($target)->assertOk()->assertSee('Content Insights');

        $this->signInAsUser();
        $this->get(route('heritage.analytics'))->assertForbidden();
        $this->get($target)->assertForbidden();
    }

    public function test_each_facility_report_row_opens_its_report(): void
    {
        $id = (int) DB::table('gallery_facility_report')->insertGetId(['loan_id' => 1, 'report_type' => 'incoming', 'institution_name' => 'Upl Harbour Museum', 'created_at' => now()]);
        $target = route('gallery.facility-report', $id);

        $this->get(route('gallery-reports.facility-reports'))->assertRedirect();
        $this->get($target)->assertRedirect();

        $this->signInAsUser();
        $this->get(route('gallery-reports.facility-reports'))->assertOk()->assertSee($target, false);
        $this->get($target)->assertOk()->assertSee('Upl Harbour Museum');
    }

    public function test_the_clipboard_compares_two_or_more_museum_objects(): void
    {
        $a = $this->museumRecord('Upl basket one');
        $b = $this->museumRecord('Upl basket two');
        $draft = $this->museumRecord('Upl basket draft', false);
        [, $letter] = $this->record('Upl letter');
        $clipboard = fn (string ...$slugs) => $this->withSession(['clipboard_items' => ['informationObject' => $slugs]])->get(route('clipboard.index'))->assertOk();

        $clipboard($a, $b)->assertDontSee('/object-comparison', false);

        $this->signInAsUser();
        $clipboard($a, $letter)->assertDontSee('/object-comparison', false);
        // A draft the user cannot open does not count as the second object.
        $clipboard($a, $draft)->assertDontSee('/object-comparison', false);

        $html = $clipboard($letter, $a, $draft, $b)->getContent();
        $this->assertSame(1, preg_match('~href="([^"]*/object-comparison[^"]*)"~', $html, $m));
        $this->get(html_entity_decode($m[1]))->assertOk()
            ->assertSee('Upl basket one')->assertSee('Upl basket two')
            ->assertDontSee('Upl letter')->assertDontSee('Upl basket draft');
    }

    public function test_ric_relations_is_in_the_admin_menu_and_only_administrators_open_it(): void
    {
        $target = route('ric.relations.browse');
        $this->get($target)->assertRedirect(route('login'));

        $this->signInAsUser();
        $this->get('/user/profile')->assertDontSee($target, false);
        $this->get($target)->assertForbidden();

        DB::table('atom_plugin')->updateOrInsert(['name' => 'ahgRicExplorerPlugin'], ['is_enabled' => 1, 'class_name' => 'ahgRicExplorerPluginConfiguration']);
        $this->signInAsAdmin();
        $this->get('/user/profile')->assertSee($target, false);
        $this->get($target)->assertOk()->assertSee('RiC Relations');
    }

    public function test_an_authority_record_links_to_its_contact_page(): void
    {
        $actor = ActorFactory::new()->withI18n(['authorized_form_of_name' => 'Upl Contact Person'])->create();
        \AhgCore\Support\StatusRow::put((int) $actor->id, 158, 160);
        DB::table('contact_information')->insert(['actor_id' => $actor->id, 'contact_person' => 'Upl Desk Clerk', 'source_culture' => 'en', 'created_at' => now(), 'updated_at' => now()]);
        $show = route('actor.show', DB::table('slug')->where('object_id', $actor->id)->value('slug'));
        $target = route('actor.contact', $actor->id);

        $this->get($target)->assertRedirect();

        $this->signInAsUser();
        $this->get($show)->assertOk()->assertSee($target, false);
        $this->get($target)->assertOk()->assertSee('Upl Desk Clerk');

        $this->app['auth']->logout();
        AclService::forgetUser();
        DB::table('acl_permission')->insert(['group_id' => 98, 'action' => 'read', 'grant_deny' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->get($show)->assertOk()->assertDontSee($target, false);
    }

    public function test_a_record_links_administrators_to_history_connections_and_disposal_class(): void
    {
        [$id, $slug] = $this->record('Upl minutes of 1998');
        $history = route('audit.entity-history-by-type', ['entity_type' => 'information_object', 'entity_id' => $id]);
        $targets = [$history, route('semantic-search.scholarship.show', ['objectId' => $id]), route('records.record-class', $id)];

        $this->signInAsAdmin();
        $page = $this->get('/'.$slug)->assertOk();
        foreach ($targets as $target) {
            $page->assertSee('href="'.$target.'"', false);
            $this->get($target)->assertOk();
        }
        $this->get($targets[0])->assertSee('Upl minutes of 1998');
        $this->get($targets[1])->assertSee('Upl minutes of 1998');
        $this->get($targets[2])->assertSee('Upl minutes of 1998');

        // An editor of the record who is not an administrator sees none of them.
        $this->signInAsUser('update');
        $page = $this->get('/'.$slug)->assertOk();
        foreach ($targets as $target) {
            $page->assertDontSee($target, false);
            $this->get($target)->assertForbidden();
        }
    }

    public function test_change_history_includes_what_the_sector_editors_logged(): void
    {
        [$id] = $this->record('Upl vase');
        $row = fn (string $type, string $title, int $entity) => DB::table('ahg_audit_log')->insert(['uuid' => (string) Str::uuid(), 'action' => 'update', 'entity_type' => $type, 'entity_id' => $entity, 'entity_title' => $title, 'username' => 'auditor', 'created_at' => now()]);
        foreach (['information_object', 'museum_object', 'gallery_artwork', 'library_item', 'dam_asset'] as $type) {
            $row($type, "Upl logged as {$type}", $id);
        }
        $row('term', 'Upl unrelated term', $id);
        $row('museum_object', 'Upl other vase', $id + 1);

        $this->signInAsAdmin();
        $page = $this->get(route('audit.entity-history-by-type', ['entity_type' => 'information_object', 'entity_id' => $id]))->assertOk()
            ->assertDontSee('Upl unrelated term')->assertDontSee('Upl other vase');
        foreach (['information_object', 'museum_object', 'gallery_artwork', 'library_item', 'dam_asset'] as $type) {
            $page->assertSee("Upl logged as {$type}");
        }
        $this->get(route('audit.entity-history-by-type', ['entity_type' => 'museum_object', 'entity_id' => $id]))->assertOk()
            ->assertSee('Upl logged as museum_object')->assertDontSee('Upl logged as dam_asset');
    }

    public function test_the_research_audit_log_links_to_the_record_and_the_user(): void
    {
        if (! Schema::hasTable('audit_log')) {
            $this->markTestSkipped('audit_log not installed');
        }
        $admin = $this->signInAsAdmin();
        $base = ['table_name' => 'upl_table', 'record_id' => 4711, 'action' => 'update', 'field_name' => 'title', 'old_value' => 'Upl old', 'new_value' => 'Upl new', 'created_at' => now()];
        $entry = (int) DB::table('audit_log')->insertGetId(['user_id' => $admin->id] + $base);
        $system = (int) DB::table('audit_log')->insertGetId(['user_id' => null, 'record_id' => 4712] + $base);
        $record = route('audit.record', ['upl_table', 4711]);
        $user = route('audit.user', $admin->id);

        $this->get(route('audit.index', ['table' => 'upl_table']))->assertOk()->assertSee($record, false)->assertSee($user, false);
        $this->get(route('audit.view', $entry))->assertOk()->assertSee($record, false)->assertSee($user, false);
        $this->get(route('audit.view', $system))->assertOk()->assertDontSee('/audit/user/', false);
        $this->get(route('audit.view', 999999999))->assertOk();
        $this->get($record)->assertOk()->assertSee('Upl new');
        $this->get($user)->assertOk()->assertSee($admin->username)->assertSee('upl_table');

        $this->signInAsUser();
        foreach ([route('audit.index'), $record, $user] as $url) {
            $this->get($url)->assertForbidden();
        }
    }
}
