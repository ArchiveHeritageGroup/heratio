<?php

/**
 * heratio#1862 - a reviewer's decision on a reparative match.
 *
 *   accept / edit  the revised text is written to the record. Descriptions and
 *                  authority records get a new version through
 *                  ahg-version-control (a baseline version is captured first
 *                  when the record has none), so the earlier text stays in the
 *                  record's history; every kind also keeps the full earlier
 *                  text in reparative_decision.
 *   keep           the wording stays; a reason is required (for example a
 *                  quoted historical title).
 *   defer          set aside for later.
 *
 * Each decision records the reviewer, the reason, the original and revised
 * text and the rule used (pack code, pack version, rule), and is written to the
 * audit trail. A revision is refused when the field changed since the scan.
 * Nothing is rewritten without a person deciding.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Services;

use AhgVersionControl\Services\SnapshotBuilder;
use AhgVersionControl\Services\VersionWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    public const OUTCOMES = ['accept' => 'accepted', 'edit' => 'edited', 'keep' => 'kept', 'defer' => 'deferred'];

    public function __construct(private ScanService $scan)
    {
    }

    /** Severities blurred on screen: those marked "blur" in the Dropdown Manager. */
    public static function blurSeverities(): array
    {
        $codes = DB::table('ahg_dropdown')->where('taxonomy', 'reparative_severity')->where('is_active', 1)->get(['code', 'metadata'])
            ->filter(fn ($r) => (json_decode((string) $r->metadata, true)['blur'] ?? false) === true)->pluck('code')->all();

        return $codes ?: ['high'];
    }

    public function match(int $id): object
    {
        return DB::table('reparative_match as m')
            ->join('reparative_rule as r', 'r.id', '=', 'm.rule_id')
            ->join('reparative_pack as p', 'p.id', '=', 'm.pack_id')
            ->where('m.id', $id)
            ->select('m.*', 'r.term', 'r.explanation', 'r.alternatives', 'r.citation', 'p.code as pack_code', 'p.name as pack_name')
            ->first() ?? abort(404);
    }

    /** The field text with the matched words replaced by the first alternative. */
    public function proposal(object $m, ?string $text): ?string
    {
        $alts = json_decode((string) $m->alternatives, true) ?: [];
        $alt = collect($alts)->first(fn ($a) => ! str_starts_with((string) $a, '('));
        if ($text === null || $alt === null || substr($text, $m->start_offset, $m->end_offset - $m->start_offset) !== $m->matched_text) {
            return $text;
        }
        if (preg_match('/^\p{Lu}/u', $m->matched_text)) {
            $alt = mb_strtoupper(mb_substr($alt, 0, 1)).mb_substr($alt, 1);
        }

        return substr($text, 0, $m->start_offset).$alt.substr($text, $m->end_offset);
    }

    /**
     * @return object the reparative_decision row
     *
     * @throws ValidationException
     */
    public function decide(int $matchId, string $outcome, ?string $revised, ?string $reason, int $reviewerId, bool $aiAssisted = false): object
    {
        $m = $this->match($matchId);
        $reason = trim((string) $reason) ?: null;
        if (! isset(self::OUTCOMES[$outcome])) {
            throw ValidationException::withMessages(['outcome' => __('Choose accept, edit, keep as is or defer.')]);
        }
        if ($m->status !== 'open' && $m->status !== 'deferred') {
            throw ValidationException::withMessages(['outcome' => __('This match has been decided already.')]);
        }
        if ($outcome === 'keep' && $reason === null) {
            throw ValidationException::withMessages(['reason' => __('Give a reason for keeping the wording as it is, for example that it is a quoted historical title.')]);
        }
        $current = FieldCatalogue::read($m->entity_type, (int) $m->entity_id, $m->culture, $m->field_name);
        $revising = in_array($outcome, ['accept', 'edit'], true);
        if ($revising) {
            $revised = trim((string) $revised);
            if ($revised === '' || $revised === $current) {
                throw ValidationException::withMessages(['revised_text' => __('Enter the revised text. It must differ from the current text.')]);
            }
            if ($current === null || hash('sha256', $current) !== $m->text_hash) {
                throw ValidationException::withMessages(['revised_text' => __('The text has changed since it was scanned. Scan the record again before revising it.')]);
            }
        }

        $decisionId = DB::transaction(function () use ($m, $outcome, $revised, $reason, $reviewerId, $aiAssisted, $current, $revising) {
            [$before, $after] = $revising ? $this->revise($m, (string) $revised, $reviewerId) : [null, null];
            $id = (int) DB::table('reparative_decision')->insertGetId([
                'match_id' => $m->id, 'entity_type' => $m->entity_type, 'entity_id' => $m->entity_id, 'culture' => $m->culture,
                'field_name' => $m->field_name, 'collection_id' => $m->collection_id, 'outcome' => $outcome, 'reason' => $reason,
                'original_text' => $current, 'revised_text' => $revising ? $revised : null,
                'pack_id' => $m->pack_id, 'pack_code' => $m->pack_code, 'pack_version' => $m->pack_version,
                'rule_id' => $m->rule_id, 'rule_key' => $m->rule_key, 'matched_text' => $m->matched_text,
                'reviewer_id' => $reviewerId, 'version_number' => $after, 'previous_version_number' => $before,
                'ai_assisted' => $aiAssisted ? 1 : 0, 'decided_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('reparative_match')->where('id', $m->id)->update(['status' => self::OUTCOMES[$outcome], 'decision_id' => $id, 'updated_at' => now()]);
            app(\AhgAuditTrail\Services\AuditLogger::class)->logAction('reparative_'.$outcome, $m->entity_type, (int) $m->entity_id, [
                'decision_id' => $id, 'field' => $m->field_name, 'culture' => $m->culture, 'reason' => $reason,
                'rule' => $m->pack_code.'@'.$m->pack_version.'#'.$m->rule_key, 'version' => $after,
            ]);

            return $id;
        });
        if ($revising) {
            // Offsets of the record's other open matches moved; scan it again.
            $this->scan->scanEntity($m->entity_type, (int) $m->entity_id, $m->scan_id ? (int) $m->scan_id : null);
        }

        return DB::table('reparative_decision')->where('id', $decisionId)->first();
    }

    /**
     * Write the revision; for versioned kinds capture the version before (a
     * baseline if there is none) and after.
     *
     * @return array{0:?int,1:?int} version before, version after
     */
    private function revise(object $m, string $revised, int $reviewerId): array
    {
        $entity = FieldCatalogue::VERSIONED[$m->entity_type] ?? null;
        $writer = $entity && class_exists(VersionWriter::class) ? app(VersionWriter::class) : null;
        $snap = fn () => $entity === 'actor' ? app(SnapshotBuilder::class)->buildForActor((int) $m->entity_id) : app(SnapshotBuilder::class)->buildForInformationObject((int) $m->entity_id);
        $before = null;
        if ($writer) {
            $table = $entity.'_version';
            $before = DB::table($table)->where($entity.'_id', $m->entity_id)->max('version_number');
            $before = $before ? (int) $before : $writer->write($entity, (int) $m->entity_id, $snap(), __('Baseline before reparative description review'), $reviewerId);
        }
        FieldCatalogue::write($m->entity_type, (int) $m->entity_id, $m->culture, $m->field_name, $revised);
        $objectId = FieldCatalogue::descriptionId($m->entity_type, (int) $m->entity_id) ?? (int) $m->entity_id;
        DB::table('object')->where('id', $objectId)->update(['updated_at' => now()]);
        $after = $writer ? $writer->write($entity, (int) $m->entity_id, $snap(),
            __('Reparative description review: :field revised under :rule', ['field' => FieldCatalogue::fieldLabel($m->entity_type, $m->field_name), 'rule' => $m->pack_code.' '.$m->pack_version.' / '.$m->rule_key]),
            $reviewerId) : null;

        return [$before, $after];
    }

    /** Decisions on one record, newest first, with the reviewer's name. */
    public function history(string $type, int $id)
    {
        return DB::table('reparative_decision as d')->leftJoin('user as u', 'u.id', '=', 'd.reviewer_id')
            ->where('d.entity_type', $type)->where('d.entity_id', $id)
            ->select('d.*', 'u.username as reviewer')->orderByDesc('d.decided_at')->orderByDesc('d.id')->get();
    }
}
