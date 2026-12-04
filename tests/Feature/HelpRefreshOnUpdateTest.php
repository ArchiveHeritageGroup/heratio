<?php

/**
 * HelpRefreshOnUpdateTest - an update refreshes the Help Center. Help lives in
 * docs/help/ and is read into the database; Docker re-read it only at first
 * install and a git pull never did, so new articles 404'd after updates.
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

use Tests\TestCase;

class HelpRefreshOnUpdateTest extends TestCase
{
    public function test_docker_start_and_git_pull_both_refresh_help(): void
    {
        $init = file_get_contents(base_path('docker/init.sh'));
        $ingest = strpos($init, 'ahg:help-ingest-all');
        $firstInstallEnd = strpos($init, 'running pass-2 only');
        $this->assertNotFalse($ingest);
        $this->assertGreaterThan($firstInstallEnd, $ingest, 'init.sh ingests help only inside the first-install block');
        $this->assertStringContainsString('.help-version', $init, 'init.sh should re-ingest when the version changes');

        $hook = file_get_contents(base_path('hooks/post-merge'));
        $this->assertMatchesRegularExpression('/git diff --quiet ORIG_HEAD HEAD -- docs\/help.*\n.*\n.*ahg:help-ingest-all/s', $hook);
    }
}
