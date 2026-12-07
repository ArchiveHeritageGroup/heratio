<?php

/**
 * StaffPagesSmokeTest - signs in as an administrator and opens every
 * parameterless GET page that sits behind the auth, admin or staff
 * middleware. None may answer 500 or show raw exception text.
 *
 * Routes whose name or path suggests a side effect (log out, run, sync,
 * delete, purge, file downloads and the like) are skipped: a GET there may
 * change data or stream a file, which is not what a smoke test is for.
 * Outbound HTTP through Laravel's client is faked as "service unavailable",
 * so a page must cope with a remote service being down rather than wait on it.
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

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StaffPagesSmokeTest extends TestCase
{
    use DatabaseTransactions;

    /** Name or path words that suggest a GET with a side effect or a file stream. */
    private const SIDE_EFFECT = '/(^|[.\/_-])(logout|log-out|signout|run|runs?-now|sync|delete|destroy|remove|purge|clear|flush|reset|export|download|stream|backup|restore|reindex|rebuild|harvest|import|process|execute|trigger|send|retry|toggle|approve|reject|cancel|lift|generate|regenerate|refresh|ping|test-connection|impersonate|switch|cron)([.\/_-]|$)/i';

    /** Raw error text that must never reach a staff page. */
    private const RAW_ERRORS = [
        'SQLSTATE[',
        'Stack trace:',
        'Whoops\\',
        'Symfony\\Component\\ErrorHandler',
        'Call to undefined',
        'Undefined variable $',
        'Undefined array key',
        'Attempt to read property',
        'must be of type',
    ];

    /** Pages whose job is to show logged errors: only the status is checked there. */
    private const LOG_VIEWERS = ['settings.error-log'];

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'smoke-'.$id, 'email' => uniqid('smoke-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    /** @return array<string, string> uri => route name */
    private function staffPages(): array
    {
        $pages = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! in_array('GET', $route->methods(), true) || str_contains($uri, '{')) {
                continue;
            }
            $middleware = array_filter($route->gatherMiddleware(), 'is_string');
            if (! preg_grep('/^(auth|admin|staff)(:|$)/', $middleware)) {
                continue;
            }
            $name = (string) $route->getName();
            if (preg_match(self::SIDE_EFFECT, $name) || preg_match(self::SIDE_EFFECT, '/'.$uri)) {
                continue;
            }
            $pages['/'.ltrim($uri, '/')] = $name;
        }
        ksort($pages);

        return $pages;
    }

    public function test_staff_pages_open_without_a_server_error(): void
    {
        Http::fake(fn () => Http::response(['error' => 'unavailable'], 503));
        $this->actingAs($this->admin());

        $pages = $this->staffPages();
        $this->assertGreaterThan(100, count($pages), 'the router lists the staff pages');

        $failures = [];
        foreach ($pages as $uri => $name) {
            AclService::forgetUser();
            $response = $this->get($uri);
            $status = $response->getStatusCode();
            // The admin error-log banner quotes the latest logged error by
            // design; that is the log speaking, not this page failing.
            $body = (string) preg_replace('/\d+ unread errors? - latest:.*?<\/span>/s', '', (string) $response->getContent());
            if ($status >= 500) {
                $e = $response->exception;
                $why = $e ? ' - '.class_basename($e).': '.mb_substr($e->getMessage(), 0, 300).' @ '.str_replace(base_path().'/', '', $e->getFile()).':'.$e->getLine() : '';
                $failures[] = "{$status} {$uri} ({$name}){$why}";

                continue;
            }
            if (in_array($name, self::LOG_VIEWERS, true)) {
                continue;
            }
            foreach (self::RAW_ERRORS as $needle) {
                if (str_contains($body, $needle)) {
                    $failures[] = "raw error '{$needle}' on {$uri} ({$name})";
                    break;
                }
            }
        }

        $this->assertSame([], $failures, count($failures).' staff page(s) failed:'."\n".implode("\n", $failures));
    }
}
