<?php

/**
 * heratio#1855 - transfer offer and selection.
 *
 * A transferring body (a department) sends a manifest as an offer, with no
 * files. The archive decides per line (take on, do not take on, query); the
 * department sees each outcome; only the selected lines are packaged and
 * sent; the receipt is checked against the selection; the received lines
 * become one accession with an AIP. Lines not taken on go back to the
 * department's disposal queue.
 *
 *   transfer_body           a transferring body (department), its donor actor
 *                           and the API key bound to it
 *   transfer_body_officer   records officers who act for a body in the portal
 *   transfer_destination    where offers go (national, provincial, other),
 *                           and which packager builds the transfer; set up per
 *                           jurisdiction module, the core is neutral
 *   transfer_offer          one offer (manifest header) and its life cycle
 *   transfer_offer_line     one manifest line and the archive's decision on it
 *   transfer_receipt_issue  missing, unexpected and failed-checksum items found
 *                           on receipt, with the recorded resolution
 *
 * Statuses, decisions, issue kinds and destination levels come from the
 * Dropdown Manager; reasons for not taking a line on reuse the offer reasons
 * of heratio#1849 (accession_offer_reason). VARCHAR columns, never ENUM.
 * Idempotent: every create is guarded.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMIES = ['transfer_offer_status', 'transfer_line_decision', 'transfer_receipt_issue_kind', 'transfer_destination_level'];

    public const OFFICER_GROUP_SETTING = 'transfer_records_officer_group_id';

    public function up(): void
    {
        $this->tables();
        $this->dropdowns();
        $this->officerGroup();
    }

    private function tables(): void
    {
        if (! Schema::hasTable('transfer_body')) {
            Schema::create('transfer_body', function (Blueprint $t) {
                $t->increments('id');
                $t->string('code', 50)->unique();
                $t->string('name', 255);
                $t->integer('actor_id')->nullable();
                $t->string('jurisdiction', 20)->nullable();
                $t->unsignedInteger('api_key_id')->nullable()->index();
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('transfer_body_officer')) {
            Schema::create('transfer_body_officer', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('body_id');
                $t->integer('user_id')->index();
                $t->unique(['body_id', 'user_id']);
            });
        }
        if (! Schema::hasTable('transfer_destination')) {
            Schema::create('transfer_destination', function (Blueprint $t) {
                $t->increments('id');
                $t->string('code', 50)->unique();
                $t->string('name', 255);
                $t->string('level', 30)->default('national');
                $t->string('jurisdiction', 20)->nullable();
                $t->integer('repository_id')->nullable();
                $t->string('packager', 50)->default('manifest');
                $t->boolean('is_active')->default(true);
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('transfer_offer')) {
            Schema::create('transfer_offer', function (Blueprint $t) {
                $t->increments('id');
                $t->string('reference', 50)->unique();
                $t->string('external_reference', 100)->nullable();
                $t->unsignedInteger('body_id')->index();
                $t->unsignedInteger('destination_id')->nullable()->index();
                $t->string('title', 500);
                $t->text('description')->nullable();
                $t->text('custodial_history')->nullable();
                $t->text('rights_statement')->nullable();
                $t->string('disposal_authority', 255)->nullable();
                $t->string('status', 30)->default('submitted')->index();
                $t->string('channel', 20)->default('portal');
                $t->unsignedInteger('accession_offer_id')->nullable();
                $t->integer('accession_id')->nullable()->index();
                $t->integer('submitted_by')->nullable();
                $t->dateTime('submitted_at')->nullable();
                $t->integer('decided_by')->nullable();
                $t->dateTime('decided_at')->nullable();
                $t->date('transfer_due')->nullable();
                $t->string('package_path', 1000)->nullable();
                $t->string('package_sha256', 64)->nullable();
                $t->dateTime('packaged_at')->nullable();
                $t->dateTime('transmitted_at')->nullable();
                $t->integer('received_by')->nullable();
                $t->dateTime('received_at')->nullable();
                $t->integer('receipt_closed_by')->nullable();
                $t->dateTime('receipt_closed_at')->nullable();
                $t->integer('ingested_by')->nullable();
                $t->dateTime('ingested_at')->nullable();
                $t->unsignedBigInteger('aip_package_id')->nullable();
                $t->integer('description_id')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('transfer_offer_line')) {
            Schema::create('transfer_offer_line', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('offer_id')->index();
                $t->unsignedInteger('line_no');
                $t->string('reference', 255);
                $t->string('title', 1000);
                $t->string('date_range', 255)->nullable();
                $t->string('extent', 255)->nullable();
                $t->string('format', 255)->nullable();
                $t->string('disposal_authority', 255)->nullable();
                $t->string('schedule_code', 100)->nullable();
                $t->text('access_restrictions')->nullable();
                $t->text('condition_note')->nullable();
                $t->integer('information_object_id')->nullable();
                $t->unsignedBigInteger('disposal_class_id')->nullable();
                $t->string('decision', 20)->nullable()->index();
                $t->string('reason', 40)->nullable();
                $t->text('reason_note')->nullable();
                $t->integer('decided_by')->nullable();
                $t->dateTime('decided_at')->nullable();
                $t->text('department_answer')->nullable();
                $t->string('package_key', 255)->nullable();
                $t->string('package_sha256', 64)->nullable();
                $t->unsignedBigInteger('disposal_action_id')->nullable();
                $t->text('return_note')->nullable();
                $t->integer('description_id')->nullable();
                $t->timestamps();
                $t->unique(['offer_id', 'line_no']);
            });
        }
        if (! Schema::hasTable('transfer_receipt_issue')) {
            Schema::create('transfer_receipt_issue', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('offer_id')->index();
                $t->unsignedInteger('line_id')->nullable();
                $t->string('reference', 255);
                $t->string('kind', 20);
                $t->string('expected_sha256', 64)->nullable();
                $t->string('received_sha256', 64)->nullable();
                $t->text('resolution')->nullable();
                $t->integer('resolved_by')->nullable();
                $t->dateTime('resolved_at')->nullable();
                $t->timestamp('created_at')->nullable();
            });
        }
    }

    private function dropdowns(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $rows = [];
        $add = function (string $tax, string $label, array $codes) use (&$rows) {
            $i = 10;
            foreach ($codes as $code => $name) {
                $rows[] = ['taxonomy' => $tax, 'taxonomy_label' => $label, 'taxonomy_section' => 'transfer', 'code' => $code,
                    'label' => $name, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                $i += 10;
            }
        };
        $add('transfer_offer_status', 'Transfer Offer Status', [
            'submitted' => 'Submitted - awaiting selection', 'decided' => 'Selection sent to the department',
            'packaged' => 'Selected items packaged', 'transmitted' => 'Transferred - awaiting receipt',
            'received' => 'Received - checking against the selection', 'receipt_closed' => 'Receipt closed',
            'ingested' => 'Ingested', 'withdrawn' => 'Withdrawn by the department',
        ]);
        $add('transfer_line_decision', 'Transfer Line Decision', [
            'take' => 'Take on', 'decline' => 'Do not take on', 'query' => 'Query',
        ]);
        $add('transfer_receipt_issue_kind', 'Transfer Receipt Issue', [
            'missing' => 'Selected but not received', 'unexpected' => 'Received but not selected', 'checksum' => 'Checksum failed',
        ]);
        $add('transfer_destination_level', 'Transfer Destination Level', [
            'national' => 'National archive', 'provincial' => 'Provincial or state archive', 'other' => 'Other archive',
        ]);
        $existing = DB::table('ahg_dropdown')->whereIn('taxonomy', self::TAXONOMIES)->get(['taxonomy', 'code'])
            ->map(fn ($r) => $r->taxonomy.'|'.$r->code)->all();
        $rows = array_values(array_filter($rows, fn ($r) => ! in_array($r['taxonomy'].'|'.$r['code'], $existing, true)));
        if ($rows) {
            DB::table('ahg_dropdown')->insert($rows);
        }
    }

    /** The portal role: an ACL group for departmental records officers, found again by a setting. */
    private function officerGroup(): void
    {
        if (! Schema::hasTable('acl_group') || ! Schema::hasTable('ahg_settings')) {
            return;
        }
        $id = DB::table('ahg_settings')->where('setting_key', self::OFFICER_GROUP_SETTING)->value('setting_value');
        if ($id && DB::table('acl_group')->where('id', (int) $id)->exists()) {
            return;
        }
        $id = (int) DB::table('acl_group')->insertGetId(['parent_id' => 99, 'created_at' => now(), 'updated_at' => now(), 'source_culture' => 'en', 'serial_number' => 0]);
        DB::table('acl_group_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => 'departmental records officer',
            'description' => 'Submits transfer offers for the transferring bodies the user is an officer of, and sees the archive\'s decisions (heratio#1855).']);
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => self::OFFICER_GROUP_SETTING], ['setting_value' => (string) $id, 'setting_group' => 'transfer']);
    }

    public function down(): void
    {
        foreach (['transfer_receipt_issue', 'transfer_offer_line', 'transfer_offer', 'transfer_destination', 'transfer_body_officer', 'transfer_body'] as $t) {
            Schema::dropIfExists($t);
        }
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', self::TAXONOMIES)->delete();
        }
    }
};
