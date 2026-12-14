<?php

/**
 * ExhibitionVenueService - the venues an exhibition can be held at.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgExhibition\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * exhibition_venue had no screen, so the Venue picker on the exhibition form
 * was always empty. This is the list behind /exhibition/venues.
 */
class ExhibitionVenueService
{
    /** Columns the venue form writes. */
    public const FIELDS = [
        'name', 'code', 'address_line1', 'address_line2', 'city', 'province_state', 'postal_code', 'country',
        'contact_name', 'contact_email', 'contact_phone', 'website', 'notes', 'is_active',
    ];

    public const RULES = [
        'name' => 'required|string|max:255',
        'code' => 'nullable|string|max:50',
        'address_line1' => 'nullable|string|max:255',
        'address_line2' => 'nullable|string|max:255',
        'city' => 'nullable|string|max:100',
        'province_state' => 'nullable|string|max:100',
        'postal_code' => 'nullable|string|max:20',
        'country' => 'nullable|string|max:100',
        'contact_name' => 'nullable|string|max:255',
        'contact_email' => 'nullable|email|max:255',
        'contact_phone' => 'nullable|string|max:50',
        'website' => 'nullable|url|max:500',
        'notes' => 'nullable|string|max:65535',
    ];

    public function all(): \Illuminate\Support\Collection
    {
        if (! Schema::hasTable('exhibition_venue')) {
            return collect();
        }

        return DB::table('exhibition_venue as v')
            ->select('v.*', DB::raw('(SELECT COUNT(*) FROM exhibition e WHERE e.venue_id = v.id) as exhibition_count'))
            ->orderByDesc('v.is_active')->orderBy('v.name')->get();
    }

    /** Active venues for the exhibition form, plus the exhibition's own venue if it was since made inactive. */
    public function forPicker(?int $currentId = null): \Illuminate\Support\Collection
    {
        if (! Schema::hasTable('exhibition_venue')) {
            return collect();
        }

        return DB::table('exhibition_venue')
            ->where(fn ($q) => $q->where('is_active', 1)->orWhere('id', (int) $currentId))
            ->orderBy('name')->get();
    }

    public function find(int $id): ?object
    {
        if ($id <= 0 || ! Schema::hasTable('exhibition_venue')) {
            return null;
        }

        return DB::table('exhibition_venue')->where('id', $id)->first();
    }

    public function create(array $data): int
    {
        return (int) DB::table('exhibition_venue')->insertGetId($this->row($data) + ['created_at' => now(), 'updated_at' => now()]);
    }

    public function update(int $id, array $data): void
    {
        DB::table('exhibition_venue')->where('id', $id)->update($this->row($data) + ['updated_at' => now()]);
    }

    /** Only the form's columns; an unticked Active box saves as inactive. */
    private function row(array $data): array
    {
        $row = array_intersect_key($data, array_flip(self::FIELDS));
        $row['is_active'] = ! empty($data['is_active']) ? 1 : 0;

        return $row;
    }
}
