<?php

/**
 * AiToolsRecordAclTest - the AI tools (entities, summaries, translation, text
 * extraction) and the privacy scan read a record's content, so they follow the
 * record page's read rule, including repository rules that fence an editor.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AiToolsRecordAclTest extends TestCase
{
    use DatabaseTransactions;

    private int $lft = 940000001;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
    }

    private function repository(): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $id, 'source_culture' => 'en']);
        $slug = 'ata-repo-'.uniqid();
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    private function record(int $repo): int
    {
        $lft = $this->lft += 2;
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'lft' => $lft, 'rgt' => $lft + 1, 'parent_id' => 1, 'repository_id' => $repo]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Ata '.$id]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'ata-'.$id]);

        return $id;
    }

    /** An editor (or a plain user) whose read access to one repository is denied. */
    private function user(?string $deniedRepoSlug, bool $editor = true): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'ata-'.$id, 'email' => uniqid('ata-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        if ($editor) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => AclGroup::EDITOR_ID]);
        }
        if ($deniedRepoSlug !== null) {
            DB::table('acl_permission')->insert([
                'user_id' => $id, 'action' => 'read', 'grant_deny' => 0,
                'constants' => json_encode(['repository' => $deniedRepoSlug]),
                'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0,
            ]);
        }
        Cache::forget("acl_groups_{$id}");
        Cache::forget("acl_repo_rules_{$id}");

        return User::findOrFail($id);
    }

    public function test_a_fenced_editor_cannot_run_ai_tools_on_the_fenced_records(): void
    {
        [$repoA] = $this->repository();
        [$repoB, $slugB] = $this->repository();
        $open = $this->record($repoA);
        $fenced = $this->record($repoB);
        $editor = $this->user($slugB);
        $this->assertTrue(AclService::canAdmin($editor->id), 'fixture: an editor reaches /admin/ai');

        $this->actingAs($editor);
        foreach (['/admin/ai/ner/entities/', '/admin/ai/ner/approved-entities/'] as $prefix) {
            $this->getJson($prefix.$fenced)->assertNotFound();
            $this->getJson($prefix.$open)->assertOk();
        }
        foreach (['/admin/ai/summarize/', '/admin/ai/translate/', '/admin/ai/htr/', '/admin/ai/ner/pdf-overlay/'] as $prefix) {
            $this->getJson($prefix.$fenced)->assertNotFound()->assertJson(['error' => 'Object not found']);
        }
        $this->postJson('/admin/ai/entities', ['text' => 'Some text about people.', 'object_id' => $fenced])->assertNotFound();
    }

    public function test_the_privacy_scan_needs_update_rights_and_read_access(): void
    {
        [$repoA] = $this->repository();
        [$repoB, $slugB] = $this->repository();
        $open = $this->record($repoA);
        $fenced = $this->record($repoB);

        $this->actingAs($this->user(null, false));
        $this->get('/privacy/scan/'.$open)->assertForbidden();

        $this->actingAs($this->user($slugB));
        $this->get('/privacy/scan/'.$fenced)->assertNotFound();
        $this->get('/privacy/scan/'.$open)->assertOk();
    }

    public function test_htr_settings_cannot_write_extra_lines_into_env(): void
    {
        // CI has no .env, only .env.testing: then it must still not exist afterwards.
        $env = base_path('.env');
        $before = is_file($env) ? md5_file($env) : null;
        $this->actingAs($this->user(null));

        $this->post('/admin/ai/htr/save-fs-config', [
            'fs_client_id' => "abc\nAPP_DEBUG=true",
            'fs_username' => 'someone',
            'fs_password' => 'secret',
        ])->assertSessionHasErrors('fs_client_id');

        $this->assertSame($before, is_file($env) ? md5_file($env) : null);
    }
}
