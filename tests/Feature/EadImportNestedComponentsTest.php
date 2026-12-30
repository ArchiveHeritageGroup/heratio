<?php

/**
 * ahg:ead-import keeps every level of components, numbered or not, in the
 * right parent (29 December 2026: ArchivesSpace EAD lost everything below the
 * first level). A dry run counts the same tree without writing.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class EadImportNestedComponentsTest extends TestCase
{
    use DatabaseTransactions;

    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $tag = 'eadnest'.bin2hex(random_bytes(4));
        $this->file = tempnam(sys_get_temp_dir(), 'ead').'.xml';
        file_put_contents($this->file, <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<ead xmlns="urn:isbn:1-931666-22-9"><eadheader><eadid>{$tag}</eadid></eadheader>
<archdesc level="collection"><did><unittitle>{$tag} fonds</unittitle><unitid>{$tag}</unitid></did>
<dsc>
  <c01 level="series"><did><unittitle>{$tag} series</unittitle></did>
    <c02 level="file"><did><unittitle>{$tag} file</unittitle></did>
      <c03 level="item"><did><unittitle>{$tag} item</unittitle><unitid>{$tag}-1</unitid></did></c03>
    </c02>
  </c01>
  <c level="series"><did><unittitle>{$tag} second</unittitle></did>
    <c level="file"><did><unittitle>{$tag} second file</unittitle></did></c>
  </c>
</dsc></archdesc></ead>
XML);
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    private function idOf(string $suffix): ?int
    {
        $tag = basename((string) DB::table('information_object')->where('identifier', 'like', 'eadnest%')->whereNull('parent_id')->orderByDesc('id')->value('identifier'));

        return DB::table('information_object_i18n')->where('title', "{$tag} {$suffix}")->value('id');
    }

    public function test_every_level_is_imported_under_its_own_parent(): void
    {
        $this->artisan('ahg:ead-import', ['--source' => $this->file])
            ->expectsOutputToContain('created=1 children=5')->assertSuccessful();

        $parent = fn (string $s) => DB::table('information_object')->where('id', $this->idOf($s))->value('parent_id');
        $this->assertSame($this->idOf('fonds'), $parent('series'));
        $this->assertSame($this->idOf('series'), $parent('file'));
        $this->assertSame($this->idOf('file'), $parent('item'));
        $this->assertSame($this->idOf('fonds'), $parent('second'));
        $this->assertSame($this->idOf('second'), $parent('second file'));
    }

    public function test_a_dry_run_counts_the_whole_tree_and_writes_nothing(): void
    {
        $before = DB::table('information_object')->count();
        $this->artisan('ahg:ead-import', ['--source' => $this->file, '--dry-run' => true])
            ->expectsOutputToContain('created=1 children=5')->assertSuccessful();
        $this->assertSame($before, DB::table('information_object')->count());
    }
}
