<?php

/**
 * PhotoWithoutImageMagickTest - a condition photo is still saved when ImageMagick
 * is missing, unless the site asks for photo metadata to be removed: then the
 * upload is refused rather than kept with its GPS and camera details.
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

use AhgCore\Services\AhgSettingsService;
use AhgMediaProcessing\Services\PhotoProcessor;
use AhgMediaProcessing\Services\PhotoProcessorException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PhotoWithoutImageMagickTest extends TestCase
{
    use DatabaseTransactions;

    private string $dir;

    private string|false $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/photo-noim-'.uniqid();
        mkdir($this->dir.'/bin', 0777, true);
        // A convert that always fails, first on the PATH: what a server without ImageMagick looks like.
        file_put_contents($this->dir.'/bin/convert', "#!/bin/sh\necho 'convert: not found' >&2\nexit 127\n");
        chmod($this->dir.'/bin/convert', 0755);
        $this->path = getenv('PATH');
        putenv('PATH='.$this->dir.'/bin:'.$this->path);
        config(['heratio.uploads_path' => $this->dir.'/uploads']);
        AhgSettingsService::set('photo_upload_path', '');
        AhgSettingsService::set('photo_auto_rotate', '1');
        AhgSettingsService::set('photo_auto_orient', '0');
        AhgSettingsService::set('photo_exif_strip', '0');
        AhgSettingsService::clearCache();
    }

    protected function tearDown(): void
    {
        putenv('PATH='.$this->path);
        exec('rm -rf '.escapeshellarg($this->dir));
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function upload(): array
    {
        $file = UploadedFile::fake()->image('damage.jpg', 40, 30);

        return (new PhotoProcessor)->process($file->getPathname(), 'damage.jpg');
    }

    public function test_the_photo_is_kept_as_uploaded(): void
    {
        $result = $this->upload();

        $this->assertFileExists($result['path']);
        $this->assertSame([40, 30], [$result['width'], $result['height']]);
        $this->assertSame([], $result['thumbnails'], 'no thumbnails without ImageMagick, and no error either');
    }

    public function test_the_upload_is_refused_when_metadata_must_be_removed(): void
    {
        AhgSettingsService::set('photo_exif_strip', '1');
        AhgSettingsService::clearCache();

        $this->expectException(PhotoProcessorException::class);
        $this->upload();
    }
}
