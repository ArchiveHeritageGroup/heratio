<?php

/**
 * heratio#1855 - offer before transfer, and item-level selection.
 *
 * A transferring body submits a manifest as an offer, with no files. The
 * archive marks every line take on, do not take on, or query; "do not take on"
 * needs a reason (Dropdown Manager, accession_offer_reason, shared with
 * heratio#1849) and keeps who decided and when. Sending the decision records
 * the appraisal as an offer outcome (heratio#1849) and returns the lines not
 * taken on to the department's disposal queue, so no line is left without a
 * decision.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Services;

use AhgCore\Support\DropdownOptions;
use AhgTransfer\Support\TransferAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransferOfferService
{
    public const LINE_FIELDS = ['reference', 'title', 'date_range', 'extent', 'format', 'disposal_authority', 'schedule_code', 'access_restrictions', 'condition_note', 'information_object_id', 'disposal_class_id'];

    public function decisions(): array
    {
        return DropdownOptions::known('transfer_line_decision', ['take' => 'Take on', 'decline' => 'Do not take on', 'query' => 'Query']);
    }

    public function statuses(): array
    {
        return DropdownOptions::resolve('transfer_offer_status', ['submitted' => 'Submitted', 'decided' => 'Selection sent', 'packaged' => 'Packaged', 'transmitted' => 'Transferred', 'received' => 'Received', 'receipt_closed' => 'Receipt closed', 'ingested' => 'Ingested', 'withdrawn' => 'Withdrawn']);
    }

    public function reasons(): array
    {
        return DropdownOptions::resolve('accession_offer_reason', ['other' => 'Other (see note)']);
    }

    public function bodies(?array $ids = null): array
    {
        return DB::table('transfer_body')->where('is_active', 1)->when($ids !== null, fn ($q) => $q->whereIn('id', $ids ?: [0]))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    public function destinations(): array
    {
        return DB::table('transfer_destination')->where('is_active', 1)->orderBy('name')->pluck('name', 'id')->all();
    }

    public function find(int $id): ?object
    {
        return DB::table('transfer_offer as o')
            ->join('transfer_body as b', 'b.id', '=', 'o.body_id')
            ->leftJoin('transfer_destination as d', 'd.id', '=', 'o.destination_id')
            ->leftJoin('user as u', 'u.id', '=', 'o.decided_by')
            ->where('o.id', $id)
            ->select('o.*', 'b.name as body_name', 'b.code as body_code', 'b.actor_id as body_actor_id', 'd.name as destination_name',
                'd.code as destination_code', 'd.packager', 'd.repository_id', 'u.username as decided_by_name')
            ->first();
    }

    public function findByReference(string $ref): ?object
    {
        $id = DB::table('transfer_offer')->where('reference', $ref)->value('id');

        return $id ? $this->find((int) $id) : null;
    }

    /** @return array<int,object> */
    public function lines(int $offerId, ?string $decision = null): array
    {
        return DB::table('transfer_offer_line as l')->leftJoin('user as u', 'u.id', '=', 'l.decided_by')
            ->where('l.offer_id', $offerId)->when($decision, fn ($q) => $q->where('l.decision', $decision))
            ->orderBy('l.line_no')->select('l.*', 'u.username as decided_by_name')->get()->all();
    }

    /** Offers visible to a user: every offer for archive staff, their bodies' offers for an officer. */
    public function search(?int $userId, array $f = [], int $perPage = 30)
    {
        $ids = TransferAccess::bodyIds($userId);

        return DB::table('transfer_offer as o')->join('transfer_body as b', 'b.id', '=', 'o.body_id')
            ->leftJoin('transfer_destination as d', 'd.id', '=', 'o.destination_id')
            ->when($ids !== null, fn ($q) => $q->whereIn('o.body_id', $ids ?: [0]))
            ->when(! empty($f['status']), fn ($q) => $q->where('o.status', $f['status']))
            ->when(! empty($f['body_id']), fn ($q) => $q->where('o.body_id', (int) $f['body_id']))
            ->select('o.*', 'b.name as body_name', 'd.name as destination_name',
                DB::raw('(SELECT COUNT(*) FROM transfer_offer_line l WHERE l.offer_id = o.id) as line_count'))
            ->orderByDesc('o.id')->paginate($perPage)->withQueryString();
    }

    public function nextReference(): string
    {
        $prefix = 'TRF-'.date('Y').'-';
        $last = DB::table('transfer_offer')->where('reference', 'like', $prefix.'%')->orderByDesc('reference')->value('reference');

        return $prefix.str_pad((string) ($last ? ((int) substr($last, strlen($prefix))) + 1 : 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Submit a manifest as an offer. $data: body_id, destination_id, title,
     * description, custodial_history, rights_statement, disposal_authority,
     * external_reference, lines[] (reference and title required per line).
     */
    public function submit(array $data, ?int $userId, string $channel = 'portal'): int
    {
        $errors = [];
        if (empty($data['body_id']) || ! DB::table('transfer_body')->where('id', (int) $data['body_id'])->where('is_active', 1)->exists()) {
            $errors['body_id'] = __('Choose the transferring body.');
        }
        if (! empty($data['destination_id']) && ! DB::table('transfer_destination')->where('id', (int) $data['destination_id'])->where('is_active', 1)->exists()) {
            $errors['destination_id'] = __('Choose a destination archive.');
        }
        if (trim((string) ($data['title'] ?? '')) === '') {
            $errors['title'] = __('Give the offer a title.');
        }
        $lines = array_values(array_filter((array) ($data['lines'] ?? []), fn ($l) => is_array($l) && trim(implode('', array_map('strval', array_filter($l, 'is_scalar')))) !== ''));
        if (! $lines) {
            $errors['lines'] = __('The manifest has no lines.');
        }
        foreach ($lines as $i => $l) {
            if (trim((string) ($l['reference'] ?? '')) === '' || trim((string) ($l['title'] ?? '')) === '') {
                $errors['lines.'.$i] = __('Line :n needs a reference and a title.', ['n' => $i + 1]);
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return DB::transaction(function () use ($data, $lines, $userId, $channel) {
            $now = now();
            $destinationId = ! empty($data['destination_id']) ? (int) $data['destination_id'] : DB::table('transfer_destination')->where('is_active', 1)->orderBy('id')->value('id');
            $id = (int) DB::table('transfer_offer')->insertGetId([
                'reference' => $this->nextReference(),
                'external_reference' => $this->str($data['external_reference'] ?? null, 100),
                'body_id' => (int) $data['body_id'],
                'destination_id' => $destinationId,
                'title' => $this->str($data['title'], 500),
                'description' => $data['description'] ?? null,
                'custodial_history' => $data['custodial_history'] ?? null,
                'rights_statement' => $data['rights_statement'] ?? null,
                'disposal_authority' => $this->str($data['disposal_authority'] ?? null, 255),
                'status' => 'submitted', 'channel' => $channel,
                'submitted_by' => $userId, 'submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            foreach ($lines as $i => $l) {
                $row = ['offer_id' => $id, 'line_no' => $i + 1, 'created_at' => $now, 'updated_at' => $now];
                foreach (self::LINE_FIELDS as $f) {
                    $row[$f] = in_array($f, ['information_object_id', 'disposal_class_id'], true)
                        ? (! empty($l[$f]) ? (int) $l[$f] : null)
                        : $this->str($l[$f] ?? null, in_array($f, ['access_restrictions', 'condition_note'], true) ? 65535 : 255);
                }
                $row['title'] = $this->str($l['title'], 1000);
                DB::table('transfer_offer_line')->insert($row);
            }
            $this->openAppraisalRecord($id, $userId);

            return $id;
        });
    }

    /** Mark one line. A line not taken on needs a reason; who and when are kept. */
    public function decideLine(int $lineId, array $data, ?int $userId): object
    {
        $line = DB::table('transfer_offer_line')->where('id', $lineId)->first();
        $offer = $line ? DB::table('transfer_offer')->where('id', $line->offer_id)->first() : null;
        if (! $offer) {
            throw new \InvalidArgumentException('No such manifest line.');
        }
        $decision = (string) ($data['decision'] ?? '');
        $errors = [];
        if (! array_key_exists($decision, $this->decisions())) {
            $errors['decision'] = __('Choose take on, do not take on, or query.');
        }
        if ($decision === 'decline' && (empty($data['reason']) || ! array_key_exists($data['reason'], $this->reasons()))) {
            $errors['reason'] = __('A reason is required for a line not taken on.');
        }
        if ($decision === 'query' && trim((string) ($data['reason_note'] ?? '')) === '') {
            $errors['reason_note'] = __('Say what the query is.');
        }
        $reopen = $offer->status === 'decided' && $line->decision === 'query';
        if ($offer->status !== 'submitted' && ! $reopen) {
            $errors['decision'] = __('The selection has been sent; only a line under query can still be decided.');
        }
        if (! $userId) {
            $errors['decided_by'] = __('The decision-maker is required.');
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        DB::table('transfer_offer_line')->where('id', $lineId)->update([
            'decision' => $decision,
            'reason' => $decision === 'decline' ? $data['reason'] : null,
            'reason_note' => $data['reason_note'] ?? null,
            'decided_by' => $userId, 'decided_at' => now(), 'updated_at' => now(),
        ]);
        if ($reopen && $decision === 'decline') {
            app(TransferDisposalReturn::class)->returnLines($offer, [DB::table('transfer_offer_line')->where('id', $lineId)->first()], $userId);
        }

        return DB::table('transfer_offer_line')->where('id', $lineId)->first();
    }

    /** The department answers a query on a line. */
    public function answerQuery(int $lineId, string $answer, ?int $userId): void
    {
        $line = DB::table('transfer_offer_line')->where('id', $lineId)->first();
        if (! $line || $line->decision !== 'query') {
            throw ValidationException::withMessages(['answer' => __('Only a line under query can be answered.')]);
        }
        if (trim($answer) === '') {
            throw ValidationException::withMessages(['answer' => __('Write the answer.')]);
        }
        DB::table('transfer_offer_line')->where('id', $lineId)->update(['department_answer' => $answer, 'updated_at' => now()]);
    }

    /**
     * Send the selection back to the department. Every line needs a decision.
     * Lines not taken on go back to the disposal queue.
     */
    public function sendDecision(int $offerId, ?int $userId): object
    {
        $offer = DB::table('transfer_offer')->where('id', $offerId)->first();
        if (! $offer || $offer->status !== 'submitted') {
            throw ValidationException::withMessages(['offer' => __('This offer is not waiting for a selection.')]);
        }
        $open = DB::table('transfer_offer_line')->where('offer_id', $offerId)->whereNull('decision')->pluck('line_no')->all();
        if ($open) {
            throw ValidationException::withMessages(['lines' => __('Every line needs a decision. Undecided: :lines.', ['lines' => implode(', ', $open)])]);
        }
        $days = (int) (DB::table('ahg_settings')->where('setting_key', 'transfer_due_days')->value('setting_value') ?: 90);

        DB::transaction(function () use ($offer, $userId, $days) {
            DB::table('transfer_offer')->where('id', $offer->id)->update([
                'status' => 'decided', 'decided_by' => $userId, 'decided_at' => now(),
                'transfer_due' => now()->addDays($days)->toDateString(), 'updated_at' => now(),
            ]);
            app(TransferDisposalReturn::class)->returnLines($offer, $this->lines((int) $offer->id, 'decline'), $userId);
            $this->recordAppraisal($offer, $userId);
        });

        return $this->find($offerId);
    }

    /** heratio#1849: the offer is an appraisal record before anything is decided. */
    private function openAppraisalRecord(int $offerId, ?int $userId): void
    {
        if (! class_exists(\AhgAccessionManage\Services\OfferService::class) || ! \Illuminate\Support\Facades\Schema::hasTable('accession_offer')) {
            return;
        }
        $o = $this->find($offerId);
        $count = DB::table('transfer_offer_line')->where('offer_id', $offerId)->count();
        $aid = (new \AhgAccessionManage\Services\OfferService(app()->getLocale()))->create([
            'offered_by' => $o->body_name,
            'description' => __('Transfer offer :ref: :title', ['ref' => $o->reference, 'title' => $o->title]),
            'extent' => trans_choice(':count manifest line|:count manifest lines', $count, ['count' => $count]),
            'date_offered' => now()->toDateString(),
        ], $userId);
        DB::table('transfer_offer')->where('id', $offerId)->update(['accession_offer_id' => $aid]);
    }

    /** heratio#1849: the selection as the offer's outcome, with the most frequent reason. */
    private function recordAppraisal(object $offer, ?int $userId): void
    {
        if (! $offer->accession_offer_id || ! class_exists(\AhgAccessionManage\Services\OfferService::class)) {
            return;
        }
        $counts = DB::table('transfer_offer_line')->where('offer_id', $offer->id)->groupBy('decision')->selectRaw('decision, COUNT(*) as n')->pluck('n', 'decision')->all();
        $take = (int) ($counts['take'] ?? 0);
        $total = array_sum($counts);
        $outcome = $take === $total ? 'accepted' : ($take === 0 && ! isset($counts['query']) ? 'declined' : 'accepted_part');
        $reason = DB::table('transfer_offer_line')->where('offer_id', $offer->id)->where('decision', 'decline')
            ->groupBy('reason')->orderByRaw('COUNT(*) DESC')->value('reason');
        $reasons = $this->reasons();
        $data = [
            'outcome' => $outcome, 'decided_by' => $userId, 'make_accession' => false,
            'reason' => $outcome === 'accepted' ? null : ($reason ?: (isset($reasons['other']) ? 'other' : array_key_first($reasons))),
            'reason_note' => __(':take of :total lines taken on, :decline not taken on, :query under query.', [
                'take' => $take, 'total' => $total, 'decline' => (int) ($counts['decline'] ?? 0), 'query' => (int) ($counts['query'] ?? 0)]),
        ];
        (new \AhgAccessionManage\Services\OfferService(app()->getLocale()))->decide((int) $offer->accession_offer_id, $data, $userId);
    }

    private function str($v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
