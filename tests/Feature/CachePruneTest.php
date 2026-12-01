<?php

/**
 * CachePruneTest - expired file-cache entries are deleted and nothing else is;
 * a crawler browsing with filters leaves nothing in the cache.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use AhgCore\Services\DeliveryLog;
use Illuminate\Cache\FileStore;
use Illuminate\Filesystem\Filesystem;
use Tests\TestCase;

class CachePruneTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/ahg-cp-'.uniqid();
        mkdir($this->dir);
        config(['cache.stores.file.path' => $this->dir, 'cache.stores.file.driver' => 'file', 'cache.default' => 'file']);
    }

    protected function tearDown(): void
    {
        config(['cache.default' => 'array']);
        shell_exec('rm -rf '.escapeshellarg($this->dir));
        parent::tearDown();
    }

    /** A real cache entry, as the framework writes it, with its expiry moved. */
    private function entry(string $key, mixed $value, int $expiry, int $mtime): string
    {
        $store = new FileStore(new Filesystem, $this->dir);
        $store->put($key, $value, 300);
        $path = $store->path($key);
        file_put_contents($path, $expiry.substr(file_get_contents($path), 10));
        touch($path, $mtime);

        return $path;
    }

    public function test_only_expired_entries_go(): void
    {
        $old = time() - 7200;
        $gone = [];
        foreach (['a' => [1, 2], 'i' => 7, 's' => 'x', 'b' => true, 'N' => null, 'd' => 1.5, 'O' => (object) ['a' => 1]] as $k => $v) {
            $gone[] = $this->entry('expired-'.$k, $v, $old, $old);
        }
        $kept = [
            $this->entry('live', 1, time() + 600, $old),
            $this->entry('forever', 1, 9999999999, $old),
            $this->entry('just expired', 1, time() - 60, $old),
            $this->entry('just written', 1, $old, time()),
        ];
        $folder = dirname($kept[0]);
        foreach (['notes.txt' => 'hello', str_repeat('a', 40) => 'not a cache entry'] as $name => $body) {
            file_put_contents("$folder/$name", $body);
            touch("$folder/$name", $old);
            $kept[] = "$folder/$name";
        }
        $outside = $this->dir.'-outside';
        file_put_contents($outside, $old.'i:1;');
        touch($outside, $old);
        symlink($outside, "$folder/".str_repeat('b', 40));

        $this->artisan('ahg:cache-prune', ['--dry-run' => true])->assertSuccessful();
        $this->assertSame([], array_filter($gone, fn ($p) => ! file_exists($p)), 'a dry run deletes nothing');

        $this->artisan('ahg:cache-prune')->assertSuccessful();
        $this->assertSame([], array_filter($gone, 'file_exists'));
        $this->assertSame([], array_filter($kept, fn ($p) => ! file_exists($p)));
        $this->assertFileExists($outside, 'a link is never followed');
        $this->assertTrue(is_link("$folder/".str_repeat('b', 40)));
        unlink($outside);
    }

    public function test_it_stops_at_the_time_limit_and_ignores_other_stores(): void
    {
        $p = $this->entry('x', 1, time() - 7200, time() - 7200);
        $this->artisan('ahg:cache-prune', ['--minutes' => 0])->expectsOutputToContain('time limit')->assertSuccessful();
        $this->assertFileExists($p);
        config(['cache.default' => 'array']);
        $this->artisan('ahg:cache-prune')->expectsOutputToContain('not kept in files')->assertSuccessful();
        $this->assertFileExists($p);
    }

    public function test_a_crawler_saves_no_counts_and_a_visitor_does(): void
    {
        config(['cache.default' => 'array']);
        $this->assertTrue(DeliveryLog::isCrawler('Mozilla/5.0 (compatible; bingbot/2.0)'));
        $this->assertFalse(DeliveryLog::isCrawler('Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/130.0'));

        $keys = [];
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Cache\Events\KeyWritten::class, function ($e) use (&$keys) {
            if (str_starts_with($e->key, 'ahg_display:')) {
                $keys[] = $e->key;
            }
        });
        $url = '/glam/browse?hasDigital=1&query=prune'.uniqid();
        $this->get($url, ['User-Agent' => 'Mozilla/5.0 (compatible; bingbot/2.0)'])->assertOk();
        $this->assertSame([], preg_grep('/^ahg_display:(facet|count|textids):/', $keys), 'nothing saved for a crawler');
        $this->get($url, ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Firefox/130.0'])->assertOk();
        $this->assertNotSame([], preg_grep('/^ahg_display:facet:/', $keys), 'a visitor still gets cached counts');
        $this->assertNotSame([], preg_grep('/^ahg_display:count:/', $keys));
    }
}
