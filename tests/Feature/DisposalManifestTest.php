<?php

/**
 * DisposalManifestTest - the list an outside authority approves, from the due
 * list to the stub: create, send, decide per record, clear, execute.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgRecordsManage\Services\DisposalManifestService;
use AhgRecordsManage\Services\DisposalWorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DisposalManifestTest extends TestCase
{
    use DatabaseTransactions;

    private User $officer;

    private User $decider;

    private User $clearer;

    private User $executor;

    private int $class;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('rm_disposal_manifest')) {
            $this->markTestSkipped('rm_disposal_manifest not present in this database.');
        }
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response([], 200)]);
        Storage::fake('local');
        config(['heratio.uploads_path' => sys_get_temp_dir()]);
        [$this->officer, $this->decider, $this->clearer, $this->executor] = [$this->admin(), $this->admin(), $this->admin(), $this->admin()];
        $schedule = (int) DB::table('rm_retention_schedule')->insertGetId(['schedule_ref' => 'DMT-'.uniqid(), 'title' => 'Schedule', 'created_by' => $this->officer->id]);
        $this->class = (int) DB::table('rm_disposal_class')->insertGetId(['retention_schedule_id' => $schedule, 'class_ref' => 'A20', 'title' => 'Minutes', 'disposal_action' => 'destroy', 'created_by' => $this->officer->id]);
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function admin(): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dmt-'.$id, 'email' => uniqid('dmt-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function as(User $u): static
    {
        AclService::forgetUser();

        return $this->actingAs($u);
    }

    private function dueRecord(string $title, string $due = '2020-01-01'): int
    {
        $id = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => null, 'identifier' => 'REF-'.$id, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('rm_record_disposal_class')->insert(['information_object_id' => $id, 'disposal_class_id' => $this->class, 'assigned_by' => $this->officer->id, 'calculated_disposal_date' => $due]);

        return $id;
    }

    private function dueIds(): array
    {
        return array_column(app(DisposalManifestService::class)->due('destroy', 100000), 'id');
    }

    private function make(array $ioIds): int
    {
        $this->as($this->officer)->post(route('records.manifests.store'), ['title' => 'Batch', 'action_type' => 'destroy', 'records' => $ioIds])->assertSessionHasNoErrors();

        return (int) DB::table('rm_disposal_manifest_item')->where('information_object_id', $ioIds[0])->max('manifest_id');
    }

    private function send(int $m): void
    {
        $this->as($this->officer)->post(route('records.manifests.submit', $m), ['authority_name' => 'National Archives'])->assertSessionMissing('error');
    }

    private function item(int $m, int $io): ?object
    {
        return DB::table('rm_disposal_manifest_item')->where('manifest_id', $m)->where('information_object_id', $io)->first();
    }

    public function test_the_whole_process_with_a_partial_approval(): void
    {
        [$a, $b, $c] = [$this->dueRecord('Alpha'), $this->dueRecord('Beta'), $this->dueRecord('Gamma')];
        $future = $this->dueRecord('Not yet', '2999-01-01');
        $this->assertSame([], array_diff([$a, $b, $c], $this->dueIds()));
        $this->assertNotContains($future, $this->dueIds());
        $this->as($this->officer)->get(route('records.manifests.due'))->assertOk()->assertSee('Alpha');

        $m = $this->make([$a, $b, $c, $future]);
        $this->assertSame(3, DB::table('rm_disposal_manifest_item')->where('manifest_id', $m)->count(), 'a record not yet due is left out');
        $this->assertNotContains($a, $this->dueIds(), 'already put forward');
        try {
            app(DisposalWorkflowService::class)->initiateDisposal($a, 0, 'destroy', $this->officer->id, 'around the manifest');
            $this->fail('a record on an open manifest must not be disposed of separately');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('manifest', $e->getMessage());
        }

        $this->send($m);
        $this->as($this->officer)->get(route('records.manifests.show', $m))->assertOk()->assertSee('Alpha')->assertDontSee('no longer matches');
        $csv = $this->as($this->officer)->get(route('records.manifests.csv', $m))->assertOk()->streamedContent();
        $this->assertStringContainsString('REF-'.$a, $csv);
        $this->assertStringStartsWith('%PDF', $this->as($this->officer)->get(route('records.manifests.pdf', $m))->assertOk()->getContent());

        $items = [
            $this->item($m, $a)->id => ['decision' => 'approved'],
            $this->item($m, $b)->id => ['decision' => 'refused', 'reason' => 'Historic value'],
            $this->item($m, $c)->id => ['decision' => 'held'],
        ];
        // The sender may not record the answer, and an approval needs the number.
        $this->as($this->officer)->post(route('records.manifests.decide', $m), ['authority_number' => 'S1/2026', 'items' => $items])->assertSessionHas('error');
        $this->as($this->decider)->post(route('records.manifests.decide', $m), ['items' => $items])->assertSessionHas('error');
        $this->assertSame('submitted', DB::table('rm_disposal_manifest')->where('id', $m)->value('status'));
        $this->assertSame('pending', $this->item($m, $b)->decision, 'nothing is half recorded');

        $this->as($this->decider)->post(route('records.manifests.decide', $m), [
            'authority_number' => 'S1/2026', 'decision_date' => '2026-11-30', 'items' => $items,
            'letter' => UploadedFile::fake()->create('letter.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->assertSame(['approved', 'refused', 'held'], [$this->item($m, $a)->decision, $this->item($m, $b)->decision, $this->item($m, $c)->decision]);
        $this->as($this->decider)->get(route('records.manifests.letter', [$m, 0]))->assertOk()->assertDownload('letter.pdf');
        $this->assertContains($b, $this->dueIds(), 'refused: back on the list');
        $this->assertNotContains($c, $this->dueIds(), 'held back: still waiting');
        $this->as($this->officer)->get(route('records.manifests.due'))->assertSee('Historic value');

        // The person who recorded the decision can neither clear nor execute.
        $this->as($this->decider)->post(route('records.manifests.clear', $m))->assertSessionHas('error');
        $this->as($this->clearer)->post(route('records.manifests.clear', $m))->assertSessionHas('success');
        $this->as($this->clearer)->post(route('records.manifests.execute', $m))->assertSessionHas('error');
        $this->as($this->executor)->post(route('records.manifests.execute', $m))->assertSessionHas('success');

        $action = DB::table('rm_disposal_action')->where('id', $this->item($m, $a)->disposal_action_id)->first();
        $this->assertSame(['executed', 'S1/2026'], [$action->status, $action->authority_number]);
        $meta = json_decode(DB::table('destruction_certificate')->where('id', $action->certificate_id)->value('metadata'), true);
        $this->assertSame('S1/2026', $meta['authority_number']);
        $html = view('ahg-records::partials._disposed-notice', ['ioId' => $a])->render();
        $this->assertStringContainsString('S1/2026', $html);
        $this->assertSame('Alpha', DB::table('information_object_i18n')->where('id', $a)->value('title'), 'the stub stays');
        $this->assertSame(0, DB::table('rm_disposal_action')->whereIn('information_object_id', [$b, $c])->count(), 'nothing was started for the others');

        // The answer for the record held back, with its own number, finishes the manifest.
        $this->assertSame('decided', DB::table('rm_disposal_manifest')->where('id', $m)->value('status'));
        $this->as($this->decider)->post(route('records.manifests.decide', $m), ['items' => [$this->item($m, $c)->id => ['decision' => 'approved', 'authority_number' => 'S2/2026']]])->assertSessionMissing('error');
        $this->as($this->clearer)->post(route('records.manifests.clear', $m));
        $this->as($this->executor)->post(route('records.manifests.execute', $m));
        $this->assertSame('S2/2026', DB::table('rm_disposal_action')->where('information_object_id', $c)->value('authority_number'));
        $this->assertSame('completed', DB::table('rm_disposal_manifest')->where('id', $m)->value('status'));
        $this->assertNotContains($a, $this->dueIds(), 'a destroyed record never comes back');
        $this->as($this->officer)->get(route('records.manifests.index', ['status' => 'completed']))->assertOk()->assertSee('Batch');
    }

    public function test_a_hold_stops_a_record_at_every_stage(): void
    {
        $a = $this->dueRecord('Held later');
        $b = $this->dueRecord('Held now');
        $hold = fn (int $io) => DB::table('integrity_legal_hold')->insert(['information_object_id' => $io, 'reason' => 'Litigation', 'placed_by' => 'test', 'status' => 'active']);
        $hold($b);
        $m = $this->make([$a, $b]);
        $this->assertNull($this->item($m, $b));
        $hold($a);
        $this->as($this->officer)->post(route('records.manifests.submit', $m), ['authority_name' => 'X'])->assertSessionHas('error');
        $this->assertSame('draft', DB::table('rm_disposal_manifest')->where('id', $m)->value('status'));

        $this->as($this->officer)->post(route('records.manifests.remove', [$m, $this->item($m, $a)->id]));
        $this->as($this->officer)->post(route('records.manifests.submit', $m), ['authority_name' => 'X'])->assertSessionHas('error');
    }

    public function test_a_sent_list_is_fixed_and_tampering_shows(): void
    {
        $a = $this->dueRecord('=HYPERLINK("x")');
        $m = $this->make([$a]);
        $this->send($m);
        $this->as($this->officer)->post(route('records.manifests.remove', [$m, $this->item($m, $a)->id]));
        $this->assertNotNull($this->item($m, $a), 'a sent list cannot lose a record');
        $this->assertStringContainsString("'=HYPERLINK", $this->as($this->officer)->get(route('records.manifests.csv', $m))->streamedContent());

        DB::table('rm_disposal_manifest_item')->where('manifest_id', $m)->update(['title' => 'Changed']);
        $this->as($this->officer)->get(route('records.manifests.show', $m))->assertSee('no longer matches');

        $this->as($this->officer)->post(route('records.manifests.cancel', $m), ['reason' => 'Wrong list']);
        $this->assertContains($a, $this->dueIds(), 'cancelled: back on the list');
    }

    public function test_a_refusal_needs_a_reason_and_guests_get_nothing(): void
    {
        $a = $this->dueRecord('Alpha');
        $m = $this->make([$a]);
        $this->send($m);
        $this->as($this->decider)->post(route('records.manifests.decide', $m), ['authority_number' => 'S1', 'items' => [$this->item($m, $a)->id => ['decision' => 'refused']]])->assertSessionHas('error');
        $this->assertSame('pending', $this->item($m, $a)->decision);

        auth()->logout();
        AclService::forgetUser();
        foreach (['index', 'due'] as $r) {
            $this->assertAdminGated($this->get(route('records.manifests.'.$r)));
        }
        foreach (['show', 'csv', 'pdf'] as $r) {
            $this->assertAdminGated($this->get(route('records.manifests.'.$r, $m)));
        }
    }
}
