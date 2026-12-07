<?php

namespace Tests\Feature;

use PHPUnit\Framework\TestCase;

/**
 * Audit H-30/H-31: no key material, live environment file or app binary may be
 * tracked in git. Reads `git ls-files`, so it checks what would be pushed, not
 * what happens to be on disk (a local .env is fine; a committed one is not).
 */
class NoSecretsInRepoTest extends TestCase
{
    /** Paths (relative to the repo root) that must never be tracked. */
    private const FORBIDDEN = [
        '/\.(sk|pem|key|apk)$/i',              // private keys, certificates, Android packages
        '#(^|/)id_rsa[^/]*$#',                 // SSH keys and their .pub siblings
        '#(^|/)\.env(\.[^/]+)?$#',            // .env, .env.production ... (*.example allowed below)
        '#^storage/keys/#',                    // per-install signing keys
    ];

    public function test_no_secret_shaped_files_are_tracked(): void
    {
        $root = dirname(__DIR__, 2);
        if (! is_dir($root.'/.git') && ! is_file($root.'/.git')) {
            $this->markTestSkipped('not a git checkout (e.g. a packaged image)');
        }

        $out = [];
        $code = 0;
        exec('git -C '.escapeshellarg($root).' ls-files -z 2>/dev/null', $out, $code);
        $this->assertSame(0, $code, 'git ls-files failed');

        $files = array_filter(explode("\0", implode("\n", $out)));
        $this->assertNotEmpty($files, 'git ls-files returned nothing');

        $hits = array_values(array_filter($files, static function (string $f): bool {
            if (str_ends_with($f, '.example')) {
                return false; // templates such as .env.example carry no secrets
            }
            foreach (self::FORBIDDEN as $re) {
                if (preg_match($re, $f)) {
                    return true;
                }
            }

            return false;
        }));

        $this->assertSame([], $hits, "Secret-shaped files are tracked in git:\n".implode("\n", $hits));
    }
}
