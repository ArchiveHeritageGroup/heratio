<?php

use AhgCore\Support\FindingAidStore;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Finding aids were written to the public disk and served by the web server
 * without an access check. Move existing files to the private folder and point
 * job-page links at the gated download route.
 */
return new class extends Migration
{
    public function up(): void
    {
        FindingAidStore::moveLegacyFiles();

        if (! Schema::hasTable('job') || ! Schema::hasColumn('job', 'download_path')) {
            return;
        }
        $rows = DB::table('job')
            ->where(fn ($q) => $q->where('download_path', 'like', '/storage/downloads/finding-aid-%')
                ->orWhere('download_path', 'like', '/downloads/finding-aid-%'))
            ->get(['id', 'download_path']);
        foreach ($rows as $row) {
            if (! preg_match('/finding-aid-(\d+)\./', (string) $row->download_path, $m)) {
                continue;
            }
            $slug = DB::table('slug')->where('object_id', (int) $m[1])->value('slug');
            DB::table('job')->where('id', $row->id)->update([
                'download_path' => $slug ? '/informationobject/'.$slug.'/findingaid/download' : null,
            ]);
        }
    }

    public function down(): void
    {
        // Files stay private.
    }
};
