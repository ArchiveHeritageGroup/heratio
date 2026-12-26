<?php

/**
 * heratio#1851 - decision records: the records of decisions other systems make.
 *
 * decision_system   a registered decision system (one external application
 *                   that screens, approves or refuses), the body that runs it,
 *                   the authority it acts under, the period allowed for a
 *                   decision, the disposal class its records fall under, and
 *                   optionally the archival series that holds them.
 * decision_request  one row per request received (intake), so a request with
 *                   no decision after the period allowed can be found.
 * decision_record   one row per decision: the classified outcome, versions,
 *                   human step, the full captured record (content, canonical
 *                   JSON) and its SHA-256, retention and disposal.
 * decision_receipt  the hash chain: every intake, decision and disposal event
 *                   canonicalised (RFC 8785), SHA-256 chained, Ed25519 signed.
 * decision_hold     legal holds on one request, one person's requests or a
 *                   whole system; an active hold blocks disposal.
 *
 * Outcome classes come from the Dropdown Manager (decision_outcome_class); the
 * metadata "kind" (merits, failure, no_decision) is what the reports group on.
 * Columns are VARCHAR, never ENUM. Idempotent: safe to run twice.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TAXONOMY = 'decision_outcome_class';

    public function up(): void
    {
        if (! Schema::hasTable('decision_system')) {
            Schema::create('decision_system', function (Blueprint $t) {
                $t->increments('id');
                $t->string('code', 64)->unique();
                $t->string('name', 255);
                $t->string('operator_name', 255);
                $t->text('description')->nullable();
                $t->text('authority');
                $t->unsignedInteger('decision_period_days')->default(30);
                $t->unsignedBigInteger('disposal_class_id')->nullable()->index();
                $t->integer('information_object_id')->nullable()->index();
                $t->unsignedBigInteger('api_key_id')->nullable()->index();
                $t->boolean('is_active')->default(true);
                $t->unsignedInteger('created_by')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('decision_request')) {
            Schema::create('decision_request', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedInteger('system_id')->index();
                $t->string('request_ref', 191);
                $t->string('subject_ref', 191)->index();
                $t->string('request_type', 100)->nullable();
                $t->dateTime('received_at')->index();
                $t->dateTime('due_at')->nullable()->index();
                $t->unsignedBigInteger('intake_receipt_id')->nullable();
                $t->integer('accession_id')->nullable()->index();
                $t->dateTime('handed_over_at')->nullable();
                $t->timestamps();
                $t->unique(['system_id', 'request_ref']);
            });
        }

        if (! Schema::hasTable('decision_record')) {
            Schema::create('decision_record', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->char('uuid', 36)->unique();
                $t->unsignedInteger('system_id')->index();
                $t->unsignedBigInteger('request_id')->unique();
                $t->string('outcome_class', 50)->index();
                $t->string('outcome_code', 100)->nullable();
                $t->dateTime('decided_at')->index();
                $t->boolean('human_involved')->index();
                $t->string('ruleset_version', 191)->nullable();
                $t->string('model_version', 191)->nullable();
                $t->string('config_version', 191)->nullable();
                $t->longText('content')->nullable();
                $t->char('content_sha256', 64);
                $t->unsignedBigInteger('receipt_id')->nullable();
                $t->unsignedBigInteger('disposal_class_id')->nullable()->index();
                $t->date('retention_until')->nullable()->index();
                $t->dateTime('disposed_at')->nullable();
                $t->unsignedInteger('disposed_by')->nullable();
                $t->text('disposal_reason')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('decision_receipt')) {
            Schema::create('decision_receipt', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedBigInteger('seq')->unique();
                $t->string('event', 20)->index();
                $t->unsignedBigInteger('request_id')->nullable()->index();
                $t->unsignedBigInteger('record_id')->nullable()->index();
                $t->string('ts', 30);
                $t->char('prev_hash', 64);
                $t->char('entry_hash', 64)->unique();
                $t->string('signature', 128);
                $t->string('kid', 32);
                $t->string('alg', 16);
                $t->unsignedSmallInteger('v');
                $t->longText('payload');
                $t->dateTime('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('decision_hold')) {
            Schema::create('decision_hold', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->unsignedInteger('system_id')->nullable()->index();
                $t->unsignedBigInteger('request_id')->nullable()->index();
                $t->string('subject_ref', 191)->nullable()->index();
                $t->text('reason');
                $t->unsignedInteger('placed_by');
                $t->dateTime('placed_at');
                $t->unsignedInteger('released_by')->nullable();
                $t->dateTime('released_at')->nullable();
                $t->text('release_reason')->nullable();
                $t->string('status', 20)->default('active')->index();
            });
        }

        $this->seedOutcomeClasses();
    }

    private function seedOutcomeClasses(): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $classes = [
            'approved' => ['Approved', 'merits', '#198754'],
            'approved_in_part' => ['Approved in part', 'merits', '#20c997'],
            'refused' => ['Refused on the merits', 'merits', '#dc3545'],
            'referred_to_human' => ['Referred for a human decision', 'merits', '#0d6efd'],
            'system_failure' => ['System failure (fell back to a default outcome)', 'failure', '#fd7e14'],
            'not_decided' => ['Not decided (lapsed, timed out or abandoned)', 'no_decision', '#6c757d'],
            'withdrawn' => ['Withdrawn by the requester', 'no_decision', '#adb5bd'],
        ];
        $order = 10;
        foreach ($classes as $code => [$label, $kind, $colour]) {
            $exists = DB::table('ahg_dropdown')->where('taxonomy', self::TAXONOMY)->where('code', $code)->exists();
            if (! $exists) {
                DB::table('ahg_dropdown')->insertOrIgnore([
                    'taxonomy' => self::TAXONOMY, 'taxonomy_label' => 'Decision Outcome Class',
                    'taxonomy_section' => 'records', 'code' => $code, 'label' => $label, 'color' => $colour,
                    'sort_order' => $order, 'is_active' => 1, 'metadata' => json_encode(['kind' => $kind]),
                    'created_at' => now(),
                ]);
            }
            $order += 10;
        }
    }

    public function down(): void
    {
        foreach (['decision_hold', 'decision_receipt', 'decision_record', 'decision_request', 'decision_system'] as $table) {
            Schema::dropIfExists($table);
        }
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', self::TAXONOMY)->delete();
        }
    }
};
