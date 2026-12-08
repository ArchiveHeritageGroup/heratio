<?php

/**
 * RicExplorerStoreIsolationTest - the RiC explorer data endpoints answer from
 * this install's own database, filtered by the record-page visibility rules,
 * not from the triplestore. A stand-in triplestore answers every query with an
 * entity that is not in the database; it must not reach anyone.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Support\StatusRow;
use AhgRic\Controllers\RicController;
use AhgRic\Controllers\RicValidationController;
use AhgRic\Services\RelationshipService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RicExplorerStoreIsolationTest extends TestCase
{
    use DatabaseTransactions;

    private const STORE_ONLY = 'Store-only entity';

    private int $draft;

    private int $published;

    private int $storeOnly;

    private int $draftFile;

    private string $draftTitle;

    private string $publishedTitle;

    protected function setUp(): void
    {
        parent::setUp();
        \AhgCore\Services\AclService::forgetUser();
        $this->draftTitle = 'Isolation draft '.uniqid();
        $this->publishedTitle = 'Isolation published '.uniqid();
        $this->draft = $this->record(159, $this->draftTitle);
        $this->published = $this->record(160, $this->publishedTitle);
        $this->draftFile = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $this->draftFile, 'object_id' => $this->draft, 'name' => 'isolation-'.uniqid().'.jpg', 'path' => '/uploads/r/x/', 'mime_type' => 'image/jpeg']);
        $this->storeOnly = (int) DB::table('object')->max('id') + 100000;
        $this->app->forgetInstance(\AhgCore\Services\DisclosureGate::class);
        $this->fakeStore();
    }

    /** Every store query answers with an entity, and a neighbour, that the database does not hold. */
    private function fakeStore(): void
    {
        $base = 'https://store.example.test/other/recordset/';
        $v = fn ($x) => ['value' => $x];
        $row = [
            's' => $v($base.$this->storeOnly), 'subject' => $v($base.$this->storeOnly), 'uri' => $v($base.$this->storeOnly),
            'related' => $v($base.($this->storeOnly + 1)), 'object' => $v($base.($this->storeOnly + 1)),
            'o' => $v($base.($this->storeOnly + 1)), 'target' => $v($base.($this->storeOnly + 1)),
            'pred' => $v('https://www.ica.org/standards/RiC/ontology#hasOrHadPart'),
            'predicate' => $v('https://www.ica.org/standards/RiC/ontology#hasOrHadPart'),
            'p' => $v('https://www.ica.org/standards/RiC/ontology#hasOrHadPart'),
            'dir' => $v('out'), 'direction' => $v('outgoing'),
            'type' => $v('https://www.ica.org/standards/RiC/ontology#RecordSet'),
            'n' => $v($base.($this->storeOnly + 1)), 'title' => $v(self::STORE_ONLY),
            'label' => $v(self::STORE_ONLY), 'relLabel' => $v(self::STORE_ONLY), 'sLabel' => $v(self::STORE_ONLY), 'oLabel' => $v(self::STORE_ONLY),
        ];
        $result = ['results' => ['bindings' => [$row]]];
        $GLOBALS['ric_isolation_fake_store'] = $result;

        $this->app->bind(RicController::class, fn () => new class extends RicController
        {
            protected function executeSparql(string $query, string $endpoint, string $username, string $password): ?array
            {
                return $GLOBALS['ric_isolation_fake_store'];
            }
        });
        $this->app->bind(RicValidationController::class, fn () => new class extends RicValidationController
        {
            protected function executeSparql(string $query, string $endpoint, string $username, string $password): ?array
            {
                return $GLOBALS['ric_isolation_fake_store'];
            }
        });
        $this->app->bind(RelationshipService::class, fn () => new class extends RelationshipService
        {
            protected function executeSparql(string $query): ?array
            {
                return $GLOBALS['ric_isolation_fake_store'];
            }
        });
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function record(int $status, string $title): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'identifier' => 'iso-'.$id, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        StatusRow::set($id, 158, $status);

        return $id;
    }

    private function admin(): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'iso-'.$id, 'email' => uniqid('iso-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function dataUrls(string $id): array
    {
        return ["/ric-api/data?id=$id", "/admin/ric/data?id=$id", "/ricExplorer/getData?id=$id"];
    }

    public function test_a_visitor_gets_404_for_an_unpublished_record_and_its_file(): void
    {
        foreach ([...$this->dataUrls((string) $this->draft), ...$this->dataUrls((string) $this->draftFile)] as $url) {
            $this->assertSame(404, $this->get($url)->status(), $url);
        }
    }

    public function test_an_id_that_is_not_a_record_here_returns_nothing_from_the_store(): void
    {
        $f = $this->storeOnly;
        $urls = [...$this->dataUrls((string) $f), "/ric-api/graph-summary/$f", "/ric-api/relations/$f", "/admin/ric/export/jsonld?id=$f"];
        foreach ($urls as $url) {
            $res = $this->get($url);
            $this->assertSame(404, $res->status(), $url);
            $this->assertStringNotContainsString(self::STORE_ONLY, $res->getContent(), $url);
        }
        // Staff do not get them either.
        $admin = $this->admin();
        foreach ($urls as $url) {
            $this->assertStringNotContainsString(self::STORE_ONLY, $this->actingAs($admin)->get($url)->getContent(), $url);
        }
    }

    public function test_a_published_records_graph_holds_no_store_neighbours(): void
    {
        $p = $this->published;
        foreach ([...$this->dataUrls((string) $p), "/ric-api/graph-summary/$p", "/ric-api/relations/$p", "/admin/ric/export/jsonld?id=$p"] as $url) {
            $res = $this->get($url);
            $res->assertOk();
            $this->assertStringNotContainsString(self::STORE_ONLY, $res->getContent(), $url);
        }
        $this->get("/admin/ric/export/jsonld?id=$p")->assertSee($this->publishedTitle);
    }

    public function test_the_overview_lists_only_published_records_and_nothing_from_the_store(): void
    {
        foreach ($this->dataUrls('overview') as $url) {
            $res = $this->get($url)->assertOk();
            $this->assertStringContainsString($this->publishedTitle, $res->getContent(), $url);
            $this->assertStringNotContainsString($this->draftTitle, $res->getContent(), $url);
            $this->assertStringNotContainsString(self::STORE_ONLY, $res->getContent(), $url);
        }
    }

    public function test_store_dashboards_are_for_administrators_only(): void
    {
        foreach (['/ric-api/dashboard', '/ric-api/stats'] as $url) {
            $res = $this->get($url);
            $this->assertContains($res->status(), [302, 401, 403], $url);
            $this->assertStringNotContainsString('queue_status', $res->getContent(), $url);
        }
        $admin = $this->admin();
        foreach (['/ric-api/dashboard', '/ric-api/stats'] as $url) {
            $this->assertNotContains($this->actingAs($admin)->get($url)->status(), [302, 401, 403], $url);
        }
    }

    public function test_staff_can_still_use_the_explorer_and_export(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/ric/explorer')->assertOk();
        $this->actingAs($admin)->get("/admin/ric/data?id={$this->draft}")->assertOk()->assertSee($this->draftTitle);
        $this->actingAs($admin)->get('/ric-api/data?id=overview')->assertOk()->assertSee($this->draftTitle);
        $this->actingAs($admin)->get("/admin/ric/export/jsonld?id={$this->draft}")->assertOk()->assertSee($this->draftTitle);
    }
}
