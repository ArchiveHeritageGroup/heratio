<?php

/**
 * DigitalObjectAccess - may the current viewer read what is inside a digital
 * object (its PDF text, its transcript, its snippets)?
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

namespace AhgCore\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * SECURITY: text taken out of a file is the file. Endpoints that hand back a
 * file's contents as text answer only when the viewer could open the file
 * itself: the record it belongs to must be visible to them, and the file must
 * pass the same gate nginx asks before serving an upload. Fails closed: a
 * digital object with no record behind it is refused to everyone but staff.
 */
class DigitalObjectAccess
{
    public static function allows(int $digitalObjectId): bool
    {
        $do = DB::table('digital_object')->where('id', $digitalObjectId)->first();
        if (! $do) {
            return false;
        }

        // A derivative carries no object_id of its own; its master does.
        $ioId = (int) ($do->object_id ?? 0);
        if (! $ioId && ! empty($do->parent_id)) {
            $ioId = (int) DB::table('digital_object')->where('id', $do->parent_id)->value('object_id');
        }

        $user = auth()->user();
        $staff = $user !== null && (AclService::isAdministrator($user)
            || AclService::isEditor($user) || AclService::isContributor($user));

        if (! $ioId) {
            return $staff;
        }

        // Repository- or record-scoped read rules (heratio#1776) bind staff too.
        if ($user !== null && AclService::scopedDecision((int) $user->id, 'read', $ioId) === false) {
            return false;
        }

        if (! $staff) {
            if (! app(DisclosureGate::class)->allows($ioId)) {
                return false;
            }
            if (class_exists(\AhgPrivacy\Services\FileScreeningGate::class)
                && app(\AhgPrivacy\Services\FileScreeningGate::class)->withholds($ioId)) {
                return false;
            }
        }

        // Then the upload gate itself: redaction, protected originals, media
        // not cleared for release, files outside Heratio's catalogue.
        $served = '/'.ltrim(($do->path ?? '').($do->name ?? ''), '/');
        $gate = \AhgInformationObjectManage\Controllers\PrivacyController::class;
        if (! class_exists($gate)) {
            return $staff;
        }
        $probe = Request::create($served);
        $probe->headers->set('X-Original-Path', $served);
        $probe->headers->set('X-Original-URI', $served);

        return ! app($gate)->refusesFile($probe);
    }
}
