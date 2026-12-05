<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Performance audit: index the lookups the GLAM browse, favourites and cart
 * run on every page, and drop indexes that another index already covers.
 *
 * favorites/cart user_id and archival_description_id are VARCHAR(50) holding
 * ints; their types are left alone here (live data), they are only indexed.
 *
 * A duplicate is dropped only when it is non-unique and another index on the
 * same table starts with exactly its columns, so every lookup it served is
 * still served. Idempotent: every step checks information_schema first.
 */
return new class extends Migration
{
    private array $add = [
        ['library_item', 'idx_library_item_io', ['information_object_id']],
        ['favorites', 'idx_favorites_user_record', ['user_id', 'archival_description_id']],
        ['cart', 'idx_cart_user_record', ['user_id', 'archival_description_id']],
    ];

    private array $drop = [
        ['ahg_settings', 'idx_setting_key'],              // unique `setting_key` remains
        ['ahg_audit_log', 'idx_ahg_audit_entity_type'],   // idx_ahg_audit_entity (entity_type, entity_id) remains
        ['embargo', 'idx_embargo_object'],                // idx_embargo_status / idx_object_active lead with object_id
        ['display_object_config', 'idx_object'],          // unique `object_id` remains
    ];

    /** @return array<string, array{unique: bool, cols: string[]}> */
    private function indexes(string $table): array
    {
        $out = [];
        $rows = DB::select(
            'SELECT index_name AS name, non_unique AS nu, column_name AS col FROM information_schema.statistics
             WHERE table_schema = DATABASE() AND table_name = ? ORDER BY index_name, seq_in_index',
            [$table]
        );
        foreach ($rows as $r) {
            $out[$r->name]['unique'] = ! $r->nu;
            $out[$r->name]['cols'][] = strtolower($r->col);
        }

        return $out;
    }

    private function hasColumns(string $table, array $cols): bool
    {
        $have = array_map('strtolower', array_column(DB::select(
            'SELECT column_name AS c FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ?',
            [$table]
        ), 'c'));

        return ! empty($have) && ! array_diff(array_map('strtolower', $cols), $have);
    }

    public function up(): void
    {
        foreach ($this->add as [$table, $name, $cols]) {
            if (! $this->hasColumns($table, $cols)) {
                continue; // table or column not installed on this site
            }
            foreach ($this->indexes($table) as $idx) {
                if (array_slice($idx['cols'], 0, count($cols)) === array_map('strtolower', $cols)) {
                    continue 2; // an index already serves this lookup
                }
            }
            DB::statement('CREATE INDEX `'.$name.'` ON `'.$table.'` ('.implode(', ', array_map(fn ($c) => '`'.$c.'`', $cols)).')');
        }

        foreach ($this->drop as [$table, $name]) {
            $all = $this->indexes($table);
            if (! isset($all[$name]) || $all[$name]['unique']) {
                continue;
            }
            $cols = $all[$name]['cols'];
            $covered = false;
            foreach ($all as $other => $idx) {
                if ($other !== $name && array_slice($idx['cols'], 0, count($cols)) === $cols) {
                    $covered = true;
                    break;
                }
            }
            if ($covered) {
                DB::statement('DROP INDEX `'.$name.'` ON `'.$table.'`');
            }
        }
    }

    public function down(): void
    {
        foreach ($this->add as [$table, $name]) {
            if (isset($this->indexes($table)[$name])) {
                DB::statement('DROP INDEX `'.$name.'` ON `'.$table.'`');
            }
        }
        // The dropped duplicates are not recreated: they served nothing the remaining indexes do not.
    }
};
