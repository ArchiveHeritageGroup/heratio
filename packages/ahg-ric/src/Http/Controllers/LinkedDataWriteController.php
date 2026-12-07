<?php

/**
 * LinkedDataWriteController - RiC linked-data API writes: create, update and delete entities, agents, records, repositories, functions and relations, and content upload
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * This file is part of Heratio.
 */

namespace AhgRic\Http\Controllers;

use AhgRic\Services\RicEntityService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * RiC linked-data API writes: create, update and delete entities, agents, records, repositories, functions and relations, and content upload
 *
 * Split out of LinkedDataApiController (shared code in LinkedDataApiControllerBase).
 */
class LinkedDataWriteController extends LinkedDataApiControllerBase
{
    private function assertEntityTypeAllowed(string $type): void
    {
        if (!in_array($type, ['places', 'rules', 'activities', 'instantiations'])) {
            abort(404, 'Unknown entity type');
        }
    }

    /**
     * POST /api/ric/v1/{type}
     * Create a Place, Rule, Activity, or Instantiation.
     */
    public function createEntity(Request $request, string $type): JsonResponse
    {
        $this->assertEntityTypeAllowed($type);
        $data = $request->all();
        try {
            $id = match ($type) {
                'places' => $this->entities->createPlace($data),
                'rules' => $this->entities->createRule($data),
                'activities' => $this->entities->createActivity($data),
                'instantiations' => $this->entities->createInstantiation($data),
            };
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            \AhgRic\Support\AuditLog::record($request, 'create', self::singularEntityType($type), $id, $data);
            return response()->json([
                'id' => $id,
                'slug' => $slug,
                'type' => self::singularEntityType($type),
                'href' => "/api/ric/v1/{$type}/" . ($slug ?: $id),
            ], 201);
        } catch (\Throwable $e) {
            Log::error('[RiC API] createEntity failed', ['type' => $type, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * PATCH /api/ric/v1/{type}/{id}
     * Update a Place, Rule, Activity, or Instantiation by ID.
     */
    public function updateEntity(Request $request, string $type, int $id): JsonResponse
    {
        $this->assertEntityTypeAllowed($type);
        $data = $request->all();
        try {
            match ($type) {
                'places' => $this->entities->updatePlace($id, $data),
                'rules' => $this->entities->updateRule($id, $data),
                'activities' => $this->entities->updateActivity($id, $data),
                'instantiations' => $this->entities->updateInstantiation($id, $data),
            };
            \AhgRic\Support\AuditLog::record($request, 'update', self::singularEntityType($type), $id, $data);
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            Log::error('[RiC API] updateEntity failed', ['type' => $type, 'id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/ric/v1/entities/{id}
     * Generic delete-by-id: looks up class_name via the object table and
     * dispatches to the appropriate deletePlace/deleteRule/... method.
     * Useful for UIs that hold an id but not a type.
     */
    public function deleteEntityById(int $id): JsonResponse
    {
        $className = DB::table('object')->where('id', $id)->value('class_name');
        if (!$className) {
            return response()->json(['error' => 'Entity not found', 'id' => $id], 404);
        }
        $typeMap = [
            'RicPlace' => 'places', 'RicRule' => 'rules',
            'RicActivity' => 'activities', 'RicInstantiation' => 'instantiations',
        ];
        $type = $typeMap[$className] ?? null;
        if (!$type) {
            return response()->json(['error' => "Cannot delete entity of class {$className}"], 422);
        }
        return $this->deleteEntity($type, $id);
    }

    /**
     * DELETE /api/ric/v1/{type}/{id}
     */
    public function deleteEntity(string $type, int $id): JsonResponse
    {
        $this->assertEntityTypeAllowed($type);
        try {
            match ($type) {
                'places' => $this->entities->deletePlace($id),
                'rules' => $this->entities->deleteRule($id),
                'activities' => $this->entities->deleteActivity($id),
                'instantiations' => $this->entities->deleteInstantiation($id),
            };
            \AhgRic\Support\AuditLog::record(request(), 'delete', self::singularEntityType($type), $id);
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            Log::error('[RiC API] deleteEntity failed', ['type' => $type, 'id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/ric/v1/agents
     * Create an agent (rico:Agent). Required: name. Optional: entity_type_id,
     * description_identifier, history, mandates, etc.
     */
    public function createAgent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:1024',
            'entity_type_id' => 'nullable|integer',
            'description_identifier' => 'nullable|string|max:1024',
            'parent_id' => 'nullable|integer',
        ]) + $request->except(['name', 'entity_type_id', 'description_identifier', 'parent_id']);

        try {
            $id = $this->entities->createAgent($data);
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            \AhgRic\Support\AuditLog::record($request, 'create', 'agent', $id, $data);
            return response()->json([
                'id' => $id,
                'slug' => $slug,
                'type' => 'agent',
                'href' => "/api/ric/v1/agents/" . ($slug ?: $id),
            ], 201);
        } catch (\Throwable $e) {
            Log::error('[RiC API] createAgent failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * PATCH /api/ric/v1/agents/{id}
     */
    public function updateAgent(Request $request, int $id): JsonResponse
    {
        $exists = DB::table('actor')->where('id', $id)->exists();
        if (!$exists) {
            return response()->json(['error' => 'Agent not found', 'id' => $id], 404);
        }
        try {
            $this->entities->updateAgent($id, $request->all());
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            Log::error('[RiC API] updateAgent failed', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/ric/v1/agents/{id}
     */
    public function deleteAgent(int $id): JsonResponse
    {
        $exists = DB::table('actor')->where('id', $id)->exists();
        if (!$exists) {
            return response()->json(['error' => 'Agent not found', 'id' => $id], 404);
        }
        try {
            $this->entities->deleteAgent($id);
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            Log::error('[RiC API] deleteAgent failed', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/ric/v1/records
     * Create an information_object (rico:Record / rico:RecordSet). Required: title.
     */
    public function createRecord(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:1024',
            'identifier' => 'nullable|string|max:1024',
            'level_of_description_id' => 'nullable|integer',
            'repository_id' => 'nullable|integer',
            'parent_id' => 'nullable|integer',
        ]) + $request->except(['title', 'identifier', 'level_of_description_id', 'repository_id', 'parent_id']);

        try {
            $id = $this->entities->createRecord($data);
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            \AhgRic\Support\AuditLog::record($request, 'create', 'record', $id, $data);
            return response()->json([
                'id' => $id,
                'slug' => $slug,
                'type' => 'record',
                'href' => "/api/ric/v1/records/" . ($slug ?: $id),
            ], 201);
        } catch (\Throwable $e) {
            Log::error('[RiC API] createRecord failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * PATCH /api/ric/v1/records/{id}
     */
    public function updateRecord(Request $request, int $id): JsonResponse
    {
        $exists = DB::table('information_object')->where('id', $id)->exists();
        if (!$exists) {
            return response()->json(['error' => 'Record not found', 'id' => $id], 404);
        }
        try {
            $this->entities->updateRecord($id, $request->all());
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            Log::error('[RiC API] updateRecord failed', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/ric/v1/records/{id}
     * Refuses if the record has descendants (see RicEntityService::deleteRecord).
     */
    public function deleteRecord(int $id): JsonResponse
    {
        $exists = DB::table('information_object')->where('id', $id)->exists();
        if (!$exists) {
            return response()->json(['error' => 'Record not found', 'id' => $id], 404);
        }
        try {
            $this->entities->deleteRecord($id);
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\RuntimeException $e) {
            // e.g. "has descendants"
            return response()->json(['error' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            Log::error('[RiC API] deleteRecord failed', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/ric/v1/repositories
     * Create a Repository (ISDIAH). Required: name.
     */
    public function createRepository(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:1024'])
            + $request->except(['name']);
        try {
            $id = $this->entities->createRepository($data);
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            \AhgRic\Support\AuditLog::record($request, 'create', 'repository', $id, $data);
            return response()->json([
                'id' => $id, 'slug' => $slug, 'type' => 'repository',
                'href' => "/api/ric/v1/repositories/" . ($slug ?: $id),
            ], 201);
        } catch (\Throwable $e) {
            Log::error('[RiC API] createRepository failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function updateRepository(Request $request, int $id): JsonResponse
    {
        if (!DB::table('repository')->where('id', $id)->exists()) {
            return response()->json(['error' => 'Repository not found', 'id' => $id], 404);
        }
        try {
            $this->entities->updateRepository($id, $request->all());
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function deleteRepository(int $id): JsonResponse
    {
        if (!DB::table('repository')->where('id', $id)->exists()) {
            return response()->json(['error' => 'Repository not found', 'id' => $id], 404);
        }
        try {
            $this->entities->deleteRepository($id);
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 409);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/ric/v1/functions
     * Create a Function (ISDF). Required: name.
     */
    public function createFunction(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => 'required|string|max:1024'])
            + $request->except(['name']);
        try {
            $id = $this->entities->createFunction($data);
            $slug = DB::table('slug')->where('object_id', $id)->value('slug');
            \AhgRic\Support\AuditLog::record($request, 'create', 'function', $id, $data);
            return response()->json([
                'id' => $id, 'slug' => $slug, 'type' => 'function',
                'href' => "/api/ric/v1/functions/{$id}",
            ], 201);
        } catch (\Throwable $e) {
            Log::error('[RiC API] createFunction failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function updateFunction(Request $request, int $id): JsonResponse
    {
        if (!DB::table('function_object')->where('id', $id)->exists()) {
            return response()->json(['error' => 'Function not found', 'id' => $id], 404);
        }
        try {
            $this->entities->updateFunction($id, $request->all());
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function deleteFunctionEntity(int $id): JsonResponse
    {
        if (!DB::table('function_object')->where('id', $id)->exists()) {
            return response()->json(['error' => 'Function not found', 'id' => $id], 404);
        }
        try {
            $this->entities->deleteFunction($id);
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/ric/v1/relations
     */
    public function createRelation(Request $request): JsonResponse
    {
        $request->validate([
            'subject_id' => 'required|integer',
            'object_id' => 'required|integer',
            'relation_type' => 'required|string',
        ]);
        try {
            $id = $this->entities->createRelation(
                (int) $request->input('subject_id'),
                (int) $request->input('object_id'),
                $request->input('relation_type'),
                $request->only(['start_date', 'end_date', 'certainty', 'evidence'])
            );
            return response()->json(['id' => $id], 201);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * PATCH /api/ric/v1/relations/{id}
     */
    public function updateRelation(Request $request, int $id): JsonResponse
    {
        try {
            $this->entities->updateRelation(
                $id,
                $request->only(['start_date', 'end_date', 'certainty', 'evidence', 'relation_type'])
            );
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * DELETE /api/ric/v1/relations/{id}
     */
    public function deleteRelation(int $id): JsonResponse
    {
        try {
            $this->entities->deleteRelation($id);
            return response()->json(['success' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    /**
     * POST /api/ric/v1/upload
     * Multipart file upload. Returns {id, url, mime, size, filename}.
     * The url is publicly reachable - nginx serves /uploads/ directly.
     */
    public function uploadContent(Request $request): JsonResponse
    {
        if (!$request->hasFile('file')) {
            return response()->json(['error' => 'no_file', 'message' => 'POST a multipart form with a "file" part.'], 400);
        }
        $file = $request->file('file');
        if (!$file->isValid()) {
            return response()->json(['error' => 'invalid_file', 'message' => $file->getErrorMessage()], 422);
        }

        // Capture file metadata BEFORE move() - once the temp file moves,
        // SplFileInfo's stat-based methods (getSize / getMimeType) fail.
        $origName = $file->getClientOriginalName();
        $origMime = $file->getClientMimeType() ?: ($file->getMimeType() ?: 'application/octet-stream');
        $origSize = $file->getSize();

        $maxBytes = (int) (config('ahg-env.openric_upload_max_bytes') ?? 100 * 1024 * 1024); // 100 MB default
        if ($origSize > $maxBytes) {
            return response()->json(['error' => 'too_large', 'message' => "Max upload size is {$maxBytes} bytes."], 413);
        }

        // Destination: /usr/share/nginx/OpenRiC/storage/app/uploads/YYYY/MM/{uuid}.{ext}
        $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
        $uuid = (string) \Illuminate\Support\Str::uuid();
        $relative = sprintf('%s/%s/%s.%s', date('Y'), date('m'), $uuid, $ext);
        $absRoot = storage_path('app/uploads');
        $absPath = $absRoot . '/' . $relative;
        if (!is_dir(dirname($absPath))) {
            mkdir(dirname($absPath), 0775, true);
        }
        $file->move(dirname($absPath), basename($absPath));

        // Build public URL - nginx serves storage/app/uploads/* at /uploads/*.
        $publicBase = rtrim(config('app.url'), '/');
        $url = $publicBase . '/uploads/' . $relative;

        // Record a row in digital_object so the file is discoverable alongside
        // RiC entities. AtoM's schema: digital_object.id is not auto-increment
        // - it's a foreign key into object(id) for class-table inheritance. So
        // we insert an object row first (class_name=QubitDigitalObject), then
        // use its id for the digital_object row.
        $digitalObjectId = null;
        try {
            $digitalObjectId = \Illuminate\Support\Facades\DB::table('object')->insertGetId([
                'class_name'    => 'QubitDigitalObject',
                'created_at'    => now(),
                'updated_at'    => now(),
                'serial_number' => 0,
            ]);
            \Illuminate\Support\Facades\DB::table('digital_object')->insert([
                'id'        => $digitalObjectId,
                'name'      => $origName,
                'path'      => $relative,
                'mime_type' => $origMime,
                'byte_size' => $origSize,
            ]);
        } catch (\Throwable $e) {
            Log::warning('[uploadContent] digital_object insert failed: ' . $e->getMessage());
            $digitalObjectId = null;
        }

        // Generate a default-size thumbnail on upload if the file is an image.
        // Other sizes are generated lazily on first GET /thumbnail request.
        $thumbnailUrl = null;
        if (str_starts_with($origMime, 'image/')) {
            try {
                \AhgRic\Support\Thumbnailer::ensure($absPath);
                $thumbnailUrl = \AhgRic\Support\Thumbnailer::publicUrlFor($absPath);
            } catch (\Throwable $e) {
                Log::warning('[uploadContent] thumbnail generation failed: ' . $e->getMessage());
            }
        }

        return response()->json([
            'id'            => $digitalObjectId ?: $uuid,
            'url'           => $url,
            'thumbnail_url' => $thumbnailUrl,
            'mime'          => $origMime,
            'size'          => $origSize,
            'filename'      => $origName,
            'path'          => $relative,
        ], 201);
    }
}
