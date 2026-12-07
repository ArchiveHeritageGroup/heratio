<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Keep an object's exhibition history when it is taken out of an exhibition.
 *
 * "Remove from exhibition" deleted the exhibition_object row, so the object's
 * record page could never show that it had been in that exhibition. The row is
 * now kept and stamped withdrawn_at / withdrawn_by; the exhibition's own
 * object lists, counts and the CSV show only rows where withdrawn_at is NULL.
 *
 * Not the existing removed_at: that is set when an object's status becomes
 * "removed" or "returned" (taken off display at the end of a show), which is
 * part of the exhibition's history and stays on its object list.
 *
 * Additive and idempotent. Mirrored in database/core/09_exhibition_object_withdrawn.sql
 * for fresh installs and the CI test database, which load database/core/ only.
 * The code works without it (removal then still deletes).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('exhibition_object')) {
            return;
        }
        if (! Schema::hasColumn('exhibition_object', 'withdrawn_at')) {
            Schema::table('exhibition_object', function (Blueprint $table) {
                $table->timestamp('withdrawn_at')->nullable();
                $table->index('withdrawn_at', 'idx_exobj_withdrawn');
            });
        }
        if (! Schema::hasColumn('exhibition_object', 'withdrawn_by')) {
            Schema::table('exhibition_object', function (Blueprint $table) {
                $table->integer('withdrawn_by')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('exhibition_object')) {
            return;
        }
        if (Schema::hasColumn('exhibition_object', 'withdrawn_by')) {
            Schema::table('exhibition_object', fn (Blueprint $table) => $table->dropColumn('withdrawn_by'));
        }
        if (Schema::hasColumn('exhibition_object', 'withdrawn_at')) {
            Schema::table('exhibition_object', function (Blueprint $table) {
                $table->dropIndex('idx_exobj_withdrawn');
                $table->dropColumn('withdrawn_at');
            });
        }
    }
};
