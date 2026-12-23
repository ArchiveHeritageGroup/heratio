<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Heratio 2.0.0: remove the 13 deprecated switch rows carried over from the
 * old Symfony platform (docs/roadmap-heratio-2.0.md, "Deprecated"). None has a
 * package in packages/ or a reference in the PHP or Blade code, so removing
 * them changes nothing a site can use. OAI-PMH stays on ahgOaiPlugin.
 * atom_plugin_audit keeps its history rows.
 */
return new class extends Migration
{
    public const ROWS = [
        'sfDrupalPlugin', 'sfWebBrowserPlugin', 'sfThumbnailPlugin', 'sfPropelPlugin',
        'sfHistoryPlugin', 'sfTranslatePlugin', 'qtSwordPlugin', 'arDominionPlugin',
        'arDominionB5Plugin', 'arArchivesCanadaPlugin', 'arCasPlugin', 'arOidcPlugin',
        'arOaiPlugin',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('atom_plugin')) {
            return;
        }
        $ids = DB::table('atom_plugin')->whereIn('name', self::ROWS)->pluck('id');
        if ($ids->isEmpty()) {
            return;
        }
        foreach (['atom_plugin_dependency', 'atom_plugin_hook'] as $table) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn('plugin_id', $ids)->delete();
            }
        }
        if (Schema::hasTable('atom_plugin_dependency')) {
            DB::table('atom_plugin_dependency')->whereIn('requires_plugin', self::ROWS)->delete();
        }
        DB::table('atom_plugin')->whereIn('id', $ids)->delete();
    }

    public function down(): void
    {
        // ponytail: not restored. The rows switched nothing on; restore from the pre-upgrade backup if ever needed.
    }
};
