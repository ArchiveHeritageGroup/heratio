<?php

namespace Tests\Feature;

use AhgAccessionManage\Services\ProvenanceProposalService;
use AhgCore\Constants\TermId;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1846: a description made from an accession is offered the
 * accession's custodial history (3.2.3) and source (3.2.4); nothing is
 * written until the archivist decides, and a later accession change flags
 * the description without touching it.
 */
class AccessionProvenance1846Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function obj(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
    }

    private function relate(int $subject, int $object, int $type): void
    {
        DB::table('relation')->insert(['id' => $this->obj('QubitRelation'), 'subject_id' => $subject, 'object_id' => $object, 'type_id' => $type, 'source_culture' => 'en']);
    }

    /** An acquisition-method term of its own (taxonomy 63): a fresh install may not carry the seeded ones. */
    private function giftTerm(): int
    {
        if (! DB::table('taxonomy')->where('id', 63)->exists()) {
            DB::table('object')->insertOrIgnore(['id' => 63, 'class_name' => 'QubitTaxonomy', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
            DB::table('taxonomy')->insert(['id' => 63, 'source_culture' => 'en']);
        }
        $id = $this->obj('QubitTerm');
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => 63, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => 'QA Gift 1846']);

        return $id;
    }

    private function accession(string $identifier, ?string $history, array $donors = [], array $confidential = []): array
    {
        $id = $this->obj('QubitAccession');
        DB::table('accession')->insert(['id' => $id, 'identifier' => $identifier, 'date' => '2026-03-01', 'acquisition_type_id' => $this->giftTerm(), 'source_culture' => 'en', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('accession_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA papers '.$identifier, 'archival_history' => $history]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-acc-'.$id]);
        foreach ($donors as $name) {
            $d = $this->obj('QubitDonor');
            DB::table('actor')->insert(['id' => $d, 'parent_id' => 3, 'source_culture' => 'en']);
            DB::table('actor_i18n')->insert(['id' => $d, 'culture' => 'en', 'authorized_form_of_name' => $name]);
            DB::table('donor')->insert(['id' => $d]);
            DB::table('slug')->insert(['object_id' => $d, 'slug' => 'qa-donor-'.$d]);
            $this->relate($id, $d, TermId::RELATION_DONOR);
            if (in_array($name, $confidential, true)) {
                DB::table('accession_caais_source')->insert(['accession_id' => $id, 'actor_id' => $d, 'confidentiality' => 'confidential']);
            }
        }

        return [$id, 'qa-acc-'.$id];
    }

    private function proposals(int $ioId): array
    {
        return collect((new ProvenanceProposalService('en'))->forDescription($ioId))->keyBy(fn ($p) => $p->accession_id.':'.$p->field)->all();
    }

    private function field(int $ioId, string $f): ?string
    {
        return DB::table('information_object_i18n')->where('id', $ioId)->where('culture', 'en')->value($f);
    }

    public function test_creating_a_description_from_an_accession_proposes_but_writes_nothing(): void
    {
        $this->signInAsAdmin();
        [$acc, $slug] = $this->accession('QA-1846-A', 'Kept by the family until 2020.', ['QA Donor One']);

        $res = $this->post(route('accession.create-io', $slug));
        $ioId = (int) DB::table('relation')->where('object_id', $acc)->where('type_id', TermId::RELATION_ACCESSION)->value('subject_id');
        $ioSlug = DB::table('slug')->where('object_id', $ioId)->value('slug');
        $res->assertRedirect(route('provenance-proposals.index', $ioSlug));

        $p = $this->proposals($ioId);
        $this->assertSame('Kept by the family until 2020.', $p[$acc.':archival_history']->proposed_text);
        $this->assertStringContainsString('QA Donor One', $p[$acc.':acquisition']->proposed_text);
        $this->assertStringContainsString('Gift', $p[$acc.':acquisition']->proposed_text);
        $this->assertSame('pending', $p[$acc.':archival_history']->status);
        $this->assertEmpty($this->field($ioId, 'archival_history'));
        $this->assertEmpty($this->field($ioId, 'acquisition'));

        $this->get(route('provenance-proposals.index', $ioSlug))->assertOk()
            ->assertSee('Kept by the family until 2020.')->assertSee('Accept with edits');
        $this->get(url('/'.$ioSlug))->assertOk()->assertSee('2 proposals waiting for review');
    }

    public function test_accept_edit_and_decline_are_kept_with_reviewer_and_time(): void
    {
        $user = $this->signInAsAdmin();
        [$acc] = $this->accession('QA-1846-B', 'Held by the parish.', ['QA Donor Two']);
        [$acc2] = $this->accession('QA-1846-C', 'Bought at auction in 1990.', ['QA Dealer']);
        $io = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => 'QA two-accession record']);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'qa-io-'.$io]);
        $this->relate($io, $acc, TermId::RELATION_ACCESSION);
        $this->relate($io, $acc2, TermId::RELATION_ACCESSION);

        $p = $this->proposals($io);
        $this->assertCount(4, $p, 'both accessions are offered');

        $post = fn ($id, $action, $text = null) => $this->post(route('provenance-proposals.decide', 'qa-io-'.$io), array_filter(['proposal_id' => $id, 'action' => $action, 'text' => $text]));
        $post($p[$acc.':archival_history']->id, 'accepted')->assertRedirect();
        $post($p[$acc2.':archival_history']->id, 'edited', 'Bought at auction (Cape Town) in 1990.')->assertRedirect();
        $post($p[$acc.':acquisition']->id, 'declined')->assertRedirect();
        $post($p[$acc2.':acquisition']->id, 'edited')->assertSessionHasErrors('text');

        $this->assertSame("Held by the parish.\n\nBought at auction (Cape Town) in 1990.", $this->field($io, 'archival_history'));
        $this->assertEmpty($this->field($io, 'acquisition'), 'declining leaves the field empty');
        $row = DB::table(ProvenanceProposalService::TABLE)->find($p[$acc.':acquisition']->id);
        $this->assertSame('declined', $row->status);
        $this->assertSame((int) $user->id, (int) $row->decided_by);
        $this->assertNotNull($row->decided_at);
    }

    public function test_a_changed_accession_flags_but_does_not_change_the_description(): void
    {
        $this->signInAsAdmin();
        [$acc] = $this->accession('QA-1846-D', 'First version.', ['QA Donor Three']);
        $io = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => 'QA stale']);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'qa-io-'.$io]);
        $this->relate($io, $acc, TermId::RELATION_ACCESSION);
        $svc = new ProvenanceProposalService('en');
        $svc->decide($this->proposals($io)[$acc.':archival_history']->id, 'accepted', null, null);

        DB::table('accession_i18n')->where('id', $acc)->update(['archival_history' => 'Second version.']);

        $p = $this->proposals($io)[$acc.':archival_history'];
        $this->assertTrue($p->stale);
        $this->assertSame('First version.', $this->field($io, 'archival_history'));
        $this->get(url('/qa-io-'.$io))->assertOk()->assertSee('An accession changed after its provenance was confirmed');

        $svc->acknowledge($p->id, null);
        $this->assertFalse($this->proposals($io)[$acc.':archival_history']->stale);
    }

    public function test_confidential_sources_are_left_out_and_ric_carries_the_accession(): void
    {
        [$acc] = $this->accession('QA-1846-E', null, ['QA Open Donor', 'QA Secret Donor'], ['QA Secret Donor']);
        $io = $this->obj('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => 'QA ric', 'archival_history' => 'Custody history.']);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => 'qa-io-'.$io]);
        $this->relate($io, $acc, TermId::RELATION_ACCESSION);

        $p = $this->proposals($io);
        $this->assertArrayNotHasKey($acc.':archival_history', $p, 'no custodial history, no proposal');
        $this->assertStringContainsString('QA Open Donor', $p[$acc.':acquisition']->proposed_text);
        $this->assertStringNotContainsString('QA Secret Donor', $p[$acc.':acquisition']->proposed_text);

        $ric = app(\AhgRic\Services\RicSerializationService::class)->serializeRecord($io);
        $this->assertSame('Custody history.', $ric['rico:history']);
        $event = $ric['rico:isOrWasAffectedBy'][0];
        $this->assertSame('QA-1846-E', $event['rico:identifier']);
        $names = array_column($event['rico:hasOrHadParticipant'], 'rico:name');
        $this->assertContains('QA Open Donor', $names);
        $this->assertNotContains('QA Secret Donor', $names);
    }
}
