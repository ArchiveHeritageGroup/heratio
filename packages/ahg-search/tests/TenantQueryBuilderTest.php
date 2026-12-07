<?php

/**
 * TenantQueryBuilderTest - audit H-27: the Elasticsearch tenant filter is a
 * few subtree roots matched against each document's id and indexed
 * `ancestors`, not a list of every other tenant's record ids.
 *
 * No index is touched. The built clauses are run through a small evaluator
 * of the query subset they use (bool, ids, term, terms, match_all) over
 * documents shaped like the indexer's, so "no cross-tenant results" is
 * checked on the real query arrays. The mapping check is faked over HTTP.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgSearch\Tests;

use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Support\TenantScope;
use AhgSearch\Services\BrowseQueryBuilder;
use AhgSearch\Services\ElasticsearchService;
use AhgSearch\Services\TenantQueryBuilder;
use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantQueryBuilderTest extends TestCase
{
    use DatabaseTransactions;

    private const PREFIX = 'h27test_';

    // ── Pure builder ─────────────────────────────────────────────────────

    public function test_roots_without_holes_are_one_ids_or_ancestors_clause(): void
    {
        $clause = TenantQueryBuilder::ioClause(['roots' => [10, 20], 'holes' => [], 'orphans' => []]);

        $this->assertSame(['bool' => [
            'should' => [['bool' => [
                'should' => [
                    ['ids' => ['values' => ['10', '20']]],
                    ['terms' => ['ancestors' => [10, 20]]],
                ],
                'minimum_should_match' => 1,
            ]]],
            'minimum_should_match' => 1,
        ]], $clause);
    }

    public function test_a_root_with_holes_excludes_them_and_orphans_are_excluded_everywhere(): void
    {
        $clause = TenantQueryBuilder::ioClause(['roots' => [10], 'holes' => [10 => [12]], 'orphans' => [99]]);

        $this->assertSame([['ids' => ['values' => ['12']]], ['terms' => ['ancestors' => [12]]]],
            $clause['bool']['should'][0]['bool']['must_not']);
        $this->assertSame([['ids' => ['values' => ['99']]], ['terms' => ['ancestors' => [99]]]],
            $clause['bool']['must_not']);
    }

    public function test_no_roots_matches_nothing(): void
    {
        $none = TenantQueryBuilder::ioClause(['roots' => [], 'holes' => [], 'orphans' => []]);
        $this->assertEquals(TenantQueryBuilder::matchNone(), $none);
        $this->assertFalse($this->hits($none, ['_id' => 5, 'ancestors' => [1]]));
    }

    public function test_the_multi_index_clause_passes_other_indices_and_holds_descriptions(): void
    {
        $io = TenantQueryBuilder::ioClause(['roots' => [10], 'holes' => [], 'orphans' => []]);
        $clause = TenantQueryBuilder::multiIndexClause($io, ['x_qubitactor', 'x_qubitterm']);

        $this->assertTrue($this->hits($clause, ['_id' => 500, '_index' => 'x_qubitactor']));
        $this->assertTrue($this->hits($clause, ['_id' => 11, '_index' => 'x_qubitinformationobject', 'ancestors' => [1, 10]]));
        $this->assertFalse($this->hits($clause, ['_id' => 21, '_index' => 'x_qubitinformationobject', 'ancestors' => [1, 20]]));
        // An index the clause does not name is held to the tenant (fails closed).
        $this->assertFalse($this->hits($clause, ['_id' => 500, '_index' => 'renamed_actor_index']));
    }

    public function test_legacy_is_the_old_ids_filter(): void
    {
        $this->assertNull(TenantQueryBuilder::legacy([]));
        $this->assertSame(['bool' => ['must_not' => [['ids' => ['values' => ['3', '4']]]]]], TenantQueryBuilder::legacy([3, 4]));
    }

    public function test_the_suggester_collate_carries_extra_filters(): void
    {
        $tenant = TenantQueryBuilder::ioClause(['roots' => [10], 'holes' => [], 'orphans' => []]);
        $body = BrowseQueryBuilder::suggest('archive', [7], [$tenant]);
        $collate = $body['suggest']['browse_phrase']['phrase']['collate']['query']['source'];

        $this->assertSame([['term' => ['publicationStatusId' => 160]], $tenant], $collate['bool']['filter']);
        $this->assertSame([['term' => ['publicationStatusId' => 160]]],
            BrowseQueryBuilder::suggest('archive', [7])['suggest']['browse_phrase']['phrase']['collate']['query']['source']['bool']['filter']);
    }

    // ── Against the tenant fixture ───────────────────────────────────────

    /**
     * Tenant A holds fonds FA (child a1). Inside FA sits HB, a record of
     * tenant B (child hb1), and inside HB a record of A again, ZA (child
     * za1). B also holds fonds FB (child b1) and OB, which has no nested-set
     * bounds. Seen as A: FA, a1, ZA, za1 - nothing else.
     */
    public function test_no_cross_tenant_results_with_nested_repositories(): void
    {
        $f = $this->fixture();
        $this->actAs($f->userA);

        $anchors = TenantScope::searchAnchors();
        $this->assertSame([$f->FA, $f->ZA], $anchors['roots']);
        $this->assertSame([$f->FA => [$f->HB]], $anchors['holes']);
        $this->assertContains($f->OB, $anchors['orphans']);

        $clause = TenantQueryBuilder::ioClause($anchors);
        $visible = array_keys(array_filter($f->docs, fn ($doc) => $this->hits($clause, $doc)));
        sort($visible);
        $expected = [$f->FA, $f->a1, $f->ZA, $f->za1];
        sort($expected);
        $this->assertSame($expected, $visible);

        // The SQL rule agrees on every record that has nested-set bounds.
        $bounded = array_diff(array_keys($f->docs), [$f->OB]);
        $this->assertEqualsCanonicalizing(array_values(array_diff($bounded, $expected)), TenantScope::outsideAmong($bounded));

        // No other tenant's record id is sent: only roots, holes and orphans.
        $sent = $this->idsIn($clause);
        $this->assertNotContains($f->FB, $sent);
        $this->assertNotContains($f->b1, $sent);
        $this->assertNotContains($f->hb1, $sent);
    }

    public function test_the_service_uses_ancestors_when_mapped_and_the_old_list_otherwise(): void
    {
        $f = $this->fixture();
        $this->actAs($f->userA);
        config(['services.elasticsearch.host' => 'http://es.h27.test:9200', 'services.elasticsearch.prefix' => self::PREFIX]);

        $mapped = true;
        Http::fake(function ($request) use (&$mapped) {
            $this->assertStringEndsWith('/'.self::PREFIX.'qubitinformationobject/_mapping/field/ancestors', $request->url());
            $field = ['ancestors' => ['full_name' => 'ancestors', 'mapping' => ['ancestors' => ['type' => 'integer']]]];

            return Http::response([self::PREFIX.'qubitinformationobject' => ['mappings' => $mapped ? $field : (object) []]]);
        });
        Cache::flush();
        app()->forgetInstance(ElasticsearchService::class);
        $clause = app(ElasticsearchService::class)->tenantIoFilter();
        $this->assertSame(TenantQueryBuilder::ioClause(TenantScope::searchAnchors()), $clause);
        $this->assertFalse($this->hits($clause, $f->docs[$f->b1]));

        // An index built before `ancestors` was mapped: the old ids filter.
        $mapped = false;
        Cache::flush();
        app()->forgetInstance(ElasticsearchService::class);
        $legacy = app(ElasticsearchService::class)->tenantIoFilter();
        $this->assertSame(TenantQueryBuilder::legacy(TenantScope::outsideIds()), $legacy);
        $this->assertContains((string) $f->b1, $legacy['bool']['must_not'][0]['ids']['values']);
    }

    public function test_the_index_being_down_falls_back_to_the_old_list(): void
    {
        $f = $this->fixture();
        $this->actAs($f->userA);
        config(['services.elasticsearch.host' => 'http://es.h27.test:9200', 'services.elasticsearch.prefix' => self::PREFIX]);
        Http::fake(['*' => Http::response('down', 503)]);
        Cache::flush();
        app()->forgetInstance(ElasticsearchService::class);

        $this->assertSame(TenantQueryBuilder::legacy(TenantScope::outsideIds()), app(ElasticsearchService::class)->tenantIoFilter());
    }

    public function test_unscoped_callers_get_no_tenant_clause(): void
    {
        $f = $this->fixture();
        DB::table('ahg_settings')->where('setting_key', 'tenant_enforce_filter')->update(['setting_value' => 'false']);
        AhgSettingsService::clearCache();
        $this->actAs($f->userA);

        $this->assertNull(TenantScope::searchAnchors());
        $this->assertNull(app(ElasticsearchService::class)->tenantIoFilter());
    }

    // ── Fixture and evaluator ────────────────────────────────────────────

    private function fixture(): object
    {
        foreach (['ahg_tenant', 'ahg_tenant_user', 'repository', 'information_object'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} table not present in this install.");
            }
        }
        $f = (object) ['docs' => []];
        foreach (['A', 'B'] as $n) {
            $repo = DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
            DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
            $tenant = DB::table('ahg_tenant')->insertGetId(['code' => "h27es-{$n}-{$repo}", 'name' => "H27 ES {$n}",
                'repository_id' => $repo, 'is_active' => 1, 'is_default' => 0, 'status' => 'active']);
            $user = app(UserService::class)->create(['username' => "h27es{$n}{$repo}", 'email' => "h27es{$n}{$repo}@test.invalid",
                'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => "H27 ES {$n}", 'active' => 1, 'groups' => []]);
            DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => AclGroup::EDITOR_ID]);
            DB::table('ahg_tenant_user')->insert(['tenant_id' => $tenant, 'user_id' => $user]);
            Cache::forget("acl_groups_{$user}");
            $f->{'repo'.$n} = $repo;
            $f->{'user'.$n} = $user;
        }
        $L = (int) DB::table('information_object')->max('rgt') + 100;
        $tree = [ // name => [lft, rgt, repository, parent]
            'FA' => [$L, $L + 13, $f->repoA, null],
            'a1' => [$L + 1, $L + 2, null, 'FA'],
            'HB' => [$L + 3, $L + 10, $f->repoB, 'FA'],
            'hb1' => [$L + 4, $L + 5, null, 'HB'],
            'ZA' => [$L + 6, $L + 9, $f->repoA, 'HB'],
            'za1' => [$L + 7, $L + 8, null, 'ZA'],
            'FB' => [$L + 20, $L + 23, $f->repoB, null],
            'b1' => [$L + 21, $L + 22, null, 'FB'],
            'OB' => [null, null, $f->repoB, null],
        ];
        $ancestors = [];
        foreach ($tree as $name => [$lft, $rgt, $repo, $parent]) {
            $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('information_object')->insert(['id' => $id, 'parent_id' => $parent ? $f->{$parent} : 1,
                'repository_id' => $repo, 'lft' => $lft, 'rgt' => $rgt, 'source_culture' => 'en']);
            $f->{$name} = $id;
            // The indexer's `ancestors`: every ancestor id, self excluded.
            $ancestors[$id] = $parent ? array_merge($ancestors[$f->{$parent}], [$f->{$parent}]) : [1];
            $f->docs[$id] = ['_id' => $id, '_index' => self::PREFIX.'qubitinformationobject', 'ancestors' => $ancestors[$id]];
        }
        foreach (['tenant_enabled', 'tenant_enforce_filter'] as $key) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => 'true']);
        }
        AhgSettingsService::clearCache();

        return $f;
    }

    private function actAs(int $userId): void
    {
        $this->actingAs(User::query()->findOrFail($userId));
        TenantScope::flush();
        app()->forgetInstance(DisclosureGate::class);
    }

    /** Evaluate the query subset the tenant clauses use against one document. */
    private function hits(array $q, array $doc): bool
    {
        $type = array_key_first($q);
        $body = $q[$type];
        switch ($type) {
            case 'match_all':
                return true;
            case 'ids':
                return in_array((string) $doc['_id'], $body['values'], true);
            case 'term':
                $field = array_key_first($body);

                return in_array($body[$field], (array) ($doc[$field] ?? []), false);
            case 'terms':
                $field = array_key_first($body);

                return array_intersect((array) ($doc[$field] ?? []), $body[$field]) !== [];
            case 'bool':
                foreach (array_merge($body['must'] ?? [], $body['filter'] ?? []) as $c) {
                    if (! $this->hits($c, $doc)) {
                        return false;
                    }
                }
                foreach ($body['must_not'] ?? [] as $c) {
                    if ($this->hits($c, $doc)) {
                        return false;
                    }
                }
                if (! empty($body['should'])) {
                    $hits = count(array_filter($body['should'], fn ($c) => $this->hits($c, $doc)));

                    return $hits >= (int) ($body['minimum_should_match'] ?? 1);
                }

                return true;
        }
        $this->fail("evaluator does not know {$type}");
    }

    /** Every record id the clause sends to the index. @return int[] */
    private function idsIn(array $q): array
    {
        $out = [];
        array_walk_recursive($q, function ($v, $k) use (&$out) {
            if (is_int($k) && (is_int($v) || ctype_digit((string) $v))) {
                $out[] = (int) $v;
            }
        });

        return array_values(array_unique($out));
    }
}
