<?php

/**
 * DocumentCopyService - Heratio ahg-media-processing
 *
 * heratio#1834: copies of a master file issued for release.
 *
 *  - A redacted copy is the master with its redaction regions burned in by the
 *    existing renderer (RedactionRenderService: PyMuPDF apply_redactions for
 *    PDFs, which removes the text under each region, Pillow for images).
 *  - A watermarked copy carries a text watermark naming, for example, who it
 *    was issued to, by whom and when. When the master has live redaction
 *    regions the watermark goes on the redacted copy, so a watermarked copy
 *    never carries what the redactions hide.
 *
 * Each copy is a file in a private folder (never under the public uploads
 * address), a row in ahg_document_copy with the master version it came from,
 * a lineage row (DerivativeLineageService) and an audit entry.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgMediaProcessing\Services;

use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\MediaCheckoutService;
use AhgInformationObjectManage\Services\RedactionRenderService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Process\Process;

class DocumentCopyService
{
    public const TABLE = 'ahg_document_copy';

    public const KIND_REDACTED = 'redacted';

    public const KIND_WATERMARKED = 'watermarked';

    /** Placeholders a watermark text may use. */
    public const PLACEHOLDERS = ['{recipient}', '{user}', '{date}'];

    public static function available(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable(self::TABLE);
    }

    /** Copy kinds from the Dropdown Manager, code => label. */
    public static function kinds(): array
    {
        return \AhgCore\Support\DropdownOptions::resolve('document_copy_kind', [
            self::KIND_REDACTED => __('Redacted copy'),
            self::KIND_WATERMARKED => __('Watermarked copy'),
        ]);
    }

    /** The description a master file belongs to: its own record, or the one it is attached to. */
    public static function recordIdFor(object $master): ?int
    {
        if (! empty($master->object_id)) {
            return (int) $master->object_id;
        }
        if (! Schema::hasTable('information_object_digital_object')) {
            return null;
        }
        $io = DB::table('information_object_digital_object')->where('digital_object_id', $master->id)->value('information_object_id');

        return $io ? (int) $io : null;
    }

    /** Whether live redaction regions cover this master. */
    public static function hasRegions(object $master): bool
    {
        $io = self::recordIdFor($master);

        return $io !== null && class_exists(RedactionRenderService::class)
            && app(RedactionRenderService::class)->regionsQuery($io, (int) $master->id)->exists();
    }

    /** Issued copies of a master, newest first, each with out_of_date against the current version. */
    public static function copiesFor(int $masterId): Collection
    {
        if (! self::available()) {
            return collect();
        }
        $current = MediaCheckoutService::currentVersion($masterId);

        return DB::table(self::TABLE.' as c')->leftJoin('user as u', 'u.id', '=', 'c.created_by')
            ->where('c.master_do_id', $masterId)->orderByDesc('c.id')
            ->get(['c.*', 'u.username'])
            ->each(fn ($c) => $c->out_of_date = (string) $c->source_version !== $current);
    }

    public static function find(int $masterId, int $copyId): ?object
    {
        return self::available()
            ? DB::table(self::TABLE)->where('id', $copyId)->where('master_do_id', $masterId)->first()
            : null;
    }

    /** Burn the master's redaction regions into a new copy. */
    public static function issueRedacted(object $master, string $reason, ?string $recipient = null, ?string $purpose = null): object
    {
        $io = self::recordIdFor($master);
        if ($io === null || ! self::hasRegions($master)) {
            throw new \RuntimeException(__('This file has no redaction regions. Mark the areas to redact first.'));
        }
        $rendered = app(RedactionRenderService::class)->render($io, (int) $master->id);
        if (! $rendered || ! is_file($rendered)) {
            throw new \RuntimeException(__('The redacted copy could not be made. Check that the file is a PDF or an image.'));
        }

        return self::store($master, $rendered, self::KIND_REDACTED, [
            'recipient' => $recipient, 'purpose' => $purpose, 'reason' => $reason,
        ]);
    }

    /** Stamp a text watermark on a new copy (of the redacted file when regions exist). */
    public static function issueWatermarked(object $master, string $pattern, ?string $recipient = null, ?string $purpose = null): object
    {
        $text = self::watermarkText($pattern, $recipient);
        if ($text === '') {
            throw new \RuntimeException(__('Enter the watermark text.'));
        }
        [$source, $type] = self::watermarkSource($master);
        $tmp = tempnam(sys_get_temp_dir(), 'ahgwm').'.'.($type === 'pdf' ? 'pdf' : self::imageExtension($source));
        try {
            $ok = $type === 'pdf' ? self::stampPdf($source, $tmp, $text) : self::stampImage($source, $tmp, $text);
            if (! $ok || ! is_file($tmp) || filesize($tmp) === 0) {
                throw new \RuntimeException(__('The watermarked copy could not be made.'));
            }

            return self::store($master, $tmp, self::KIND_WATERMARKED, [
                'recipient' => $recipient, 'purpose' => $purpose, 'watermark_text' => mb_substr($text, 0, 255),
            ]);
        } finally {
            @unlink($tmp);
        }
    }

    /** The watermark with its placeholders filled in. */
    public static function watermarkText(string $pattern, ?string $recipient): string
    {
        $user = auth()->user();
        $name = $user ? (string) ($user->username ?? $user->email ?? $user->id) : '';
        $text = str_replace(self::PLACEHOLDERS, [(string) $recipient, $name, now()->format('Y-m-d')], $pattern);

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    /** Log a download of an issued copy. */
    public static function recordDownload(object $master, object $copy): void
    {
        self::audit($master, 'document_copy_download', [
            'copy_id' => (int) $copy->id, 'kind' => $copy->kind, 'source_version' => $copy->source_version,
        ]);
    }

    /** Folder for issued copies: private, never inside the public uploads folder. */
    public static function dir(int $masterId): string
    {
        $base = rtrim((string) config('heratio.storage_path'), '/');
        $uploads = rtrim((string) config('heratio.uploads_path'), '/');
        if ($base === '' || $base === $uploads || ($uploads !== '' && str_starts_with($base.'/', $uploads.'/'))) {
            // ponytail: an install whose storage and uploads are one folder keeps copies in
            // Laravel's own private storage; move with HERATIO_STORAGE_PATH if that is too small.
            $base = storage_path('app/private');
        }

        return $base.'/document-copies/'.$masterId;
    }

    /** [path, 'pdf'|'image'] of the file to watermark. */
    private static function watermarkSource(object $master): array
    {
        if (self::hasRegions($master)) {
            $io = (int) self::recordIdFor($master);
            $path = app(RedactionRenderService::class)->render($io, (int) $master->id);
            if (! $path || ! is_file($path)) {
                throw new \RuntimeException(__('The redacted file to watermark could not be made.'));
            }
        } else {
            $path = DigitalObjectService::resolveDiskPath($master);
            $mime = strtolower((string) ($master->mime_type ?? ''));
            if (! str_starts_with($mime, 'image/') && $mime !== 'application/pdf'
                && class_exists(\AhgCore\Services\OfficeDisplayCopyService::class)
                && ($pdf = \AhgCore\Services\OfficeDisplayCopyService::pdfFor((int) $master->id))) {
                $path = DigitalObjectService::resolveDiskPath($pdf);
            }
        }
        if (! $path || ! is_file($path)) {
            throw new \RuntimeException(__('The master file is missing on disk.'));
        }
        $mime = (string) (mime_content_type($path) ?: '');
        if ($mime === 'application/pdf') {
            return [$path, 'pdf'];
        }
        if (str_starts_with($mime, 'image/')) {
            return [$path, 'image'];
        }
        throw new \RuntimeException(__('Watermarked copies can be made of PDFs and images only.'));
    }

    private static function imageExtension(string $path): string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? $ext : 'png';
    }

    private static function stampPdf(string $in, string $out, string $text): bool
    {
        $proc = new Process(['python3', '-I', __DIR__.'/../../python/pdf_watermark.py', $in, $out, $text]);
        $proc->setTimeout(120);
        $proc->run();
        if (! $proc->isSuccessful()) {
            \Log::warning('[document-copy] pdf watermark failed', ['err' => $proc->getErrorOutput()]);

            return false;
        }

        return true;
    }

    private static function stampImage(string $in, string $out, string $text): bool
    {
        if (! class_exists(\Imagick::class)) {
            return false;
        }
        $img = new \Imagick($in);
        $img->setIteratorIndex(0);
        $w = $img->getImageWidth();
        $h = $img->getImageHeight();
        $draw = new \ImagickDraw;
        $draw->setFillColor(new \ImagickPixel('rgba(128,128,128,0.35)'));
        $draw->setFontSize(max(12, min($w, $h) / 14));
        $draw->setGravity(\Imagick::GRAVITY_CENTER);
        $img->annotateImage($draw, 0, 0, -30, $text);
        $foot = new \ImagickDraw;
        $foot->setFillColor(new \ImagickPixel('rgba(40,40,40,0.9)'));
        $foot->setFontSize(max(10, min($w, $h) / 50));
        $foot->setGravity(\Imagick::GRAVITY_SOUTHWEST);
        $img->annotateImage($foot, 8, 8, 0, $text);
        $ok = $img->writeImage($out);
        $img->clear();

        return $ok;
    }

    /** Copy the file into the private folder and record the copy, its lineage and an audit entry. */
    private static function store(object $master, string $file, string $kind, array $fields): object
    {
        $version = MediaCheckoutService::currentVersion((int) $master->id);
        $dir = self::dir((int) $master->id);
        if (! is_dir($dir) && ! @mkdir($dir, 0750, true) && ! is_dir($dir)) {
            throw new \RuntimeException(__('The copies folder could not be created.'));
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION)) ?: 'bin';
        $dest = $dir.'/'.$kind.'-v'.preg_replace('/[^0-9.]/', '', $version).'-'.bin2hex(random_bytes(6)).'.'.$ext;
        if (! copy($file, $dest)) {
            throw new \RuntimeException(__('The copy could not be saved.'));
        }
        $clip = fn ($v, $n) => ($v = trim((string) $v)) === '' ? null : mb_substr($v, 0, $n);
        $row = [
            'master_do_id' => (int) $master->id,
            'source_version' => mb_substr($version, 0, 20),
            'kind' => $kind,
            'path' => $dest,
            'checksum' => hash_file('sha256', $dest),
            'byte_size' => (int) filesize($dest),
            'recipient' => $clip($fields['recipient'] ?? null, 255),
            'purpose' => $clip($fields['purpose'] ?? null, 2000),
            'watermark_text' => $clip($fields['watermark_text'] ?? null, 255),
            'reason' => $clip($fields['reason'] ?? null, 2000),
            'created_by' => auth()->id(),
            'created_at' => now(),
        ];
        $row['id'] = DB::table(self::TABLE)->insertGetId($row);
        DerivativeLineageService::record((int) $master->id, $version, $kind);
        self::audit($master, 'document_copy_issue', [
            'copy_id' => $row['id'], 'kind' => $kind, 'source_version' => $version,
            'recipient' => $row['recipient'], 'reason' => $row['reason'], 'watermark_text' => $row['watermark_text'],
        ], 'dissemination'); // the premis_event_type list has no redaction type

        return (object) $row;
    }

    /** One audit row, and a PREMIS event when preservation is installed (as check-out does). */
    private static function audit(object $master, string $action, array $data, ?string $premisType = null): void
    {
        $io = self::recordIdFor($master);
        \AhgCore\Support\AuditLog::captureSecondaryMutation(
            $io ?? (int) $master->id,
            $io ? 'information_object' : 'digital_object',
            $action,
            ['data' => ['digital_object_id' => (int) $master->id, 'name' => $master->name ?? null] + $data]
        );
        if ($premisType === null || ! class_exists(\AhgPreservation\Services\PreservationService::class)) {
            return;
        }
        try {
            app(\AhgPreservation\Services\PreservationService::class)->logEvent((int) $master->id, $io, $premisType,
                __('Issued a :kind copy of version :v', ['kind' => $data['kind'] ?? '', 'v' => $data['source_version'] ?? '']), 'success');
        } catch (\Throwable) {
            // an event is a record of the issue, not a condition for it
        }
    }
}
