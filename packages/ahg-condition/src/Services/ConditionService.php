<?php

/**
 * ConditionService - Service for Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */



namespace AhgCondition\Services;

use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class ConditionService
{
    protected string $culture;

    public function __construct(?string $culture = null)
    {
        $this->culture = $culture ?? app()->getLocale();
    }

    public function getAdminStats(): array
    {
        return [
            'total_checks' => DB::table('spectrum_condition_check')->count(),
            'total_photos' => DB::table('spectrum_condition_photo')->count(),
            'total_annotations' => DB::table('spectrum_condition_photo')->whereNotNull('annotations')->count(),
        ];
    }

    public function getRecentChecks(int $limit = 20): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_check as cc')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'cc.object_id', $this->culture))
            ->select('cc.*', I18nFallback::col('ioi', 'title', 'object_title'))
            ->when(! self::seesConass(), fn ($q) => $q->where(fn ($w) => $w->whereNull('cc.material_type')->orWhere('cc.material_type', '!=', 'conass')))
            ->orderByDesc('cc.check_date')
            ->limit($limit)
            ->get()
            ->filter(fn ($c) => \AhgCore\Services\UploadFolders::recordReadable((int) $c->object_id))
            ->values();
    }

    /**
     * Get condition checks for a specific information object.
     */
    public function getConditionChecksForObject(int $objectId): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_check')
            ->where('object_id', $objectId)
            ->when(! self::seesConass(), fn ($q) => $q->where(fn ($w) => $w->whereNull('material_type')->orWhere('material_type', '!=', 'conass')))
            ->orderByDesc('check_date')
            ->get();
    }

    /**
     * ConAss condition data (synced checks and photos) is for administrators
     * and editors only; other signed-in users see the rest of the module.
     */
    public static function seesConass(): bool
    {
        return auth()->check() && \AhgCore\Services\AclService::canAdmin((int) auth()->id());
    }

    /**
     * SECURITY: condition data follows its record. Stops with 404 when the
     * signed-in user may not read the record (so its existence is not
     * confirmed), and with 403 when they may read it but not $action it.
     */
    public static function authorise(int $objectId, string $action = 'read'): void
    {
        \AhgCore\Services\UploadFolders::authorise($objectId, $action);
    }

    /** The record a photo's check or report is about; 0 when unknown. */
    public static function recordOfPhoto(object $photo): int
    {
        return (int) (! empty($photo->condition_check_id)
            ? DB::table('spectrum_condition_check')->where('id', $photo->condition_check_id)->value('object_id')
            : (($photo->source_type ?? null) === 'report'
                ? DB::table('condition_report')->where('id', $photo->source_id)->value('information_object_id') : 0));
    }

    /** Where a photo's file is on disk: rows hold a full path or the web address. */
    public static function photoFile(object $photo): ?string
    {
        $path = (string) ($photo->file_path ?? '');
        $name = basename((string) ($photo->filename ?? '') ?: $path);
        foreach ([$path, rtrim((string) config('heratio.storage_path'), '/').'/'.ltrim($path, '/'),
            rtrim((string) config('heratio.uploads_path'), '/').'/condition_photos/'.$name,
            storage_path('app/public/condition_photos/'.$name)] as $file) {
            if ($path.$name !== '' && is_file($file)) {
                return $file;
            }
        }

        return null;
    }

    /**
     * The address a condition photo is shown from. ConAss photos live in the
     * private condition-sync store and are streamed to staff by a route; the
     * rest sit in the gated uploads folder.
     */
    public static function photoUrl(object $photo): string
    {
        if (($photo->source_type ?? null) === 'conass') {
            return route('condition.sync.photo', (int) $photo->id);
        }
        $path = (string) ($photo->file_path ?? '');
        if (str_starts_with($path, '/uploads/')) {
            return $path;
        }

        return '/uploads/condition_photos/'.ltrim((string) ($photo->filename ?? $path), '/');
    }

    /**
     * How many condition assessments the viewer can see for a record: condition
     * checks (ConAss ones for staff only) plus condition reports. For the counter
     * on the record page's "Condition assessment" link; two indexed counts.
     */
    public static function countForRecord(int $objectId): int
    {
        try {
            $checks = DB::table('spectrum_condition_check')->where('object_id', $objectId)
                ->when(! self::seesConass(), fn ($q) => $q->where(fn ($w) => $w->whereNull('material_type')->orWhere('material_type', '!=', 'conass')))
                ->count();
            $reports = DB::table('condition_report')->where('information_object_id', $objectId)->count();

            return $checks + $reports;
        } catch (\Throwable $e) {
            return 0; // a missing table must not break the record page
        }
    }

    public function getByConditionBreakdown(): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_check')
            ->selectRaw('overall_condition, COUNT(*) as count')
            ->groupBy('overall_condition')
            ->orderByDesc('count')
            ->get();
    }

    public function getConditionCheck(int $id): ?object
    {
        return DB::table('spectrum_condition_check as cc')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'cc.object_id', $this->culture))
            ->leftJoin('slug', 'cc.object_id', '=', 'slug.object_id')
            ->select('cc.*', I18nFallback::col('ioi', 'title', 'object_title'), 'slug.slug as object_slug')
            ->where('cc.id', $id)
            ->when(! self::seesConass(), fn ($q) => $q->where(fn ($w) => $w->whereNull('cc.material_type')->orWhere('cc.material_type', '!=', 'conass')))
            ->first();
    }

    public function getConditionChecksByObject(int $objectId): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_check')
            ->where('object_id', $objectId)
            ->orderByDesc('check_date')
            ->get();
    }

    public function createConditionCheck(int $objectId): int
    {
        $newId = DB::table('spectrum_condition_check')->insertGetId([
            'object_id' => $objectId,
            'condition_check_reference' => 'CC-' . date('Ymd') . '-' . $objectId,
            'check_date' => now()->toDateString(),
            'overall_condition' => 'pending',
            'checked_by' => 'System',
            'created_at' => now(),
        ]);
        \AhgCore\Support\AuditLog::captureMutation((int) $newId, 'condition_check', 'create', [
            'data' => [
                'condition_check_id' => $newId,
                'object_id' => $objectId,
                'reference' => 'CC-' . date('Ymd') . '-' . $objectId,
            ],
        ]);
        return (int) $newId;
    }

    /**
     * Transition a condition check from `pending` to a real assessment
     * (`good`/`fair`/`poor`/`unfit`). Closes #120: when
     * `spectrum_require_photos` is on, refuses the transition unless at
     * least one row exists in `spectrum_condition_photo` for the check.
     *
     * Throws \DomainException with an operator-readable message when the
     * gate trips. Caller should catch + surface as a flash error rather
     * than a 500.
     */
    public function completeConditionCheck(int $checkId, string $newCondition, ?string $note = null): bool
    {
        $allowed = ['good', 'fair', 'poor', 'unfit'];
        if (!in_array($newCondition, $allowed, true)) {
            throw new \InvalidArgumentException(
                'Invalid overall_condition value: ' . $newCondition
                . '. Must be one of: ' . implode(', ', $allowed)
            );
        }

        $check = DB::table('spectrum_condition_check')->where('id', $checkId)->first();
        if (!$check) {
            throw new \DomainException("Condition check {$checkId} not found.");
        }

        // #120: photo-count gate. Use the photo_count denorm column when
        // populated, fall back to a COUNT(*) when null/0 to be robust against
        // installs that haven't backfilled the denorm.
        if (\AhgSpectrum\Services\SpectrumSettings::class
            && (new \AhgSpectrum\Services\SpectrumSettings())->requirePhotos()) {
            $photoCount = (int) ($check->photo_count ?? 0);
            if ($photoCount === 0) {
                $photoCount = (int) DB::table('spectrum_condition_photo')
                    ->where('condition_check_id', $checkId)
                    ->count();
            }
            if ($photoCount === 0) {
                throw new \DomainException(
                    'At least one photo is required before completing a condition check ('
                    . 'spectrum_require_photos is enabled on /admin/ahgSettings/spectrum). '
                    . 'Upload a photo and try again.'
                );
            }
        }

        DB::table('spectrum_condition_check')
            ->where('id', $checkId)
            ->update([
                'overall_condition' => $newCondition,
                'condition_note' => $note,
                'updated_at' => now(),
            ]);

        \AhgCore\Support\AuditLog::captureMutation((int) $checkId, 'condition_check', 'complete', [
            'data' => [
                'condition_check_id' => $checkId,
                'overall_condition_to' => $newCondition,
                'overall_condition_from' => $check->overall_condition ?? null,
            ],
        ]);

        return true;
    }

    public function getPhotosForCheck(int $checkId): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_photo')
            ->where('condition_check_id', $checkId)
            ->when(! self::seesConass(), fn ($q) => $q->where('source_type', '!=', 'conass'))
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Photo-type options [code => label] from the condition_photo_type
     * taxonomy in ahg_dropdown (Dropdown-Manager-managed, #1355), with a
     * hardcoded fallback for instances that haven't seeded yet.
     */
    public function getPhotoTypes(): array
    {
        $fallback = [
            'overall' => 'Overall View',
            'general' => 'General',
            'detail'  => 'Detail',
            'damage'  => 'Damage',
            'before'  => 'Before Treatment',
            'after'   => 'After Treatment',
            'raking'  => 'Raking Light',
            'uv'      => 'UV Light',
            'ir'      => 'Infrared',
            'xray'    => 'X-Ray',
            'other'   => 'Other',
        ];

        try {
            if (!\Illuminate\Support\Facades\Schema::hasTable('ahg_dropdown')) {
                return $fallback;
            }
            $rows = DB::table('ahg_dropdown')
                ->where('taxonomy', 'condition_photo_type')
                ->where('is_active', 1)
                ->orderBy('sort_order')
                ->get(['code', 'label']);

            if ($rows->isEmpty()) {
                return $fallback;
            }

            $out = [];
            foreach ($rows as $r) {
                $out[(string) $r->code] = (string) $r->label;
            }

            return $out;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    public function getPhoto(int $id): ?object
    {
        return DB::table('spectrum_condition_photo')->where('id', $id)
            ->when(! self::seesConass(), fn ($q) => $q->where('source_type', '!=', 'conass'))
            ->first();
    }

    public function getAnnotations(int $photoId): array
    {
        $photo = $this->getPhoto($photoId);

        if (!$photo || empty($photo->annotations)) {
            return [];
        }

        return json_decode($photo->annotations, true) ?: [];
    }

    public function saveAnnotations(int $photoId, array $annotations, int $userId): bool
    {
        $result = DB::table('spectrum_condition_photo')
            ->where('id', $photoId)
            ->update([
                'annotations' => json_encode($annotations),
                'updated_at' => now(),
            ]) >= 0;
        \AhgCore\Support\AuditLog::captureMutation($photoId, 'condition_photo', 'annotations_update', [
            'data' => ['annotation_count' => count($annotations), 'photo_id' => $photoId, 'user_id' => $userId],
        ]);
        return $result;
    }

    public function getAnnotationStats(int $checkId): array
    {
        $photos = $this->getPhotosForCheck($checkId);
        $totalAnnotations = 0;

        foreach ($photos as $photo) {
            if (!empty($photo->annotations)) {
                $annotations = json_decode($photo->annotations, true);
                if (is_array($annotations)) {
                    $totalAnnotations += count($annotations);
                }
            }
        }

        return [
            'total_photos' => $photos->count(),
            'total_annotations' => $totalAnnotations,
        ];
    }

    public function uploadPhoto(int $checkId, array $file, string $photoType, string $caption, int $userId): ?int
    {
        return $this->storePhoto('check', $checkId, (int) DB::table('spectrum_condition_check')->where('id', $checkId)->value('object_id'), $file, $photoType, $caption, $userId);
    }

    /** A photo filed against a condition report; same store and checks as a check's photo. */
    public function uploadReportPhoto(int $reportId, array $file, string $photoType, string $caption, int $userId): ?int
    {
        return $this->storePhoto('report', $reportId, (int) DB::table('condition_report')->where('id', $reportId)->value('information_object_id'), $file, $photoType, $caption, $userId);
    }

    private function storePhoto(string $source, int $sourceId, int $objectId, array $file, string $photoType, string $caption, int $userId): ?int
    {
        // #115 repository_quota: condition photos count against the owning
        // repository's cap (spectrum_condition_check.object_id ->
        // information_object.repository_id). Refuse the upload up-front when
        // over the cap so PhotoProcessor doesn't burn cycles processing a
        // file we'll then have to delete.
        $repoId = (int) DB::table('information_object')->where('id', $objectId)->value('repository_id');
        $proposedBytes = (int) ($file['size'] ?? (@filesize($file['tmp_name'] ?? '') ?: 0));
        if ($proposedBytes > 0 && !\AhgCore\Services\RepositoryQuotaService::canAccept(
            $repoId ?: null,
            $proposedBytes,
        )) {
            \Illuminate\Support\Facades\Log::warning('[condition] uploadPhoto rejected by repository quota', [
                'condition_'.$source.'_id' => $sourceId,
                'repository_id' => $repoId,
                'original_name' => $file['name'] ?? null,
                'proposed_bytes' => $proposedBytes,
            ]);
            return null;
        }

        try {
            $result = (new \AhgMediaProcessing\Services\PhotoProcessor())
                ->process($file['tmp_name'], $file['name']);
        } catch (\AhgMediaProcessing\Services\PhotoProcessorException $e) {
            \Illuminate\Support\Facades\Log::warning('[condition] uploadPhoto rejected', [
                'condition_'.$source.'_id' => $sourceId,
                'original_name' => $file['name'] ?? null,
                'error' => $e->getMessage(),
            ]);
            return null;
        }

        $exif = $result['exif'] ?? [];

        $newId = DB::table('spectrum_condition_photo')->insertGetId([
            'condition_check_id' => $source === 'check' ? $sourceId : null,
            'source_type' => $source,
            'source_id' => $sourceId,
            'filename' => $result['filename'],
            'original_name' => $file['name'],
            'original_filename' => $file['name'],
            'file_path' => $result['path'],
            'file_size' => $result['size'],
            'mime_type' => $result['mime_type'],
            'width' => $result['width'],
            'height' => $result['height'],
            'photographer' => $exif['photographer'] ?? null,
            'photo_date' => $exif['photo_date'] ?? null,
            'camera_info' => $exif['camera_info'] ?? null,
            'photo_type' => $photoType,
            'caption' => $caption,
            'created_by' => $userId,
            'created_at' => now(),
        ]);

        \AhgCore\Support\AuditLog::captureMutation((int) $newId, 'condition_photo', 'create', [
            'data' => [
                'condition_'.$source.'_id' => $sourceId,
                'filename' => $result['filename'],
                'original_name' => $file['name'],
                'photo_type' => $photoType,
                'caption' => $caption,
                'width' => $result['width'],
                'height' => $result['height'],
                'thumbnails' => array_keys($result['thumbnails'] ?? []),
            ],
        ]);

        return (int) $newId;
    }

    public function deletePhoto(int $photoId, int $userId): bool
    {
        $photo = $this->getPhoto($photoId);

        if (!$photo) {
            return false;
        }

        \AhgCore\Support\AuditLog::captureMutation($photoId, 'condition_photo', 'delete', [
            'data' => [
                'filename' => $photo->filename ?? null,
                'original_name' => $photo->original_name ?? null,
                'photo_type' => $photo->photo_type ?? null,
                'caption' => $photo->caption ?? null,
            ],
        ]);

        // The file and its thumbnails go too, unless another photo row still shows it.
        $file = self::photoFile($photo);
        $shared = ! empty($photo->filename) && DB::table('spectrum_condition_photo')->where('id', '!=', $photoId)->where('filename', $photo->filename)->exists();
        if ($file && ! $shared) {
            @unlink($file);
            foreach (['small', 'medium', 'large'] as $size) {
                @unlink(dirname($file)."/thumbs/$size/".basename($file));
            }
        }

        return DB::table('spectrum_condition_photo')->where('id', $photoId)->delete() > 0;
    }

    public function getConditionCheckForObject(string $slug): ?array
    {
        $slugRecord = DB::table('slug')->where('slug', $slug)->first();

        if (!$slugRecord) {
            return null;
        }

        $resource = DB::table('information_object')->where('id', $slugRecord->object_id)->first();

        if (!$resource) {
            return null;
        }

        $i18n = DB::table('information_object_i18n')
            ->where('id', $resource->id)
            ->where('culture', $this->culture)
            ->first()
            ?? DB::table('information_object_i18n')->where('id', $resource->id)->orderByRaw('culture = ? DESC', [(string) config('app.fallback_locale', 'en')])->first();

        // Same visibility as the record page: ConAss checks for staff only.
        $conditions = $this->getConditionChecksForObject((int) $resource->id);

        return [
            'resource' => $resource,
            'title' => $i18n->title ?? $slug,
            'slug' => $slug,
            'conditions' => $conditions,
            'latest' => $conditions->first(),
        ];
    }

    public function getConditionChecks(array $filters = []): \Illuminate\Support\Collection
    {
        $query = DB::table('spectrum_condition_check as cc')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'cc.object_id', $this->culture))
            ->select('cc.*', I18nFallback::col('ioi', 'title', 'object_title'));

        if (!empty($filters['condition'])) {
            $query->where('cc.overall_condition', $filters['condition']);
        }

        return $query->orderByDesc('cc.check_date')->get();
    }

    public function getTemplates(): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_template')->orderBy('name')->get();
    }

    /**
     * One template with its sections, each with its fields in order, so the
     * template page can show what an assessor will be asked.
     */
    public function getTemplateView(int $id): ?object
    {
        $template = DB::table('spectrum_condition_template')->where('id', $id)->first();

        if (!$template) {
            return null;
        }

        $sections = DB::table('spectrum_condition_template_section')
            ->where('template_id', $id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $fields = $sections->isEmpty() ? collect() : DB::table('spectrum_condition_template_field')
            ->whereIn('section_id', $sections->pluck('id'))
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('section_id');

        foreach ($sections as $section) {
            $section->fields = $fields->get($section->id, collect())->map(function ($f) {
                $opts = is_string($f->options) ? json_decode($f->options, true) : $f->options;
                $f->option_list = is_array($opts) ? $opts : [];

                return $f;
            });
        }

        $template->sections = $sections;

        return $template;
    }

    /** Templates in use, with how many sections and fields each has. */
    public function getTemplatesWithCounts(): \Illuminate\Support\Collection
    {
        return DB::table('spectrum_condition_template as t')
            ->leftJoin('spectrum_condition_template_section as s', 's.template_id', '=', 't.id')
            ->leftJoin('spectrum_condition_template_field as f', 'f.section_id', '=', 's.id')
            ->groupBy('t.id', 't.name', 't.code', 't.material_type', 't.description', 't.is_active', 't.is_default', 't.sort_order')
            ->select('t.id', 't.name', 't.code', 't.material_type', 't.description', 't.is_active', 't.is_default', 't.sort_order')
            ->selectRaw('COUNT(DISTINCT s.id) as section_count, COUNT(f.id) as field_count')
            ->orderBy('t.sort_order')
            ->orderBy('t.name')
            ->get();
    }

    private static ?array $ratingOptions = null;

    /**
     * Condition rating labels, code => label, from the Dropdown Manager
     * (condition_rating). Codes stored before the list moved there, and the
     * 'pending' a new check starts with, keep a label.
     */
    public static function ratingOptions(): array
    {
        return self::$ratingOptions ??= \AhgCore\Support\DropdownOptions::resolve('condition_rating', [
            'excellent' => 'Excellent', 'good' => 'Good', 'fair' => 'Fair', 'poor' => 'Poor', 'critical' => 'Critical',
        ]) + ConditionReportService::LEGACY_RATINGS + ['pending' => 'Pending', 'unfit' => 'Unfit'];
    }

    /** Label for a stored rating, whatever era it is from. */
    public static function ratingLabel(?string $value): string
    {
        return ConditionReportService::labelFor(self::ratingOptions(), $value);
    }
}
