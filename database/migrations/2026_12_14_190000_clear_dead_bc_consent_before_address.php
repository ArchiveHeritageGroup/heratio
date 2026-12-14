<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Local Contexts no longer has a "BC Consent Before" page (404), so the label
 * linked to nothing. Only that exact address is cleared; the label itself, and
 * the records that carry it, stay. An address set locally is left alone.
 */
return new class extends Migration
{
    public const DEAD = 'https://localcontexts.org/label/bc-consent-before/';

    public function up(): void
    {
        foreach (['rights_tk_label' => 'uri', 'icip_tk_label_type' => 'local_contexts_url'] as $table => $column) {
            if (Schema::hasTable($table)) {
                DB::table($table)->where($column, self::DEAD)->update([$column => null]);
            }
        }
    }

    public function down(): void
    {
        // Nothing to put back: the page does not exist.
    }
};
