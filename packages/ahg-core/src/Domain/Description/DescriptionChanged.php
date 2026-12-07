<?php

/**
 * DescriptionChanged - an archival description was created, updated, moved,
 * deleted, published or withdrawn (audit H-24, H-28).
 *
 * Dispatched by the description commands only after the outermost database
 * transaction commits, so a rolled-back change tells nobody. The API package
 * turns it into webhook deliveries; anything else that must follow a committed
 * change (search, caches) can listen to the same event.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Domain\Description;

use Illuminate\Support\Facades\DB;

final class DescriptionChanged
{
    /** @param string $event webhook event name: item.created, item.updated, item.deleted, item.published, item.unpublished */
    public function __construct(
        public readonly string $event,
        public readonly int $id,
        public readonly array $data = [],
    ) {
    }

    /** Dispatch once the surrounding transaction commits (at once when none is open). */
    public static function afterCommit(string $event, int $id, array $data = []): void
    {
        DB::afterCommit(fn () => event(new self($event, $id, $data)));
    }
}
