<?php

/*
 * heratio#1800 - the handover document both sides sign when items change hands:
 * for a loan, or for an artwork placement (an approved artwork request,
 * including an external Request to Exhibit). The document is drawn from the
 * record (items, place, dates, responsible person, conditions, insurance, the
 * latest condition report); what was signed is kept as a snapshot with the
 * scanned signed copy, once when the items go out and once when they return.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgLoan\Services;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HandoverService
{
    public const TYPES = ['loan', 'placement'];

    public const DIRECTIONS = ['out', 'return'];

    /** Loan statuses at which loaned-out items leave the building. */
    public const LOAN_LEAVES_AT = 'dispatched';

    /**
     * Everything the document shows, from the record as it is now. Null when
     * there is no such loan or placement.
     *
     * @return array{type:string,id:int,number:string,title:string,place:string,responsible:string,from:?string,to:?string,conditions:string,insurance:string,leaves:bool,url:string,items:list<array>}|null
     */
    public static function subject(string $type, int $id): ?array
    {
        if ($type === 'loan') {
            $loan = DB::table('ahg_loan')->where('id', $id)->first();
            if (! $loan) {
                return null;
            }
            $items = DB::table('ahg_loan_object')->where('loan_id', $id)->orderBy('id')
                ->get(['information_object_id as id', 'object_identifier as identifier', 'object_title as title'])->all();
            $insurance = trim(implode(' ', array_filter([$loan->insurance_type, $loan->insurance_provider, $loan->insurance_policy_number ? 'policy '.$loan->insurance_policy_number : null])));

            return self::withItems([
                'type' => 'loan', 'id' => $id, 'number' => (string) $loan->loan_number, 'title' => (string) $loan->title,
                'place' => trim(implode(', ', array_filter([$loan->partner_institution, $loan->partner_address]))),
                'responsible' => trim(implode(' ', array_filter([$loan->partner_contact_name, $loan->partner_contact_phone]))),
                'from' => $loan->start_date, 'to' => $loan->end_date,
                'conditions' => (string) ($loan->notes ?? ''),
                'insurance' => $insurance,
                'leaves' => $loan->loan_type === 'out',
                'url' => route('loan.show', $id),
            ], $items);
        }

        if ($type === 'placement') {
            $r = DB::table('artwork_request')->where('id', $id)->first();
            if (! $r) {
                return null;
            }
            $items = DB::table('artwork_request_object')->where('request_id', $id)->whereIn('status', ['approved', 'issued', 'returned'])
                ->orderBy('id')->get(['information_object_id as id', 'object_identifier as identifier', 'object_title as title'])->all();
            $external = ($r->origin ?? 'internal') === 'external';

            return self::withItems([
                'type' => 'placement', 'id' => $id, 'number' => (string) $r->request_number,
                'title' => $external ? __('Request to Exhibit') : __('Artwork placement'),
                'place' => trim(implode(', ', array_filter([$r->placement_address ?? null, $r->placement_building, $r->placement_floor, $r->placement_room]))),
                'responsible' => (string) (($r->placement_responsible ?? null) ?: ($r->placement_occupant ?: $r->requester_name)),
                'from' => $r->requested_from, 'to' => $r->requested_to,
                'conditions' => self::conditionsText($r->conditions_json ?? null),
                'insurance' => (string) (json_decode((string) ($r->conditions_json ?? ''), true)['insurance'] ?? ''),
                'leaves' => $external,
                'url' => route('artwork-request.view', ['id' => $id]),
            ], $items);
        }

        return null;
    }

    /** The answers to the Request to Exhibit conditions, one line each. */
    public static function conditionsText(?string $json): string
    {
        $answers = json_decode((string) $json, true) ?: [];
        $labels = class_exists(\AhgArtworkRequest\Services\ArtworkRequestService::class)
            ? \AhgArtworkRequest\Services\ArtworkRequestService::conditionOptions() : [];
        $lines = [];
        foreach ($answers as $code => $answer) {
            if (trim((string) $answer) !== '') {
                $lines[] = ($labels[$code] ?? $code).': '.$answer;
            }
        }

        return implode("\n", $lines);
    }

    private static function withItems(array $subject, array $items): array
    {
        $subject['items'] = array_map(function ($item) {
            $condition = self::latestCondition((int) $item->id);

            return [
                'id' => (int) $item->id,
                'identifier' => (string) ($item->identifier ?? ''),
                'title' => (string) ($item->title ?: '#'.$item->id),
                'condition' => $condition,
                'thumbnail' => self::thumbnail((int) $item->id),
            ];
        }, $items);

        return $subject;
    }

    /** The newest condition report of an item: rating, summary, date. */
    public static function latestCondition(int $objectId): ?array
    {
        $row = DB::table('condition_report')->where('information_object_id', $objectId)
            ->orderByDesc('assessment_date')->orderByDesc('id')->first(['overall_rating', 'summary', 'assessment_date']);

        return $row ? ['rating' => (string) $row->overall_rating, 'summary' => (string) $row->summary, 'date' => (string) $row->assessment_date] : null;
    }

    /** Path of the item's thumbnail under /uploads, or null. */
    private static function thumbnail(int $objectId): ?string
    {
        $master = DB::table('digital_object')->where('object_id', $objectId)->whereNull('parent_id')->value('id');
        if (! $master) {
            return null;
        }
        $thumb = DB::table('digital_object')->where('parent_id', $master)->where('usage_id', 142)->first(['path', 'name']);

        return $thumb ? rtrim((string) $thumb->path, '/').'/'.$thumb->name : null;
    }

    /**
     * Whether items must not be marked as handed over until the document is
     * signed (or a reason is recorded): always when they leave the institution
     * (an outgoing loan, an external Request to Exhibit); for internal
     * placements only when the site setting says so.
     */
    public static function required(array $subject): bool
    {
        return $subject['leaves'] || AhgSettingsService::getBool('artwork_handover_required_internal', false);
    }

    public static function satisfied(string $type, int $id, string $direction = 'out'): bool
    {
        return DB::table('ahg_loan_handover')->where('subject_type', $type)->where('subject_id', $id)
            ->where('direction', $direction)->whereIn('status', ['signed', 'waived'])->exists();
    }

    /** @return list<object> */
    public static function forSubject(string $type, int $id): array
    {
        return DB::table('ahg_loan_handover')->where('subject_type', $type)->where('subject_id', $id)->orderBy('id')->get()->all();
    }

    /**
     * Record the signed document: names and dates of both sides, condition
     * remarks per item, and the scanned signed copy.
     */
    public static function sign(string $type, int $id, string $direction, array $data, UploadedFile $file, ?int $userId): int
    {
        $subject = self::subject($type, $id) ?? throw new \InvalidArgumentException('No such loan or placement.');
        if ($type === 'loan' && $direction === 'out' && AhgSettingsService::getBool('artwork_exhibit_require_loan_agreement', false)
            && ! DB::table('ahg_loan_document')->where('loan_id', $id)->where('document_type', 'agreement')->exists()) {
            throw ValidationException::withMessages(['signed_copy' => __('Upload the signed loan agreement to the loan first: this site requires one before a handover.')]);
        }
        if ($direction === 'return' && ! self::satisfied($type, $id, 'out')) {
            throw ValidationException::withMessages(['signed_copy' => __('The handover when the items went out has not been recorded yet.')]);
        }

        $items = array_map(fn ($item) => [
            'id' => $item['id'], 'identifier' => $item['identifier'], 'title' => $item['title'],
            'condition' => $item['condition'],
            'remarks' => trim((string) ($data['remarks'][$item['id']] ?? '')),
        ], $subject['items']);

        $relDir = 'handover/'.$type.'-'.$id;
        $dir = LoanService::documentsRoot().'/'.$relDir;
        if (! is_dir($dir)) {
            mkdir($dir, 0770, true);
        }
        $extension = strtolower(preg_replace('/[^A-Za-z0-9]/', '', (string) $file->getClientOriginalExtension()));
        $stored = 'handover_'.$direction.'_'.bin2hex(random_bytes(8)).($extension !== '' ? '.'.$extension : '');
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $name = mb_substr((string) $file->getClientOriginalName(), 0, 255);
        $file->move($dir, $stored);

        $handoverId = (int) DB::table('ahg_loan_handover')->insertGetId([
            'subject_type' => $type, 'subject_id' => $id, 'direction' => $direction, 'status' => 'signed',
            'items_json' => json_encode($items, JSON_UNESCAPED_UNICODE),
            'place' => $subject['place'], 'responsible' => $subject['responsible'],
            'period' => trim(($subject['from'] ?? '').' - '.($subject['to'] ?? ''), ' -'),
            'conditions' => trim($subject['conditions']."\n".$subject['insurance']),
            'handed_by_name' => $data['handed_by_name'], 'handed_by_date' => $data['handed_by_date'],
            'received_by_name' => $data['received_by_name'], 'received_by_date' => $data['received_by_date'],
            'file_path' => $relDir.'/'.$stored, 'file_name' => $name, 'mime_type' => $mime,
            'recorded_by' => $userId, 'created_at' => now(),
        ]);

        // On a loan the signed copy is also one of the loan's documents.
        if ($type === 'loan') {
            DB::table('ahg_loan_document')->insert([
                'loan_id' => $id, 'document_type' => 'handover_'.$direction, 'file_path' => $relDir.'/'.$stored,
                'file_name' => $name, 'mime_type' => $mime, 'file_size' => filesize($dir.'/'.$stored),
                'description' => $direction === 'out' ? __('Signed handover document') : __('Signed return document'),
                'uploaded_by' => $userId, 'created_at' => now(),
            ]);
        }
        self::log($type, $id, $direction === 'out' ? 'Handover document signed by '.$data['handed_by_name'].' and '.$data['received_by_name'] : 'Return document signed by '.$data['handed_by_name'].' and '.$data['received_by_name'], $userId);

        return $handoverId;
    }

    /** Record why items went out without a signed document. */
    public static function waive(string $type, int $id, string $direction, string $reason, ?int $userId): int
    {
        $handoverId = (int) DB::table('ahg_loan_handover')->insertGetId([
            'subject_type' => $type, 'subject_id' => $id, 'direction' => $direction, 'status' => 'waived',
            'waiver_reason' => mb_substr(trim($reason), 0, 2000), 'recorded_by' => $userId, 'created_at' => now(),
        ]);
        self::log($type, $id, 'Handed over without a signed document: '.trim($reason), $userId);

        return $handoverId;
    }

    /** Absolute path of a signed copy, inside the loan documents folder only. */
    public static function file(int $handoverId): ?array
    {
        $row = DB::table('ahg_loan_handover')->where('id', $handoverId)->first();
        if (! $row || ! $row->file_path) {
            return null;
        }
        $root = realpath(LoanService::documentsRoot());
        $real = realpath(LoanService::documentsRoot().'/'.$row->file_path);
        if ($root === false || $real === false || ! str_starts_with($real, $root.'/') || ! is_file($real)) {
            return null;
        }

        return ['path' => $real, 'name' => (string) $row->file_name, 'mime' => (string) $row->mime_type, 'row' => $row];
    }

    private static function log(string $type, int $id, string $detail, ?int $userId): void
    {
        if ($type === 'placement' && class_exists(\AhgArtworkRequest\Services\ArtworkRequestService::class)) {
            \AhgArtworkRequest\Services\ArtworkRequestService::log($id, 'note', null, $detail, $userId);
        } elseif ($type === 'loan') {
            DB::table('ahg_loan_history')->insert(['loan_id' => $id, 'action' => 'handover', 'details' => json_encode(['note' => $detail], JSON_UNESCAPED_UNICODE), 'user_id' => $userId, 'created_at' => now()]);
        }
    }
}
