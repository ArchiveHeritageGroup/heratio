<?php

/**
 * heratio#1847 - places: one model, dated name history, authority link.
 *
 * The place term (taxonomy 42) owns the place; its RiC place (ric_place,
 * term_id) is kept in step by PlaceService on every term save, so a place is
 * edited once. This adds:
 *
 * ahg_place_name       several names per place, each with language, type
 *                      (official, former, local, colonial, Indigenous,
 *                      variant), dates and a preferred flag
 * ahg_place_hierarchy  dated membership: a place can sit in different
 *                      districts at different times
 * ahg_place_authority  the authority match the archivist accepted (GeoNames,
 *                      Wikidata), with who accepted it and when
 *
 * Name types come from the Dropdown Manager (place_name_type); the columns
 * are VARCHAR, never ENUM. A RiC place is made for any place term that has
 * none yet.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMY = 'place_name_type';

    public function up(): void
    {
        if (! Schema::hasTable('ahg_place_name')) {
            Schema::create('ahg_place_name', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('term_id')->index();
                $t->string('name', 500);
                $t->string('language', 16)->nullable();
                $t->string('name_type', 30)->nullable();
                $t->date('start_date')->nullable();
                $t->date('end_date')->nullable();
                $t->boolean('is_preferred')->default(false);
                $t->text('note')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
                $t->index('name', 'ahg_place_name_name');
            });
        }
        if (! Schema::hasTable('ahg_place_hierarchy')) {
            Schema::create('ahg_place_hierarchy', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('term_id')->index();
                $t->integer('parent_term_id')->index();
                $t->date('start_date')->nullable();
                $t->date('end_date')->nullable();
                $t->text('note')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('ahg_place_authority')) {
            Schema::create('ahg_place_authority', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('term_id')->index();
                $t->string('source', 30);
                $t->string('external_id', 100)->nullable();
                $t->string('uri', 1024);
                $t->string('matched_name', 1024)->nullable();
                $t->decimal('latitude', 10, 7)->nullable();
                $t->decimal('longitude', 10, 7)->nullable();
                $t->unsignedInteger('accepted_by')->nullable();
                $t->dateTime('accepted_at')->nullable();
                $t->timestamps();
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $i = 10;
            foreach (['official' => 'Official', 'former' => 'Former', 'local' => 'Local', 'colonial' => 'Colonial',
                'indigenous' => 'Indigenous', 'variant' => 'Variant spelling'] as $code => $label) {
                $rows[] = ['taxonomy' => self::TAXONOMY, 'taxonomy_label' => 'Place Name Type', 'taxonomy_section' => 'term',
                    'code' => $code, 'label' => $label, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                $i += 10;
            }
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }

        // One model: every place term gets its RiC place.
        if (class_exists(\AhgTermTaxonomy\Services\PlaceService::class) && Schema::hasTable('ric_place')) {
            $svc = new \AhgTermTaxonomy\Services\PlaceService('en');
            $missing = DB::table('term')->where('taxonomy_id', 42)
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('ric_place')->whereColumn('ric_place.term_id', 'term.id'))
                ->pluck('id');
            foreach ($missing as $termId) {
                $svc->syncFromTerm((int) $termId);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_place_authority');
        Schema::dropIfExists('ahg_place_hierarchy');
        Schema::dropIfExists('ahg_place_name');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', self::TAXONOMY)->delete();
        }
    }
};
