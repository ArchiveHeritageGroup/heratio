<?php

/**
 * ExtendedRightsEditorTest - a cataloguer can add, view, edit and remove
 * extended rights on a record (statement, basis, holder, dates, embargo, TK
 * labels), the edit is safe for fields a form does not show, another record's
 * rights cannot be reached through this record's URL, the batch screens work
 * and every enumerated list comes from the Dropdown Manager.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgExtendedRights\Services\ExtendedRightsService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExtendedRightsEditorTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        $uid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $uid, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $uid, 'username' => 'er-'.$uid, 'email' => uniqid('er-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $uid, 'group_id' => 100]);
        Cache::forget("acl_groups_{$uid}");
        $this->user = User::findOrFail($uid);
    }

    /** @return array{0:int,1:string} */
    private function record(string $title = 'Rights test artwork'): array
    {
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'er-test-'.$io]);

        return [$io, 'er-test-'.$io];
    }

    private function holder(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRightsHolder', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('rights_holder')->insert(['id' => $id]);

        return $id;
    }

    private function legacyTk(string $code): int
    {
        return (int) DB::table('rights_tk_label')->where('code', $code)->value('id');
    }

    private function fullPost(): array
    {
        return [
            'basis' => 'copyright',
            'rights_statement_id' => (int) DB::table('rights_statement')->value('id'),
            'cc_license_id' => (int) DB::table('rights_cc_license')->value('id'),
            'copyright_status' => 'copyrighted',
            'copyright_status_date' => '2020-01-02',
            'copyright_jurisdiction' => 'GB',
            'copyright_holder' => 'Holder Name X',
            'copyright_holder_actor_id' => $this->holder('Holder Record X'),
            'rights_holder_uri' => 'https://viaf.org/viaf/1',
            'copyright_note' => 'cnote',
            'license_identifier' => 'LIC-1',
            'license_terms' => 'terms',
            'license_note' => 'lnote',
            'statute_jurisdiction' => 'GB',
            'statute_determination_date' => '2021-02-03',
            'statute_citation' => 'Act 1',
            'statute_note' => 'snote',
            'donor_name' => 'Donor D',
            'donor_note' => 'dnote',
            'policy_identifier' => 'POL-1',
            'policy_note' => 'pnote',
            'start_date' => '2020-01-01',
            'end_date' => '2090-01-01',
            'rights_note' => 'rnote',
            'restriction_note' => 'usage text',
            'acts' => ['render', 'replicate'],
            'restrictions' => ['allow', 'disallow'],
            'restriction_reasons' => ['', 'why not'],
            'tk_labels_present' => '1',
            'tk_label_ids' => [$this->legacyTk('TK-A'), $this->legacyTk('TK-CV')],
        ];
    }

    public function test_round_trip_of_every_field(): void
    {
        [$io, $slug] = $this->record();
        $post = $this->fullPost();

        $this->actingAs($this->user)->get("/$slug/ext-rights/add")->assertOk();
        $this->actingAs($this->user)->post("/$slug/ext-rights/add", $post)->assertRedirect(route('ext-rights.index', $slug));

        $row = DB::table('rights_record')->where('object_id', $io)->first();
        $this->assertNotNull($row, 'the add form saves (it used to 500 on unknown columns)');
        $expect = [
            'basis' => 'copyright', 'rights_statement_id' => $post['rights_statement_id'], 'cc_license_id' => $post['cc_license_id'],
            'copyright_status' => 'copyrighted', 'copyright_determination_date' => '2020-01-02', 'copyright_jurisdiction' => 'GB',
            'copyright_holder' => 'Holder Name X', 'copyright_holder_actor_id' => $post['copyright_holder_actor_id'],
            'rights_holder_uri' => 'https://viaf.org/viaf/1', 'copyright_note' => 'cnote', 'license_identifier' => 'LIC-1',
            'license_terms' => 'terms', 'license_note' => 'lnote', 'statute_jurisdiction' => 'GB',
            'statute_determination_date' => '2021-02-03', 'statute_citation' => 'Act 1', 'statute_note' => 'snote',
            'donor_name' => 'Donor D', 'donor_note' => 'dnote', 'policy_identifier' => 'POL-1', 'policy_note' => 'pnote',
            'start_date' => '2020-01-01', 'end_date' => '2090-01-01', 'is_primary' => 1,
        ];
        foreach ($expect as $col => $value) {
            $this->assertEquals($value, $row->$col, "rights_record.$col");
        }
        $i18n = DB::table('rights_record_i18n')->where('id', $row->id)->first();
        $this->assertSame('rnote', $i18n->rights_note);
        $this->assertSame('usage text', $i18n->restriction_note);
        $grants = DB::table('rights_grant')->where('rights_record_id', $row->id)->orderBy('id')->get();
        $this->assertSame(['render', 'replicate'], $grants->pluck('act')->all());
        $this->assertSame('disallow', $grants[1]->restriction);
        $this->assertSame('why not', DB::table('rights_grant_i18n')->where('id', $grants[1]->id)->value('restriction_note'));

        // Reopen: every value is on the form.
        $edit = $this->actingAs($this->user)->get("/$slug/ext-rights/{$row->id}/edit")->assertOk();
        foreach (['Holder Name X', 'https://viaf.org/viaf/1', 'LIC-1', 'lnote', 'dnote', 'pnote', 'rnote', 'usage text', 'why not', '2090-01-01', 'Act 1'] as $v) {
            $this->assertStringContainsString($v, $edit->getContent(), "edit form shows $v");
        }
        $this->assertMatchesRegularExpression('/value="'.$post['copyright_holder_actor_id'].'"\s+selected/', $edit->getContent());
        $this->assertMatchesRegularExpression('/id="tk_'.$this->legacyTk('TK-CV').'"\s+checked/', $edit->getContent());

        // View: the record's rights page and the rights information page show it.
        $this->actingAs($this->user)->get("/$slug/ext-rights")->assertOk()->assertSee('Holder Name X')->assertSee('usage text');
        $this->actingAs($this->user)->get("/extended-rights/$slug/view")->assertOk()
            ->assertSee('Holder Name X')->assertSee('2090-01-01')->assertSee('TK Culturally Sensitive');

        // Remove.
        $this->actingAs($this->user)->post("/$slug/ext-rights/{$row->id}/delete")->assertRedirect();
        $this->assertFalse(DB::table('rights_record')->where('id', $row->id)->exists());
    }

    public function test_edit_keeps_fields_the_form_does_not_send(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->user)->post("/$slug/ext-rights/add", $this->fullPost());
        $id = (int) DB::table('rights_record')->where('object_id', $io)->value('id');
        DB::table('rights_record')->where('id', $id)->update(['documentation_identifier' => 'DOC-9', 'donor_agreement_date' => '2019-09-09', 'basis' => 'statute']);

        // The full form changes one field; nothing it does not carry is touched.
        $this->actingAs($this->user)->post("/$slug/ext-rights/$id/edit", ['basis' => 'statute', 'statute_citation' => 'Act 2'])->assertRedirect();
        $row = DB::table('rights_record')->where('id', $id)->first();
        $this->assertSame('Act 2', $row->statute_citation);
        $this->assertSame('statute', $row->basis);
        $this->assertSame('DOC-9', $row->documentation_identifier);
        $this->assertSame('2019-09-09', $row->donor_agreement_date);
        $this->assertSame('Holder Name X', $row->copyright_holder);
        $this->assertSame('2020-01-01', $row->start_date);
        $this->assertSame('rnote', DB::table('rights_record_i18n')->where('id', $id)->value('rights_note'));
        $this->assertSame(2, DB::table('rights_grant')->where('rights_record_id', $id)->count(), 'grants kept when acts are not sent');
        $this->assertSame(2, DB::table('icip_tk_label')->where('information_object_id', $io)->count(), 'labels kept when the TK section is not sent');

        // The short form's partial update (service level): basis, dates and holder stay.
        app(ExtendedRightsService::class)->updateExtendedRight($id, ['rights_note' => 'RN2', 'creative_commons_license_id' => null]);
        $row = DB::table('rights_record')->where('id', $id)->first();
        $this->assertSame('statute', $row->basis, 'basis is not reset by a save that sends no basis');
        $this->assertSame('2090-01-01', $row->end_date);
        $this->assertSame('Holder Name X', $row->copyright_holder);
        $this->assertSame('usage text', DB::table('rights_record_i18n')->where('id', $id)->value('restriction_note'));

        // A holder chosen by id is stored, with its name.
        $h = $this->holder('Holder Record Y');
        app(ExtendedRightsService::class)->updateExtendedRight($id, ['rights_holder_id' => $h, 'rights_holder' => null]);
        $row = DB::table('rights_record')->where('id', $id)->first();
        $this->assertSame($h, (int) $row->copyright_holder_actor_id);
        $this->assertSame('Holder Record Y', $row->copyright_holder);
    }

    public function test_another_records_rights_id_gives_404_and_changes_nothing(): void
    {
        [$io1] = $this->record('Owner');
        [$io2, $slug2] = $this->record('Other');
        $rid = (int) DB::table('rights_record')->insertGetId(['object_id' => $io1, 'basis' => 'copyright', 'copyright_holder' => 'Keep me', 'created_at' => now()]);
        $eid = (int) DB::table('embargo')->insertGetId(['object_id' => $io1, 'embargo_type' => 'full', 'start_date' => '2026-01-01', 'status' => 'active', 'is_active' => 1]);

        $this->actingAs($this->user)->get("/$slug2/ext-rights/$rid/edit")->assertNotFound();
        $this->actingAs($this->user)->post("/$slug2/ext-rights/$rid/edit", ['basis' => 'policy', 'copyright_holder' => 'Hijack'])->assertNotFound();
        $this->actingAs($this->user)->post("/$slug2/ext-rights/$rid/delete")->assertNotFound();
        $this->actingAs($this->user)->post("/$slug2/ext-rights/embargo/$eid/release")->assertNotFound();

        $row = DB::table('rights_record')->where('id', $rid)->first();
        $this->assertNotNull($row, 'not deleted through another record');
        $this->assertSame($io1, (int) $row->object_id, 'not moved to another record');
        $this->assertSame('Keep me', $row->copyright_holder);
        $this->assertSame('active', DB::table('embargo')->where('id', $eid)->value('status'));
    }

    public function test_embargo_keeps_reason_code_and_notes_apart(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->user)->post("/$slug/ext-rights/embargo", [
            'embargo_type' => 'full', 'reason' => 'privacy', 'start_date' => '2026-01-01', 'end_date' => now()->addYear()->toDateString(),
            'reason_note' => 'public reason note', 'internal_note' => 'internal note',
        ])->assertRedirect();
        $e = DB::table('embargo')->where('object_id', $io)->first();
        $this->assertSame('privacy', $e->reason);
        $this->assertSame('public reason note', $e->public_message);
        $this->assertSame('internal note', $e->notes);

        DB::table('embargo')->where('id', $e->id)->update(['review_date' => '2026-06-01', 'notify_emails' => '["a@b.test"]']);
        $page = $this->actingAs($this->user)->get("/$slug/ext-rights/embargo")->assertOk();
        $page->assertSee('public reason note')->assertSee('internal note');
        $this->assertMatchesRegularExpression('/value="privacy"\s+selected/', $page->getContent());

        $this->actingAs($this->user)->post("/$slug/ext-rights/embargo", [
            'embargo_type' => 'full', 'reason' => 'legal', 'start_date' => '2026-01-01', 'reason_note' => 'changed',
        ])->assertRedirect();
        $e = DB::table('embargo')->where('id', $e->id)->first();
        $this->assertSame('legal', $e->reason);
        $this->assertSame('2026-06-01', $e->review_date, 'unshown review date kept');
        $this->assertSame('["a@b.test"]', $e->notify_emails, 'unshown notify list kept');
        $this->assertSame('internal note', $e->notes);
    }

    public function test_all_tk_labels_are_saved_as_the_label_ticked(): void
    {
        [$io, $slug] = $this->record();
        $all = DB::table('rights_tk_label')->pluck('id')->all();
        $this->actingAs($this->user)->post("/$slug/ext-rights/add", ['basis' => 'copyright', 'tk_labels_present' => '1', 'tk_label_ids' => $all])->assertRedirect();

        $names = DB::table('icip_tk_label as l')->join('icip_tk_label_type as t', 't.id', '=', 'l.label_type_id')
            ->where('l.information_object_id', $io)->pluck('t.name')->all();
        $this->assertCount(count($all), $names, 'every ticked label is stored');
        $legacyNames = DB::table('rights_tk_label_i18n')->where('culture', 'en')->whereIn('id', $all)->pluck('name')->all();
        sort($names);
        sort($legacyNames);
        $this->assertSame($legacyNames, $names, 'each stored label is the one ticked (TK-CV is Culturally Sensitive, not Community Voice)');

        $reopen = \AhgExtendedRights\Services\TkLabelResolver::legacyIdsForObject($io);
        sort($reopen);
        sort($all);
        $this->assertSame(array_map('intval', $all), $reopen);
    }

    public function test_batch_assign_embargo_and_clear(): void
    {
        [$io1] = $this->record('Batch 1');
        [$io2] = $this->record('Batch 2');
        $rs = (int) DB::table('rights_statement')->value('id');
        $h = $this->holder('Batch Holder');

        $this->actingAs($this->user)->post('/ext-rights-admin/batch', [
            'batch_action' => 'assign', 'object_ids' => "$io1\n$io2", 'rights_statement_id' => $rs,
            'rights_holder_id' => $h, 'copyright_notice' => 'Copyright 2026', 'tk_label_ids' => [$this->legacyTk('TK-A')],
        ])->assertRedirect(route('ext-rights-admin.batch'))->assertSessionHas('success');
        foreach ([$io1, $io2] as $io) {
            $row = DB::table('rights_record')->where('object_id', $io)->first();
            $this->assertNotNull($row);
            $this->assertSame($rs, (int) $row->rights_statement_id);
            $this->assertSame('Batch Holder', $row->copyright_holder);
            $this->assertSame('Copyright 2026', $row->copyright_note);
            $this->assertSame(1, DB::table('icip_tk_label')->where('information_object_id', $io)->count());
        }

        $this->actingAs($this->user)->post('/ext-rights-admin/batch', [
            'batch_action' => 'embargo', 'object_ids' => "$io1, $io2", 'embargo_type' => 'full', 'embargo_reason' => 'privacy', 'embargo_end_date' => '2030-01-01',
        ])->assertRedirect()->assertSessionHas('success');
        foreach ([$io1, $io2] as $io) {
            $e = DB::table('embargo')->where('object_id', $io)->first();
            $this->assertNotNull($e);
            $this->assertSame(['full', 'privacy', '2030-01-01', 'active'], [$e->embargo_type, $e->reason, $e->end_date, $e->status]);
        }

        // The second batch screen (rights information menu) runs the same actions.
        $this->actingAs($this->user)->post('/extended-rights/batch', ['batch_action' => 'clear', 'object_ids' => [$io1]])->assertRedirect();
        $this->assertFalse(DB::table('rights_record')->where('object_id', $io1)->exists());
        $this->assertTrue(DB::table('rights_record')->where('object_id', $io2)->exists());

        // The clear page on the rights information menu.
        [, $slug2] = [$io2, DB::table('slug')->where('object_id', $io2)->value('slug')];
        $this->actingAs($this->user)->post("/extended-rights/$slug2/clear")->assertRedirect();
        $this->assertFalse(DB::table('rights_record')->where('object_id', $io2)->exists());
    }

    public function test_lists_come_from_the_dropdown_manager(): void
    {
        [, $slug] = $this->record();
        foreach (['rights_basis', 'copyright_status', 'act_type', 'restriction_type', 'embargo_type', 'embargo_reason'] as $taxonomy) {
            DB::table('ahg_dropdown')->insert([
                'taxonomy' => $taxonomy, 'taxonomy_label' => $taxonomy, 'code' => 'zz_'.$taxonomy,
                'label' => 'ZZ Option '.$taxonomy, 'sort_order' => 999, 'is_active' => 1,
            ]);
        }
        $edit = $this->actingAs($this->user)->get("/$slug/ext-rights/add")->assertOk();
        foreach (['rights_basis', 'copyright_status', 'act_type', 'restriction_type'] as $t) {
            $edit->assertSee('ZZ Option '.$t);
        }
        $edit->assertSee('Donor Agreement');
        $embargo = $this->actingAs($this->user)->get("/$slug/ext-rights/embargo")->assertOk();
        $embargo->assertSee('ZZ Option embargo_type')->assertSee('ZZ Option embargo_reason');
        $this->actingAs($this->user)->get('/ext-rights-admin/batch')->assertOk()
            ->assertSee('ZZ Option embargo_type')->assertSee('ZZ Option embargo_reason');

        // A code from the list is accepted on save; a code not in the list is refused.
        $this->actingAs($this->user)->post("/$slug/ext-rights/add", ['basis' => 'zz_rights_basis'])->assertRedirect(route('ext-rights.index', $slug));
        $this->actingAs($this->user)->post("/$slug/ext-rights/add", ['basis' => 'not_a_basis'])->assertSessionHasErrors('basis');
    }

    public function test_rights_information_edit_link_opens_the_editor(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->user)->get("/extended-rights/$slug/edit")->assertRedirect(route('ext-rights.add', $slug));
        $rid = (int) DB::table('rights_record')->insertGetId(['object_id' => $io, 'basis' => 'copyright', 'is_primary' => 1, 'created_at' => now()]);
        $this->actingAs($this->user)->get("/extended-rights/$slug/edit")->assertRedirect(route('ext-rights.edit', [$slug, $rid]));
        $this->actingAs($this->user)->get("/extended-rights/$slug/view")->assertOk()
            ->assertSee(route('extended-rights.edit', $slug), false);
    }

    public function test_record_page_short_form_keeps_basis_and_reopens_the_right_labels(): void
    {
        [$io, $slug] = $this->record();
        $this->actingAs($this->user)->post("/$slug/ext-rights/add", $this->fullPost());
        $id = (int) DB::table('rights_record')->where('object_id', $io)->value('id');
        DB::table('rights_record')->where('id', $id)->update(['basis' => 'donor']);
        $wg = (int) DB::table('icip_tk_label_type')->where('code', 'tk_wg')->value('id');
        DB::table('icip_tk_label')->insert(['information_object_id' => $io, 'label_type_id' => $wg]);

        // The short form ticks the labels the record carries (TK-CV, not TK-SR).
        $page = $this->actingAs($this->user)->get("/rights/extended/$slug")->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/id="tk_'.$this->legacyTk('TK-CV').'"\s+checked/', $page);
        $this->assertDoesNotMatchRegularExpression('/id="tk_'.$this->legacyTk('TK-SR').'"\s+checked/', $page);

        $this->actingAs($this->user)->post("/rights/extended/$slug/store", [
            'rights_note' => 'short form note', 'tk_label_ids' => [$this->legacyTk('TK-CV')],
        ])->assertRedirect();
        $row = DB::table('rights_record')->where('id', $id)->first();
        $this->assertSame('donor', $row->basis, 'the short form does not reset the basis');
        $this->assertSame('short form note', DB::table('rights_record_i18n')->where('id', $id)->value('rights_note'));
        $types = DB::table('icip_tk_label')->where('information_object_id', $io)->pluck('label_type_id')->map(fn ($v) => (int) $v)->all();
        $this->assertContains($wg, $types, 'a label the form cannot show is kept');
        $this->assertContains((int) DB::table('icip_tk_label_type')->where('code', 'tk_cs')->value('id'), $types);
        $this->assertNotContains((int) DB::table('icip_tk_label_type')->where('code', 'tk_a')->value('id'), $types, 'unticked label removed');
    }

    public function test_admin_remove_takes_off_the_label_listed(): void
    {
        [$io] = $this->record();
        $a = (int) DB::table('icip_tk_label_type')->where('code', 'tk_a')->value('id');
        $cs = (int) DB::table('icip_tk_label_type')->where('code', 'tk_cs')->value('id');
        DB::table('icip_tk_label')->insert([['information_object_id' => $io, 'label_type_id' => $a], ['information_object_id' => $io, 'label_type_id' => $cs]]);

        $this->actingAs($this->user)->post('/ext-rights-admin/tk-labels/remove', ['object_id' => $io, 'label_id' => $cs])->assertSessionHas('success');
        $this->assertSame([$a], DB::table('icip_tk_label')->where('information_object_id', $io)->pluck('label_type_id')->map(fn ($v) => (int) $v)->all());
    }

    public function test_a_save_adds_label_types_only_for_labels_ticked(): void
    {
        [, $slug] = $this->record();
        $before = DB::table('icip_tk_label_type')->count();
        $this->actingAs($this->user)->get("/$slug/ext-rights/add")->assertOk();
        $this->actingAs($this->user)->post("/$slug/ext-rights/add", ['basis' => 'copyright', 'tk_labels_present' => '1', 'tk_label_ids' => [$this->legacyTk('TK-A')]]);
        $this->assertSame($before, DB::table('icip_tk_label_type')->count(), 'reading the form or ticking a mapped label creates no type');
    }
}
