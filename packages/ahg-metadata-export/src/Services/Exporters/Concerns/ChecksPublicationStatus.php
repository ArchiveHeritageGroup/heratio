<?php

/*
 * Copyright (C) 2026 Johan Pieterse - Plain Sailing Information Systems. Part of Heratio.
 * GNU AGPL v3 or later. See <https://www.gnu.org/licenses/>.
 */

namespace AhgMetadataExport\Services\Exporters\Concerns;

/**
 * Whether an information object is published (status table), shared by
 * CidocCrmSerializer and PremisSerializer. The synthetic root is never
 * public; the status check itself is DisclosureGate::isPublished().
 */
trait ChecksPublicationStatus
{
    private function isPublic(int $objectId): bool
    {
        if ($objectId <= 1) {
            return false;
        }

        return \AhgCore\Services\DisclosureGate::isPublished($objectId);
    }
}
