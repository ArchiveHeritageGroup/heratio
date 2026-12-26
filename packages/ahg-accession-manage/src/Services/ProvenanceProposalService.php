<?php

/**
 * heratio#1846 - accession provenance proposed for the description.
 *
 * For every accession linked to a description (relation subject = description,
 * object = accession, type RELATION_ACCESSION) this builds two proposals:
 *   archival_history (ISAD(G) 3.2.3) from the accession's custodial history (CAAIS 2.2)
 *   acquisition      (ISAD(G) 3.2.4) from its sources of material (CAAIS 2.1),
 *                    acquisition method (CAAIS 1.5) and date
 * Nothing is written to the description until the archivist accepts or edits a
 * proposal. A later change to the accession flags the description; it is never
 * overwritten. Sources marked confidential (CAAIS 2.1.6) are left out, since
 * a description is public.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgAccessionManage\Services;

use AhgCore\Constants\TermId;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProvenanceProposalService
{
    public const TABLE = 'ahg_provenance_proposal';

    public const FIELDS = ['archival_history', 'acquisition'];

    public const ACTIONS = ['accepted', 'edited', 'declined'];

    private AccessionService $accessions;

    public function __construct(?string $culture = null)
    {
        $this->accessions = new AccessionService($culture);
    }

    public function installed(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    /** Accession ids linked to a description. */
    public function linkedAccessionIds(int $ioId): array
    {
        return DB::table('relation')
            ->join('accession', 'accession.id', '=', 'relation.object_id')
            ->where('relation.subject_id', $ioId)
            ->where('relation.type_id', TermId::RELATION_ACCESSION)
            ->orderBy('accession.id')
            ->pluck('accession.id')->map(fn ($v) => (int) $v)->all();
    }

    /**
     * The proposed texts for one accession, from its current data.
     *
     * @return array<string,string> field => text (empty fields left out)
     */
    public function proposedTexts(int $accessionId): array
    {
        $a = $this->accessions->getById($accessionId);
        if (! $a) {
            return [];
        }
        $out = [];
        $history = trim((string) $a->archival_history);
        if ($history !== '') {
            $out['archival_history'] = $history;
        }

        $confidential = DB::table('accession_caais_source')->where('accession_id', $accessionId)
            ->whereNotNull('confidentiality')->where('confidentiality', '!=', '')
            ->pluck('actor_id')->map(fn ($v) => (int) $v)->all();
        $names = $this->accessions->getDonors($accessionId)
            ->reject(fn ($d) => in_array((int) $d->id, $confidential, true))
            ->pluck('name')->filter()->values()->all();
        $source = $names ? implode('; ', $names) : trim((string) $a->source_of_acquisition);
        $method = $a->acquisition_type_id ? ($this->accessions->getTermNames([(int) $a->acquisition_type_id])[(int) $a->acquisition_type_id] ?? null) : null;

        $parts = [];
        if ($source !== '') {
            $parts[] = $source;
        }
        if ($method) {
            $parts[] = $method;
        }
        if (! empty($a->date)) {
            $parts[] = (string) $a->date;
        }
        if ($source !== '') {
            $out['acquisition'] = implode(', ', $parts).' (accession '.$a->identifier.').';
        }

        return $out;
    }

    /**
     * Make or refresh the proposals for a description. A pending proposal
     * follows the accession; a decided one is kept as decided.
     */
    public function sync(int $ioId): int
    {
        if (! $this->installed()) {
            return 0;
        }
        $made = 0;
        foreach ($this->linkedAccessionIds($ioId) as $accId) {
            foreach ($this->proposedTexts($accId) as $field => $text) {
                $hash = sha1($text);
                $row = DB::table(self::TABLE)->where(['information_object_id' => $ioId, 'accession_id' => $accId, 'field' => $field])->first();
                if (! $row) {
                    DB::table(self::TABLE)->insert([
                        'information_object_id' => $ioId, 'accession_id' => $accId, 'field' => $field,
                        'proposed_text' => $text, 'source_hash' => $hash, 'status' => 'pending',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $made++;
                } elseif ($row->status === 'pending' && $row->source_hash !== $hash) {
                    DB::table(self::TABLE)->where('id', $row->id)->update(['proposed_text' => $text, 'source_hash' => $hash, 'updated_at' => now()]);
                }
            }
        }

        return $made;
    }

    /**
     * Proposals for a description, each with the accession, and `stale` true
     * when a decided proposal's accession has changed since the decision.
     */
    public function forDescription(int $ioId): array
    {
        if (! $this->installed()) {
            return [];
        }
        $this->sync($ioId);
        $current = [];
        $rows = DB::table(self::TABLE.' as p')
            ->join('accession as a', 'a.id', '=', 'p.accession_id')
            ->leftJoin('slug', 'slug.object_id', '=', 'a.id')
            ->where('p.information_object_id', $ioId)
            ->orderBy('p.accession_id')->orderBy('p.field')
            ->select('p.*', 'a.identifier as accession_identifier', 'slug.slug as accession_slug')
            ->get();
        foreach ($rows as $r) {
            $current[$r->accession_id] ??= $this->proposedTexts((int) $r->accession_id);
            $now = $current[$r->accession_id][$r->field] ?? '';
            $r->current_text = $now;
            $r->stale = $r->status !== 'pending' && sha1($now) !== $r->decided_hash;
        }

        return $rows->all();
    }

    public function pendingCount(int $ioId): int
    {
        return $this->installed() ? DB::table(self::TABLE)->where('information_object_id', $ioId)->where('status', 'pending')->count() : 0;
    }

    public function staleCount(int $ioId): int
    {
        return count(array_filter($this->forDescription($ioId), fn ($r) => $r->stale));
    }

    /**
     * Record the archivist's decision. Accepted writes the proposed text,
     * edited writes the archivist's text, declined writes nothing. Where the
     * field already holds text (another accession, or typed by hand) the new
     * text is added after it rather than replacing it.
     */
    public function decide(int $proposalId, string $action, ?string $text, ?int $userId): object
    {
        if (! in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException('Unknown decision: '.$action);
        }
        $p = DB::table(self::TABLE)->where('id', $proposalId)->first();
        if (! $p) {
            throw new \InvalidArgumentException('No such proposal.');
        }
        $final = match ($action) {
            'accepted' => $p->proposed_text,
            'edited' => trim((string) $text),
            'declined' => null,
        };
        if ($action === 'edited' && $final === '') {
            throw new \InvalidArgumentException('An edited proposal needs text.');
        }

        DB::transaction(function () use ($p, $action, $final, $userId) {
            if ($final !== null) {
                $culture = DB::table('information_object')->where('id', $p->information_object_id)->value('source_culture') ?: app()->getLocale();
                $existing = (string) DB::table('information_object_i18n')
                    ->where('id', $p->information_object_id)->where('culture', $culture)->value($p->field);
                $value = trim($existing) === '' ? $final : (str_contains($existing, $final) ? $existing : rtrim($existing)."\n\n".$final);
                DB::table('information_object_i18n')->updateOrInsert(
                    ['id' => $p->information_object_id, 'culture' => $culture],
                    [$p->field => $value]
                );
                DB::table('object')->where('id', $p->information_object_id)->update(['updated_at' => now()]);
            }
            DB::table(self::TABLE)->where('id', $p->id)->update([
                'status' => $action, 'final_text' => $final, 'decided_hash' => $p->source_hash,
                'decided_by' => $userId, 'decided_at' => now(), 'updated_at' => now(),
            ]);
        });

        return DB::table(self::TABLE)->where('id', $proposalId)->first();
    }

    /** Mark a changed accession as seen: the description keeps its text. */
    public function acknowledge(int $proposalId, ?int $userId): void
    {
        $p = DB::table(self::TABLE)->where('id', $proposalId)->first();
        if (! $p) {
            return;
        }
        $now = $this->proposedTexts((int) $p->accession_id)[$p->field] ?? '';
        DB::table(self::TABLE)->where('id', $proposalId)->update([
            'decided_hash' => sha1($now), 'decided_by' => $userId, 'decided_at' => now(), 'updated_at' => now(),
        ]);
    }
}
