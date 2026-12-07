<?php

/**
 * IngestController - Controller for Heratio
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



namespace AhgIngest\Controllers;

use AhgIngest\Services\IngestService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class IngestController extends Controller
{
    protected IngestService $service;

    public function __construct()
    {
        $this->service = new IngestService();
    }

    public function index()
    {
        $isAdmin = auth()->check() && \AhgCore\Services\AclService::canAdmin(auth()->id());

        // Admins see all sessions, regular users see only their own
        $sessions = $isAdmin
            ? $this->service->getSessions()
            : $this->service->getSessions(auth()->id());

        return view('ahg-ingest::index', compact('sessions', 'isAdmin'));
    }

    /**
     * Download CSV template for a sector.
     * Migrated from AtoM ahgIngestPlugin downloadTemplate action.
     */
    public function downloadTemplate(Request $request, string $sector = 'archive')
    {
        // Gallery and museum: their own columns, as CSV or Excel (audit I2).
        if (in_array($sector, ['gallery', 'museum'], true)) {
            [$headings, $sample] = \AhgIngest\Services\SectorImportFields::template($sector);

            return $request->query('format') === 'xlsx'
                ? $this->xlsxTemplate($sector, $headings, $sample)
                : $this->csvResponse([$headings], 'ingest_template_'.$sector.'.csv');
        }

        $fields = [
            'legacyId', 'parentId', 'identifier', 'title', 'levelOfDescription',
            'extentAndMedium', 'repository', 'archivalHistory', 'acquisition',
            'scopeAndContent', 'appraisal', 'accruals', 'arrangement',
            'accessConditions', 'reproductionConditions', 'language',
            'physicalCharacteristics', 'findingAids', 'locationOfOriginals',
            'locationOfCopies', 'relatedUnitsOfDescription', 'publicationNote',
            'digitalObjectPath', 'digitalObjectURI', 'generalNote',
            'subjectAccessPoints', 'placeAccessPoints', 'nameAccessPoints',
            'genreAccessPoints', 'descriptionIdentifier', 'institutionIdentifier',
            'rules', 'descriptionStatus', 'levelOfDetail', 'revisionHistory',
            'languageOfDescription', 'scriptOfDescription', 'sources',
            'archivistNote', 'publicationStatus', 'physicalObjectName',
            'physicalObjectLocation', 'physicalObjectType',
            'alternativeIdentifiers', 'alternativeIdentifierLabels',
            'creationDates', 'creationDatesStart', 'creationDatesEnd', 'creators',
            'culture',
        ];

        $sectorFields = match ($sector) {
            'library' => ['isbn', 'author', 'publisher', 'callNumber'],
            'dam' => ['assetId', 'assetType', 'resolution', 'colorSpace'],
            default => [],
        };

        $allFields = array_values(array_unique(array_merge($sectorFields, $fields)));

        return $this->csvResponse([$allFields, array_fill(0, count($allFields), '')], 'ingest_template_'.$sector.'.csv');
    }

    private function csvResponse(array $rows, string $filename)
    {
        $handle = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Excel template: the column headings on the first sheet (fill one row
     * per object), and a Notes sheet with the rules and an example row.
     */
    private function xlsxTemplate(string $sector, array $headings, array $sample)
    {
        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $sheet = $book->getActiveSheet()->setTitle(ucfirst($sector));
        $sheet->fromArray($headings, null, 'A1');
        $sheet->getStyle([1, 1, count($headings), 1])->getFont()->setBold(true);
        foreach (range(1, count($headings)) as $col) {
            $sheet->getColumnDimensionByColumn($col)->setAutoSize(true);
        }
        $notes = $book->createSheet()->setTitle('Notes');
        $notes->fromArray([
            [__('One row per object. Keep the headings in row 1 of the first sheet; columns may be left out or put in any order.')],
            [__('Object number and Title are required. Object numbers must be unique.')],
            [__('Earliest date and Latest date: YYYY, YYYY-MM or YYYY-MM-DD. Date is the date as it should be shown, e.g. c. 1965.')],
            [__('Artist / creator is linked to the authority record with that name, or a new authority record is created.')],
            [''],
            [__('Example row (fictional):')],
            $headings,
            $sample,
        ], null, 'A1');
        $path = tempnam(sys_get_temp_dir(), 'ingest-template');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($path);

        return response()->download($path, 'ingest_template_'.$sector.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function configure(Request $request, ?int $id = null)
    {
        // For new sessions present a synthetic $session pre-populated from the
        // ingest_* settings so the form's @checked / value="..." patterns
        // pull operator-configured defaults rather than the schema's bare
        // column defaults.
        $session = $id
            ? $this->service->getSession($id)
            : $this->service->configureDefaults();

        if ($request->isMethod('post')) {
            // Expanded `only()` list mirrors the columns now persisted by
            // IngestService::buildSessionRow - previously the form had
            // checkboxes for output_*_path / process_translate / process_format_id /
            // process_face_detect that never reached createSession().
            $config = $request->only([
                'title', 'entity_type', 'sector', 'standard',
                'repository_id', 'parent_id', 'parent_placement',
                'new_parent_title', 'new_parent_level',
                'output_create_records', 'output_generate_sip',
                'output_generate_aip', 'output_generate_dip',
                'output_sip_path', 'output_aip_path', 'output_dip_path',
                'derivative_thumbnails', 'derivative_reference',
                'process_ner', 'process_ocr', 'process_virus_scan',
                'process_summarize', 'process_spellcheck',
                'process_translate', 'process_translate_lang',
                'process_format_id', 'process_face_detect',
                'process_normalize', 'publication_status',
            ]);
            // Imported records may go live only for a user who may publish.
            if (($config['publication_status'] ?? '') !== 'published'
                || ! \AhgCore\Services\AclService::hasPermission(auth()->id(), 'publish')) {
                $config['publication_status'] = 'draft';
            }
            // An unticked checkbox is not sent at all, and buildSessionRow() reads a
            // missing key as "use the site default" (on, for SIP/AIP/DIP) - so
            // unticking did nothing. From this form, a missing checkbox means off.
            foreach (['output_create_records', 'output_generate_sip', 'output_generate_aip', 'output_generate_dip',
                'derivative_thumbnails', 'derivative_reference', 'process_ner', 'process_ocr', 'process_virus_scan',
                'process_summarize', 'process_spellcheck', 'process_translate', 'process_format_id',
                'process_face_detect', 'process_normalize'] as $box) {
                if (! $request->has($box)) {
                    $config[$box] = 0;
                }
            }

            if ($id) {
                $this->service->updateSession($id, $config);
                $this->service->updateSessionStatus($id, 'upload');
                $sessionId = $id;
            } else {
                $sessionId = $this->service->createSession(auth()->id(), $config);
                $this->service->updateSessionStatus($sessionId, 'upload');
            }

            return redirect()->route('ingest.upload', $sessionId);
        }

        $repositories = $this->service->getRepositories();
        $processingAvailable = $this->service->processingAvailability();

        return view('ahg-ingest::configure', compact('session', 'repositories', 'processingAvailable'));
    }

    public function upload(Request $request, int $id)
    {
        $session = $this->service->getSession($id);
        abort_unless($session, 404);

        if ($request->isMethod('post')) {
            return $this->handleUploadPost($request, $id, $session);
        }

        $files = $this->service->getFiles($id);

        $spTenants = [];
        if (class_exists(\AhgSharePoint\Services\SharePointBrowserService::class)) {
            try {
                $spTenants = \Illuminate\Support\Facades\DB::table('sharepoint_tenant')
                    ->where('status', '!=', 'disabled')
                    ->orderBy('name')
                    ->get()
                    ->all();
            } catch (\Throwable $e) {
                $spTenants = [];
            }
        }

        return view('ahg-ingest::upload', compact('session', 'files', 'spTenants'));
    }

    /**
     * Process the upload form: a local folder (webkitdirectory), a single
     * CSV/ZIP/EAD file, or a server directory path. Stages the input, creates
     * the ingest_file row(s), parses to ingest_row and advances to Map.
     */
    private function handleUploadPost(Request $request, int $id, object $session)
    {
        $baseDir = config('ahg-ingest.upload_dir', storage_path('app/ingest')) . '/' . $id;

        $folderFiles = $request->file('folder_files');
        $single = $request->file('ingest_file');
        $dirPath = trim((string) $request->input('directory_path', ''));
        $provenanceSource = trim((string) $request->input('folder_provenance', '')) ?: null;

        try {
            if (is_array($folderFiles) && count($folderFiles) > 0) {
                // Local folder upload → one record per file.
                $dir = $baseDir . '/folder-' . now()->format('YmdHis');
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    throw new \RuntimeException('Cannot create staging directory.');
                }
                $saved = 0;
                $seen = [];
                foreach ($folderFiles as $uf) {
                    if (!$uf || !$uf->isValid()) {
                        continue;
                    }
                    $name = preg_replace('#[^A-Za-z0-9._ \-]#', '_', $uf->getClientOriginalName() ?: ('file_' . $saved));
                    // De-dupe basename collisions (webkitdirectory flattens nested
                    // paths to bare names). Guard against the seen-set AND any name
                    // already on disk, and handle extension-less files cleanly.
                    $candidate = $name;
                    $dup = 0;
                    while (isset($seen[$candidate]) || file_exists($dir . '/' . $candidate)) {
                        $dup++;
                        $ext = pathinfo($name, PATHINFO_EXTENSION);
                        $candidate = pathinfo($name, PATHINFO_FILENAME) . '_' . $dup . ($ext !== '' ? '.' . $ext : '');
                    }
                    $seen[$candidate] = true;
                    $uf->move($dir, $candidate);
                    $saved++;
                }
                if ($saved === 0) {
                    return back()->with('error', __('No files were uploaded from the folder.'));
                }
                \Illuminate\Support\Facades\DB::table('ingest_file')->insert([
                    'session_id' => $id, 'file_type' => 'directory',
                    'original_name' => 'folder (' . $saved . ' files)', 'stored_path' => $dir,
                    'file_size' => 0, 'status' => 'pending', 'created_at' => now(),
                    'provenance_source' => $provenanceSource,
                ]);
            } elseif ($single && $single->isValid()) {
                if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
                    throw new \RuntimeException('Cannot create staging directory.');
                }
                $ext = strtolower($single->getClientOriginalExtension());
                $type = match ($ext) {
                    'csv', 'xlsx', 'xls' => 'csv', 'zip' => 'zip', 'ead' => 'ead', 'xml' => 'xml',
                    default => null,
                };
                if (!$type) {
                    return back()->with('error', __('Unsupported file type. Use CSV, Excel (XLSX/XLS), ZIP, or EAD/XML.'));
                }
                $stored = $baseDir . '/' . now()->format('YmdHis') . '_' . preg_replace('#[^A-Za-z0-9._\-]#', '_', $single->getClientOriginalName());
                $single->move(dirname($stored), basename($stored));
                // A spreadsheet's first sheet, or a CSV saved by Excel (BOM,
                // Windows-1252, semicolons), becomes a plain UTF-8 CSV - the
                // same normalising the Data Migration import uses.
                if ($type === 'csv') {
                    $stored = (new \AhgDataMigration\Services\DataMigrationService)->normaliseUpload($stored, $ext);
                }
                \Illuminate\Support\Facades\DB::table('ingest_file')->insert([
                    'session_id' => $id, 'file_type' => $type,
                    'original_name' => $single->getClientOriginalName(), 'stored_path' => $stored,
                    'file_size' => @filesize($stored) ?: 0, 'status' => 'pending', 'created_at' => now(),
                ]);
            } elseif ($dirPath !== '') {
                // Server directory path (route is already auth+admin gated).
                if (!is_dir($dirPath)) {
                    return back()->with('error', __('Directory not found: ') . $dirPath);
                }
                \Illuminate\Support\Facades\DB::table('ingest_file')->insert([
                    'session_id' => $id, 'file_type' => 'directory',
                    'original_name' => basename($dirPath), 'stored_path' => $dirPath,
                    'file_size' => 0, 'status' => 'pending', 'created_at' => now(),
                    'provenance_source' => $provenanceSource,
                ]);
            } else {
                return back()->with('error', __('Choose a folder, a file, or enter a server directory path.'));
            }

            $this->service->parseRows($id);
            $this->service->updateSessionStatus($id, 'map');

            return redirect()->route('ingest.map', ['id' => $id]);
        } catch (\Throwable $e) {
            return back()->with('error', __('Upload failed: ') . $e->getMessage());
        }
    }

    /**
     * SharePoint AJAX browse endpoint - proxies to SharePointBrowserService.
     */
    public function browseSharePoint(Request $request, int $id)
    {
        abort_unless($this->service->getSession($id), 404);
        if (!class_exists(\AhgSharePoint\Services\SharePointBrowserService::class)) {
            return response()->json(['error' => 'SharePoint package not installed'], 500);
        }
        $browser = app(\AhgSharePoint\Services\SharePointBrowserService::class);
        $tenantId = (int) $request->query('tenant_id');
        $op = (string) $request->query('op');

        try {
            switch ($op) {
                case 'sites':
                    return response()->json(['op' => 'sites', 'sites' => $browser->listSites($tenantId, $request->query('search'))]);
                case 'drives':
                    return response()->json(['op' => 'drives', 'drives' => $browser->listDrives($tenantId, (string) $request->query('site_id'))]);
                case 'children':
                    return response()->json([
                        'op' => 'children',
                        'items' => $browser->listChildren(
                            $tenantId,
                            (string) $request->query('drive_id'),
                            (string) ($request->query('item_id') ?: 'root'),
                        ),
                    ]);
                default:
                    return response()->json(['error' => 'unknown op'], 400);
            }
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Import selected SharePoint items into a session, then redirect to Map step.
     */
    public function importFromSharePoint(Request $request, int $id)
    {
        $session = $this->service->getSession($id);
        abort_unless($session, 404);
        abort_unless(class_exists(\AhgSharePoint\Services\SharePointBrowserService::class), 500, 'SharePoint package not installed');

        $tenantId = (int) $request->input('sp_tenant_id');
        $driveGraphId = (string) $request->input('sp_drive_id');
        $driveName = (string) $request->input('sp_drive_name');
        $siteId = (string) $request->input('sp_site_id');
        $itemIds = (array) $request->input('sp_item_ids', []);

        if ($tenantId <= 0 || $driveGraphId === '' || empty($itemIds)) {
            return back()->with('error', __('SharePoint import requires tenant, drive, and at least one item.'));
        }

        $drivePk = (int) \Illuminate\Support\Facades\DB::table('sharepoint_drive')
            ->where('drive_id', $driveGraphId)
            ->value('id');
        if (!$drivePk) {
            $drivePk = (int) \Illuminate\Support\Facades\DB::table('sharepoint_drive')->insertGetId([
                'tenant_id' => $tenantId,
                'site_id' => $siteId,
                'site_url' => '',
                'drive_id' => $driveGraphId,
                'drive_name' => $driveName,
                'ingest_enabled' => 0,
                'sector' => $session->sector ?? 'archive',
                'default_parent_placement' => 'top_level',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $browser = app(\AhgSharePoint\Services\SharePointBrowserService::class);
        $uploadDir = config('ahg-ingest.upload_dir', storage_path('app/ingest')) . '/' . $id;
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $imported = 0;
        $errors = [];
        foreach ($itemIds as $itemId) {
            try {
                $meta = $browser->getMetadata($tenantId, $driveGraphId, $itemId, true);
                $name = $meta['name'] ?: $itemId;
                $itemDir = $uploadDir . '/' . $itemId;
                if (!is_dir($itemDir)) {
                    mkdir($itemDir, 0775, true);
                }
                $safeName = preg_replace('#[^A-Za-z0-9._ \-]#', '_', $name);
                $destPath = $itemDir . '/' . $safeName;
                $browser->downloadItem($tenantId, $driveGraphId, $itemId, $destPath);

                $checksum = is_file($destPath) ? hash_file('sha256', $destPath) : null;
                $listFields = $meta['_raw']['listItem']['fields'] ?? [];

                \Illuminate\Support\Facades\DB::table('ingest_file')->insert([
                    'session_id' => $id,
                    'file_type' => 'sharepoint',
                    'original_name' => $name,
                    'stored_path' => $destPath,
                    'file_size' => $meta['size'] ?? (filesize($destPath) ?: 0),
                    'mime_type' => $meta['mimeType'] ?? null,
                    'status' => 'pending',
                    'source_hash' => $checksum,
                    'sidecar_json' => json_encode([
                        'sp_drive_id' => $drivePk,
                        'sp_drive_graph_id' => $driveGraphId,
                        'sp_item_id' => $itemId,
                        'sp_etag' => $meta['etag'] ?? null,
                        'sp_web_url' => $meta['webUrl'] ?? null,
                        'sp_list_item_fields' => $listFields,
                        'sp_last_modified' => $meta['lastModifiedDateTime'] ?? null,
                        'sp_created' => $meta['createdDateTime'] ?? null,
                    ]),
                    'created_at' => now(),
                ]);
                ++$imported;
            } catch (\Throwable $e) {
                $errors[] = "{$itemId}: " . $e->getMessage();
            }
        }

        $this->service->updateSession($id, [
            'source' => 'sharepoint_manual',
            'source_id' => $drivePk,
            'source_metadata' => json_encode([
                'sp_drive_id' => $driveGraphId,
                'sp_drive_pk' => $drivePk,
                'sp_drive_name' => $driveName,
                'sp_site_id' => $siteId,
                'sp_item_ids' => $itemIds,
                'imported_at' => now()->toIso8601String(),
            ]),
        ]);

        if ($imported === 0) {
            $msg = __('No SharePoint items could be imported.');
            if (!empty($errors)) {
                $msg .= ' ' . implode('; ', array_slice($errors, 0, 3));
            }
            return back()->with('error', $msg);
        }

        $this->service->parseRows($id);
        $this->service->updateSessionStatus($id, 'map');

        $flash = sprintf(__('Imported %d of %d items.'), $imported, count($itemIds));
        return redirect()->route('ingest.map', ['id' => $id])->with('notice', $flash);
    }

    public function map(Request $request, int $id)
    {
        $session = $this->service->getSession($id);
        abort_unless($session, 404);

        if ($request->isMethod('post')) {
            $action = $request->input('form_action', 'save');
            if ($action === 'save') {
                $payload    = (array) $request->input('target_field', []);
                $ignored    = (array) $request->input('is_ignored', []);
                $defaults   = (array) $request->input('default_value', []);
                $transforms = (array) $request->input('transform', []);
                $mappings   = [];
                foreach ($payload as $mapId => $targetField) {
                    $mappings[] = [
                        'id'            => (int) $mapId,
                        'target_field'  => $targetField !== '' ? $targetField : null,
                        'is_ignored'    => isset($ignored[$mapId]) ? 1 : 0,
                        'default_value' => $defaults[$mapId]   ?? null,
                        'transform'     => $transforms[$mapId] ?? null,
                    ];
                }
                if (!empty($mappings)) {
                    $this->service->saveMappings($id, $mappings);
                }
                if ($request->input('save_as_template') && ($session->source ?? '') === 'sharepoint_manual') {
                    $this->saveSharePointMappingTemplate($id, $session);
                }
                $this->service->enrichRows($id);
                $this->service->updateSessionStatus($id, 'validate');
                return redirect()->route('ingest.validate', ['id' => $id]);
            }
        }

        $mappings     = $this->service->getMappings($id);
        $targetFields = IngestService::targetFieldsForSession($session);
        $sector = \AhgIngest\Services\SectorImportFields::sectorOf($session);
        $targetLabels = $sector ? \AhgIngest\Services\SectorImportFields::labels($sector) : [];
        $sampleRows   = \Illuminate\Support\Facades\DB::table('ingest_row')
            ->where('session_id', $id)
            ->orderBy('row_number')
            ->limit(5)
            ->get();

        return view('ahg-ingest::map', compact('session', 'mappings', 'targetFields', 'targetLabels', 'sampleRows'));
    }

    /**
     * Persist current session's ingest_mapping rows as the default sharepoint_mapping
     * template for the session's source drive.
     */
    private function saveSharePointMappingTemplate(int $sessionId, object $session): void
    {
        $meta = $session->source_metadata ? @json_decode((string) $session->source_metadata, true) : [];
        $drivePk = (int) ($meta['sp_drive_pk'] ?? 0);
        if ($drivePk <= 0 && !empty($meta['sp_drive_id'])) {
            $drivePk = (int) \Illuminate\Support\Facades\DB::table('sharepoint_drive')
                ->where('drive_id', $meta['sp_drive_id'])
                ->value('id');
        }
        if ($drivePk <= 0) {
            session()->flash('error', __('Could not resolve SharePoint drive; mapping template NOT saved.'));
            return;
        }
        \Illuminate\Support\Facades\DB::table('sharepoint_mapping')->where('drive_id', $drivePk)->delete();
        $rows = \Illuminate\Support\Facades\DB::table('ingest_mapping')
            ->where('session_id', $sessionId)
            ->where('is_ignored', 0)
            ->get();
        foreach ($rows as $i => $r) {
            \Illuminate\Support\Facades\DB::table('sharepoint_mapping')->insert([
                'drive_id' => $drivePk,
                'content_type_id' => null,
                'source_field' => $r->source_column,
                'target_field' => $r->target_field,
                'target_standard' => $session->standard ?? 'isadg',
                'transform' => $r->transform,
                'default_value' => $r->default_value,
                'is_required' => 0,
                'sort_order' => (int) ($r->sort_order ?? $i),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function validate(Request $request, int $id)
    {
        $session = $this->service->getSession($id);
        abort_unless($session, 404);

        if ($request->isMethod('post')) {
            $action = $request->get('form_action');

            if ($action === 'proceed') {
                $this->service->updateSessionStatus($id, 'preview');

                return redirect()->route('ingest.preview', $id);
            }
            // The validation page's "Commit (N rows)" button: straight to the
            // commit step. It posted form_action=commit here and fell through to
            // a re-validation, so the button did nothing (10 Nov 2026).
            if ($action === 'commit') {
                $this->service->updateSessionStatus($id, 'commit');

                return redirect()->route('ingest.commit', $id);
            }
        }

        $stats = $this->service->validateSession($id);
        $errors = $this->service->getValidationErrors($id);
        $rowCount = $this->service->getRowCount($id);

        return view('ahg-ingest::validate', compact('session', 'stats', 'errors', 'rowCount'));
    }

    public function preview(Request $request, int $id)
    {
        $session = $this->service->getSession($id);
        abort_unless($session, 404);

        if ($request->isMethod('post')) {
            $action = $request->get('form_action');

            if ($action === 'approve') {
                $this->service->updateSessionStatus($id, 'commit');

                return redirect()->route('ingest.commit', $id);
            }
        }

        $rowCount = $this->service->getRowCount($id);
        $previewRows = (new \AhgIngest\Services\IngestRowValidator($this->service))->previewRows($id);

        return view('ahg-ingest::preview', compact('session', 'rowCount', 'previewRows'));
    }

    public function commit(Request $request, int $id)
    {
        $session = $this->service->getSession($id);
        abort_unless($session, 404);

        // Any POST to this route triggers the commit runner. The existing
        // commit view's "Start Commit" button posts without a form_action
        // field - treat that as the default start action. `form_action=status`
        // is reserved for the AJAX progress poll.
        if ($request->isMethod('post') && $request->input('form_action') !== 'status') {
            try {
                // Large batches run on the queue so the web request doesn't
                // time out. Threshold is configurable; sync remains an option
                // for small batches + sites without a queue worker.
                $threshold = (int) config('heratio.ingest.queue_threshold', 500);
                $rowCount = \Illuminate\Support\Facades\DB::table('ingest_row')
                    ->where('session_id', $id)
                    ->where('is_valid', 1)
                    ->where('is_excluded', 0)
                    ->count();

                if ($threshold > 0 && $rowCount >= $threshold) {
                    // Seed an ingest_job row so the UI polling sees "running"
                    // immediately while the queue worker picks up the job.
                    \Illuminate\Support\Facades\DB::table('ingest_job')->insert([
                        'session_id' => $id,
                        'status' => 'queued',
                        'total_rows' => $rowCount,
                        'processed_rows' => 0,
                        'created_records' => 0,
                        'created_dos' => 0,
                        'error_count' => 0,
                        'created_at' => now(),
                    ]);
                    \AhgIngest\Jobs\IngestCommitJob::dispatch($id);
                    return redirect()->route('ingest.commit', $id)
                        ->with('notice', __('Commit dispatched to queue (:count rows) - this page will auto-refresh as progress lands.', ['count' => $rowCount]));
                }

                $runner = app(\AhgIngest\Services\IngestCommitRunner::class);
                $result = $runner->run($id);
                return redirect()->route('ingest.commit', $id)
                    ->with('notice', __('Commit complete: :created records, :errors errors.', ['created' => $result['created'], 'errors' => $result['errors']]));
            } catch (\Throwable $e) {
                return redirect()->route('ingest.commit', $id)
                    ->with('error', __('Commit failed: :message', ['message' => $e->getMessage()]));
            }
        }

        $job = $this->service->getJobBySession($id);

        return view('ahg-ingest::commit', compact('session', 'job'));
    }

    /**
     * Handle POST actions for ingest sessions.
     */
    public function post(Request $request)
    {
        $action = $request->get('action');
        $id = (int) $request->get('id');

        if ($action === 'delete' && $id) {
            $this->service->deleteSession($id);

            return redirect()->route('ingest.index')->with('notice', __('Ingest session deleted.'));
        }

        if ($action === 'cancel' && $id) {
            $this->service->updateSessionStatus($id, 'cancelled');

            return redirect()->route('ingest.index')->with('notice', __('Ingest session cancelled.'));
        }

        return redirect()->back()->with('error', __('Invalid action.'));
    }
}
