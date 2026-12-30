<?php

/**
 * AuditRemainingTest - remaining findings of the v1.171.1 source audit:
 *  H-14 the V2 generic upload stores on the private disk and reports a
 *       failed write as an error.
 *  H-15 a high-stakes audit row that cannot be signed fails the operation;
 *       any other row is written unsigned and raises an alert.
 *  H-16 SsrfGuard pins the connection to the IPs it validated.
 *  H-20 SharePoint browser actions that were never built say "not available".
 *  H-22 the AI condition scan exits "disabled", and its schedule is off.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAuditTrail\Services\ChainedAuditWriter;
use AhgAuditTrail\Services\SignedAuditRequiredException;
use AhgCore\Services\SsrfGuard;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditRemainingTest extends TestCase
{
    use DatabaseTransactions;

    private const NO_KEY = '/nonexistent/audit-remaining/inference-signing.sk';

    // ---- H-14 ----------------------------------------------------------

    private function uploadRequest(): Request
    {
        $request = Request::create('/api/v2/upload', 'POST');
        $request->files->set('files', [UploadedFile::fake()->create('note.pdf', 4, 'application/pdf')]);

        return $request;
    }

    public function test_h14_generic_upload_goes_to_the_private_disk(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $response = app(\AhgApi\Controllers\V2\UploadController::class)->upload($this->uploadRequest());

        $this->assertSame(201, $response->getStatusCode());
        $path = $response->getData(true)['data']['files'][0]['path'];
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_h14_failed_write_is_reported_as_an_error(): void
    {
        // A disk that refuses the write: storeAs() returns false (the disks
        // have throw => false), which used to be reported as uploaded.
        $disk = \Mockery::mock(\Illuminate\Contracts\Filesystem\Filesystem::class);
        $disk->shouldReceive('putFileAs')->andReturn(false);
        Storage::shouldReceive('disk')->with('local')->andReturn($disk);

        $response = app(\AhgApi\Controllers\V2\UploadController::class)->upload($this->uploadRequest());

        $this->assertSame(400, $response->getStatusCode());
        $data = $response->getData(true)['data'];
        $this->assertSame(0, $data['uploaded']);
        $this->assertSame('The file could not be stored.', $data['errors'][0]['error']);
    }

    // ---- H-15 ----------------------------------------------------------

    private function auditRow(array $cols): array
    {
        return array_merge([
            'uuid' => (string) Str::uuid(),
            'action' => 'update',
            'entity_type' => 'information_object',
            'entity_id' => 1,
            'status' => 'success',
            'created_at' => now(),
        ], $cols);
    }

    public function test_h15_high_stakes_rows_are_classified(): void
    {
        $this->assertTrue(ChainedAuditWriter::isHighStakes(['entity_type' => 'rm_disposal_action', 'action' => 'update']));
        $this->assertTrue(ChainedAuditWriter::isHighStakes(['entity_type' => 'integrity_legal_hold', 'action' => 'create']));
        $this->assertTrue(ChainedAuditWriter::isHighStakes(['entity_type' => 'x', 'action_name' => 'ai_approve']));
        $this->assertFalse(ChainedAuditWriter::isHighStakes(['entity_type' => 'information_object', 'action' => 'update']));
    }

    public function test_h15_high_stakes_row_without_a_key_fails_and_writes_nothing(): void
    {
        if (! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('ahg_audit_log not installed');
        }
        $row = $this->auditRow(['entity_type' => 'rm_disposal_action', 'action_name' => 'update']);

        try {
            (new ChainedAuditWriter(self::NO_KEY))->append($row);
            $this->fail('A high-stakes row was written without a signature.');
        } catch (SignedAuditRequiredException $e) {
            $this->assertStringContainsString('signed audit record', $e->getMessage());
        }

        $this->assertFalse(DB::table('ahg_audit_log')->where('uuid', $row['uuid'])->exists());
    }

    public function test_h15_ordinary_row_without_a_key_is_written_unsigned_with_an_alert(): void
    {
        if (! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('ahg_audit_log not installed');
        }
        Log::spy();
        $row = $this->auditRow([]);

        $id = (new ChainedAuditWriter(self::NO_KEY))->append($row);

        $this->assertNotNull($id);
        $saved = DB::table('ahg_audit_log')->where('id', $id)->first();
        $this->assertNull($saved->signature);
        Log::shouldHaveReceived('error')->withArgs(fn ($msg) => str_contains($msg, 'UNSIGNED'))->atLeast()->once();
    }

    public function test_h15_legal_hold_is_not_placed_when_its_audit_row_cannot_be_signed(): void
    {
        if (! Schema::hasTable('ahg_audit_log') || ! Schema::hasTable('integrity_legal_hold')) {
            $this->markTestSkipped('audit or legal hold tables not installed');
        }
        $this->app->instance(ChainedAuditWriter::class, new ChainedAuditWriter(self::NO_KEY));
        $before = DB::table('integrity_legal_hold')->count();

        try {
            app(\AhgIntegrity\Services\LegalHoldService::class)->placeHold(1, 'audit test', 1);
            $this->fail('The hold was placed without signed evidence.');
        } catch (SignedAuditRequiredException $e) {
            // expected
        }

        $this->assertSame($before, DB::table('integrity_legal_hold')->count());
    }

    // ---- H-16 ----------------------------------------------------------

    /** A guard whose DNS answer is fixed: it validates a public address. */
    private function guardResolvingTo(string $ip): SsrfGuard
    {
        return new class($ip) extends SsrfGuard
        {
            public function __construct(private string $ip) {}

            protected function resolveIps(string $host): array
            {
                return [$this->ip];
            }
        };
    }

    public function test_h16_pin_lists_the_validated_ips(): void
    {
        $guard = $this->guardResolvingTo('93.184.216.34');

        $this->assertSame(['rebind.example:443:93.184.216.34'], $guard->pin('https://rebind.example/x'));
        $this->assertSame(['rebind.example:8080:93.184.216.34'], $guard->pin('http://rebind.example:8080/'));
        $this->assertSame([], $guard->pin('http://93.184.216.34/'), 'an IP literal needs no pin');
        $this->assertSame(['rebind.example:443:93.184.216.34'], $guard->safeHttpOptions('https://rebind.example/')['curl'][CURLOPT_RESOLVE]);
        $this->assertFalse($guard->curlOptions('https://rebind.example/')[CURLOPT_FOLLOWLOCATION]);
    }

    public function test_h16_private_and_mapped_addresses_are_refused(): void
    {
        foreach (['127.0.0.1', '10.0.0.5', '::ffff:127.0.0.1', '169.254.169.254'] as $ip) {
            $this->assertFalse($this->guardResolvingTo($ip)->isSafeUrl('http://evil.example/'), $ip);
        }
    }

    public function test_h16_connection_goes_to_the_validated_ip_not_a_fresh_dns_answer(): void
    {
        if (! function_exists('proc_open')) {
            $this->markTestSkipped('proc_open unavailable');
        }
        // A local server on 127.0.0.1. Real DNS for "localhost" points there,
        // so an unpinned request reaches it. The guard validated a public
        // address for the same name; the pinned request must go there instead
        // (and fail to connect), never to the private server.
        // Ask the OS for a free port instead of guessing one: a random port
        // already in use left the server unstarted on a CI runner
        // (30 December 2026, run 52696028674).
        $probe = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
        fclose($probe);
        $root = sys_get_temp_dir().'/h16-'.uniqid();
        mkdir($root);
        file_put_contents($root.'/index.php', 'reached-private');
        $proc = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$port, '-t', $root], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes);

        try {
            $url = 'http://localhost:'.$port.'/';
            $up = false;
            for ($i = 0; $i < 150 && ! $up; $i++) { // up to 15 s on a slow runner
                usleep(100000);
                $up = @file_get_contents('http://127.0.0.1:'.$port.'/') === 'reached-private';
            }
            $this->assertTrue($up, 'test server did not start');

            $fetch = function (array $extra) use ($url) {
                $ch = curl_init($url);
                curl_setopt_array($ch, $extra + [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 3]);
                $body = curl_exec($ch);
                curl_close($ch);

                return $body;
            };

            $this->assertSame('reached-private', $fetch([]), 'control: unpinned DNS reaches the private server');
            // 203.0.113.0/24 (TEST-NET-3) is documentation space that never
            // answers and passes the public-address check; the guard is told
            // the name resolved there.
            $pinned = $this->guardResolvingTo('203.0.113.10')->pin($url);
            $this->assertSame(['localhost:'.$port.':203.0.113.10'], $pinned);
            $this->assertNotSame('reached-private', $fetch([CURLOPT_RESOLVE => $pinned]));
        } finally {
            proc_terminate($proc);
            proc_close($proc);
            @unlink($root.'/index.php');
            @rmdir($root);
        }
    }

    // ---- H-20 ----------------------------------------------------------

    public function test_h20_sharepoint_unbuilt_actions_say_not_available(): void
    {
        $c = app(\AhgSharePoint\Controllers\SharePointController::class);

        $test = $c->tenantTest(Request::create('/sharepoint/tenants/1/test', 'POST'), 1);
        $this->assertSame(501, $test->getStatusCode());
        $this->assertSame('not_available', $test->getData(true)['status']);

        $browse = $c->driveBrowse(Request::create('/sharepoint/drives/browse'));
        $this->assertSame('not_available', $browse->getData(true)['status']);

        $edit = $c->tenantEdit(Request::create('/sharepoint/tenants/1', 'POST'), 1);
        $this->assertTrue($edit->isRedirect(route('sharepoint.tenants')));

        $mapping = $c->mapping(Request::create('/sharepoint/drives/7/mapping'), 7);
        $this->assertTrue($mapping->isRedirect(route('sharepoint.mappings', ['drive_id' => 7])));
    }

    // ---- H-22 ----------------------------------------------------------

    public function test_h22_condition_scan_exits_disabled_and_is_not_scheduled(): void
    {
        // heratio#1865: the scan works now; it still exits DISABLED when its address is off the gateway.
        \Illuminate\Support\Facades\DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'ai_condition_service_url'], ['setting_value' => 'http://192.168.0.76:11434/api/chat', 'setting_group' => 'ai_condition']);
        \AhgCore\Services\AhgSettingsService::clearCache();
        $code = Artisan::call('ahg:ai-condition-scan');
        \AhgCore\Services\AhgSettingsService::clearCache();
        $this->assertSame(\AhgAiServices\Commands\AiConditionScanCommand::DISABLED, $code);
        $this->assertNotSame(0, $code);

        $seed = collect(app(\AhgCore\Services\CronSchedulerService::class)->getDefaultSchedules())
            ->firstWhere('slug', 'ai-condition-scan');
        $this->assertFalse($seed['is_enabled']);
        $this->assertStringStartsWith('Off by default', $seed['description']);
    }
}
