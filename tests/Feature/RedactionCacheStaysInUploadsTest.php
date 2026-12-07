<?php

/**
 * Redaction cache rows written while uploads lived in another application's
 * tree point there. They must not be served as the cached copy (a re-render
 * into Heratio's own uploads follows), and invalidate() must never delete a
 * file outside Heratio's uploads.
 */

namespace Tests\Feature;

use AhgInformationObjectManage\Services\RedactionRenderService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RedactionCacheStaysInUploadsTest extends TestCase
{
    use DatabaseTransactions;

    private string $uploads;

    private string $outside;

    protected function setUp(): void
    {
        parent::setUp();
        $base = sys_get_temp_dir().'/redact-'.getmypid();
        $this->uploads = $base.'/uploads';
        $this->outside = $base.'/other-app';
        @mkdir($this->uploads.'/redaction-cache/1', 0777, true);
        @mkdir($this->outside.'/redaction-cache/1', 0777, true);
        config(['heratio.uploads_path' => $this->uploads]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg(dirname($this->uploads)));
        parent::tearDown();
    }

    public function test_inside_uploads_only_accepts_paths_under_the_uploads_folder(): void
    {
        $in = $this->uploads.'/redaction-cache/1/a.pdf';
        $out = $this->outside.'/redaction-cache/1/a.pdf';
        file_put_contents($in, 'x');
        file_put_contents($out, 'x');
        @symlink($out, $this->uploads.'/redaction-cache/1/link.pdf');

        $this->assertTrue(RedactionRenderService::insideUploads($in));
        $this->assertFalse(RedactionRenderService::insideUploads($out));
        $this->assertFalse(RedactionRenderService::insideUploads($this->uploads.'/redaction-cache/1/link.pdf'), 'a link out is outside');
        $this->assertFalse(RedactionRenderService::insideUploads($this->uploads.'/../other-app/redaction-cache/1/a.pdf'));
        $this->assertFalse(RedactionRenderService::insideUploads(''));
    }

    public function test_invalidate_never_deletes_a_file_outside_uploads(): void
    {
        $io = 990000001;
        $in = $this->uploads.'/redaction-cache/1/in.pdf';
        $out = $this->outside.'/redaction-cache/1/out.pdf';
        file_put_contents($in, 'x');
        file_put_contents($out, 'x');
        foreach ([$in, $out] as $i => $p) {
            DB::table('privacy_redaction_cache')->insert([
                'object_id' => $io, 'digital_object_id' => $io + $i, 'original_path' => '/x', 'redacted_path' => $p,
                'file_type' => 'pdf', 'regions_hash' => str_repeat((string) $i, 64), 'region_count' => 1, 'file_size' => 1, 'generated_at' => now(),
            ]);
        }

        app(RedactionRenderService::class)->invalidate($io);

        $this->assertFileDoesNotExist($in, 'own cache file removed');
        $this->assertFileExists($out, 'the other application\'s file is left alone');
        $this->assertSame(0, DB::table('privacy_redaction_cache')->where('object_id', $io)->count());
    }
}
