<?php

/**
 * DescriptionRefused - a description command refused the request before
 * writing anything (audit H-24).
 *
 * $authorization is true for the authorizer's answers (scope, tenant, ACL,
 * declared lock, publication workflow); false for the record's own state
 * (not found, has children, legal hold, bad event type). Adapters render
 * both: the API keeps its existing JSON shapes and status codes, the web UI
 * turns them into flash messages.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Domain\Description;

final class DescriptionRefused extends \RuntimeException
{
    /**
     * @param string $error  HTTP reason phrase ("Forbidden", "Conflict", ...)
     * @param string $reason stable machine code ("forbidden", "has_children", ...)
     */
    public function __construct(
        public readonly int $status,
        public readonly string $error,
        string $message,
        public readonly string $reason = '',
        public readonly array $extra = [],
        public readonly bool $authorization = false,
    ) {
        parent::__construct($message, $status);
    }

    /** The body the API has always sent for this refusal. */
    public function body(): array
    {
        return array_merge(['success' => false, 'error' => $this->error, 'message' => $this->getMessage()], $this->extra);
    }

    public static function notFound(string $message = 'Record not found.'): self
    {
        return new self(404, 'Not Found', $message, 'not_found');
    }
}
