<?php

/**
 * ReviewBundleService - the review bundle for one decision or one person.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use ZipArchive;

/**
 * When a decision is challenged on review, the decision-maker must produce
 * the record of the proceedings - in South Africa under Uniform Rule
 * 53(1)(b), within 15 days; other jurisdictions have their own rules. The
 * bundle is one ZIP a legal adviser can file: for each request the decision
 * record (outcome, rule and model versions in force, authority, human step,
 * reasons), the intake, the signed receipts, a plain summary and the RiC-O /
 * PROV-O export, plus a manifest of file hashes, the public key, a README
 * and an offline verifier (verify.php). It is built in seconds from what was
 * captured at the moment of decision.
 */
class ReviewBundleService
{
    public function __construct(
        private DecisionIntegrityService $integrity,
        private DecisionLinkedDataService $linkedData,
        private OutcomeClasses $classes,
    ) {
    }

    /** Bundle for one request. Returns the path of a temporary ZIP. */
    public function forRequest(int $requestId): string
    {
        $request = DB::table('decision_request')->where('id', $requestId)->first();
        if (! $request) {
            throw new \RuntimeException(__('Request not found.'));
        }

        return $this->build([$request], 'request '.$request->request_ref);
    }

    /** Bundle for every request of one person (optionally one system). */
    public function forSubject(string $subjectRef, ?int $systemId = null): string
    {
        $requests = DB::table('decision_request')->where('subject_ref', $subjectRef)
            ->when($systemId, fn ($q) => $q->where('system_id', $systemId))
            ->orderBy('received_at')->get()->all();
        if (! $requests) {
            throw new \RuntimeException(__('No requests are recorded for this person.'));
        }

        return $this->build($requests, 'all requests of subject '.$subjectRef);
    }

    /** @param list<object> $requests */
    private function build(array $requests, string $scope): string
    {
        $files = [];
        foreach ($requests as $request) {
            $folder = 'decisions/'.$this->folderName($request);
            foreach ($this->requestFiles($request) as $name => $body) {
                $files[$folder.'/'.$name] = $body;
            }
        }
        $kp = $this->integrity->keyPair();
        $files['public-key.json'] = $this->json(['kid' => $kp->kid(), 'alg' => 'ed25519', 'public_key_base64' => $kp->publicKeyBase64()]);
        $files['verify.php'] = (string) file_get_contents(__DIR__.'/../../resources/bundle/verify.php');
        $files['lib/JcsEncoder.php'] = (string) file_get_contents((new \ReflectionClass(\AhgInferenceReceipts\JcsEncoder::class))->getFileName());
        $files['README.md'] = $this->readme($scope, count($requests));

        $manifest = ['generated_at' => Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z'), 'scope' => $scope, 'files' => []];
        foreach ($files as $name => $body) {
            $manifest['files'][$name] = hash('sha256', $body);
        }
        $files['manifest.json'] = $this->json($manifest);

        $path = tempnam(sys_get_temp_dir(), 'decision-bundle-').'.zip';
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException(__('The review bundle could not be written.'));
        }
        foreach ($files as $name => $body) {
            $zip->addFromString($name, $body);
        }
        $zip->close();

        return $path;
    }

    /** @return array<string,string> file name => contents */
    private function requestFiles(object $request): array
    {
        $system = DB::table('decision_system')->where('id', $request->system_id)->first();
        $record = DB::table('decision_record')->where('request_id', $request->id)->first();
        $receipts = array_map(fn ($r) => DecisionChainStore::toReceipt($r)->toArray(), $this->integrity->receiptsForRequest((int) $request->id));

        $files = [
            'request.json' => $this->json([
                'system' => $system->code, 'system_name' => $system->name, 'operator' => $system->operator_name,
                'request_ref' => $request->request_ref, 'subject_ref' => $request->subject_ref,
                'request_type' => $request->request_type, 'received_at' => $request->received_at.' UTC',
                'decision_due_by' => $request->due_at ? $request->due_at.' UTC' : null,
            ]),
            'receipts.json' => $this->json($receipts),
        ];
        $content = $record && $record->content ? json_decode((string) $record->content, true) : null;
        if ($content) {
            $files['decision-record.json'] = $this->json($content);
            $files['linked-data.jsonld'] = $this->json($this->linkedData->forRecord((int) $record->id));
        }
        $files['summary.md'] = $this->summary($request, $system, $record, $content);

        return $files;
    }

    private function summary(object $request, object $system, ?object $record, ?array $content): string
    {
        $lines = [
            '# Decision record summary - '.$request->request_ref, '',
            '- Decision system: '.$system->name.' ('.$system->code.'), operated by '.$system->operator_name,
            '- Person (subject reference): '.$request->subject_ref,
            '- Request received: '.$request->received_at.' UTC',
        ];
        if (! $record) {
            $overdue = $request->due_at && Carbon::parse($request->due_at, 'UTC')->isPast();
            $lines[] = '- Decision: none recorded'.($overdue ? ' (the period allowed ended '.$request->due_at.' UTC)' : '');

            return implode("\n", $lines)."\n";
        }
        if (! $content) {
            $lines[] = '- Decision record '.$record->uuid.' was disposed of on '.$record->disposed_at.' under its disposal class. Its content hash '.$record->content_sha256.' remains in the signed chain.';

            return implode("\n", $lines)."\n";
        }
        $human = $content['human_step'] ?? [];
        $reasons = $content['reasons'] ?? [];
        $versions = $content['versions'] ?? [];

        return implode("\n", array_merge($lines, [
            '- Decided: '.($content['decided_at'] ?? ''),
            '- Outcome: '.$this->classes->label($record->outcome_class).' (kind: '.($content['outcome']['kind'] ?? '').')'
                .(! empty($content['outcome']['summary']) ? ' - '.$content['outcome']['summary'] : ''),
            '- Rule-set version: '.($versions['ruleset'] ?? ''),
            '- Model version: '.(($versions['model'] ?? null) ?: 'none'),
            '- Configuration version: '.(($versions['configuration'] ?? null) ?: 'none'),
            '', '## Authority', '', (string) ($content['authority'] ?? ''),
            '', '## Human step', '',
            ! empty($human['involved'])
                ? 'A person took part: '.($human['role'] ?? '').' - '.($human['action'] ?? '').(! empty($human['actor']) ? ' ('.$human['actor'].')' : '').(! empty($human['at']) ? ', '.$human['at'] : '')
                : 'No person took part. Statement from the system: '.($human['statement'] ?? ''),
            '', '## Reasons sent to the person', '',
            ! empty($reasons['sent'])
                ? (string) ($reasons['text'] ?? '').(! empty($reasons['sent_at']) ? "\n\nSent ".$reasons['sent_at'].(! empty($reasons['channel']) ? ' by '.$reasons['channel'] : '') : '')
                : 'No reasons were sent.',
            '', '## Integrity', '',
            'Record '.$record->uuid.', content SHA-256 '.$record->content_sha256.'. See receipts.json and run verify.php.',
        ]))."\n";
    }

    private function readme(string $scope, int $count): string
    {
        return implode("\n", [
            '# Decision records review bundle', '',
            'Scope: '.$scope.' ('.$count.' request(s)). Generated '.Carbon::now('UTC')->format('j F Y H:i').' UTC by Heratio.', '',
            'This bundle is the record of proceedings for the decision(s) named above, as captured from the decision system at the moment each request was received and each decision was made. It is the kind of record a decision-maker must produce when a decision is taken on review (for example under Uniform Rule 53(1)(b) in South Africa).', '',
            '## Contents', '',
            '- decisions/<request>/decision-record.json - the decision record: inputs (or their hashes and pointers), rule-set, model and configuration versions in force, the authority, the processing trace, the outcome and its class, the human step (or the statement that there was none) and the reasons sent to the person.',
            '- decisions/<request>/summary.md - the same in plain language.',
            '- decisions/<request>/request.json - the request as received (intake).',
            '- decisions/<request>/receipts.json - the signed receipts for the intake, the decision and any disposal.',
            '- decisions/<request>/linked-data.jsonld - the record as RiC-O with PROV-O.',
            '- manifest.json - SHA-256 of every other file; public-key.json - the signing key; verify.php and lib/ - the offline verifier.', '',
            '## How to verify', '',
            'With PHP 8.1 or later (sodium extension), unpack the bundle and run `php verify.php` in its folder. No network or database is needed. It checks every file against manifest.json, recomputes each receipt hash from its canonical form (RFC 8785) and verifies its Ed25519 signature, and checks that each decision record hashes to the value its signed receipt carries. It ends with RESULT: VERIFIED.', '',
            'Each receipt also carries the hash of the receipt before it in the install\'s chain (prev_hash). The continuity of the whole chain is checked on the Heratio server with `php artisan decision-records:verify-chain`.', '',
            'Making or auditing the decisions themselves, and legal advice, are outside what this bundle provides.',
        ])."\n";
    }

    private function folderName(object $request): string
    {
        $code = (string) DB::table('decision_system')->where('id', $request->system_id)->value('code');

        return $code.'-'.(trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $request->request_ref), '-') ?: (string) $request->id);
    }

    private function json(mixed $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
    }
}
