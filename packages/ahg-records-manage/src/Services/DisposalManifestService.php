<?php

/**
 * DisposalManifestService - the list of records sent to an approving authority.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgRecordsManage\Services;

use AhgCore\Support\I18nFallback;
use AhgRecordsManage\Services\Concerns\WritesDisposalAuditLog;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Records past their disposal date are put on a numbered manifest, the manifest
 * is sent to the authority (a national archives, for example), and its answer is
 * recorded per record: approved, refused or held back, with the disposal
 * authority number. Each approved record becomes an ordinary disposal action,
 * so legal holds and separation of duties apply exactly as they do elsewhere.
 * The authority is free text: nothing here is specific to one country.
 */
class DisposalManifestService
{
    use WritesDisposalAuditLog;

    /** Actions an outside authority approves. */
    public const ACTIONS = ['destroy', 'transfer_archives', 'transfer_external'];

    /** Manifests whose records may not be put forward a second time. */
    private const OPEN = ['draft', 'submitted'];

    /** Actions that are not finished. */
    private const OPEN_ACTIONS = ['pending', 'recommended', 'approved', 'cleared'];

    public function __construct(private DisposalWorkflowService $workflow, private DisposalExecutionService $execution) {}

    /** Is the record on a manifest that still waits for its decision? */
    public static function openManifestFor(int $ioId): ?object
    {
        if (! Schema::hasTable('rm_disposal_manifest_item')) {
            return null;
        }

        return DB::table('rm_disposal_manifest_item as i')->join('rm_disposal_manifest as m', 'm.id', '=', 'i.manifest_id')
            ->where('i.information_object_id', $ioId)
            ->where(fn ($q) => $q->whereIn('m.status', self::OPEN)->orWhere(fn ($q) => $q->where('m.status', 'decided')->whereIn('i.decision', ['pending', 'held'])))
            ->whereIn('i.decision', ['pending', 'held'])
            ->first(['m.id', 'm.manifest_number', 'm.status']);
    }

    /** Records past their disposal date that may be put on a manifest, oldest first. */
    public function due(string $actionType, int $limit = 200): array
    {
        $rows = $this->dueQuery($actionType)->orderBy('due_date')->orderBy('io.id')->limit($limit)->get();
        foreach ($rows as $r) {
            $r->held = LegalHoldGuard::isHeld((int) $r->id);
            // A refusal brings the record back here, with the authority's reason.
            $r->last_refusal = DB::table('rm_disposal_manifest_item as i')->join('rm_disposal_manifest as m', 'm.id', '=', 'i.manifest_id')
                ->where('i.information_object_id', $r->id)->where('i.decision', 'refused')->orderByDesc('i.id')
                ->first(['m.manifest_number', 'i.decision_reason']);
        }

        return $rows->all();
    }

    public function countDue(string $actionType): int
    {
        return $this->dueQuery($actionType)->count();
    }

    private function dueQuery(string $actionType)
    {
        return DB::table('rm_record_disposal_class as rdc')
            ->join('rm_disposal_class as dc', 'dc.id', '=', 'rdc.disposal_class_id')
            ->join('rm_retention_schedule as rs', 'rs.id', '=', 'dc.retention_schedule_id')
            ->join('information_object as io', 'io.id', '=', 'rdc.information_object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', app()->getLocale()))
            ->where('dc.disposal_action', $actionType)
            ->whereRaw('COALESCE(rdc.override_disposal_date, rdc.calculated_disposal_date) <= ?', [now()->toDateString()])
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('rm_disposal_action as da')->whereColumn('da.information_object_id', 'io.id')
                ->where(fn ($q) => $q->whereIn('da.status', self::OPEN_ACTIONS)
                    ->orWhere(fn ($q) => $q->where('da.status', 'executed')->whereIn('da.action_type', self::ACTIONS))))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('rm_disposal_manifest_item as i')->join('rm_disposal_manifest as m', 'm.id', '=', 'i.manifest_id')
                ->whereColumn('i.information_object_id', 'io.id')->whereIn('i.decision', ['pending', 'held'])->whereIn('m.status', ['draft', 'submitted', 'decided']))
            ->select(['io.id', 'io.identifier', I18nFallback::col('ioi', 'title', 'title'), 'dc.id as class_id', 'dc.class_ref', 'dc.title as class_title', 'rs.schedule_ref',
                DB::raw('COALESCE(rdc.override_disposal_date, rdc.calculated_disposal_date) as due_date')]);
    }

    /** @throws \RuntimeException when nothing usable was selected */
    public function create(string $title, string $actionType, array $ioIds, int $userId, ?string $destination = null): int
    {
        if (! in_array($actionType, self::ACTIONS, true)) {
            throw new \RuntimeException(__('This action cannot be put on a manifest.'));
        }
        $ioIds = array_values(array_unique(array_map('intval', $ioIds)));

        return DB::transaction(function () use ($title, $actionType, $ioIds, $userId, $destination) {
            $rows = $this->dueQuery($actionType)->whereIn('io.id', $ioIds ?: [0])->get()->reject(fn ($r) => LegalHoldGuard::isHeld((int) $r->id))->unique('id');
            if ($rows->isEmpty()) {
                throw new \RuntimeException(__('None of the selected records can be put on a manifest. They may be on hold, not yet due, or already put forward.'));
            }
            $id = (int) DB::table('rm_disposal_manifest')->insertGetId([
                'manifest_number' => $this->nextNumber(), 'title' => $title, 'action_type' => $actionType, 'status' => 'draft',
                'transfer_destination' => $destination, 'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($rows as $r) {
                DB::table('rm_disposal_manifest_item')->insert(['manifest_id' => $id, 'information_object_id' => $r->id, 'disposal_class_id' => $r->class_id, 'decision' => 'pending'] + $this->describe($r));
            }
            $this->auditLog($userId, 'create', 'rm_disposal_manifest', $id, 'Disposal manifest created', ['records' => $rows->count(), 'action_type' => $actionType]);

            return $id;
        });
    }

    /** The columns a manifest line keeps, so it reads the same after the record is gone. */
    private function describe(object $r): array
    {
        $dates = DB::table('event as e')->leftJoin('event_i18n as ei', fn ($j) => $j->on('ei.id', '=', 'e.id')->where('ei.culture', app()->getLocale()))
            ->where('e.object_id', $r->id)->orderBy('e.id')->get(['ei.date', 'e.start_date', 'e.end_date'])
            ->map(fn ($e) => $e->date ?: trim(($e->start_date ?? '').($e->end_date && $e->end_date !== $e->start_date ? ' - '.$e->end_date : '')))->first(fn ($d) => $d !== '');

        return [
            'reference' => mb_substr((string) $r->identifier, 0, 255) ?: null,
            'title' => mb_substr((string) $r->title, 0, 1024),
            'record_dates' => $dates ? mb_substr($dates, 0, 255) : null,
            'class_ref' => mb_substr($r->class_ref.' - '.$r->class_title, 0, 255),
            'schedule_ref' => $r->schedule_ref,
            'due_date' => $r->due_date,
            'file_count' => DB::table('digital_object')->where('object_id', $r->id)->count(),
        ];
    }

    public function removeItem(int $manifestId, int $itemId, int $userId): bool
    {
        $m = $this->find($manifestId);
        if (! $m || $m->status !== 'draft') {
            return false;
        }
        $n = DB::table('rm_disposal_manifest_item')->where('id', $itemId)->where('manifest_id', $manifestId)->delete();
        if ($n) {
            $this->auditLog($userId, 'update', 'rm_disposal_manifest', $manifestId, 'Record removed from disposal manifest', ['item' => $itemId]);
        }

        return $n > 0;
    }

    /** Send: the list is refreshed once more, fixed, and given a checksum. */
    public function submit(int $manifestId, string $authorityName, int $userId): void
    {
        DB::transaction(function () use ($manifestId, $authorityName, $userId) {
            $m = $this->lock($manifestId, ['draft']);
            $items = $this->items($manifestId);
            if ($items === []) {
                throw new \RuntimeException(__('The manifest has no records.'));
            }
            foreach ($items as $i) {
                if (LegalHoldGuard::isHeld((int) $i->information_object_id)) {
                    throw new \RuntimeException(__('":title" is under a legal hold. Remove it from the manifest first.', ['title' => $i->title]));
                }
            }
            DB::table('rm_disposal_manifest')->where('id', $m->id)->update([
                'status' => 'submitted', 'authority_name' => $authorityName, 'submitted_by' => $userId, 'submitted_at' => now(),
                'content_hash' => $this->contentHash($items), 'updated_at' => now(),
            ]);
            $this->auditLog($userId, 'update', 'rm_disposal_manifest', (int) $m->id, 'Disposal manifest sent to the authority', ['authority' => $authorityName, 'records' => count($items)]);
        });
    }

    public function cancel(int $manifestId, int $userId, string $reason): void
    {
        DB::transaction(function () use ($manifestId, $userId, $reason) {
            $m = $this->lock($manifestId, self::OPEN);
            DB::table('rm_disposal_manifest')->where('id', $m->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
            $this->auditLog($userId, 'update', 'rm_disposal_manifest', (int) $m->id, 'Disposal manifest cancelled', ['reason' => $reason]);
        });
    }

    /**
     * Record the authority's answer. May be used again for records held back.
     *
     * @param  array<int,array{decision?:string,reason?:string,authority_number?:string}>  $decisions  by item id
     */
    public function decide(int $manifestId, ?string $authorityNumber, ?string $decisionDate, array $decisions, int $userId, ?UploadedFile $letter = null): int
    {
        $approved = 0;
        DB::transaction(function () use ($manifestId, $authorityNumber, $decisionDate, $decisions, $userId, $letter, &$approved) {
            $m = $this->lock($manifestId, ['submitted', 'decided']);
            if ((int) $m->submitted_by === $userId) {
                throw new \RuntimeException(__('Separation of duties: someone other than the person who sent the manifest must record the decision.'));
            }
            $authorityNumber = trim((string) $authorityNumber) ?: ($m->authority_number ?: null);
            $done = 0;
            foreach ($this->items($manifestId) as $item) {
                $d = $decisions[$item->id] ?? [];
                $decision = $d['decision'] ?? 'pending';
                if (! in_array($item->decision, ['pending', 'held'], true) || ! in_array($decision, ['approved', 'refused', 'held'], true)) {
                    continue; // already final, or no answer yet
                }
                $reason = trim((string) ($d['reason'] ?? '')) ?: null;
                $number = trim((string) ($d['authority_number'] ?? '')) ?: $authorityNumber;
                $update = ['decision' => $decision, 'decision_reason' => $reason, 'updated_at' => now()];
                if ($decision === 'refused' && $reason === null) {
                    throw new \RuntimeException(__('Enter the reason the authority refused ":title".', ['title' => $item->title]));
                }
                if ($decision === 'approved') {
                    if ($number === null) {
                        throw new \RuntimeException(__('Enter the disposal authority number before approving.'));
                    }
                    $update += ['authority_number' => $number, 'disposal_action_id' => $this->startAction($m, $item, $number, $userId)];
                    $approved++;
                }
                DB::table('rm_disposal_manifest_item')->where('id', $item->id)->update($update);
                $done++;
            }
            if ($done === 0) {
                throw new \RuntimeException(__('No decision was entered.'));
            }
            $letters = json_decode((string) $m->letters, true) ?: [];
            if ($letter) {
                $name = \Illuminate\Support\Str::random(24).'.'.strtolower($letter->guessExtension() ?: 'bin');
                $path = $letter->storeAs('records-disposal/'.$m->id, $name, 'local');
                if (! $path) {
                    throw new \RuntimeException(__('The letter could not be saved.'));
                }
                $letters[] = ['name' => mb_substr($letter->getClientOriginalName(), 0, 200), 'path' => $path, 'sha256' => hash_file('sha256', $letter->getRealPath()), 'by' => $userId, 'at' => now()->toDateTimeString()];
            }
            DB::table('rm_disposal_manifest')->where('id', $m->id)->update([
                'status' => 'decided', 'authority_number' => $authorityNumber, 'decision_date' => $decisionDate ?: $m->decision_date,
                'letters' => json_encode($letters), 'decided_by' => $userId, 'decided_at' => now(), 'updated_at' => now(),
            ]);
            $this->auditLog($userId, 'update', 'rm_disposal_manifest', (int) $m->id, 'Authority decision recorded', ['authority_number' => $authorityNumber, 'approved' => $approved, 'decided' => $done, 'letter' => $letter !== null]);
            $this->completeIfDone((int) $m->id);
        });

        return $approved;
    }

    /** An approved record becomes a disposal action, already approved under the authority number. */
    private function startAction(object $m, object $item, string $number, int $userId): int
    {
        $reason = __('Manifest :manifest, approved by :authority, disposal authority number :number', ['manifest' => $m->manifest_number, 'authority' => $m->authority_name, 'number' => $number]);
        $actionId = $this->workflow->initiateDisposal((int) $item->information_object_id, (int) $item->disposal_class_id, $m->action_type, (int) $m->submitted_by, $reason, (int) $m->id);
        DB::table('rm_disposal_action')->where('id', $actionId)->update(['manifest_id' => $m->id, 'authority_number' => $number, 'transfer_destination' => $m->transfer_destination]);
        if (! $this->workflow->approve($actionId, $userId, $reason)) {
            throw new \RuntimeException(__('":title" could not be approved.', ['title' => $item->title]));
        }

        return $actionId;
    }

    /** Legal clearance for every approved record on the manifest. @return array{0:int,1:int} cleared, not cleared */
    public function clearAll(int $manifestId, int $userId): array
    {
        [$ok, $no] = [0, 0];
        foreach ($this->actions($manifestId, 'approved') as $a) {
            $this->workflow->clearLegal((int) $a->id, $userId) ? $ok++ : $no++;
        }

        return [$ok, $no];
    }

    /**
     * Carry out the cleared records, for at most $seconds, so a long manifest is
     * done in several presses instead of one request that times out.
     *
     * @return array{done:int, left:int, errors:list<string>}
     */
    public function executeAll(int $manifestId, int $userId, int $seconds = 40): array
    {
        $m = $this->find($manifestId);
        $until = microtime(true) + $seconds;
        [$done, $errors] = [0, []];
        foreach ($this->actions($manifestId, 'cleared') as $a) {
            if (microtime(true) > $until) {
                break;
            }
            $r = $m->action_type === 'destroy'
                ? $this->execution->executeDestroy((int) $a->id, $userId)
                : $this->execution->executeTransfer((int) $a->id, (string) ($m->transfer_destination ?: $m->authority_name), $userId);
            if ($r['success'] ?? false) {
                $done++;
            } else {
                $errors[] = __('Action #:id: :error', ['id' => $a->id, 'error' => $r['error'] ?? __('Execution failed.')]);
            }
        }
        $this->completeIfDone($manifestId);

        return ['done' => $done, 'left' => count($this->actions($manifestId, 'cleared')), 'errors' => $errors];
    }

    /** Records can also be executed one by one from their own page, so the manifest page checks too. */
    public function completeIfDone(int $manifestId): void
    {
        $open = DB::table('rm_disposal_manifest_item as i')->leftJoin('rm_disposal_action as da', 'da.id', '=', 'i.disposal_action_id')
            ->where('i.manifest_id', $manifestId)
            ->where(fn ($q) => $q->whereIn('i.decision', ['pending', 'held'])->orWhereIn('da.status', self::OPEN_ACTIONS))->exists();
        if (! $open) {
            DB::table('rm_disposal_manifest')->where('id', $manifestId)->where('status', 'decided')->update(['status' => 'completed', 'updated_at' => now()]);
        }
    }

    private function actions(int $manifestId, string $status): array
    {
        return DB::table('rm_disposal_action')->where('manifest_id', $manifestId)->where('status', $status)->orderBy('id')->get(['id'])->all();
    }

    public function find(int $id): ?object
    {
        return DB::table('rm_disposal_manifest')->where('id', $id)->first();
    }

    public function items(int $manifestId): array
    {
        return DB::table('rm_disposal_manifest_item as i')->leftJoin('rm_disposal_action as da', 'da.id', '=', 'i.disposal_action_id')
            ->leftJoin('destruction_certificate as c', 'c.id', '=', 'da.certificate_id')
            ->where('i.manifest_id', $manifestId)->orderBy('i.id')->get(['i.*', 'da.status as action_status', 'c.certificate_number'])->all();
    }

    public function paginate(?string $status)
    {
        return DB::table('rm_disposal_manifest as m')->when($status, fn ($q) => $q->where('m.status', $status))
            ->orderByDesc('m.id')->select(['m.*', DB::raw('(SELECT COUNT(*) FROM rm_disposal_manifest_item i WHERE i.manifest_id = m.id) as records')])
            ->paginate(25)->withQueryString();
    }

    /** The authority used last, offered as the default. */
    public function lastAuthority(): ?string
    {
        return DB::table('rm_disposal_manifest')->whereNotNull('authority_name')->orderByDesc('submitted_at')->value('authority_name');
    }

    /** The checksum of the list as sent; anything changed later no longer matches it. */
    public function contentHash(array $items): string
    {
        return hash('sha256', json_encode(array_map(fn ($i) => [(int) $i->information_object_id, $i->reference, $i->title, $i->record_dates, $i->class_ref, $i->schedule_ref, $i->due_date, (int) $i->file_count], $items), JSON_UNESCAPED_UNICODE));
    }

    private function lock(int $id, array $statuses): object
    {
        $m = DB::table('rm_disposal_manifest')->where('id', $id)->lockForUpdate()->first();
        if (! $m || ! in_array($m->status, $statuses, true)) {
            throw new \RuntimeException(__('This cannot be done while the manifest has its current status.'));
        }

        return $m;
    }

    private function nextNumber(): string
    {
        $prefix = 'DM-'.date('Y').'-';
        $last = DB::table('rm_disposal_manifest')->where('manifest_number', 'like', $prefix.'%')->orderByDesc('manifest_number')->lockForUpdate()->value('manifest_number');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 5, '0', STR_PAD_LEFT);
    }
}
