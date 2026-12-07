<?php

/**
 * Heratio's artisan commands act on Heratio only. Five old commands shelled
 * out to another application installed on the same host: heratio:cache:clear
 * emptied its cache folder on every run, and four others ran that
 * application's own tools against its data. They now clear Heratio's caches,
 * forward to Heratio's equivalents, or (the job worker) refuse with a pointer.
 */

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class NoOtherAppCommandsTest extends TestCase
{
    public function test_no_console_command_reaches_outside_heratio(): void
    {
        $root = base_path();
        foreach (glob(app_path('Console/Commands/*.php')) as $file) {
            $src = file_get_contents($file);
            $rel = substr($file, strlen($root) + 1);
            $this->assertStringNotContainsString('/usr/share/nginx/archive', $src, "{$rel} points at another application");
            $this->assertDoesNotMatchRegularExpression('/\b(passthru|shell_exec|system|exec|proc_open|popen)\s*\(\s*[\'"](rm|php)\b/', $src, "{$rel} shells out");
        }
    }

    public function test_cache_clear_only_runs_laravel_cache_commands(): void
    {
        $src = file_get_contents(app_path('Console/Commands/CacheClearCommand.php'));
        preg_match_all("/->call\('([^']+)'/", $src, $m);
        $this->assertSame(['cache:clear', 'view:clear', 'route:clear', 'config:clear'], $m[1]);
        $this->assertDoesNotMatchRegularExpression('/\b(passthru|shell_exec|exec|system|unlink|rmdir)\s*\(/', $src);
    }

    public function test_old_command_names_forward_to_heratio_equivalents(): void
    {
        foreach ([
            'ImportCsvCommand' => 'ahg:csv-import',
            'DigitalObjectRegenCommand' => 'ahg:regen-derivatives',
            'SearchPopulateCommand' => 'ahg:search-populate',
        ] as $class => $target) {
            $this->assertArrayHasKey($target, Artisan::all(), "{$target} must exist");
            $this->assertStringContainsString("->call('{$target}'", file_get_contents(app_path("Console/Commands/{$class}.php")));
        }
    }

    public function test_job_worker_is_retired_with_a_pointer(): void
    {
        $this->artisan('heratio:jobs:worker', ['--once' => true])
            ->expectsOutputToContain('queue:work')
            ->assertExitCode(1);
    }
}
