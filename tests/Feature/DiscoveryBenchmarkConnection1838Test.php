<?php

namespace Tests\Feature;

use AhgDiscovery\Services\DiscoverySimulatedQueryService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * heratio#1838: the discovery benchmark read the old migration-source database
 * and failed once Heratio logged in with its own MySQL user. It must build its
 * queries from Heratio's own records.
 */
class DiscoveryBenchmarkConnection1838Test extends TestCase
{
    use DatabaseTransactions;

    public function test_title_queries_come_from_heratios_own_records(): void
    {
        $parent = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $parent, 'parent_id' => 1, 'source_culture' => 'en']);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        // The benchmark skips top-level records, so this one sits under a parent.
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Zebrafinch correspondence ledger 1838']);

        // Ask for as many title queries as there are eligible records, so the
        // benchmark's random sample cannot leave this one out on a full database.
        $eligible = DB::table('information_object as i')
            ->join('information_object_i18n as n', fn ($j) => $j->on('n.id', '=', 'i.id')->where('n.culture', 'en'))
            ->whereNotNull('n.title')->whereRaw('CHAR_LENGTH(n.title) BETWEEN 12 AND 80')->where('i.parent_id', '>', 1)
            ->count();
        $records = app(DiscoverySimulatedQueryService::class)->generate(['title' => $eligible, 'subject' => 0, 'scope_np' => 0, 'typo' => 0]);

        $mine = array_values(array_filter($records, fn ($r) => $r['expected_object_ids'] === [$id]));
        $this->assertCount(1, $mine, 'the inserted Heratio record is used as a known item');
        $this->assertSame('title', $mine[0]['query_type']);
        $this->assertStringStartsWith('Zebrafinch correspondence', $mine[0]['query_text']);
    }
}
