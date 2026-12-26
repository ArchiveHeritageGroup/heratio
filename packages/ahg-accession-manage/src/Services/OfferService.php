<?php

/**
 * heratio#1849 - offers and non-acquisition decisions as records.
 *
 * An offer exists before any accession: who offered what, when, its extent and
 * dates. Every offer gets an outcome (accepted, accepted in part, declined,
 * referred, withdrawn). Declined and referred outcomes need a reason and a
 * decision-maker; saving without them is refused. Accepting makes the
 * accession and keeps the link. Appraisal-out decisions inside an accepted
 * accession are kept the same way (kind = appraisal_out). Each decision gets
 * a disposal class, so the record itself follows the disposal authority.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgAccessionManage\Services;

use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OfferService
{
    public const TABLE = 'accession_offer';

    public const NEEDS_REASON = ['declined', 'referred', 'accepted_part'];

    public const OUTCOME_FALLBACK = ['accepted' => 'Accepted', 'accepted_part' => 'Accepted in part', 'declined' => 'Declined', 'referred' => 'Referred to another repository', 'withdrawn' => 'Withdrawn by the donor'];

    public function __construct(private string $culture = 'en') {}

    public function outcomes(): array
    {
        return DropdownOptions::resolve('accession_offer_outcome', self::OUTCOME_FALLBACK);
    }

    public function reasons(): array
    {
        return DropdownOptions::resolve('accession_offer_reason', ['other' => 'Other (see note)']);
    }

    public function disposalClasses(): array
    {
        return DB::table('rm_disposal_class')->where('is_active', 1)->orderBy('class_ref')
            ->get(['id', 'class_ref', 'title'])
            ->mapWithKeys(fn ($c) => [$c->id => trim($c->class_ref.' '.$c->title)])->all();
    }

    public function defaultDisposalClassId(): ?int
    {
        $v = DB::table('ahg_settings')->where('setting_key', 'accession_offer_disposal_class_id')->value('setting_value');

        return $v ? (int) $v : null;
    }

    public function templates(): array
    {
        return DB::table('accession_appraisal_template')->orderBy('name')->get(['id', 'name', 'criteria'])
            ->map(fn ($t) => (object) ['id' => $t->id, 'name' => $t->name, 'criteria' => json_decode((string) $t->criteria, true) ?: []])->all();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE.' as o')
            ->leftJoin('actor_i18n as d', fn ($j) => $j->on('d.id', '=', 'o.donor_id')->where('d.culture', $this->culture))
            ->leftJoin('accession as a', 'a.id', '=', 'o.accession_id')
            ->leftJoin('slug as asl', 'asl.object_id', '=', 'o.accession_id')
            ->leftJoin('user as u', 'u.id', '=', 'o.decided_by')
            ->leftJoin('rm_disposal_class as dc', 'dc.id', '=', 'o.disposal_class_id')
            ->where('o.id', $id)
            ->select('o.*', 'd.authorized_form_of_name as donor_name', 'a.identifier as accession_identifier', 'asl.slug as accession_slug',
                'u.username as decided_by_name', DB::raw("TRIM(CONCAT(COALESCE(dc.class_ref,''),' ',COALESCE(dc.title,''))) as disposal_class_label"))
            ->first();
    }

    /** Offers and appraisal-out decisions, filtered by donor name, date range, outcome and kind. */
    public function search(array $f, int $perPage = 30)
    {
        $q = DB::table(self::TABLE.' as o')
            ->leftJoin('actor_i18n as d', fn ($j) => $j->on('d.id', '=', 'o.donor_id')->where('d.culture', $this->culture))
            ->leftJoin('accession as a', 'a.id', '=', 'o.accession_id')
            ->select('o.*', 'd.authorized_form_of_name as donor_name', 'a.identifier as accession_identifier');
        if (! empty($f['donor'])) {
            $like = '%'.$f['donor'].'%';
            $q->where(fn ($w) => $w->where('d.authorized_form_of_name', 'like', $like)->orWhere('o.offered_by', 'like', $like));
        }
        if (! empty($f['from'])) {
            $q->where('o.date_offered', '>=', $f['from']);
        }
        if (! empty($f['to'])) {
            $q->where('o.date_offered', '<=', $f['to']);
        }
        if (! empty($f['outcome'])) {
            $f['outcome'] === 'open' ? $q->whereNull('o.outcome') : $q->where('o.outcome', $f['outcome']);
        }
        if (! empty($f['kind'])) {
            $q->where('o.kind', $f['kind']);
        }

        return $q->orderByDesc('o.date_offered')->orderByDesc('o.id')->paginate($perPage)->withQueryString();
    }

    public function nextReference(string $kind = 'offer'): string
    {
        $prefix = ($kind === 'appraisal_out' ? 'APO-' : 'OFF-').date('Y').'-';
        $last = DB::table(self::TABLE)->where('reference', 'like', $prefix.'%')->orderByDesc('reference')->value('reference');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    public function create(array $data, ?int $userId): int
    {
        $kind = ($data['kind'] ?? 'offer') === 'appraisal_out' ? 'appraisal_out' : 'offer';
        $row = [
            'reference' => $this->nextReference($kind),
            'kind' => $kind,
            'donor_id' => $data['donor_id'] ?? null,
            'offered_by' => $data['offered_by'] ?? null,
            'description' => $data['description'],
            'extent' => $data['extent'] ?? null,
            'material_dates' => $data['material_dates'] ?? null,
            'date_offered' => $data['date_offered'] ?? now()->toDateString(),
            'accession_id' => $kind === 'appraisal_out' ? ($data['accession_id'] ?? null) : null,
            'disposal_class_id' => $data['disposal_class_id'] ?? $this->defaultDisposalClassId(),
            'created_by' => $userId,
            'created_at' => now(), 'updated_at' => now(),
        ];
        $id = (int) DB::table(self::TABLE)->insertGetId($row);
        if (! empty($data['outcome'])) {
            $this->decide($id, $data, $userId);
        }

        return $id;
    }

    /**
     * Record the outcome. Declined, referred and accepted-in-part need a
     * reason and a decision-maker; referred also needs the repository.
     */
    public function decide(int $id, array $data, ?int $userId): object
    {
        $offer = DB::table(self::TABLE)->where('id', $id)->first();
        if (! $offer) {
            throw new \InvalidArgumentException('No such offer.');
        }
        $outcome = (string) ($data['outcome'] ?? '');
        $errors = [];
        if (! array_key_exists($outcome, $this->outcomes())) {
            $errors['outcome'] = __('Choose an outcome.');
        }
        $decidedBy = $data['decided_by'] ?? $userId;
        if (in_array($outcome, self::NEEDS_REASON, true)) {
            if (empty($data['reason']) || ! array_key_exists($data['reason'], $this->reasons())) {
                $errors['reason'] = __('A reason is required for this outcome.');
            }
            if (empty($decidedBy)) {
                $errors['decided_by'] = __('The decision-maker is required for this outcome.');
            }
        }
        if ($outcome === 'referred' && trim((string) ($data['referred_to'] ?? '')) === '') {
            $errors['referred_to'] = __('Name the repository the offer was referred to.');
        }
        if ($offer->kind === 'appraisal_out' && in_array($outcome, ['accepted', 'withdrawn'], true)) {
            $errors['outcome'] = __('An appraisal-out decision records material not kept: use Declined, Referred or Accepted in part.');
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $decidedAt = now();
        $classId = $data['disposal_class_id'] ?? $offer->disposal_class_id ?? $this->defaultDisposalClassId();
        DB::table(self::TABLE)->where('id', $id)->update([
            'outcome' => $outcome,
            'reason' => $data['reason'] ?? null,
            'reason_note' => $data['reason_note'] ?? null,
            'referred_to' => $outcome === 'referred' ? $data['referred_to'] : null,
            'decided_by' => $decidedBy,
            'decided_at' => $decidedAt,
            'criteria' => $this->criteriaJson($data['criteria'] ?? null),
            'disposal_class_id' => $classId,
            'disposal_due' => $this->disposalDue($classId ? (int) $classId : null, $decidedAt),
            'updated_at' => now(),
        ]);

        // heratio#1855: a transfer offer makes its accession at ingest, not at selection.
        if ($offer->kind === 'offer' && in_array($outcome, ['accepted', 'accepted_part'], true) && ! $offer->accession_id && ($data['make_accession'] ?? true)) {
            $this->makeAccession($id);
        }

        return $this->find($id);
    }

    /** Criteria scored against an appraisal template: [{criterion_name, score, weight, notes}]. */
    private function criteriaJson($criteria): ?string
    {
        if (! is_array($criteria)) {
            return null;
        }
        $out = [];
        foreach ($criteria as $c) {
            if (! is_array($c) || trim((string) ($c['criterion_name'] ?? '')) === '') {
                continue;
            }
            $score = isset($c['score']) && $c['score'] !== '' ? max(1, min(5, (int) $c['score'])) : null;
            $out[] = ['criterion_name' => (string) $c['criterion_name'], 'score' => $score,
                'weight' => isset($c['weight']) ? (float) $c['weight'] : null, 'notes' => $c['notes'] ?? null];
        }

        return $out ? json_encode($out) : null;
    }

    public function disposalDue(?int $classId, Carbon $from): ?string
    {
        if (! $classId) {
            return null;
        }
        $c = DB::table('rm_disposal_class')->where('id', $classId)->first(['retention_period_years', 'retention_period_months']);
        if (! $c || ($c->retention_period_years === null && $c->retention_period_months === null)) {
            return null;
        }

        return $from->copy()->addYears((int) $c->retention_period_years)->addMonths((int) $c->retention_period_months)->toDateString();
    }

    /** An accepted offer becomes an accession that keeps the link back. */
    public function makeAccession(int $offerId): int
    {
        $o = DB::table(self::TABLE)->where('id', $offerId)->first();
        $svc = new AccessionService($this->culture);
        $accId = $svc->create([
            'identifier' => $svc->nextAccessionNumber(),
            'title' => mb_strimwidth((string) $o->description, 0, 250, '...'),
            'date' => now()->toDateString(),
            'received_extent_units' => $o->extent,
            'source_of_acquisition' => $o->donor_id ? null : $o->offered_by,
            'processing_notes' => __('Created from offer :ref.', ['ref' => $o->reference]),
        ]);
        if ($o->donor_id) {
            $svc->linkDonor($accId, (int) $o->donor_id);
        }
        DB::table(self::TABLE)->where('id', $offerId)->update(['accession_id' => $accId, 'updated_at' => now()]);

        return $accId;
    }

    /** Offers linked to an accession: the offer it came from and appraisal-out decisions. */
    public function forAccession(int $accessionId): array
    {
        return DB::table(self::TABLE)->where('accession_id', $accessionId)->orderBy('id')->get()->all();
    }

    /**
     * Counts by outcome and reason over a period (by date offered).
     *
     * @return array<int,object> rows of outcome, reason, total
     */
    public function report(?string $from, ?string $to): array
    {
        return DB::table(self::TABLE)
            ->when($from, fn ($q) => $q->where('date_offered', '>=', $from))
            ->when($to, fn ($q) => $q->where('date_offered', '<=', $to))
            ->groupBy('kind', 'outcome', 'reason')
            ->orderBy('kind')->orderBy('outcome')->orderBy('reason')
            ->selectRaw('kind, outcome, reason, COUNT(*) as total')
            ->get()->all();
    }

    /** RiC-O: the appraisal as a rico:Activity, recorded even when nothing is acquired. */
    public function toRic(int $id, string $baseUri): array
    {
        $o = $this->find($id);
        if (! $o) {
            return [];
        }
        $outcomes = $this->outcomes();
        $reasons = $this->reasons();
        $act = [
            '@context' => ['rico' => 'https://www.ica.org/standards/RiC/ontology#', 'openricx' => 'https://openric.org/ns/ext/v1#'],
            '@id' => $baseUri.'/accession/offers/'.$o->id,
            '@type' => 'https://www.ica.org/standards/RiC/ontology#Activity',
            'rico:hasActivityType' => ['@type' => 'https://www.ica.org/standards/RiC/ontology#ActivityType', 'rico:name' => $o->kind === 'appraisal_out' ? 'Appraisal (material not kept)' : 'Appraisal of an offer'],
            'rico:identifier' => $o->reference,
            'rico:generalDescription' => $o->description,
        ];
        if ($o->decided_at) {
            $act['rico:date'] = substr((string) $o->decided_at, 0, 10);
        }
        if ($o->outcome) {
            $act['openricx:outcome'] = $outcomes[$o->outcome] ?? $o->outcome;
        }
        if ($o->reason) {
            $act['openricx:reason'] = trim(($reasons[$o->reason] ?? $o->reason).($o->reason_note ? ' - '.$o->reason_note : ''));
        }
        if ($o->decided_by_name) {
            $act['rico:isOrWasPerformedBy'] = ['@type' => 'https://www.ica.org/standards/RiC/ontology#Person', 'rico:name' => $o->decided_by_name];
        }
        if ($o->donor_id) {
            $act['rico:hasOrHadParticipant'] = ['@id' => $baseUri.'/donor/'.$o->donor_id, '@type' => 'https://www.ica.org/standards/RiC/ontology#Agent', 'rico:name' => $o->donor_name];
        }
        if ($o->accession_slug) {
            $act['rico:resultsOrResultedIn'] = ['@id' => $baseUri.'/accession/'.$o->accession_slug, '@type' => 'https://www.ica.org/standards/RiC/ontology#Event', 'rico:identifier' => $o->accession_identifier];
        }

        return $act;
    }
}
