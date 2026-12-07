<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * The Ed25519 signing key shipped in storage/keys/ (kid 127596d1e0e37e7f) was
 * tracked in the public source repository from v1.93.0, so anyone could sign
 * with it. Keys can now be marked compromised: such a key is never used to sign
 * again (AhgAiComplianceServiceProvider rotates to a fresh, install-unique key
 * at start-up), it stays registered so old receipts can still be checked, and
 * every verification surface reports its status. Old rows are not rewritten.
 */
return new class extends Migration
{
    private const PUBLISHED_KID = '127596d1e0e37e7f';

    public function up(): void
    {
        if (! Schema::hasTable('ai_inference_key')) {
            return;
        }
        Schema::table('ai_inference_key', function ($t) {
            if (! Schema::hasColumn('ai_inference_key', 'compromised_at')) {
                $t->dateTime('compromised_at')->nullable();
            }
            if (! Schema::hasColumn('ai_inference_key', 'compromise_note')) {
                $t->string('compromise_note', 500)->nullable();
            }
        });

        DB::table('ai_inference_key')->where('kid', self::PUBLISHED_KID)->whereNull('compromised_at')->update([
            'active' => 0,
            'compromised_at' => now(),
            'rotated_at' => now(),
            'compromise_note' => 'Private key was published in the public source repository (v1.93.0 to v1.171.x). Signatures made with it after publication cannot be trusted. Replaced by an install-unique key on 2026-12-07.',
        ]);
    }

    public function down(): void
    {
        // Compromise records are evidence; they are not removed.
    }
};
