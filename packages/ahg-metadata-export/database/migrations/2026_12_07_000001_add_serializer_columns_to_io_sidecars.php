<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Give ahg_io_dacs / ahg_io_rad every column the DACS / RAD serializers and
 * importers use (private audit H-25).
 *
 * Two packages create these tables with CREATE TABLE IF NOT EXISTS: the
 * information-object package (a few display-only columns) and this one (the
 * full serializer set in database/install.sql). Whichever boots first wins,
 * and on installs where the information-object package won, every DACS / RAD
 * XML import commit failed with "Unknown column". This adds the missing
 * columns, matching database/install.sql. Additive only and idempotent: each
 * column is added only when absent, nothing is dropped or changed.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'ahg_io_dacs' => [
            'reference_code' => ['string', 255], 'name_and_location' => ['text'], 'title_dacs' => ['string', 512],
            'date_dacs' => ['text'], 'extent' => ['text'], 'name_of_creator' => ['text'],
            'scope_and_content_dacs' => ['text'], 'conditions_governing_access' => ['text'],
            'languages_of_material' => ['text'], 'biographical_or_historical' => ['text'],
            'immediate_source_of_acquisition' => ['text'], 'system_of_arrangement' => ['text'],
            'related_archival_materials' => ['text'], 'publication_note' => ['text'],
            'processing_information' => ['text'], 'dacs_rules' => ['string', 255, 'DACS 2013'],
        ],
        'ahg_io_rad' => [
            'title_proper' => ['string', 512], 'parallel_title' => ['string', 512], 'other_title_info' => ['text'],
            'statements_of_responsibility' => ['text'], 'edition' => ['string', 255], 'dates_of_creation' => ['text'],
            'physical_description' => ['text'], 'custodial_history' => ['text'], 'scope_and_content_rad' => ['text'],
            'system_of_arrangement' => ['text'], 'language_of_material' => ['text'], 'finding_aids' => ['text'],
            'accruals' => ['text'], 'general_note' => ['text'], 'archivist_note' => ['text'],
            'rules_or_conventions' => ['string', 255, 'RAD'], 'date_of_descriptions' => ['date'],
            'status' => ['string', 32], 'level_of_detail' => ['string', 32],
        ],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue; // database/install.sql creates it whole on next boot
            }
            $missing = array_filter($columns, fn ($c) => ! Schema::hasColumn($table, $c), ARRAY_FILTER_USE_KEY);
            if ($missing === []) {
                continue;
            }
            Schema::table($table, function (Blueprint $t) use ($missing) {
                foreach ($missing as $name => $def) {
                    $col = match ($def[0]) {
                        'string' => $t->string($name, $def[1]),
                        'text' => $t->text($name),
                        'date' => $t->date($name),
                    };
                    $col->nullable();
                    if (isset($def[2])) {
                        $col->default($def[2]);
                    }
                }
            });
        }
    }

    /** Additive repair of drifted tables; nothing to undo safely. */
    public function down(): void {}
};
