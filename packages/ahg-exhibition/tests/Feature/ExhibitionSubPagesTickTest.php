<?php

/**
 * Exhibition tick list, sub-pages: sections, storylines and stops, events,
 * checklists, installation images, status changes, the object list report
 * and the object picker. Every dialog field is saved, shown, changed and
 * cleared through the real routes on heratio_test.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgExhibition\Services\ExhibitionService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExhibitionSubPagesTickTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private int $ex;

    protected function setUp(): void
    {
        parent::setUp();
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'exs-'.$id, 'email' => uniqid('exs-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
        $this->ex = (int) DB::table('exhibition')->insertGetId(['title' => 'QA Sub Show', 'slug' => 'qa-sub-'.uniqid(), 'status' => 'concept',
            'exhibition_type' => 'temporary', 'opening_date' => now()->addMonth()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        // The sub-page lists are seeded by the package; make sure one value of each exists here.
        foreach (['exhibition_section_type' => 'gallery', 'exhibition_narrative_type' => 'thematic', 'target_audience' => 'general', 'exhibition_event_type' => 'lecture'] as $tax => $code) {
            DB::table('ahg_dropdown')->insertOrIgnore(['taxonomy' => $tax, 'taxonomy_label' => $tax, 'code' => $code, 'label' => ucfirst($code), 'sort_order' => 1, 'is_active' => 1]);
        }
    }

    private function send(string $url, array $data = [])
    {
        return $this->actingAs($this->admin)->withoutMiddleware(VerifyCsrfToken::class)->post($url, $data);
    }

    private function page(string $url)
    {
        return $this->actingAs($this->admin)->get($url)->assertOk();
    }

    private function io(string $title): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'parent_id' => 1, 'identifier' => 'QA-ID-'.$id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-io-'.$id]);

        return $id;
    }

    public function test_sections_add_show_edit_keep_clear_and_delete(): void
    {
        $base = "/exhibition/{$this->ex}/sections";
        $full = ['title' => 'QA Room', 'subtitle' => 'QA sub', 'description' => 'QA section text', 'section_type' => 'gallery',
            'floor_level' => 'L2', 'gallery_name' => 'QA Gallery', 'theme' => 'QA section theme', 'sequence_order' => '3'];
        $this->send($base, $full)->assertRedirect($base);
        $row = DB::table('exhibition_section')->where('exhibition_id', $this->ex)->first();
        foreach ($full as $f => $v) {
            $this->assertEquals($v, $row->{$f}, "section $f");
        }
        $page = $this->page($base);
        foreach (['QA Room', 'QA sub', 'QA section text', 'L2', 'QA Gallery'] as $t) {
            $page->assertSee($t);
        }
        $page->assertSee('data-action="'.route('exhibition.sections.update', ['id' => $this->ex, 'sectionId' => $row->id]).'"', false)
            ->assertSee('value="gallery"', false);

        $this->send("$base/{$row->id}", ['title' => 'QA Room 2'] + array_fill_keys(['subtitle', 'description', 'floor_level', 'gallery_name', 'theme'], ''))->assertRedirect($base);
        $r2 = DB::table('exhibition_section')->find($row->id);
        $this->assertSame('QA Room 2', $r2->title);
        foreach (['subtitle', 'description', 'floor_level', 'gallery_name', 'theme'] as $f) {
            $this->assertNull($r2->{$f}, "section $f not cleared");
        }
        $this->send($base, ['title' => 'x', 'section_type' => 'bogus'])->assertSessionHasErrors('section_type');
        $this->send("$base/{$row->id}/delete")->assertRedirect($base);
        $this->assertNull(DB::table('exhibition_section')->find($row->id));
    }

    public function test_storylines_and_stops_add_show_edit_clear_and_delete(): void
    {
        $base = "/exhibition/{$this->ex}/storylines";
        $full = ['title' => 'QA Story', 'narrative_type' => 'thematic', 'description' => 'QA story desc', 'introduction' => 'QA intro',
            'target_audience' => 'general', 'estimated_duration_minutes' => '45', 'is_primary' => '1'];
        $this->send($base, $full)->assertRedirect($base);
        $st = DB::table('exhibition_storyline')->where('exhibition_id', $this->ex)->first();
        foreach ($full as $f => $v) {
            $this->assertEquals($v, $st->{$f}, "storyline $f");
        }
        $this->page($base)->assertSee('QA Story')->assertSee('QA story desc');
        $this->send("$base/{$st->id}", ['title' => 'QA Story 2', 'description' => '', 'introduction' => '', 'estimated_duration_minutes' => ''])->assertRedirect($base);
        $st2 = DB::table('exhibition_storyline')->find($st->id);
        $this->assertSame('QA Story 2', $st2->title);
        $this->assertNull($st2->description);
        $this->assertNull($st2->introduction);
        $this->assertSame(0, (int) $st2->is_primary, 'unticking Primary saves off');

        // Stops on that storyline.
        $placement = (new ExhibitionService('en'))->addObject($this->ex, $this->io('QA stop object'), []);
        $stopBase = "/exhibition/{$this->ex}/storyline/{$st->id}";
        $this->page($stopBase)->assertSee('QA stop object');
        $stop = ['exhibition_object_id' => (string) $placement, 'title' => 'QA Stop', 'narrative_text' => 'QA narrative', 'audio_duration_seconds' => '90', 'sequence_order' => '1'];
        $this->send("$stopBase/stops", $stop)->assertRedirect($stopBase);
        $row = DB::table('exhibition_storyline_stop')->where('storyline_id', $st->id)->first();
        foreach ($stop as $f => $v) {
            $this->assertEquals($v, $row->{$f}, "stop $f");
        }
        $this->page($stopBase)->assertSee('QA Stop')->assertSee('QA narrative')
            ->assertSee(route('exhibition.storylines', ['id' => $this->ex]), false)->assertSee('/qa-io-', false);
        $this->send("$stopBase/stops/{$row->id}", ['exhibition_object_id' => (string) $placement, 'title' => 'QA Stop 2', 'narrative_text' => '', 'audio_duration_seconds' => ''])->assertRedirect($stopBase);
        $row2 = DB::table('exhibition_storyline_stop')->find($row->id);
        $this->assertSame('QA Stop 2', $row2->title);
        $this->assertNull($row2->narrative_text);

        // An object of another exhibition is refused (was accepted when adding).
        $other = (int) DB::table('exhibition')->insertGetId(['title' => 'QA Other', 'slug' => 'qa-other-'.uniqid(), 'created_at' => now(), 'updated_at' => now()]);
        $foreign = (new ExhibitionService('en'))->addObject($other, $this->io('QA foreign object'), []);
        $this->send("$stopBase/stops", ['exhibition_object_id' => (string) $foreign, 'title' => 'QA bad stop'])->assertSessionHasErrors('exhibition_object_id');
        $this->send("/exhibition/{$other}/storyline/{$st->id}/stops", ['exhibition_object_id' => (string) $foreign, 'title' => 'QA bad stop'])->assertNotFound();

        $this->send("$stopBase/stops/{$row->id}/delete")->assertRedirect($stopBase);
        $this->assertNull(DB::table('exhibition_storyline_stop')->find($row->id));
        $this->send("$base/{$st->id}/delete")->assertRedirect($base);
        $this->assertNull(DB::table('exhibition_storyline')->find($st->id));
    }

    public function test_events_add_show_filter_edit_clear_and_delete(): void
    {
        $base = "/exhibition/{$this->ex}/events";
        $date = now()->addDays(10)->toDateString();
        $full = ['title' => 'QA Talk', 'event_type' => 'lecture', 'event_date' => $date, 'start_time' => '10:00', 'end_time' => '11:30',
            'location_notes' => 'QA Room 5', 'presenter_name' => 'QA Presenter', 'description' => 'QA event text', 'max_attendees' => '40',
            'requires_registration' => '1', 'is_free' => '0', 'ticket_price' => '25.00'];
        $this->send($base, $full)->assertRedirect($base);
        $ev = DB::table('exhibition_event')->where('exhibition_id', $this->ex)->first();
        foreach (['title', 'event_type', 'event_date', 'location_notes', 'presenter_name', 'description', 'max_attendees', 'ticket_price'] as $f) {
            $this->assertEquals($full[$f], $ev->{$f}, "event $f");
        }
        $this->assertStringStartsWith('10:00', (string) $ev->start_time);
        $this->assertStringStartsWith('11:30', (string) $ev->end_time);
        $this->assertSame(1, (int) $ev->requires_registration);
        $this->assertSame(0, (int) $ev->is_free);
        $this->page($base)->assertSee('QA Talk')->assertSee('QA Room 5')->assertSee('QA Presenter');
        $this->page("$base?filter=upcoming")->assertSee('QA Talk');
        $this->page("$base?filter=past")->assertDontSee('QA Talk');
        $this->page("/exhibition/{$this->ex}")->assertSee('QA Talk');

        $this->send("$base/{$ev->id}", ['title' => 'QA Talk 2', 'event_type' => 'lecture', 'event_date' => $date, 'location_notes' => '', 'presenter_name' => '',
            'description' => '', 'max_attendees' => '', 'ticket_price' => '', 'is_free' => '1'])->assertRedirect($base);
        $ev2 = DB::table('exhibition_event')->find($ev->id);
        $this->assertSame('QA Talk 2', $ev2->title);
        foreach (['location_notes', 'presenter_name', 'description', 'max_attendees', 'start_time'] as $f) {
            $this->assertNull($ev2->{$f}, "event $f not cleared");
        }
        $this->assertSame(1, (int) $ev2->is_free);
        $this->assertSame(0, (int) $ev2->requires_registration);
        $this->send($base, ['title' => 'x', 'event_type' => 'bogus', 'event_date' => $date])->assertSessionHasErrors('event_type');
        $this->send("$base/{$ev->id}/delete")->assertRedirect($base);
        $this->assertNull(DB::table('exhibition_event')->find($ev->id));
    }

    public function test_checklists_from_templates_items_added_and_completed(): void
    {
        $base = "/exhibition/{$this->ex}/checklists";
        $tpl = (int) DB::table('exhibition_checklist_template')->insertGetId(['name' => 'QA Template', 'checklist_type' => 'planning', 'items' => json_encode([['name' => 'QA task one'], ['name' => 'QA task two']]), 'created_at' => now(), 'updated_at' => now()]);
        $this->page($base)->assertSee('QA Template')->assertSee('name="template_id" value="'.$tpl.'"', false);
        $this->send($base, ['template_id' => (string) $tpl])->assertRedirect($base);
        $cl = DB::table('exhibition_checklist')->where('exhibition_id', $this->ex)->first();
        $this->assertNotNull($cl);
        $items = DB::table('exhibition_checklist_item')->where('checklist_id', $cl->id)->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(2, $items->count());

        $this->send("$base/{$cl->id}/items", ['name' => 'QA added task', 'category' => 'QA cat', 'description' => 'QA task notes', 'is_required' => '1'])->assertRedirect($base);
        $added = DB::table('exhibition_checklist_item')->where('checklist_id', $cl->id)->where('name', 'QA added task')->first();
        $this->assertSame('QA cat', $added->category);
        $this->assertSame('QA task notes', $added->description);
        $this->assertSame(1, (int) $added->is_required);
        $this->page($base)->assertSee('QA added task')->assertSee(route('exhibition.checklists.items.store', ['id' => $this->ex, 'checklistId' => $cl->id]), false);

        $this->send("$base/items/{$added->id}/complete")->assertRedirect($base);
        $this->assertSame(1, (int) DB::table('exhibition_checklist_item')->where('id', $added->id)->value('is_completed'));
        $this->page($base)->assertSee('Completed ');
    }

    public function test_installation_image_upload_shows_streams_and_deletes(): void
    {
        $dir = sys_get_temp_dir().'/exh-qa-media-'.uniqid();
        mkdir($dir, 0775, true);
        config(['heratio.uploads_path' => $dir]);
        DB::table('ahg_dropdown')->insertOrIgnore(['taxonomy' => 'exhibition_media_usage', 'taxonomy_label' => 'x', 'code' => 'installation', 'label' => 'Installation', 'sort_order' => 1, 'is_active' => 1]);
        $section = (int) DB::table('exhibition_section')->insertGetId(['exhibition_id' => $this->ex, 'title' => 'QA Media Room', 'created_at' => now(), 'updated_at' => now()]);
        $this->send("/exhibition/{$this->ex}/media", ['image' => UploadedFile::fake()->image('qa.jpg', 20, 20), 'usage_type' => 'installation', 'title' => 'QA image title',
            'credits' => 'QA photographer', 'caption' => 'QA caption text', 'section_id' => (string) $section, 'is_primary' => '1'])->assertRedirect();
        $m = DB::table('exhibition_media')->where('exhibition_id', $this->ex)->first();
        $this->assertSame('QA image title', $m->title);
        $this->assertSame('QA photographer', $m->credits);
        $this->assertSame('QA caption text', $m->caption);
        $this->assertSame($section, (int) $m->section_id);
        $this->assertSame(1, (int) $m->is_primary);
        $this->page("/exhibition/{$this->ex}")->assertSee('QA image title')->assertSee('QA caption text')->assertSee('QA photographer');
        $this->actingAs($this->admin)->get("/exhibition/{$this->ex}/media/{$m->id}/file")->assertOk();
        $this->send("/exhibition/{$this->ex}/media/{$m->id}/delete")->assertRedirect();
        $this->assertNull(DB::table('exhibition_media')->find($m->id));
    }

    public function test_change_status_moves_along_the_workflow_and_refuses_a_jump(): void
    {
        $this->page("/exhibition/{$this->ex}")->assertSee('data-status="planning"', false)->assertSee('id="exhibitionConfirmStatus"', false);
        $this->send("/exhibition/{$this->ex}/transition", ['status' => 'planning', 'reason' => 'QA reason'])->assertOk()->assertJson(['success' => true]);
        $this->assertSame('planning', DB::table('exhibition')->where('id', $this->ex)->value('status'));
        $this->assertSame('QA reason', DB::table('exhibition_status_history')->where('exhibition_id', $this->ex)->value('change_reason'));
        $this->send("/exhibition/{$this->ex}/transition", ['status' => 'archived'])->assertStatus(422);
    }

    public function test_object_list_report_csv_and_picker(): void
    {
        $io = $this->io('QA listed object');
        (new ExhibitionService('en'))->addObject($this->ex, $io, ['display_position' => 'QA Case 9']);
        $this->page("/exhibition/{$this->ex}/object-list")->assertSee('QA listed object')->assertSee('window.print()', false)
            ->assertSee(route('exhibition.objectListCsv', ['id' => $this->ex]), false)->assertSee('/qa-io-'.$io, false);
        $csv = $this->actingAs($this->admin)->get("/exhibition/{$this->ex}/object-list/csv")->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('QA listed object', $csv->getContent());
        $this->actingAs($this->admin)->getJson("/exhibition/{$this->ex}/objects/search?q=QA%20listed")->assertOk()->assertJsonStructure(['objects']);
        $other = $this->io('QA pickable object');
        $found = $this->actingAs($this->admin)->getJson("/exhibition/{$this->ex}/objects/search?q=QA%20pickable")->json('objects');
        $this->assertContains($other, array_map(fn ($o) => (int) $o['id'], $found));

        // Add through the dialog, then remove (kept as history, gone from the list).
        $this->send("/exhibition/{$this->ex}/objects", ['information_object_id' => (string) $other, 'display_position' => 'QA Wall', 'installation_notes' => 'QA install',
            'insurance_value' => '1500', 'requires_loan' => '1', 'lender_institution' => 'QA Lender'])->assertRedirect();
        $p = DB::table('exhibition_object')->where('exhibition_id', $this->ex)->where('information_object_id', $other)->first();
        $this->assertSame('QA Wall', $p->display_position);
        $this->assertSame('QA Lender', $p->lender_institution);
        $this->page("/exhibition/{$this->ex}/objects")->assertSee('QA Wall')->assertSee('QA Lender');
        $this->send("/exhibition/{$this->ex}/objects", ['information_object_id' => (string) $other])->assertSessionHasErrors('information_object_id');
        $this->send("/exhibition/{$this->ex}/objects/{$p->id}/remove")->assertRedirect();
        $this->page("/exhibition/{$this->ex}/objects")->assertDontSee('QA Wall');
        $this->send("/exhibition/{$this->ex}/objects/reorder", ['order' => [['id' => $p->id, 'sequence_order' => 1]]])->assertOk();
    }
}
