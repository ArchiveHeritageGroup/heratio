<?php
/**
 * Heratio - who may see a record's AI history and download its evidence bundle (heratio#1850).
 *
 * Staff (anyone who may edit the record, or an administrator/editor) always
 * may. Visitors only on a published record they can read, and only when the
 * institution switches the matching setting on (all default off).
 *
 * @copyright Copyright (c) 2026, Plain Sailing Information Systems
 * @author    Johan Pieterse <johan@plainsailingisystems.co.za>
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace AhgAiCompliance\Evidence;

use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use Illuminate\Support\Facades\Auth;
use Throwable;

final class EvidenceAccess
{
    public const PANEL_PUBLIC = 'ai_evidence_panel_public';
    public const BUNDLE_PUBLIC = 'ai_evidence_bundle_public';
    public const PUBLIC_NAMES = 'ai_evidence_public_reviewer_names';
    public const SETTINGS = [self::PANEL_PUBLIC, self::BUNDLE_PUBLIC, self::PUBLIC_NAMES];

    public function isStaff(int $objectId): bool
    {
        $uid = Auth::id();
        if (! $uid) {
            return false;
        }
        try {
            return AclService::canAdmin((int) $uid) || AclService::hasPermission((int) $uid, 'update', $objectId);
        } catch (Throwable) {
            return false;
        }
    }

    public function canSeePanel(int $objectId): bool
    {
        return $this->isStaff($objectId) || ($this->setting(self::PANEL_PUBLIC) && $this->publiclyReadable($objectId));
    }

    public function canDownload(int $objectId): bool
    {
        return $this->isStaff($objectId) || ($this->setting(self::BUNDLE_PUBLIC) && $this->publiclyReadable($objectId));
    }

    /** Staff always see names; visitors only when the institution allows it. */
    public function showNames(int $objectId): bool
    {
        return $this->isStaff($objectId) || $this->setting(self::PUBLIC_NAMES);
    }

    public function setting(string $key): bool
    {
        return AhgSettingsService::getBool($key, false);
    }

    /** @param array<string,bool> $values */
    public function saveSettings(array $values): void
    {
        foreach (self::SETTINGS as $key) {
            \Illuminate\Support\Facades\DB::table('ahg_settings')->updateOrInsert(
                ['setting_key' => $key],
                ['setting_value' => ! empty($values[$key]) ? '1' : '0', 'setting_type' => 'boolean', 'setting_group' => 'ai_evidence', 'updated_by' => Auth::id(), 'updated_at' => now()],
            );
        }
        AhgSettingsService::clearCache();
    }

    /** The information object a slug names, or null. */
    public function objectIdForSlug(string $slug): ?int
    {
        $id = \Illuminate\Support\Facades\DB::table('slug')->join('information_object', 'information_object.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)->value('slug.object_id');

        return $id ? (int) $id : null;
    }

    private function publiclyReadable(int $objectId): bool
    {
        try {
            return DisclosureGate::isPublished($objectId) && ! DisclosureGate::isWithheld($objectId)
                && AclService::readableIds([$objectId]) === [$objectId];
        } catch (Throwable) {
            return false;
        }
    }
}
