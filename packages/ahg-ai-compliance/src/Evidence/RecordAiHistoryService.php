<?php
/**
 * Heratio - every AI contribution to one record, and what a person did with it (heratio#1850).
 *
 * Sources: ahg_ai_inference (AI writes to a field, with ahg_ai_override for
 * human corrections), ahg_description_suggestion and ahg_ai_suggestion (AI
 * proposals queued for review). Each contribution is matched to its signed
 * inference receipt in ai_inference_log by output fingerprint (SHA-256 of
 * the output), and its review state is always stated: accepted, edited,
 * rejected, accepted without review under a named policy, not reviewed, or
 * awaiting review. Silence is never an answer.
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Evidence;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class RecordAiHistoryService
{
    public const STATUS_TAXONOMY = 'ai_review_status';

    /** Fallback labels when the Dropdown Manager rows are missing. */
    private const DEFAULT_LABELS = [
        'accepted' => 'Accepted by a person',
        'edited' => 'Edited by a person',
        'rejected' => 'Rejected by a person',
        'accepted_no_review' => 'Accepted without review under policy',
        'not_reviewed' => 'Not reviewed',
        'awaiting_review' => 'Awaiting review',
    ];

    /** @var array<string,string>|null */
    private ?array $labels = null;

    public function __construct(private PolicyVersionService $policies)
    {
    }

    /**
     * @return list<array<string,mixed>> newest first; keys starting with "_" carry the raw rows for the bundle
     */
    public function contributions(int $objectId): array
    {
        if ($objectId <= 0) {
            return [];
        }
        $items = array_merge($this->inferences($objectId), $this->suggestions($objectId), $this->aiSuggestions($objectId));
        $this->attachReceipts($items);
        $this->attachDecisions($items);
        foreach ($items as &$item) {
            $item['review'] = $this->review($item);
        }
        unset($item);
        usort($items, fn ($a, $b) => strcmp((string) $b['occurred_at'], (string) $a['occurred_at']));

        return $items;
    }

    public function label(string $code): string
    {
        if ($this->labels === null) {
            $this->labels = self::DEFAULT_LABELS;
            try {
                if (Schema::hasTable('ahg_dropdown')) {
                    foreach (DB::table('ahg_dropdown')->where('taxonomy', self::STATUS_TAXONOMY)->where('is_active', 1)->get(['code', 'label']) as $r) {
                        $this->labels[(string) $r->code] = (string) $r->label;
                    }
                }
            } catch (Throwable) {
                // keep the defaults
            }
        }

        return __($this->labels[$code] ?? $code);
    }

    /** @return array<int,string> user id => display name */
    public function names(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if ($ids === []) {
            return [];
        }
        $out = [];
        try {
            foreach (DB::table('user')->leftJoin('actor_i18n', fn ($j) => $j->on('actor_i18n.id', '=', 'user.id')->where('actor_i18n.culture', '=', 'en'))
                ->whereIn('user.id', $ids)->get(['user.id', 'user.username', 'actor_i18n.authorized_form_of_name']) as $u) {
                $out[(int) $u->id] = trim((string) ($u->authorized_form_of_name ?: $u->username));
            }
        } catch (Throwable) {
            // names are optional
        }

        return $out;
    }

    private function inferences(int $objectId): array
    {
        if (! $this->has('ahg_ai_inference')) {
            return [];
        }
        $rows = DB::table('ahg_ai_inference')->where('target_entity_type', 'information_object')
            ->where('target_entity_id', $objectId)->orderByDesc('occurred_at')->limit(500)->get();
        $overrides = [];
        if ($rows->isNotEmpty() && $this->has('ahg_ai_override')) {
            foreach (DB::table('ahg_ai_override')->whereIn('inference_id', $rows->pluck('id'))->orderBy('occurred_at')->orderBy('id')->get() as $o) {
                $overrides[(int) $o->inference_id][] = $o;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id' => 'inference:'.$r->uuid,
                'source' => 'inference',
                'service' => (string) $r->service_name,
                'model' => (string) $r->model_name,
                'model_version' => (string) $r->model_version,
                'occurred_at' => (string) $r->occurred_at,
                'field' => (string) $r->target_field,
                'proposed' => (string) ($r->output_excerpt ?? ''),
                'confidence' => $r->confidence === null ? null : (string) $r->confidence,
                'output_hash' => (string) $r->output_hash,
                'applied' => true,
                '_row' => $r,
                '_overrides' => $overrides[(int) $r->id] ?? [],
            ];
        }

        return $out;
    }

    private function suggestions(int $objectId): array
    {
        if (! $this->has('ahg_description_suggestion')) {
            return [];
        }
        $out = [];
        foreach (DB::table('ahg_description_suggestion')->where('object_id', $objectId)->orderByDesc('created_at')->limit(500)->get() as $r) {
            $meta = json_decode((string) $r->source_data, true) ?: [];
            $out[] = [
                'id' => 'suggestion:'.$r->id,
                'source' => 'suggestion',
                'service' => 'llm',
                'model' => (string) ($r->model_used ?? ''),
                'model_version' => '',
                'occurred_at' => (string) $r->created_at,
                'field' => (string) ($meta['field'] ?? 'scope_and_content'),
                'proposed' => mb_substr((string) $r->suggested_text, 0, 500),
                'confidence' => null,
                'output_hash' => hash('sha256', (string) $r->suggested_text),
                'applied' => false,
                'queue_status' => (string) ($r->status ?? 'pending'),
                'reviewer_id' => $r->reviewed_by ? (int) $r->reviewed_by : null,
                'reviewed_at' => $r->reviewed_at ? (string) $r->reviewed_at : null,
                'note' => $r->review_notes,
                '_row' => $r,
            ];
        }

        return $out;
    }

    private function aiSuggestions(int $objectId): array
    {
        if (! $this->has('ahg_ai_suggestion')) {
            return [];
        }
        $out = [];
        foreach (DB::table('ahg_ai_suggestion')->where('object_id', $objectId)->orderByDesc('created_at')->limit(500)->get() as $r) {
            $out[] = [
                'id' => 'ai-suggestion:'.$r->id,
                'source' => 'ai_suggestion',
                'service' => 'llm',
                'model' => (string) ($r->model ?? ''),
                'model_version' => '',
                'occurred_at' => (string) $r->created_at,
                'field' => (string) ($r->field_name ?? ''),
                'proposed' => mb_substr((string) $r->suggested_value, 0, 500),
                'confidence' => $r->confidence === null ? null : (string) $r->confidence,
                'output_hash' => hash('sha256', (string) $r->suggested_value),
                'applied' => false,
                'queue_status' => (string) ($r->status ?? 'pending'),
                'reviewer_id' => $r->reviewed_by ? (int) $r->reviewed_by : null,
                'reviewed_at' => $r->reviewed_at ? (string) $r->reviewed_at : null,
                'note' => $r->notes,
                '_row' => $r,
            ];
        }

        return $out;
    }

    /** Match each contribution to the receipt with the same output fingerprint, nearest in time. */
    private function attachReceipts(array &$items): void
    {
        $hashes = array_values(array_unique(array_filter(array_column($items, 'output_hash'))));
        if ($hashes === [] || ! $this->has('ai_inference_log')) {
            return;
        }
        $byHash = [];
        foreach (DB::table('ai_inference_log')->whereIn('output_fingerprint', $hashes)->get(['id', 'seq', 'ts', 'entry_hash', 'output_fingerprint']) as $l) {
            $byHash[(string) $l->output_fingerprint][] = $l;
        }
        foreach ($items as &$item) {
            $best = null;
            foreach ($byHash[$item['output_hash']] ?? [] as $l) {
                $gap = abs(strtotime((string) $l->ts) - strtotime((string) $item['occurred_at']));
                if ($best === null || $gap < $best[0]) {
                    $best = [$gap, $l];
                }
            }
            $item['receipt_seq'] = $best ? (int) $best[1]->seq : null;
            $item['receipt_entry_hash'] = $best ? (string) $best[1]->entry_hash : null;
            $item['_log_id'] = $best ? (int) $best[1]->id : null;
        }
        unset($item);
    }

    private function attachDecisions(array &$items): void
    {
        $logIds = array_values(array_filter(array_column($items, '_log_id')));
        $byLog = [];
        if ($logIds !== [] && $this->has('ai_review_decision')) {
            foreach (\AhgAiCompliance\Models\AiReviewDecision::query()->whereIn('inference_log_id', $logIds)->orderBy('created_at')->orderBy('id')->get() as $d) {
                $byLog[(int) $d->inference_log_id][] = $d;
            }
        }
        foreach ($items as &$item) {
            $item['_decisions'] = $byLog[$item['_log_id'] ?? 0] ?? [];
            $item['receipt_seq'] ??= null;
            $item['receipt_entry_hash'] ??= null;
        }
        unset($item);
    }

    /** The explicit review state of one contribution. */
    private function review(array $item): array
    {
        $policy = $this->policies->versionAt($item['service'], $item['occurred_at']);
        $base = [
            'reviewer_id' => null, 'reviewed_at' => null, 'note' => null,
            'policy_version_id' => $policy['id'] ?? null,
            'policy_service' => $policy['service'] ?? PolicyVersionService::policyService($item['service']),
            'policy_in_force' => $policy['in_force'] ?? false,
        ];

        $override = $this->lastApplied($item['_overrides'] ?? []);
        $decision = $item['_decisions'] ? end($item['_decisions']) : null;
        if ($override !== null) {
            return $this->state('edited', $base + [
                'reviewer_id' => (int) $override->reviewer_user_id, 'reviewed_at' => (string) $override->occurred_at, 'note' => $override->reason,
            ], 'A person replaced the AI output with their own text.');
        }
        if ($decision !== null) {
            $code = match ((string) $decision->decision) {
                'reject', 'rejected' => 'rejected',
                'override', 'overridden' => 'edited',
                default => 'accepted',
            };

            return $this->state($code, array_merge($base, [
                'reviewer_id' => (int) $decision->reviewer_user_id, 'reviewed_at' => (string) $decision->created_at, 'note' => $decision->note,
            ]), 'Decision recorded by the reviewer.');
        }
        if (isset($item['queue_status'])) {
            $code = match ($item['queue_status']) {
                'approved', 'accepted' => 'accepted',
                'edited' => 'edited',
                'rejected', 'dismissed' => 'rejected',
                default => null,
            };
            if ($code !== null) {
                return $this->state($code, array_merge($base, [
                    'reviewer_id' => $item['reviewer_id'], 'reviewed_at' => $item['reviewed_at'], 'note' => $item['note'],
                ]), 'Decision recorded in the review queue.');
            }

            return $this->state('awaiting_review', $base, 'Proposed only. Nothing was written to the record; it waits for a person.');
        }

        // Applied to the record and nobody reviewed it: say under which policy.
        if ($policy === null) {
            return $this->state('not_reviewed', $base, 'No review is recorded and no review policy is recorded for this service.');
        }
        $p = $policy['policy'];
        $conf = $item['confidence'];
        $noReview = empty($p['requires_human_review'])
            || ($conf !== null && (float) $conf >= (float) ($p['confidence_threshold'] ?? 1));
        $dated = $policy['in_force'] ? '' : ' '.__('(earliest recorded policy version, dated after this contribution)');
        if ($noReview) {
            return $this->state('accepted_no_review', $base, __('Accepted without review under policy ":service" version :id.', ['service' => $policy['service'], 'id' => $policy['id']]).$dated);
        }

        return $this->state('not_reviewed', $base, __('Policy ":service" version :id required review; none is recorded.', ['service' => $policy['service'], 'id' => $policy['id']]).$dated);
    }

    private function state(string $code, array $data, string $explanation): array
    {
        return ['status' => $code, 'label' => $this->label($code), 'explanation' => __($explanation)] + $data;
    }

    private function lastApplied(array $overrides): ?object
    {
        $applied = array_values(array_filter($overrides, fn ($o) => ($o->status ?? 'applied') === 'applied'));

        return $applied ? end($applied) : null;
    }

    private function has(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (Throwable) {
            return false;
        }
    }
}
