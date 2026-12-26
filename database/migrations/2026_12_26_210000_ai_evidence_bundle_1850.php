<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * heratio#1850 - provable archive.
 *
 *   ai_oversight_policy_version: every version of a per-service review policy,
 *     with its hash and the time it came into force, so an evidence bundle can
 *     state the policy in force on the date of each AI contribution. The live
 *     table keeps only the current state.
 *   ahg_dropdown ai_review_status: the review states the record AI history
 *     panel and the bundle name explicitly ("not reviewed" is a state, never a gap).
 *   ahg_settings (group ai_evidence): public panel, public bundle download and
 *     reviewer names for visitors. All default off.
 *
 * Idempotent: safe to run again.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ai_oversight_policy_version')) {
            Schema::create('ai_oversight_policy_version', function (Blueprint $t) {
                $t->bigIncrements('id');
                $t->string('service', 32);
                $t->json('policy_json');
                $t->char('policy_hash', 64);
                $t->dateTime('valid_from', 3);
                $t->dateTime('created_at', 3)->useCurrent();
                $t->index(['service', 'valid_from'], 'idx_policy_version_service_from');
            });
        }

        // The current state of each policy becomes its first recorded version.
        if (Schema::hasTable('ai_oversight_policy')) {
            foreach (DB::table('ai_oversight_policy')->get() as $p) {
                if (DB::table('ai_oversight_policy_version')->where('service', $p->service)->exists()) {
                    continue;
                }
                $policy = \AhgAiCompliance\Evidence\PolicyVersionService::canonical((array) $p);
                DB::table('ai_oversight_policy_version')->insert([
                    'service' => $p->service,
                    'policy_json' => json_encode($policy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    'policy_hash' => \AhgAiCompliance\Evidence\PolicyVersionService::hash($policy),
                    'valid_from' => $p->updated_at ?? $p->created_at ?? now(),
                    'created_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $now = now();
            foreach ([
                ['accepted', 'Accepted by a person', '#198754', 10],
                ['edited', 'Edited by a person', '#0d6efd', 20],
                ['rejected', 'Rejected by a person', '#dc3545', 30],
                ['accepted_no_review', 'Accepted without review under policy', '#fd7e14', 40],
                ['not_reviewed', 'Not reviewed', '#6c757d', 50],
                ['awaiting_review', 'Awaiting review', '#ffc107', 60],
            ] as [$code, $label, $color, $sort]) {
                if (DB::table('ahg_dropdown')->where('taxonomy', 'ai_review_status')->where('code', $code)->exists()) {
                    continue;
                }
                DB::table('ahg_dropdown')->insertOrIgnore([
                    'taxonomy' => 'ai_review_status', 'taxonomy_label' => 'AI review status', 'taxonomy_section' => 'ai',
                    'code' => $code, 'label' => $label, 'color' => $color, 'sort_order' => $sort,
                    'is_default' => 0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('ahg_settings')) {
            foreach ([
                'ai_evidence_panel_public' => 'Show the record AI history panel to visitors on published records',
                'ai_evidence_bundle_public' => 'Let visitors download the evidence bundle of a published record',
                'ai_evidence_public_reviewer_names' => 'Show reviewer names to visitors (panel and public bundles)',
            ] as $key => $description) {
                if (DB::table('ahg_settings')->where('setting_key', $key)->exists()) {
                    continue;
                }
                DB::table('ahg_settings')->insertOrIgnore([
                    'setting_key' => $key, 'setting_value' => '0', 'setting_type' => 'boolean',
                    'setting_group' => 'ai_evidence', 'description' => $description,
                ]);
            }
        }
    }

    public function down(): void
    {
        // Policy versions are evidence; keep them. Settings and dropdown rows may be in use.
    }
};
