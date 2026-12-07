<?php

declare(strict_types=1);

namespace AhgAuditTrail\Services;

/**
 * Thrown by ChainedAuditWriter when a high-stakes action (disposal, legal hold,
 * record declaration, release of restricted content, destructive admin, AI
 * approval decision) cannot be written as a signed chain row. The operation
 * must fail rather than complete without tamper-evident evidence (audit H-15).
 */
final class SignedAuditRequiredException extends \RuntimeException
{
    /**
     * Laravel calls this for an uncaught instance: the user sees why nothing
     * changed (JSON 503, or back to the form with the message) instead of a
     * bare 500 page.
     */
    public function render($request)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'error' => $this->getMessage()], 503);
        }

        return back()->withInput()->with('error', $this->getMessage());
    }
}
