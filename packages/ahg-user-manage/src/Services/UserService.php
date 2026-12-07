<?php

/**
 * UserService - Service for Heratio
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace AhgUserManage\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use AhgCore\Support\I18nFallback;

class UserService
{
    protected string $culture;

    public function __construct(?string $culture = null)
    {
        $this->culture = $culture ?? (string) app()->getLocale();
    }

    /**
     * Get a user by slug.
     */
    public function getBySlug(string $slug): ?object
    {
        $row = DB::table('slug')
            ->join('object', 'slug.object_id', '=', 'object.id')
            ->where('slug.slug', $slug)
            ->where('object.class_name', 'QubitUser')
            ->select(['slug.object_id'])
            ->first();

        if (! $row) {
            return null;
        }

        return $this->getById((int) $row->object_id);
    }

    /**
     * Get a user by ID with full class table inheritance join.
     */
    public function getById(int $id): ?object
    {
        $select = [
            'user.id',
            'user.username',
            'user.email',
            'user.active',
            'user.password_hash',
            'user.salt',
            'actor.entity_type_id',
            'actor.parent_id',
            'actor.source_culture',
            'actor_i18n.authorized_form_of_name',
            'object.created_at',
            'object.updated_at',
            'object.serial_number',
            'slug.slug',
        ];
        // #675 Phase 3 - surface preferred_locale to views/services when the
        // schema has the column (post-migration). Pre-migration installs just
        // see a missing property; callers use `$user->preferred_locale ?? null`.
        if (\Illuminate\Support\Facades\Schema::hasColumn('user', 'preferred_locale')) {
            $select[] = 'user.preferred_locale';
        }

        $user = DB::table('user')
            ->join('actor', 'user.id', '=', 'actor.id')
            ->join('object', 'user.id', '=', 'object.id')
            ->join('slug', 'user.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'user.id', $this->culture))
            ->where('user.id', $id)
            ->select($select)
            ->first();

        if (! $user) {
            return null;
        }

        // Attach groups
        $user->groups = $this->getUserGroups((int) $user->id);

        // Attach contact information
        $user->contact = DB::table('contact_information')
            ->tap(fn ($q) => I18nFallback::join($q, 'contact_information_i18n', 'contact_information.id', $this->culture))
            ->where('contact_information.actor_id', $user->id)
            ->select(
                'contact_information.id',
                'contact_information.telephone',
                'contact_information.fax',
                'contact_information.street_address',
                'contact_information.postal_code',
                'contact_information.country_code',
                'contact_information.website',
                'contact_information.contact_note',
                I18nFallback::col('contact_information_i18n', 'city', 'city'),
                I18nFallback::col('contact_information_i18n', 'region', 'region'),
                I18nFallback::col('contact_information_i18n', 'note', 'note')
            )
            ->first();

        // Attach translate languages
        $user->translateLanguages = $this->getTranslateLanguages((int) $user->id);

        return $user;
    }

    /**
     * Get groups assigned to a user.
     */
    public function getUserGroups(int $userId): array
    {
        return DB::table('acl_user_group')
            ->join('acl_group', 'acl_user_group.group_id', '=', 'acl_group.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'acl_group_i18n', 'acl_group.id', $this->culture))
            ->where('acl_user_group.user_id', $userId)
            ->select(['acl_group.id', I18nFallback::col('acl_group_i18n', 'name', 'name')])
            ->get()
            ->all();
    }

    /**
     * Get allowed translate languages for a user (from acl_permission).
     */
    public function getTranslateLanguages(int $userId): array
    {
        $row = DB::table('acl_permission')
            ->where('user_id', $userId)
            ->where('action', 'translate')
            ->first();

        if (! $row) {
            return [];
        }

        // Languages stored in constants as serialized array: a:1:{s:9:"languages";a:1:{i:0;s:2:"af";}}
        $source = $row->constants ?: $row->conditional;
        if (empty($source)) {
            return [];
        }

        $data = @unserialize($source, ['allowed_classes' => false]);
        if (is_array($data) && isset($data['languages'])) {
            return $data['languages'];
        }
        if (is_array($data)) {
            return $data;
        }

        $data = json_decode($source, true);

        return is_array($data) ? ($data['languages'] ?? $data) : [];
    }

    /**
     * Get available languages from the i18n_languages setting.
     */
    public function getAvailableLanguages(): array
    {
        // Cultures are stored as one row per culture under scope='i18n_languages',
        // mirroring the /set-locale route handler. (Earlier implementation looked
        // for a single serialised row with name='i18n_languages' - that shape
        // never existed in this DB, so the call always fell through to [$culture].)
        $cultures = DB::table('setting')
            ->where('scope', 'i18n_languages')
            ->where('editable', 1)
            ->pluck('name')
            ->toArray();

        if (! empty($cultures)) {
            return $cultures;
        }

        // Fallback: filenames in /lang/*.json (matches /set-locale fallback).
        $files = glob(base_path('lang/*.json')) ?: [];
        $cultures = array_map(fn ($f) => pathinfo($f, PATHINFO_FILENAME), $files);

        return ! empty($cultures) ? $cultures : [$this->culture];
    }

    /**
     * Get all assignable groups (ID > 99, excluding system groups).
     */
    public function getAssignableGroups(): array
    {
        return DB::table('acl_group')
            ->tap(fn ($q) => I18nFallback::join($q, 'acl_group_i18n', 'acl_group.id', $this->culture))
            ->where('acl_group.id', '>', 99)
            ->select(['acl_group.id', I18nFallback::col('acl_group_i18n', 'name', 'name')])
            ->orderBy('acl_group.id')
            ->get()
            ->all();
    }

    /**
     * Create a new user.
     */
    public function create(array $data): int
    {
        return DB::transaction(function () use ($data) {
            // Create object row
            $id = DB::table('object')->insertGetId([
                'class_name' => 'QubitUser',
                'created_at' => now(),
                'updated_at' => now(),
                'serial_number' => 0,
            ]);

            // Generate unique slug
            $baseSlug = Str::slug($data['username'] ?? 'user');
            $slug = $baseSlug;
            $counter = 1;
            while (DB::table('slug')->where('slug', $slug)->exists()) {
                $slug = $baseSlug.'-'.$counter++;
            }
            DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

            // Actor row (user extends actor via class table inheritance)
            DB::table('actor')->insert([
                'id' => $id,
                'parent_id' => 3, // Actor::ROOT_ID
                'source_culture' => $this->culture,
            ]);

            // Actor i18n (display name)
            if (! empty($data['authorized_form_of_name'])) {
                DB::table('actor_i18n')->insert([
                    'id' => $id,
                    'culture' => $this->culture,
                    'authorized_form_of_name' => $data['authorized_form_of_name'],
                ]);
            }

            // Hash password using dual-layer approach (matching existing system)
            $salt = md5(rand(100000, 999999).($data['email'] ?? ''));
            $sha1Hash = sha1($salt.($data['password'] ?? ''));
            $hashAlgo = defined('PASSWORD_ARGON2I') ? PASSWORD_ARGON2I : PASSWORD_DEFAULT;
            $passwordHash = password_hash($sha1Hash, $hashAlgo);

            // User row
            $userRow = [
                'id' => $id,
                'username' => $data['username'] ?? '',
                'email' => $data['email'] ?? '',
                'password_hash' => $passwordHash,
                'salt' => $salt,
                'active' => isset($data['active']) ? (int) $data['active'] : 1,
            ];
            // #675 Phase 3 - only set the column when present on the schema; older
            // installs (before the 2026_05_25 / 2026_05_26 migrations) won't have it.
            if (array_key_exists('preferred_locale', $data) && \Illuminate\Support\Facades\Schema::hasColumn('user', 'preferred_locale')) {
                $userRow['preferred_locale'] = $data['preferred_locale'] ?: null;
            }
            DB::table('user')->insert($userRow);

            // Always assign 'Authenticated' group (99)
            DB::table('acl_user_group')->insert([
                'user_id' => $id,
                'group_id' => 99,
            ]);

            // Assign selected groups
            if (! empty($data['groups'])) {
                foreach ($data['groups'] as $groupId) {
                    $groupId = (int) $groupId;
                    if ($groupId > 99) {
                        DB::table('acl_user_group')->insert([
                            'user_id' => $id,
                            'group_id' => $groupId,
                        ]);
                    }
                }
            }

            // Save contact information
            $this->saveContact($id, $data);

            // Save translate languages
            $this->saveTranslateLanguages($id, $data['translate'] ?? []);

            // Audit H-06: a reused id must not inherit a cached group list.
            \AhgCore\Services\AclService::forgetUserCaches($id);

            return $id;
        });
    }

    /**
     * Update an existing user.
     */
    /**
     * Flat snapshot of the user fields an edit can change, for the
     * security_audit_log before/after diff (#676).
     *
     * Never includes the password hash: a diff is for seeing what changed, not
     * for copying a credential into a second table.
     */
    private function auditSnapshot(int $id): array
    {
        $u = (array) (DB::table('user')->where('id', $id)
            ->select('username', 'email', 'active')
            ->first() ?? []);
        $name = DB::table('actor_i18n')->where('id', $id)->where('culture', 'en')
            ->value('authorized_form_of_name');
        if ($name !== null) {
            $u['authorized_form_of_name'] = $name;
        }

        return $u;
    }

    public function update(int $id, array $data): void
    {
        // Captured BEFORE the transaction so the diff reflects the state a
        // reviewer would have seen, and so a rolled-back edit records nothing.
        $auditBefore = $this->auditSnapshot($id);

        DB::transaction(function () use ($id, $data) {
            $updateFields = [];

            if (isset($data['username'])) {
                $updateFields['username'] = $data['username'];
            }
            if (isset($data['email'])) {
                $updateFields['email'] = $data['email'];
            }
            if (isset($data['active'])) {
                $updateFields['active'] = (int) $data['active'];
            }
            // #675 Phase 3 - preferred_locale. array_key_exists rather than isset
            // so an explicit null (the user cleared their preference) goes through.
            if (array_key_exists('preferred_locale', $data) && \Illuminate\Support\Facades\Schema::hasColumn('user', 'preferred_locale')) {
                $updateFields['preferred_locale'] = $data['preferred_locale'] ?: null;
            }

            // Update password only if provided
            if (! empty($data['password'])) {
                $salt = md5(rand(100000, 999999).($data['email'] ?? ''));
                $sha1Hash = sha1($salt.$data['password']);
                $hashAlgo = defined('PASSWORD_ARGON2I') ? PASSWORD_ARGON2I : PASSWORD_DEFAULT;
                $updateFields['password_hash'] = password_hash($sha1Hash, $hashAlgo);
                $updateFields['salt'] = $salt;
            }

            if (! empty($updateFields)) {
                DB::table('user')->where('id', $id)->update($updateFields);
            }

            // Update actor_i18n (display name)
            if (array_key_exists('authorized_form_of_name', $data)) {
                $exists = DB::table('actor_i18n')
                    ->where('id', $id)
                    ->where('culture', $this->culture)
                    ->exists();

                if ($exists) {
                    DB::table('actor_i18n')
                        ->where('id', $id)
                        ->where('culture', $this->culture)
                        ->update(['authorized_form_of_name' => $data['authorized_form_of_name']]);
                } else {
                    DB::table('actor_i18n')->insert([
                        'id' => $id,
                        'culture' => $this->culture,
                        'authorized_form_of_name' => $data['authorized_form_of_name'],
                    ]);
                }
            }

            // Sync groups if provided
            if (isset($data['groups'])) {
                // Remove existing non-system groups (keep group 99 = Authenticated)
                DB::table('acl_user_group')
                    ->where('user_id', $id)
                    ->where('group_id', '>', 99)
                    ->delete();

                foreach ($data['groups'] as $groupId) {
                    $groupId = (int) $groupId;
                    if ($groupId > 99) {
                        DB::table('acl_user_group')->insert([
                            'user_id' => $id,
                            'group_id' => $groupId,
                        ]);
                    }
                }
            }

            // Save contact information
            $this->saveContact($id, $data);

            // Save translate languages
            if (isset($data['translate'])) {
                $this->saveTranslateLanguages($id, $data['translate']);
            }

            // Touch object timestamp
            DB::table('object')->where('id', $id)->update([
                'updated_at' => now(),
                'serial_number' => DB::raw('serial_number + 1'),
            ]);
        });

        // Audit H-06: groups or active may have changed; no stale ACL cache.
        \AhgCore\Services\AclService::forgetUserCaches($id);

        // #676: record the field-level diff so the audit log can show before vs
        // after. User edits were previously logged with a path only, which told a
        // reviewer that a user record changed but never what changed about it.
        \AhgCore\Support\AuditLog::captureEdit($id, 'user', $auditBefore, $this->auditSnapshot($id));
    }

    /**
     * Save contact information for a user.
     */
    protected function saveContact(int $userId, array $data): void
    {
        $contactFields = [
            'contact_telephone' => 'telephone',
            'contact_fax' => 'fax',
            'contact_street_address' => 'street_address',
            'contact_postal_code' => 'postal_code',
            'contact_country_code' => 'country_code',
            'contact_website' => 'website',
            'contact_note' => 'contact_note',
        ];
        $i18nFields = [
            'contact_city' => 'city',
            'contact_region' => 'region',
        ];

        // Check if any contact field is provided
        $hasContact = false;
        foreach (array_keys($contactFields) as $formField) {
            if (! empty($data[$formField])) {
                $hasContact = true;
                break;
            }
        }
        foreach (array_keys($i18nFields) as $formField) {
            if (! empty($data[$formField])) {
                $hasContact = true;
                break;
            }
        }

        if (! $hasContact) {
            return;
        }

        $existing = DB::table('contact_information')->where('actor_id', $userId)->first();

        $baseData = [];
        foreach ($contactFields as $formField => $dbField) {
            $baseData[$dbField] = $data[$formField] ?? null;
        }

        $i18nData = [];
        foreach ($i18nFields as $formField => $dbField) {
            $i18nData[$dbField] = $data[$formField] ?? null;
        }

        if ($existing) {
            $baseData['updated_at'] = now();
            DB::table('contact_information')->where('id', $existing->id)->update($baseData);
            DB::table('contact_information_i18n')->updateOrInsert(
                ['id' => $existing->id, 'culture' => $this->culture],
                $i18nData
            );
        } else {
            $baseData['actor_id'] = $userId;
            $baseData['source_culture'] = $this->culture;
            $baseData['created_at'] = now();
            $baseData['updated_at'] = now();
            $contactId = DB::table('contact_information')->insertGetId($baseData);
            DB::table('contact_information_i18n')->insert(array_merge(
                ['id' => $contactId, 'culture' => $this->culture],
                $i18nData
            ));
        }
    }

    /**
     * Save translate language permissions for a user.
     */
    protected function saveTranslateLanguages(int $userId, array $languages): void
    {
        // Remove existing translate permission
        DB::table('acl_permission')
            ->where('user_id', $userId)
            ->where('action', 'translate')
            ->delete();

        if (! empty($languages)) {
            DB::table('acl_permission')->insert([
                'user_id' => $userId,
                'group_id' => null,
                'object_id' => null,
                'action' => 'translate',
                'grant_deny' => 1,
                'conditional' => 'in_array(%p[language], %k[languages])',
                'constants' => serialize(['languages' => $languages]),
                'created_at' => now(),
                'updated_at' => now(),
                'serial_number' => 0,
            ]);
        }
    }

    /**
     * Delete a user and all related records.
     */
    public function delete(int $id): void
    {
        DB::transaction(function () use ($id) {
            // Delete group assignments
            DB::table('acl_user_group')->where('user_id', $id)->delete();

            // Delete ACL permissions
            DB::table('acl_permission')->where('user_id', $id)->delete();

            // Delete properties and their i18n (API keys etc.)
            $propertyIds = DB::table('property')->where('object_id', $id)->pluck('id')->toArray();
            if (! empty($propertyIds)) {
                DB::table('property_i18n')->whereIn('id', $propertyIds)->delete();
                DB::table('property')->whereIn('id', $propertyIds)->delete();
            }

            // Delete user record
            DB::table('user')->where('id', $id)->delete();

            // Delete actor i18n
            DB::table('actor_i18n')->where('id', $id)->delete();

            // Delete actor record
            DB::table('actor')->where('id', $id)->delete();

            // Delete slug and object
            DB::table('slug')->where('object_id', $id)->delete();
            DB::table('object')->where('id', $id)->delete();
        });
        \AhgCore\Services\AclService::forgetUserCaches($id);
    }

    /**
     * Get the slug for a user ID.
     */
    public function getSlug(int $id): ?string
    {
        return DB::table('slug')->where('object_id', $id)->value('slug');
    }
}
