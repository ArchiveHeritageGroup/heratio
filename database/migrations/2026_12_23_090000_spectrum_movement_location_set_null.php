<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * A record that had been moved could not be deleted: deleting it cascades to its
 * spectrum_location rows, but spectrum_movement.location_from / location_to point at
 * those rows with no delete rule, so MySQL refused with error 1451 and the page gave a
 * 500. The links now become empty when the location row goes; the movement itself is
 * still removed with its record by spectrum_movement.object_id ON DELETE CASCADE.
 * Constraint names are looked up, because older installs may name them differently.
 */
return new class extends Migration
{
    private const COLUMNS = ['location_from', 'location_to'];

    public function up(): void
    {
        $this->relink('SET NULL');
    }

    public function down(): void
    {
        $this->relink('NO ACTION');
    }

    private function relink(string $rule): void
    {
        if (! Schema::hasTable('spectrum_movement') || ! Schema::hasTable('spectrum_location')) {
            return;
        }
        foreach (self::COLUMNS as $column) {
            if (! Schema::hasColumn('spectrum_movement', $column)) {
                continue;
            }
            $names = DB::table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', DB::raw('DATABASE()'))
                ->where('TABLE_NAME', 'spectrum_movement')
                ->where('COLUMN_NAME', $column)
                ->where('REFERENCED_TABLE_NAME', 'spectrum_location')
                ->pluck('CONSTRAINT_NAME');
            foreach ($names as $name) {
                DB::statement("ALTER TABLE `spectrum_movement` DROP FOREIGN KEY `{$name}`");
            }
            // A link to a location row that no longer exists would block the new key.
            DB::table('spectrum_movement')->whereNotNull($column)
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('spectrum_location')->whereColumn('spectrum_location.id', "spectrum_movement.{$column}"))
                ->update([$column => null]);
            $name = 'spectrum_movement_'.$column.'_fk';
            DB::statement("ALTER TABLE `spectrum_movement` ADD CONSTRAINT `{$name}` FOREIGN KEY (`{$column}`) REFERENCES `spectrum_location` (`id`) ON DELETE {$rule}");
        }
    }
};
