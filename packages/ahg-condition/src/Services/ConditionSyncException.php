<?php

/**
 * ConditionSyncException - a condition sync request Heratio refuses, with the
 * HTTP status the API answers with.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgCondition\Services;

class ConditionSyncException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422)
    {
        parent::__construct($message);
    }
}
