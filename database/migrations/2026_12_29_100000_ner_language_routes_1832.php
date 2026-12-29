<?php
/**
 * heratio#1832 - NER route per language group.
 *
 * - Dropdown taxonomy ner_route: the NER model or the general AI model, both
 *   reached through the AI gateway.
 * - Settings ner_route_nguni, ner_route_sotho_tswana and ner_route_other,
 *   all starting on the NER model, so nothing changes until staff choose
 *   another route on measured quality.
 */
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const GROUPS = ['nguni', 'sotho_tswana', 'other'];

    public function up(): void
    {
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->insertOrIgnore([
                ['taxonomy' => 'ner_route', 'taxonomy_label' => 'NER Route', 'taxonomy_section' => 'ai',
                    'code' => 'model', 'label' => 'NER model', 'sort_order' => 10, 'is_default' => 1, 'is_active' => 1, 'created_at' => now()],
                ['taxonomy' => 'ner_route', 'taxonomy_label' => 'NER Route', 'taxonomy_section' => 'ai',
                    'code' => 'llm', 'label' => 'General AI model', 'sort_order' => 20, 'is_default' => 0, 'is_active' => 1, 'created_at' => now()],
            ]);
        }
        if (Schema::hasTable('ahg_ner_settings')) {
            foreach (self::GROUPS as $g) {
                if (! DB::table('ahg_ner_settings')->where('setting_key', 'ner_route_'.$g)->exists()) {
                    DB::table('ahg_ner_settings')->insert(['setting_key' => 'ner_route_'.$g, 'setting_value' => 'model']);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ahg_ner_settings')) {
            DB::table('ahg_ner_settings')->whereIn('setting_key', array_map(fn ($g) => 'ner_route_'.$g, self::GROUPS))->delete();
        }
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->where('taxonomy', 'ner_route')->delete();
        }
    }
};
