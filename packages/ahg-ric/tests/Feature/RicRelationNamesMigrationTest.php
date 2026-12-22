<?php

/**
 * RicRelationNamesMigrationTest - the 22 December 2026 migration renames RiC
 * relation names that RiC-O 1.1 does not have, in stored relations and in the
 * relation types list, and leaves current names alone.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RicRelationNamesMigrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_old_relation_names_become_rico_1_1_names(): void
    {
        $relation = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('relation')->insert(['id' => $relation, 'subject_id' => 1, 'object_id' => 1, 'source_culture' => 'en']);
        DB::table('ric_relation_meta')->insert(['relation_id' => $relation, 'rico_predicate' => 'rico:includes', 'inverse_predicate' => 'rico:isIncludedIn']);
        $kept = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('relation')->insert(['id' => $kept, 'subject_id' => 1, 'object_id' => 1, 'source_culture' => 'en']);
        DB::table('ric_relation_meta')->insert(['relation_id' => $kept, 'rico_predicate' => 'rico:hasCreator', 'inverse_predicate' => 'rico:isCreatorOf']);
        $code = 'zz_test_'.uniqid();
        DB::table('ahg_dropdown')->insert([
            'taxonomy' => 'ric_relation_type', 'taxonomy_label' => 'RiC relation type', 'code' => $code, 'label' => 'test',
            'metadata' => json_encode(['predicate' => 'rico:isAssociatedWith', 'inverse' => 'rico:isAssociatedWith', 'domain' => 'x']),
        ]);

        (require base_path('database/migrations/2026_12_22_120000_ric_relation_names_to_rico_1_1.php'))->up();

        $meta = DB::table('ric_relation_meta')->whereIn('relation_id', [$relation, $kept])->orderBy('relation_id')->get();
        $this->assertSame(['rico:includesOrIncluded', 'rico:isOrWasIncludedIn'], [$meta[0]->rico_predicate, $meta[0]->inverse_predicate]);
        $this->assertSame(['rico:hasCreator', 'rico:isCreatorOf'], [$meta[1]->rico_predicate, $meta[1]->inverse_predicate]);
        $dropdown = json_decode(DB::table('ahg_dropdown')->where('code', $code)->value('metadata'), true);
        $this->assertEquals(['predicate' => 'rico:isRelatedTo', 'inverse' => 'rico:isRelatedTo', 'domain' => 'x'], $dropdown); // MySQL JSON reorders keys
    }
}
