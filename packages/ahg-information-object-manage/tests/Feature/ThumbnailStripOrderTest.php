<?php

/**
 * ThumbnailStripOrderTest - the record page's strip of child thumbnails follows
 * the order of the record tree (lft), not the order the records were created in.
 * A page moved to the front of a scrapbook must show first in the strip too.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgCore\Services\DisclosureGate;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ThumbnailStripOrderTest extends TestCase
{
    use DatabaseTransactions;

    public function test_strip_follows_the_tree_order_not_the_creation_order(): void
    {
        $base = (int) DB::table('information_object')->max('rgt') + 100;
        $book = $this->record('Strip order scrapbook', 1, 'strip-order-test-scrapbook', $base, $base + 9);
        // Created in the order P1, P2, P3, cover; the cover sits first in the tree.
        $this->page('Page 1', $book, $base + 3);
        $this->page('Page 2', $book, $base + 5);
        $this->page('Page 3', $book, $base + 7);
        $this->page('Cover', $book, $base + 1);

        $res = $this->get('/strip-order-test-scrapbook');
        $res->assertOk();
        $html = $res->getContent();
        $at = array_map(fn ($t) => strpos($html, "strip-$t.jpg"), ['Cover', 'Page 1', 'Page 2', 'Page 3']);
        $this->assertNotContains(false, $at, 'every page thumbnail is in the strip');
        $sorted = $at;
        sort($sorted);
        $this->assertSame($sorted, $at, 'the strip shows Cover, Page 1, Page 2, Page 3 in that order');
    }

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(string $title, ?int $parent, string $slug, int $lft, int $rgt): int
    {
        $id = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'parent_id' => $parent, 'lft' => $lft, 'rgt' => $rgt]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('status')->insert(['id' => $this->obj('QubitStatus'), 'object_id' => $id, 'type_id' => DisclosureGate::STATUS_TYPE_PUBLICATION, 'status_id' => DisclosureGate::STATUS_PUBLISHED]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return $id;
    }

    private function page(string $title, int $book, int $lft): void
    {
        $id = $this->record($title, $book, 'strip-order-test-'.strtolower(str_replace(' ', '-', $title)), $lft, $lft + 1);
        DB::table('digital_object')->insert(['id' => $this->obj('QubitDigitalObject'), 'object_id' => $id, 'usage_id' => 142, 'name' => "strip-$title.jpg", 'path' => "/uploads/r/test/$id/"]);
    }
}
