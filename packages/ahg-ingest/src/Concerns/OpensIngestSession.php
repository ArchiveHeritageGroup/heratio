<?php

/**
 * Open an ingest session by id, for its owner or an administrator only.
 *
 * Copyright (C) 2026 Johan Pieterse, Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgIngest\Concerns;

use AhgCore\Services\AclService;
use Illuminate\Support\Facades\DB;

trait OpensIngestSession
{
    /** The list shows a user only their own sessions; the pages of a session follow the same rule. */
    protected function openSession(int $id): object
    {
        $session = DB::table('ingest_session')->where('id', $id)->first();
        abort_unless($session, 404);
        abort_unless((int) $session->user_id === (int) auth()->id() || AclService::canAdmin(auth()->id()), 404);

        return $session;
    }
}
