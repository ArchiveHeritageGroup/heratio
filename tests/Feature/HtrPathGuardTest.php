<?php

/**
 * HtrPathGuardTest - the HTR tools serve and read files only inside the HTR
 * folders. They used to allow anything under /mnt/ and /tmp/ (NAS backups,
 * database dumps) to any editor or administrator, the public demo login included.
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class HtrPathGuardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_htr_routes_refuse_files_outside_the_htr_folders(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'hpg-'.$id, 'email' => uniqid('hpg-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();
        $this->actingAs(User::findOrFail($id));

        $dir = storage_path('app/htr-guard-test-'.getmypid());
        File::ensureDirectoryExists($dir);
        $image = UploadedFile::fake()->image('page.png', 20, 20);
        copy($image->getRealPath(), $dir.'/page.png');
        $tmpText = tempnam(sys_get_temp_dir(), 'hpg');
        file_put_contents($tmpText, "secret dump\n");

        try {
            // What an attacker would ask for: backups, the app's secrets, a directory listing.
            foreach (['/mnt/nas/heratio/backups', base_path('.env'), '/etc/passwd', $tmpText] as $path) {
                $this->get('/admin/ai/htr/serve-image?path='.rawurlencode($path))->assertForbidden();
                $this->get('/admin/ai/htr/fs-overlay/serve-cropped?path='.rawurlencode($path))->assertForbidden();
            }
            $this->postJson('/admin/ai/htr/bulk-annotate/load', ['folder' => '/mnt'])->assertForbidden();
            $this->getJson('/admin/ai/htr/folder-list?folder='.rawurlencode('/mnt/nas'))->assertForbidden();
            // The FamilySearch indexer under /htr/fs-index is guarded too.
            $this->getJson('/admin/ai/htr/fs-index/image?path='.rawurlencode('/mnt/nas/heratio/backups'))->assertForbidden();
            $this->postJson('/admin/ai/htr/fs-index/run', ['folder' => '/mnt/nas'])->assertForbidden();

            // A real image inside the HTR folders is still served.
            $this->get('/admin/ai/htr/serve-image?path='.rawurlencode($dir.'/page.png'))->assertOk();
            // Pages that take no path are untouched.
            $this->get('/admin/ai/htr')->assertOk();
        } finally {
            File::deleteDirectory($dir);
            @unlink($tmpText);
        }
    }
}
