<?php

/**
 * heratio#1854 - community and Indigenous vocabularies alongside standard
 * subject headings, ICIP-aware.
 *
 * A community scheme is an ordinary taxonomy (its concepts are ordinary terms,
 * so indexing, browse and SKOS export keep working) plus a row here naming the
 * community, its custodian and contact. The rest:
 *
 * ahg_vocab_scheme     the taxonomy, the community, custodian and contact
 * ahg_vocab_member     community members and custodians of a scheme
 * ahg_vocab_label      labels in the community's own languages (any language
 *                      code, not only the site's interface languages)
 * ahg_vocab_note       scope, definition and history notes
 * ahg_vocab_mapping    SKOS mappings between terms (exactMatch, closeMatch,
 *                      broadMatch, narrowMatch, relatedMatch)
 * ahg_vocab_condition  ICIP conditions on a term, label or note
 * ahg_vocab_proposal   proposed terms, labels, notes and mappings, with the
 *                      decision, who made it and when; never deleted
 *
 * Coded values come from the Dropdown Manager; the columns are VARCHAR,
 * never ENUM. Re-running is safe.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const DROPDOWNS = [
        'vocab_mapping_relation' => ['Vocabulary Mapping Relation', [
            'exactMatch' => 'Exact match', 'closeMatch' => 'Close match', 'broadMatch' => 'Broader match',
            'narrowMatch' => 'Narrower match', 'relatedMatch' => 'Related match',
        ]],
        // Codes are the restricting access conditions TermProtocolService knows.
        'vocab_icip_condition' => ['Vocabulary ICIP Condition', [
            'restricted' => 'Restricted to the community', 'sacred_secret' => 'Sacred or secret',
            'gendered' => 'Gendered knowledge', 'seasonal' => 'Seasonal knowledge', 'community_voice' => 'Community voice only',
        ]],
        'vocab_label_type' => ['Vocabulary Label Type', ['pref' => 'Preferred label', 'alt' => 'Alternative label', 'hidden' => 'Hidden label (search only)']],
        'vocab_note_type' => ['Vocabulary Note Type', ['scope' => 'Scope note', 'definition' => 'Definition', 'history' => 'History note']],
        'vocab_member_role' => ['Vocabulary Member Role', ['member' => 'Community member', 'custodian' => 'Community custodian']],
        'vocab_proposal_status' => ['Vocabulary Proposal Status', ['pending' => 'Waiting for review', 'approved' => 'Approved', 'rejected' => 'Rejected']],
        'vocab_proposal_kind' => ['Vocabulary Proposal Kind', ['term' => 'New term', 'label' => 'Label', 'note' => 'Note', 'mapping' => 'Mapping']],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ahg_vocab_scheme')) {
            Schema::create('ahg_vocab_scheme', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('taxonomy_id')->unique();
                $t->string('community_name', 255);
                $t->integer('icip_community_id')->nullable()->index();
                $t->unsignedInteger('custodian_user_id')->nullable();
                $t->string('contact_name', 255)->nullable();
                $t->string('contact_email', 255)->nullable();
                $t->string('languages', 255)->nullable();
                $t->text('description')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('ahg_vocab_member')) {
            Schema::create('ahg_vocab_member', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('scheme_id');
                $t->unsignedInteger('user_id')->index();
                $t->string('role', 30)->default('member');
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
                $t->unique(['scheme_id', 'user_id'], 'ahg_vocab_member_unique');
            });
        }
        if (! Schema::hasTable('ahg_vocab_label')) {
            Schema::create('ahg_vocab_label', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('term_id')->index();
                $t->string('label', 500); // 500 x 4 bytes fits the 3072-byte index limit on a fresh install
                $t->string('language', 16)->nullable();
                $t->string('label_type', 20)->default('alt');
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
                $t->index('label', 'ahg_vocab_label_label');
            });
        }
        if (! Schema::hasTable('ahg_vocab_note')) {
            Schema::create('ahg_vocab_note', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('term_id')->index();
                $t->string('note_type', 20)->default('scope');
                $t->string('language', 16)->nullable();
                $t->text('content');
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('ahg_vocab_mapping')) {
            Schema::create('ahg_vocab_mapping', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('source_term_id')->index();
                $t->integer('target_term_id')->index();
                $t->string('relation', 20);
                $t->text('note')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
                $t->unique(['source_term_id', 'target_term_id', 'relation'], 'ahg_vocab_mapping_unique');
            });
        }
        if (! Schema::hasTable('ahg_vocab_condition')) {
            Schema::create('ahg_vocab_condition', function (Blueprint $t) {
                $t->increments('id');
                $t->string('target_type', 10);
                $t->integer('target_id');
                $t->string('access_condition', 32);
                $t->integer('icip_community_id')->nullable();
                $t->date('start_date')->nullable();
                $t->date('end_date')->nullable();
                $t->text('note')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
                $t->index(['target_type', 'target_id'], 'ahg_vocab_condition_target');
            });
        }
        if (! Schema::hasTable('ahg_vocab_proposal')) {
            Schema::create('ahg_vocab_proposal', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('scheme_id')->index();
                $t->string('kind', 20);
                $t->json('payload');
                $t->string('status', 20)->default('pending')->index();
                $t->unsignedInteger('proposed_by')->nullable();
                $t->dateTime('proposed_at')->nullable();
                $t->unsignedInteger('decided_by')->nullable();
                $t->dateTime('decided_at')->nullable();
                $t->text('decision_note')->nullable();
                $t->unsignedInteger('result_id')->nullable();
                $t->timestamps();
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            foreach (self::DROPDOWNS as $taxonomy => [$taxLabel, $values]) {
                $i = 10;
                foreach ($values as $code => $label) {
                    if (! DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('code', $code)->exists()) {
                        $rows[] = ['taxonomy' => $taxonomy, 'taxonomy_label' => $taxLabel, 'taxonomy_section' => 'term',
                            'code' => $code, 'label' => $label, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                    }
                    $i += 10;
                }
            }
            if ($rows) {
                DB::table('ahg_dropdown')->insert($rows);
            }
        }
    }

    public function down(): void
    {
        foreach (['ahg_vocab_proposal', 'ahg_vocab_condition', 'ahg_vocab_mapping', 'ahg_vocab_note', 'ahg_vocab_label', 'ahg_vocab_member', 'ahg_vocab_scheme'] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', array_keys(self::DROPDOWNS))->delete();
        }
    }
};
