<?php

/**
 * DescriptionCommandContractTest - audit H-24: one operation through V1, V2,
 * the web forms and the description command leaves the same database effects.
 *
 * Every archival-description mutation now runs through the domain commands
 * (CreateDescription, UpdateDescription, DeleteDescription, MoveDescription,
 * PublishDescription) with the shared DescriptionAuthorizer. Each test runs
 * the same input through each surface and compares what it left behind:
 * nested set, closure rows, slug, publication status, text, dates, audit
 * row, webhook delivery (after commit), tenant refusal and the delete of
 * children and digital objects.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Domain\Description\Caller;
use AhgCore\Domain\Description\DescriptionRefused;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Support\TenantScope;
use AhgInformationObjectManage\Services\Description\CreateDescription;
use AhgInformationObjectManage\Services\Description\DeleteDescription;
use AhgInformationObjectManage\Services\Description\MoveDescription;
use AhgInformationObjectManage\Services\Description\PublishDescription;
use AhgInformationObjectManage\Services\Description\UpdateDescription;
use AhgInformationObjectManage\Services\TreeMoveService;
use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class DescriptionCommandContractTest extends TestCase
{
    use DatabaseTransactions;

    private const SCOPES = ['read', 'write', 'delete', 'publish:write', 'batch'];

    private int $user;

    private array $h;

    private int $level;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
        Http::fake();

        $this->user = $this->mintUser('contract', \AhgCore\Models\AclGroup::ADMINISTRATOR_ID);
        $key = app(\AhgApi\Services\ApiKeyService::class)->issue($this->user, 'contract test', self::SCOPES)['api_key'];
        $this->h = ['X-API-Key' => $key];
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($this->user));

        DB::table('ahg_webhook')->insert([
            'user_id' => $this->user, 'name' => 'contract', 'url' => 'https://example.invalid/hook', 'secret' => str_repeat('s', 64),
            'events' => json_encode(['item.created', 'item.updated', 'item.deleted', 'item.published']),
            'entity_types' => json_encode(['informationobject']), 'is_active' => 1, 'failure_count' => 0,
        ]);
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'workflow_required_for_publish'], ['setting_value' => '0']);
        AhgSettingsService::clearCache();

        $this->level = (int) DB::table('term')->where('taxonomy_id', 34)->value('id');
        if (! $this->level) {
            $this->markTestSkipped('No level-of-description terms in this database.');
        }
    }

    private function mintUser(string $prefix, int $group): int
    {
        $n = $prefix.bin2hex(random_bytes(4));
        $user = app(UserService::class)->create(['username' => $n, 'email' => $n.'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'Contract '.$n, 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => $group]);
        Cache::forget("acl_groups_{$user}");

        return (int) $user;
    }

    private function caller(): Caller
    {
        return new Caller($this->user, self::SCOPES);
    }

    /** A fresh parent made through the command, so every path starts alike. */
    private function parent(): int
    {
        return CreateDescription::handle($this->caller(), ['title' => 'Contract parent '.bin2hex(random_bytes(3)), 'level_of_description_id' => $this->level])['id'];
    }

    private function slugOf(int $id): string
    {
        return (string) DB::table('slug')->where('object_id', $id)->value('slug');
    }

    /** What a description left in the database, minus what must differ (id, title, timestamps). */
    private function shape(int $id): array
    {
        $io = DB::table('information_object')->where('id', $id)->first();
        $parent = DB::table('information_object')->where('id', $io->parent_id)->first();
        $title = DB::table('information_object_i18n')->where('id', $id)->value('title');
        $statusRows = DB::table('status')->where('object_id', $id)->where('type_id', 158)->get();

        return [
            'parent' => (int) $io->parent_id,
            'identifier' => $io->identifier,
            'level' => $io->level_of_description_id,
            'repository' => $io->repository_id,
            'culture' => $io->source_culture,
            'width' => $io->rgt - $io->lft,
            'inside_parent' => $io->lft > $parent->lft && $io->rgt < $parent->rgt,
            'closure' => Schema::hasTable('information_object_closure')
                ? DB::table('information_object_closure')->where('descendant', $id)->where('depth', '>', 0)->orderBy('depth')
                    ->get(['ancestor', 'depth'])->map(fn ($r) => [(int) $r->ancestor, (int) $r->depth])->all()
                : null,
            'self_closure' => Schema::hasTable('information_object_closure')
                ? DB::table('information_object_closure')->where('descendant', $id)->where('ancestor', $id)->value('depth')
                : null,
            'text' => DB::table('information_object_i18n')->where('id', $id)->orderBy('culture')->get()
                ->map(fn ($r) => [$r->culture, $r->scope_and_content, $r->extent_and_medium, $r->arrangement])->all(),
            'slug_from_title' => $this->slugOf($id) === Str::slug($title),
            'status' => $statusRows->pluck('status_id')->map('intval')->all(),
            'status_is_object' => $statusRows->every(fn ($s) => DB::table('object')->where('id', $s->id)->value('class_name') === 'QubitStatus'),
            'events' => DB::table('event')->leftJoin('event_i18n', 'event_i18n.id', '=', 'event.id')->where('event.object_id', $id)
                ->orderBy('event.start_date')->get(['event.type_id', 'event.start_date', 'event.end_date', 'event_i18n.date'])
                ->map(fn ($r) => (array) $r)->all(),
            'audit' => $this->audit($id),
            'webhooks' => $this->webhooks($id),
        ];
    }

    private function audit(int $id): array
    {
        return Schema::hasTable('security_audit_log')
            ? DB::table('security_audit_log')->where('object_id', $id)->where('object_type', 'information_object')->orderBy('action')->pluck('action')->all()
            : [];
    }

    private function webhooks(int $id): array
    {
        return DB::table('ahg_webhook_delivery')->where('entity_id', $id)->where('entity_type', 'informationobject')
            ->orderBy('event_type')->pluck('event_type')->all();
    }

    /** Every node under $parentId sits inside its bounds and the bounds hold exactly them. */
    private function assertTreeValid(int $parentId): void
    {
        $p = DB::table('information_object')->where('id', $parentId)->first();
        $inside = DB::table('information_object')->where('lft', '>', $p->lft)->where('rgt', '<', $p->rgt)->count();
        $this->assertSame(($p->rgt - $p->lft - 1) / 2, $inside, 'nested set of '.$parentId.' holds exactly its descendants');
        $this->assertSame(0, DB::table('information_object')->where('lft', '<=', $p->rgt)->where('rgt', '>', $p->rgt)->where('lft', '>', $p->lft)->count(), 'no node straddles the parent bound');
    }

    private function dates(): array
    {
        return [['type' => 'creation', 'start_date' => '1890-01-01', 'end_date' => '1899-12-31', 'date_display' => '1890s']];
    }

    // -- create -------------------------------------------------------------

    public function test_create_leaves_the_same_record_through_v1_v2_and_the_command(): void
    {
        $parent = $this->parent();
        $parentSlug = $this->slugOf($parent);
        $input = fn (string $via) => [
            'title' => "Contract create {$via} ".bin2hex(random_bytes(3)),
            'identifier' => 'CC-1',
            'level_of_description_id' => $this->level,
            'scope_and_content' => 'Letters <script>alert(1)</script>and minutes',
            'extent_and_medium' => '3 boxes',
            'dates' => $this->dates(),
        ];

        $v1 = $this->withHeaders($this->h)->postJson('/api/v1/informationobjects', $input('v1') + ['parent_id' => $parent])
            ->assertStatus(201)->assertJsonStructure(['id', 'slug', 'parent_id'])->assertJsonPath('parent_id', $parent)->json('id');
        $v2 = $this->withHeaders($this->h)->postJson('/api/v2/descriptions', array_merge($input('v2'), ['parent_slug' => $parentSlug, 'identifier' => 'CC-2']))
            ->assertStatus(201)->assertJsonPath('success', true)->json('data.id');
        $cmd = CreateDescription::handle($this->caller(), array_merge($input('cmd'), ['identifier' => 'CC-3']), $parent)['id'];

        $shapes = array_map(fn ($id) => array_diff_key($this->shape((int) $id), ['identifier' => 1]), [$v1, $v2, $cmd]);
        $this->assertSame($shapes[0], $shapes[1], 'V1 and V2 create differ');
        $this->assertSame($shapes[0], $shapes[2], 'V1 and the command differ');

        $s = $this->shape((int) $cmd);
        $this->assertSame($parent, $s['parent']);
        $this->assertSame(1, $s['width']);
        $this->assertTrue($s['inside_parent']);
        $this->assertTrue($s['slug_from_title']);
        $this->assertSame([159], $s['status'], 'a new record is a draft');
        $this->assertTrue($s['status_is_object']);
        $this->assertSame(0, (int) $s['self_closure']);
        $this->assertSame($parent, $s['closure'][0][0] ?? null, 'closure has the parent at depth 1');
        $this->assertStringNotContainsString('<script', (string) $s['text'][0][1], 'scope and content is sanitised on every path');
        $this->assertCount(1, $s['events']);
        $this->assertContains('create', $s['audit']);
        $this->assertSame(['item.created'], $s['webhooks'], 'the webhook follows the commit');
        $this->assertTreeValid($parent);
    }

    public function test_create_refuses_alike_and_writes_nothing(): void
    {
        $parent = $this->parent();
        $before = DB::table('information_object')->count();
        $bad = ['title' => 'Refused', 'dates' => [['type' => 'no-such-type-'.bin2hex(random_bytes(3))]]];

        $this->withHeaders($this->h)->postJson('/api/v1/informationobjects', $bad + ['parent_id' => $parent])->assertStatus(422);
        $this->withHeaders($this->h)->postJson('/api/v2/descriptions', $bad + ['parent_slug' => $this->slugOf($parent)])->assertStatus(422);
        $this->assertRefused(422, fn () => CreateDescription::handle($this->caller(), $bad, $parent));

        $this->withHeaders($this->h)->postJson('/api/v1/informationobjects', ['title' => 'x', 'parent_id' => 999999999])->assertStatus(400);
        $this->assertRefused(400, fn () => CreateDescription::handle($this->caller(), ['title' => 'x'], 999999999));

        $this->assertSame($before, DB::table('information_object')->count());
    }

    // -- update -------------------------------------------------------------

    public function test_update_leaves_the_same_record_through_v1_v2_and_the_command(): void
    {
        $parent = $this->parent();
        [$a, $b, $c] = array_map(fn ($n) => CreateDescription::handle($this->caller(), ['title' => "Contract update {$n} ".bin2hex(random_bytes(3)), 'level_of_description_id' => $this->level], $parent)['id'], [1, 2, 3]);
        $input = ['identifier' => 'UPD-1', 'scope_and_content' => 'Changed <script>x</script>text', 'arrangement' => 'By date', 'dates' => $this->dates(), 'publication_status' => 'published'];

        $this->withHeaders($this->h)->putJson("/api/v1/informationobjects/{$a}", $input)->assertOk()->assertJsonPath('id', $a)->assertJsonPath('parent_id', $parent);
        $this->withHeaders($this->h)->putJson('/api/v2/descriptions/'.$this->slugOf($b), $input)->assertOk()->assertJsonPath('data.id', $b);
        UpdateDescription::handle($this->caller(), $c, $input);

        $shapes = array_map(fn ($id) => $this->shape($id), [$a, $b, $c]);
        $this->assertSame($shapes[0], $shapes[1], 'V1 and V2 update differ');
        $this->assertSame($shapes[0], $shapes[2], 'V1 and the command differ');
        $this->assertSame('UPD-1', $shapes[0]['identifier']);
        $this->assertSame([160], $shapes[0]['status']);
        $this->assertContains('update', $shapes[0]['audit']);
        $this->assertSame(['item.created', 'item.updated'], $shapes[0]['webhooks']);

        // A save that changes nothing leaves last-modified alone on every path (#1536).
        DB::table('object')->whereIn('id', [$a, $b, $c])->update(['updated_at' => '2001-01-01 00:00:00']);
        $this->withHeaders($this->h)->putJson("/api/v1/informationobjects/{$a}", $input)->assertOk();
        $this->withHeaders($this->h)->putJson('/api/v2/descriptions/'.$this->slugOf($b), $input)->assertOk();
        UpdateDescription::handle($this->caller(), $c, $input);
        foreach ([$a, $b, $c] as $id) {
            $this->assertSame('2001-01-01 00:00:00', (string) DB::table('object')->where('id', $id)->value('updated_at'));
        }
    }

    // -- publish ------------------------------------------------------------

    public function test_publish_leaves_the_same_status_through_v2_and_the_command(): void
    {
        $parent = $this->parent();
        [$a, $b] = array_map(fn ($n) => CreateDescription::handle($this->caller(), ['title' => "Contract publish {$n} ".bin2hex(random_bytes(3)), 'level_of_description_id' => $this->level], $parent)['id'], [1, 2]);

        $this->withHeaders($this->h)->postJson('/api/v2/publish/execute/'.$this->slugOf($a))->assertOk()->assertJsonPath('data.published', true);
        PublishDescription::handle($this->caller(), $b);

        $this->assertSame($this->shape($a), $this->shape($b));
        $this->assertSame([160], $this->shape($a)['status']);
        $this->assertContains('publication_status_change', $this->audit($a));
        $this->assertSame(['item.created', 'item.published'], $this->webhooks($a));

        // Forcing is for administrators with a reason, on both surfaces.
        $this->withHeaders($this->h)->postJson('/api/v2/publish/execute/'.$this->slugOf($a), ['force' => true])->assertStatus(422);
        $this->assertRefused(422, fn () => PublishDescription::handle($this->caller(), $b, true, true, 'no'));
    }

    // -- delete -------------------------------------------------------------

    /** A leaf under its own parent, with a note, a date and a digital object. */
    private function leafWithDependants(?int $under = null): array
    {
        $parent = $under === null ? $this->parent()
            : CreateDescription::handle($this->caller(), ['title' => 'Contract mid '.bin2hex(random_bytes(3))], $under)['id'];
        $leaf = CreateDescription::handle($this->caller(), ['title' => 'Contract leaf '.bin2hex(random_bytes(3)), 'dates' => $this->dates()], $parent)['id'];
        $note = DB::table('object')->insertGetId(['class_name' => 'QubitNote', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('note')->insert(['id' => $note, 'object_id' => $leaf, 'source_culture' => 'en']);
        DB::table('note_i18n')->insert(['id' => $note, 'culture' => 'en', 'content' => 'a note']);
        $do = DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert(['id' => $do, 'object_id' => $leaf, 'name' => 'scan.tif', 'path' => '/uploads/r/contract/']);

        return [$parent, $leaf, $note, $do];
    }

    private function gone(int $parent, int $leaf, int $note, int $do): void
    {
        foreach (['information_object' => 'id', 'information_object_i18n' => 'id', 'slug' => 'object_id', 'status' => 'object_id', 'event' => 'object_id', 'note' => 'object_id', 'digital_object' => 'object_id'] as $table => $col) {
            $this->assertSame(0, DB::table($table)->where($col, $leaf)->count(), "{$table} rows of the deleted record");
        }
        $this->assertSame(0, DB::table('object')->whereIn('id', [$leaf, $note, $do])->count(), 'object rows of record, note and digital object');
        $this->assertSame(0, DB::table('note_i18n')->where('id', $note)->count());
        if (Schema::hasTable('information_object_closure')) {
            $this->assertSame(0, DB::table('information_object_closure')->where('descendant', $leaf)->count());
        }
        $p = DB::table('information_object')->where('id', $parent)->first();
        $this->assertSame(1, $p->rgt - $p->lft, 'the nested-set gap is closed');
        $this->assertTreeValid((int) $p->parent_id === 1 ? $parent : (int) $p->parent_id);
        $this->assertContains('delete', $this->audit($leaf));
        $this->assertSame(['item.created', 'item.deleted'], $this->webhooks($leaf));
    }

    public function test_delete_leaves_the_same_effects_through_v1_v2_and_the_command(): void
    {
        // A record with children is refused on every API path and by default.
        [$p1, $l1, $n1, $d1] = $this->leafWithDependants();
        $this->withHeaders($this->h)->deleteJson('/api/v1/informationobjects/'.$this->slugOf($p1))->assertStatus(409)->assertJsonPath('error', 'Cannot delete: has children.');
        $this->withHeaders($this->h)->deleteJson('/api/v2/descriptions/'.$this->slugOf($p1))->assertStatus(409)->assertJsonPath('success', false);
        $this->assertRefused(409, fn () => DeleteDescription::handle($this->caller(), $p1));
        $this->assertTrue(DB::table('information_object')->where('id', $l1)->exists());

        $this->withHeaders($this->h)->deleteJson('/api/v1/informationobjects/'.$this->slugOf($l1))->assertStatus(204);
        $this->gone($p1, $l1, $n1, $d1);

        [$p2, $l2, $n2, $d2] = $this->leafWithDependants();
        $this->withHeaders($this->h)->deleteJson('/api/v2/descriptions/'.$this->slugOf($l2))->assertOk()->assertJsonPath('data.id', $l2);
        $this->gone($p2, $l2, $n2, $d2);

        [$p3, $l3, $n3, $d3] = $this->leafWithDependants();
        DeleteDescription::handle($this->caller(), $l3);
        $this->gone($p3, $l3, $n3, $d3);
    }

    public function test_the_whole_subtree_delete_removes_children_and_their_digital_objects(): void
    {
        $grand = $this->parent();
        [$parent, $leaf, $note, $do] = $this->leafWithDependants($grand);

        DeleteDescription::handle($this->caller(), $parent, true);

        $this->assertSame(0, DB::table('information_object')->whereIn('id', [$parent, $leaf])->count());
        $this->assertSame(0, DB::table('digital_object')->where('id', $do)->count());
        $this->assertSame(0, DB::table('object')->whereIn('id', [$parent, $leaf, $note, $do])->count());
        $this->assertTreeValid($grand);
        $g = DB::table('information_object')->where('id', $grand)->first();
        $this->assertSame(1, $g->rgt - $g->lft, 'the whole subtree gap is closed');
    }

    // -- move ---------------------------------------------------------------

    public function test_move_through_the_command_and_the_tree_leaves_the_same_tree(): void
    {
        $to = $this->parent();
        $results = [];
        foreach (['cmd', 'tree'] as $via) {
            $from = $this->parent();
            $series = CreateDescription::handle($this->caller(), ['title' => "Contract series {$via}"], $from)['id'];
            $item = CreateDescription::handle($this->caller(), ['title' => "Contract item {$via}"], $series)['id'];
            if ($via === 'cmd') {
                MoveDescription::handle($this->caller(), $series, $to);
            } else {
                $this->assertTrue(app(TreeMoveService::class)->move($series, $to, null, true, $this->user)['ok']);
            }
            $results[] = [$this->shape($series)['closure'], array_slice($this->shape($item)['closure'], 1), $this->shape($item)['inside_parent'], $this->webhooks($series)];
            $this->assertTreeValid($to);
            $this->assertTreeValid($from);
        }
        $this->assertSame($results[0], $results[1]);
        $this->assertSame($to, $results[0][0][0][0]);
        $this->assertContains('item.updated', $results[0][3]);

        $this->assertRefused(422, fn () => MoveDescription::handle($this->caller(), $to, $to));
    }

    // -- web --------------------------------------------------------------

    /**
     * The core a web save shares with the API: tree, closure, status, audit
     * and the after-commit webhook. (The web form writes its own text, dates
     * and sub-entities, so those are compared by their own tests.)
     */
    private function core(int $id): array
    {
        return array_intersect_key($this->shape($id), array_flip(['parent', 'level', 'culture', 'width', 'inside_parent', 'closure', 'self_closure', 'status', 'status_is_object', 'audit', 'webhooks']));
    }

    public function test_web_create_matches_the_command(): void
    {
        $parent = $this->parent();
        $title = 'Contract web create '.bin2hex(random_bytes(3));

        $this->post('/informationobject/store', ['title' => $title, 'parent_id' => $parent, 'identifier' => 'WEB-1',
            'level_of_description_id' => $this->level, 'publication_status_id' => 159])->assertRedirect();
        $web = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $cmd = CreateDescription::handle($this->caller(), ['title' => $title.' cmd', 'identifier' => 'WEB-2', 'level_of_description_id' => $this->level], $parent)['id'];

        $this->assertGreaterThan(0, $web);
        $this->assertSame($this->core($cmd), $this->core($web));
        $this->assertSame(['item.created'], $this->webhooks($web));
        $this->assertTreeValid($parent);
    }

    public function test_web_update_matches_the_command(): void
    {
        $parent = $this->parent();
        [$a, $b] = array_map(fn ($n) => CreateDescription::handle($this->caller(), ['title' => "Contract web update {$n} ".bin2hex(random_bytes(3)), 'level_of_description_id' => $this->level], $parent)['id'], [1, 2]);

        $this->put('/informationobject/'.$this->slugOf($a), ['title' => 'Web edited', 'identifier' => 'WEB-U', 'level_of_description_id' => $this->level, 'notes' => []])
            ->assertRedirect(route('informationobject.show', $this->slugOf($a)));
        UpdateDescription::handle($this->caller(), $b, ['title' => 'Web edited', 'identifier' => 'WEB-U']);

        $this->assertSame($this->core($b), $this->core($a));
        $this->assertSame('WEB-U', DB::table('information_object')->where('id', $a)->value('identifier'));
        $this->assertContains('update', $this->audit($a));
        $this->assertSame(['item.created', 'item.updated'], $this->webhooks($a));
    }

    public function test_web_status_change_matches_the_command(): void
    {
        $parent = $this->parent();
        $a = CreateDescription::handle($this->caller(), ['title' => 'Contract web status a', 'level_of_description_id' => $this->level], $parent)['id'];
        $b = CreateDescription::handle($this->caller(), ['title' => 'Contract web status b', 'level_of_description_id' => $this->level], $parent)['id'];
        $childA = CreateDescription::handle($this->caller(), ['title' => 'Contract web status child a', 'level_of_description_id' => $this->level], $a)['id'];
        $childB = CreateDescription::handle($this->caller(), ['title' => 'Contract web status child b', 'level_of_description_id' => $this->level], $b)['id'];

        $this->post('/informationobject/'.$this->slugOf($a).'/update-status', ['publicationStatus' => 160, 'updateDescendants' => 1])
            ->assertRedirect(route('informationobject.show', $this->slugOf($a)))
            ->assertSessionHas('success');
        PublishDescription::handle($this->caller(), $b, true, false, null, true);

        $this->assertSame($this->core($b), $this->core($a));
        $this->assertSame([160], $this->shape($childA)['status'], 'descendants follow on the web');
        $this->assertSame($this->shape($childB)['status'], $this->shape($childA)['status']);
        $this->assertContains('publication_status_change', $this->audit($a));
        $this->assertSame(['item.created', 'item.published'], $this->webhooks($a));
    }

    public function test_web_delete_removes_the_subtree_like_the_command(): void
    {
        $grandA = $this->parent();
        $grandB = $this->parent();
        [$pa, $la, $na, $da] = $this->leafWithDependants($grandA);
        [$pb, $lb, $nb, $db] = $this->leafWithDependants($grandB);

        $this->delete('/informationobject/'.$this->slugOf($pa))->assertRedirect('/glam/browse');
        DeleteDescription::handle($this->caller(), $pb, true);

        foreach ([[$grandA, $pa, $la, $na, $da], [$grandB, $pb, $lb, $nb, $db]] as [$g, $p, $l, $n, $d]) {
            $this->assertSame(0, DB::table('information_object')->whereIn('id', [$p, $l])->count());
            $this->assertSame(0, DB::table('object')->whereIn('id', [$p, $l, $n, $d])->count());
            $this->assertSame(0, DB::table('digital_object')->where('object_id', $l)->count());
            $gr = DB::table('information_object')->where('id', $g)->first();
            $this->assertSame(1, $gr->rgt - $gr->lft);
            $this->assertContains('delete', $this->audit($p));
            $this->assertSame(['item.created', 'item.deleted'], $this->webhooks($p));
        }
    }

    // -- publication readiness (Johan, Dec 2026) -----------------------------

    public function test_web_publish_of_an_incomplete_record_is_refused_and_names_what_is_missing(): void
    {
        $id = CreateDescription::handle($this->caller(), ['title' => 'Contract no level '.bin2hex(random_bytes(3))], $this->parent())['id'];

        $this->from('/'.$this->slugOf($id))->post('/informationobject/'.$this->slugOf($id).'/update-status', ['publicationStatus' => 160])
            ->assertRedirect('/'.$this->slugOf($id))
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'level of description') && ! str_contains($m, 'title'));
        $this->assertSame([159], $this->shape($id)['status']);
        $this->assertRefused(412, fn () => PublishDescription::handle($this->caller(), $id));
        $this->withHeaders($this->h)->postJson('/api/v2/publish/execute/'.$this->slugOf($id))->assertStatus(412);

        // Withdrawing is never blocked.
        DB::table('status')->where('object_id', $id)->where('type_id', 158)->update(['status_id' => 160]);
        $this->post('/informationobject/'.$this->slugOf($id).'/update-status', ['publicationStatus' => 159])->assertSessionHas('success');
        $this->assertSame([159], $this->shape($id)['status']);
    }

    public function test_status_page_offers_a_level_and_publishing_with_it_succeeds(): void
    {
        // Gallery and museum forms have no level field, so the status page offers one.
        $id = CreateDescription::handle($this->caller(), ['title' => 'Contract level on status page '.bin2hex(random_bytes(3))], $this->parent())['id'];
        DB::table('status')->where('object_id', $id)->where('type_id', 158)->delete();

        $page = $this->get('/informationobject/'.$this->slugOf($id).'/update-status')->assertOk();
        $this->assertMatchesRegularExpression('/<option value="159"\s+selected/', $page->getContent(), 'no status row shows as Draft, not Published');
        $page->assertSee('name="level_of_description_id"', false);

        $this->post('/informationobject/'.$this->slugOf($id).'/update-status', ['publicationStatus' => 160, 'level_of_description_id' => $this->level])
            ->assertSessionHas('success');
        $this->assertSame((int) $this->level, (int) DB::table('information_object')->where('id', $id)->value('level_of_description_id'));
        $this->assertSame([160], $this->shape($id)['status']);

        // Once it has a level the field is no longer offered.
        $this->get('/informationobject/'.$this->slugOf($id).'/update-status')->assertDontSee('name="level_of_description_id"', false);
    }

    public function test_publishing_with_descendants_skips_and_lists_the_incomplete_ones(): void
    {
        $top = CreateDescription::handle($this->caller(), ['title' => 'Contract cascade top', 'level_of_description_id' => $this->level], $this->parent())['id'];
        $complete = CreateDescription::handle($this->caller(), ['title' => 'Contract cascade complete', 'level_of_description_id' => $this->level], $top)['id'];
        $incomplete = [];
        for ($i = 1; $i <= 12; $i++) {
            $incomplete[] = CreateDescription::handle($this->caller(), ['title' => "Contract cascade gap {$i}", 'identifier' => sprintf('GAP-%02d', $i)], $top)['id'];
        }

        $this->post('/informationobject/'.$this->slugOf($top).'/update-status', ['publicationStatus' => 160, 'updateDescendants' => 1])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 descendant also updated'))
            ->assertSessionHas('warning', fn ($m) => str_contains($m, '12 descriptions were not published')
                && str_contains($m, 'GAP-01 Contract cascade gap 1') && str_contains($m, 'GAP-10') && ! str_contains($m, 'GAP-11')
                && str_contains($m, 'and 2 more'));

        $this->assertSame([160], $this->shape($top)['status']);
        $this->assertSame([160], $this->shape($complete)['status']);
        foreach ($incomplete as $id) {
            $this->assertSame([159], $this->shape($id)['status']);
        }

        // Withdrawing reaches every descendant, complete or not.
        DB::table('status')->whereIn('object_id', $incomplete)->where('type_id', 158)->update(['status_id' => 160]);
        $r = PublishDescription::handle($this->caller(), $top, false, false, null, true);
        $this->assertSame(13, $r['descendants']);
        $this->assertSame([], $r['skipped']);
        $this->assertSame(0, DB::table('status')->whereIn('object_id', array_merge($incomplete, [$complete]))->where('status_id', 160)->count());
    }

    // -- one permission rule (Johan, Dec 2026) -------------------------------

    public function test_a_group_deny_on_a_record_blocks_every_api_write_for_an_editor(): void
    {
        $editor = $this->mintUser('editor', \AhgCore\Models\AclGroup::EDITOR_ID);
        $key = app(\AhgApi\Services\ApiKeyService::class)->issue($editor, 'deny test', ['read', 'write', 'delete', 'publish:write'])['api_key'];
        $h = ['X-API-Key' => $key];
        $parent = $this->parent();
        $mk = fn ($n) => CreateDescription::handle($this->caller(), ['title' => "Contract deny {$n} ".bin2hex(random_bytes(3)), 'level_of_description_id' => $this->level], $parent)['id'];
        $denied = $mk('denied');
        $allowed = $mk('allowed');
        foreach (['update', 'delete', 'publish'] as $action) {
            DB::table('acl_permission')->insert(['group_id' => \AhgCore\Models\AclGroup::EDITOR_ID, 'object_id' => $denied, 'action' => $action,
                'grant_deny' => 0, 'created_at' => now(), 'updated_at' => now()]);
        }
        $slug = $this->slugOf($denied);
        $title = DB::table('information_object_i18n')->where('id', $denied)->value('title');

        // The key alone speaks for the editor: no signed-in administrator session.
        auth()->logout();
        $this->app['auth']->forgetGuards();
        \AhgCore\Services\AclService::forgetUser();

        foreach ([
            $this->withHeaders($h)->putJson("/api/v1/informationobjects/{$denied}", ['title' => 'Denied edit']),
            $this->withHeaders($h)->putJson("/api/v2/descriptions/{$slug}", ['title' => 'Denied edit']),
            $this->withHeaders($h)->deleteJson("/api/v1/informationobjects/{$denied}"),
            $this->withHeaders($h)->deleteJson("/api/v2/descriptions/{$slug}"),
            $this->withHeaders($h)->postJson("/api/v2/publish/execute/{$slug}"),
        ] as $i => $r) {
            $this->assertSame(403, $r->status(), "request {$i}: ".$r->getContent());
            $r->assertJsonPath('success', false)->assertJsonPath('error', 'Forbidden');
        }
        $this->assertSame($title, DB::table('information_object_i18n')->where('id', $denied)->value('title'));
        $this->assertSame([159], $this->shape($denied)['status']);

        // The same editor, on a record with no deny, is allowed as before.
        $this->withHeaders($h)->putJson('/api/v2/descriptions/'.$this->slugOf($allowed), ['title' => 'Allowed edit'])->assertOk();
        $this->withHeaders($h)->putJson("/api/v1/informationobjects/{$allowed}", ['scope_and_content' => 'Allowed'])->assertOk();
        $this->withHeaders($h)->postJson('/api/v2/publish/execute/'.$this->slugOf($allowed))->assertOk();
        $this->withHeaders($h)->deleteJson('/api/v2/descriptions/'.$this->slugOf($allowed))->assertOk();
    }

    // -- tenant -------------------------------------------------------------

    public function test_tenant_refusal_is_the_same_on_every_path_and_writes_nothing(): void
    {
        foreach (['ahg_tenant', 'ahg_tenant_user', 'repository'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} table not present in this install.");
            }
        }
        $t = [];
        foreach (['a', 'b'] as $n) {
            $repo = DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
            DB::table('repository')->insert(['id' => $repo, 'source_culture' => 'en']);
            $fonds = CreateDescription::handle($this->caller(), ['title' => "Tenant {$n} fonds ".bin2hex(random_bytes(3)), 'repository_id' => $repo])['id'];
            $child = CreateDescription::handle($this->caller(), ['title' => "Tenant {$n} child ".bin2hex(random_bytes(3))], $fonds)['id'];
            $tenant = DB::table('ahg_tenant')->insertGetId(['code' => "h24-{$n}-{$repo}", 'name' => "Tenant {$n}",
                'repository_id' => $repo, 'is_active' => 1, 'is_default' => 0, 'status' => 'active']);
            $user = $this->mintUser("tenant{$n}", \AhgCore\Models\AclGroup::EDITOR_ID);
            DB::table('ahg_tenant_user')->insert(['tenant_id' => $tenant, 'user_id' => $user]);
            $t[$n] = (object) compact('repo', 'fonds', 'child', 'user');
        }
        foreach (['tenant_enabled', 'tenant_enforce_filter'] as $key) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => 'true']);
        }
        AhgSettingsService::clearCache();
        foreach ($t as $x) {
            Cache::forget('tenant_scope_outside_'.$x->repo);
        }

        $editor = \AhgCore\Models\User::query()->findOrFail($t['b']->user);
        $key = app(\AhgApi\Services\ApiKeyService::class)->issue($t['b']->user, 'tenant contract', ['read', 'write', 'delete'])['api_key'];
        $h = ['X-API-Key' => $key];
        $caller = new Caller($t['b']->user, ['read', 'write', 'delete']);
        $victim = $t['a']->child;
        $slug = $this->slugOf($victim);
        $count = fn () => [DB::table('information_object')->count(), DB::table('information_object_i18n')->where('id', $victim)->value('title')];
        $before = $count();

        $this->actingAs($editor);
        TenantScope::flush();

        $responses = [
            $this->withHeaders($h)->putJson("/api/v1/informationobjects/{$victim}", ['title' => 'Across tenants']),
            $this->withHeaders($h)->putJson("/api/v2/descriptions/{$slug}", ['title' => 'Across tenants']),
            $this->withHeaders($h)->deleteJson("/api/v1/informationobjects/{$slug}"),
            $this->withHeaders($h)->deleteJson("/api/v2/descriptions/{$slug}"),
            $this->withHeaders($h)->postJson('/api/v1/informationobjects', ['title' => 'Planted', 'parent_id' => $victim]),
            $this->withHeaders($h)->postJson('/api/v2/descriptions', ['title' => 'Planted', 'parent_slug' => $slug]),
        ];
        foreach ($responses as $i => $r) {
            $r->assertStatus(404);
            $this->assertSame('Record not found.', $r->json('message'), "response {$i}");
        }
        TenantScope::flush();
        $this->put("/informationobject/{$slug}", ['title' => 'Across tenants'])->assertStatus(404);
        TenantScope::flush();
        $this->delete("/informationobject/{$slug}")->assertStatus(404);
        TenantScope::flush();
        // The route's acl:publish middleware may answer first (403); either way it is refused.
        $this->assertContains($this->post("/informationobject/{$slug}/update-status", ['publicationStatus' => 160])->status(), [403, 404]);
        TenantScope::flush();
        $this->post('/informationobject/store', ['title' => 'Planted', 'parent_id' => $victim])->assertStatus(404);
        TenantScope::flush();
        foreach ([
            fn () => UpdateDescription::handle($caller, $victim, ['title' => 'Across tenants']),
            fn () => DeleteDescription::handle($caller, $victim),
            fn () => CreateDescription::handle($caller, ['title' => 'Planted'], $victim),
            fn () => MoveDescription::handle($caller, $victim, $t['b']->fonds),
        ] as $op) {
            $this->assertRefused(404, $op, 'Record not found.');
        }

        $this->assertSame($before, $count());
    }

    private function assertRefused(int $status, callable $op, ?string $message = null): void
    {
        try {
            $op();
        } catch (DescriptionRefused $r) {
            $this->assertSame($status, $r->status, $r->getMessage());
            if ($message !== null) {
                $this->assertSame($message, $r->getMessage());
            }

            return;
        }
        $this->fail("Expected a {$status} refusal.");
    }
}
