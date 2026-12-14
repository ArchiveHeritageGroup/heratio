<?php

/**
 * ExhibitionDeletionService - delete one exhibition and everything that is
 * only its own.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The exhibition's own rows (objects, sections, storylines and stops, events,
 * checklists, status history, installation images) go with it: the foreign
 * keys cascade, and the image files are removed from disk first. Rows that
 * belong to something else and only point at the exhibition (loans, 3D space
 * placements) are kept and unlinked, so deleting an exhibition never deletes
 * a loan.
 */
class ExhibitionDeletionService
{
    /** Tables that refer to an exhibition but are not owned by it. */
    public const UNLINK_TABLES = ['ahg_loan', 'gallery_loan', 'ahg_exhibition_placement'];

    public function __construct(private ?ExhibitionMediaService $media = null)
    {
        $this->media ??= app(ExhibitionMediaService::class);
    }

    /** Returns false when there is no such exhibition. */
    public function delete(int $id): bool
    {
        if (! DB::table('exhibition')->where('id', $id)->exists()) {
            return false;
        }

        if (Schema::hasTable('exhibition_media')) {
            foreach (DB::table('exhibition_media')->where('exhibition_id', $id)->pluck('id') as $mediaId) {
                $this->media->deleteMedia($id, (int) $mediaId);
            }
        }

        DB::transaction(function () use ($id) {
            foreach (self::UNLINK_TABLES as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'exhibition_id')) {
                    DB::table($table)->where('exhibition_id', $id)->update(['exhibition_id' => null]);
                }
            }
            // Cascades cover this on a current schema; an older install may lack the key.
            DB::table('exhibition_status_history')->where('exhibition_id', $id)->delete();
            (new ExhibitionService)->delete($id);
        });

        return true;
    }
}
