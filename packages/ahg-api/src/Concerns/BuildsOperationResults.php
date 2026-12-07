<?php

/**
 * BuildsOperationResults - one way for /api/v2/batch and /api/v2/sync/batch to
 * decide whether an operation worked and to count it (audit H-13).
 *
 * An operation succeeded only when its response status is 2xx AND its body
 * says success. Anything else is a failure with a reason that is safe to hand
 * back: our own API message, a validation message, or a generic line (the
 * exception itself is logged, never echoed).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgApi\Concerns;

use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

trait BuildsOperationResults
{
    /**
     * @return array{success:bool,status:int,body:array,error:?string}
     */
    protected function operationOutcome(Response $response): array
    {
        $status = $response->getStatusCode();
        $body = json_decode((string) $response->getContent(), true);
        $body = is_array($body) ? $body : [];
        $ok = $status >= 200 && $status < 300 && ($body['success'] ?? null) === true;

        $error = null;
        if (! $ok) {
            $error = is_string($body['message'] ?? null) && $body['message'] !== ''
                ? $body['message']
                : 'Operation failed (HTTP '.$status.').';
        }

        return ['success' => $ok, 'status' => $status, 'body' => $body, 'error' => $error];
    }

    /**
     * @return array{success:bool,status:int,body:array,error:string}
     */
    protected function operationFailure(\Throwable $e): array
    {
        if ($e instanceof ValidationException) {
            return ['success' => false, 'status' => 422, 'body' => [], 'error' => $e->validator->errors()->first() ?: 'The given data was invalid.'];
        }
        if ($e instanceof HttpExceptionInterface) {
            $status = $e->getStatusCode();

            return ['success' => false, 'status' => $status, 'body' => [], 'error' => $e->getMessage() !== '' ? $e->getMessage() : 'Operation failed (HTTP '.$status.').'];
        }

        Log::error('[api-v2] batch operation failed', ['error' => $e->getMessage(), 'exception' => get_class($e)]);

        return ['success' => false, 'status' => 500, 'body' => [], 'error' => 'Operation failed.'];
    }

    /**
     * Counts come from the per-operation results, so they cannot disagree.
     */
    protected function operationEnvelope(array $results, string $listKey): array
    {
        $success = count(array_filter($results, fn ($r) => ($r['success'] ?? false) === true));

        return [
            'total' => count($results),
            'success' => $success,
            'failed' => count($results) - $success,
            $listKey => $results,
        ];
    }
}
