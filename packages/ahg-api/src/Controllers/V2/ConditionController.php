<?php

namespace AhgApi\Controllers\V2;

use AhgCore\Services\AclService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * /api/v2/conditions - condition checks (spectrum_condition_check) and their
 * photos. This used to read a table, ahg_condition_assessment, that no Heratio
 * install has, so every call failed or came back empty, and its photo upload
 * wrote to the public disk. Checks follow the record's read and update
 * permissions; checks synced from ConAss are for administrators and editors
 * only and are changed through /api/v2/condition-sync, never here.
 */
class ConditionController extends BaseApiController
{
    private const FIELDS = [
        'object_id', 'check_date', 'check_reason', 'checked_by', 'overall_condition', 'condition_rating',
        'condition_note', 'recommended_treatment', 'treatment_priority', 'workflow_state', 'created_at', 'updated_at',
    ];

    private function staff(Request $request): bool
    {
        return AclService::canAdmin((int) $this->apiUserId($request));
    }

    /** The check, if this caller may read it. */
    private function readable(Request $request, int $id): ?object
    {
        $check = DB::table('spectrum_condition_check')->where('id', $id)->first();
        if (! $check || (($check->material_type ?? null) === 'conass' && ! $this->staff($request))
            || ! AclService::hasPermission((int) $this->apiUserId($request), 'read', (int) $check->object_id)) {
            return null;
        }

        return $check;
    }

    private function present(object $c): array
    {
        $out = array_intersect_key((array) $c, array_flip(self::FIELDS)) + ['id' => (int) $c->id];
        $out['source'] = ($c->material_type ?? null) === 'conass' ? 'conass' : 'heratio';

        return $out;
    }

    /** API field names (unchanged for callers) to the check's columns. */
    private function columns(array $input): array
    {
        $map = [
            'object_id' => 'object_id', 'condition_type' => 'check_reason', 'condition_rating' => 'condition_rating',
            'description' => 'condition_note', 'assessor' => 'checked_by', 'assessment_date' => 'check_date',
            'recommendations' => 'recommended_treatment', 'status' => 'workflow_state',
        ];
        $row = [];
        foreach ($map as $in => $col) {
            if (array_key_exists($in, $input)) {
                $row[$col] = $input[$in];
            }
        }
        if (isset($row['condition_rating'])) {
            $row['overall_condition'] = $row['condition_rating'];
        }

        return $row;
    }

    /**
     * GET /api/v2/conditions
     */
    public function index(Request $request): JsonResponse
    {
        ['page' => $page, 'limit' => $limit] = $this->paginationParams($request);

        $query = DB::table('spectrum_condition_check');
        if ($status = $request->get('status')) {
            $query->where('workflow_state', $status);
        }
        if (! $this->staff($request)) {
            $query->where(fn ($w) => $w->whereNull('material_type')->orWhere('material_type', '!=', 'conass'));
        }
        AclService::excludeUnreadable($query, 'object_id', (int) $this->apiUserId($request));

        $total = $query->count();
        $rows = $query->orderByDesc('check_date')->orderByDesc('id')
            ->offset(($page - 1) * $limit)->limit($limit)->get()->map(fn ($c) => $this->present($c));

        return $this->paginated($rows, $total, $page, $limit, '/api/v2/conditions');
    }

    /**
     * POST /api/v2/conditions
     */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'object_id' => 'required|integer|exists:information_object,id',
            'condition_type' => 'nullable|string|max:100',
            'condition_rating' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'assessor' => 'nullable|string|max:200',
            'assessment_date' => 'nullable|date',
            'recommendations' => 'nullable|string',
            'status' => 'nullable|string|max:50',
        ]);
        if (! AclService::hasPermission((int) $this->apiUserId($request), 'update', (int) $input['object_id'])) {
            return $this->error('Not Found', 'Description not found.', 404);
        }

        $row = $this->columns($input) + [
            'check_date' => now(),
            'checked_by' => (string) (\Illuminate\Support\Facades\DB::table('user')->where('id', $this->apiUserId($request))->value('username') ?? ''),
            'created_by' => $this->apiUserId($request), 'created_at' => now(), 'updated_at' => now(),
        ];
        $id = DB::table('spectrum_condition_check')->insertGetId($row);

        return $this->success(['id' => $id, 'message' => 'Condition check created.'], 201);
    }

    /**
     * GET /api/v2/conditions/{id}
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $check = $this->readable($request, $id);

        return $check ? $this->success($this->present($check)) : $this->error('Not Found', 'Condition not found.', 404);
    }

    /**
     * PUT /api/v2/conditions/{id}
     */
    public function update(int $id, Request $request): JsonResponse
    {
        $check = $this->writable($request, $id);
        if ($check instanceof JsonResponse) {
            return $check;
        }

        $input = $request->validate([
            'condition_type' => 'nullable|string|max:100',
            'condition_rating' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'assessor' => 'nullable|string|max:200',
            'assessment_date' => 'nullable|date',
            'recommendations' => 'nullable|string',
            'status' => 'nullable|string|max:50',
        ]);
        DB::table('spectrum_condition_check')->where('id', $id)->update($this->columns($input) + ['updated_at' => now()]);

        return $this->success(['id' => $id, 'message' => 'Condition updated.']);
    }

    /**
     * DELETE /api/v2/conditions/{id}
     */
    public function destroy(int $id, Request $request): JsonResponse
    {
        $check = $this->writable($request, $id);
        if ($check instanceof JsonResponse) {
            return $check;
        }
        DB::transaction(function () use ($id) {
            DB::table('spectrum_condition_check_data')->where('condition_check_id', $id)->delete();
            DB::table('spectrum_condition_check')->where('id', $id)->delete();
        });

        return $this->success(['message' => 'Condition deleted.']);
    }

    /** A Heratio check (not a ConAss one) the caller may update, or the error to answer with. */
    private function writable(Request $request, int $id): object
    {
        $check = $this->readable($request, $id);
        if (! $check || ! AclService::hasPermission((int) $this->apiUserId($request), 'update', (int) $check->object_id)) {
            return $this->error('Not Found', 'Condition not found.', 404);
        }
        if (($check->material_type ?? null) === 'conass') {
            return $this->error('Conflict', 'This check came from ConAss. Change it in ConAss; the condition sync keeps Heratio in step.', 409);
        }

        return $check;
    }

    /**
     * GET /api/v2/descriptions/{slug}/conditions
     */
    public function forDescription(string $slug, Request $request): JsonResponse
    {
        $objectId = \AhgCore\Models\Slug::idFor($slug);
        if (! $objectId || ! AclService::hasPermission((int) $this->apiUserId($request), 'read', (int) $objectId)) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        $conditions = DB::table('spectrum_condition_check')->where('object_id', $objectId)
            ->when(! $this->staff($request), fn ($q) => $q->where(fn ($w) => $w->whereNull('material_type')->orWhere('material_type', '!=', 'conass')))
            ->orderByDesc('check_date')->get()->map(fn ($c) => $this->present($c));

        return $this->success(['conditions' => $conditions]);
    }

    /**
     * GET /api/v2/conditions/{id}/photos
     */
    public function photos(int $id, Request $request): JsonResponse
    {
        if (! $this->readable($request, $id)) {
            return $this->error('Not Found', 'Condition not found.', 404);
        }
        $photos = DB::table('spectrum_condition_photo')->where('condition_check_id', $id)->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'photo_type', 'caption', 'original_filename', 'mime_type', 'file_size', 'width', 'height', 'photo_date', 'annotations', 'created_at']);

        return $this->success(['photos' => $photos]);
    }

    /**
     * POST /api/v2/conditions/{id}/photos - kept with the other condition
     * photos, which the upload gate serves only to staff and readers of the record.
     */
    public function uploadPhoto(int $id, Request $request): JsonResponse
    {
        $check = $this->writable($request, $id);
        if ($check instanceof JsonResponse) {
            return $check;
        }
        $request->validate(['photo' => 'required|image|max:20480']); // 20MB

        $file = $request->file('photo');
        $dir = rtrim((string) config('heratio.storage_path'), '/').'/uploads/condition_photos';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $filename = 'check'.$id.'_'.$file->hashName();
        $file->move($dir, $filename);

        $photoId = DB::table('spectrum_condition_photo')->insertGetId([
            'condition_check_id' => $id,
            'source_type' => 'check',
            'photo_type' => 'detail',
            'filename' => $filename,
            'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'file_path' => '/uploads/condition_photos/'.$filename,
            'mime_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'sort_order' => 0,
            'created_by' => $this->apiUserId($request),
            'created_at' => now(),
        ]);

        return $this->success(['photo_id' => $photoId, 'filename' => $file->getClientOriginalName()], 201);
    }

    /**
     * DELETE /api/v2/conditions/{id}/photos/{photoId}
     */
    public function deletePhoto(int $id, int $photoId, Request $request): JsonResponse
    {
        $check = $this->writable($request, $id);
        if ($check instanceof JsonResponse) {
            return $check;
        }
        $photo = DB::table('spectrum_condition_photo')->where('id', $photoId)->where('condition_check_id', $id)->first();
        if (! $photo) {
            return $this->error('Not Found', 'Photo not found.', 404);
        }
        DB::table('spectrum_condition_photo')->where('id', $photoId)->delete();

        return $this->success(['message' => 'Photo deleted.']);
    }
}
