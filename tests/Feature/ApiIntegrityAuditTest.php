<?php

/**
 * ApiIntegrityAuditTest - API write integrity: refused writes leave nothing
 * behind, deletes are all-or-nothing, the tree stays consistent, batch counts
 * match outcomes, and webhooks only follow committed writes.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgApi\Jobs\DeliverWebhookJob;
use AhgApi\Services\WebhookService;
use AhgUserManage\Services\UserService;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApiIntegrityAuditTest extends TestCase
{
    use DatabaseTransactions;

    private array $h;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Http::fake();

        $user = app(UserService::class)->create(['username' => 'ai'.bin2hex(random_bytes(4)), 'email' => 'ai'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'Integrity test', 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$user}");
        $key = app(\AhgApi\Services\ApiKeyService::class)->issue($user, 'integrity test', ['read', 'write', 'delete', 'batch'])['api_key'];
        $this->h = ['X-API-Key' => $key];

        DB::table('ahg_webhook')->insert([
            'user_id' => $user, 'name' => 'integrity', 'url' => 'https://example.invalid/hook', 'secret' => str_repeat('s', 64),
            'events' => json_encode(['item.created', 'item.updated', 'item.deleted']),
            'entity_types' => json_encode(['informationobject']), 'is_active' => 1, 'failure_count' => 0,
        ]);
    }

    private function counts(): array
    {
        $tables = ['object', 'information_object', 'information_object_i18n', 'slug', 'status', 'event', 'ahg_webhook_delivery'];
        if (Schema::hasTable('information_object_closure')) {
            $tables[] = 'information_object_closure';
        }
        $out = [];
        foreach ($tables as $t) {
            $out[$t] = DB::table($t)->count();
        }
        $out['tree'] = DB::table('information_object')->selectRaw('SUM(lft) a, SUM(rgt) b, MAX(rgt) c')->first();

        return $out;
    }

    private function create(array $body): \Illuminate\Testing\TestResponse
    {
        return $this->withHeaders($this->h)->postJson('/api/v2/descriptions', $body);
    }

    private function badDate(): array
    {
        return [['type' => 'no-such-event-type-'.bin2hex(random_bytes(3)), 'start_date' => '1900-01-01']];
    }

    // H-10 --------------------------------------------------------------

    public function test_create_with_unknown_event_type_writes_nothing(): void
    {
        $before = $this->counts();

        $this->create(['title' => 'Refused '.bin2hex(random_bytes(3)), 'identifier' => 'REF-1', 'scope_and_content' => 'x', 'dates' => $this->badDate()])
            ->assertStatus(422)->assertJsonPath('success', false);

        $this->assertEquals($before, $this->counts());
        Queue::assertNotPushed(DeliverWebhookJob::class);
        Http::assertNothingSent();
    }

    public function test_update_with_unknown_event_type_changes_nothing_and_reports_failure(): void
    {
        $slug = $this->create(['title' => 'Original', 'identifier' => 'UPD-'.bin2hex(random_bytes(3))])->assertStatus(201)->json('data.slug');
        $id = \AhgCore\Models\Slug::idFor($slug);
        DB::table('object')->where('id', $id)->update(['updated_at' => '2001-01-01 00:00:00']);
        DB::table('ahg_webhook_delivery')->delete();
        Queue::fake();
        $before = $this->counts();

        $this->withHeaders($this->h)->putJson("/api/v2/descriptions/{$slug}", ['title' => 'Changed', 'identifier' => 'CHANGED', 'dates' => $this->badDate()])
            ->assertStatus(422)->assertJsonPath('success', false);

        $this->assertSame('Original', DB::table('information_object_i18n')->where('id', $id)->value('title'));
        $this->assertNotSame('CHANGED', DB::table('information_object')->where('id', $id)->value('identifier'));
        $this->assertSame('2001-01-01 00:00:00', (string) DB::table('object')->where('id', $id)->value('updated_at'));
        $this->assertEquals($before, $this->counts());
        Queue::assertNotPushed(DeliverWebhookJob::class);
    }

    // H-11 --------------------------------------------------------------

    private function recordWithDependants(): array
    {
        $slug = $this->create(['title' => 'Doomed '.bin2hex(random_bytes(3)),
            'dates' => [['type' => 'creation', 'start_date' => '1890-01-01', 'date_display' => '1890']]])->assertStatus(201)->json('data.slug');
        $id = (int) \AhgCore\Models\Slug::idFor($slug);
        $noteObj = DB::table('object')->insertGetId(['class_name' => 'QubitNote', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('note')->insert(['id' => $noteObj, 'object_id' => $id, 'source_culture' => 'en']);
        DB::table('note_i18n')->insert(['id' => $noteObj, 'culture' => 'en', 'content' => 'a note']);

        return [$slug, $id, $noteObj];
    }

    public function test_v1_delete_failing_part_way_rolls_back_everything_and_hides_the_error(): void
    {
        [$slug, $id, $noteId] = $this->recordWithDependants();
        $before = $this->counts();
        $noteCount = DB::table('note')->count();
        $noteI18n = DB::table('note_i18n')->count();

        // Fail on the information_object row delete: events, notes, status and
        // i18n have already gone by then.
        DB::listen(function (QueryExecuted $q) {
            if (str_starts_with(strtolower($q->sql), 'delete from `information_object` where')) {
                throw new \RuntimeException('SQLSTATE[HY000] injected failure in secret_table');
            }
        });

        $res = $this->withHeaders($this->h)->deleteJson("/api/v1/informationobjects/{$slug}")->assertStatus(500);
        $this->assertStringNotContainsString('SQLSTATE', $res->getContent());
        $this->assertStringNotContainsString('secret_table', $res->getContent());

        $this->assertEquals($before, $this->counts());
        $this->assertSame($noteCount, DB::table('note')->count());
        $this->assertSame($noteI18n, DB::table('note_i18n')->count());
        $this->assertTrue(DB::table('event')->where('object_id', $id)->exists());
        $this->assertTrue(DB::table('slug')->where('object_id', $id)->exists());
    }

    public function test_v2_delete_clears_note_text_and_leaves_unrelated_objects(): void
    {
        [$slug, $id] = $this->recordWithDependants();
        // A note whose own AUTO_INCREMENT id equals an unrelated object's id.
        $bystander = DB::table('object')->insertGetId(['class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('note')->insert(['id' => $bystander, 'object_id' => $id, 'source_culture' => 'en']);
        DB::table('note_i18n')->insert(['id' => $bystander, 'culture' => 'en', 'content' => 'second note']);

        $this->withHeaders($this->h)->deleteJson("/api/v2/descriptions/{$slug}")->assertOk();

        $this->assertFalse(DB::table('information_object')->where('id', $id)->exists());
        $this->assertSame(0, DB::table('note')->where('object_id', $id)->count());
        $this->assertFalse(DB::table('note_i18n')->where('id', $bystander)->exists());
        $this->assertTrue(DB::table('object')->where('id', $bystander)->exists(), 'an unrelated object was deleted');
    }

    // H-12 --------------------------------------------------------------

    public function test_same_title_siblings_are_two_records_and_the_tree_stays_valid(): void
    {
        $parentSlug = $this->create(['title' => 'Parent '.bin2hex(random_bytes(3))])->assertStatus(201)->json('data.slug');
        $parentId = (int) \AhgCore\Models\Slug::idFor($parentSlug);

        $a = $this->create(['title' => 'Correspondence', 'parent_slug' => $parentSlug])->assertStatus(201)->json('data.id');
        $b = $this->create(['title' => 'correspondence', 'parent_slug' => $parentSlug])->assertStatus(201)->json('data.id');
        $this->assertNotEquals($a, $b);

        // Same identifier under the same parent is still the same record.
        $c = $this->create(['title' => 'Letters', 'identifier' => 'ID-'.$parentId, 'parent_slug' => $parentSlug])->assertStatus(201)->json('data.id');
        $this->create(['title' => 'Letters again', 'identifier' => 'ID-'.$parentId, 'parent_slug' => $parentSlug])
            ->assertStatus(200)->assertJsonPath('data.id', $c)->assertJsonPath('data.existing', true);

        $p = DB::table('information_object')->where('id', $parentId)->first();
        $kids = DB::table('information_object')->where('parent_id', $parentId)->orderBy('lft')->get();
        $this->assertCount(3, $kids);
        $this->assertSame($p->lft + 1 + 2 * 3, (int) $p->rgt);
        $edge = (int) $p->lft;
        foreach ($kids as $k) {
            $this->assertSame($edge + 1, (int) $k->lft);
            $this->assertSame((int) $k->lft + 1, (int) $k->rgt);
            $edge = (int) $k->rgt;
        }
        $this->assertSame(1, DB::table('information_object')->where('lft', $p->lft)->count());

        if (Schema::hasTable('information_object_closure')) {
            $parentAnc = DB::table('information_object_closure')->where('descendant', $parentId)->pluck('depth', 'ancestor')->all();
            foreach ([$a, $b, $c] as $kid) {
                $expected = [$kid => 0];
                foreach ($parentAnc as $anc => $depth) {
                    $expected[$anc] = $depth + 1;
                }
                $actual = DB::table('information_object_closure')->where('descendant', $kid)->pluck('depth', 'ancestor')->all();
                ksort($expected);
                ksort($actual);
                $this->assertEquals($expected, array_map('intval', $actual));
            }
        }
    }

    // H-13 --------------------------------------------------------------

    public function test_sync_counts_follow_the_operation_outcomes(): void
    {
        $res = $this->withHeaders($this->h)->postJson('/api/v2/sync/batch', ['operations' => [
            ['entity_type' => 'informationobject', 'action' => 'create', 'data' => ['title' => 'Synced '.bin2hex(random_bytes(3))], 'client_id' => 'ok'],
            ['entity_type' => 'informationobject', 'action' => 'create', 'data' => ['title' => 'Bad date', 'dates' => $this->badDate()], 'client_id' => 'bad-date'],
            ['entity_type' => 'informationobject', 'action' => 'update', 'slug' => 'no-such-slug-'.bin2hex(random_bytes(4)), 'data' => ['title' => 'x'], 'client_id' => 'missing'],
            ['entity_type' => 'actor', 'action' => 'create', 'data' => ['name' => 'x'], 'client_id' => 'actor'],
        ]])->assertOk();

        $this->assertSame(4, $res->json('data.total'));
        $this->assertSame(1, $res->json('data.success'));
        $this->assertSame(3, $res->json('data.failed'));
        $results = collect($res->json('data.results'))->keyBy('client_id');
        $this->assertTrue($results['ok']['success']);
        $this->assertNotNull($results['ok']['server_id']);
        foreach (['bad-date', 'missing', 'actor'] as $cid) {
            $this->assertFalse($results[$cid]['success'], $cid);
            $this->assertNotEmpty($results[$cid]['error'], $cid);
        }
        $this->assertNull($results['bad-date']['server_id']);
    }

    public function test_batch_uses_the_same_counting(): void
    {
        $res = $this->withHeaders($this->h)->postJson('/api/v2/batch', ['operations' => [
            ['operation' => 'create', 'entity' => 'description', 'data' => ['title' => 'Batch '.bin2hex(random_bytes(3))]],
            ['operation' => 'create', 'entity' => 'description', 'data' => ['title' => 'Bad', 'dates' => $this->badDate()]],
            ['operation' => 'update', 'entity' => 'description', 'data' => ['title' => 'x']],
        ]])->assertOk();

        $this->assertSame(3, $res->json('data.total'));
        $this->assertSame(1, $res->json('data.success'));
        $this->assertSame(2, $res->json('data.failed'));
        $this->assertSame('Slug required for update', $res->json('data.operations.2.error'));
    }

    // H-28 --------------------------------------------------------------

    public function test_webhook_inside_a_rolled_back_transaction_sends_nothing(): void
    {
        $deliveries = DB::table('ahg_webhook_delivery')->count();
        try {
            DB::transaction(function () {
                app(WebhookService::class)->trigger('item.created', 'informationobject', 1, ['title' => 'never']);
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException $e) {
        }

        Http::assertNothingSent();
        Queue::assertNotPushed(DeliverWebhookJob::class);
        $this->assertSame($deliveries, DB::table('ahg_webhook_delivery')->count());
    }

    public function test_committed_create_queues_delivery_instead_of_sending_inline(): void
    {
        $this->create(['title' => 'Announced '.bin2hex(random_bytes(3))])->assertStatus(201);

        Queue::assertPushed(DeliverWebhookJob::class);
        Http::assertNothingSent();
    }
}
