<?php

/**
 * IngestService - Service for Heratio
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



namespace AhgIngest\Services;

use Illuminate\Support\Facades\DB;

class IngestService
{
    /**
     * List ingest sessions.
     *
     * By default hides non-wizard sessions (watched folders, scan API) so the
     * Ingest wizard UI stays focused on interactive batches. Pass $includeAllKinds
     * = true to show everything (admin debugging).
     */
    public function getSessions(?int $userId = null, bool $includeAllKinds = false): array
    {
        $query = DB::table('ingest_session')
            ->leftJoin('user', 'ingest_session.user_id', '=', 'user.id')
            // One name per user: actor_i18n has a row per language, and joining
            // them all listed every session once per language (heratio#1590).
            ->leftJoin('actor', 'actor.id', '=', 'user.id')
            ->leftJoin('actor_i18n', fn ($j) => $j->on('actor_i18n.id', '=', 'actor.id')->on('actor_i18n.culture', '=', 'actor.source_culture'))
            ->select('ingest_session.*', 'actor_i18n.authorized_form_of_name as user_name');

        if ($userId) {
            $query->where('ingest_session.user_id', $userId);
        }

        if (!$includeAllKinds) {
            $query->where(function ($w) {
                $w->where('ingest_session.session_kind', 'wizard')
                  ->orWhereNull('ingest_session.session_kind');
            });
        }

        return $query->orderByDesc('ingest_session.updated_at')->get()->toArray();
    }

    public function getSession(int $id): ?object
    {
        return DB::table('ingest_session')->where('id', $id)->first();
    }

    public function createSession(int $userId, array $config): int
    {
        $defaults = $this->ingestSettings();
        $row = $this->buildSessionRow($config, $defaults);
        $row['user_id'] = $userId;
        $row['config'] = json_encode($config);
        $row['status'] = 'configure';
        $row['created_at'] = now();
        $row['updated_at'] = now();

        return DB::table('ingest_session')->insertGetId($row);
    }

    public function updateSession(int $id, array $config): void
    {
        $defaults = $this->ingestSettings();
        $row = $this->buildSessionRow($config, $defaults);
        $row['config'] = json_encode($config);
        $row['updated_at'] = now();

        DB::table('ingest_session')->where('id', $id)->update($row);
    }

    /**
     * Read every ingest_* setting once with its form-default fallback. Used
     * by createSession / updateSession to fill columns the operator didn't
     * touch, by configureDefaults() to pre-fill the configure form when
     * starting a new session, and by OaisPackagerService to fall back to a
     * configured AIP/SIP/DIP path when the session column is empty.
     */
    public function ingestSettings(): array
    {
        return [
            'aip_path' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_aip_path', ''),
            'dip_path' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_dip_path', ''),
            'sip_path' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_sip_path', ''),
            'generate_aip' => \AhgCore\Services\AhgSettingsService::getBool('ingest_generate_aip', true),
            'generate_dip' => \AhgCore\Services\AhgSettingsService::getBool('ingest_generate_dip', true),
            'generate_sip' => \AhgCore\Services\AhgSettingsService::getBool('ingest_generate_sip', true),
            'create_records' => \AhgCore\Services\AhgSettingsService::getBool('ingest_create_records', true),
            'default_sector' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_default_sector', 'archive'),
            'default_standard' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_default_standard', 'isadg'),
            'face_detect' => \AhgCore\Services\AhgSettingsService::getBool('ingest_face_detect', false),
            'format_id' => \AhgCore\Services\AhgSettingsService::getBool('ingest_format_id', false),
            'ner' => \AhgCore\Services\AhgSettingsService::getBool('ingest_ner', false),
            'ocr' => \AhgCore\Services\AhgSettingsService::getBool('ingest_ocr', false),
            'reference' => \AhgCore\Services\AhgSettingsService::getBool('ingest_reference', true),
            'spellcheck' => \AhgCore\Services\AhgSettingsService::getBool('ingest_spellcheck', false),
            // Global-only: there's no matching ingest_session.process_spellcheck_lang
            // column AND no input on configure.blade.php for a per-session override.
            // The future spellcheck step (gated on the orchestration in #109)
            // reads this setting directly. Closing this loop per-session would
            // need a schema add + a form select - filed + closed as #110 path (b).
            'spellcheck_lang' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_spellcheck_lang', 'en_ZA'),
            'summarize' => \AhgCore\Services\AhgSettingsService::getBool('ingest_summarize', false),
            'thumbnails' => \AhgCore\Services\AhgSettingsService::getBool('ingest_thumbnails', true),
            'translate' => \AhgCore\Services\AhgSettingsService::getBool('ingest_translate', false),
            'translate_from' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_translate_from', 'en'),
            'translate_to' => (string) \AhgCore\Services\AhgSettingsService::get('ingest_translate_to', 'af'),
            'virus_scan' => \AhgCore\Services\AhgSettingsService::getBool('ingest_virus_scan', true),
        ];
    }

    /**
     * Build the ingest_session row payload, using posted form values where
     * present and falling back to operator-configured ingest_* settings.
     * Centralised so create + update share the same column-coverage logic
     * (create previously dropped every process_* and output_* checkbox on
     * the floor; the form had knobs that never reached the DB).
     */
    protected function buildSessionRow(array $config, array $defaults): array
    {
        $bool = fn ($v, $default) => array_key_exists($v, $config)
            ? (!empty($config[$v]) ? 1 : 0)
            : ($default ? 1 : 0);

        return [
            'title' => $config['title'] ?? '',
            'entity_type' => $config['entity_type'] ?? 'description',
            'sector' => $config['sector'] ?? $defaults['default_sector'],
            'standard' => $config['standard'] ?? $defaults['default_standard'],
            'repository_id' => $config['repository_id'] ?? null,
            'parent_id' => $config['parent_id'] ?? null,
            // Placement was only kept in the config JSON, so the commit never saw it.
            'parent_placement' => $config['parent_placement'] ?? 'top_level',
            'new_parent_title' => $config['new_parent_title'] ?? null,
            'new_parent_level' => $config['new_parent_level'] ?? null,
            'output_create_records' => $bool('output_create_records', $defaults['create_records']),
            'output_generate_sip' => $bool('output_generate_sip', $defaults['generate_sip']),
            'output_generate_aip' => $bool('output_generate_aip', $defaults['generate_aip']),
            'output_generate_dip' => $bool('output_generate_dip', $defaults['generate_dip']),
            'output_sip_path' => $config['output_sip_path'] ?? ($defaults['sip_path'] ?: null),
            'output_aip_path' => $config['output_aip_path'] ?? ($defaults['aip_path'] ?: null),
            'output_dip_path' => $config['output_dip_path'] ?? ($defaults['dip_path'] ?: null),
            'process_ner' => $bool('process_ner', $defaults['ner']),
            'process_ocr' => $bool('process_ocr', $defaults['ocr']),
            'process_virus_scan' => $bool('process_virus_scan', $defaults['virus_scan']),
            'process_summarize' => $bool('process_summarize', $defaults['summarize']),
            'process_spellcheck' => $bool('process_spellcheck', $defaults['spellcheck']),
            'process_translate' => $bool('process_translate', $defaults['translate']),
            'process_translate_lang' => $config['process_translate_lang']
                ?? ($defaults['translate_from'] . '-' . $defaults['translate_to']),
            'process_format_id' => $bool('process_format_id', $defaults['format_id']),
            'process_face_detect' => $bool('process_face_detect', $defaults['face_detect']),
            'process_normalize' => $bool('process_normalize', $defaults['normalize'] ?? false),
            'derivative_thumbnails' => $bool('derivative_thumbnails', $defaults['thumbnails']),
            'derivative_reference' => $bool('derivative_reference', $defaults['reference']),
        ];
    }

    /**
     * Configure-form initial values for new sessions. Returned object mirrors
     * the ingest_session row shape so the form's `@checked($session->X ??
     * Y)` pattern works whether $session is a real DB row or a synthetic
     * defaults object.
     */
    public function configureDefaults(): object
    {
        $d = $this->ingestSettings();
        return (object) [
            'title' => '',
            'entity_type' => 'description',
            'sector' => $d['default_sector'],
            'standard' => $d['default_standard'],
            'repository_id' => null,
            'parent_id' => null,
            'output_create_records' => $d['create_records'],
            'output_generate_sip' => $d['generate_sip'],
            'output_generate_aip' => $d['generate_aip'],
            'output_generate_dip' => $d['generate_dip'],
            'output_sip_path' => $d['sip_path'] ?: null,
            'output_aip_path' => $d['aip_path'] ?: null,
            'output_dip_path' => $d['dip_path'] ?: null,
            'process_ner' => $d['ner'],
            'process_ocr' => $d['ocr'],
            'process_virus_scan' => $d['virus_scan'],
            'process_summarize' => $d['summarize'],
            'process_spellcheck' => $d['spellcheck'],
            // No process_spellcheck_lang on the synthetic session: there's no
            // column to persist it AND no form input to override it. Closed
            // as #110 path (b) - global-only, read directly from settings by
            // the future spellcheck step.
            'process_translate' => $d['translate'],
            'process_translate_lang' => $d['translate_from'] . '-' . $d['translate_to'],
            'process_format_id' => $d['format_id'],
            'process_face_detect' => $d['face_detect'],
            'process_normalize' => $d['normalize'] ?? false,
            'derivative_thumbnails' => $d['thumbnails'],
            'derivative_reference' => $d['reference'],
        ];
    }

    /**
     * Which processing options are ENABLED (operator-configured via
     * Admin > Settings > Ingest, the ingest_* settings). The configure wizard
     * hides any option that is not enabled so operators only see actions that
     * will actually run.
     */
    public function processingAvailability(): array
    {
        $d = $this->ingestSettings();

        return [
            'virus_scan' => (bool) $d['virus_scan'],
            'ocr' => (bool) $d['ocr'],
            'ner' => (bool) $d['ner'],
            'summarize' => (bool) $d['summarize'],
            'spellcheck' => (bool) $d['spellcheck'],
            'format_id' => (bool) $d['format_id'],
            'face_detect' => (bool) $d['face_detect'],
            'translate' => (bool) $d['translate'],
            // Needs no setting of its own: it runs whenever the preservation tools are there.
            'normalize' => class_exists(\AhgPreservation\Jobs\NormalizeDigitalObjectJob::class),
        ];
    }

    public function updateSessionStatus(int $id, string $status): void
    {
        DB::table('ingest_session')->where('id', $id)->update([
            'status' => $status,
            'updated_at' => now(),
        ]);
    }

    /**
     * Delete an ingest session and all its dependent rows (files, mappings,
     * rows, validation errors, jobs). Wizard sessions only - refuses
     * watched-folder and scan-API sessions, which are long-lived records
     * that must be retired through their owning package (ahg-scan) so that
     * historical ingest_file audit rows and scan_folder linkage are
     * preserved correctly.
     *
     * @throws \RuntimeException when the session is not a wizard session.
     */
    public function deleteSession(int $id): bool
    {
        $session = DB::table('ingest_session')->where('id', $id)->first();
        if (!$session) {
            return false;
        }
        $kind = $session->session_kind ?? 'wizard';
        if ($kind !== 'wizard') {
            throw new \RuntimeException(
                "Ingest session {$id} is a {$kind} session; delete it via its owning package (/admin/scan for watched folders) so history is preserved."
            );
        }

        DB::table('ingest_validation')->where('session_id', $id)->delete();
        DB::table('ingest_row')->where('session_id', $id)->delete();
        DB::table('ingest_mapping')->where('session_id', $id)->delete();
        DB::table('ingest_file')->where('session_id', $id)->delete();
        DB::table('ingest_job')->where('session_id', $id)->delete();
        return DB::table('ingest_session')->where('id', $id)->delete() > 0;
    }

    public function getFiles(int $sessionId): \Illuminate\Support\Collection
    {
        return DB::table('ingest_file')
            ->where('session_id', $sessionId)
            ->orderBy('created_at')
            ->get();
    }

    public function getMappings(int $sessionId): \Illuminate\Support\Collection
    {
        return DB::table('ingest_mapping')
            ->where('session_id', $sessionId)
            ->orderBy('source_column')
            ->get();
    }

    public function getValidationErrors(int $sessionId): \Illuminate\Support\Collection
    {
        return DB::table('ingest_validation')
            ->where('session_id', $sessionId)
            ->orderBy('row_number')
            ->get();
    }

    public function getRowCount(int $sessionId): int
    {
        return DB::table('ingest_row')
            ->where('session_id', $sessionId)
            ->where('is_excluded', 0)
            ->count();
    }

    /** Mapping profiles saved in Data Migration that map columns to records. */
    public function savedMappingProfiles(): \Illuminate\Support\Collection
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('atom_data_mapping')) {
            return collect();
        }

        return DB::table('atom_data_mapping')->whereNotIn('target_type', ['actor', 'repository', 'event', 'donor', 'physical_object'])
            ->orderBy('name')->get(['id', 'name', 'target_type']);
    }

    /** Map this session's columns as a saved profile does; returns how many columns it mapped. */
    public function loadMappingProfile(int $sessionId, int $profileId): int
    {
        $json = $this->savedMappingProfiles()->contains('id', $profileId) ? DB::table('atom_data_mapping')->where('id', $profileId)->value('field_mappings') : null;
        $saved = json_decode((string) $json, true);
        if (! is_array($saved)) {
            return 0;
        }
        // Data Migration saves {"fields":[{source_field, atom_field, constant_value,
        // include, transform}]}; older profiles are a flat list of {source, target}.
        $bySource = [];
        foreach ($saved['fields'] ?? $saved as $m) {
            $source = is_array($m) ? mb_strtolower(trim((string) ($m['source_field'] ?? $m['source'] ?? ''))) : '';
            if ($source !== '' && ($m['include'] ?? true)) {
                $bySource[$source] ??= $m;
            }
        }
        $session = $this->getSession($sessionId);
        $n = 0;
        foreach ($session ? $this->getMappings($sessionId) : [] as $map) {
            $m = $bySource[mb_strtolower(trim((string) $map->source_column))] ?? null;
            $target = $m ? IngestFields::autoMap((string) ($m['atom_field'] ?? $m['target'] ?? ''), $session) : null;
            if ($target === null) {
                continue;
            }
            $transform = (string) ($m['transform'] ?? '');
            DB::table('ingest_mapping')->where('id', $map->id)->update([
                'target_field' => $target, 'is_ignored' => 0,
                'default_value' => ((string) ($m['constant_value'] ?? $m['default'] ?? '')) ?: null,
                'transform' => isset(self::transforms()[$transform]) ? $transform : null,
            ]);
            $n++;
        }

        return $n;
    }

    /** What the Map step can do to a value: code => label. */
    public static function transforms(): array
    {
        return ['trim' => __('Trim spaces'), 'uppercase' => __('UPPER CASE'), 'lowercase' => __('lower case'),
            'titlecase' => __('Title Case'), 'date_iso' => __('Date as YYYY-MM-DD'), 'strip_html' => __('Remove HTML')];
    }

    /** The first records a session created, for the report's links. */
    public function createdRecords(object $session, int $limit = 50): \Illuminate\Support\Collection
    {
        $column = IngestFields::isAccession($session) ? 'created_accession_id' : 'created_atom_id';

        return DB::table('ingest_row as r')->leftJoin('slug', 'slug.object_id', '=', "r.$column")
            ->where('r.session_id', $session->id)->whereNotNull("r.$column")->orderBy('r.row_number')->limit($limit)
            ->get(['r.row_number', 'r.title', 'slug.slug'])
            ->each(fn ($r) => $r->url = $r->slug === null ? null : (IngestFields::isAccession($session) ? route('accession.show', $r->slug) : url('/'.$r->slug)));
    }

    /** Check the rows and record their problems (IngestRowValidator). */
    public function validateSession(int $sessionId): array
    {
        return (new IngestRowValidator($this))->validate($sessionId);
    }

    public function getJobBySession(int $sessionId): ?object
    {
        return DB::table('ingest_job')
            ->where('session_id', $sessionId)
            ->orderByDesc('id')
            ->first();
    }

    /** One row per repository, named in the user's language (else its own). */
    public function getRepositories(): array
    {
        $culture = app()->getLocale();

        return DB::table('repository')
            ->tap(fn ($q) => \AhgCore\Support\I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture))
            ->select('repository.id', \AhgCore\Support\I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'))
            ->where('repository.id', '!=', 6) // the unnamed root repository
            ->orderBy(\AhgCore\Support\I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->get()
            ->toArray();
    }

    /**
     * Reference image and thumbnail of a newly attached file, as the session
     * asks for them. Audio and video copies are queued when the file is stored.
     */
    public function makeDerivatives(object $session, int $doId): void
    {
        $reference = (int) ($session->derivative_reference ?? 1) === 1;
        $thumbnail = (int) ($session->derivative_thumbnails ?? 1) === 1;
        $mime = (string) DB::table('digital_object')->where('id', $doId)->value('mime_type');
        if ((! $reference && ! $thumbnail) || preg_match('#^(audio|video)/#', $mime)) {
            return;
        }
        try {
            \AhgCore\Services\DigitalObjectService::generateDerivativesForMaster($doId, $reference, $thumbnail);
        } catch (\Throwable $e) {
            \Log::warning('Derivatives on ingest failed: '.$e->getMessage(), ['do_id' => $doId]);
        }
    }

    /**
     * Streaming-mode entry point: ingest a single staged file against a
     * long-lived session (session_kind = watched_folder | scan_api).
     *
     * Resolves / creates the information object, creates the digital object,
     * and returns [io_id, do_id]. Callers own stage progression and status
     * updates on the ingest_file row.
     *
     * @param int    $sessionId    ingest_session.id (must exist; kind != 'wizard' recommended)
     * @param string $stagedPath   absolute path to the file on disk
     * @param array  $meta         resolved destination + descriptive metadata:
     *                             - parent_id    (int, required)     destination parent
     *                             - identifier   (string, optional)  IO identifier; dedupes against (parent, identifier)
     *                             - title        (string, optional)  defaults to identifier or filename stem
     *                             - level_of_description_id (int, optional)
     *                             - repository_id (int, optional)    inherited from session if unset
     *                             - scope_and_content (string, optional)
     *                             - source_standard (string, optional)
     *                             - culture      (string, optional)  defaults to 'en'
     *                             - merge        (string, optional)  'add-sequence' (default) | 'replace' | 'error'
     * @param string $originalName original filename (for digital_object.name)
     *
     * @return array{io_id:int, do_id:int, was_existing_io:bool}
     */
    public function ingestFile(int $sessionId, string $stagedPath, array $meta, string $originalName): array
    {
        if (!is_file($stagedPath)) {
            throw new \RuntimeException("Staged file not found: {$stagedPath}");
        }

        $session = $this->getSession($sessionId);
        if (!$session) {
            throw new \RuntimeException("Ingest session {$sessionId} not found.");
        }

        $parentId = (int) ($meta['parent_id'] ?? $session->parent_id ?? 1);
        if (!$parentId) {
            throw new \RuntimeException('ingestFile requires a parent_id in meta or on the session.');
        }

        $repositoryId = $meta['repository_id'] ?? $session->repository_id ?? null;
        $culture = $meta['culture'] ?? 'en';

        // #115 repository_quota: refuse the ingest up-front when the repository
        // is over its operator-set cap. Filesize is the staged file's size on
        // disk - the digital_object row that ingestFile inserts later uses the
        // same number for its byte_size column. Throw rather than redirect so
        // ScanWatchCommand / ProcessScanFile / any future caller sees the
        // failure and can surface it to the operator.
        $proposedBytes = (int) (@filesize($stagedPath) ?: 0);
        if ($proposedBytes > 0 && !\AhgCore\Services\RepositoryQuotaService::canAccept(
            $repositoryId ? (int) $repositoryId : null,
            $proposedBytes,
        )) {
            throw new \RuntimeException(\AhgCore\Services\RepositoryQuotaService::rejectionMessage(
                (int) $repositoryId,
                $proposedBytes,
            ));
        }

        // Resolve existing IO by (parent_id, identifier) if identifier supplied.
        $ioId = null;
        $wasExisting = false;
        if (!empty($meta['identifier'])) {
            $existing = DB::table('information_object')
                ->where('parent_id', $parentId)
                ->where('identifier', $meta['identifier'])
                ->value('id');
            if ($existing) {
                $mergeMode = $meta['merge'] ?? 'add-sequence';
                if ($mergeMode === 'error') {
                    throw new \RuntimeException("IO with identifier '{$meta['identifier']}' already exists under parent {$parentId}.");
                }
                $ioId = (int) $existing;
                $wasExisting = true;
            }
        }

        if ($ioId === null) {
            $title = $meta['title']
                ?? $meta['identifier']
                ?? pathinfo($originalName, PATHINFO_FILENAME)
                ?: 'Untitled';

            $ioData = [
                'title' => $title,
                'parent_id' => $parentId,
                'identifier' => $meta['identifier'] ?? null,
                'repository_id' => $repositoryId,
                'level_of_description_id' => $meta['level_of_description_id'] ?? null,
                'scope_and_content' => $meta['scope_and_content'] ?? null,
                'source_standard' => $meta['source_standard'] ?? $session->standard ?? null,
            ] + $meta; // other mapped text fields (archival history, access conditions, ...)

            $ioId = \AhgInformationObjectManage\Services\InformationObjectService::create($ioData, $culture);
        }

        $doId = $this->createDigitalObjectFromPath($ioId, $stagedPath, $originalName);

        return ['io_id' => $ioId, 'do_id' => $doId, 'was_existing_io' => $wasExisting];
    }

    /**
     * Create a digital_object row + move the file into the canonical location.
     * Path-variant of DigitalObjectService::upload() which requires an
     * UploadedFile; this one accepts an on-disk staged path.
     */
    protected function createDigitalObjectFromPath(int $ioId, string $stagedPath, string $originalName): int
    {
        // Store under the /r/ subdir so the physical location matches the web
        // path recorded below (/uploads/r/<ioId>/) and the layout every other
        // digital object uses. heratio.uploads_path is the alias root (no /r);
        // guard against a config that already includes it.
        $uploadsBase = rtrim(config('heratio.uploads_path'), '/');
        if (! preg_match('#/r$#', $uploadsBase)) {
            $uploadsBase .= '/r';
        }
        $targetDir = $uploadsBase . '/' . $ioId;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new \RuntimeException("Cannot create upload directory: {$targetDir}");
        }

        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $baseName = pathinfo($originalName, PATHINFO_FILENAME);
        $safeName = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $baseName);
        $filename = 'master_' . $safeName . ($extension ? '.' . $extension : '');

        $targetPath = $targetDir . '/' . $filename;
        // If a file with this name already exists, append a sequence number.
        $seq = 1;
        while (file_exists($targetPath)) {
            $filename = 'master_' . $safeName . '_' . $seq . ($extension ? '.' . $extension : '');
            $targetPath = $targetDir . '/' . $filename;
            $seq++;
        }

        if (!@rename($stagedPath, $targetPath)) {
            if (!@copy($stagedPath, $targetPath)) {
                throw new \RuntimeException("Failed to move staged file into uploads: {$stagedPath} -> {$targetPath}");
            }
            @unlink($stagedPath);
        }

        $byteSize = filesize($targetPath);
        $checksum = hash_file('sha256', $targetPath);
        $mimeType = function_exists('mime_content_type') ? (@mime_content_type($targetPath) ?: 'application/octet-stream') : 'application/octet-stream';
        $mediaTypeId = $this->resolveMediaTypeId($mimeType);

        $now = now()->format('Y-m-d H:i:s');
        $doObjectId = DB::table('object')->insertGetId([
            'class_name' => 'QubitDigitalObject',
            'created_at' => $now,
            'updated_at' => $now,
            'serial_number' => 0,
        ]);

        $webPath = '/uploads/r/' . $ioId . '/';

        DB::table('digital_object')->insert([
            'id' => $doObjectId,
            'object_id' => $ioId,
            'usage_id' => \AhgCore\Services\DigitalObjectService::USAGE_MASTER,
            'mime_type' => $mimeType,
            'media_type_id' => $mediaTypeId,
            'name' => $filename,
            'path' => $webPath,
            'byte_size' => $byteSize,
            'checksum' => $checksum,
            'checksum_type' => 'sha256',
            'parent_id' => null,
        ]);

        // heratio#1745 duplicate check and heratio#1744 technical metadata,
        // as on the record-page upload. Neither can fail the ingest.
        \AhgCore\Services\DigitalObjectService::flagChecksumDuplicates((int) $doObjectId);
        try {
            \AhgCore\Services\DigitalObjectService::extractMetadataForMaster((int) $doObjectId);
        } catch (\Throwable $e) {
            \Log::warning('Technical metadata on ingest failed: '.$e->getMessage(), ['do_id' => $doObjectId]);
        }

        // Audio and video: queue the playable MP4/MP3 copy (ingest made none, so
        // a WMV or MOV that came in this way - including SharePoint capture - never played).
        try {
            \AhgCore\Services\DigitalObjectService::queueMediaDerivatives((int) $doObjectId, $mediaTypeId ? (int) $mediaTypeId : null, $mimeType);
        } catch (\Throwable $e) {
            \Log::warning('Queuing media derivatives on ingest failed: '.$e->getMessage(), ['do_id' => $doObjectId]);
        }

        // Auto metadata extraction (closes #86 Phase 6 for the ingest path).
        // Mirrors the wire-up in DigitalObjectController::upload: fires the
        // shared orchestrator against the file at its canonical location,
        // captures a secondary audit row with sector + extracted/written
        // fields. Failures are non-fatal so a broken extractor cannot break
        // the ingest itself. Gated on meta_extract_on_upload (default true).
        try {
            $extractor = app(\AhgMetadataExtraction\Services\MetadataExtractionService::class);
            $result = $extractor->extractAndApplyOnUpload($ioId, $targetPath);
            if (!empty($result['written']) || !empty($result['extracted_fields'])) {
                \AhgCore\Support\AuditLog::captureSecondaryMutation($ioId, 'information_object', 'metadata_extraction_apply', [
                    'data' => [
                        'sector'            => $result['sector'] ?? null,
                        'extracted_fields'  => $result['extracted_fields'] ?? [],
                        'written'           => $result['written'] ?? [],
                        'skipped'           => $result['skipped'] ?? [],
                        'digital_object_id' => $doObjectId,
                        'filename'          => $filename,
                        'source'            => 'ingest',
                    ],
                ]);
            }
        } catch (\Throwable $e) {
            \Log::warning('Metadata extraction on ingest failed: ' . $e->getMessage(), [
                'io_id' => $ioId,
                'do_id' => $doObjectId,
                'trace_first' => $e->getFile() . ':' . $e->getLine(),
            ]);
        }

        return $doObjectId;
    }

    protected function resolveMediaTypeId(string $mimeType): int
    {
        $type = explode('/', $mimeType)[0] ?? '';
        return match ($type) {
            'image' => \AhgCore\Services\DigitalObjectService::MEDIA_IMAGE,
            'audio' => \AhgCore\Services\DigitalObjectService::MEDIA_AUDIO,
            'video' => \AhgCore\Services\DigitalObjectService::MEDIA_VIDEO,
            'text' => \AhgCore\Services\DigitalObjectService::MEDIA_TEXT,
            'application' => in_array($mimeType, [
                'application/pdf', 'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/rtf', 'application/vnd.oasis.opendocument.text',
            ]) ? \AhgCore\Services\DigitalObjectService::MEDIA_TEXT
              : \AhgCore\Services\DigitalObjectService::MEDIA_OTHER,
            default => \AhgCore\Services\DigitalObjectService::MEDIA_OTHER,
        };
    }

    // ------------------------------------------------------------------
    // Wizard-step pipeline: parseRows -> saveMappings -> enrichRows
    //
    // Used by IngestController (manual wizard) AND SharePointAutoIngestService
    // (background cron). All three operate on the ingest_session row +
    // ingest_file / ingest_mapping / ingest_row tables; none of them touch
    // the live information_object tree (that's IngestCommitRunner's job).
    // ------------------------------------------------------------------

    /**
     * Discover every ingest_file row in this session, parse it into
     * ingest_row records, and seed ingest_mapping rows for any source
     * column the operator hasn't seen yet. Idempotent on re-parse: an
     * ingest_file with status='parsed' is skipped.
     */
    public function parseRows(int $sessionId): int
    {
        $files = DB::table('ingest_file')
            ->where('session_id', $sessionId)
            ->whereIn('status', ['pending', 'uploaded'])
            ->orderBy('id')
            ->get();

        $totalRowsCreated = 0;
        foreach ($files as $file) {
            $before = (int) DB::table('ingest_row')->where('session_id', $sessionId)->count();
            try {
                switch ($file->file_type) {
                    case 'csv':        $this->parseCsvFile($sessionId, $file); break;
                    case 'sharepoint': $this->parseSharePointFile($sessionId, $file); break;
                    case 'xml':        $this->parseXmlFile($sessionId, $file); break;
                    case 'ead':        $this->parseEadFile($sessionId, $file); break;
                    case 'zip':        $this->parseZipFile($sessionId, $file); break;
                    case 'directory':  $this->parseDirectoryFile($sessionId, $file); break;
                    default:
                        throw new \RuntimeException("Unknown file_type: {$file->file_type}");
                }
                $created = (int) DB::table('ingest_row')->where('session_id', $sessionId)->count() - $before;
                DB::table('ingest_file')->where('id', $file->id)->update([
                    'status'    => 'parsed',
                    'row_count' => $created,
                ]);
                $totalRowsCreated += $created;
            } catch (\Throwable $e) {
                // Shown on the Upload step: our own messages only, never a raw
                // database or file system error.
                DB::table('ingest_file')->where('id', $file->id)->update([
                    'status'        => 'error',
                    'error_message' => $e instanceof IngestFileException ? $e->getMessage() : __('The file could not be read.'),
                ]);
                \Log::warning("IngestService::parseRows failed for ingest_file id={$file->id}: " . $e->getMessage());
            }
        }
        return $totalRowsCreated;
    }

    /**
     * Apply the operator's mapping decisions from the Map step.
     *
     * @param array<int,array{id:int,target_field:?string,is_ignored:int,default_value:?string,transform:?string}> $mappings
     */
    public function saveMappings(int $sessionId, array $mappings): void
    {
        foreach ($mappings as $m) {
            $id = (int) ($m['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            DB::table('ingest_mapping')
                ->where('id', $id)
                ->where('session_id', $sessionId)
                ->update([
                    'target_field'  => $m['target_field']  ?? null,
                    'is_ignored'    => (int) ($m['is_ignored'] ?? 0),
                    'default_value' => $m['default_value'] ?? null,
                    'transform'     => $m['transform']     ?? null,
                ]);
        }
    }

    /**
     * Walk every ingest_row, project its source `data` through ingest_mapping,
     * and write the result into `enriched_data`. The validator + commit runner
     * read enriched_data as their canonical input - anything written to
     * `data` that has no mapping (or a mapping flagged is_ignored) is dropped.
     *
     * Also promotes a few specific enriched fields back onto the ingest_row
     * row itself (title / legacy_id / level_of_description) so the Map and
     * Preview UIs can show sensible summaries without re-decoding the JSON.
     */
    public function enrichRows(int $sessionId): int
    {
        $mappings = DB::table('ingest_mapping')
            ->where('session_id', $sessionId)
            ->where('is_ignored', 0)
            ->get();
        if ($mappings->isEmpty()) {
            return 0;
        }

        $rows = DB::table('ingest_row')
            ->where('session_id', $sessionId)
            ->orderBy('id')
            ->get();

        $updated = 0;
        foreach ($rows as $row) {
            $enriched = $this->mapRowData($row, $mappings);
            // The source typed with a folder upload has no column to map.
            $source = (json_decode((string) $row->data, true) ?: [])['provenanceSource'] ?? null;
            if ($source !== null) {
                $enriched['provenanceSource'] = $source;
            }
            DB::table('ingest_row')->where('id', $row->id)->update([
                'enriched_data'        => json_encode($enriched, JSON_UNESCAPED_UNICODE),
                'title'                => $enriched['title']               ?? $row->title,
                'legacy_id'            => $enriched['legacyId']            ?? $row->legacy_id,
                'level_of_description' => $enriched['levelOfDescription']  ?? $row->level_of_description,
                // "Use hierarchy from the file" reads this column; it was never filled.
                'parent_id_ref'        => $enriched['parentId']            ?? null,
            ]);
            $updated++;
        }
        return $updated;
    }

    /**
     * One ingest_row's source data through the session's mappings: target
     * field => value (default value when the cell is empty, transform applied).
     */
    public function mapRowData(object $row, iterable $mappings): array
    {
        $data = $row->data ? json_decode((string) $row->data, true) : [];
        $data = is_array($data) ? $data : [];
        $mapped = [];
        foreach ($mappings as $m) {
            if (empty($m->target_field) || ! empty($m->is_ignored)) {
                continue;
            }
            $raw = $data[$m->source_column] ?? null;
            $value = ($raw === null || $raw === '') ? ($m->default_value ?? null) : $raw;
            if ($value !== null && ! empty($m->transform)) {
                $value = $this->applyMappingTransform((string) $value, (string) $m->transform);
            }
            $mapped[$m->target_field] = $value;
        }

        return $mapped;
    }

    /**
     * The first rows of a session for the Map step preview, each with
     * ->mapped (non-empty mapped values) and ->title from the title mapping.
     */
    public function previewRows(int $sessionId, int $limit = 5): \Illuminate\Support\Collection
    {
        $mappings = $this->getMappings($sessionId);

        return DB::table('ingest_row')
            ->where('session_id', $sessionId)
            ->orderBy('row_number')
            ->limit($limit)
            ->get()
            ->each(function ($row) use ($mappings) {
                $row->mapped = array_filter($this->mapRowData($row, $mappings), fn ($v) => $v !== null && $v !== '');
                $row->title = $row->mapped['title'] ?? $row->title;
            });
    }

    // ------------------------------------------------------------------
    // Per-file parsers used by parseRows().
    // ------------------------------------------------------------------

    /**
     * Directory ingest: one record per file found under the staged folder
     * (recursive). Each row carries the file path directly on
     * digital_object_path (the commit runner reads that) and a title derived
     * from the filename. A single title mapping is created so the Map step is
     * usable for adding shared metadata (default values) across the batch.
     */
    private function parseDirectoryFile(int $sessionId, object $file): void
    {
        $dir = (string) $file->stored_path;
        if (!is_dir($dir)) {
            throw new IngestFileException(__('The folder was not found.'));
        }

        // Collect files (recursive), natural sort by path.
        $paths = [];
        $it = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $f) {
            if ($f->isFile()) {
                $paths[] = $f->getPathname();
            }
        }
        natcasesort($paths);

        // Custodial provenance captured for the whole batch on the ingest_file
        // row (#1385 follow-up). Embedded into every row's data so the commit
        // runner can write one provenance_entry per ingested record.
        $provenanceSource = isset($file->provenance_source) ? trim((string) $file->provenance_source) : '';

        // Ensure a title mapping exists so Map/enrich works.
        if (!DB::table('ingest_mapping')->where('session_id', $sessionId)->where('source_column', 'title')->exists()) {
            DB::table('ingest_mapping')->insert([
                'session_id' => $sessionId, 'source_column' => 'title',
                'target_field' => 'title', 'is_ignored' => 0, 'sort_order' => 1,
            ]);
        }

        $rowNumber = (int) (DB::table('ingest_row')->where('session_id', $sessionId)->max('row_number') ?? 0);
        foreach ($paths as $path) {
            $base = pathinfo($path, PATHINFO_FILENAME);
            $title = ucfirst(str_replace(['_', '-'], ' ', $base));
            $data = ['title' => $title, 'digitalObjectPath' => $path, 'levelOfDescription' => 'Item'];
            if ($provenanceSource !== '') {
                $data['provenanceSource'] = $provenanceSource;
            }
            $rowNumber++;
            DB::table('ingest_row')->insert([
                'session_id' => $sessionId,
                'row_number' => $rowNumber,
                'title' => $title,
                'digital_object_path' => $path,
                'level_of_description' => 'Item',
                'data' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'is_valid' => 0,
                'is_excluded' => 0,
                'created_at' => now(),
            ]);
        }
    }

    private function parseCsvFile(int $sessionId, object $file): void
    {
        $path = (string) $file->stored_path;
        if (!is_file($path)) {
            throw new IngestFileException(__('The uploaded file was not found.'));
        }
        $delimiter = $file->delimiter ?: ',';
        $encoding  = $file->encoding  ?: 'UTF-8';

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new IngestFileException(__('The uploaded file could not be opened.'));
        }
        try {
            $headers = !empty($file->headers) ? json_decode((string) $file->headers, true) : null;
            if (!is_array($headers) || empty($headers)) {
                $firstRow = fgetcsv($handle, 0, $delimiter);
                if ($firstRow === false || $firstRow === null) {
                    throw new IngestFileException(__('The file is empty.'));
                }
                $headers = [];
                foreach ($firstRow as $h) {
                    $headers[] = trim($this->toUtf8((string) $h, $encoding));
                }
                DB::table('ingest_file')->where('id', $file->id)->update(['headers' => json_encode($headers)]);
            }

            $this->ensureMappingsForColumns($sessionId, $headers);

            $startRow = (int) (DB::table('ingest_row')->where('session_id', $sessionId)->max('row_number') ?? 0);
            $rowNumber = $startRow;
            while (($cells = fgetcsv($handle, 0, $delimiter)) !== false) {
                // fgetcsv yields [null] for blank lines; a spreadsheet row with
                // nothing in it is skipped too. Either keeps its number, so row N
                // is still the Nth row under the headings.
                if ($cells === [null] || implode('', array_map('strval', $cells)) === '') {
                    $rowNumber++;
                    continue;
                }
                if (count($cells) < count($headers)) {
                    $cells = array_pad($cells, count($headers), null);
                }
                $data = [];
                foreach ($headers as $i => $h) {
                    $v = $cells[$i] ?? null;
                    $data[$h] = is_string($v) ? $this->toUtf8($v, $encoding) : $v;
                }
                $rowNumber++;
                DB::table('ingest_row')->insert([
                    'session_id' => $sessionId,
                    'row_number' => $rowNumber,
                    'legacy_id'  => $data['legacyId'] ?? $data['legacy_id'] ?? null,
                    'title'      => $data['title']    ?? null,
                    'data'       => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'is_valid'   => 0,
                    'is_excluded'=> 0,
                    'created_at' => now(),
                ]);
            }
        } finally {
            fclose($handle);
        }
    }

    private function parseSharePointFile(int $sessionId, object $file): void
    {
        $sidecar = !empty($file->sidecar_json) ? json_decode((string) $file->sidecar_json, true) : [];
        if (!is_array($sidecar)) {
            $sidecar = [];
        }
        $listFields = $sidecar['sp_list_item_fields'] ?? [];
        if (!is_array($listFields)) {
            $listFields = [];
        }

        // Source data = SharePoint listItem fields + a small set of file-
        // level synthetic keys (prefixed with _ to avoid collisions with
        // operator-defined column names).
        $data = $listFields + [
            '_filename'        => $file->original_name,
            '_mime_type'       => $file->mime_type,
            '_file_size'       => $file->file_size,
            '_sp_web_url'      => $sidecar['sp_web_url']      ?? null,
            '_sp_last_modified'=> $sidecar['sp_last_modified']?? null,
            '_sp_created'      => $sidecar['sp_created']      ?? null,
            '_sp_item_id'      => $sidecar['sp_item_id']      ?? null,
        ];

        $this->ensureMappingsForColumns($sessionId, array_keys($data));

        $rowNumber = (int) (DB::table('ingest_row')->where('session_id', $sessionId)->max('row_number') ?? 0) + 1;
        DB::table('ingest_row')->insert([
            'session_id'          => $sessionId,
            'row_number'          => $rowNumber,
            'title'               => $data['Title'] ?? $data['title'] ?? $file->original_name,
            'digital_object_path' => $file->stored_path,
            'data'                => json_encode($data, JSON_UNESCAPED_UNICODE),
            'checksum_sha256'     => $file->source_hash,
            'is_valid'            => 0,
            'is_excluded'         => 0,
            'created_at'          => now(),
        ]);
    }

    private function parseXmlFile(int $sessionId, object $file): void
    {
        libxml_use_internal_errors(true);
        $xml = @simplexml_load_file((string) $file->stored_path);
        if ($xml === false) {
            throw new IngestFileException(__('The file is not valid XML.'));
        }

        // An EAD finding aid usually has the extension .xml too.
        if (strtolower($xml->getName()) === 'ead') {
            $this->parseEadFile($sessionId, $file);

            return;
        }

        // Strategy: treat each immediate child of root as one row, and
        // flatten its first-level children into the data dict. If the root
        // itself looks like a single record (no repeating child name), fall
        // back to a single-row ingest.
        $items = [];
        $childNames = [];
        foreach ($xml->children() as $child) {
            $childNames[] = $child->getName();
        }
        $hasRepeats = count($childNames) > count(array_unique($childNames));
        if ($hasRepeats || count($childNames) > 1) {
            foreach ($xml->children() as $child) {
                $items[] = $this->flattenXmlNode($child);
            }
        } else {
            $items[] = $this->flattenXmlNode($xml);
        }

        $allKeys = [];
        foreach ($items as $item) {
            $allKeys = array_unique(array_merge($allKeys, array_keys($item)));
        }
        $this->ensureMappingsForColumns($sessionId, $allKeys);

        $startRow = (int) (DB::table('ingest_row')->where('session_id', $sessionId)->max('row_number') ?? 0);
        foreach ($items as $i => $data) {
            DB::table('ingest_row')->insert([
                'session_id' => $sessionId,
                'row_number' => $startRow + $i + 1,
                'title'      => $data['title'] ?? $data['Title'] ?? null,
                'data'       => json_encode($data, JSON_UNESCAPED_UNICODE),
                'is_valid'   => 0,
                'is_excluded'=> 0,
                'created_at' => now(),
            ]);
        }
    }

    private function parseEadFile(int $sessionId, object $file): void
    {
        libxml_use_internal_errors(true);
        $xml = @simplexml_load_file((string) $file->stored_path);
        if ($xml === false) {
            throw new IngestFileException(__('The file is not valid XML.'));
        }
        $items = [];
        $this->walkEadComponents($xml, $items, null);
        if (empty($items)) {
            throw new IngestFileException(__('The EAD file holds no descriptions.'));
        }

        $allKeys = [];
        foreach ($items as $item) {
            $allKeys = array_unique(array_merge($allKeys, array_keys($item)));
        }
        $this->ensureMappingsForColumns($sessionId, $allKeys);

        $startRow = (int) (DB::table('ingest_row')->where('session_id', $sessionId)->max('row_number') ?? 0);
        foreach ($items as $i => $data) {
            DB::table('ingest_row')->insert([
                'session_id'           => $sessionId,
                'row_number'           => $startRow + $i + 1,
                'legacy_id'            => $data['legacyId'],
                'parent_id_ref'        => $data['parentId'] ?? null,
                'level_of_description' => $data['level'] ?? null,
                'title'                => $data['unittitle'] ?? null,
                'data'                 => json_encode($data, JSON_UNESCAPED_UNICODE),
                'is_valid'             => 0,
                'is_excluded'          => 0,
                'created_at'           => now(),
            ]);
        }
    }

    /**
     * #1395(G) - reject a zip-bomb before extraction: cap entry count + total
     * uncompressed size. \ZipArchive::extractTo() has no such limit, so a small
     * archive can fill the disk.
     */
    private function assertZipNotBomb(\ZipArchive $zip): void
    {
        $maxFiles = 20000;
        $maxBytes = 5 * 1024 * 1024 * 1024; // 5 GB uncompressed
        if ($zip->numFiles > $maxFiles) {
            $zip->close();
            throw new IngestFileException(__('The ZIP file holds too many files.'));
        }
        $total = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $total += (int) ($stat['size'] ?? 0);
            if ($total > $maxBytes) {
                $zip->close();
                throw new IngestFileException(__('The ZIP file is too large when unpacked (limit 5 GB).'));
            }
        }
    }

    private function parseZipFile(int $sessionId, object $file): void
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('PHP ZipArchive extension is not installed.');
        }
        $zipPath = (string) $file->stored_path;
        $zip = new \ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new IngestFileException(__('The file is not a valid ZIP file.'));
        }
        $extractDir = dirname($zipPath) . '/extracted_' . $file->id;
        if (!is_dir($extractDir) && !mkdir($extractDir, 0775, true) && !is_dir($extractDir)) {
            $zip->close();
            throw new \RuntimeException("Cannot create extract dir: {$extractDir}");
        }
        $this->assertZipNotBomb($zip);
        $zip->extractTo($extractDir);
        $zip->close();

        DB::table('ingest_file')->where('id', $file->id)->update(['extracted_path' => $extractDir]);

        // Locate the CSV (or CSVs) inside; everything else is left in place
        // for IngestCommitRunner to attach as digital objects.
        $csvFiles = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(
            $extractDir,
            \FilesystemIterator::SKIP_DOTS,
        ));
        foreach ($it as $entry) {
            if ($entry->isFile() && strtolower($entry->getExtension()) === 'csv') {
                $csvFiles[] = (string) $entry;
            }
        }
        if (empty($csvFiles)) {
            throw new IngestFileException(__('The ZIP file holds no CSV file. Add the CSV with one row per record.'));
        }
        foreach ($csvFiles as $csvPath) {
            $virtual = (object) [
                'id'          => $file->id,
                'stored_path' => $csvPath,
                'delimiter'   => $file->delimiter ?? null,
                'encoding'    => $file->encoding  ?? null,
                'headers'     => null,
            ];
            $this->parseCsvFile($sessionId, $virtual);
        }
    }

    // ------------------------------------------------------------------
    // Small helpers shared by parseRows + enrichRows.
    // ------------------------------------------------------------------

    /** The fields a column can map to, per descriptive standard (also used by the SharePoint mapping screen). */
    public static function targetFieldsFor(string $standard): array
    {
        return array_keys(IngestFields::labels((object) ['standard' => $standard]));
    }

    /** Map-step fields for a session: its record type, sector and standard decide. */
    public static function targetFieldsForSession(object $session): array
    {
        return array_keys(IngestFields::labels($session));
    }

    private function ensureMappingsForColumns(int $sessionId, array $columns): void
    {
        // A column already named after a field ("title", "Scope and content",
        // "level_of_description") is mapped to it straight away; before this every
        // column started unmapped, even "title".
        // A gallery or museum session also knows common spreadsheet headings
        // ("Artist", "Medium", "Accession number"), see SectorImportFields.
        $session = $this->getSession($sessionId) ?? (object) [];

        $existing = DB::table('ingest_mapping')
            ->where('session_id', $sessionId)
            ->pluck('source_column')
            ->all();
        $existingSet = array_flip($existing);
        $sort = (int) (DB::table('ingest_mapping')->where('session_id', $sessionId)->max('sort_order') ?? 0) + 1;
        foreach ($columns as $col) {
            if (!is_string($col) || $col === '') {
                continue;
            }
            if (isset($existingSet[$col])) {
                continue;
            }
            DB::table('ingest_mapping')->insert([
                'session_id'    => $sessionId,
                'source_column' => $col,
                'target_field'  => IngestFields::autoMap($col, $session),
                'is_ignored'    => 0,
                'sort_order'    => $sort++,
            ]);
            $existingSet[$col] = true;
        }
    }

    private function flattenXmlNode(\SimpleXMLElement $node): array
    {
        $out = [];
        // Attributes appear as @name keys, matching the convention in
        // ahg-display/ahg-search highlighting.
        foreach ($node->attributes() as $aName => $aVal) {
            $out['@' . $aName] = (string) $aVal;
        }
        $children = $node->children();
        if (count($children) === 0) {
            $text = trim((string) $node);
            if ($text !== '') {
                $out['_text'] = $text;
            }
            return $out;
        }
        foreach ($children as $child) {
            $key = $child->getName();
            $val = $this->xmlText($child);
            // If we've seen the key before, keep the first value but append
            // newline-separated extras so repeating elements don't drop data
            // silently. The operator can still pick which copy to map onto
            // a single target_field in the Map step.
            if (isset($out[$key])) {
                $out[$key] = $out[$key] . "\n" . $val;
            } else {
                $out[$key] = $val;
            }
        }
        return $out;
    }

    /**
     * The finding aid itself (archdesc) and every component in it, each with
     * its place in the tree as legacyId / parentId, so "Use hierarchy from
     * the file" rebuilds the nesting.
     */
    private function walkEadComponents(\SimpleXMLElement $node, array &$out, ?string $parent): void
    {
        $name = $node->getName();
        if ($name === 'archdesc' || $name === 'c' || preg_match('/^c\d{1,2}$/', $name)) {
            $level = (string) ($node['level'] ?? '');
            $row = ['legacyId' => 'ead-'.(count($out) + 1), 'parentId' => $parent,
                'level' => $level === 'otherlevel' ? (string) ($node['otherlevel'] ?? '') : $level];
            $parts = isset($node->did) ? iterator_to_array($node->did->children(), false) : [];
            foreach ($node->children() as $child) {
                if (! preg_match('/^(did|dsc|c|c\d{1,2})$/', $child->getName())) {
                    $parts[] = $child;
                }
            }
            foreach ($parts as $part) {
                $value = $this->xmlText($part);
                if ($value !== '') {
                    $key = $part->getName();
                    $row[$key] = isset($row[$key]) ? $row[$key]."\n".$value : $value;
                }
            }
            $out[] = $row;
            $parent = $row['legacyId'];
        }
        foreach ($node->children() as $child) {
            $this->walkEadComponents($child, $out, $parent);
        }
    }

    /** All the text in a node (a title may hold <emph>, a scope note <p>), without its <head>, one paragraph per line. */
    private function xmlText(\SimpleXMLElement $node): string
    {
        $dom = dom_import_simplexml($node);
        $blocks = [];
        foreach ($dom->childNodes as $child) {
            if ($child->nodeName === 'p') {
                $blocks[] = $child->textContent;
            }
        }
        $text = $blocks ?: [$dom->textContent];

        return implode("\n", array_filter(array_map(fn ($t) => trim((string) preg_replace('/\s+/u', ' ', $t)), $text), 'strlen'));
    }

    private function applyMappingTransform(string $value, string $transform): string
    {
        return match ($transform) {
            'trim'       => trim($value),
            'uppercase'  => mb_strtoupper($value, 'UTF-8'),
            'lowercase'  => mb_strtolower($value, 'UTF-8'),
            'titlecase'  => mb_convert_case($value, MB_CASE_TITLE, 'UTF-8'),
            'date_iso'   => $this->coerceDateToIso($value),
            'strip_html' => trim(strip_tags($value)),
            default      => $value,
        };
    }

    private function coerceDateToIso(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return $value;
        }
        $ts = strtotime($value);
        return $ts !== false ? date('Y-m-d', $ts) : $value;
    }

    private function toUtf8(string $value, string $encoding): string
    {
        $encoding = strtoupper($encoding);
        if ($encoding === 'UTF-8' || $encoding === '') {
            return $value;
        }
        $converted = @mb_convert_encoding($value, 'UTF-8', $encoding);
        return is_string($converted) ? $converted : $value;
    }
}
