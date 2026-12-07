<?php

/**
 * RicManageController - RiC-O (Records in Contexts) description editor.
 *
 * (c) 2026 Johan Pieterse / Plain Sailing iSystems. AGPL-3.0-or-later.
 *
 * Cloned from AhgDacsManage\Controllers\DacsManageController (#1425). The
 * cataloguing surface is standard-agnostic AtoM plumbing; the RiC-specific
 * parts are: source_standard = 'RiC-O 1.0', the display-standard dropdown reads
 * taxonomy 70 (NOT the stale 52 the DACS clone still uses), and a RiC-O JSON-LD
 * preview built from the existing ahg/ric engine - guarded so the form still
 * renders if the engine is absent (standalone-install guarantee).
 */

namespace AhgRicManage\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\Concerns\EditsStandardDescription;
use AhgCore\Support\Concerns\LoadsObjectProperties;
use AhgCore\Support\Concerns\PersistsObjectProperties;
use AhgCore\Support\I18nFallback;

class RicManageController extends Controller
{
    use EditsStandardDescription;

    use LoadsObjectProperties;

    use PersistsObjectProperties;

    public function edit(Request $request, string $slug)
    {
        $culture = app()->getLocale();

        $io = $this->findIoForEdit($slug, $culture);
        if (! $io) {
            abort(404);
        }

        if ($request->isMethod('post')) {
            return $this->saveEditForm($request, $io, $slug, 'ahgricmanage.edit', __('Description saved (RiC-O).'), customFields: false);
        }

        $dropdowns = $this->getFormDropdowns($culture);

        // RiC-O JSON-LD preview from the engine (guarded). Absent engine ->
        // null, and the view simply omits the panel.
        $ricJsonLd = $this->serializeRic($io->id);

        return view('ric-manage::edit', array_merge(
            [
                'io' => $io,
                'events' => $this->eventsWithActors($io->id, $culture),
                'creators' => $this->creatorsOf($io->id, $culture),
                'notes' => $this->notesOf($io->id, $culture)->whereNotIn('type_id', [220, 174])->values(),
                'subjects' => $this->termAccessPoints($io->id, 35, $culture),
                'places' => $this->termAccessPoints($io->id, 42, $culture),
                'genres' => $this->termAccessPoints($io->id, 78, $culture),
                'nameAccessPoints' => $this->nameAccessPoints($io->id, $culture),
                'publicationStatusId' => $this->publicationStatusId($io->id),
                'materialLanguages' => $this->loadSerializedProperty($io->id, 'language', $culture),
                'materialScripts' => $this->loadSerializedProperty($io->id, 'script', $culture),
                'languageNotes' => $this->loadProperty($io->id, 'languageNotes', $culture),
                'languageOfDescription' => $this->loadProperty($io->id, 'languageOfDescription', $culture),
            ] + $this->parentLink($io, $culture) + [
                'ricJsonLd' => $ricJsonLd,
                // In-editor SHACL / RiC-O conformance (#1425 A3). Runs on every GET,
                // which is also the page a save redirects to - so it doubles as the
                // post-save conformance report. Non-blocking: violations are shown, the
                // record still saves. Null when the engine/validator is unavailable.
                'ricValidation' => $this->validateRic($ricJsonLd),
                'existingInstantiations' => $this->manualInstantiations((int) $io->id, app()->getLocale()),
                'existingEvents' => $this->nonCreatorEvents((int) $io->id, app()->getLocale()),
            ],
            $dropdowns
        ));
    }

    /**
     * Persist a RiC-O description onto an EXISTING information object (#1425 /
     * dynamic-standard form). Extracted from edit()'s POST branch so the same
     * save runs whether the operator used the standalone RiC editor OR picked
     * "RiC" on the archival-description create/edit form (dispatched from
     * InformationObjectController::store()/update()). Common IO/i18n columns +
     * RiC-specific properties + access points + status, then a best-effort
     * triplestore sync. Does not redirect - the caller owns the response.
     */
    public function persist(int $ioId, Request $request): void
    {
        [$fingerprintBefore, $auditBefore] = $this->beginStandardSave($ioId); // #1536, #676
        $culture = app()->getLocale();

        $this->saveIoRow($ioId, $request, $this->archivalIoValues($request) + [
            'source_standard' => config('ric-manage.source_standard', 'RiC-O 1.0'),
        ]);
        $this->saveIoI18n($ioId, $culture, $request);

        $this->saveProperty($ioId, 'languageNotes', $request->input('languageNotes'), $culture);
        $this->saveProperty($ioId, 'languageOfDescription', $request->input('languageOfDescription'), $culture);
        $this->saveSerializedProperty($ioId, 'language', $request->input('materialLanguages', []), $culture);
        $this->saveSerializedProperty($ioId, 'script', $request->input('materialScripts', []), $culture);

        $this->replaceCreators($ioId, $request, $culture);

        // Access points (subject 35 / place 42 / genre 78).
        $this->replaceTermRelations($ioId, $request, 'subjectAccessPointIds', 35);
        $this->replaceTermRelations($ioId, $request, 'placeAccessPointIds', 42);
        $this->replaceTermRelations($ioId, $request, 'genreAccessPointIds', 78);

        $this->replaceRelations($ioId, $request, 'nameAccessPointIds', 161, $culture);

        // The `status` table has no source_culture column (object_id,
        // type_id, status_id, id, serial_number) - do not write one.
        $this->savePublicationStatus($ioId, $request);

        \AhgInformationObjectManage\Services\InformationObjectService::touchIfChanged((int) $ioId, $fingerprintBefore); // #1536: only on a real change

        // #1425 tail: manual rico:Instantiation rows from the repeatable
        // editor (create / update / delete, diffed against the record's
        // existing manual instantiations; auto-derived ones are untouched).
        $this->syncManualInstantiations($ioId, $request);

        // #1425 tail: rico:Event rows from the repeatable editor. Diffed
        // against the record's existing NON-creator events (type != 111);
        // Creation (type 111) is owned by the creators block above.
        $this->syncEvents($ioId, $request, $culture);

        // #676: audit after the event sync, so event-count changes are in the diff.
        $this->captureStandardAudit($ioId, $auditBefore);

        // Keep the RiC triplestore in step if the engine is present. Guarded
        // and best-effort - a sync hiccup must never fail the save.
        $this->syncRic($ioId);
    }

    /**
     * #1425 tail: reconcile the record's manual rico:Instantiation rows with the
     * repeatable editor's submission. Rows carry an optional [id]; existing
     * manual instantiations not present in the submission are deleted. Auto-
     * derived instantiations (source='auto', e.g. the digital-object backfill)
     * are never touched. No-op unless the ahg/ric engine is present.
     */
    /**
     * The record's manual rico:Instantiation rows (with i18n label/note) for the
     * edit form. Empty collection when the engine/table is absent.
     */
    private function manualInstantiations(int $ioId, string $culture)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('ric_instantiation')) {
            return collect();
        }
        $hasSource = \Illuminate\Support\Facades\Schema::hasColumn('ric_instantiation', 'source');

        return DB::table('ric_instantiation as ri')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_instantiation_i18n as rii', 'ri.id', $culture))
            ->where('ri.record_id', $ioId)
            ->when($hasSource, fn ($q) => $q->where('ri.source', 'manual'))
            ->orderBy('ri.id')
            ->select('ri.id', 'ri.carrier_type', 'ri.mime_type', 'ri.extent_value', 'ri.extent_unit',
                     I18nFallback::col('rii', 'title', 'title'), I18nFallback::col('rii', 'description', 'description'))
            ->get();
    }

    /**
     * The record's NON-creator events (type != 111) for the edit form, with
     * their i18n display date / agent label / note.
     */
    private function nonCreatorEvents(int $ioId, string $culture)
    {
        return DB::table('event as e')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n as ei', 'e.id', $culture))
            ->where('e.object_id', $ioId)
            ->where('e.type_id', '!=', 111)
            ->orderBy('e.id')
            ->select('e.id', 'e.type_id', 'e.start_date', 'e.end_date',
                     I18nFallback::col('ei', 'date', 'date_display'), I18nFallback::col('ei', 'name', 'agent'), I18nFallback::col('ei', 'description', 'description'))
            ->get();
    }

    /**
     * #1425 tail: reconcile the record's rico:Event rows (excluding Creation,
     * type 111) with the repeatable editor's submission. Each row carries an
     * optional [id]; existing non-creator events absent from the submission are
     * deleted. Events are AtoM object+event+event_i18n rows (agent label + note
     * in i18n); the RiC serializer already emits them.
     */
    private function syncEvents(int $ioId, Request $request, string $culture): void
    {
        $rows = (array) $request->input('events', []);
        $existing = DB::table('event')->where('object_id', $ioId)
            ->where('type_id', '!=', 111)->pluck('id')->map(fn ($id) => (int) $id)->all();
        $kept = [];

        foreach ($rows as $row) {
            $row = (array) $row;
            $typeId = (int) ($row['type_id'] ?? 0);
            $display = trim((string) ($row['date_display'] ?? ''));
            $agent = trim((string) ($row['agent'] ?? ''));
            $note = trim((string) ($row['description'] ?? ''));
            $start = trim((string) ($row['start_date'] ?? ''));
            $end = trim((string) ($row['end_date'] ?? ''));
            // Skip empty rows.
            if ($typeId <= 0 && $display === '' && $agent === '' && $note === '' && $start === '') {
                continue;
            }

            $id = (int) ($row['id'] ?? 0);
            if ($id > 0 && in_array($id, $existing, true)) {
                DB::table('event')->where('id', $id)->update([
                    'type_id' => $typeId ?: null,
                    'start_date' => $start ?: null,
                    'end_date' => $end ?: null,
                ]);
                DB::table('event_i18n')->updateOrInsert(
                    ['id' => $id, 'culture' => $culture],
                    ['date' => $display ?: null, 'name' => $agent ?: null, 'description' => $note ?: null]
                );
                $kept[] = $id;
            } else {
                $eventId = DB::table('object')->insertGetId([
                    'class_name' => 'QubitEvent',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('event')->insert([
                    'id' => $eventId,
                    'object_id' => $ioId,
                    'type_id' => $typeId ?: null,
                    'start_date' => $start ?: null,
                    'end_date' => $end ?: null,
                    'source_culture' => $culture,
                ]);
                DB::table('event_i18n')->insert([
                    'id' => $eventId,
                    'culture' => $culture,
                    'date' => $display ?: null,
                    'name' => $agent ?: null,
                    'description' => $note ?: null,
                ]);
            }
        }

        foreach (array_diff($existing, $kept) as $goneId) {
            DB::table('event_i18n')->where('id', $goneId)->delete();
            DB::table('event')->where('id', $goneId)->delete();
            DB::table('object')->where('id', $goneId)->delete();
        }
    }

    private function syncManualInstantiations(int $ioId, Request $request): void
    {
        if (! class_exists(\AhgRic\Services\RicEntityService::class)
            || ! \Illuminate\Support\Facades\Schema::hasTable('ric_instantiation')) {
            return;
        }

        $service = app(\AhgRic\Services\RicEntityService::class);
        $rows = (array) $request->input('instantiations', []);

        $hasSource = \Illuminate\Support\Facades\Schema::hasColumn('ric_instantiation', 'source');
        $existing = DB::table('ric_instantiation')->where('record_id', $ioId)
            ->when($hasSource, fn ($q) => $q->where('source', 'manual'))
            ->pluck('id')->map(fn ($id) => (int) $id)->all();
        $kept = [];

        foreach ($rows as $row) {
            $row = (array) $row;
            $title = trim((string) ($row['title'] ?? ''));
            $note = trim((string) ($row['description'] ?? ''));
            $carrier = trim((string) ($row['carrier_type'] ?? ''));
            // Skip wholly-empty rows (a stray "Add" the operator never filled in).
            if ($title === '' && $note === '' && $carrier === '' && trim((string) ($row['extent_value'] ?? '')) === '') {
                continue;
            }

            $data = [
                'record_id' => $ioId,
                'title' => $title !== '' ? $title : 'Instantiation',
                'description' => $note !== '' ? $note : null,
                'carrier_type' => $carrier !== '' ? $carrier : null,
                'mime_type' => trim((string) ($row['mime_type'] ?? '')) ?: null,
                'extent_value' => trim((string) ($row['extent_value'] ?? '')) !== '' ? $row['extent_value'] : null,
                'extent_unit' => trim((string) ($row['extent_unit'] ?? '')) ?: null,
                'source' => 'manual',
            ];

            $id = (int) ($row['id'] ?? 0);
            if ($id > 0 && in_array($id, $existing, true)) {
                $service->updateInstantiation($id, $data);
                $kept[] = $id;
            } else {
                $service->createInstantiation($data);
            }
        }

        // Delete manual instantiations the operator removed.
        foreach (array_diff($existing, $kept) as $goneId) {
            try {
                $service->deleteInstantiation((int) $goneId);
            } catch (\Throwable $e) {
                // best-effort; a delete hiccup must not fail the whole save
            }
        }
    }

    /**
     * Render the RiC-O field partial for the dynamic-standard swap (#1425).
     * Empty for create (no slug), populated for edit. Returns the view so the
     * dispatcher can echo it as the AJAX response.
     */
    public function fieldsPartial(Request $request, ?string $slug = null)
    {
        $culture = app()->getLocale();
        $dropdowns = $this->getFormDropdowns($culture);
        $data = ['io' => null, 'subjects' => collect(), 'places' => collect(),
                 'genres' => collect(), 'nameAccessPoints' => collect(), 'publicationStatusId' => null,
                 'existingInstantiations' => collect(), 'existingEvents' => collect()];

        if ($slug && ($io = $this->findIoForPartial($slug, $culture))) {
            $data['io'] = $io;
            $data['existingInstantiations'] = $this->manualInstantiations((int) $io->id, $culture);
            $data['existingEvents'] = $this->nonCreatorEvents((int) $io->id, $culture);
            foreach ([['subjects', 35], ['places', 42], ['genres', 78]] as [$key, $tax]) {
                $data[$key] = $this->fallbackTermAccessPoints($io->id, $tax, $culture);
            }
            $data['nameAccessPoints'] = $this->fallbackNameAccessPoints($io->id, $culture, withActorId: true);
            $data['publicationStatusId'] = $this->publicationStatusId($io->id);
        }

        return view('ric-manage::_fields', array_merge($data, $dropdowns));
    }

    /**
     * RiC-O conformance for the serialized entity (#1425 A3): SHACL shapes +
     * mandatory-field + referential-integrity checks via the engine's
     * ShaclValidationService. Returns ['valid'=>bool,'errors'=>[],'warnings'=>[]]
     * or null when there is nothing to validate / the validator is absent. The
     * RiC record type maps to the RiC-O 'Record' shape.
     */
    private function validateRic(?array $jsonLd): ?array
    {
        if (! is_array($jsonLd) || empty($jsonLd)) {
            return null;
        }
        if (! class_exists(\AhgRic\Services\ShaclValidationService::class)) {
            return null;
        }
        try {
            $type = $jsonLd['rico:type'] ?? 'Record';

            return app(\AhgRic\Services\ShaclValidationService::class)->validateBeforeSave($jsonLd, $type);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * RiC-O JSON-LD for the record, or null when the engine is unavailable.
     * The plugin must render its form on a bare install where ahg/ric might not
     * be booted, so every call into it is guarded.
     */
    private function serializeRic(int $ioId): ?array
    {
        if (! class_exists(\AhgRic\Services\RicSerializationService::class)) {
            return null;
        }
        try {
            $out = app(\AhgRic\Services\RicSerializationService::class)->serializeRecord($ioId);

            return is_array($out) && ! isset($out['error']) ? $out : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Best-effort triplestore sync after a save; never throws. */
    private function syncRic(int $ioId): void
    {
        if (! class_exists(\AhgRic\Services\FusekiSyncService::class)) {
            return;
        }
        try {
            $svc = app(\AhgRic\Services\FusekiSyncService::class);
            if (method_exists($svc, 'syncRecord')) {
                $svc->syncRecord($ioId);
            }
        } catch (\Throwable $e) {
            // no-op
        }
    }

    private function getFormDropdowns(string $culture): array
    {
        return [
            'levels' => $this->archivalLevelOptions($culture),
            'repositories' => $this->repositoryOptions($culture),
            'descriptionStatuses' => $this->termOptions(44, $culture),
            'descriptionDetails' => $this->termOptions(43, $culture),
            // Taxonomy 70 - the real description-standard taxonomy. NOT 52 (the
            // stale value the DACS clone still carries; #1425 risk note).
            'displayStandards' => $this->termOptions(70, $culture),
            'eventTypes' => $this->termOptions(40, $culture),
        ];
    }
}
