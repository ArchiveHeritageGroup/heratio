<?php

/**
 * ContextualLens1798Test - heratio#1798, the CDKR contextual lens: a definition
 * with an unknown field or relation type is refused; a run follows only the
 * chosen relation types, that way, as far as asked, ends cycles, keeps a
 * stable order and says when a limit made it partial; what the reader may not
 * see is neither followed, counted nor named, also when a kept result is
 * shown again after a record became restricted; nothing is written to a
 * description; the table and the graph render.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Support\StatusRow;
use AhgRic\Lens\LensDefinition;
use AhgRic\Lens\LensError;
use AhgRic\Lens\LensService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ContextualLens1798Test extends TestCase
{
    use DatabaseTransactions;

    /** @var array<string, int> people by letter; D is a draft */
    private array $p = [];

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->tag = 'Lens'.substr(uniqid(), -6);
        foreach (['A', 'B', 'C', 'D', 'E', 'F', 'G'] as $k) {
            $this->p[$k] = $this->person($k, $k === 'D' ? 159 : 160);
        }
        // A child of B, B child of C, C child of A: a cycle.
        $this->relate('A', 'rico:isChildOf', 'rico:hasChild', 'B');
        $this->relate('B', 'rico:isChildOf', 'rico:hasChild', 'C');
        $this->relate('C', 'rico:isChildOf', 'rico:hasChild', 'A');
        // A sibling of the draft D; E is reached only through D.
        $this->relate('A', 'rico:hasSibling', 'rico:hasSibling', 'D');
        $this->relate('D', 'rico:isChildOf', 'rico:hasChild', 'E');
        // Another relation type, and an inferred child relation.
        $this->relate('A', 'rico:isRelatedTo', 'rico:isRelatedTo', 'F');
        $this->relate('A', 'rico:isChildOf', 'rico:hasChild', 'G', 'inferred');
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function person(string $k, int $status): int
    {
        $id = $this->objectRow('QubitActor');
        DB::table('actor')->insert(['id' => $id, 'entity_type_id' => 132, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => "{$this->tag} person $k"]);
        StatusRow::set($id, 158, $status);

        return $id;
    }

    private function relate(string $s, string $p, string $inverse, string $o, ?string $certainty = null): void
    {
        $id = $this->objectRow('QubitRelation');
        DB::table('relation')->insert(['id' => $id, 'subject_id' => $this->p[$s], 'object_id' => $this->p[$o], 'source_culture' => 'en']);
        DB::table('ric_relation_meta')->insert(['relation_id' => $id, 'rico_predicate' => $p, 'inverse_predicate' => $inverse, 'certainty' => $certainty]);
    }

    private function user(?int $group = null): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'lens-'.$id, 'email' => uniqid('lens-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        if ($group) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        }
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function as(?User $user): void
    {
        $user ? Auth::setUser($user) : Auth::forgetUser();
        AclService::forgetUser();
    }

    private function definition(array $over = []): array
    {
        return array_replace(['schemaVersion' => '1', 'title' => 'Family of A', 'seeds' => [LensDefinition::catalogue().'/person/'.$this->p['A']],
            'predicates' => ['rico:isChildOf'], 'direction' => 'out', 'depth' => 1, 'assertionKinds' => ['documented'], 'reviewStatuses' => ['accepted']], $over);
    }

    /** Run a definition as the current reader; returns the kept run and the names of what it found, as the reader is shown it. */
    private function runLens(array $over = []): array
    {
        $service = app(LensService::class);
        $lens = $service->lens($service->create(LensDefinition::parse($this->definition($over))));
        $run = $service->findRun($service->run($lens));

        return [$run, $service->present($run)];
    }

    private function letters(array $ids): array
    {
        $flip = array_flip($this->p);
        $out = array_map(fn ($id) => $flip[$id] ?? '?', $ids);
        sort($out);

        return $out;
    }

    public function test_an_unknown_field_or_relation_type_is_refused(): void
    {
        foreach ([['colour' => 'red'], ['predicates' => ['rico:fliesWith']], ['limits' => ['rows' => 5]], ['direction' => 'sideways'],
            ['depth' => 4], ['entityTypes' => ['rico:Spaceship']], ['assertionKinds' => ['guessed']]] as $bad) {
            try {
                LensDefinition::parse($this->definition($bad));
                $this->fail('Accepted '.json_encode($bad));
            } catch (LensError $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
        $this->assertSame([LensDefinition::RICO.'isChildOf'], LensDefinition::parse($this->definition())->data['predicates']);

        // Through the screen too: refused with the reason, and nothing kept.
        $this->actingAs($this->user(100));
        $before = DB::table('ric_lens')->count();
        $this->post('/admin/ric/lenses', ['definition_json' => json_encode($this->definition(['colour' => 'red']))])
            ->assertSessionHasErrors('lens');
        $this->assertSame($before, DB::table('ric_lens')->count());
    }

    public function test_a_run_follows_only_the_chosen_types_and_direction_to_the_chosen_depth(): void
    {
        $this->as(null);
        [$run, $shown] = $this->runLens();
        $this->assertSame(['A', 'B'], $this->letters(array_column($shown['nodes'], 'id')));
        $this->assertSame('complete', $run->status);

        // The other way: who is a child of A.
        [, $shown] = $this->runLens(['direction' => 'in']);
        $this->assertSame(['A', 'C'], $this->letters(array_column($shown['nodes'], 'id')));

        // Depth 3 round the cycle: each person once, the closing relation kept, the run ends.
        [$run, $shown] = $this->runLens(['depth' => 3]);
        $this->assertSame(['A', 'B', 'C'], $this->letters(array_column($shown['nodes'], 'id')));
        $this->assertCount(3, $shown['edges']);
        $this->assertSame(3, (int) $run->node_count);

        // Inferred relations count only when asked for.
        [, $shown] = $this->runLens(['assertionKinds' => ['documented', 'inferred']]);
        $this->assertSame(['A', 'B', 'G'], $this->letters(array_column($shown['nodes'], 'id')));
    }

    public function test_the_order_is_stable_and_a_limit_makes_it_partial(): void
    {
        $this->as(null);
        [$one] = $this->runLens(['predicates' => ['rico:isChildOf', 'rico:isRelatedTo'], 'direction' => 'both', 'depth' => 3]);
        [$two] = $this->runLens(['predicates' => ['rico:isChildOf', 'rico:isRelatedTo'], 'direction' => 'both', 'depth' => 3]);
        $this->assertSame($one->result, $two->result);
        $this->assertSame($one->sha256, $two->sha256);

        [$run, $shown] = $this->runLens(['depth' => 3, 'limits' => ['nodes' => 2]]);
        $this->assertSame('partial', $run->status);
        $this->assertSame('nodes', $run->stopped);
        $this->assertCount(2, $shown['nodes']);
    }

    public function test_a_record_the_reader_may_not_see_is_neither_followed_counted_nor_named(): void
    {
        $lens = ['predicates' => ['rico:hasSibling', 'rico:isChildOf'], 'direction' => 'both', 'depth' => 3];
        foreach ([null, $this->user()] as $reader) {
            $this->as($reader);
            [$run, $shown] = $this->runLens($lens);
            $ids = array_column($shown['nodes'], 'id');
            $this->assertNotContains($this->p['D'], $ids);
            $this->assertNotContains($this->p['E'], $ids, 'reached only through the draft');
            $this->assertSame(count(json_decode($run->result, true)['nodes']), (int) $run->node_count);
            $this->assertStringNotContainsString('"id":'.$this->p['D'].',', $run->result);
            $this->assertStringNotContainsString((string) $this->p['D'], json_encode($shown));
            $this->assertStringNotContainsString('person D', json_encode($shown));
        }

        // Staff see the draft, so the test above is not empty.
        $this->as($this->user(100));
        [, $shown] = $this->runLens($lens);
        $this->assertContains($this->p['D'], array_column($shown['nodes'], 'id'));
        $this->assertContains($this->p['E'], array_column($shown['nodes'], 'id'));
    }

    public function test_a_kept_result_shown_after_a_record_is_restricted_leaves_it_out(): void
    {
        $plain = $this->user();
        $this->as($plain);
        [$run, $shown] = $this->runLens(['depth' => 2]);
        $this->assertSame(['A', 'B', 'C'], $this->letters(array_column($shown['nodes'], 'id')));

        StatusRow::set($this->p['B'], 158, 159);
        $shown = app(LensService::class)->present($run);
        // B is gone, and C with it: it was reached only through B.
        $this->assertSame(['A'], $this->letters(array_column($shown['nodes'], 'id')));
        $this->assertSame([], $shown['edges']);

        $this->actingAs($plain);
        AclService::forgetUser();
        $this->get('/admin/ric/lenses/results/'.$run->uuid)->assertOk()->assertSee('person A')->assertDontSee('person B')->assertDontSee('person C');
    }

    public function test_nothing_is_written_to_a_description_and_both_views_render(): void
    {
        $tables = ['object', 'actor', 'actor_i18n', 'information_object', 'information_object_i18n', 'relation', 'ric_relation_meta', 'event', 'status', 'slug'];
        $snapshot = fn () => array_map(fn ($t) => DB::table($t)->count(), array_combine($tables, $tables))
            + ['rows' => md5(json_encode([DB::table('actor_i18n')->whereIn('id', $this->p)->orderBy('id')->get(), DB::table('status')->whereIn('object_id', $this->p)->orderBy('object_id')->get(['object_id', 'status_id'])]))];

        $admin = $this->user(100);
        $before = $snapshot();
        $this->actingAs($admin);
        AclService::forgetUser();

        foreach (array_keys(LensDefinition::PRESETS) as $preset) {
            $this->get('/admin/ric/lenses/create?preset='.$preset)->assertOk()->assertSee('name="predicates[]"', false);
        }
        $this->post('/admin/ric/lenses', ['title' => 'Family of A', 'seeds' => (string) $this->p['A'], 'predicates' => [LensDefinition::RICO.'isChildOf'],
            'direction' => 'out', 'depth' => 2, 'assertionKinds' => ['documented'], 'reviewStatuses' => ['accepted']])->assertRedirect();
        $lensId = (int) DB::table('ric_lens')->where('created_by', $admin->id)->max('id');
        $this->get("/admin/ric/lenses/$lensId")->assertOk()->assertSee('Family of A');
        $this->get('/admin/ric/lenses')->assertOk()->assertSee('Family of A');
        $this->get("/admin/ric/lenses/$lensId/edit")->assertOk();
        $this->get("/admin/ric/lenses/$lensId/definition.json")->assertOk()->assertJsonPath('schemaVersion', '1');
        $this->post("/admin/ric/lenses/$lensId/run")->assertRedirect();
        $uuid = DB::table('ric_lens_run')->where('lens_id', $lensId)->value('uuid');

        $this->get("/admin/ric/lenses/results/$uuid")->assertOk()->assertSee('person B')->assertSee('<caption>', false)->assertSee('scope="col"', false);
        $this->get("/admin/ric/lenses/results/$uuid/graph")->assertOk()->assertSee('lens-graph', false);

        // A revision is numbered; the first stays.
        $this->post("/admin/ric/lenses/$lensId", ['definition_json' => json_encode($this->definition(['depth' => 3]))])->assertRedirect();
        $this->assertSame([1, 2], DB::table('ric_lens_revision')->where('lens_id', $lensId)->orderBy('number')->pluck('number')->map('intval')->all());

        $this->assertSame($before, $snapshot());

        // Another user's lens is not theirs to open or run.
        $this->actingAs($this->user());
        AclService::forgetUser();
        $this->get("/admin/ric/lenses/$lensId")->assertNotFound();
        $this->post("/admin/ric/lenses/$lensId/run")->assertNotFound();
    }
}
