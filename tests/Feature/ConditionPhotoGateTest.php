<?php

/**
 * ConditionPhotoGateTest - condition photos are part of condition reports, so
 * the upload gate serves them only to signed-in users who may read the record
 * the report is about, never to anonymous visitors.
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

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgInformationObjectManage\Controllers\PrivacyController;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ConditionPhotoGateTest extends TestCase
{
    use DatabaseTransactions;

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
        $slug = 'cpg-repo-'.uniqid();
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    private int $lft = 930000001;

    private function record(bool $published, ?int $repo = null): int
    {
        $lft = $this->lft += 2;
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'lft' => $lft, 'rgt' => $lft + 1, 'parent_id' => 1, 'repository_id' => $repo]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'cpg-'.$id]);
        $sid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $id;
    }

    /** A photo on a condition report about $ioId; returns its served path. */
    private function reportPhoto(int $ioId): string
    {
        $report = (int) DB::table('condition_report')->insertGetId(['information_object_id' => $ioId, 'assessment_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        $file = $report.'_'.uniqid().'_damage.jpg';
        DB::table('spectrum_condition_photo')->insert([
            'source_type' => 'report', 'source_id' => $report, 'filename' => $file,
            'file_path' => '/uploads/condition_photos/'.$file, 'created_at' => now(),
        ]);

        return '/uploads/condition_photos/'.$file;
    }

    private function user(?string $deniedRepoSlug = null): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'cpg-'.$id, 'email' => uniqid('cpg-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        if ($deniedRepoSlug !== null) {
            $g = (int) DB::table('acl_group')->insertGetId(['parent_id' => 99, 'source_culture' => 'en', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('acl_permission')->insert([
                'group_id' => $g, 'action' => 'read', 'grant_deny' => 0,
                'constants' => json_encode(['repository' => $deniedRepoSlug]),
                'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0,
            ]);
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        Cache::forget("acl_groups_{$id}");
        Cache::forget("acl_repo_rules_{$id}");

        return User::findOrFail($id);
    }

    private function refused(string $path): bool
    {
        AclService::forgetUser();
        $probe = Request::create($path);
        $probe->headers->set('X-Original-Path', $path);
        $probe->headers->set('X-Original-URI', $path);

        return app(PrivacyController::class)->refusesFile($probe);
    }

    public function test_anonymous_visitors_never_get_a_condition_photo(): void
    {
        $photo = $this->reportPhoto($this->record(true));

        $this->assertTrue($this->refused($photo));
        $this->assertTrue($this->refused('/uploads/condition_photos/unknown-'.uniqid().'.jpg'));
    }

    public function test_signed_in_users_get_photos_of_records_they_may_read(): void
    {
        [$repo, $slug] = $this->repository();
        [$otherRepo] = $this->repository();
        $openIo = $this->record(true, $otherRepo);
        $open = $this->reportPhoto($openIo);
        $draft = $this->reportPhoto($this->record(false));
        $fenced = $this->reportPhoto($this->record(true, $repo));

        Auth::login($this->user());
        $this->assertFalse($this->refused($open));
        $this->assertTrue($this->refused($draft), 'a draft record\'s photo is not for an ordinary user');
        $this->assertFalse($this->refused($fenced));
        $this->assertTrue($this->refused('/uploads/condition_photos/unknown-'.uniqid().'.jpg'), 'a photo with no record is staff only');

        $denied = $this->user($slug);
        Auth::login($denied);
        $this->assertTrue(AclService::hasPermission($denied->id, 'read', $openIo), 'fixture: the record page lets this user read the open record');
        $this->assertTrue($this->refused($fenced), 'a repository read deny covers its condition photos');
        $this->assertFalse($this->refused($open));
    }
}
