<?php

/**
 * EadImportElementsTest - ahg:ead-import carries dates, extents, creators,
 * subjects, places, genres and digital object links into the description,
 * and the dry run counts each one (heratio#1868). Before 1.182.54 the
 * command kept only titles and three notes, so a move from ArchivesSpace
 * lost all of them without a warning.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EadImportElementsTest extends TestCase
{
    use DatabaseTransactions;

    private string $file;

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tag = $tag = 'eadel'.bin2hex(random_bytes(4));
        // An existing subject term, so the import matches it rather than adding one.
        $this->subjectId = $this->existingTerm(35);
        $subject = $this->subjectId
            ? DB::table('term_i18n')->where('id', $this->subjectId)->where('culture', 'en')->value('name')
            : "{$tag} Subject"; // an empty test database has no subject terms to match
        $this->file = tempnam(sys_get_temp_dir(), 'ead').'.xml';
        file_put_contents($this->file, <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ead xmlns="urn:isbn:1-931666-22-9" xmlns:xlink="http://www.w3.org/1999/xlink"><eadheader><eadid>{$tag}</eadid></eadheader>
<archdesc level="collection"><did>
  <unittitle>{$tag} fonds</unittitle><unitid>{$tag}</unitid>
  <unitdate normal="1920/1935">1920-1935</unitdate>
  <physdesc><extent>3 linear metres</extent></physdesc>
  <origination><persname>{$tag} Creator</persname></origination>
</did>
<controlaccess><subject>{$subject}</subject><geogname>{$tag} Place</geogname><genreform>{$tag} Genre</genreform></controlaccess>
<dsc>
  <c01 level="file"><did><unittitle>{$tag} file</unittitle><unitdate normal="1921-03">March 1921</unitdate>
    <dao xlink:href="https://example.org/{$tag}.jpg"/></did></c01>
</dsc></archdesc></ead>
XML);
    }

    private ?int $subjectId = null;

    private function existingTerm(int $taxonomyId): ?int
    {
        return DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')
            ->where('term.taxonomy_id', $taxonomyId)->where('term_i18n.culture', 'en')
            ->whereNotNull('term_i18n.name')->where('term_i18n.name', '!=', '')
            ->value('term.id');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    private function idOf(string $suffix): ?int
    {
        return DB::table('information_object_i18n')->where('title', "{$this->tag} {$suffix}")->value('id');
    }

    public function test_each_element_round_trips_into_the_description(): void
    {
        $this->artisan('ahg:ead-import', ['--source' => $this->file])
            ->expectsOutputToContain('created=1 children=1')->assertSuccessful();

        $fonds = $this->idOf('fonds');
        $file = $this->idOf('file');
        $this->assertNotNull($fonds);
        $this->assertSame($fonds, (int) DB::table('information_object')->where('id', $file)->value('parent_id'));

        // Extent
        $this->assertSame('3 linear metres', DB::table('information_object_i18n')->where('id', $fonds)->value('extent_and_medium'));

        // Dates and creator, on a creation event
        $event = DB::table('event as e')->join('event_i18n as ei', 'ei.id', '=', 'e.id')
            ->where('e.object_id', $fonds)->select('e.start_date', 'e.end_date', 'e.actor_id', 'ei.date')->first();
        $this->assertNotNull($event);
        $this->assertSame('1920-01-01', $event->start_date);
        $this->assertSame('1935-12-31', $event->end_date);
        $this->assertSame('1920-1935', $event->date);
        $this->assertSame("{$this->tag} Creator", DB::table('actor_i18n')->where('id', $event->actor_id)->value('authorized_form_of_name'));
        $this->assertSame('1921-03-01', DB::table('event')->where('object_id', $file)->value('start_date'));

        // Access points: the existing subject is matched, place and genre are linked
        $terms = DB::table('object_term_relation as r')->join('term', 'term.id', '=', 'r.term_id')
            ->join('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'term.id')->where('ti.culture', 'en'))
            ->where('r.object_id', $fonds)->pluck('ti.name', 'term.id')->all();
        if ($this->subjectId) {
            $this->assertArrayHasKey($this->subjectId, $terms, 'the existing subject term is reused');
        } else {
            $this->assertContains("{$this->tag} Subject", $terms);
        }
        $this->assertContains("{$this->tag} Place", $terms);
        $this->assertContains("{$this->tag} Genre", $terms);

        // Digital object link on the component
        $this->assertTrue(DB::table('digital_object')->where('object_id', $file)->exists(), 'dao link attached');
    }

    public function test_the_dry_run_counts_each_element_and_writes_nothing(): void
    {
        $before = DB::table('information_object')->count();
        $code = \Illuminate\Support\Facades\Artisan::call('ahg:ead-import', ['--source' => $this->file, '--dry-run' => true]);
        $out = \Illuminate\Support\Facades\Artisan::output();
        $this->assertSame(0, $code, $out);
        $this->assertStringContainsString('created=1 children=1', $out);
        $this->assertStringContainsString('descriptions with: dates=2 extents=1 creators=1 subjects=1 places=1 genres=1 names=0 digital_objects=1', $out);
        $this->assertSame($before, DB::table('information_object')->count());
    }
}
