<?php

namespace Tests\Unit;

use AhgCore\Console\Commands\NasWatchdogCommand;
use Tests\TestCase;

class NasWatchdogCanaryTest extends TestCase
{
    private function canary(string $path, string $uploads): string
    {
        config(['heratio.uploads_path' => $uploads]);

        return (new \ReflectionMethod(NasWatchdogCommand::class, 'canary'))->invoke(app(NasWatchdogCommand::class), $path);
    }

    public function test_nas_mounted_as_the_uploads_folder_needs_no_archive_folder(): void
    {
        $this->assertSame('/srv/uploads', $this->canary('/srv/uploads', '/srv/uploads'));
    }

    public function test_uploads_folder_below_the_mount_is_the_canary(): void
    {
        $this->assertSame('/mnt/nas/heratio/archive', $this->canary('/mnt/nas/heratio/', '/mnt/nas/heratio/archive'));
    }

    public function test_uploads_elsewhere_keeps_the_archive_canary(): void
    {
        $this->assertSame('/mnt/nas/archive', $this->canary('/mnt/nas', '/mnt/nas-other/up'));
        $this->assertSame('/mnt/nas/archive', $this->canary('/mnt/nas', ''));
    }
}
