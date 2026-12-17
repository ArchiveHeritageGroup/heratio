<?php

/**
 * ProcessState - forget every per-request static memo in one call.
 *
 * Audit H-08 / heratio#1515: these memos (the signed-in user and their ACL
 * groups, repository rules, the tenant's lft ranges, disclosure sets,
 * protocol and settings caches) are meant to live for one request. Under
 * PHP-FPM they die with it; in a long-running queue worker or an Octane
 * worker they would carry one caller's identity and scope into the next unit
 * of work. AhgCoreServiceProvider calls flush() before every queued job
 * (JobProcessing) and, under Octane, before every request.
 *
 * Process-lifetime caches that hold no caller state (schema presence, encoder
 * lists, the GPU round-robin cursor, ReleaseOnce) are left alone.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgCore\Support;

use AhgCore\Services\AclService;
use AhgCore\Services\AiOptOutService;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\MasterAccess;
use AhgCore\Services\MenuTreeReader;
use AhgCore\Services\SettingHelper;
use AhgCore\Services\TermProtocolGate;

class ProcessState
{
    /** Classes outside ahg-core that use ChecksAclUserGroups (trait statics are per class). */
    private const GROUP_CACHE_USERS = [
        \AhgShareLink\Services\AclCheck::class,
        \AhgVersionControl\Services\AclCheck::class,
    ];

    public static function flush(): void
    {
        AclService::forgetUser();
        TermProtocolGate::forgetMemo();
        AiOptOutService::flush();
        TenantScope::flush();
        MasterAccess::forget(); // and UserType
        SettingHelper::flush();
        AhgSettingsService::clearAllCaches();
        DisplayToggles::forget();
        MenuTreeReader::clearCache();
        foreach (self::GROUP_CACHE_USERS as $class) {
            if (class_exists($class)) {
                $class::flushGroupCache();
            }
        }
        // The gate is a singleton that memoises its restricted sets.
        app()->forgetInstance(DisclosureGate::class);
    }
}
