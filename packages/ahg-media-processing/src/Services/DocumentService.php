<?php

/**
 * DocumentService - Heratio ahg-media-processing
 *
 * heratio#1834: a master digital object treated as a working document. It
 * joins what already exists - numbered versions (FileVersionService), check-out
 * and check-in (MediaCheckoutService), derivatives - and adds comparing two
 * versions, an administrator breaking someone else's check-out, and a simple
 * document state (draft, in review, approved, released).
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgMediaProcessing\Services;

use AhgCore\Services\AclService;
use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\FileVersionService;
use AhgCore\Services\MediaCheckoutService;
use AhgCore\Support\AuditLog;
use AhgCore\Support\DropdownOptions;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

class DocumentService
{
    public const STATE_TAXONOMY = 'document_state';

    /** Text read from a file for comparing is capped, so a huge file cannot stall a page. */
    public const MAX_TEXT_BYTES = 2_000_000;

    /** The master, or null when the id is missing or is a derivative. */
    public static function master(int $id): ?object
    {
        $m = DB::table('digital_object')->where('id', $id)->first();

        return $m && empty($m->parent_id) ? $m : null;
    }

    /** May the signed-in user do $action on the master's record (read also needs the draft gate)? */
    public static function allows(object $master, string $action): bool
    {
        $uid = auth()->id();
        $ioId = (int) ($master->object_id ?? 0);
        if (! $uid || ! AclService::hasPermission((int) $uid, $action, $ioId ?: (int) $master->id)) {
            return false;
        }
        if ($ioId <= 0) {
            return AclService::isAdministrator(auth()->user());
        }

        return AclService::addFilterDraftsCriteria(DB::table('information_object as i')->where('i.id', $ioId), 'i.id')->exists();
    }

    /**
     * Every version as id, label, who, when, note, path, current. Version 1.0
     * of a master never replaced has no row; it is listed from the master.
     */
    public static function versions(object $master): \Illuminate\Support\Collection
    {
        $current = DigitalObjectService::resolveDiskPath($master);
        $rows = FileVersionService::list((int) $master->id)->map(fn ($v) => (object) [
            'id' => (int) $v->id,
            'label' => $v->version_major.'.'.$v->version_minor,
            'name' => $v->name,
            'username' => $v->username,
            'created_at' => $v->created_at,
            'note' => $v->note,
            'byte_size' => $v->byte_size,
            'current' => (bool) $v->is_current,
            'path' => $v->is_current ? $current : $v->stored_path,
        ]);
        if ($rows->isEmpty()) {
            $rows = collect([(object) [
                'id' => 0, 'label' => '1.0', 'name' => $master->name, 'username' => null,
                'created_at' => null, 'note' => __('Original'), 'byte_size' => $master->byte_size,
                'current' => true, 'path' => $current,
            ]]);
        }

        return $rows;
    }

    /** The plain text of a version's file, or null when it has none we can read. */
    public static function text(?string $path, ?string $name = null): ?string
    {
        if (! $path || ! is_file($path)) {
            return null;
        }
        $mime = (string) (@mime_content_type($path) ?: '');
        $ext = strtolower(pathinfo((string) ($name ?: $path), PATHINFO_EXTENSION));
        if ($mime === 'application/pdf' || $ext === 'pdf') {
            $p = new Process(['pdftotext', '-layout', '-enc', 'UTF-8', $path, '-']);
            $p->setTimeout(60);
            $p->run();
            $text = $p->isSuccessful() ? $p->getOutput() : '';
        } elseif (str_starts_with($mime, 'text/') || in_array($ext, ['txt', 'md', 'csv', 'xml', 'json', 'html', 'htm'], true)) {
            $text = (string) @file_get_contents($path, false, null, 0, self::MAX_TEXT_BYTES);
        } else {
            return null;
        }
        $text = substr($text, 0, self::MAX_TEXT_BYTES);
        // libmagic sometimes calls a short binary file text/plain; a NUL or a
        // run of control bytes means it is not text, and diffing it shows
        // garbage (CI run 52706039946, 30 December 2026).
        $controls = preg_match_all('/[\x00-\x08\x0B\x0E-\x1F]/', $text);
        if (str_contains($text, "\0") || $controls > max(2, strlen($text) / 100)) {
            return null;
        }

        return trim($text) === '' ? null : $text;
    }

    /**
     * A unified diff of two versions' text, as lines tagged ' ', '+', '-' or '@'.
     * Null when either version has no text to compare.
     */
    public static function compare(object $a, object $b): ?array
    {
        $ta = self::text($a->path, $a->name);
        $tb = self::text($b->path, $b->name);
        if ($ta === null || $tb === null) {
            return null;
        }
        $dir = sys_get_temp_dir();
        $fa = tempnam($dir, 'dma');
        $fb = tempnam($dir, 'dmb');
        try {
            file_put_contents($fa, $ta);
            file_put_contents($fb, $tb);
            $p = new Process(['diff', '-u', '--label', 'v'.$a->label, '--label', 'v'.$b->label, $fa, $fb]);
            $p->setTimeout(60);
            $p->run();
            $out = $p->getOutput(); // exit 1 just means the files differ
        } finally {
            @unlink($fa);
            @unlink($fb);
        }
        $lines = [];
        foreach (preg_split('/\R/', $out) as $i => $line) {
            if ($i < 2 || $line === '') {
                continue; // the two header lines
            }
            $lines[] = ['type' => $line[0] === '@' ? '@' : ($line[0] === '+' ? '+' : ($line[0] === '-' ? '-' : ' ')), 'text' => substr($line, 1)];
        }

        return $lines;
    }

    /** An administrator ends someone else's check-out, with a reason, audited. */
    public static function breakLock(object $master, string $reason): object
    {
        if (! AclService::isAdministrator(auth()->user())) {
            throw new \RuntimeException(__('Only an administrator can break a check-out.'));
        }
        $lock = MediaCheckoutService::active((int) $master->id);
        if (! $lock) {
            throw new \RuntimeException(__('This file is not checked out.'));
        }
        $reason = mb_substr(trim($reason), 0, 900);
        DB::table(MediaCheckoutService::TABLE)->where('id', $lock->id)->update([
            'status' => MediaCheckoutService::CANCELLED,
            'active_digital_object_id' => null,
            'closed_at' => now(),
            'closed_by' => auth()->id(),
            'close_note' => __('Check-out broken by an administrator: :reason', ['reason' => $reason]),
        ]);
        AuditLog::captureSecondaryMutation(
            (int) ($master->object_id ?: $master->id),
            $master->object_id ? 'information_object' : 'digital_object',
            'media_checkout_broken',
            ['data' => ['digital_object_id' => (int) $master->id, 'name' => $master->name ?? null, 'checkout_id' => (int) $lock->id,
                'checked_out_by' => (int) $lock->user_id, 'reason' => $reason]]
        );
        if (class_exists(\AhgPreservation\Services\PreservationService::class)) {
            try {
                app(\AhgPreservation\Services\PreservationService::class)->logEvent((int) $master->id, $master->object_id ? (int) $master->object_id : null,
                    'checkout broken', 'Check-out held by user '.(int) $lock->user_id.' broken by an administrator: '.$reason, 'success');
            } catch (\Throwable) {
                // an event is a record of the change, not a condition for it
            }
        }

        return $lock;
    }

    /** Document states from the Dropdown Manager, code => label. */
    public static function states(): array
    {
        return DropdownOptions::resolve(self::STATE_TAXONOMY, []);
    }

    /** The current state code; the taxonomy default (draft) when never set. */
    public static function state(int $masterId): ?string
    {
        $s = DB::table('ahg_document_state')->where('digital_object_id', $masterId)->value('state');
        if ($s !== null) {
            return $s;
        }

        return DB::table('ahg_dropdown')->where('taxonomy', self::STATE_TAXONOMY)->where('is_active', 1)
            ->orderByDesc('is_default')->orderBy('sort_order')->value('code');
    }

    public static function stateHistory(int $masterId): \Illuminate\Support\Collection
    {
        return DB::table('ahg_document_state_history as h')->leftJoin('user as u', 'u.id', '=', 'h.changed_by')
            ->where('h.digital_object_id', $masterId)->orderByDesc('h.id')->limit(50)->get(['h.*', 'u.username']);
    }

    public static function setState(object $master, string $state, ?string $note): void
    {
        if (! array_key_exists($state, self::states())) {
            throw new \InvalidArgumentException(__('Unknown document state.'));
        }
        $from = self::state((int) $master->id);
        $note = ($n = trim((string) $note)) === '' ? null : mb_substr($n, 0, 1000);
        DB::transaction(function () use ($master, $state, $from, $note) {
            DB::table('ahg_document_state')->updateOrInsert(['digital_object_id' => (int) $master->id],
                ['state' => $state, 'changed_by' => auth()->id(), 'changed_at' => now()]);
            DB::table('ahg_document_state_history')->insert([
                'digital_object_id' => (int) $master->id, 'from_state' => $from, 'to_state' => $state,
                'note' => $note, 'changed_by' => auth()->id(), 'changed_at' => now(),
            ]);
        });
        AuditLog::captureSecondaryMutation(
            (int) ($master->object_id ?: $master->id),
            $master->object_id ? 'information_object' : 'digital_object',
            'document_state',
            ['data' => ['digital_object_id' => (int) $master->id, 'from' => $from, 'to' => $state, 'note' => $note]]
        );
    }

    /** The master's derivatives (thumbnail, reference) with their latest lineage. */
    public static function derivatives(object $master): \Illuminate\Support\Collection
    {
        $lineage = DerivativeLineageService::forMaster((int) $master->id);
        $byDo = $lineage->whereNotNull('derivative_do_id')->keyBy('derivative_do_id');
        $usage = [\AhgCore\Constants\TermId::DO_USAGE_REFERENCE => __('Reference copy'), \AhgCore\Constants\TermId::DO_USAGE_THUMBNAIL => __('Thumbnail')];

        return DB::table('digital_object')->where('parent_id', $master->id)->orderBy('usage_id')->get(['id', 'name', 'usage_id'])
            ->map(function ($d) use ($byDo, $usage) {
                $l = $byDo->get($d->id);

                return (object) [
                    'id' => (int) $d->id, 'name' => $d->name, 'kind' => $usage[(int) $d->usage_id] ?? __('Derivative'),
                    'source_version' => $l->source_version ?? null, 'generated_at' => $l->generated_at ?? null,
                    'out_of_date' => (bool) ($l->out_of_date ?? false),
                ];
            });
    }
}
