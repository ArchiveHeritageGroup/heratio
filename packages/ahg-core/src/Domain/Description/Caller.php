<?php

/**
 * Caller - who is asking for a change to an archival description (audit H-24).
 *
 * An API caller carries the scopes of its key; a web caller has none to check
 * (its route middleware and session stand in for them), so $scopes is null.
 * Every description command and the DescriptionAuthorizer take one of these
 * instead of a Request, so the same rules apply whichever surface asked.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Domain\Description;

use Illuminate\Http\Request;

final class Caller
{
    /** @param list<string>|null $scopes null = not an API caller, no scope check */
    public function __construct(
        public readonly int $userId,
        public readonly ?array $scopes = null,
        public readonly ?int $apiKeyId = null,
    ) {
    }

    /** The caller an api.auth request carries. No scope list means not authenticated. */
    public static function fromRequest(Request $request): self
    {
        $scopes = $request->attributes->get('api_scopes');
        if (! is_array($scopes)) {
            return new self(0, []);
        }
        $keyId = $request->attributes->get('api_key_id');

        return new self((int) $request->attributes->get('api_user_id'), array_values($scopes), $keyId ? (int) $keyId : null);
    }

    /** A signed-in web user (or a console job acting for one). */
    public static function web(?int $userId): self
    {
        return new self((int) $userId);
    }

    public function hasScope(string $scope): bool
    {
        return $this->scopes === null || in_array($scope, $this->scopes, true);
    }
}
