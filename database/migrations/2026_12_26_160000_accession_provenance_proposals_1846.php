<?php

/**
 * heratio#1846 - accession provenance carried into the description.
 *
 * ahg_provenance_proposal  one proposal per description, accession and field
 *                          (archival_history = ISAD(G) 3.2.3, acquisition =
 *                          3.2.4), built from the accession's CAAIS custodial
 *                          history, source of material and acquisition method.
 *                          The archivist accepts, edits or declines it; the
 *                          decision, reviewer and time are kept. source_hash is
 *                          the hash of the proposed text when it was made, so a
 *                          later change to the accession flags the description
 *                          without overwriting it.
 *
 * Statuses come from the Dropdown Manager (provenance_proposal_status); the
 * column is VARCHAR, never ENUM.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMY = 'provenance_proposal_status';

    public function up(): void
    {
        if (! Schema::hasTable('ahg_provenance_proposal')) {
            Schema::create('ahg_provenance_proposal', function (Blueprint $t) {
                $t->increments('id');
                $t->integer('information_object_id')->index();
                $t->integer('accession_id')->index();
                $t->string('field', 40);
                $t->text('proposed_text');
                $t->char('source_hash', 40);
                $t->string('status', 20)->default('pending');
                $t->text('final_text')->nullable();
                $t->char('decided_hash', 40)->nullable();
                $t->unsignedInteger('decided_by')->nullable();
                $t->dateTime('decided_at')->nullable();
                $t->timestamps();
                $t->unique(['information_object_id', 'accession_id', 'field'], 'ahg_prov_prop_unique');
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $i = 10;
            foreach (['pending' => 'Waiting for review', 'accepted' => 'Accepted', 'edited' => 'Accepted with edits', 'declined' => 'Declined'] as $code => $label) {
                $rows[] = ['taxonomy' => self::TAXONOMY, 'taxonomy_label' => 'Provenance Proposal Status', 'taxonomy_section' => 'accession',
                    'code' => $code, 'label' => $label, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                $i += 10;
            }
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_provenance_proposal');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', self::TAXONOMY)->delete();
        }
    }
};
