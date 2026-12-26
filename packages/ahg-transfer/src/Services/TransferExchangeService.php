<?php

/**
 * heratio#1855 - the manifest and decision exchange format, as a file and over
 * the API, so a department running its own Heratio or another records system
 * can submit offers and receive decisions.
 *
 * Manifest (JSON, format heratio-transfer-manifest/1):
 *   {"format": "heratio-transfer-manifest/1", "body": "<body code>",
 *    "destination": "<destination code>", "reference": "<department's own ref>",
 *    "title": "...", "description": "...", "custodial_history": "...",
 *    "rights_statement": "...", "disposal_authority": "...",
 *    "lines": [{"reference", "title", "dates", "extent", "format",
 *               "disposal_authority", "schedule_code", "access_restrictions",
 *               "condition", "record_id"}]}
 * A CSV manifest carries the lines only, one per row, with those column names
 * in the header row; the offer details come from the form.
 *
 * Decision (JSON, format heratio-transfer-decision/1): the offer, its status
 * and per line the decision, the reason, who decided and when, and what
 * happened to a line not taken on.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferExchangeService
{
    public const MANIFEST_FORMAT = 'heratio-transfer-manifest/1';

    public const DECISION_FORMAT = 'heratio-transfer-decision/1';

    /** Exchange name => line column. */
    private const LINE_MAP = ['reference' => 'reference', 'title' => 'title', 'dates' => 'date_range', 'extent' => 'extent', 'format' => 'format',
        'disposal_authority' => 'disposal_authority', 'schedule_code' => 'schedule_code', 'access_restrictions' => 'access_restrictions',
        'condition' => 'condition_note', 'record_id' => 'information_object_id'];

    public function __construct(private TransferOfferService $offers) {}

    /** A JSON manifest document as submit() input. Body and destination are given by code. */
    public function fromManifest(array $doc): array
    {
        if (($doc['format'] ?? self::MANIFEST_FORMAT) !== self::MANIFEST_FORMAT) {
            throw ValidationException::withMessages(['format' => __('Unknown manifest format.')]);
        }
        $data = [
            'body_id' => ! empty($doc['body']) ? DB::table('transfer_body')->where('code', (string) $doc['body'])->value('id') : null,
            'destination_id' => ! empty($doc['destination']) ? DB::table('transfer_destination')->where('code', (string) $doc['destination'])->value('id') : null,
            'external_reference' => $doc['reference'] ?? null,
            'lines' => $this->lines((array) ($doc['lines'] ?? [])),
        ];
        foreach (['title', 'description', 'custodial_history', 'rights_statement', 'disposal_authority'] as $f) {
            $data[$f] = $doc[$f] ?? null;
        }
        if (! empty($doc['destination']) && ! $data['destination_id']) {
            throw ValidationException::withMessages(['destination' => __('Unknown destination code.')]);
        }

        return $data;
    }

    /** Lines from an uploaded file: JSON manifest (lines taken from it) or CSV with a header row. */
    public function linesFromFile(string $path): array
    {
        $text = (string) file_get_contents($path);
        $json = json_decode($text, true);
        if (is_array($json)) {
            return $this->lines((array) ($json['lines'] ?? $json));
        }
        $rows = array_map('str_getcsv', preg_split('/\r\n|\n|\r/', trim($text)) ?: []);
        $head = array_map(fn ($h) => strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $lines = [];
        foreach ($rows as $r) {
            if (count(array_filter($r, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $lines[] = array_combine($head, array_pad(array_slice($r, 0, count($head)), count($head), null));
        }

        return $this->lines($lines);
    }

    private function lines(array $rows): array
    {
        $out = [];
        foreach ($rows as $r) {
            if (! is_array($r)) {
                continue;
            }
            $line = [];
            foreach (self::LINE_MAP as $from => $to) {
                $line[$to] = $r[$from] ?? $r[$to] ?? null;
            }
            $out[] = $line;
        }

        return $out;
    }

    /** The decision document for the department. */
    public function decision(int $offerId): array
    {
        $o = $this->offers->find($offerId);
        $decisions = $this->offers->decisions();
        $reasons = $this->offers->reasons();

        return [
            'format' => self::DECISION_FORMAT,
            'reference' => $o->reference,
            'external_reference' => $o->external_reference,
            'body' => $o->body_code,
            'destination' => $o->destination_code,
            'status' => $o->status,
            'status_label' => $this->offers->statuses()[$o->status] ?? $o->status,
            'decided_at' => $o->decided_at,
            'transfer_due' => $o->transfer_due,
            'accession_id' => $o->accession_id,
            'lines' => array_map(fn ($l) => [
                'line_no' => (int) $l->line_no, 'reference' => $l->reference, 'title' => $l->title,
                'decision' => $o->status === 'submitted' ? null : $l->decision,
                'decision_label' => $o->status === 'submitted' ? null : ($decisions[$l->decision] ?? $l->decision),
                'reason' => $l->reason, 'reason_label' => $l->reason ? ($reasons[$l->reason] ?? $l->reason) : null,
                'note' => $l->reason_note, 'decided_by' => $l->decided_by_name, 'decided_at' => $l->decided_at,
                'department_answer' => $l->department_answer, 'returned' => $l->return_note, 'disposal_action_id' => $l->disposal_action_id,
            ], $this->offers->lines($offerId)),
        ];
    }
}
