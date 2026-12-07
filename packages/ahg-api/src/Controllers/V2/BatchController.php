<?php

namespace AhgApi\Controllers\V2;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;

class BatchController extends BaseApiController
{
    use \AhgApi\Concerns\BuildsOperationResults;

    /**
     * POST /api/v2/batch
     *
     * Process up to 100 CRUD operations in a single request.
     */
    public function process(Request $request): JsonResponse
    {
        $input = $request->validate([
            'operations' => 'required|array|min:1|max:100',
            'operations.*.operation' => 'required|in:create,update,delete',
            'operations.*.entity' => 'required|in:description',
            'operations.*.slug' => 'nullable|string',
            'operations.*.data' => 'nullable|array',
        ]);

        // Audit H-02/H-03: every operation is authorised (its own scope, the
        // record's tenant, ACL and lock) before any runs; one refusal writes nothing.
        if ($deny = \AhgApi\Services\ApiWriteGuard::preflight($request, array_map(fn ($op) => ['action' => $op['operation'], 'slug' => $op['slug'] ?? null, 'data' => $op['data'] ?? []], $input['operations']))) {
            return $deny;
        }

        $results = [];

        $descController = App::make(DescriptionController::class);

        foreach ($input['operations'] as $index => $op) {
            try {
                $result = $this->executeOp($descController, $op, $request);
            } catch (\Throwable $e) {
                $failure = $this->operationFailure($e);
                $result = [
                    'success' => false,
                    'operation' => $op['operation'],
                    'entity' => $op['entity'],
                    'id' => null,
                    'slug' => $op['slug'] ?? null,
                    'error' => $failure['error'],
                ];
            }
            $results[] = array_merge(['index' => $index], $result);
        }

        return $this->success($this->operationEnvelope($results, 'operations'));
    }

    protected function executeOp(DescriptionController $ctrl, array $op, Request $parentRequest): array
    {
        $operation = $op['operation'];
        $slug = $op['slug'] ?? null;
        $data = $op['data'] ?? [];

        // Create a sub-request with the operation data
        $subRequest = Request::create('/', 'POST', $data);
        $subRequest->attributes = $parentRequest->attributes;

        $response = match ($operation) {
            'create' => $ctrl->store($subRequest),
            'update' => $slug ? $ctrl->update($slug, $subRequest) : throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('Slug required for update'),
            'delete' => $slug ? $ctrl->destroy($slug) : throw new \Symfony\Component\HttpKernel\Exception\BadRequestHttpException('Slug required for delete'),
        };

        // H-13: status AND body decide, through the helper sync shares.
        $outcome = $this->operationOutcome($response);

        return [
            'success' => $outcome['success'],
            'operation' => $operation,
            'entity' => $op['entity'],
            'id' => $outcome['body']['data']['id'] ?? null,
            'slug' => $outcome['body']['data']['slug'] ?? $slug,
            'error' => $outcome['error'],
        ];
    }
}
