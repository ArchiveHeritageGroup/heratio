<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Every package view must compile to valid PHP. "@endif@if(...)" without a
 * space compiles to a syntax error, and the page is a 500 for everyone.
 */
class BladeViewsCompileTest extends TestCase
{
    public function test_every_package_view_compiles_to_valid_php(): void
    {
        $bad = [];
        $files = new \RegexIterator(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('packages'), \FilesystemIterator::SKIP_DOTS)), '/\.blade\.php$/');
        foreach ($files as $file) {
            try {
                token_get_all(Blade::compileString(file_get_contents($file->getPathname())), TOKEN_PARSE);
            } catch (\Throwable $e) {
                $bad[] = substr($file->getPathname(), strlen(base_path()) + 1).': '.$e->getMessage();
            }
        }
        sort($bad);
        $this->assertSame([], $bad);
    }

    /** {{ }} escapes already: {{ e($x) }} escaped twice, so "Smith & Sons" read "Smith &amp; Sons" on the page. */
    public function test_no_view_escapes_twice(): void
    {
        $twice = [];
        foreach (array_merge(glob(base_path('packages/*/resources/views')), [resource_path('views')]) as $dir) {
            foreach (\Illuminate\Support\Facades\File::allFiles($dir) as $file) {
                if (preg_match('/(?<!@)\{\{(?!--|\{)\s*e\(/', $file->getContents())) {
                    $twice[] = $file->getPathname();
                }
            }
        }
        $this->assertSame([], $twice);
    }

    /** A bare function in a view is a fatal error the second time the page is drawn in one process. */
    public function test_functions_declared_in_views_are_guarded(): void
    {
        $bare = [];
        foreach (\Illuminate\Support\Facades\File::allFiles(base_path('packages')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php') || str_ends_with($file->getFilename(), '-js.blade.php')) {
                continue;
            }
            $php = preg_replace('/<script.*?<\/script>/s', '', $file->getContents());
            preg_match_all('/^\s*function\s+(\w+)\s*\(/m', $php, $m);
            foreach ($m[1] as $name) {
                if (! str_contains($php, "function_exists('{$name}')")) {
                    $bare[] = $file->getRelativePathname().' '.$name;
                }
            }
        }
        $this->assertSame([], $bare);
    }

    /** value=\"x\" in plain HTML sends the quotes too, so the choice never matches anything. */
    public function test_no_view_has_backslashed_attributes(): void
    {
        $bad = [];
        foreach (\Illuminate\Support\Facades\File::allFiles(base_path('packages')) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')
                && preg_match('/<option[^>\n]*=\\\\"\{\{/', preg_replace('/<script.*?<\/script>|@php.*?@endphp|<\?php.*?\?>/s', '', $file->getContents()))) {
                $bad[] = $file->getRelativePathname();
            }
        }
        $this->assertSame([], $bad);
    }
}
