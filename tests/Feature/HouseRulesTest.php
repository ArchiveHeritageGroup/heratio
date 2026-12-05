<?php

/**
 * House rules that keep coming back unless something checks them:
 * - no long dashes (U+2013, U+2014, U+2015) in package views or help articles;
 * - no "AtoM" or "Spectrum" in visible (translated) view text, outside the
 *   marketing pages and the translation credit in the language menu;
 * - no hard-coded PSIS tree or old install paths in package code - files are
 *   found through config('heratio.uploads_path') / config('heratio.storage_path').
 *
 * Pure file scan: no database, no HTTP.
 */

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class HouseRulesTest extends TestCase
{
    private const LONG_DASH = '/[\x{2013}\x{2014}\x{2015}]/u';

    /** View files allowed to name AtoM / Spectrum in visible text. */
    private const WORDING_ALLOWED = [
        'packages/ahg-marketing/',                                              // compare pages + migration offer
        'packages/ahg-theme-b5/resources/views/partials/menus/culture-switcher.blade.php', // translation credit
    ];

    /** CLI option defaults that point at an AtoM XLIFF source on purpose (migration tools). */
    private const PATH_ALLOWED = [
        'packages/ahg-core/src/Commands/TranslationMtBatchCommand.php',
        'packages/ahg-core/src/Commands/TranslationCoverageCommand.php',
        'packages/ahg-core/src/Commands/TranslationImportXliffCommand.php',
    ];

    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    /** @return array<int,string> relative paths */
    private function files(string $glob, string $suffix): array
    {
        $out = [];
        foreach (glob($this->root().'/'.$glob, GLOB_ONLYDIR) ?: [] as $dir) {
            // A package linked in from another repository is that project's code, not Heratio's.
            if (preg_match('#/packages/([^/]+)/#', $dir.'/', $m) && is_link($this->root().'/packages/'.$m[1])) {
                continue;
            }
            $it =new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->isFile() && str_ends_with($file->getFilename(), $suffix)) {
                    $out[] = substr($file->getPathname(), strlen($this->root()) + 1);
                }
            }
        }

        return $out;
    }

    private function allowed(string $rel, array $list): bool
    {
        foreach ($list as $prefix) {
            if (str_starts_with($rel, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function test_no_long_dashes_in_views_or_help(): void
    {
        $files = array_merge(
            $this->files('packages/*/resources/views', '.blade.php'),
            $this->files('docs/help', '.md'),
        );
        $hits = [];
        foreach ($files as $rel) {
            foreach (file($this->root().'/'.$rel) as $i => $line) {
                if (preg_match(self::LONG_DASH, $line)) {
                    $hits[] = $rel.':'.($i + 1);
                }
            }
        }
        $this->assertSame([], $hits, 'Use a plain hyphen, not a long dash');
    }

    public function test_no_atom_or_spectrum_in_visible_view_text(): void
    {
        // Translated strings are the visible text: __('...'), @lang('...'), trans('...').
        $pattern = '/(?:__|@lang|trans)\(\s*([\'"])((?:(?!\1).)*\b(?:AtoM|Spectrum)\b(?:(?!\1).)*)\1/';
        $hits = [];
        foreach ($this->files('packages/*/resources/views', '.blade.php') as $rel) {
            if ($this->allowed($rel, self::WORDING_ALLOWED)) {
                continue;
            }
            foreach (file($this->root().'/'.$rel) as $i => $line) {
                if (preg_match($pattern, $line, $m)) {
                    $hits[] = $rel.':'.($i + 1).' '.$m[2];
                }
            }
        }
        $this->assertSame([], $hits, 'Say "Heratio" / "collections procedures" in visible text');
    }

    public function test_no_hard_coded_psis_or_old_install_paths_in_package_code(): void
    {
        $hits = [];
        foreach ($this->files('packages/*/src', '.php') as $rel) {
            if ($this->allowed($rel, self::PATH_ALLOWED)) {
                continue;
            }
            foreach (file($this->root().'/'.$rel) as $i => $line) {
                if (preg_match('#^\s*(\*|//|\#|/\*)#', $line)) {
                    continue; // comments (e.g. "Migrated from ...") are not paths the code uses
                }
                if (preg_match('#/usr/share/nginx/(archive|heratio/uploads|heratio/public)\b#', $line)) {
                    $hits[] = $rel.':'.($i + 1);
                }
            }
        }
        $this->assertSame([], $hits, "Use config('heratio.uploads_path') / config('heratio.storage_path')");
    }
}
