<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * favorites and cart keep user_id and archival_description_id as VARCHAR(50)
 * although they only ever hold integer ids (user.id, object.id - both signed
 * INT). Comparing them meant string comparison and implicit casts on every
 * lookup. Convert them to INT.
 *
 * Safe by design: before touching a table every non-null value is checked to
 * be all digits. If any row holds something else, the table is left exactly
 * as it is (nothing deleted, nothing converted) and the offending row ids are
 * written to the log, so an operator can look at them and re-run. MODIFY
 * keeps the composite indexes from 2026_12_04_150000.
 */
return new class extends Migration
{
    private array $tables = ['favorites', 'cart'];

    private array $columns = ['user_id', 'archival_description_id'];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            $todo = array_values(array_filter($this->columns, fn ($c) => $this->isVarchar($table, $c)));
            if ($todo === []) {
                continue;
            }

            $bad = DB::table($table)
                ->where(function ($q) use ($todo) {
                    foreach ($todo as $c) {
                        $q->orWhere(fn ($w) => $w->whereNotNull($c)->whereRaw("`{$c}` NOT REGEXP '^[0-9]+$'"));
                    }
                })
                ->pluck('id');

            if ($bad->isNotEmpty()) {
                Log::warning("[migration] {$table}: id columns left as VARCHAR - non-numeric values in "
                    .$bad->count().' row(s)', ['table' => $table, 'row_ids' => $bad->take(50)->all()]);
                if (app()->runningInConsole()) {
                    fwrite(STDERR, "{$table}: skipped, {$bad->count()} row(s) with non-numeric ids (see log)\n");
                }

                continue;
            }

            $modify = implode(', ', array_map(fn ($c) => "MODIFY `{$c}` INT NULL DEFAULT NULL", $todo));
            $this->alterAllowingZeroDates("ALTER TABLE `{$table}` {$modify}");
        }
    }

    /**
     * Older catalogues carry '0000-00-00 00:00:00' in favorites.completed_at
     * (15 Dec 2026, a site migrated from an earlier system). MODIFY rebuilds
     * the table and strict mode refuses those rows, failing the migration.
     * Run the ALTER with the zero-date checks off for this session only; the
     * stored values are not changed.
     */
    private function alterAllowingZeroDates(string $sql): void
    {
        $mode = DB::selectOne('SELECT @@SESSION.sql_mode AS m')->m;
        $relaxed = implode(',', array_diff(explode(',', $mode), ['NO_ZERO_DATE', 'NO_ZERO_IN_DATE', 'STRICT_TRANS_TABLES', 'STRICT_ALL_TABLES']));
        DB::statement('SET SESSION sql_mode = ?', [$relaxed]);
        try {
            DB::statement($sql);
        } finally {
            DB::statement('SET SESSION sql_mode = ?', [$mode]);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->tables as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $todo = array_values(array_filter($this->columns, fn ($c) => ! $this->isVarchar($table, $c) && Schema::hasColumn($table, $c)));
            if ($todo !== []) {
                $modify = implode(', ', array_map(fn ($c) => "MODIFY `{$c}` VARCHAR(50) NULL DEFAULT NULL", $todo));
                DB::statement("ALTER TABLE `{$table}` {$modify}");
            }
        }
    }

    private function isVarchar(string $table, string $column): bool
    {
        return DB::table('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('COLUMN_NAME', $column)
            ->where('DATA_TYPE', 'varchar')
            ->exists();
    }
};
