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
}
