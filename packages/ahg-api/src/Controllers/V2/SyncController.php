<?php

namespace AhgApi\Controllers\V2;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class SyncController extends BaseApiController
{
    use \AhgApi\Concerns\BuildsOperationResults;

    /**
     * GET /api/v2/sync/changes - Get changes since a given timestamp.
     */
    public function changes(Request $request): JsonResponse
    {
        $request->validate([
            'since' => 'required|date',
            'entity_types' => 'nullable|string', // comma-separated
            'limit' => 'nullable|integer|min:1|max:500',
        ]);

        $since = $request->get('since');
        $limit = min(500, (int) $request->get('limit', 100));
        $types = $request->get('entity_types')
            ? explode(',', $request->get('entity_types'))
            : ['informationobject'];

        $changes = [];

        if (in_array('informationobject', $types)) {
            $ioChanges = DB::table('information_object as io')
                ->join('object', 'io.id', '=', 'object.id')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
                ->join('slug', 'io.id', '=', 'slug.object_id')
                ->where('io.id', '!=', 1)
                ->where('object.updated_at', '>=', $since)
                ->tap(fn ($q) => $this->onlyReadable($q, $request))
                ->select('io.id', 'slug.slug', I18nFallback::col('ioi', 'title', 'title'), 'io.identifier',
                    'object.created_at', 'object.updated_at')
                ->orderBy('object.updated_at')
                ->limit($limit)
                ->get()
                ->map(fn ($r) => [
                    'entity_type' => 'informationobject',
                    'id' => $r->id,
                    'slug' => $r->slug,
                    'title' => $r->title,
                    'identifier' => $r->identifier,
                    'action' => $r->created_at >= $since ? 'created' : 'updated',
                    'updated_at' => $r->updated_at,
                ]);

            $changes = array_merge($changes, $ioChanges->toArray());
        }

        if (in_array('actor', $types)) {
            $actorChanges = DB::table('actor')
                ->join('object', 'actor.id', '=', 'object.id')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $this->culture, required: true))
                ->join('slug', 'actor.id', '=', 'slug.object_id')
                ->where('object.class_name', 'QubitActor')
                ->where('actor.parent_id', '!=', 0)
                ->where('object.updated_at', '>=', $since)
                ->tap(fn ($q) => $this->onlyReadableActors($q, $request))
                ->select('actor.id', 'slug.slug', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                    'object.created_at', 'object.updated_at')
                ->orderBy('object.updated_at')
                ->limit($limit)
                ->get()
                ->map(fn ($r) => [
                    'entity_type' => 'actor',
                    'id' => $r->id,
                    'slug' => $r->slug,
                    'name' => $r->name,
                    'action' => $r->created_at >= $since ? 'created' : 'updated',
                    'updated_at' => $r->updated_at,
                ]);

            $changes = array_merge($changes, $actorChanges->toArray());
        }

        // Sort by updated_at
        usort($changes, fn ($a, $b) => $a['updated_at'] <=> $b['updated_at']);

        return $this->success([
            'since' => $since,
            'count' => count($changes),
            'changes' => array_slice($changes, 0, $limit),
        ]);
    }

    /**
     * Audit H-07: the change feed lists only what this caller may read. Every
     * caller: their tenant and their per-record read permission. Staff
     * (administrators, editors) also see drafts and restricted records, like
     * the catalogue; everyone else only published records that no ICIP, ODRL,
     * embargo or classification rule withholds (DisclosureGate).
     */
    protected function onlyReadable($query, Request $request): void
    {
        $userId = (int) $this->apiUserId($request);
        \AhgCore\Support\TenantScope::apply($query, 'io.repository_id');
        if (! $this->isStaff($request)) {
            $gate = app(\AhgCore\Services\DisclosureGate::class);
            $gate->wherePublished($query, 'io');
            $gate->excludeRestricted($query, 'io.id');
        }
        \AhgCore\Services\AclService::excludeUnreadable($query, 'io.id', $userId ?: null);
    }

    /**
     * Authorities in the change feed: published and not embargoed for
     * non-staff; for a tenant-scoped caller only those linked by an event to
     * a record in their tenant (authorities carry no repository of their own).
     */
    protected function onlyReadableActors($query, Request $request): void
    {
        if (! $this->isStaff($request)) {
            // No signed-in web user on a key request, so this applies the
            // public rule (published, not embargoed).
            \AhgCore\Services\AclService::addActorVisibilityCriteria($query, 'actor.id');
        }
        if (\AhgCore\Support\TenantScope::getActiveRepoId() !== null) {
            $query->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('event as te')
                    ->join('information_object as tio', 'tio.id', '=', 'te.object_id')
                    ->whereColumn('te.actor_id', 'actor.id');
                \AhgCore\Support\TenantScope::apply($q, 'tio.repository_id');
            });
        }
    }

    /**
     * POST /api/v2/sync/batch - Batch sync operations from mobile.
     */
    public function batch(Request $request): JsonResponse
    {
        $input = $request->validate([
            'operations' => 'required|array|min:1|max:100',
            'operations.*.entity_type' => 'required|string',
            'operations.*.action' => 'required|in:create,update',
            'operations.*.slug' => 'nullable|string',
            'operations.*.data' => 'required|array',
            'operations.*.client_id' => 'nullable|string',
        ]);

        // Audit H-03: every operation is authorised (scope, tenant, ACL, lock)
        // before any runs; one refusal writes nothing.
        if ($deny = \AhgApi\Services\ApiWriteGuard::preflight($request, array_map(fn ($op) => ['action' => $op['action'], 'slug' => $op['slug'] ?? null, 'data' => $op['data']], $input['operations']))) {
            return $deny;
        }

        $results = [];

        foreach ($input['operations'] as $idx => $op) {
            $isCreate = $op['action'] === 'create';
            // For now, only informationobject sync is supported
            if ($op['entity_type'] !== 'informationobject') {
                $outcome = ['success' => false, 'body' => [], 'error' => "Sync not yet supported for entity type: {$op['entity_type']}"];
            } elseif (! $isCreate && empty($op['slug'])) {
                $outcome = ['success' => false, 'body' => [], 'error' => 'Invalid action or missing slug for update.'];
            } else {
                try {
                    $subRequest = Request::create('/', $isCreate ? 'POST' : 'PUT', $op['data']);
                    $subRequest->attributes = $request->attributes;
                    $ctrl = app(DescriptionController::class);
                    // H-13: counted by status AND body, not by "no exception".
                    $outcome = $this->operationOutcome($isCreate ? $ctrl->store($subRequest) : $ctrl->update($op['slug'], $subRequest));
                } catch (\Throwable $e) {
                    $outcome = $this->operationFailure($e);
                }
            }

            $row = [
                'index' => $idx,
                'success' => $outcome['success'],
                'client_id' => $op['client_id'] ?? null,
            ];
            if ($isCreate) {
                $row['server_id'] = $outcome['success'] ? ($outcome['body']['data']['id'] ?? null) : null;
                $row['slug'] = $outcome['success'] ? ($outcome['body']['data']['slug'] ?? null) : null;
            } else {
                $row['slug'] = $op['slug'] ?? null;
            }
            if (! $outcome['success']) {
                $row['error'] = $outcome['error'];
            }
            $results[] = $row;
        }

        return $this->success($this->operationEnvelope($results, 'results'));
    }
}
