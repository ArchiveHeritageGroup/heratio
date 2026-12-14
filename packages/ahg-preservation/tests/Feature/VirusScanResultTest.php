<?php

/**
 * VirusScanResultTest - Heratio
 *
 * A file is "clean" or "infected" only after a virus scanner really read it.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

declare(strict_types=1);

namespace Tests\Feature;

use AhgPreservation\Services\FixityScanService;
use AhgPreservation\Services\PreservationService;
use AhgPreservation\Tools\ClamAVTool;
use AhgPreservation\Tools\NullFixityTool;
use AhgPreservation\Tools\SiegfriedTool;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VirusScanResultTest extends TestCase
{
    use DatabaseTransactions;

    private const DO = 987660001;

    private const IO = 987660000;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/virus-scan-test-'.getmypid();
        @mkdir($this->dir.'/r', 0777, true);
        file_put_contents($this->dir.'/r/a.txt', 'hello');
        config(['heratio.uploads_path' => $this->dir]);

        DB::statement('SET FOREIGN_KEY_CHECKS=0'); // fixtures only, rolled back
        DB::table('digital_object')->insert(['id' => self::DO, 'object_id' => self::IO, 'name' => 'a.txt', 'path' => '/uploads/r/']);
    }

    protected function tearDown(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
        exec('rm -rf '.escapeshellarg($this->dir));
        parent::tearDown();
    }

    /** A stand-in for clamscan that prints $line and exits with $code. */
    private function clamscan(int $code, string $line = ''): string
    {
        $bin = $this->dir.'/clamscan-'.$code;
        file_put_contents($bin, "#!/bin/sh\n[ \"\$1\" = --version ] && { echo 'ClamAV 1.4/test'; exit 0; }\necho '{$line}'\nexit {$code}\n");
        chmod($bin, 0755);

        return $bin;
    }

    private function scanWith(array $tools): array
    {
        return (new FixityScanService(app(PreservationService::class), $tools))->scanIo(self::IO);
    }

    private function records(): \Illuminate\Support\Collection
    {
        return DB::table('preservation_virus_scan')->where('digital_object_id', self::DO)->orderBy('id')->get();
    }

    public function test_tools_that_cannot_scan_never_say_clean(): void
    {
        foreach ([new NullFixityTool, new SiegfriedTool] as $tool) {
            $scan = $tool->scan($this->dir.'/r/a.txt');
            $this->assertFalse($scan['clean'], $tool->name());
            $this->assertSame('unavailable', $scan['status'], $tool->name());
        }
    }

    public function test_without_a_scanner_the_file_stays_unscanned(): void
    {
        $r = $this->scanWith([new ClamAVTool($this->dir.'/not-installed'), new NullFixityTool]);

        $this->assertSame([0, 0, 1], [$r['clean'], $r['infected'], $r['not_scanned']]);
        $this->assertCount(0, $this->records(), 'no scan record without a scan');
        $this->assertSame('warning', DB::table('preservation_event')->where('digital_object_id', self::DO)
            ->where('event_type', 'virus_check')->value('event_outcome'));
    }

    public function test_a_failing_scanner_is_an_error_not_a_result(): void
    {
        $r = $this->scanWith([new ClamAVTool($this->clamscan(2, 'ERROR: no database')), new NullFixityTool]);

        $this->assertSame([0, 0, 1], [$r['clean'], $r['infected'], $r['errors']]);
        $this->assertSame('error', $this->records()->sole()->status);
        $this->assertStringContainsString('no database', $this->records()->sole()->error_message);
    }

    public function test_real_results_are_recorded_as_before(): void
    {
        $this->assertSame(1, $this->scanWith([new ClamAVTool($this->clamscan(0))])['clean']);
        $this->assertSame(1, $this->scanWith([new ClamAVTool($this->clamscan(1, '/x/a.txt: Test.Virus FOUND'))])['infected']);
        $this->assertSame(['clean', 'infected'], $this->records()->pluck('status')->all());
        $this->assertSame('Test.Virus', $this->records()->last()->threat_name);
    }

    public function test_the_nightly_scan_retries_errors_and_replaces_false_results(): void
    {
        // Only this file is in scope: everything else counts as scanned.
        DB::table('digital_object')->where('id', '!=', self::DO)->delete();
        $run = fn (string $bin) => $this->artisan('ahg:preservation-virus-scan', ['--unscanned' => true, '--clamav-binary' => $bin]);

        $run($this->clamscan(2, 'ERROR: no database'))->assertFailed();
        $this->assertSame('error', $this->records()->last()->status);

        $run($this->clamscan(0))->assertSuccessful();
        $this->assertSame('clean', $this->records()->last()->status, 'a failed scan is tried again');

        $run($this->clamscan(1, 'x: Test.Virus FOUND'))->assertSuccessful();
        $this->assertCount(2, $this->records(), 'a scanned file is not scanned again');

        DB::table('preservation_virus_scan')->where('digital_object_id', self::DO)->delete();
        DB::table('preservation_virus_scan')->insert(['digital_object_id' => self::DO, 'scan_engine' => 'ClamAV',
            'engine_version' => 'null (no-op)', 'status' => 'clean', 'scanned_at' => now()]);
        $run($this->clamscan(1, 'x: Test.Virus FOUND'))->assertFailed();
        $this->assertSame('infected', $this->records()->last()->status, 'a "clean" from a tool that cannot scan is redone');
    }
}
