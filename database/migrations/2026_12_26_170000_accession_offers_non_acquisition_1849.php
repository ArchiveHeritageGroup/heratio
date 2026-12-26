<?php

/**
 * heratio#1849 - declined offers and appraisal-out decisions as records.
 *
 * accession_offer  one row per offer made to the archive (kind = offer), and
 *                  one per appraisal-out decision inside an accepted accession
 *                  (kind = appraisal_out). Who offered what and when, the
 *                  outcome, the reason and the decision-maker, the appraisal
 *                  criteria used (JSON, from an appraisal template), the
 *                  accession it became, and the disposal class that sets how
 *                  long the record itself is kept.
 *
 * Outcomes and reasons come from the Dropdown Manager (accession_offer_outcome,
 * accession_offer_reason); the columns are VARCHAR, never ENUM. A declined or
 * referred outcome needs a reason and a decision-maker: the service refuses
 * to save it otherwise.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMIES = ['accession_offer_outcome', 'accession_offer_reason'];

    public function up(): void
    {
        if (! Schema::hasTable('accession_offer')) {
            Schema::create('accession_offer', function (Blueprint $t) {
                $t->increments('id');
                $t->string('reference', 50)->unique();
                $t->string('kind', 20)->default('offer');
                $t->integer('donor_id')->nullable()->index();
                $t->string('offered_by', 255)->nullable();
                $t->text('description');
                $t->string('extent', 255)->nullable();
                $t->string('material_dates', 255)->nullable();
                $t->date('date_offered')->nullable()->index();
                $t->string('outcome', 30)->nullable()->index();
                $t->string('reason', 40)->nullable()->index();
                $t->text('reason_note')->nullable();
                $t->string('referred_to', 255)->nullable();
                $t->unsignedInteger('decided_by')->nullable();
                $t->dateTime('decided_at')->nullable();
                $t->json('criteria')->nullable();
                $t->integer('accession_id')->nullable()->index();
                $t->unsignedBigInteger('disposal_class_id')->nullable();
                $t->date('disposal_due')->nullable();
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $add = function (string $tax, string $label, array $codes) use (&$rows) {
                $i = 10;
                foreach ($codes as $code => $name) {
                    $rows[] = ['taxonomy' => $tax, 'taxonomy_label' => $label, 'taxonomy_section' => 'accession', 'code' => $code,
                        'label' => $name, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                    $i += 10;
                }
            };
            $add('accession_offer_outcome', 'Offer Outcome', [
                'accepted' => 'Accepted', 'accepted_part' => 'Accepted in part', 'declined' => 'Declined',
                'referred' => 'Referred to another repository', 'withdrawn' => 'Withdrawn by the donor',
            ]);
            $add('accession_offer_reason', 'Offer Decision Reason', [
                'out_of_scope' => 'Outside the collecting policy', 'duplicate' => 'Already held or duplicated',
                'low_value' => 'Low evidential or research value', 'condition' => 'Condition or preservation risk',
                'rights' => 'Rights or access restrictions cannot be met', 'resources' => 'No space or resources to care for it',
                'better_home' => 'Better held elsewhere', 'other' => 'Other (see note)',
            ]);
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accession_offer');
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', self::TAXONOMIES)->delete();
        }
    }
};
