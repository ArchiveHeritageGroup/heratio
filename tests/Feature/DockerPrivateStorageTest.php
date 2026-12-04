<?php

/**
 * DockerPrivateStorageTest - on Docker, staff-only files (ConAss photos and
 * reports, generated finding aids) live on a volume, so a rebuild does not
 * lose them while the database still points at them, and that volume is not
 * the uploads folder, which is served to the web.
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

use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class DockerPrivateStorageTest extends TestCase
{
    public function test_staff_only_paths_are_on_a_volume_outside_uploads(): void
    {
        foreach (['docker/docker-compose.yml', 'docker/docker-compose.client.yml'] as $file) {
            $compose = Yaml::parseFile(base_path($file));
            $heratio = $compose['services']['heratio'];
            $mounts = [];
            foreach ($heratio['volumes'] as $v) {
                [$name, $target] = explode(':', $v, 3) + [1 => ''];
                if (isset($compose['volumes']) && array_key_exists($name, $compose['volumes'])) {
                    $mounts[] = rtrim($target, '/');
                }
            }
            $uploads = rtrim($heratio['environment']['HERATIO_UPLOADS_PATH'], '/');

            foreach (['HERATIO_CONDITION_SYNC_PATH', 'HERATIO_FINDING_AIDS_PATH'] as $key) {
                $path = rtrim((string) ($heratio['environment'][$key] ?? ''), '/');
                $this->assertNotSame('', $path, "$file sets no $key, so the files stay inside the container");
                $onVolume = array_filter($mounts, fn ($m) => $path === $m || str_starts_with($path.'/', $m.'/'));
                $this->assertNotEmpty($onVolume, "$file: $key ($path) is not on a named volume, so a rebuild loses it");
                $this->assertFalse($path === $uploads || str_starts_with($path.'/', $uploads.'/'), "$file: $key is inside the served uploads folder");
            }
        }
    }
}
