<?php

/**
 * heratio#1855 - ingest of the received items.
 *
 * The items received (taken on, and not recorded missing on receipt) become
 * ONE accession linked to the offer and to its heratio#1849 appraisal record.
 * The CAAIS profile is filled from the manifest: source of material (the
 * transferring body as donor, 2.1), custodial history (2.2), rights (4.2),
 * the physical and legal transfer events with the disposal authority (5.1)
 * and the creation entry (7.2). A description is created for the transfer
 * with one child per item, each linked to the accession, so the heratio#1846
 * provenance proposals are made for them; then an AIP is built from that
 * description through the preservation service.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use AhgAccessionManage\Services\AccessionService;
use AhgAccessionManage\Services\CaaisProfileService;
use AhgAccessionManage\Services\ProvenanceProposalService;
use AhgCore\Constants\TermId;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferIngestService
{
    public function __construct(private TransferOfferService $offers) {}

    /**
     * @param  array  $opts  bag_root (AIP location), zip (default true)
     * @return array{accession_id:int, description_id:int, aip_id:?int, items:int}
     */
    public function ingest(int $offerId, ?int $userId, array $opts = []): array
    {
        $offer = $this->offers->find($offerId);
        if (! $offer || $offer->status !== 'receipt_closed') {
            throw ValidationException::withMessages(['offer' => __('Close the receipt before ingesting.')]);
        }
        $missing = DB::table('transfer_receipt_issue')->where('offer_id', $offerId)->where('kind', 'missing')->pluck('line_id')->all();
        $lines = array_values(array_filter($this->offers->lines($offerId, 'take'), fn ($l) => ! in_array($l->id, $missing)));
        if (! $lines) {
            throw ValidationException::withMessages(['offer' => __('No selected item was received, so there is nothing to ingest.')]);
        }

        return DB::transaction(function () use ($offer, $lines, $userId, $opts) {
            $culture = app()->getLocale();
            $accessions = new AccessionService($culture);
            $accId = $this->createAccession($accessions, $offer, $lines);
            $accessions->linkDonor($accId, $this->bodyDonor($offer));
            $this->fillCaais($accId, $offer);
            $this->addRights($accId, $offer, $lines);
            if ($offer->accession_offer_id) {
                DB::table('accession_offer')->where('id', $offer->accession_offer_id)->update(['accession_id' => $accId, 'updated_at' => now()]);
            }

            $parentId = $this->describe($accId, $offer, $lines);
            $aipId = $this->buildAip($parentId, $offer, $userId, $opts);

            DB::table('transfer_offer')->where('id', $offer->id)->update([
                'status' => 'ingested', 'accession_id' => $accId, 'description_id' => $parentId, 'aip_package_id' => $aipId,
                'ingested_by' => $userId, 'ingested_at' => now(), 'updated_at' => now(),
            ]);

            return ['accession_id' => $accId, 'description_id' => $parentId, 'aip_id' => $aipId, 'items' => count($lines)];
        });
    }

    private function createAccession(AccessionService $svc, object $offer, array $lines): int
    {
        $list = implode("\n", array_map(fn ($l) => $l->reference.' - '.$l->title, $lines));
        $extents = implode('; ', array_filter(array_map(fn ($l) => $l->extent ? $l->reference.': '.$l->extent : null, $lines)));
        $total = DB::table('transfer_offer_line')->where('offer_id', $offer->id)->count();

        return $svc->create([
            'identifier' => $svc->nextAccessionNumber(),
            'title' => mb_strimwidth((string) $offer->title, 0, 250, '...'),
            'date' => now()->toDateString(),
            'archival_history' => $offer->custodial_history
                ?: __('Created and kept by :body until transferred to :dest under transfer offer :ref.', ['body' => $offer->body_name, 'dest' => $offer->destination_name ?: __('the archive'), 'ref' => $offer->reference]),
            'scope_and_content' => trim(($offer->description ? $offer->description."\n\n" : '').$list),
            'received_extent_units' => $extents ?: null,
            'source_of_acquisition' => $offer->body_name,
            'appraisal' => __('Selected item by item from a manifest of :total lines; :n taken on.', ['total' => $total, 'n' => count($lines)]),
            'processing_notes' => __('Created from transfer offer :ref.', ['ref' => $offer->reference]),
        ]);
    }

    /** CAAIS 2.1: the transferring body as the source of material, made a donor once. */
    private function bodyDonor(object $offer): int
    {
        if ($offer->body_actor_id && DB::table('donor')->where('id', $offer->body_actor_id)->exists()) {
            return (int) $offer->body_actor_id;
        }
        $id = (new \AhgDonorManage\Services\DonorService(app()->getLocale()))->create(['authorized_form_of_name' => $offer->body_name]);
        DB::table('transfer_body')->where('id', $offer->body_id)->update(['actor_id' => $id, 'updated_at' => now()]);

        return $id;
    }

    private function fillCaais(int $accId, object $offer): void
    {
        $caais = new CaaisProfileService(app()->getLocale());
        if (! $caais->installed()) {
            return;
        }
        $authority = $offer->disposal_authority ?: implode(', ', array_unique(array_filter(
            DB::table('transfer_offer_line')->where('offer_id', $offer->id)->where('decision', 'take')->pluck('disposal_authority')->all())));
        $caais->save($accId, [
            '_profile' => 1,
            'repository_id' => $offer->repository_id,
            'rules_or_conventions' => 'CAAIS 1.0',
            'events' => [
                ['event_type' => CaaisProfileService::EVENT_PHYSICAL, 'event_date' => substr((string) $offer->received_at, 0, 10) ?: now()->toDateString(),
                    'agent' => $offer->body_name, 'note' => __('Transfer :ref, package SHA-256 :sha', ['ref' => $offer->reference, 'sha' => $offer->package_sha256])],
                ['event_type' => CaaisProfileService::EVENT_LEGAL, 'event_date' => now()->toDateString(),
                    'agent' => $offer->destination_name ?: $offer->body_name,
                    'note' => $authority ? __('Disposal authority: :a', ['a' => $authority]) : null],
            ],
        ]);
        $caais->recordRevision($accId, 'created', __('Created from transfer offer :ref.', ['ref' => $offer->reference]));
    }

    /** CAAIS 4.2: the rights statement and access restrictions from the manifest, as a rights record. */
    private function addRights(int $accId, object $offer, array $lines): void
    {
        $restrictions = array_filter(array_map(fn ($l) => $l->access_restrictions ? $l->reference.': '.$l->access_restrictions : null, $lines));
        $note = trim(($offer->rights_statement ?? '')."\n".implode("\n", $restrictions));
        if ($note === '') {
            return;
        }
        $culture = app()->getLocale();
        $rid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRights', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('rights')->insert(['id' => $rid, 'source_culture' => $culture]);
        DB::table('rights_i18n')->insert(['id' => $rid, 'culture' => $culture, 'rights_note' => $note]);
        $this->relate($accId, $rid, TermId::RELATION_RIGHT);
    }

    /** One description for the transfer and one child per item, all linked to the accession. */
    private function describe(int $accId, object $offer, array $lines): int
    {
        $io = \AhgInformationObjectManage\Services\InformationObjectService::class;
        $parentId = $io::create(['title' => $offer->title, 'identifier' => $offer->reference,
            'scope_and_content' => $offer->description, 'repository_id' => $offer->repository_id]);
        $this->relate($parentId, $accId, TermId::RELATION_ACCESSION);
        $proposals = new ProvenanceProposalService(app()->getLocale());
        foreach ($lines as $l) {
            $child = $io::create(['parent_id' => $parentId, 'title' => $l->title, 'identifier' => $l->reference,
                'extent_and_medium' => $l->extent, 'repository_id' => $offer->repository_id]);
            $this->relate($child, $accId, TermId::RELATION_ACCESSION);
            DB::table('transfer_offer_line')->where('id', $l->id)->update(['description_id' => $child, 'updated_at' => now()]);
            if ($proposals->installed()) {
                $proposals->sync($child);
            }
        }
        if ($proposals->installed()) {
            $proposals->sync($parentId);
        }

        return $parentId;
    }

    private function buildAip(int $ioId, object $offer, ?int $userId, array $opts): ?int
    {
        if (! class_exists(\AhgPreservation\Services\OaisLifecycleService::class)) {
            return null;
        }
        $bag = array_filter([
            'description' => __('Transfer offer :ref from :body', ['ref' => $offer->reference, 'body' => $offer->body_name]),
            'source_organization' => $offer->body_name,
            'submission_agreement' => $offer->reference,
            'include_descendants' => true,
            'zip' => $opts['zip'] ?? true,
            'bag_root' => $opts['bag_root'] ?? config('heratio.transfer_aip_root'),
            'name' => 'aip-'.strtolower($offer->reference).'-'.now()->format('Ymd-His'),
        ], fn ($v) => $v !== null);

        return (int) app(\AhgPreservation\Services\OaisLifecycleService::class)->createAipFromIO($ioId, $bag, $userId ? (string) $userId : null)['aip_id'];
    }

    private function relate(int $subject, int $object, int $type): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('relation')->insert(['id' => $id, 'subject_id' => $subject, 'object_id' => $object, 'type_id' => $type, 'source_culture' => app()->getLocale()]);
    }
}
