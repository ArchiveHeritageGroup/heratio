<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gallery venue type. The venue form always offered a type (Dropdown Manager
 * list gallery_venue_type) but gallery_venue had no column for it, so every
 * save failed. Codes are the ahg_dropdown codes, VARCHAR not ENUM.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('gallery_venue') && ! Schema::hasColumn('gallery_venue', 'venue_type')) {
            Schema::table('gallery_venue', fn (Blueprint $t) => $t->string('venue_type', 50)->nullable()->after('name'));
        }
    }

    public function down(): void
    {
        // The column may hold venue data by then: keep it.
    }
};
