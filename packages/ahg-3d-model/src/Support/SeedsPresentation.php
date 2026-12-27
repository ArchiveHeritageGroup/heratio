<?php

/**
 * Shared seeding helpers for the 3D presentation migrations (heratio#1856,
 * #1858, #1860): Dropdown Manager values and viewer_3d_settings defaults.
 * Both helpers are idempotent - existing rows are never overwritten, so a
 * value an administrator has changed survives a re-run.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Ahg3dModel\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeedsPresentation
{
    /** @param array<string,string> $codes code => label */
    public static function dropdown(string $taxonomy, string $label, array $codes): void
    {
        if (! Schema::hasTable('ahg_dropdown')) {
            return;
        }
        $existing = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->pluck('code')->all();
        $order = 10;
        foreach ($codes as $code => $name) {
            if (! in_array($code, $existing, true)) {
                DB::table('ahg_dropdown')->insert([
                    'taxonomy' => $taxonomy, 'taxonomy_label' => $label, 'taxonomy_section' => '3d',
                    'code' => $code, 'label' => $name, 'sort_order' => $order, 'is_active' => 1, 'created_at' => now(),
                ]);
            }
            $order += 10;
        }
    }

    /** @param array<string,string> $values setting_key => default value */
    public static function settings(array $values): void
    {
        if (! Schema::hasTable('viewer_3d_settings')) {
            return;
        }
        foreach ($values as $key => $value) {
            DB::table('viewer_3d_settings')->insertOrIgnore(['setting_key' => $key, 'setting_value' => (string) $value]);
        }
    }

    /** @param list<string> $keys */
    public static function forgetSettings(array $keys): void
    {
        if (Schema::hasTable('viewer_3d_settings')) {
            DB::table('viewer_3d_settings')->whereIn('setting_key', $keys)->delete();
        }
    }

    /** @param list<string> $taxonomies */
    public static function forgetDropdowns(array $taxonomies): void
    {
        if (Schema::hasTable('ahg_dropdown')) {
            DB::table('ahg_dropdown')->whereIn('taxonomy', $taxonomies)->delete();
        }
    }
}
