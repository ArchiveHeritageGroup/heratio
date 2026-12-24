<?php

/**
 * DriveClassifyService - proposes how files from a shared drive crawl should
 * be filed (heratio#1833, item 3). It only proposes: nothing is ingested until
 * a person accepts the proposal on the review screen.
 *
 * Two stages per file, folder by folder:
 *  1. The records-management classification rules (rm_classification_rule,
 *     edited at /admin/records/classification): folder path, MIME type and
 *     file name or extension patterns. Free, decided at confidence 1.
 *  2. For the files no rule decides: one question to the language model
 *     through the AHG AI gateway (LlmService::complete, which also writes the
 *     inference receipt, the cost row and the quota debit).
 *
 * Runs only when a person starts it, only in the GPU window (setting
 * drive_classify_hours, default 06:00-18:00, in drive_classify_timezone), and
 * at most drive_classify_max_files files per run. A file whose proposed
 * destination has AI switched off (heratio#1803) gets no question.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgScan\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Support\Facades\DB;

class DriveClassifyService
{
    /** Proposals are written only to files nobody has decided on yet. */
    private static function open(int $crawlId)
    {
        return DB::table('ahg_drive_inventory')->where('crawl_id', $crawlId)
            ->where('decision', 'pending')->where('status', '!=', 'ingested')
            ->where(fn ($w) => $w->whereNull('proposal_source')->orWhere('proposal_source', 'classifier'));
    }

    public static function maxFiles(): int
    {
        return max(1, min(5000, AhgSettingsService::getInt('drive_classify_max_files', 200)));
    }

    /** @return array{0:int,1:int,2:string} start hour, end hour, timezone */
    public static function window(): array
    {
        $raw = (string) AhgSettingsService::get('drive_classify_hours', '06:00-18:00');
        $tz = (string) AhgSettingsService::get('drive_classify_timezone', 'Africa/Johannesburg');
        preg_match('/^(\d{1,2})(?::\d{2})?\s*-\s*(\d{1,2})(?::\d{2})?$/', trim($raw), $m);

        return [isset($m[1]) ? min(23, (int) $m[1]) : 6, isset($m[2]) ? min(24, (int) $m[2]) : 18, in_array($tz, timezone_identifiers_list(), true) ? $tz : 'UTC'];
    }

    public static function inWindow(?\DateTimeInterface $at = null): bool
    {
        [$from, $to, $tz] = self::window();
        $h = (int) \Carbon\Carbon::instance($at ?? now())->setTimezone($tz)->format('G');

        return $h >= $from && $h < $to;
    }

    public static function windowLabel(): string
    {
        [$from, $to, $tz] = self::window();

        return sprintf('%02d:00-%02d:00 (%s)', $from, $to, $tz);
    }

    /** Is a file plan configured? Without one only record type and access are proposed. */
    public static function hasFileplan(): bool
    {
        return \Schema::hasTable('rm_fileplan_node') && DB::table('rm_fileplan_node')->exists();
    }

    /** The lists the classifier must choose from. */
    public static function lists(): array
    {
        $fileplan = $classes = [];
        if (self::hasFileplan()) {
            $fileplan = DB::table('rm_fileplan_node')->whereNotNull('code')->where('code', '!=', '')
                ->orderBy('lft')->limit(150)->pluck('title', 'code')->all();
            if (\Schema::hasTable('rm_disposal_class')) {
                $classes = DB::table('rm_disposal_class')->where('is_active', 1)->orderBy('sort_order')->orderBy('class_ref')
                    ->get(['class_ref', 'title', 'retention_period_years'])
                    ->mapWithKeys(fn ($c) => [$c->class_ref => $c->title.($c->retention_period_years !== null ? ' ('.$c->retention_period_years.' years)' : '')])->all();
            }
        }

        return [
            'types' => \AhgAiServices\Services\PageClassifier::types(),
            'fileplan' => $fileplan,
            'classes' => $classes,
            'access' => AhgSettingsService::getDropdownChoices('drive_item_access', false),
        ];
    }

    public static function remaining(int $crawlId): int
    {
        return self::open($crawlId)->whereNull('classify_status')->count();
    }

    /**
     * Classify up to $limit files not classified yet, folder by folder.
     *
     * @return array{rule:int, classified:int, skipped:int, failed:int, calls:int}
     */
    public static function run(int $crawlId, ?int $limit = null): array
    {
        $crawl = DB::table('ahg_drive_crawl')->where('id', $crawlId)->first();
        if (! $crawl) {
            throw new \InvalidArgumentException(__('No such crawl.'));
        }
        if (! self::inWindow()) {
            throw new \RuntimeException(self::nightMessage());
        }
        $root = DriveCrawlService::assertAllowed($crawl->root_path);
        $lists = self::lists();
        $counts = ['rule' => 0, 'classified' => 0, 'skipped' => 0, 'failed' => 0, 'calls' => 0];
        $items = self::open($crawlId)->whereNull('classify_status')->orderBy('folder')->orderBy('id')
            ->limit($limit ?? self::maxFiles())->get();
        foreach ($items as $item) {
            $status = self::one($item, $root, $lists, $counts);
            $counts[$status]++;
        }

        return $counts;
    }

    public static function nightMessage(): string
    {
        return __('The classifier runs only between :window, when the AI servers are on. Start it again during those hours.', ['window' => self::windowLabel()]);
    }

    private static function one(object $item, string $root, array $lists, array &$counts): string
    {
        $base = ['classified_at' => now()];
        if ($rule = self::byRule($item, $lists)) {
            self::write($item->id, $base + $rule + ['classify_status' => 'rule']);

            return 'rule';
        }
        foreach (array_filter([$item->proposed_parent_id, $item->proposed_repository_id]) as $dest) {
            if (\AhgCore\Services\AiOptOutService::available() && \AhgCore\Services\AiOptOutService::isExcluded((int) $dest)) {
                self::write($item->id, $base + ['classify_status' => 'skipped', 'proposal_reason' => mb_substr(\AhgCore\Services\AiOptOutService::message((int) $dest), 0, 255)]);

                return 'skipped';
            }
        }

        $text = DriveClassifierPrompt::text($root.'/'.$item->path, (string) $item->extension);
        $counts['calls']++;
        try {
            $answer = app(\AhgAiServices\Services\LlmService::class)->complete(DriveClassifierPrompt::build($item, $text, $lists), [
                'temperature' => 0, 'max_tokens' => 600, 'quota_service' => 'llm', 'purpose' => 'drive_classify', 'data_scope' => 'shared_drive',
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[drive-classify] '.$e->getMessage());
            $answer = null;
        }
        $p = DriveClassifierPrompt::parse($answer, $lists);
        if ($p === null || $p['record_type'] === null) {
            self::write($item->id, $base + ['classify_status' => 'failed', 'proposal_reason' => __('The classifier gave no usable answer.')]);

            return 'failed';
        }
        self::write($item->id, $base + [
            'classify_status' => 'classified',
            'proposed_record_type' => $p['record_type'],
            'proposed_fileplan_node_id' => $p['fileplan'] !== null ? self::nodeId($p['fileplan']) : null,
            'proposed_disposal_class_id' => $p['retention'] !== null ? self::classId($p['retention']) : null,
            'proposed_access' => $p['access'] ?? $item->proposed_access,
            'proposed_confidence' => $p['confidence'] ?? 0.5,
            'proposal_reason' => mb_substr($p['reason'] !== '' ? $p['reason'] : __('Proposed by the classifier.'), 0, 255),
        ]);

        return 'classified';
    }

    /** Stage 1: the records-management classification rules. */
    private static function byRule(object $item, array $lists): ?array
    {
        if (! class_exists(\AhgRecordsManage\Services\ClassificationRuleService::class)
            || ! \Schema::hasTable('rm_classification_rule') || ! DB::table('rm_classification_rule')->where('is_active', 1)->exists()) {
            return null;
        }
        $hit = app(\AhgRecordsManage\Services\ClassificationRuleService::class)->classify([
            'folder_path' => '/'.ltrim((string) $item->folder, '/'),
            'mime_type' => (string) $item->mime,
            'custom' => ['name' => (string) $item->name, 'extension' => (string) $item->extension, 'path' => (string) $item->path],
        ]);
        if ($hit === null) {
            return null;
        }
        $node = DB::table('rm_fileplan_node')->where('id', $hit['fileplan_node_id'])->first(['id', 'title']);

        return [
            'proposed_fileplan_node_id' => $node?->id,
            'proposed_disposal_class_id' => $hit['disposal_class_id'],
            'proposed_confidence' => 1,
            'proposal_reason' => mb_substr(__('Rule: :name (:detail)', ['name' => $hit['rule']->name, 'detail' => $hit['match_detail']]), 0, 255),
        ];
    }

    private static function write(int $id, array $values): void
    {
        DB::table('ahg_drive_inventory')->where('id', $id)->where('decision', 'pending')
            ->update($values + ['proposal_source' => 'classifier']);
    }

    private static function nodeId(string $code): ?int
    {
        return DB::table('rm_fileplan_node')->where('code', $code)->value('id');
    }

    private static function classId(string $ref): ?int
    {
        return DB::table('rm_disposal_class')->where('class_ref', $ref)->value('id');
    }

    /**
     * Accept every classifier proposal at or above $min confidence that is
     * still pending (optionally only one document type), as one logged decision.
     */
    public static function acceptAbove(int $crawlId, float $min, ?string $recordType, ?int $userId): int
    {
        $q = self::open($crawlId)->where('proposal_source', 'classifier')->whereIn('classify_status', ['rule', 'classified'])
            ->where('proposed_confidence', '>=', $min);
        if ($recordType !== null && $recordType !== '') {
            $q->where('proposed_record_type', $recordType);
        }

        return DB::transaction(function () use ($q, $crawlId, $min, $recordType, $userId) {
            $n = $q->update(['decision' => 'accepted', 'decided_by' => $userId, 'decided_at' => now()]);
            DB::table('ahg_drive_decision')->insert([
                'crawl_id' => $crawlId, 'scope' => 'confidence', 'scope_value' => mb_substr($min.($recordType ? ' '.$recordType : ''), 0, 1024),
                'decision' => 'accepted', 'changes' => null, 'items_affected' => $n, 'user_id' => $userId, 'created_at' => now(),
            ]);

            return $n;
        });
    }

    /** Proposals for the review screen, highest confidence first. */
    public static function proposals(int $crawlId, float $min = 0.0, ?string $status = null, int $perPage = 50)
    {
        return DB::table('ahg_drive_inventory as i')
            ->leftJoin('rm_fileplan_node as f', 'f.id', '=', 'i.proposed_fileplan_node_id')
            ->leftJoin('rm_disposal_class as c', 'c.id', '=', 'i.proposed_disposal_class_id')
            ->where('i.crawl_id', $crawlId)->whereNotNull('i.classify_status')
            ->when($status, fn ($q) => $q->where('i.classify_status', $status))
            ->where(fn ($w) => $w->whereNull('i.proposed_confidence')->orWhere('i.proposed_confidence', '>=', $min))
            ->orderByDesc('i.proposed_confidence')->orderBy('i.path')
            ->select('i.id', 'i.path', 'i.decision', 'i.classify_status', 'i.proposed_record_type', 'i.proposed_access', 'i.proposed_confidence', 'i.proposal_reason',
                'f.code as fileplan_code', 'f.title as fileplan_title', 'c.class_ref', 'c.title as class_title')
            ->paginate($perPage)->withQueryString();
    }
}
