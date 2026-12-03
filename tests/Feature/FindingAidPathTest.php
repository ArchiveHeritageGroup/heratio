<?php

/**
 * FindingAidPathTest - ahg:finding-aid-generate writes to Heratio's own finding-aids path,
 * never into the uploads path (shared with another system that serves it to the web).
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

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class FindingAidPathTest extends TestCase
{
    use DatabaseTransactions;

    public function test_generated_finding_aid_stays_out_of_the_uploads_path(): void
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'fa-path-test-'.$id]);
        $row = (object) ['id' => $id, 'slug' => 'fa-path-test-'.$id];

        $tmp = sys_get_temp_dir().'/fa-test-'.getmypid();
        config(['heratio.finding_aids_path' => $tmp.'/aids', 'heratio.uploads_path' => $tmp.'/uploads']);

        try {
            $this->artisan('ahg:finding-aid-generate', ['--slug' => $row->slug, '--format' => 'html'])->assertExitCode(0);
            $this->assertFileExists($tmp.'/aids/'.$row->id.'.html');
            $this->assertDirectoryDoesNotExist($tmp.'/uploads/findingaid');
        } finally {
            File::deleteDirectory($tmp);
        }
    }
}
