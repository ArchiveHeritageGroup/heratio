<?php

/**
 * StorageLinkTypeTest - record-to-box links are written as 147 (has physical
 * object, box -> record) and the old 151 (record -> box) rows are still read.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgLabel\Services\BarcodeService;
use AhgStorageManage\Services\StorageService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StorageLinkTypeTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'link-admin-'.$id, 'email' => uniqid('link-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function record(string $title): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'LNK-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zz-link-rec-'.$id]);

        return [$id, 'zz-link-rec-'.$id];
    }

    private function box(string $name): array
    {
        $id = (new StorageService('en'))->create(['name' => $name]);

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug')];
    }

    private function legacyLink(int $recordId, int $boxId): int
    {
        $rel = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('relation')->insert(['id' => $rel, 'subject_id' => $recordId, 'object_id' => $boxId, 'type_id' => 151, 'source_culture' => 'en']);

        return $rel;
    }

    public function test_link_existing_and_create_new_write_type_147_box_to_record(): void
    {
        [$io, $ioSlug] = $this->record('ZZ Link Record');
        [$box] = $this->box('ZZ Link Box');
        $admin = $this->admin();

        $this->actingAs($admin)->post('/physicalobject/link-to/'.$ioSlug, ['action' => 'link_existing', 'physical_object_id' => $box])->assertRedirect();
        $this->actingAs($admin)->post('/physicalobject/link-to/'.$ioSlug, ['action' => 'link_existing', 'physical_object_id' => $box])->assertRedirect();
        $this->actingAs($admin)->post('/physicalobject/link-to/'.$ioSlug, ['action' => 'create_new', 'name' => 'ZZ New Box '.$io])->assertRedirect();

        $rows = DB::table('relation')->where('object_id', $io)->get();
        $this->assertCount(2, $rows, 'linking the same box twice must not add a second row');
        foreach ($rows as $row) {
            $this->assertSame(TermId::RELATION_HAS_PHYSICAL_OBJECT, (int) $row->type_id);
            $this->assertSame('QubitPhysicalObject', DB::table('object')->where('id', $row->subject_id)->value('class_name'));
        }
        $this->assertSame(0, DB::table('relation')->where('subject_id', $io)->where('type_id', 151)->count(), 'no new 151 rows');

        // The gallery-style reader (147, box -> record) sees both boxes.
        $this->assertCount(2, BarcodeService::boxesFor($io));
        $this->actingAs($admin)->get('/physicalobject/link-to/'.$ioSlug)->assertOk()->assertSee('ZZ Link Box')->assertSee('ZZ New Box '.$io);
    }

    public function test_old_151_links_are_still_read_and_can_be_unlinked(): void
    {
        [$io, $ioSlug] = $this->record('ZZ Legacy Record');
        [$box, $boxSlug] = $this->box('ZZ Legacy Box');
        $rel = $this->legacyLink($io, $box);
        $admin = $this->admin();

        $this->assertSame([$box], BarcodeService::boxesFor($io));
        $this->assertSame([$io], (new StorageService('en'))->getLinkedDescriptions($box)->pluck('id')->map(fn ($i) => (int) $i)->all());
        $this->actingAs($admin)->get('/physicalobject/link-to/'.$ioSlug)->assertOk()->assertSee('ZZ Legacy Box');
        $this->actingAs($admin)->get('/physicalobject/box-list?slug='.$boxSlug)->assertOk()->assertSee('ZZ Legacy Record');
        $this->actingAs($admin)->get('/physicalobject/'.$boxSlug.'/delete')->assertOk()->assertSee('ZZ Legacy Record');

        // Linking the same pair again does not add a 147 duplicate of the old row.
        $this->assertSame($rel, StorageService::linkRecordToBox($io, $box));

        $this->actingAs($admin)->post('/physicalobject/unlink/'.$rel)->assertRedirect('/physicalobject/link-to/'.$ioSlug);
        $this->assertFalse(DB::table('relation')->where('id', $rel)->exists());
        $this->assertSame([], BarcodeService::boxesFor($io));
    }

    public function test_unlink_refuses_a_relation_that_is_not_a_box_link(): void
    {
        [$io] = $this->record('ZZ Other Relation');
        [$other] = $this->record('ZZ Other Target');
        $rel = $this->legacyLink($io, $other); // a real "temporal" 151 row between two records

        $this->actingAs($this->admin())->post('/physicalobject/unlink/'.$rel)->assertNotFound();
        $this->assertTrue(DB::table('relation')->where('id', $rel)->exists());
    }

    public function test_the_record_page_and_accessions_show_boxes_linked_either_way(): void
    {
        $this->actingAs($this->admin());
        [$io, $ioSlug] = $this->record('ZZ record with boxes');
        [$newBox] = $this->box('ZZ new style box');
        [$oldBox] = $this->box('ZZ old style box');
        StorageService::linkRecordToBox($io, $newBox);
        $this->legacyLink($io, $oldBox);

        $page = $this->get('/'.$ioSlug);
        $page->assertOk();
        $page->assertSee('ZZ new style box');
        $page->assertSee('ZZ old style box');

        $acc = (int) DB::table('object')->insertGetId(['class_name' => 'QubitAccession', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('accession')->insert(['id' => $acc, 'identifier' => 'ZZ-ACC-'.$acc, 'source_culture' => 'en', 'created_at' => now(), 'updated_at' => now()]);
        StorageService::linkRecordToBox($acc, $newBox);
        $this->legacyLink($acc, $oldBox);
        $names = collect(app(\AhgAccessionManage\Services\AccessionService::class)->getPhysicalObjects($acc))->pluck('name')->all();
        $this->assertContains('ZZ new style box', $names);
        $this->assertContains('ZZ old style box', $names);
    }
}
