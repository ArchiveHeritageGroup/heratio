<?php

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Services\AclService;
use AhgRecordsManage\Services\DisposalWorkflowService;
use AhgTransfer\Services\TransferExchangeService;
use AhgTransfer\Services\TransferIngestService;
use AhgTransfer\Services\TransferOfferService;
use AhgTransfer\Services\TransferReceiptService;
use AhgTransfer\Support\TransferAccess;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1855: a department offers a 10-line manifest; the archive takes on
 * 6, declines 3 with reasons and queries 1; the department sees each outcome;
 * only the 6 are packaged; a receipt with a missing item needs a recorded
 * reason to close; ingest makes one accession (CAAIS filled) and an AIP; the
 * 3 declined lines are in the disposal queue.
 */
class TransferSelection1855Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private string $tmp;

    private int $bodyId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/heratio-1855-'.bin2hex(random_bytes(5));
        mkdir($this->tmp.'/packages', 0775, true);
        config(['heratio.transfer_path' => $this->tmp.'/packages', 'heratio.transfer_aip_root' => $this->tmp.'/aip']);
        $this->bodyId = (int) DB::table('transfer_body')->insertGetId(['code' => 'QA-DEPT-1855', 'name' => 'QA Department of Works 1855', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('transfer_destination')->insert(['code' => 'QA-NAT-1855', 'name' => 'QA National Archive 1855', 'level' => 'national', 'packager' => 'manifest', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->tmp));
        parent::tearDown();
    }

    private function user(string $name, int $group): \AhgCore\Models\User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => $name.'-'.$id, 'email' => uniqid($name, true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        AclService::forgetUser();

        return \AhgCore\Models\User::findOrFail($id);
    }

    private function officer(int $bodyId): \AhgCore\Models\User
    {
        $u = $this->user('officer', (int) TransferAccess::officerGroupId());
        DB::table('transfer_body_officer')->insert(['body_id' => $bodyId, 'user_id' => $u->id]);

        return $u;
    }

    /** A department record (description) for a manifest line. */
    private function record(string $title): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);

        return $id;
    }

    private function manifestLines(): array
    {
        $lines = [];
        for ($i = 1; $i <= 10; $i++) {
            $lines[] = ['reference' => 'QA-1855/'.$i, 'title' => 'QA file '.$i, 'date_range' => '1990-1995', 'extent' => $i.' boxes',
                'disposal_authority' => 'DA-1855', 'access_restrictions' => $i === 2 ? 'Closed until 2030' : null, 'information_object_id' => $this->record('QA dept record '.$i)];
        }

        return $lines;
    }

    /** Submit through the portal as a records officer, then select as the archive: 6 take, 3 decline, 1 query. */
    private function submittedAndDecided(): array
    {
        $officer = $this->officer($this->bodyId);
        $this->actingAs($officer);
        AclService::forgetUser();
        $this->post(route('transfer.store'), [
            'body_id' => $this->bodyId, 'title' => 'QA Works files 1990-1995', 'external_reference' => 'DW/2026/7',
            'custodial_history' => 'Created and kept by the QA Department of Works registry.', 'rights_statement' => 'Crown copyright.',
            'disposal_authority' => 'DA-1855', 'lines' => $this->manifestLines(),
        ])->assertRedirect();
        $offerId = (int) DB::table('transfer_offer')->where('body_id', $this->bodyId)->value('id');

        $admin = $this->signInAsAdmin();
        $svc = app(TransferOfferService::class);
        $lines = $svc->lines($offerId);
        foreach ($lines as $l) {
            $n = (int) $l->line_no;
            $data = $n <= 6 ? ['decision' => 'take'] : ($n <= 9 ? ['decision' => 'decline', 'reason' => $n === 9 ? 'duplicate' : 'low_value', 'reason_note' => 'QA note '.$n] : ['decision' => 'query', 'reason_note' => 'Which years does this cover?']);
            $this->post(route('transfer.decide-line', [$offerId, $l->id]), $data)->assertSessionHasNoErrors();
        }
        $this->post(route('transfer.send-decision', $offerId))->assertSessionHasNoErrors();

        return [$offerId, $officer, $admin];
    }

    public function test_department_sees_each_outcome_and_declined_lines_go_to_the_disposal_queue(): void
    {
        [$offerId, $officer, $admin] = $this->submittedAndDecided();
        $offer = DB::table('transfer_offer')->where('id', $offerId)->first();
        $this->assertSame('decided', $offer->status);
        $this->assertSame(10, DB::table('transfer_offer_line')->where('offer_id', $offerId)->count());
        $this->assertSame('portal', $offer->channel);

        $doc = app(TransferExchangeService::class)->decision($offerId);
        $counts = array_count_values(array_column($doc['lines'], 'decision'));
        $this->assertSame(['take' => 6, 'decline' => 3, 'query' => 1], $counts);
        foreach ($doc['lines'] as $l) {
            $this->assertSame($admin->username, $l['decided_by']);
            $this->assertNotNull($l['decided_at']);
        }

        $this->actingAs($officer);
        AclService::forgetUser();
        $page = $this->get(route('transfer.show', $offerId))->assertOk();
        $page->assertSee('Do not take on')->assertSee('Which years does this cover?')->assertSee('QA note 7');
        $this->get(route('transfer.index'))->assertOk()->assertSee($offer->reference);
        $this->get(route('transfer.create'))->assertOk()->assertSee('QA Department of Works 1855');
        $this->get(route('transfer.report'))->assertForbidden();
        $this->actingAs($admin);
        AclService::forgetUser();
        $this->get(route('transfer.report'))->assertOk()->assertSee('QA Department of Works 1855');
        $this->get(route('transfer.decision-file', $offerId))->assertOk()->assertJsonPath('format', 'heratio-transfer-decision/1');
        $this->actingAs($officer);
        AclService::forgetUser();
        $this->getJson('/api/v2/transfer/offers/'.$offer->reference)->assertStatus(403); // an officer has no API read scope on his own

        // heratio#1849: the selection is recorded as the offer's appraisal outcome, without an accession yet.
        $appraisal = DB::table('accession_offer')->where('id', $offer->accession_offer_id)->first();
        $this->assertSame('accepted_part', $appraisal->outcome);
        $this->assertSame('low_value', $appraisal->reason);
        $this->assertSame((int) $admin->id, (int) $appraisal->decided_by);
        $this->assertNull($appraisal->accession_id);

        // The 3 declined lines are in the department's disposal queue for review.
        $declined = DB::table('transfer_offer_line')->where('offer_id', $offerId)->where('decision', 'decline')->get();
        $this->assertCount(3, $declined);
        $queue = collect(app(DisposalWorkflowService::class)->getDisposalQueue(['action_type' => 'review', 'status' => 'pending'], 1, 500)['data']);
        foreach ($declined as $l) {
            $this->assertNotNull($l->disposal_action_id);
            $this->assertTrue($queue->contains(fn ($a) => (int) $a->id === (int) $l->disposal_action_id && (int) $a->information_object_id === (int) $l->information_object_id));
        }
    }

    public function test_declining_a_line_without_a_reason_is_refused(): void
    {
        $this->signInAsAdmin();
        $svc = app(TransferOfferService::class);
        $id = $svc->submit(['body_id' => $this->bodyId, 'title' => 'QA reasonless', 'lines' => [['reference' => 'R1', 'title' => 'One']]], null, 'api');
        $line = $svc->lines($id)[0];

        $this->post(route('transfer.decide-line', [$id, $line->id]), ['decision' => 'decline'])->assertSessionHasErrors('reason');
        $this->assertNull(DB::table('transfer_offer_line')->where('id', $line->id)->value('decision'));
        $this->expectException(ValidationException::class);
        $svc->sendDecision($id, auth()->id());
    }

    public function test_package_has_exactly_the_selected_six_and_a_missing_item_blocks_closing_without_a_reason(): void
    {
        [$offerId, $officer] = $this->submittedAndDecided();
        $this->actingAs($officer);
        AclService::forgetUser();
        $this->post(route('transfer.package', $offerId))->assertSessionHasNoErrors();
        $this->post(route('transfer.transmit', $offerId))->assertSessionHasNoErrors();

        $offer = DB::table('transfer_offer')->where('id', $offerId)->first();
        $manifest = json_decode(file_get_contents($offer->package_path.'/manifest.json'), true);
        $this->assertCount(6, $manifest['items']);
        $this->assertCount(6, glob($offer->package_path.'/items/*', GLOB_ONLYDIR));
        $this->assertEqualsCanonicalizing(['QA-1855/1', 'QA-1855/2', 'QA-1855/3', 'QA-1855/4', 'QA-1855/5', 'QA-1855/6'], array_column($manifest['items'], 'reference'));
        $this->assertSame(hash_file('sha256', $offer->package_path.'/manifest.json'), $offer->package_sha256);

        // One item does not arrive.
        exec('rm -rf '.escapeshellarg($offer->package_path.'/items/QA-1855_4'));
        $this->signInAsAdmin();
        $this->post(route('transfer.receive', $offerId))->assertSessionHasNoErrors();
        $receipts = app(TransferReceiptService::class);
        $issues = $receipts->issues($offerId);
        $this->assertCount(1, $issues);
        $this->assertSame('missing', $issues[0]->kind);
        $this->assertSame('QA-1855/4', $issues[0]->reference);

        $this->post(route('transfer.close-receipt', $offerId))->assertSessionHasErrors('receipt');
        $this->assertSame('received', DB::table('transfer_offer')->where('id', $offerId)->value('status'));
        $this->post(route('transfer.resolve-issue', [$offerId, $issues[0]->id]), ['resolution' => ''])->assertSessionHasErrors('resolution');
        $this->post(route('transfer.resolve-issue', [$offerId, $issues[0]->id]), ['resolution' => 'Department reports the file lost in 2019; loss certificate on file.'])->assertSessionHasNoErrors();
        $this->post(route('transfer.close-receipt', $offerId))->assertSessionHasNoErrors();
        $this->assertSame('receipt_closed', DB::table('transfer_offer')->where('id', $offerId)->value('status'));
    }

    public function test_a_changed_item_fails_its_checksum_and_an_extra_item_is_unexpected(): void
    {
        [$offerId] = $this->submittedAndDecided();
        $receipts = app(TransferReceiptService::class);
        $receipts->package($offerId, auth()->id());
        $path = DB::table('transfer_offer')->where('id', $offerId)->value('package_path');
        file_put_contents($path.'/items/QA-1855_2/metadata.json', '{"tampered":true}');
        mkdir($path.'/items/QA-1855_99');
        file_put_contents($path.'/items/QA-1855_99/metadata.json', '{}');

        $kinds = collect($receipts->receiveFromPackage($offerId, null, auth()->id()))->pluck('kind', 'reference')->all();
        $this->assertSame(['QA-1855/2' => 'checksum', 'QA-1855_99' => 'unexpected'], $kinds);
    }

    public function test_ingest_makes_one_accession_with_caais_from_the_manifest_and_an_aip(): void
    {
        [$offerId] = $this->submittedAndDecided();
        $receipts = app(TransferReceiptService::class);
        $receipts->package($offerId, auth()->id());
        $receipts->receiveFromPackage($offerId, null, auth()->id());
        $receipts->closeReceipt($offerId, auth()->id());

        $out = app(TransferIngestService::class)->ingest($offerId, (int) auth()->id(), ['zip' => false]);
        $offer = DB::table('transfer_offer')->where('id', $offerId)->first();
        $this->assertSame('ingested', $offer->status);
        $this->assertSame($out['accession_id'], (int) $offer->accession_id);
        $this->assertSame($out['accession_id'], (int) DB::table('accession_offer')->where('id', $offer->accession_offer_id)->value('accession_id'));
        $this->assertSame(1, DB::table('transfer_offer')->where('id', $offerId)->whereNotNull('accession_id')->count());
        $this->assertSame(6, $out['items']);

        // CAAIS 2.2 custodial history and 2.1 source of material, from the manifest.
        $acc = $out['accession_id'];
        $this->assertSame('Created and kept by the QA Department of Works registry.', DB::table('accession_i18n')->where('id', $acc)->value('archival_history'));
        $donor = DB::table('relation')->join('actor_i18n', 'actor_i18n.id', '=', 'relation.object_id')
            ->where('relation.subject_id', $acc)->where('relation.type_id', TermId::RELATION_DONOR)->value('actor_i18n.authorized_form_of_name');
        $this->assertSame('QA Department of Works 1855', $donor);
        $events = DB::table('accession_caais_event')->where('accession_id', $acc)->pluck('note', 'event_type')->all();
        $this->assertArrayHasKey('physical_transfer', $events);
        $this->assertStringContainsString('DA-1855', (string) $events['legal_transfer']);
        $rights = DB::table('relation')->join('rights_i18n', 'rights_i18n.id', '=', 'relation.object_id')->where('relation.subject_id', $acc)->where('relation.type_id', TermId::RELATION_RIGHT)->value('rights_i18n.rights_note');
        $this->assertStringContainsString('Crown copyright.', (string) $rights);
        $this->assertStringContainsString('Closed until 2030', (string) $rights);

        // Descriptions linked to the accession (1 for the transfer + 6 items), with provenance proposals, and an AIP.
        $this->assertSame(7, DB::table('relation')->where('object_id', $acc)->where('type_id', TermId::RELATION_ACCESSION)->count());
        $this->assertSame(6, DB::table('information_object')->where('parent_id', $out['description_id'])->count());
        $this->assertGreaterThan(0, DB::table('ahg_provenance_proposal')->where('information_object_id', $out['description_id'])->count());
        $aip = DB::table('preservation_package')->where('id', $out['aip_id'])->first();
        $this->assertSame('aip', $aip->package_type);
        $this->assertSame('built', $aip->status);
        $this->assertDirectoryExists($aip->source_path);
        $this->assertStringStartsWith($this->tmp.'/aip', $aip->source_path);
    }

    public function test_api_exchange_with_a_key_bound_to_the_body(): void
    {
        $editor = $this->user('dept-system', 102); // a contributor: API read/write, but not archive staff
        $raw = 'qa-1855-'.bin2hex(random_bytes(8));
        $keyId = (int) DB::table('ahg_api_key')->insertGetId(['user_id' => $editor->id, 'name' => 'QA 1855', 'api_key' => hash('sha256', $raw),
            'api_key_prefix' => substr($raw, 0, 8), 'scopes' => json_encode(['read', 'write']), 'is_active' => 1]);
        DB::table('transfer_body')->where('id', $this->bodyId)->update(['api_key_id' => $keyId]);
        $other = (int) DB::table('transfer_body')->insertGetId(['code' => 'QA-OTHER-1855', 'name' => 'QA Other', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $doc = ['format' => 'heratio-transfer-manifest/1', 'body' => 'QA-DEPT-1855', 'destination' => 'QA-NAT-1855', 'reference' => 'EXT-9', 'title' => 'QA API offer',
            'lines' => [['reference' => 'A1', 'title' => 'First', 'dates' => '2001'], ['reference' => 'A2', 'title' => 'Second']]];
        $res = $this->postJson('/api/v2/transfer/offers', $doc, ['X-API-Key' => $raw])->assertCreated();
        $ref = $res->json('data.reference');
        $this->assertSame('api', DB::table('transfer_offer')->where('reference', $ref)->value('channel'));
        $this->assertNull($res->json('data.lines.0.decision'));

        $this->getJson('/api/v2/transfer/offers/'.$ref, ['X-API-Key' => $raw])->assertOk()->assertJsonPath('data.lines.1.reference', 'A2');
        $this->postJson('/api/v2/transfer/offers', ['body' => 'QA-OTHER-1855'] + $doc, ['X-API-Key' => $raw])->assertStatus(403);
        $this->assertSame(0, DB::table('transfer_offer')->where('body_id', $other)->count());
    }

    public function test_a_jurisdiction_packager_plugs_in_narssa_builds_only_the_selected_lines(): void
    {
        if (! class_exists(\AhgNarssa\Services\NarssaTransferPackager::class)) {
            $this->markTestSkipped('ahg-narssa not installed');
        }
        config(['heratio.uploads_path' => $this->tmp.'/uploads']);
        DB::table('transfer_destination')->where('code', 'QA-NAT-1855')->update(['packager' => 'narssa']);
        [$offerId] = $this->submittedAndDecided();
        $receipts = app(TransferReceiptService::class);
        $receipts->package($offerId, auth()->id());

        $path = DB::table('transfer_offer')->where('id', $offerId)->value('package_path');
        $this->assertStringEndsWith('.tar.gz', $path);
        $this->assertSame(6, DB::table('transfer_offer_line')->where('offer_id', $offerId)->whereNotNull('package_sha256')->count());
        $this->assertSame([], $receipts->receiveFromPackage($offerId, null, auth()->id()));
    }

    public function test_an_officer_of_another_body_cannot_open_the_offer(): void
    {
        [$offerId] = $this->submittedAndDecided();
        $other = (int) DB::table('transfer_body')->insertGetId(['code' => 'QA-OTHER2-1855', 'name' => 'QA Other 2', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($this->officer($other));
        $this->get(route('transfer.show', $offerId))->assertForbidden();
        $this->post(route('transfer.send-decision', $offerId))->assertForbidden();
    }
}
