<?php
/**
 * Heratio - portable evidence bundle for one or more records (heratio#1850).
 *
 * One JSON file that verifies offline with tools/evidence-verifier and no
 * Heratio code:
 *   - receipts: the signed inference receipts (format unchanged) for every AI
 *     contribution and review decision, plus the chain links (seq, prev_hash,
 *     entry_hash, kid, signature) from the first to the last, so the receipts
 *     are shown to sit in one unbroken chain;
 *   - items: the record, each contribution with its stated review status, the
 *     human overrides, the review decisions and the policy versions in force;
 *   - keys: every signing key with its history (active, retired, compromised);
 *   - manifest: the SHA-256 (of RFC 8785 JSON) of every item, the receipts,
 *     the keys and the README, signed with the install's Ed25519 key over
 *     "heratio-evidence-bundle/v1\n" + hex(sha256(JCS(manifest))). The prefix
 *     keeps a bundle signature from ever being mistaken for a receipt
 *     signature, which is over 32 raw bytes.
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Evidence;

use AhgInferenceReceipts\JcsEncoder;
use AhgInferenceReceipts\Signer;
use AhgInferenceReceipts\Storage\ChainStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

final class EvidenceBundleBuilder
{
    public const FORMAT = 'heratio-evidence-bundle';
    public const VERSION = 1;
    public const SIGNING_CONTEXT = 'heratio-evidence-bundle/v1';

    // ponytail: chain links are sent for the whole span between the first and
    // last receipt up to this many; past it only each receipt's own link is
    // sent and the bundle says continuity was not included. Upgrade path:
    // Merkle checkpoints over the chain.
    public const MAX_CHAIN_LINKS = 20000;

    public function __construct(
        private RecordAiHistoryService $history,
        private PolicyVersionService $policies,
        private ChainStore $store,
    ) {
    }

    /**
     * @param  int[]  $objectIds
     * @param  bool  $showNames  reviewer names in the bundle (staff always; visitors when the setting allows)
     */
    public function build(array $objectIds, bool $showNames, string $audience = 'staff'): array
    {
        $items = [];
        $seqs = [];
        $entryHashes = [];
        $policyIds = [];
        $records = [];
        $contribs = [];
        foreach (array_values(array_unique(array_map('intval', $objectIds))) as $id) {
            $records[] = $id;
            $items['record:'.$id] = $this->recordItem($id);
            foreach ($this->history->contributions($id) as $c) {
                $contribs[] = $c;
            }
        }
        $names = $showNames ? $this->history->names($this->userIds($contribs)) : [];
        $who = fn (?int $uid) => $uid === null ? null : ($showNames ? ($names[$uid] ?? 'user '.$uid) : 'withheld');

        foreach ($contribs as $c) {
            $items['contribution:'.$c['id']] = $this->contributionItem($c, $who);
            if ($c['receipt_seq'] !== null) {
                $seqs[] = $c['receipt_seq'];
            }
            if ($c['review']['policy_version_id']) {
                $policyIds[] = (int) $c['review']['policy_version_id'];
            }
            foreach ($c['_overrides'] ?? [] as $o) {
                $items['override:'.$o->uuid] = [
                    'type' => 'override', 'uuid' => (string) $o->uuid, 'contribution' => $c['id'],
                    'reviewer' => $who((int) $o->reviewer_user_id), 'reason' => $o->reason,
                    'original_value' => (string) $o->original_value, 'override_value' => (string) $o->override_value,
                    'status' => (string) $o->status, 'occurred_at' => (string) $o->occurred_at,
                ];
            }
            foreach ($c['_decisions'] ?? [] as $d) {
                $items['decision:'.$d->id] = $this->decisionItem($d, $c['id'], $who, $showNames);
                if ($d->chain_entry_hash) {
                    $entryHashes[] = (string) $d->chain_entry_hash;
                }
            }
        }
        foreach (array_unique($policyIds) as $pid) {
            $items['policy:'.$pid] = $this->policyItem($pid);
        }
        ksort($items, SORT_STRING);

        [$receipts, $links, $complete] = $this->receiptsAndLinks($seqs, $entryHashes);
        $keys = $this->keys();
        $readme = $this->readme($audience, $complete);

        $manifest = [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'issuer' => url('/'),
            'generator' => 'Heratio '.$this->appVersion(),
            'generated_at' => now()->utc()->format('Y-m-d\TH:i:s\Z'),
            'audience' => $audience,
            'records' => $records,
            'items' => array_map(fn ($k) => ['id' => $k, 'sha256' => self::digest($items[$k])], array_keys($items)),
            'receipts' => array_map(fn ($r) => ['seq' => $r['seq'], 'entry_hash' => $r['entry_hash'], 'pruned' => $r['pruned']], $receipts),
            'chain' => ['complete' => $complete, 'links' => count($links)],
            'keys_sha256' => self::digest($keys),
            'readme_sha256' => self::digest($readme),
        ];

        return [
            'readme' => $readme,
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'manifest' => $manifest,
            'manifest_signature' => $this->sign($manifest, $keys),
            'keys' => $keys,
            'items' => $items,
            'receipts' => array_values(array_filter(array_map(fn ($r) => $r['receipt'], $receipts))),
            'chain_links' => $links,
        ];
    }

    public static function digest(mixed $value): string
    {
        return hash('sha256', JcsEncoder::encode($value));
    }

    private function recordItem(int $id): array
    {
        $row = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->on('i.culture', '=', 'io.source_culture'))
            ->leftJoin('slug', 'slug.object_id', '=', 'io.id')
            ->where('io.id', $id)->first(['io.identifier', 'i.title', 'slug.slug']);

        return [
            'type' => 'record', 'id' => $id,
            'identifier' => $row->identifier ?? null,
            'title' => $row->title ?? null,
            'url' => ! empty($row->slug) ? url('/'.$row->slug) : null,
        ];
    }

    private function contributionItem(array $c, callable $who): array
    {
        $r = $c['_row'];
        $review = $c['review'];

        return [
            'type' => 'contribution', 'id' => $c['id'], 'source' => $c['source'],
            'service' => $c['service'], 'model' => $c['model'], 'model_version' => $c['model_version'],
            'occurred_at' => $c['occurred_at'], 'field' => $c['field'], 'proposed' => $c['proposed'],
            'confidence' => $c['confidence'], 'output_sha256' => $c['output_hash'],
            'applied_to_record' => (bool) $c['applied'],
            'review' => [
                'status' => $review['status'], 'label' => $review['label'], 'explanation' => $review['explanation'],
                'reviewer' => $who($review['reviewer_id']), 'reviewed_at' => $review['reviewed_at'],
                'policy' => $review['policy_version_id'] ? 'policy:'.$review['policy_version_id'] : null,
            ],
            'receipt' => $c['receipt_seq'] === null ? null : ['seq' => $c['receipt_seq'], 'entry_hash' => $c['receipt_entry_hash']],
            'inference_signature' => ($c['source'] === 'inference' && ! empty($r->signature))
                ? ['signature' => (string) $r->signature, 'key_id' => (string) $r->signer_key_id] : null,
        ];
    }

    private function decisionItem(object $d, string $contribution, callable $who, bool $showNames): array
    {
        $item = [
            'type' => 'decision', 'id' => (int) $d->id, 'contribution' => $contribution,
            'service' => (string) $d->service, 'decision' => (string) $d->decision,
            'reviewer' => $who((int) $d->reviewer_user_id),
            'countersigner' => $d->countersigner_user_id ? $who((int) $d->countersigner_user_id) : null,
            'countersigned_at' => $d->countersigned_at ? (string) $d->countersigned_at : null,
            'created_at' => (string) $d->created_at,
            'receipt_entry_hash' => $d->chain_entry_hash ? (string) $d->chain_entry_hash : null,
        ];
        // The exact text the review receipt fingerprinted (OversightService::recordDecision),
        // so a verifier can tie this decision to its signed receipt. It names the
        // reviewer's user id and note, so visitors only get it when names are shown.
        if ($d->chain_entry_hash && $showNames) {
            $item['receipt_body'] = (string) json_encode([
                'service' => $d->service,
                'decision' => $d->decision,
                'inference_log_id' => $d->inference_log_id,
                'reviewer_user_id' => $d->reviewer_user_id,
                'note' => $d->note,
            ], JSON_UNESCAPED_UNICODE);
        }

        return $item;
    }

    private function policyItem(int $id): array
    {
        $v = DB::table(PolicyVersionService::TABLE)->where('id', $id)->first();

        return [
            'type' => 'policy', 'id' => $id, 'service' => (string) $v->service,
            'policy' => json_decode((string) $v->policy_json, true) ?: [],
            'policy_sha256' => (string) $v->policy_hash, 'valid_from' => (string) $v->valid_from,
        ];
    }

    /** @return array{0: list<array>, 1: list<array>, 2: bool} */
    private function receiptsAndLinks(array $seqs, array $entryHashes): array
    {
        if ($entryHashes !== []) {
            foreach (DB::table('ai_inference_log')->whereIn('entry_hash', array_unique($entryHashes))->pluck('seq') as $s) {
                $seqs[] = (int) $s;
            }
        }
        $seqs = array_values(array_unique($seqs));
        sort($seqs);
        if ($seqs === []) {
            return [[], [], true];
        }

        $receipts = [];
        foreach ($seqs as $s) {
            foreach ($this->store->range($s, $s) as $receipt) {
                $pruned = DB::table('ai_inference_log')->where('seq', $s)->whereNull('payload_json')->exists();
                $receipts[] = ['seq' => $s, 'entry_hash' => $receipt->entryHash, 'pruned' => $pruned, 'receipt' => $pruned ? null : $receipt->toArray()];
            }
        }
        $receipts = array_values(array_filter($receipts, fn ($r) => $r['receipt'] !== null || $r['pruned']));

        $from = $seqs[0];
        $to = end($seqs);
        $complete = ($to - $from + 1) <= self::MAX_CHAIN_LINKS;
        $q = DB::table('ai_inference_log')->orderBy('seq');
        $complete ? $q->whereBetween('seq', [$from, $to]) : $q->whereIn('seq', $seqs);
        $links = [];
        foreach ($q->get(['seq', 'prev_hash', 'entry_hash', 'kid', 'signature']) as $l) {
            $links[] = ['seq' => (int) $l->seq, 'prev_hash' => (string) $l->prev_hash, 'entry_hash' => (string) $l->entry_hash, 'kid' => (string) $l->kid, 'signature' => (string) $l->signature];
        }

        return [$receipts, $links, $complete];
    }

    private function keys(): array
    {
        if (! Schema::hasTable('ai_inference_key')) {
            return [];
        }
        $hasCompromise = Schema::hasColumn('ai_inference_key', 'compromised_at');
        $out = [];
        foreach (DB::table('ai_inference_key')->orderBy('created_at')->orderBy('kid')->get() as $k) {
            $compromised = $hasCompromise ? ($k->compromised_at ?? null) : null;
            $out[] = [
                'kid' => (string) $k->kid, 'alg' => (string) $k->alg,
                'public_key_hex' => bin2hex((string) $k->public_key),
                'status' => $compromised ? 'compromised' : ((bool) $k->active ? 'active' : 'retired'),
                'created_at' => $k->created_at ? (string) $k->created_at : null,
                'rotated_at' => $k->rotated_at ? (string) $k->rotated_at : null,
                'compromised_at' => $compromised ? (string) $compromised : null,
                'compromise_note' => $hasCompromise ? ($k->compromise_note ?? null) : null,
            ];
        }

        return $out;
    }

    private function sign(array $manifest, array $keys): array
    {
        try {
            $signer = app(Signer::class);
        } catch (\Throwable $e) {
            throw new RuntimeException('The signing key is not available: '.$e->getMessage(), 0, $e);
        }
        $kid = $signer->keyPair()->kid();
        if (! in_array($kid, array_column($keys, 'kid'), true)) {
            throw new RuntimeException("The signing key {$kid} is not in the published key list.");
        }
        $message = self::SIGNING_CONTEXT."\n".self::digest($manifest);

        return ['kid' => $kid, 'alg' => 'ed25519', 'context' => self::SIGNING_CONTEXT, 'signature' => $signer->signBase64($message)];
    }

    private function userIds(array $contribs): array
    {
        $ids = [];
        foreach ($contribs as $c) {
            $ids[] = $c['review']['reviewer_id'];
            foreach ($c['_overrides'] ?? [] as $o) {
                $ids[] = $o->reviewer_user_id;
            }
            foreach ($c['_decisions'] ?? [] as $d) {
                $ids[] = $d->reviewer_user_id;
                $ids[] = $d->countersigner_user_id;
            }
        }

        return $ids;
    }

    private function appVersion(): string
    {
        $v = json_decode((string) @file_get_contents(base_path('version.json')), true);

        return (string) ($v['version'] ?? 'unknown');
    }

    /** @return list<string> one line each, so it reads top to bottom in any text editor */
    private function readme(string $audience, bool $complete): array
    {
        $lines = [
            'HERATIO EVIDENCE BUNDLE - READ ME',
            '',
            'This file records every AI contribution Heratio holds for the record(s) named in "items",',
            'and what a person did with each one: accepted, edited, rejected, accepted without review',
            'under a named policy, not reviewed, or awaiting review. "Not reviewed" is stated, never implied.',
            '',
            'What is in it',
            '- receipts: the signed inference receipts, unchanged. Each is RFC 8785 canonical JSON, hashed',
            '  with SHA-256 (entry_hash) and signed with Ed25519 over that hash. Each names the hash of the',
            '  receipt before it (prev_hash), which makes the log a chain.',
            '- chain_links: seq, prev_hash, entry_hash, key id and signature of every receipt from the first',
            '  to the last one in this bundle, so you can see nothing was removed between them.',
            '- items: the record, each AI contribution with its review status, the human overrides, the',
            '  review decisions and the review policy version in force at the time.',
            '- keys: the public signing keys with their history (active, retired or compromised).',
            '- manifest: the SHA-256 of every item, receipt, the key list and this README, signed by the',
            '  institution over "heratio-evidence-bundle/v1" followed by a newline and the manifest hash.',
            '',
            'How to check it, with no network and no Heratio software',
            '- Command line: php verify.php this-file.json --keys published-keys.json',
            '- Browser: open index.html from the verifier folder and choose this file.',
            '  The verifier is in tools/evidence-verifier of the Heratio source.',
            '- Compare the keys with the ones the institution publishes at /.well-known/ai-inference-pubkey.',
            '  Without that comparison you only know the file is consistent with itself.',
            '',
            'What it proves and what it does not',
            '- A receipt that verifies was signed by the key named, and has not changed since.',
            '- Overrides, decisions and policies are covered by the manifest signature: they have not changed',
            '  since this bundle was made. A review decision also carries the text its own receipt fingerprinted.',
            '- It is evidence, not a certificate of legal compliance.',
            '- A receipt signed by a key marked compromised proves nothing about who made it.',
        ];
        if (! $complete) {
            $lines[] = '- This bundle spans too much of the chain to include every link; only each receipt\'s own link is included.';
        }
        if ($audience === 'public') {
            $lines[] = '- Made for a visitor: reviewer names and review texts may be withheld by the institution.';
        }

        return $lines;
    }
}
