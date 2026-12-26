<?php

/**
 * DecisionRecords1851Test - heratio#1851 decision records.
 *
 * Acceptance: a test decision system posts approvals, refusals, failures and
 * an undecided request; each is stored, chained and classified, and an
 * unclassified outcome is rejected. The review bundle for one refused request
 * verifies offline and contains every item. Disposal of a decision record
 * under legal hold is refused. Also: scope and key binding, reports,
 * handover as an accession, RiC-O / PROV-O conformance, the admin pages.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgDecisionRecords\Services\DecisionHandoverService;
use AhgDecisionRecords\Services\DecisionIntegrityService;
use AhgDecisionRecords\Services\DecisionLinkedDataService;
use AhgDecisionRecords\Services\DecisionReportService;
use AhgDecisionRecords\Services\DecisionRetentionService;
use AhgDecisionRecords\Services\ReviewBundleService;
use AhgRic\Services\ShaclValidationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;
use ZipArchive;

class DecisionRecords1851Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private string $tmp;

    private string $key;

    private int $keyId;

    private int $adminId;

    private int $systemId;

    private string $code;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/decision-records-'.getmypid().'-'.uniqid();
        File::ensureDirectoryExists($this->tmp.'/keys');
        config(['heratio.keys_path' => $this->tmp.'/keys']);

        $this->adminId = $this->admin();
        $k = app(\AhgApi\Services\ApiKeyService::class)->createKey($this->adminId, 'Decision system test', ['decision-capture']);
        $this->key = $k['api_key'];
        $this->keyId = (int) $k['id'];

        $this->code = 'grants-'.substr(md5(uniqid()), 0, 8);
        $this->systemId = (int) DB::table('decision_system')->insertGetId([
            'code' => $this->code, 'name' => 'Grant screening '.$this->code, 'operator_name' => 'Example Grants Agency',
            'authority' => 'Section 5(2) of the Example Grants Act', 'decision_period_days' => 30,
            'disposal_class_id' => $this->disposalClass(1), 'is_active' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    // ---- fixtures -----------------------------------------------------------

    private function admin(): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dr-'.$id, 'email' => uniqid('dr-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $id;
    }

    private function disposalClass(int $years): int
    {
        $schedule = (int) DB::table('rm_retention_schedule')->insertGetId([
            'schedule_ref' => 'DR-'.uniqid(), 'title' => 'Decision records schedule', 'status' => 'approved', 'created_by' => 1,
        ]);

        return (int) DB::table('rm_disposal_class')->insertGetId([
            'retention_schedule_id' => $schedule, 'class_ref' => 'DR-'.uniqid(), 'title' => 'Automated decisions',
            'retention_period_years' => $years, 'disposal_action' => 'destroy', 'created_by' => 1,
        ]);
    }

    private function decision(string $ref, string $class, array $over = []): array
    {
        return array_replace_recursive([
            'system' => $this->code,
            'request_ref' => $ref,
            'subject_ref' => 'APPLICANT-'.$ref,
            'request_type' => 'grant application',
            'decided_at' => '2026-12-20T10:15:00Z',
            'outcome' => ['class' => $class, 'code' => 'R-'.$class, 'summary' => 'Outcome '.$class],
            'inputs' => [
                ['name' => 'declared income', 'value' => 182000],
                ['name' => 'bank statement', 'sha256' => str_repeat('ab', 32), 'pointer' => 'docstore://statements/'.$ref.'.pdf'],
            ],
            'versions' => ['ruleset' => 'grant-rules 4.2', 'model' => 'risk-score 2026.11', 'configuration' => 'cfg-77'],
            'trace' => [['step' => 'eligibility', 'result' => 'pass'], ['step' => 'income test', 'result' => $class]],
            'human_step' => ['involved' => false, 'statement' => 'No person reviewed this decision before it was sent.'],
            'reasons' => ['sent' => true, 'text' => 'Your declared income is above the threshold in rule 7.', 'sent_at' => '2026-12-20T10:16:00Z', 'channel' => 'email'],
        ], $over);
    }

    private function capture(string $what, array $body, ?string $key = null)
    {
        return $this->postJson('/api/v2/decision-records/'.$what, $body, ['X-API-Key' => $key ?? $this->key]);
    }

    private function requestId(string $ref): int
    {
        return (int) DB::table('decision_request')->where('system_id', $this->systemId)->where('request_ref', $ref)->value('id');
    }

    /** A refused request with a due retention date (decided three years ago). */
    private function dueRecord(string $ref): object
    {
        $this->capture('decisions', $this->decision($ref, 'refused', ['decided_at' => now()->subYears(3)->toIso8601String()]))->assertCreated();

        return DB::table('decision_record')->where('request_id', $this->requestId($ref))->first();
    }

    // ---- acceptance 1: capture, chain, classify, reject unclassified -------

    public function test_a_decision_system_posts_approvals_refusals_failures_and_an_undecided_request(): void
    {
        $this->capture('requests', ['system' => $this->code, 'request_ref' => 'A-1', 'subject_ref' => 'P-1'])->assertCreated()
            ->assertJsonPath('receipt.payload.event', 'intake');
        $this->capture('requests', ['system' => $this->code, 'request_ref' => 'A-1', 'subject_ref' => 'P-1'])->assertOk()
            ->assertJsonPath('created', false);
        $this->capture('requests', ['system' => $this->code, 'request_ref' => 'U-1', 'subject_ref' => 'P-4',
            'received_at' => now()->subDays(60)->toIso8601String()])->assertCreated();

        $this->capture('decisions', $this->decision('A-1', 'approved', ['human_step' => ['involved' => true, 'role' => 'Grants officer', 'action' => 'confirmed', 'statement' => null]]))
            ->assertCreated()->assertJsonPath('record.outcome_class', 'approved');
        $this->capture('decisions', $this->decision('R-1', 'refused'))->assertCreated();
        $this->capture('decisions', $this->decision('F-1', 'system_failure', ['outcome' => ['summary' => 'Scoring service timed out; fell back to declined']]))->assertCreated();

        $records = DB::table('decision_record')->where('system_id', $this->systemId)->pluck('outcome_class', 'request_id');
        $this->assertSame('approved', $records[$this->requestId('A-1')]);
        $this->assertSame('refused', $records[$this->requestId('R-1')]);
        $this->assertSame('system_failure', $records[$this->requestId('F-1')]);
        $this->assertFalse(DB::table('decision_record')->where('request_id', $this->requestId('U-1'))->exists());

        // Each stored event has a receipt: 4 intakes (R-1, F-1 recorded with their decision) + 3 decisions, chained.
        $receipts = DB::table('decision_receipt')->whereIn('request_id', DB::table('decision_request')->where('system_id', $this->systemId)->pluck('id'))
            ->orderBy('seq')->get();
        $this->assertCount(7, $receipts);
        $this->assertSame(['intake', 'intake', 'decision', 'intake', 'decision', 'intake', 'decision'], $receipts->pluck('event')->all());
        foreach ($receipts->values() as $i => $r) {
            if ($i > 0 && (int) $r->seq === (int) $receipts[$i - 1]->seq + 1) {
                $this->assertSame($receipts[$i - 1]->entry_hash, $r->prev_hash, 'receipts are hash-chained');
            }
        }
        $integrity = app(DecisionIntegrityService::class);
        $this->assertTrue($integrity->verifyChain((int) $receipts->first()->seq)->ok);
        $refused = DB::table('decision_record')->where('request_id', $this->requestId('R-1'))->first();
        $this->assertSame($refused->content_sha256, DecisionIntegrityService::contentHash(json_decode($refused->content, true)));
        $this->assertNotNull($refused->retention_until, 'retention set from the disposal class');

        // Classified: the failure is a failure, not a refusal on the merits.
        $f = ['system_id' => $this->systemId];
        $reports = app(DecisionReportService::class);
        $totals = $reports->totals($f);
        $this->assertSame(['merits' => 2, 'failure' => 1, 'no_decision' => 0], $totals['by_kind']);
        $this->assertSame(1, $totals['overdue']);
        $this->assertSame('U-1', $reports->overdue($f)[0]->request_ref);
        $this->assertSame(2, $totals['no_human']);
        $this->assertSame(33.3, array_values($reports->failureRates($f))[0]['rate']);

        // Unclassified or unstated outcomes are refused and nothing is stored.
        $before = DB::table('decision_receipt')->count();
        $this->capture('decisions', $this->decision('X-1', 'declined'))->assertStatus(422)
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'Unclassified outcome'));
        $noClass = $this->decision('X-2', 'refused');
        unset($noClass['outcome']['class']);
        $this->capture('decisions', $noClass)->assertStatus(422);
        $this->capture('decisions', $this->decision('X-3', 'refused', ['human_step' => ['statement' => null]]))->assertStatus(422);
        $this->assertSame($before, DB::table('decision_receipt')->count());
        $this->assertFalse(DB::table('decision_request')->where('system_id', $this->systemId)->whereIn('request_ref', ['X-1', 'X-2', 'X-3'])->exists());

        // A decision is never overwritten.
        $this->capture('decisions', $this->decision('R-1', 'approved'))->assertStatus(409);

        $this->getJson('/api/v2/decision-records/requests/'.$this->code.'/R-1', ['X-API-Key' => $this->key])
            ->assertOk()->assertJsonPath('decision.outcome_class', 'refused')->assertJsonCount(2, 'receipts');
    }

    public function test_capture_needs_the_scope_and_a_system_bound_to_one_key_refuses_others(): void
    {
        $read = app(\AhgApi\Services\ApiKeyService::class)->createKey($this->adminId, 'Read only', ['read'])['api_key'];
        $this->capture('decisions', $this->decision('S-1', 'approved'), $read)->assertStatus(403);
        $this->postJson('/api/v2/decision-records/decisions', $this->decision('S-1', 'approved'))->assertStatus(401);

        $other = app(\AhgApi\Services\ApiKeyService::class)->createKey($this->adminId, 'Other system', ['decision-capture'])['api_key'];
        DB::table('decision_system')->where('id', $this->systemId)->update(['api_key_id' => $this->keyId]);
        $this->capture('decisions', $this->decision('S-1', 'approved'), $other)->assertStatus(403);
        $this->capture('decisions', $this->decision('S-1', 'approved'))->assertCreated();
        $this->capture('decisions', $this->decision('S-2', 'approved', ['system' => 'no-such-system']))->assertStatus(422);

        // Keys are capped at their creator's scopes: a contributor's key cannot capture.
        $this->assertNotContains('decision-capture', app(\AhgApi\Services\ApiKeyService::class)->allowedScopes($this->nonAdmin()));
    }

    private function nonAdmin(): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'ed-'.$id, 'email' => uniqid('ed-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 102]);
        Cache::forget("acl_groups_{$id}");

        return $id;
    }

    // ---- acceptance 2: review bundle verifies offline ----------------------

    public function test_the_review_bundle_for_a_refused_request_verifies_offline_and_contains_every_item(): void
    {
        $this->capture('requests', ['system' => $this->code, 'request_ref' => 'R-9', 'subject_ref' => 'P-9'])->assertCreated();
        $this->capture('decisions', $this->decision('R-9', 'refused'))->assertCreated();

        $dir = $this->unzip(app(ReviewBundleService::class)->forRequest($this->requestId('R-9')));
        $folder = $dir.'/decisions/'.$this->code.'-R-9';
        foreach (['README.md', 'manifest.json', 'public-key.json', 'verify.php', 'lib/JcsEncoder.php'] as $f) {
            $this->assertFileExists($dir.'/'.$f);
        }
        foreach (['decision-record.json', 'request.json', 'receipts.json', 'summary.md', 'linked-data.jsonld'] as $f) {
            $this->assertFileExists($folder.'/'.$f);
        }
        $record = json_decode(file_get_contents($folder.'/decision-record.json'), true);
        $this->assertSame('refused', $record['outcome']['class']);
        $this->assertSame('merits', $record['outcome']['kind']);
        $this->assertSame(['ruleset' => 'grant-rules 4.2', 'model' => 'risk-score 2026.11', 'configuration' => 'cfg-77'], $record['versions']);
        $this->assertSame('Section 5(2) of the Example Grants Act', $record['authority']);
        $this->assertFalse($record['human_step']['involved']);
        $this->assertNotEmpty($record['human_step']['statement']);
        $this->assertStringContainsString('threshold in rule 7', $record['reasons']['text']);
        $this->assertCount(2, $record['inputs']);
        $this->assertCount(2, $record['trace']);
        $this->assertSame(['intake', 'decision'], array_column(array_column(json_decode(file_get_contents($folder.'/receipts.json'), true), 'payload'), 'event'));
        $summary = file_get_contents($folder.'/summary.md');
        foreach (['Refused on the merits', 'grant-rules 4.2', 'Section 5(2)', 'No person took part', 'threshold in rule 7'] as $needle) {
            $this->assertStringContainsString($needle, $summary);
        }
        $this->assertStringContainsString('php verify.php', file_get_contents($dir.'/README.md'));

        // Offline: a separate PHP process, no Laravel, no database.
        [$code, $out] = $this->verify($dir);
        $this->assertSame(0, $code, $out);
        $this->assertStringContainsString('RESULT: VERIFIED', $out);

        // Tampering is caught.
        $record['outcome']['class'] = 'approved';
        file_put_contents($folder.'/decision-record.json', json_encode($record));
        [$code, $out] = $this->verify($dir);
        $this->assertSame(1, $code, $out);
        $this->assertStringContainsString('NOT VERIFIED', $out);
        File::deleteDirectory($dir);

        // One person's bundle, including an undecided request.
        $this->capture('requests', ['system' => $this->code, 'request_ref' => 'R-10', 'subject_ref' => 'P-9'])->assertCreated();
        $dir = $this->unzip(app(ReviewBundleService::class)->forSubject('P-9'));
        $this->assertDirectoryExists($dir.'/decisions/'.$this->code.'-R-10');
        $this->assertFileDoesNotExist($dir.'/decisions/'.$this->code.'-R-10/decision-record.json');
        $this->assertSame(0, $this->verify($dir)[0]);
        File::deleteDirectory($dir);
    }

    private function unzip(string $zipPath): string
    {
        $dir = $this->tmp.'/bundle-'.uniqid();
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($zipPath) === true);
        $zip->extractTo($dir);
        $zip->close();
        @unlink($zipPath);

        return $dir;
    }

    /** @return array{0:int,1:string} */
    private function verify(string $dir): array
    {
        $out = [];
        $code = 0;
        exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($dir.'/verify.php').' 2>&1', $out, $code);

        return [$code, implode("\n", $out)];
    }

    // ---- acceptance 3: legal hold blocks disposal --------------------------

    public function test_disposal_of_a_decision_record_under_legal_hold_is_refused(): void
    {
        $record = $this->dueRecord('H-1');
        $retention = app(DecisionRetentionService::class);
        $holdId = $retention->placeHold(['scope' => 'request', 'request_id' => $record->request_id, 'reason' => 'Review application filed'], $this->adminId);

        try {
            $retention->dispose((int) $record->id, $this->adminId, 'Retention ended');
            $this->fail('Disposal under legal hold was not refused.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('legal hold', $e->getMessage());
        }
        $this->assertNotNull(DB::table('decision_record')->where('id', $record->id)->value('content'));

        // One person's hold and a records management hold on the series both block too.
        $retention->releaseHold($holdId, $this->adminId, 'Settled');
        $subjectHold = $retention->placeHold(['scope' => 'subject', 'subject_ref' => 'APPLICANT-H-1', 'reason' => 'Complaint'], $this->adminId);
        $this->assertNotNull($retention->blockingHold((int) $record->request_id));
        $retention->releaseHold($subjectHold, $this->adminId, 'Closed');

        $series = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $series, 'identifier' => 'DR-SERIES', 'source_culture' => 'en', 'parent_id' => 1]);
        DB::table('decision_system')->where('id', $this->systemId)->update(['information_object_id' => $series]);
        $legal = (int) DB::table('integrity_legal_hold')->insertGetId(['information_object_id' => $series, 'reason' => 'Litigation', 'placed_by' => 'test', 'status' => 'active']);
        $this->assertStringContainsString('records management legal hold', (string) $retention->blockingHold((int) $record->request_id));

        // Through the admin page: refused with a message, nothing changed.
        $this->signInAsAdmin();
        $this->post(route('decision-records.dispose', $record->id), ['reason' => 'Retention ended'])->assertSessionHas('error');
        $this->assertNull(DB::table('decision_record')->where('id', $record->id)->value('disposed_at'));

        // Released: disposal goes ahead, the content goes, the hash and a signed disposal event stay.
        DB::table('integrity_legal_hold')->where('id', $legal)->update(['status' => 'released']);
        $this->post(route('decision-records.dispose', $record->id), ['reason' => 'Retention ended'])->assertSessionHas('success');
        $after = DB::table('decision_record')->where('id', $record->id)->first();
        $this->assertNull($after->content);
        $this->assertNotNull($after->disposed_at);
        $this->assertSame($record->content_sha256, $after->content_sha256);
        $events = DB::table('decision_receipt')->where('request_id', $record->request_id)->orderBy('seq')->pluck('event')->all();
        $this->assertSame(['intake', 'decision', 'disposal'], $events);
        $first = (int) DB::table('decision_receipt')->where('request_id', $record->request_id)->min('seq');
        $this->assertTrue(app(DecisionIntegrityService::class)->verifyChain($first)->ok);
    }

    public function test_disposal_before_the_retention_period_ends_is_refused(): void
    {
        $this->capture('decisions', $this->decision('N-1', 'approved', ['decided_at' => now()->toIso8601String()]))->assertCreated();
        $id = (int) DB::table('decision_record')->where('request_id', $this->requestId('N-1'))->value('id');
        $this->expectExceptionMessage('retention period');
        app(DecisionRetentionService::class)->dispose($id, $this->adminId, 'Too early');
    }

    // ---- handover, linked data, pages --------------------------------------

    public function test_handover_is_an_accession_with_source_custodial_history_rights_and_preservation(): void
    {
        $this->capture('decisions', $this->decision('T-1', 'approved', ['received_at' => '2026-11-02T08:00:00Z']))->assertCreated();
        $this->capture('decisions', $this->decision('T-2', 'refused', ['received_at' => '2026-11-03T08:00:00Z']))->assertCreated();

        $r = app(DecisionHandoverService::class)->handover(['system_id' => $this->systemId, 'from' => '2026-11-01', 'to' => '2026-11-30',
            'rights' => 'Crown copyright; access under the access to information law', 'preservation' => 'Keep JSON and receipts together'], 'archivist');
        $this->assertSame(2, $r['requests']);
        $i18n = DB::table('accession_i18n')->where('id', $r['accession_id'])->first();
        $this->assertSame('Example Grants Agency', $i18n->source_of_acquisition);
        $this->assertStringContainsString('chain positions', $i18n->archival_history);
        $this->assertStringContainsString('Crown copyright', $i18n->processing_notes);
        $this->assertSame('Keep JSON and receipts together', $i18n->physical_characteristics);
        $this->assertSame($r['accession_id'], (int) DB::table('decision_request')->where('id', $this->requestId('T-1'))->value('accession_id'));
        if (\Illuminate\Support\Facades\Schema::hasTable('accession_caais_event')) {
            $this->assertEqualsCanonicalizing(['physical_transfer', 'legal_transfer'],
                DB::table('accession_caais_event')->where('accession_id', $r['accession_id'])->pluck('event_type')->all());
        }

        $this->expectExceptionMessage('No requests');
        app(DecisionHandoverService::class)->handover(['system_id' => $this->systemId, 'from' => '2026-11-01', 'to' => '2026-11-30',
            'rights' => 'x', 'preservation' => 'y'], 'archivist');
    }

    public function test_linked_data_is_ric_o_with_prov_o_and_conforms_to_the_shapes(): void
    {
        $this->capture('decisions', $this->decision('L-1', 'refused', ['human_step' => ['involved' => true, 'role' => 'Reviewer', 'action' => 'confirmed', 'statement' => null]]))->assertCreated();
        $recordId = (int) DB::table('decision_record')->where('request_id', $this->requestId('L-1'))->value('id');
        $doc = app(DecisionLinkedDataService::class)->forRecord($recordId);
        $types = array_merge(...array_map(fn ($n) => (array) $n['@type'], $doc['@graph']));
        foreach (['rico:Record', 'rico:Activity', 'prov:Activity', 'rico:Mechanism', 'prov:SoftwareAgent', 'rico:Rule', 'rico:CorporateBody'] as $t) {
            $this->assertContains($t, $types);
        }

        $shacl = app(ShaclValidationService::class);
        if (! $shacl->validatorAvailable()) {
            $this->markTestSkipped('pyshacl/rdflib not importable; set RIC_SHACL_PYTHON. CI installs them.');
        }
        foreach ([null, DecisionLinkedDataService::shapesPath()] as $shapes) {
            $r = $shacl->validateDocument($doc, $shapes);
            $this->assertTrue($r['ran'] ?? false, $r['reason'] ?? '');
            $this->assertTrue($r['valid'], ($shapes ?? 'RiC-O conformance shapes').":\n".($r['raw_output'] ?? ''));
        }

        // A broken document fails the decision shapes.
        $bad = $doc;
        unset($bad['@graph'][1]['hdr:outcomeClass']);
        $bad['@graph'][0]['hdr:contentSha256'] = 'not-a-hash';
        $this->assertFalse($shacl->validateDocument($bad, DecisionLinkedDataService::shapesPath())['valid']);
    }

    public function test_admin_pages_render_and_are_admin_only(): void
    {
        $this->assertAdminGated($this->get(route('decision-records.index')));
        $this->capture('decisions', $this->decision('P-1', 'refused'))->assertCreated();
        $reqId = $this->requestId('P-1');
        $recordId = (int) DB::table('decision_record')->where('request_id', $reqId)->value('id');

        $this->signInAsAdmin();
        $this->get(route('decision-records.index', ['system_id' => $this->systemId]))->assertOk()->assertSee('P-1')->assertSee('Refused on the merits');
        $this->get(route('decision-records.show', $reqId))->assertOk()->assertSee('grant-rules 4.2')->assertSee('Verified');
        $this->get(route('decision-records.systems'))->assertOk()->assertSee($this->code);
        $this->get(route('decision-records.systems.create'))->assertOk();
        $this->get(route('decision-records.systems.edit', $this->systemId))->assertOk();
        $this->get(route('decision-records.holds'))->assertOk();
        $this->get(route('decision-records.handover'))->assertOk();
        $this->get(route('decision-records.linked-data', $recordId))->assertOk()->assertJsonPath('@graph.0.rico:identifier', fn ($v) => strlen($v) === 36);
        $this->get(route('decision-records.bundle', $reqId))->assertOk()->assertDownload();

        $this->post(route('decision-records.systems.store'), ['code' => 'Bad Code'])->assertSessionHasErrors(['code', 'name', 'operator_name', 'authority']);
        $this->post(route('decision-records.systems.store'), ['code' => 'licences-'.uniqid(), 'name' => 'Licence screening', 'operator_name' => 'Licensing Office',
            'authority' => 'Licensing Act s 12', 'decision_period_days' => 15, 'is_active' => 1])->assertRedirect(route('decision-records.systems'));
        $this->assertTrue(DB::table('decision_system')->where('name', 'Licence screening')->exists());

        $this->post(route('decision-records.holds.place'), ['scope' => 'system', 'system_id' => $this->systemId, 'reason' => 'Audit'])->assertSessionHas('success');
        $this->assertTrue(DB::table('decision_hold')->where('system_id', $this->systemId)->where('status', 'active')->exists());
        $this->post(route('decision-records.holds.place'), ['scope' => 'subject', 'reason' => 'x'])->assertSessionHasErrors('subject_ref');
    }
}
