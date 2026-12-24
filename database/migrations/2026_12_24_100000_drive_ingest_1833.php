<?php

/**
 * heratio#1833 - shared drive ingestion: crawl inventory, review decisions.
 *
 * ahg_drive_crawl      one crawl of one root folder
 * ahg_drive_inventory  one row per file found (nothing is ingested by a crawl)
 * ahg_drive_decision   who decided what, in bulk or per folder (the audit)
 *
 * Status, decision and proposal-source values come from the Dropdown Manager
 * (drive_crawl_status, drive_item_status, drive_item_decision,
 * drive_proposal_source); the columns are VARCHAR, never ENUM.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ahg_drive_crawl')) {
            Schema::create('ahg_drive_crawl', function (Blueprint $t) {
                $t->increments('id');
                $t->string('name', 255);
                $t->string('root_path', 1024);
                $t->string('status', 30)->default('running');
                $t->unsignedInteger('files_seen')->default(0);
                $t->unsignedBigInteger('bytes_seen')->default(0);
                $t->unsignedInteger('links_skipped')->default(0);
                $t->unsignedInteger('unreadable')->default(0);
                $t->text('error')->nullable();
                $t->unsignedInteger('ingest_session_id')->nullable();
                $t->unsignedInteger('started_by')->nullable();
                $t->dateTime('started_at')->nullable();
                $t->dateTime('finished_at')->nullable();
                $t->timestamps();
            });
        }

        if (! Schema::hasTable('ahg_drive_inventory')) {
            Schema::create('ahg_drive_inventory', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('crawl_id');
                $t->string('path', 2048);                // relative to the crawl root
                $t->char('path_hash', 40);               // sha1 of path, for the unique key
                $t->string('folder', 2048)->default(''); // relative folder, '' = root
                $t->string('top_folder', 255)->default('');
                $t->string('name', 512);
                $t->string('extension', 32)->default('');
                $t->unsignedBigInteger('size')->default(0);
                $t->dateTime('mtime')->nullable();
                $t->dateTime('ctime')->nullable();
                $t->unsignedInteger('owner_uid')->nullable();
                $t->string('owner_name', 255)->nullable();
                $t->char('sha256', 64)->nullable();
                $t->string('mime', 255)->nullable();
                $t->string('format_puid', 50)->nullable();
                $t->string('format_name', 255)->nullable();
                $t->string('status', 30)->default('inventoried');
                $t->string('decision', 30)->default('pending');
                $t->unsignedInteger('proposed_parent_id')->nullable();
                $t->unsignedInteger('proposed_repository_id')->nullable();
                $t->string('proposed_sector', 30)->nullable();
                $t->unsignedInteger('proposed_level_id')->nullable();
                $t->string('proposed_access', 30)->nullable();
                $t->string('proposal_source', 30)->nullable();
                $t->string('proposal_reason', 255)->nullable();
                $t->unsignedInteger('decided_by')->nullable();
                $t->dateTime('decided_at')->nullable();
                $t->unsignedInteger('pii_hits')->nullable();
                $t->unsignedInteger('io_id')->nullable();
                $t->unsignedInteger('do_id')->nullable();
                $t->text('ingest_error')->nullable();
                $t->dateTime('ingested_at')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->unique(['crawl_id', 'path_hash'], 'drive_inv_crawl_path');
                $t->index(['crawl_id', 'sha256'], 'drive_inv_crawl_sha');
                $t->index(['crawl_id', 'decision', 'status'], 'drive_inv_crawl_decision');
                $t->index(['crawl_id', 'top_folder'], 'drive_inv_crawl_top');
            });
        }

        if (! Schema::hasTable('ahg_drive_decision')) {
            Schema::create('ahg_drive_decision', function (Blueprint $t) {
                $t->increments('id');
                $t->unsignedInteger('crawl_id');
                $t->string('scope', 30);                 // folder, prefix, extension, older_than, all
                $t->string('scope_value', 1024)->nullable();
                $t->string('decision', 30);
                $t->json('changes')->nullable();
                $t->unsignedInteger('items_affected')->default(0);
                $t->unsignedInteger('user_id')->nullable();
                $t->dateTime('created_at')->nullable();
                $t->index('crawl_id');
            });
        }

        if (Schema::hasTable('ahg_dropdown')) {
            $rows = [];
            $add = function (string $tax, string $label, array $codes) use (&$rows) {
                $i = 10;
                foreach ($codes as $code => [$name, $color, $icon]) {
                    $rows[] = ['taxonomy' => $tax, 'taxonomy_label' => $label, 'taxonomy_section' => 'ingest', 'code' => $code,
                        'label' => $name, 'color' => $color, 'icon' => $icon, 'sort_order' => $i, 'is_active' => 1, 'created_at' => now()];
                    $i += 10;
                }
            };
            $add('drive_crawl_status', 'Drive Crawl Status', [
                'running' => ['Running', '#0d6efd', 'spinner'], 'complete' => ['Complete', '#198754', 'check-circle'],
                'failed' => ['Failed', '#dc3545', 'exclamation-triangle']]);
            $add('drive_item_status', 'Drive Item Status', [
                'inventoried' => ['Inventoried', '#6c757d', 'list'], 'queued' => ['Queued for ingest', '#0d6efd', 'clock'],
                'ingested' => ['Ingested', '#198754', 'check-circle'], 'duplicate' => ['Skipped - duplicate', '#fd7e14', 'clone'],
                'failed' => ['Failed', '#dc3545', 'exclamation-triangle']]);
            $add('drive_item_decision', 'Drive Item Decision', [
                'pending' => ['Pending', '#6c757d', 'question'], 'accepted' => ['Accepted', '#198754', 'check'],
                'rejected' => ['Rejected', '#dc3545', 'times']]);
            $add('drive_proposal_source', 'Drive Proposal Source', [
                'person' => ['Person', '#0d6efd', 'user'], 'rule' => ['Rule', '#6f42c1', 'filter'],
                'classifier' => ['Classifier', '#20c997', 'robot']]);
            $add('drive_item_access', 'Drive Item Access', [
                'draft' => ['Draft (not public)', '#6c757d', 'lock'], 'published' => ['Published', '#198754', 'globe']]);
            $rows[] = ['taxonomy' => 'ingest_session_kind', 'taxonomy_label' => 'Ingest Session Kind', 'taxonomy_section' => 'ingest',
                'code' => 'drive_crawl', 'label' => 'Shared drive', 'color' => '#20c997', 'icon' => 'hdd', 'sort_order' => 40,
                'is_active' => 1, 'created_at' => now()];
            DB::table('ahg_dropdown')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ahg_drive_decision');
        Schema::dropIfExists('ahg_drive_inventory');
        Schema::dropIfExists('ahg_drive_crawl');
        DB::table('ahg_dropdown')->whereIn('taxonomy', ['drive_crawl_status', 'drive_item_status', 'drive_item_decision', 'drive_proposal_source', 'drive_item_access'])->delete();
        DB::table('ahg_dropdown')->where('taxonomy', 'ingest_session_kind')->where('code', 'drive_crawl')->delete();
    }
};
