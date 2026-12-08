<?php

namespace AhgCore\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The provenance chain (provenance_entry) of a record, oldest first: what the
 * /{slug}/provenance page saves. Gallery and museum pages did not show it.
 */
final class ProvenanceChain
{
    public static function for(int $objectId): Collection
    {
        if (! Schema::hasTable('provenance_entry')) {
            return collect();
        }

        return DB::table('provenance_entry')->where('information_object_id', $objectId)->orderBy('sequence')->get();
    }
}
