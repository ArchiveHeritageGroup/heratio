<?php

/**
 * heratio#1848 - mandates as linked entities (RiC-CM E17 Mandate).
 *
 * A mandate is a RiC rule (ric_rule) - the law, regulation, policy or
 * delegation under which a body acts. This adds its citation and a link to
 * its text, the 'delegation' rule type, and ahg_mandate_link, which links a
 * mandate to the agents it authorises and the functions it governs, each with
 * dates in force for that link. The ISAAR(CPF) 5.2.6 and ISDF 5.2.6 text
 * fields are not touched: they stay visible next to the links.
 *
 * The legacy `mandate` table (from the original core schema) is left alone;
 * no code path ever wrote to it.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ric_rule')) {
            Schema::table('ric_rule', function (Blueprint $t) {
                if (! Schema::hasColumn('ric_rule', 'citation')) {
                    $t->string('citation', 500)->nullable()->after('type_id');
                }
                if (! Schema::hasColumn('ric_rule', 'text_url')) {
                    $t->string('text_url', 1024)->nullable()->after('authority_uri');
                }
            });
        }

        if (! Schema::hasTable('ahg_mandate_link')) {
            Schema::create('ahg_mandate_link', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('rule_id')->index();
                $t->string('entity_type', 20);
                $t->integer('entity_id');
                $t->date('start_date')->nullable();
                $t->date('end_date')->nullable();
                $t->text('note')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
                $t->index(['entity_type', 'entity_id'], 'ahg_mandate_link_entity');
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->insertOrIgnore([
                'taxonomy' => 'ric_rule_type', 'taxonomy_label' => 'RiC Rule Type', 'taxonomy_section' => 'ric',
                'code' => 'delegation', 'label' => 'Delegation', 'sort_order' => 7, 'is_active' => 1, 'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_mandate_link');
        if (Schema::hasTable('ric_rule')) {
            Schema::table('ric_rule', function (Blueprint $t) {
                foreach (['citation', 'text_url'] as $c) {
                    if (Schema::hasColumn('ric_rule', $c)) {
                        $t->dropColumn($c);
                    }
                }
            });
        }
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', 'ric_rule_type')->where('code', 'delegation')->delete();
        }
    }
};
