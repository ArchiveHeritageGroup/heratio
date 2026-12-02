<?php

/**
 * BookReaderTest - the walkthrough book reader: which placed objects open as a book,
 * and which pages a visitor is shown.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\MasterAccess;
use AhgExhibition\Services\ExhibitionSpaceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookReaderTest extends TestCase
{
    use DatabaseTransactions;

    private ExhibitionSpaceService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new ExhibitionSpaceService;
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();   // the protect-originals test changes a cached setting
        parent::tearDown();
    }

    public function test_desk_object_linked_to_a_scrapbook_opens_its_published_pages_in_order(): void
    {
        [$space, $placement, $book] = $this->deskWithLinkedBook();

        $this->assertSame($book, $this->svc->bookRecordId($this->placedRecord($placement)));
        $res = $this->svc->getBookPages($this->svc->getById($space), $placement);

        $this->assertNotNull($res);
        $this->assertSame(['Page 1', 'Page 2', 'Page 3'], array_column($res['pages'], 'title'));   // the draft page 4 is left out
        $this->assertStringEndsWith('p1.jpg', $res['pages'][0]['image_url']);
        $this->assertSame('/book-reader-test-scrapbook', $res['record_url']);
    }

    public function test_the_json_endpoint_serves_the_pages_and_hides_other_buildings(): void
    {
        [$space, $placement] = $this->deskWithLinkedBook();
        $slug = $this->svc->getById($space)->slug;

        $this->getJson("/exhibition-space/{$slug}/book/{$placement}")->assertOk()->assertJsonCount(3, 'pages');

        $other = $this->svc->create(['name' => 'Another building']);
        $otherSlug = $this->svc->getById($other)->slug;
        $this->getJson("/exhibition-space/{$otherSlug}/book/{$placement}")->assertNotFound();
    }

    public function test_an_object_with_no_pages_is_not_a_book(): void
    {
        $space = $this->svc->create(['name' => 'Plain room']);
        $io = $this->record('Lone object');
        $placement = $this->place($space, $io);

        $this->assertNull($this->svc->bookRecordId($io));
        $this->assertNull($this->svc->getBookPages($this->svc->getById($space), $placement));
    }

    public function test_pages_carry_the_original_image_unless_originals_are_protected(): void
    {
        $space = $this->svc->create(['name' => 'Album room']);
        $album = $this->record('Album');
        foreach ([1, 2] as $n) {
            $pg = $this->record("Leaf $n", $album, null, $n * 10);
            $m = $this->obj('QubitDigitalObject');
            DB::table('digital_object')->insert(['id' => $m, 'object_id' => $pg, 'usage_id' => 140, 'mime_type' => 'image/jpeg', 'name' => "master_l$n.jpg", 'path' => "/uploads/r/test/$pg/"]);
            DB::table('digital_object')->insert(['id' => $this->obj('QubitDigitalObject'), 'object_id' => $pg, 'parent_id' => $m, 'usage_id' => 141, 'name' => "reference_l$n.jpg", 'path' => "/uploads/r/test/$pg/"]);
        }
        $placement = $this->place($space, $album);
        $pages = fn () => $this->svc->getBookPages($this->svc->getById($space), $placement)['pages'];

        $this->assertStringEndsWith('reference_l1.jpg', $pages()[0]['image_url']);
        $this->assertStringEndsWith('master_l1.jpg', $pages()[0]['full_url']);

        AhgSettingsService::set(MasterAccess::SETTING, '1');   // "Protect originals": a visitor gets the preview only
        AhgSettingsService::clearCache();
        $this->assertNull($pages()[0]['full_url']);
    }

    /** @return array{0:int,1:int,2:int} space id, placement id of the desk object, scrapbook record id */
    private function deskWithLinkedBook(): array
    {
        $space = $this->svc->create(['name' => 'Book reader study']);
        $book = $this->record('Scrapbook', null, 'book-reader-test-scrapbook');
        foreach ([1, 2, 3, 4] as $n) {
            $pg = $this->record("Page $n", $book, null, $n * 10, $n < 4);
            $this->image($pg, "p$n.jpg");
        }
        $desk = $this->record('Newspaper open on the desk');
        $this->relate($desk, $book);

        return [$space, $this->place($space, $desk), $book];
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $title, ?int $parent = null, ?string $slug = null, int $lft = 0, bool $published = true): int
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'parent_id' => $parent, 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('status')->insert(['id' => $this->obj('QubitStatus'), 'object_id' => $id, 'type_id' => DisclosureGate::STATUS_TYPE_PUBLICATION,
            'status_id' => $published ? DisclosureGate::STATUS_PUBLISHED : DisclosureGate::STATUS_PUBLISHED - 1]);
        if ($slug) {
            DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        }

        return $id;
    }

    private function image(int $io, string $name): void
    {
        $id = $this->obj('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $id, 'object_id' => $io, 'usage_id' => 141, 'name' => $name, 'path' => "/uploads/r/test/$io/"]);
    }

    private function relate(int $subject, int $object): void
    {
        $id = $this->obj('QubitRelation');
        DB::table('relation')->insert(['id' => $id, 'source_culture' => 'en', 'subject_id' => $subject, 'object_id' => $object, 'type_id' => 176]);
    }

    private function place(int $space, int $io): int
    {
        return (int) DB::table('ahg_exhibition_placement')->insertGetId(['exhibition_space_id' => $space, 'information_object_id' => $io, 'size_units_used' => 0]);
    }

    private function placedRecord(int $placement): int
    {
        return (int) DB::table('ahg_exhibition_placement')->where('id', $placement)->value('information_object_id');
    }
}
