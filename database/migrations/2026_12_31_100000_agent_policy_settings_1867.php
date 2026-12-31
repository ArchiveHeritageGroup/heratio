<?php

/**
 * heratio#1867 - the published AI agent policy (/llms.txt and /agent-policy.json).
 * Adds the editable settings for it under Admin > Settings > Agent policy.
 * Existing values are never overwritten, so a site's own wording survives a re-run.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_settings')) {
            return;
        }
        foreach (\AhgApi\Services\AgentPolicyService::DEFAULTS as $key => [$type, $value, $description]) {
            if (! DB::table('ahg_settings')->where('setting_key', $key)->exists()) {
                DB::table('ahg_settings')->insert([
                    'setting_key' => $key, 'setting_value' => $value, 'setting_type' => $type,
                    'setting_group' => 'agent_policy', 'description' => $description,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('ahg_settings')->where('setting_group', 'agent_policy')->delete();
    }
};
