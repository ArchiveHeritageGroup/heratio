<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Object Template fields that had nowhere to be kept.
 *
 * The CCO object templates (museum and gallery edit forms) list title type,
 * credit line, marks and exhibition history, and some templates require or
 * recommend them, but museum_metadata had no column for any of the four, so
 * the forms collected them and dropped them on save.
 *
 * TEXT, never VARCHAR: museum_metadata is at ~98% of InnoDB's row-size limit
 * (see 2026_08_23_000300). title_type holds a Dropdown Manager code
 * (cco_title_type), never an ENUM.
 *
 * Additive and idempotent. Mirrored in database/core/09_museum_template_fields.sql
 * for fresh installs and the CI test database, which load database/core/ only.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'title_type',         // CCO 3.1.1 - code from the cco_title_type dropdown
        'credit_line',        // CCO 13.3
        'marks',              // CCO 9.3 - marks and labels (collector's marks, stamps)
        'exhibition_history', // gallery: exhibitions the work has been shown in
    ];

    public function up(): void
    {
        if (! Schema::hasTable('museum_metadata')) {
            return;
        }
        foreach (self::COLUMNS as $name) {
            if (! Schema::hasColumn('museum_metadata', $name)) {
                Schema::table('museum_metadata', function (Blueprint $table) use ($name) {
                    $table->text($name)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('museum_metadata')) {
            return;
        }
        foreach (self::COLUMNS as $name) {
            if (Schema::hasColumn('museum_metadata', $name)) {
                Schema::table('museum_metadata', function (Blueprint $table) use ($name) {
                    $table->dropColumn($name);
                });
            }
        }
    }
};
