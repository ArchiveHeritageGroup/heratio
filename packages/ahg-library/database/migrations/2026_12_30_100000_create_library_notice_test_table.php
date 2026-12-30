<?php

/**
 * Test sends of overdue notice templates (#1474 item 2, proof of delivery).
 *
 *   - library_notice_test  one row per "Send a test" from the template editor:
 *                          which template and channel, where it went, and
 *                          whether the channel took it. Kept apart from
 *                          library_overdue_notice_log so a test never counts as a
 *                          notice sent to a patron.
 *
 * @author    Johan Pieterse
 * @copyright Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('library_notice_test')) {
            return;
        }
        Schema::create('library_notice_test', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('template_id');
            $table->string('channel', 20)->comment('code from ahg_dropdown library_notice_channel');
            $table->string('recipient', 255)->nullable();
            $table->string('status', 20)->comment('code from ahg_dropdown library_notice_status');
            $table->text('error')->nullable();
            $table->unsignedInteger('sent_by')->nullable();
            $table->timestamp('created_at')->nullable()->useCurrent();
            $table->index(['template_id', 'id'], 'idx_notice_test_template');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_notice_test');
    }
};
