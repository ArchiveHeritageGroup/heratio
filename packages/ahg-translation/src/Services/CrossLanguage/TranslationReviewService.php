<?php

/**
 * heratio#1852 - reviewed translations become part of the record.
 *
 *   requestDraft()  machine-translates the main fields of a description into a
 *                   target language (names protected) and queues each field in
 *                   ahg_translation_review as 'pending'. All or nothing: if one
 *                   field cannot be translated, nothing is queued and the reason
 *                   is returned.
 *   approve()       a person accepts the draft (edited or as is). The text is
 *                   written to information_object_i18n for the target culture -
 *                   the record's own translation, shown without a machine label
 *                   and indexed on the next search update - and the review row
 *                   keeps the reviewer and the date.
 *   reject()        the draft is set aside with a note.
 *   coverage()      descriptions per language and drafts waiting per language.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Services\CrossLanguage;

use Illuminate\Support\Facades\DB;

class TranslationReviewService
{
    /** The main descriptive fields offered for translation, in display order. */
    public const FIELDS = [
        'title' => 'Title',
        'scope_and_content' => 'Scope and content',
        'archival_history' => 'Archival history',
        'extent_and_medium' => 'Extent and medium',
        'arrangement' => 'Arrangement',
        'access_conditions' => 'Conditions governing access',
        'physical_characteristics' => 'Physical characteristics',
    ];

    public function __construct(private ShieldedTranslator $translator)
    {
    }

    public function sourceCulture(int $objectId): string
    {
        return (string) (DB::table('information_object')->where('id', $objectId)->value('source_culture') ?: config('app.locale', 'en'));
    }

    /**
     * @return array{ok:bool,reason:?string,queued:int,protected:int,lost:int}
     */
    public function requestDraft(int $objectId, string $target, ?int $userId): array
    {
        $fail = fn (string $reason) => ['ok' => false, 'reason' => $reason, 'queued' => 0, 'protected' => 0, 'lost' => 0];
        $target = LanguageLabel::base($target);
        $source = $this->sourceCulture($objectId);
        if (class_exists(\AhgCore\Services\AiOptOutService::class) && \AhgCore\Services\AiOptOutService::isExcluded($objectId)) {
            return $fail(\AhgCore\Services\AiOptOutService::MESSAGE);
        }
        if (LanguageLabel::base($source) === $target) {
            return $fail(__('The description is already written in :lang.', ['lang' => LanguageLabel::of($target)]));
        }
        $row = DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $source)->first();
        if (! $row) {
            return $fail(__('The description has no text in its own language (:lang) to translate.', ['lang' => LanguageLabel::of($source)]));
        }
        if (($problem = $this->translator->pairProblem($source, $target)) !== null) {
            return $fail($problem);
        }

        $names = $this->translator->shield()->namesForRecord($objectId);
        $drafts = [];
        foreach (array_keys(self::FIELDS) as $field) {
            $text = trim((string) ($row->{$field} ?? ''));
            if ($text === '') {
                continue;
            }
            $r = $this->translator->translate($text, $source, $target, $names);
            if (! $r['ok']) {
                return $fail((string) $r['reason']);
            }
            $drafts[] = ['field_name' => $field, 'source_text' => $text, 'machine_text' => $r['text'], 'names_protected' => $r['protected'], 'names_lost' => $r['lost']];
        }
        if (! $drafts) {
            return $fail(__('The description has no main fields filled in to translate.'));
        }

        DB::transaction(function () use ($objectId, $source, $target, $userId, $drafts) {
            // A new draft replaces one still waiting for the same language.
            DB::table('ahg_translation_review')->where('object_id', $objectId)->where('target_culture', $target)->where('status', 'pending')->delete();
            foreach ($drafts as $d) {
                DB::table('ahg_translation_review')->insert($d + [
                    'object_id' => $objectId, 'source_culture' => $source, 'target_culture' => $target,
                    'status' => 'pending', 'requested_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        return ['ok' => true, 'reason' => null, 'queued' => count($drafts),
            'protected' => array_sum(array_column($drafts, 'names_protected')), 'lost' => array_sum(array_column($drafts, 'names_lost'))];
    }

    /** @return \Illuminate\Support\Collection<int,object> */
    public function pending(int $objectId, string $target)
    {
        return DB::table('ahg_translation_review')->where('object_id', $objectId)->where('target_culture', LanguageLabel::base($target))
            ->where('status', 'pending')->orderBy('id')->get();
    }

    /**
     * Approve the waiting draft for one record and language.
     *
     * @param  array<string,string>  $edited  field => the reviewer's text (blank = keep the machine text)
     * @return array{ok:bool,reason:?string,fields:list<string>}
     */
    public function approve(int $objectId, string $target, int $reviewerId, array $edited = [], bool $overwrite = false): array
    {
        $target = LanguageLabel::base($target);
        $rows = $this->pending($objectId, $target);
        if ($rows->isEmpty()) {
            return ['ok' => false, 'reason' => __('There is no translation waiting for review in :lang.', ['lang' => LanguageLabel::of($target)]), 'fields' => []];
        }
        $existing = DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $target)->first();

        $final = [];
        foreach ($rows as $r) {
            $text = trim((string) ($edited[$r->field_name] ?? ''));
            $text = $text !== '' ? $text : trim((string) $r->machine_text);
            if (preg_match('/\[\[\s*\d+\s*\]\]/', $text)) {
                return ['ok' => false, 'fields' => [], 'reason' => __('The :field text still holds a name placeholder such as [[1]]. Put the name back before approving.', ['field' => __(self::FIELDS[$r->field_name] ?? $r->field_name)])];
            }
            $current = trim((string) ($existing->{$r->field_name} ?? ''));
            if (! $overwrite && $current !== '' && $current !== $text) {
                return ['ok' => false, 'fields' => [], 'reason' => __('The record already has a :field in :lang. Tick "Replace existing text" to replace it.', ['field' => __(self::FIELDS[$r->field_name] ?? $r->field_name), 'lang' => LanguageLabel::of($target)])];
            }
            $final[$r->id] = [$r->field_name, $text];
        }

        DB::transaction(function () use ($objectId, $target, $reviewerId, $final, $existing) {
            $values = [];
            foreach ($final as [$field, $text]) {
                $values[$field] = $text;
            }
            if ($existing) {
                DB::table('information_object_i18n')->where('id', $objectId)->where('culture', $target)->update($values);
            } else {
                DB::table('information_object_i18n')->insert($values + ['id' => $objectId, 'culture' => $target]);
            }
            foreach ($final as $reviewId => [, $text]) {
                DB::table('ahg_translation_review')->where('id', $reviewId)->update([
                    'status' => 'approved', 'reviewed_text' => $text, 'reviewer_id' => $reviewerId, 'reviewed_at' => now(), 'updated_at' => now(),
                ]);
            }
            // The incremental search update (ahg:search-update) re-indexes records changed since its last run.
            DB::table('object')->where('id', $objectId)->update(['updated_at' => now()]);
        });

        return ['ok' => true, 'reason' => null, 'fields' => array_column($final, 0)];
    }

    public function reject(int $objectId, string $target, int $reviewerId, ?string $note): int
    {
        return DB::table('ahg_translation_review')->where('object_id', $objectId)->where('target_culture', LanguageLabel::base($target))
            ->where('status', 'pending')
            ->update(['status' => 'rejected', 'reviewer_id' => $reviewerId, 'reviewed_at' => now(), 'review_note' => $note, 'updated_at' => now()]);
    }

    /**
     * Reviewed translations of a record: language, reviewer, date.
     *
     * @return list<array{culture:string,language:string,reviewer:string,reviewed_at:string}>
     */
    public function reviewed(int $objectId): array
    {
        $rows = DB::table('ahg_translation_review as r')->leftJoin('user as u', 'u.id', '=', 'r.reviewer_id')
            ->where('r.object_id', $objectId)->where('r.status', 'approved')
            ->groupBy('r.target_culture', 'u.username')
            ->select('r.target_culture', 'u.username', DB::raw('MAX(r.reviewed_at) AS reviewed_at'))
            ->orderBy('r.target_culture')->get();
        $out = [];
        foreach ($rows as $r) {
            $out[$r->target_culture] = ['culture' => $r->target_culture, 'language' => LanguageLabel::of($r->target_culture),
                'reviewer' => (string) ($r->username ?? ''), 'reviewed_at' => substr((string) $r->reviewed_at, 0, 10)];
        }

        return array_values($out);
    }

    /**
     * Which descriptions exist in which languages, and how many translations
     * wait for review.
     *
     * @return list<array{culture:string,language:string,descriptions:int,reviewed:int,pending:int}>
     */
    public function coverage(): array
    {
        $out = [];
        $add = function (string $culture, string $key, int $n) use (&$out) {
            $c = LanguageLabel::base($culture);
            $out[$c] ??= ['culture' => $c, 'language' => LanguageLabel::of($c), 'descriptions' => 0, 'reviewed' => 0, 'pending' => 0];
            $out[$c][$key] += $n;
        };
        foreach (DB::table('information_object_i18n')->where('id', '<>', 1)->select('culture', DB::raw('COUNT(*) AS n'))->groupBy('culture')->get() as $r) {
            $add((string) $r->culture, 'descriptions', (int) $r->n);
        }
        foreach (DB::table('ahg_translation_review')->whereIn('status', ['pending', 'approved'])
            ->select('target_culture', 'status', DB::raw('COUNT(DISTINCT object_id) AS n'))->groupBy('target_culture', 'status')->get() as $r) {
            $add((string) $r->target_culture, $r->status === 'pending' ? 'pending' : 'reviewed', (int) $r->n);
        }
        uasort($out, fn ($a, $b) => $b['descriptions'] <=> $a['descriptions']);

        return array_values($out);
    }

    /**
     * Records with a translation waiting for review, newest first.
     *
     * @return \Illuminate\Support\Collection<int,object>
     */
    public function queue(int $limit = 100)
    {
        return DB::table('ahg_translation_review as r')
            ->leftJoin('information_object_i18n as t', fn ($j) => $j->on('t.id', '=', 'r.object_id')->on('t.culture', '=', 'r.source_culture'))
            ->leftJoin('slug as s', 's.object_id', '=', 'r.object_id')
            ->where('r.status', 'pending')
            ->groupBy('r.object_id', 'r.target_culture', 'r.source_culture', 't.title', 's.slug')
            ->select('r.object_id', 'r.target_culture', 'r.source_culture', 't.title', 's.slug',
                DB::raw('COUNT(*) AS fields'), DB::raw('SUM(r.names_lost) AS names_lost'), DB::raw('MAX(r.created_at) AS created_at'))
            ->orderByDesc(DB::raw('MAX(r.created_at)'))->limit($limit)->get();
    }
}
