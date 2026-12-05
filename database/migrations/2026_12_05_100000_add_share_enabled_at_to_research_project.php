<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Public read-only project share links (/research/shared/{token}).
 *
 * Every project gets a share_token when it is created, so the token alone
 * cannot mean "the owner chose to share". share_enabled_at records that
 * choice: the public page answers only while it is set, and revoking clears
 * it and rotates the token so an old link stays dead.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('research_project') && ! Schema::hasColumn('research_project', 'share_enabled_at')) {
            Schema::table('research_project', function (Blueprint $t) {
                $t->dateTime('share_enabled_at')->nullable()->after('share_token');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('research_project', 'share_enabled_at')) {
            Schema::table('research_project', function (Blueprint $t) {
                $t->dropColumn('share_enabled_at');
            });
        }
    }
};
