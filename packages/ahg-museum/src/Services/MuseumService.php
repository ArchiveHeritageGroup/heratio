<?php

/**
 * MuseumService - Service for Heratio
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



namespace AhgMuseum\Services;

use AhgCore\Support\CcoFields;
use AhgCore\Services\SettingHelper;
use AhgCore\Traits\WithCultureFallback;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use AhgCore\Support\I18nFallback;

class MuseumService
{
    use WithCultureFallback;

    protected string $culture;

    public function __construct(?string $culture = null)
    {
        $this->culture = $culture ?? (string) app()->getLocale();
    }

    /**
     * Get a museum object by its slug, joining information_object + i18n + slug + museum_metadata + display_object_config.
     */
    public function getBySlug(string $slug): ?object
    {
        // Culture-fallback i18n joins via the WithCultureFallback trait - keeps
        // the ioi_cur/ioi_fb alias names so the COALESCE expressions below stay
        // readable. See packages/ahg-core/src/Traits/WithCultureFallback.php.
        $q = DB::table('information_object');
        [$cur, $fb] = $this->joinI18nWithFallback(
            $q,
            'information_object_i18n',
            'information_object',
            aliasPrefix: 'ioi'
        );

        $record = $q
            ->join('object', 'information_object.id', '=', 'object.id')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            // museum_metadata is now a LEFT join so museum-sector COLLECTION /
            // series nodes (which have no CCO object metadata) are served too -
            // the old inner join 404'd them, leaving museum collections with no
            // viewable page (they 302'd here from the archival show).
            ->leftJoin('museum_metadata', 'information_object.id', '=', 'museum_metadata.object_id')
            ->leftJoin('display_object_config', function ($join) {
                $join->on('information_object.id', '=', 'display_object_config.object_id')
                    ->where('display_object_config.object_type', '=', 'museum');
            })
            ->where('slug.slug', $slug)
            // "Museum" = a CCO object (has museum_metadata) OR a node explicitly
            // placed in the museum sector (has a museum display_object_config).
            // The two markers don't fully overlap (metadata-only objects lack the
            // config; collection nodes lack the metadata), so require either -
            // this keeps every existing museum object AND adds the collections,
            // without matching non-museum records.
            ->where(function ($q) {
                $q->whereNotNull('museum_metadata.id')
                    ->orWhereNotNull('display_object_config.object_id');
            })
            // Guests see only published objects (status 158/160) - draft-leak fix (#1360).
            // Restricted records (ICIP, ODRL, embargo, classification) are left out for non-staff.
            ->when(! \AhgCore\Services\MediaProtection::isStaff(), fn ($qq) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($qq, 'information_object.id'))
            ->when(! \AhgCore\Services\MediaProtection::isStaff(), fn ($qq) => $qq->whereExists(function ($s) {
                $s->select(DB::raw(1))->from('status as pub_st')
                    ->whereColumn('pub_st.object_id', 'information_object.id')
                    ->where('pub_st.type_id', 158)->where('pub_st.status_id', 160);
            }))
            ->select([
                'information_object.id',
                'information_object.identifier',
                'information_object.level_of_description_id',
                'information_object.repository_id',
                'information_object.parent_id',
                'information_object.lft',
                'information_object.rgt',
                'information_object.source_culture',
                'information_object.icip_sensitivity',
                DB::raw('COALESCE(ioi_cur.title, ioi_fb.title) AS title'),
                DB::raw('COALESCE(ioi_cur.alternate_title, ioi_fb.alternate_title) AS alternate_title'),
                DB::raw('COALESCE(ioi_cur.scope_and_content, ioi_fb.scope_and_content) AS scope_and_content'),
                DB::raw('COALESCE(ioi_cur.extent_and_medium, ioi_fb.extent_and_medium) AS extent_and_medium'),
                DB::raw('COALESCE(ioi_cur.access_conditions, ioi_fb.access_conditions) AS access_conditions'),
                DB::raw('COALESCE(ioi_cur.reproduction_conditions, ioi_fb.reproduction_conditions) AS reproduction_conditions'),
                DB::raw('COALESCE(ioi_cur.physical_characteristics, ioi_fb.physical_characteristics) AS physical_characteristics'),
                'object.created_at',
                'object.updated_at',
                'slug.slug',
                // museum_metadata fields
                'museum_metadata.id as museum_metadata_id',
                'museum_metadata.work_type',
                'museum_metadata.object_type',
                'museum_metadata.classification',
                'museum_metadata.materials',
                'museum_metadata.techniques',
                'museum_metadata.measurements',
                'museum_metadata.dimensions',
                'museum_metadata.creation_date_earliest',
                'museum_metadata.creation_date_latest',
                'museum_metadata.inscription',
                'museum_metadata.inscriptions',
                'museum_metadata.condition_notes',
                'museum_metadata.provenance',
                'museum_metadata.style_period',
                'museum_metadata.cultural_context',
                'museum_metadata.current_location',
                'museum_metadata.edition_description',
                'museum_metadata.state_description',
                'museum_metadata.state_identification',
                'museum_metadata.facture_description',
                'museum_metadata.technique_cco',
                'museum_metadata.technique_qualifier',
                'museum_metadata.orientation',
                'museum_metadata.physical_appearance',
                'museum_metadata.color',
                'museum_metadata.shape',
                'museum_metadata.condition_term',
                'museum_metadata.condition_date',
                'museum_metadata.condition_description',
                'museum_metadata.condition_agent',
                'museum_metadata.treatment_type',
                'museum_metadata.treatment_date',
                'museum_metadata.treatment_agent',
                'museum_metadata.treatment_description',
                'museum_metadata.inscription_transcription',
                'museum_metadata.inscription_type',
                'museum_metadata.inscription_location',
                'museum_metadata.inscription_language',
                'museum_metadata.inscription_translation',
                'museum_metadata.mark_type',
                'museum_metadata.mark_description',
                'museum_metadata.mark_location',
                'museum_metadata.related_work_type',
                'museum_metadata.related_work_relationship',
                'museum_metadata.related_work_label',
                'museum_metadata.related_work_id',
                'museum_metadata.current_location_repository',
                'museum_metadata.current_location_geography',
                'museum_metadata.current_location_coordinates',
                'museum_metadata.current_location_ref_number',
                'museum_metadata.creation_place',
                'museum_metadata.creation_place_type',
                'museum_metadata.discovery_place',
                'museum_metadata.discovery_place_type',
                'museum_metadata.provenance_text',
                'museum_metadata.ownership_history',
                'museum_metadata.legal_status',
                'museum_metadata.rights_type',
                'museum_metadata.rights_holder',
                'museum_metadata.rights_date',
                'museum_metadata.rights_remarks',
                'museum_metadata.cataloger_name',
                'museum_metadata.cataloging_date',
                'museum_metadata.cataloging_institution',
                'museum_metadata.cataloging_remarks',
                'museum_metadata.record_type',
                'museum_metadata.record_level',
                'museum_metadata.creator_identity',
                'museum_metadata.creator_role',
                'museum_metadata.creator_extent',
                'museum_metadata.creator_qualifier',
                'museum_metadata.creator_attribution',
                'museum_metadata.creation_date_display',
                'museum_metadata.creation_date_qualifier',
                'museum_metadata.style',
                'museum_metadata.period',
                'museum_metadata.cultural_group',
                'museum_metadata.movement',
                'museum_metadata.school',
                'museum_metadata.dynasty',
                'museum_metadata.subject_indexing_type',
                'museum_metadata.subject_display',
                'museum_metadata.subject_extent',
                'museum_metadata.historical_context',
                'museum_metadata.architectural_context',
                'museum_metadata.archaeological_context',
                'museum_metadata.object_class',
                'museum_metadata.object_category',
                'museum_metadata.object_sub_category',
                'museum_metadata.edition_number',
                'museum_metadata.edition_size',
                'display_object_config.primary_profile_id',
            ])
            // The CCO fields added in #1478, from the shared list, so the edit
            // form repopulates what was saved.
            ->addSelect(CcoFields::select())
            ->first();

        // #74 encryption_field_access_restrictions: decrypt the two
        // registered i18n columns at the central museum-show read site.
        // Idempotent for plaintext - safe whether the operator has the
        // category on or off.
        if ($record !== null) {
            $__enc = new \AhgCore\Services\EncryptionService();
            foreach (['access_conditions', 'reproduction_conditions'] as $__col) {
                if (isset($record->{$__col}) && $record->{$__col} !== null && $record->{$__col} !== '') {
                    $record->{$__col} = $__enc->decrypt(
                        \AhgCore\Services\EncryptionService::CATEGORY_ACCESS_RESTRICTIONS,
                        (string) $record->{$__col},
                        'information_object_i18n', $__col, (int) $record->id
                    );
                }
            }
        }

        // Overlay culture-aware CCO field values from museum_metadata_i18n.
        // The base select above pulls source-culture (parent) values; this
        // overrides each translatable field with COALESCE(current, en, parent).
        if ($record && isset($record->museum_metadata_id)) {
            $translated = self::fetchTranslated((int) $record->id, $this->culture);
            if (!empty($translated)) {
                foreach (self::MM_TRANSLATABLE_FIELDS as $f) {
                    if (array_key_exists($f, $translated)) {
                        $record->{$f} = $translated[$f];
                    }
                }
            }
        }

        return $record;
    }

    /**
     * Browse museum objects with pagination, filters, and search.
     */
    public function browse(array $params): array
    {
        $page = max(1, (int) ($params['page'] ?? 1));
        $limit = max(1, min(100, (int) ($params['limit'] ?? SettingHelper::hitsPerPage())));
        $skip = ($page - 1) * $limit;
        $sort = $params['sort'] ?? 'alphabetic';
        $sortDir = !empty($params['sortDir']) ? $params['sortDir'] : (($sort === 'lastUpdated') ? 'desc' : 'asc');
        // SECURITY: the direction reaches the SQL text; only asc/desc may pass.
        $sortDir = strtolower((string) $sortDir) === 'desc' ? 'desc' : 'asc';
        $subquery = trim($params['subquery'] ?? '');

        try {
            $query = DB::table('information_object')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $this->culture))
                ->join('object', 'information_object.id', '=', 'object.id')
                ->join('slug', 'information_object.id', '=', 'slug.object_id')
                ->join('museum_metadata', 'information_object.id', '=', 'museum_metadata.object_id')
                ;

            // Guests see only published objects (status 158/160) - draft-leak fix (#1360).
            if (! \AhgCore\Services\MediaProtection::isStaff()) {
                app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($query, 'information_object.id');
                $query->whereExists(function ($s) {
                    $s->select(DB::raw(1))->from('status as pub_st')
                        ->whereColumn('pub_st.object_id', 'information_object.id')
                        ->where('pub_st.type_id', 158)->where('pub_st.status_id', 160);
                });
            }

            $query->select([
                'information_object.id',
                'information_object.identifier',
                I18nFallback::col('information_object_i18n', 'title', 'name'),
                'museum_metadata.work_type',
                'museum_metadata.creator_identity',
                'museum_metadata.creation_date_display',
                'museum_metadata.current_location',
                'museum_metadata.classification',
                'object.updated_at',
                'slug.slug',
            ]);

            // Equality filters from the facet dropdowns. The materials /
            // techniques columns are TEXT so an exact match works for values
            // that came from the same distinct-pluck dropdown; if operators
            // start typing free-form into the URL we fall back to LIKE.
            $exactFilters = [
                'work_type'        => 'museum_metadata.work_type',
                'classification'   => 'museum_metadata.classification',
                'period'           => 'museum_metadata.period',
                'style'            => 'museum_metadata.style',
                'school'           => 'museum_metadata.school',
                'dynasty'          => 'museum_metadata.dynasty',
                'cultural_context' => 'museum_metadata.cultural_context',
                'creator_identity' => 'museum_metadata.creator_identity',
            ];
            foreach ($exactFilters as $k => $col) {
                if (!empty($params['filters'][$k])) {
                    $query->where($col, $params['filters'][$k]);
                }
            }
            // Materials + techniques live in TEXT columns that can hold
            // semicolon-separated lists ("Silver; Gold") so we match by
            // substring rather than equality.
            foreach (['materials', 'techniques'] as $k) {
                if (!empty($params['filters'][$k])) {
                    $query->where('museum_metadata.' . $k, 'LIKE',
                        '%' . $params['filters'][$k] . '%');
                }
            }

            // Creation date range. creation_date_earliest is the lower bound
            // and creation_date_latest the upper; we treat the filter as
            // "items whose creation period overlaps the user's range".
            if (!empty($params['filters']['date_from'])) {
                $query->where(function ($q) use ($params) {
                    $q->where('museum_metadata.creation_date_latest', '>=', $params['filters']['date_from'])
                      ->orWhereNull('museum_metadata.creation_date_latest');
                });
            }
            if (!empty($params['filters']['date_to'])) {
                $query->where(function ($q) use ($params) {
                    $q->where('museum_metadata.creation_date_earliest', '<=', $params['filters']['date_to'])
                      ->orWhereNull('museum_metadata.creation_date_earliest');
                });
            }

            // Identifier search: accession_number / barcode / object_number
            // (museum_object table) + information_object.identifier. left
            // join because not every IO has a museum_object row.
            if (!empty($params['filters']['id_search'])) {
                $ids = $params['filters']['id_search'];
                $query->leftJoin('museum_object',
                    'museum_object.object_id', '=', 'information_object.id');
                $query->where(function ($q) use ($ids) {
                    $q->where('information_object.identifier',     'LIKE', "%{$ids}%")
                      ->orWhere('museum_object.accession_number',  'LIKE', "%{$ids}%")
                      ->orWhere('museum_object.barcode',           'LIKE', "%{$ids}%")
                      ->orWhere('museum_object.object_number',     'LIKE', "%{$ids}%")
                      ->orWhere('museum_object.identifier',        'LIKE', "%{$ids}%");
                });
            }

            // Full-text keyword across title + the rich museum_metadata text
            // fields. Same OR-block pattern so the user can find an object
            // by typing 'silver', 'arabic inscription', 'Cape Town', etc.
            if ($subquery !== '') {
                $needle = "%{$subquery}%";
                $query->where(function ($q) use ($needle) {
                    $q->where(I18nFallback::col('information_object_i18n', 'title'),                  'LIKE', $needle)
                      ->orWhere(I18nFallback::col('information_object_i18n', 'scope_and_content'),     'LIKE', $needle)
                      ->orWhere('information_object.identifier',                 'LIKE', $needle)
                      ->orWhere('museum_metadata.creator_identity',              'LIKE', $needle)
                      ->orWhere('museum_metadata.materials',                     'LIKE', $needle)
                      ->orWhere('museum_metadata.techniques',                    'LIKE', $needle)
                      ->orWhere('museum_metadata.inscription',                   'LIKE', $needle)
                      ->orWhere('museum_metadata.inscription_transcription',     'LIKE', $needle)
                      ->orWhere('museum_metadata.inscription_translation',       'LIKE', $needle)
                      ->orWhere('museum_metadata.condition_notes',               'LIKE', $needle)
                      ->orWhere('museum_metadata.condition_description',         'LIKE', $needle)
                      ->orWhere('museum_metadata.provenance',                    'LIKE', $needle)
                      ->orWhere('museum_metadata.provenance_text',               'LIKE', $needle)
                      ->orWhere('museum_metadata.ownership_history',             'LIKE', $needle)
                      ->orWhere('museum_metadata.historical_context',            'LIKE', $needle)
                      ->orWhere('museum_metadata.architectural_context',         'LIKE', $needle)
                      ->orWhere('museum_metadata.archaeological_context',        'LIKE', $needle)
                      ->orWhere('museum_metadata.physical_appearance',           'LIKE', $needle)
                      ->orWhere('museum_metadata.current_location',              'LIKE', $needle);
                });
            }

            $total = $query->count();

            // Apply sorting
            switch ($sort) {
                case 'alphabetic':
                    $query->orderBy(I18nFallback::col('information_object_i18n', 'title'), $sortDir);
                    break;
                case 'identifier':
                    $query->orderBy('information_object.identifier', $sortDir);
                    $query->orderBy(I18nFallback::col('information_object_i18n', 'title'), $sortDir);
                    break;
                case 'workType':
                    $query->orderBy('museum_metadata.work_type', $sortDir);
                    $query->orderBy(I18nFallback::col('information_object_i18n', 'title'), $sortDir);
                    break;
                case 'creator':
                    $query->orderBy('museum_metadata.creator_identity', $sortDir);
                    $query->orderBy(I18nFallback::col('information_object_i18n', 'title'), $sortDir);
                    break;
                case 'lastUpdated':
                default:
                    $query->orderBy('object.updated_at', $sortDir);
                    break;
            }

            $rows = $query->skip($skip)->take($limit)->get();

            $hits = [];
            foreach ($rows as $row) {
                $hits[] = [
                    'id' => $row->id,
                    'name' => $row->name ?? '',
                    'identifier' => $row->identifier ?? '',
                    'work_type' => $row->work_type ?? '',
                    'creator_identity' => $row->creator_identity ?? '',
                    'creation_date_display' => $row->creation_date_display ?? '',
                    'current_location' => $row->current_location ?? '',
                    'classification' => $row->classification ?? '',
                    'updated_at' => $row->updated_at ?? '',
                    'slug' => $row->slug ?? '',
                ];
            }

            // Distinct values for every facet dropdown. Each is a small,
            // independent query - museum collections are typically <100k
            // rows so the cost is negligible. If this becomes hot we can
            // cache or combine into a single GROUP BY pass.
            $distinct = function (string $col): array {
                return DB::table('museum_metadata')
                    ->whereNotNull($col)->where($col, '!=', '')
                    ->distinct()->orderBy($col)
                    ->pluck($col)->toArray();
            };
            $workTypes        = $distinct('work_type');
            $classifications  = $distinct('classification');
            $materials        = $distinct('materials');
            $techniques       = $distinct('techniques');
            $periods          = $distinct('period');
            $styles           = $distinct('style');
            $schools          = $distinct('school');
            $dynasties        = $distinct('dynasty');
            $culturalContexts = $distinct('cultural_context');
            $creators         = $distinct('creator_identity');

            return [
                'hits'              => $hits,
                'total'             => $total,
                'page'              => $page,
                'limit'             => $limit,
                'workTypes'         => $workTypes,
                'classifications'   => $classifications,
                'materials'         => $materials,
                'techniques'        => $techniques,
                'periods'           => $periods,
                'styles'            => $styles,
                'schools'           => $schools,
                'dynasties'         => $dynasties,
                'cultural_contexts' => $culturalContexts,
                'creators'          => $creators,
            ];
        } catch (\Exception $e) {
            \Log::error('MuseumService browse error: ' . $e->getMessage());

            return [
                'hits' => [],
                'total' => 0,
                'page' => $page,
                'limit' => $limit,
                'workTypes' => [],
                'classifications' => [],
                'materials' => [],
                'techniques' => [],
                'periods' => [],
                'styles' => [],
                'schools' => [],
                'dynasties' => [],
                'cultural_contexts' => [],
                'creators' => [],
            ];
        }
    }

    /**
     * Create a new museum object (information_object + i18n + slug + museum_metadata + display_object_config).
     */
    public function create(array $data): string
    {
        $newSlug = DB::transaction(function () use ($data) {
            $parentId = $data['parent_id'] ?? 1;

            // Determine lft/rgt position: place as last child of parent,
            // under the shared nested-set lock (audit H-12)
            $parent = \AhgCore\Support\NestedSetLock::forParent('information_object', (int) $parentId);

            if (!$parent) {
                throw new \RuntimeException('Invalid parent information object.');
            }

            $newLft = $parent->rgt;
            $newRgt = $parent->rgt + 1;

            // Shift existing nested set values to make room
            DB::table('information_object')
                ->where('rgt', '>=', $parent->rgt)
                ->increment('rgt', 2);

            DB::table('information_object')
                ->where('lft', '>', $parent->rgt)
                ->increment('lft', 2);

            // Insert into object table
            $objectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitInformationObject',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Sector identifier auto-generation (#89): when the operator
            // hasn't supplied an identifier and the museum-sector mask is
            // enabled, SectorIdentifierService::next() renders one from the
            // configured mask + atomically increments the counter. Returns
            // null when the mask is disabled, in which case we keep the
            // legacy null/operator-supplied behaviour.
            $resolvedIdentifier = $data['identifier'] ?? null;
            if (empty($resolvedIdentifier)) {
                $generated = \AhgCore\Services\SectorIdentifierService::next('museum');
                if ($generated !== null) $resolvedIdentifier = $generated;
            }

            // Insert into information_object table
            $ioInsert = [
                'id' => $objectId,
                'identifier' => $resolvedIdentifier,
                'level_of_description_id' => ($data['level_of_description_id'] ?? null) ?: null,
                'collection_type_id' => null,
                'repository_id' => ($data['repository_id'] ?? null) ?: null,
                'parent_id' => $parentId,
                'lft' => $newLft,
                'rgt' => $newRgt,
                'source_culture' => $this->culture,
                'display_standard_id' => $this->postedDisplayStandardId($data) ?: $this->museumDisplayStandardId(),
            ];
            if (array_key_exists('icip_sensitivity', $data) && $data['icip_sensitivity'] !== '') {
                $ioInsert['icip_sensitivity'] = $data['icip_sensitivity'];
            }
            DB::table('information_object')->insert($ioInsert);

            // #1333 dual-write: maintain the closure tree alongside lft/rgt
            // (transactional with the insert). No-op until the closure tables
            // exist; lft/rgt stay authoritative until reads are swapped.
            app(\AhgCore\Services\ClosureMaintenanceService::class)
                ->addNode('information_object', (int) $objectId, (int) $parentId);

            // #1461 - without this the record has no publication status at all:
            // invisible to guests and matched by no publication-status filter.
            \AhgCore\Services\RecordCreationService::ensurePublicationStatus(
                (int) $objectId,
                isset($data['publication_status_id']) ? (int) $data['publication_status_id'] : null
            );

            // Insert into information_object_i18n table
            DB::table('information_object_i18n')->insert([
                'id' => $objectId,
                'culture' => $this->culture,
                'title' => $data['title'] ?? '',
                'alternate_title' => $data['alternate_title'] ?? null,
                'scope_and_content' => $data['scope_and_content'] ?? null,
                'extent_and_medium' => $data['extent_and_medium'] ?? null,
                // #74 encryption_field_access_restrictions: encrypt-on-write
                // for the two registered i18n columns. Helper no-ops to
                // plaintext when the category is off / encryption_enabled
                // is off, so the round-trip works either way.
                'access_conditions' => (new \AhgCore\Services\EncryptionService())->encrypt(
                    \AhgCore\Services\EncryptionService::CATEGORY_ACCESS_RESTRICTIONS,
                    $data['access_conditions'] ?? null,
                    'information_object_i18n', 'access_conditions', $objectId
                ),
                'reproduction_conditions' => (new \AhgCore\Services\EncryptionService())->encrypt(
                    \AhgCore\Services\EncryptionService::CATEGORY_ACCESS_RESTRICTIONS,
                    $data['reproduction_conditions'] ?? null,
                    'information_object_i18n', 'reproduction_conditions', $objectId
                ),
                'physical_characteristics' => $data['physical_characteristics'] ?? null,
            ]);

            // Generate slug
            $baseSlug = Str::slug(($data['title'] ?? '') ?: 'untitled');
            $slug = $baseSlug;
            $counter = 1;
            while (DB::table('slug')->where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }

            DB::table('slug')->insert([
                'object_id' => $objectId,
                'slug' => $slug,
            ]);

            // Insert museum_metadata
            DB::table('museum_metadata')->insert([
                'object_id' => $objectId,
                'work_type' => $data['work_type'] ?? null,
                'object_type' => $data['object_type'] ?? null,
                'classification' => $data['classification'] ?? null,
                'materials' => $data['materials'] ?? null,
                'techniques' => $data['techniques'] ?? null,
                'measurements' => $data['measurements'] ?? null,
                'dimensions' => $data['dimensions'] ?? null,
                'creation_date_earliest' => ($data['creation_date_earliest'] ?? null) ?: null,
                'creation_date_latest' => ($data['creation_date_latest'] ?? null) ?: null,
                'inscription' => $data['inscription'] ?? null,
                'inscriptions' => $data['inscriptions'] ?? null,
                'condition_notes' => $data['condition_notes'] ?? null,
                'provenance' => $data['provenance'] ?? null,
                'style_period' => $data['style_period'] ?? null,
                'cultural_context' => $data['cultural_context'] ?? null,
                'current_location' => $data['current_location'] ?? null,
                'edition_description' => $data['edition_description'] ?? null,
                'state_description' => $data['state_description'] ?? null,
                'state_identification' => $data['state_identification'] ?? null,
                'facture_description' => $data['facture_description'] ?? null,
                'technique_cco' => $data['technique_cco'] ?? null,
                'technique_qualifier' => $data['technique_qualifier'] ?? null,
                'orientation' => $data['orientation'] ?? null,
                'physical_appearance' => $data['physical_appearance'] ?? null,
                'color' => $data['color'] ?? null,
                'shape' => $data['shape'] ?? null,
                'condition_term' => $data['condition_term'] ?? null,
                'condition_date' => ($data['condition_date'] ?? null) ?: null,
                'condition_description' => $data['condition_description'] ?? null,
                'condition_agent' => $data['condition_agent'] ?? null,
                'treatment_type' => $data['treatment_type'] ?? null,
                'treatment_date' => ($data['treatment_date'] ?? null) ?: null,
                'treatment_agent' => $data['treatment_agent'] ?? null,
                'treatment_description' => $data['treatment_description'] ?? null,
                'inscription_transcription' => $data['inscription_transcription'] ?? null,
                'inscription_type' => $data['inscription_type'] ?? null,
                'inscription_location' => $data['inscription_location'] ?? null,
                'inscription_language' => $data['inscription_language'] ?? null,
                'inscription_translation' => $data['inscription_translation'] ?? null,
                'mark_type' => $data['mark_type'] ?? null,
                'mark_description' => $data['mark_description'] ?? null,
                'mark_location' => $data['mark_location'] ?? null,
                'related_work_type' => $data['related_work_type'] ?? null,
                'related_work_relationship' => $data['related_work_relationship'] ?? null,
                'related_work_label' => $data['related_work_label'] ?? null,
                'related_work_id' => $data['related_work_id'] ?? null,
                'current_location_repository' => $data['current_location_repository'] ?? null,
                'current_location_geography' => $data['current_location_geography'] ?? null,
                'current_location_coordinates' => $data['current_location_coordinates'] ?? null,
                'current_location_ref_number' => $data['current_location_ref_number'] ?? null,
                'creation_place' => $data['creation_place'] ?? null,
                'creation_place_type' => $data['creation_place_type'] ?? null,
                'discovery_place' => $data['discovery_place'] ?? null,
                'discovery_place_type' => $data['discovery_place_type'] ?? null,
                'provenance_text' => $data['provenance_text'] ?? null,
                'ownership_history' => $data['ownership_history'] ?? null,
                'legal_status' => $data['legal_status'] ?? null,
                'rights_type' => $data['rights_type'] ?? null,
                'rights_holder' => $data['rights_holder'] ?? null,
                'rights_date' => $data['rights_date'] ?? null,
                'rights_remarks' => $data['rights_remarks'] ?? null,
                'cataloger_name' => $data['cataloger_name'] ?? null,
                'cataloging_date' => ($data['cataloging_date'] ?? null) ?: null,
                'cataloging_institution' => $data['cataloging_institution'] ?? null,
                'cataloging_remarks' => $data['cataloging_remarks'] ?? null,
                'record_type' => $data['record_type'] ?? null,
                'record_level' => $data['record_level'] ?? null,
                'creator_identity' => $data['creator_identity'] ?? null,
                'creator_role' => $data['creator_role'] ?? null,
                'creator_extent' => $data['creator_extent'] ?? null,
                'creator_qualifier' => $data['creator_qualifier'] ?? null,
                'creator_attribution' => $data['creator_attribution'] ?? null,
                'creation_date_display' => $data['creation_date_display'] ?? null,
                'creation_date_qualifier' => $data['creation_date_qualifier'] ?? null,
                'style' => $data['style'] ?? null,
                'period' => $data['period'] ?? null,
                'cultural_group' => $data['cultural_group'] ?? null,
                'movement' => $data['movement'] ?? null,
                'school' => $data['school'] ?? null,
                'dynasty' => $data['dynasty'] ?? null,
                'subject_indexing_type' => $data['subject_indexing_type'] ?? null,
                'subject_display' => $data['subject_display'] ?? null,
                'subject_extent' => $data['subject_extent'] ?? null,
                'historical_context' => $data['historical_context'] ?? null,
                'architectural_context' => $data['architectural_context'] ?? null,
                'archaeological_context' => $data['archaeological_context'] ?? null,
                'object_class' => $data['object_class'] ?? null,
                'object_category' => $data['object_category'] ?? null,
                'object_sub_category' => $data['object_sub_category'] ?? null,
                'edition_number' => $data['edition_number'] ?? null,
                'edition_size' => $data['edition_size'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            
            ] + CcoFields::values($data));

            // Insert display_object_config
            DB::table('display_object_config')->insert([
                'object_id' => $objectId,
                'object_type' => 'museum',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $slug;
        });

        $newId = (int) \AhgCore\Models\Slug::idFor($newSlug);
        if ($newId) {
            \AhgCore\Support\AuditLog::captureCreate($newId, 'museum_object', $this->auditSnapshot($newId));
        }
        return $newSlug;
    }

    /**
     * Update an existing museum object by slug.
     */
    /**
     * Flat snapshot of museum-update fields for the security_audit_log
     * before/after diff. See packages/ahg-core/src/Support/AuditLog.php.
     */
    private function auditSnapshot(int $id): array
    {
        $io = (array) (DB::table('information_object')->where('id', $id)
            ->select('identifier', 'level_of_description_id', 'repository_id', 'icip_sensitivity')
            ->first() ?? []);
        $i18n = (array) (DB::table('information_object_i18n')->where('id', $id)
            ->where('culture', $this->culture)
            ->select('title', 'alternate_title', 'scope_and_content', 'extent_and_medium',
                'access_conditions', 'reproduction_conditions', 'physical_characteristics')
            ->first() ?? []);
        $mm = (array) (DB::table('museum_metadata')->where('object_id', $id)->first() ?? []);
        unset($mm['id'], $mm['object_id'], $mm['created_at'], $mm['updated_at']);
        return array_merge($io, $i18n, $mm);
    }

    public function update(string $slug, array $data): void
    {
        // Resolve id once so we can snapshot before the transaction.
        $resolved = DB::table('slug')
            ->join('information_object', 'slug.object_id', '=', 'information_object.id')
            ->where('slug.slug', $slug)
            ->select('information_object.id')
            ->first();
        $auditBefore = $resolved ? $this->auditSnapshot((int) $resolved->id) : [];

        DB::transaction(function () use ($slug, $data) {
            $record = DB::table('slug')
                ->join('information_object', 'slug.object_id', '=', 'information_object.id')
                ->where('slug.slug', $slug)
                ->select('information_object.id')
                ->first();

            if (!$record) {
                throw new \RuntimeException('Museum object not found.');
            }

            $ioId = $record->id;

            // Update information_object
            $ioUpdate = [
                'identifier' => $data['identifier'] ?? null,
                'level_of_description_id' => ($data['level_of_description_id'] ?? null) ?: null,
                'repository_id' => ($data['repository_id'] ?? null) ?: null,
            ];
            // ICIP cultural-sensitivity URI lives on information_object (canonical column).
            if (array_key_exists('icip_sensitivity', $data)) {
                $ioUpdate['icip_sensitivity'] = ($data['icip_sensitivity'] === '' ? null : $data['icip_sensitivity']);
            }
            // Display standard: only when the form posts one, as the archival
            // description editor does; the checkbox copies it to the children.
            $displayStandardId = $this->postedDisplayStandardId($data);
            if ($displayStandardId) {
                $ioUpdate['display_standard_id'] = $displayStandardId;
            }
            DB::table('information_object')
                ->where('id', $ioId)
                ->update($ioUpdate);
            if ($displayStandardId && !empty($data['displayStandardUpdateDescendants'])) {
                foreach (array_chunk(app(\AhgCore\Services\HierarchyQueryService::class)->descendantIds('information_object', (int) $ioId), 1000) as $chunk) {
                    DB::table('information_object')->whereIn('id', $chunk)
                        ->update(['display_standard_id' => $displayStandardId]);
                }
            }

            // Update information_object_i18n
            // Issue #61 Phase 3c: snapshot before, run update, detect overrides.
            $i18nKeys = ['title', 'alternate_title', 'scope_and_content',
                'extent_and_medium', 'access_conditions',
                'reproduction_conditions', 'physical_characteristics'];
            $beforeI18n = (array) (DB::table('information_object_i18n')
                ->where('id', $ioId)->where('culture', $this->culture)
                ->first($i18nKeys) ?? []);
            $i18nUpdate = [];
            foreach ($i18nKeys as $k) { $i18nUpdate[$k] = $data[$k] ?? null; }
            DB::table('information_object_i18n')
                ->where('id', $ioId)
                ->where('culture', $this->culture)
                ->update($i18nUpdate);
            try {
                app(\AhgProvenanceAi\Services\OverrideService::class)
                    ->detectOverridesFromForm('information_object', (int) $ioId, $beforeI18n, $i18nUpdate, (int) (auth()->id() ?? 0));
            } catch (\Throwable $e) { \Log::warning('MuseumService update: override detection failed: ' . $e->getMessage()); }

            // Update museum_metadata
            DB::table('museum_metadata')
                ->where('object_id', $ioId)
                ->update([
                    'work_type' => $data['work_type'] ?? null,
                    'object_type' => $data['object_type'] ?? null,
                    'classification' => $data['classification'] ?? null,
                    'materials' => $data['materials'] ?? null,
                    'techniques' => $data['techniques'] ?? null,
                    'measurements' => $data['measurements'] ?? null,
                    'dimensions' => $data['dimensions'] ?? null,
                    'creation_date_earliest' => ($data['creation_date_earliest'] ?? null) ?: null,
                    'creation_date_latest' => ($data['creation_date_latest'] ?? null) ?: null,
                    'inscription' => $data['inscription'] ?? null,
                    'inscriptions' => $data['inscriptions'] ?? null,
                    'condition_notes' => $data['condition_notes'] ?? null,
                    'provenance' => $data['provenance'] ?? null,
                    'style_period' => $data['style_period'] ?? null,
                    'cultural_context' => $data['cultural_context'] ?? null,
                    'current_location' => $data['current_location'] ?? null,
                    'edition_description' => $data['edition_description'] ?? null,
                    'state_description' => $data['state_description'] ?? null,
                    'state_identification' => $data['state_identification'] ?? null,
                    'facture_description' => $data['facture_description'] ?? null,
                    'technique_cco' => $data['technique_cco'] ?? null,
                    'technique_qualifier' => $data['technique_qualifier'] ?? null,
                    'orientation' => $data['orientation'] ?? null,
                    'physical_appearance' => $data['physical_appearance'] ?? null,
                    'color' => $data['color'] ?? null,
                    'shape' => $data['shape'] ?? null,
                    'condition_term' => $data['condition_term'] ?? null,
                    'condition_date' => ($data['condition_date'] ?? null) ?: null,
                    'condition_description' => $data['condition_description'] ?? null,
                    'condition_agent' => $data['condition_agent'] ?? null,
                    'treatment_type' => $data['treatment_type'] ?? null,
                    'treatment_date' => ($data['treatment_date'] ?? null) ?: null,
                    'treatment_agent' => $data['treatment_agent'] ?? null,
                    'treatment_description' => $data['treatment_description'] ?? null,
                    'inscription_transcription' => $data['inscription_transcription'] ?? null,
                    'inscription_type' => $data['inscription_type'] ?? null,
                    'inscription_location' => $data['inscription_location'] ?? null,
                    'inscription_language' => $data['inscription_language'] ?? null,
                    'inscription_translation' => $data['inscription_translation'] ?? null,
                    'mark_type' => $data['mark_type'] ?? null,
                    'mark_description' => $data['mark_description'] ?? null,
                    'mark_location' => $data['mark_location'] ?? null,
                    'related_work_type' => $data['related_work_type'] ?? null,
                    'related_work_relationship' => $data['related_work_relationship'] ?? null,
                    'related_work_label' => $data['related_work_label'] ?? null,
                    'related_work_id' => $data['related_work_id'] ?? null,
                    'current_location_repository' => $data['current_location_repository'] ?? null,
                    'current_location_geography' => $data['current_location_geography'] ?? null,
                    'current_location_coordinates' => $data['current_location_coordinates'] ?? null,
                    'current_location_ref_number' => $data['current_location_ref_number'] ?? null,
                    'creation_place' => $data['creation_place'] ?? null,
                    'creation_place_type' => $data['creation_place_type'] ?? null,
                    'discovery_place' => $data['discovery_place'] ?? null,
                    'discovery_place_type' => $data['discovery_place_type'] ?? null,
                    'provenance_text' => $data['provenance_text'] ?? null,
                    'ownership_history' => $data['ownership_history'] ?? null,
                    'legal_status' => $data['legal_status'] ?? null,
                    'rights_type' => $data['rights_type'] ?? null,
                    'rights_holder' => $data['rights_holder'] ?? null,
                    'rights_date' => $data['rights_date'] ?? null,
                    'rights_remarks' => $data['rights_remarks'] ?? null,
                    'cataloger_name' => $data['cataloger_name'] ?? null,
                    'cataloging_date' => ($data['cataloging_date'] ?? null) ?: null,
                    'cataloging_institution' => $data['cataloging_institution'] ?? null,
                    'cataloging_remarks' => $data['cataloging_remarks'] ?? null,
                    'record_type' => $data['record_type'] ?? null,
                    'record_level' => $data['record_level'] ?? null,
                    'creator_identity' => $data['creator_identity'] ?? null,
                    'creator_role' => $data['creator_role'] ?? null,
                    'creator_extent' => $data['creator_extent'] ?? null,
                    'creator_qualifier' => $data['creator_qualifier'] ?? null,
                    'creator_attribution' => $data['creator_attribution'] ?? null,
                    'creation_date_display' => $data['creation_date_display'] ?? null,
                    'creation_date_qualifier' => $data['creation_date_qualifier'] ?? null,
                    'style' => $data['style'] ?? null,
                    'period' => $data['period'] ?? null,
                    'cultural_group' => $data['cultural_group'] ?? null,
                    'movement' => $data['movement'] ?? null,
                    'school' => $data['school'] ?? null,
                    'dynasty' => $data['dynasty'] ?? null,
                    'subject_indexing_type' => $data['subject_indexing_type'] ?? null,
                    'subject_display' => $data['subject_display'] ?? null,
                    'subject_extent' => $data['subject_extent'] ?? null,
                    'historical_context' => $data['historical_context'] ?? null,
                    'architectural_context' => $data['architectural_context'] ?? null,
                    'archaeological_context' => $data['archaeological_context'] ?? null,
                    'object_class' => $data['object_class'] ?? null,
                    'object_category' => $data['object_category'] ?? null,
                    'object_sub_category' => $data['object_sub_category'] ?? null,
                    'edition_number' => $data['edition_number'] ?? null,
                    'edition_size' => $data['edition_size'] ?? null,
                    'updated_at' => now(),
                ] + CcoFields::values($data));

            // Update object.updated_at
            DB::table('object')
                ->where('id', $ioId)
                ->update(['updated_at' => now()]);
        });

        if ($resolved) {
            $auditAfter = $this->auditSnapshot((int) $resolved->id);
            \AhgCore\Support\AuditLog::captureEdit((int) $resolved->id, 'museum_object', $auditBefore, $auditAfter);
        }
    }

    /**
     * Delete a museum object and all related records.
     */
    public function delete(string $slug): void
    {
        $resolvedId = (int) \AhgCore\Models\Slug::idFor($slug);
        if ($resolvedId) {
            \AhgCore\Support\AuditLog::captureDelete($resolvedId, 'museum_object', $this->auditSnapshot($resolvedId));
        }

        DB::transaction(function () use ($slug) {
            $record = DB::table('slug')
                ->join('information_object', 'slug.object_id', '=', 'information_object.id')
                ->where('slug.slug', $slug)
                ->select('information_object.id', 'information_object.lft', 'information_object.rgt')
                ->first();

            if (!$record) {
                throw new \RuntimeException('Museum object not found.');
            }

            // Audit H-12: bounds re-read under the shared nested-set lock.
            $record = \AhgCore\Support\NestedSetLock::forParent('information_object', (int) $record->id) ?? $record;
            $ioId = $record->id;
            $width = $record->rgt - $record->lft + 1;

            // Collect all descendant IDs (incl. self). Closure when built (also
            // catches null-lft orphans the nested-set range misses), else lft/rgt.
            // heratio#1333 read-swap; the gap-close below stays nested-set.
            $descendantIds = app(\AhgCore\Services\HierarchyQueryService::class)
                ->descendantIds('information_object', (int) $ioId, true);

            // Delete museum_metadata for this object
            DB::table('museum_metadata')
                ->where('object_id', $ioId)
                ->delete();

            // Delete display_object_config for this object
            DB::table('display_object_config')
                ->where('object_id', $ioId)
                ->where('object_type', 'museum')
                ->delete();

            // Delete i18n rows for all descendants
            DB::table('information_object_i18n')
                ->whereIn('id', $descendantIds)
                ->delete();

            // Delete information_object rows for all descendants
            DB::table('information_object')
                ->whereIn('id', $descendantIds)
                ->delete();

            // Delete slug rows for all descendants
            DB::table('slug')
                ->whereIn('object_id', $descendantIds)
                ->delete();

            // Delete object rows for all descendants
            DB::table('object')
                ->whereIn('id', $descendantIds)
                ->delete();

            // #1333 dual-write: closure rows for the deleted subtree cascade via
            // the ON DELETE CASCADE FK; clear the FK-less sibling sidecar.
            if (\Illuminate\Support\Facades\Schema::hasTable('ahg_node_sibling_order')) {
                DB::table('ahg_node_sibling_order')
                    ->where('entity', 'information_object')
                    ->whereIn('node_id', $descendantIds)
                    ->delete();
            }

            // Close the gap in the nested set
            DB::table('information_object')
                ->where('lft', '>', $record->rgt)
                ->decrement('lft', $width);

            DB::table('information_object')
                ->where('rgt', '>', $record->rgt)
                ->decrement('rgt', $width);
        });
    }

    /**
     * Get form choices for dropdowns.
     */
    public function getFormChoices(string $culture): array
    {
        // Level of description options (taxonomy_id = 34)
        $levels = DB::table('term')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
            ->where('term.taxonomy_id', 34)
            ->orderBy(I18nFallback::col('term_i18n', 'name'))
            ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
            ->get();

        // Repositories
        $repositories = DB::table('repository')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $culture, required: true))
            ->orderBy(I18nFallback::col('actor_i18n', 'authorized_form_of_name'))
            ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'))
            ->get();

        // Work type choices from existing data
        $workTypes = [
            'Painting',
            'Sculpture',
            'Drawing',
            'Print',
            'Photograph',
            'Textile',
            'Ceramic',
            'Furniture',
            'Metalwork',
            'Glass',
            'Mixed Media',
            'Installation',
            'Other',
        ];

        // Enumerated vocabularies from the Dropdown Manager (ahg_dropdown).
        $dropdowns = [
            'title_type' => \AhgCore\Support\DropdownOptions::resolve('cco_title_type', []),
            'attribution_qualifier' => \AhgCore\Support\DropdownOptions::resolve('cco_attribution_qualifier', []),
            'condition_summary' => \AhgCore\Support\DropdownOptions::resolve('museum_condition_summary', []),
            'extent_unit' => \AhgCore\Support\DropdownOptions::resolve('physical_extent_unit', []),
            'condition_status' => \AhgCore\Support\DropdownOptions::resolve('condition_rating', []),
            'access_status' => \AhgCore\Support\DropdownOptions::resolve('physical_access_status', []),
        ];

        return compact('levels', 'repositories', 'workTypes', 'dropdowns');
    }

    /**
     * All museum_metadata columns that are user-editable (excludes id, object_id, created_at, updated_at).
     */
    private const MUSEUM_METADATA_FIELDS = [
        'work_type', 'object_type', 'classification', 'materials', 'techniques',
        'measurements', 'dimensions', 'creation_date_earliest', 'creation_date_latest',
        'inscription', 'inscriptions', 'condition_notes', 'provenance', 'style_period',
        'cultural_context', 'current_location', 'edition_description', 'state_description',
        'state_identification', 'facture_description', 'technique_cco', 'technique_qualifier',
        'orientation', 'physical_appearance', 'color', 'shape', 'condition_term',
        'condition_date', 'condition_description', 'condition_agent', 'treatment_type',
        'treatment_date', 'treatment_agent', 'treatment_description',
        'inscription_transcription', 'inscription_type', 'inscription_location',
        'inscription_language', 'inscription_translation', 'mark_type', 'mark_description',
        'mark_location', 'related_work_type', 'related_work_relationship',
        'related_work_label', 'related_work_id', 'current_location_repository',
        'current_location_geography', 'current_location_coordinates',
        'current_location_ref_number', 'creation_place', 'creation_place_type',
        'discovery_place', 'discovery_place_type', 'provenance_text', 'ownership_history',
        'legal_status', 'rights_type', 'rights_holder', 'rights_date', 'rights_remarks',
        'cataloger_name', 'cataloging_date', 'cataloging_institution', 'cataloging_remarks',
        'record_type', 'record_level', 'creator_identity', 'creator_role', 'creator_extent',
        'creator_qualifier', 'creator_attribution', 'creation_date_display',
        'creation_date_qualifier', 'style', 'period', 'cultural_group', 'movement',
        'school', 'dynasty', 'subject_indexing_type', 'subject_display', 'subject_extent',
        'historical_context', 'architectural_context', 'archaeological_context',
        'object_class', 'object_category', 'object_sub_category', 'edition_number',
        'edition_size',
    ];

    /**
     * Date columns that need empty-string → null coercion.
     */
    private const MUSEUM_METADATA_DATE_FIELDS = [
        'creation_date_earliest', 'creation_date_latest', 'condition_date',
        'treatment_date', 'cataloging_date',
    ];

    /**
     * Get museum_metadata for a given information_object ID.
     * Returns an associative array of all CCO fields, or empty array if no row exists.
     */
    public function getMuseumMetadata(int $objectId): array
    {
        return self::fetchTranslated($objectId, $this->culture);
    }

    /**
     * Translatable text columns on museum_metadata. Fields NOT in this list
     * (id, object_id, dates, timestamps, coordinates, related_work_id) stay on
     * the parent only and are read verbatim.
     */
    public const MM_TRANSLATABLE_FIELDS = [
        'work_type', 'object_type', 'classification', 'materials', 'techniques',
        'measurements', 'dimensions', 'inscription', 'inscriptions', 'condition_notes',
        'provenance', 'style_period', 'cultural_context', 'current_location',
        'edition_description', 'state_description', 'state_identification',
        'facture_description', 'technique_cco', 'technique_qualifier', 'orientation',
        'physical_appearance', 'color', 'shape', 'condition_term', 'condition_description',
        'condition_agent', 'treatment_type', 'treatment_agent', 'treatment_description',
        'inscription_transcription', 'inscription_type', 'inscription_location',
        'inscription_language', 'inscription_translation', 'mark_type', 'mark_description',
        'mark_location', 'related_work_type', 'related_work_relationship', 'related_work_label',
        'current_location_repository', 'current_location_geography', 'current_location_ref_number',
        'creation_place', 'creation_place_type', 'discovery_place', 'discovery_place_type',
        'provenance_text', 'ownership_history', 'legal_status', 'rights_type', 'rights_holder',
        'rights_date', 'rights_remarks', 'cataloger_name', 'cataloging_institution',
        'cataloging_remarks', 'record_type', 'record_level', 'creator_identity', 'creator_role',
        'creator_extent', 'creator_qualifier', 'creator_attribution', 'creation_date_display',
        'creation_date_qualifier', 'style', 'period', 'cultural_group', 'movement', 'school',
        'dynasty', 'subject_indexing_type', 'subject_display', 'subject_extent',
        'historical_context', 'architectural_context', 'archaeological_context',
        'object_class', 'object_category', 'object_sub_category', 'edition_number', 'edition_size',
    ];

    /**
     * Culture-aware fetch with COALESCE(current culture i18n, en fallback i18n,
     * parent value). Used by every show page that renders the CCO block.
     *
     * If museum_metadata_i18n doesn't exist (pre-upgrade install), gracefully
     * falls back to reading the parent only.
     */
    public static function fetchTranslated(int $objectId, string $culture, string $fallback = 'en'): array
    {
        try {
            $hasI18n = \Illuminate\Support\Facades\Schema::hasTable('museum_metadata_i18n');
        } catch (\Throwable $e) {
            $hasI18n = false;
        }

        if (!$hasI18n) {
            $row = DB::table('museum_metadata')->where('object_id', $objectId)->first();
            return $row ? (array) $row : [];
        }

        $select = [
            'mm.id', 'mm.object_id',
            'mm.creation_date_earliest', 'mm.creation_date_latest',
            'mm.condition_date', 'mm.treatment_date', 'mm.cataloging_date',
            'mm.created_at', 'mm.updated_at',
            'mm.current_location_coordinates', 'mm.related_work_id',
        ];
        foreach (self::MM_TRANSLATABLE_FIELDS as $f) {
            $select[] = DB::raw("COALESCE(NULLIF(mi.`{$f}`, ''), NULLIF(mi_fb.`{$f}`, ''), mm.`{$f}`) AS `{$f}`");
        }

        $row = DB::table('museum_metadata as mm')
            ->leftJoin('museum_metadata_i18n as mi',    function ($j) use ($culture)  { $j->on('mi.id', '=', 'mm.id')->where('mi.culture', '=', $culture); })
            ->leftJoin('museum_metadata_i18n as mi_fb', function ($j) use ($fallback) { $j->on('mi_fb.id', '=', 'mm.id')->where('mi_fb.culture', '=', $fallback); })
            ->where('mm.object_id', $objectId)
            ->select($select)
            ->first();

        return $row ? (array) $row : [];
    }

    /**
     * Save (insert or update) museum_metadata for a given information_object ID.
     * Follows the StorageService::saveExtendedData() pattern: upsert with field whitelist.
     */
    public function saveMuseumMetadata(int $objectId, array $data): void
    {
        $values = [];
        foreach (self::MUSEUM_METADATA_FIELDS as $field) {
            if (array_key_exists($field, $data)) {
                $value = $data[$field];
                // Convert empty strings to null
                if ($value === '' || $value === null) {
                    $value = null;
                }
                // Date fields: coerce empty to null
                if (in_array($field, self::MUSEUM_METADATA_DATE_FIELDS, true) && $value === '') {
                    $value = null;
                }
                $values[$field] = $value;
            }
        }

        if (empty($values)) {
            return;
        }

        $exists = DB::table('museum_metadata')
            ->where('object_id', $objectId)
            ->exists();

        if ($exists) {
            $values['updated_at'] = now();
            DB::table('museum_metadata')
                ->where('object_id', $objectId)
                ->update($values);
        } else {
            $values['object_id'] = $objectId;
            $values['created_at'] = now();
            $values['updated_at'] = now();
            DB::table('museum_metadata')->insert($values);
        }
    }

    /**
     * Term id of the museum display standard (taxonomy 70, code "museum").
     * Looked up by code because term ids differ per database.
     */
    private function museumDisplayStandardId(): ?int
    {
        try {
            $id = DB::table('term')->where('taxonomy_id', 70)->where('code', 'museum')->value('id');
        } catch (\Throwable $e) {
            $id = null;
        }

        return $id ? (int) $id : null;
    }

    /**
     * The display standard posted by the edit form ("displayStandard"), or
     * display_standard_id from other callers, accepted only when it is a
     * real display standard term.
     */
    private function postedDisplayStandardId(array $data): ?int
    {
        $id = (int) ($data['displayStandard'] ?? $data['display_standard_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }

        return DB::table('term')->where('id', $id)->where('taxonomy_id', 70)->exists() ? $id : null;
    }

    /**
     * Get extra data needed for edit form: physical location, watermark settings, admin area.
     */
    public function getEditExtras(?int $objectId, string $culture): array
    {
        // Physical objects for storage container dropdown
        $physicalObjects = [];
        try {
            $poResult = DB::table('physical_object as po')
                ->leftJoin('physical_object_i18n as poi', function ($join) use ($culture) {
                    $join->on('poi.id', '=', 'po.id')->where('poi.culture', '=', $culture);
                })
                ->select(['po.id', 'poi.name', 'poi.location'])
                ->orderBy('poi.name')
                ->get();
            foreach ($poResult as $po) {
                $physicalObjects[$po->id] = $po->name . ($po->location ? ' (' . $po->location . ')' : '');
            }
        } catch (\Exception $e) {
            // Table may not exist
        }

        // Item location data
        $itemLocation = [];
        if ($objectId) {
            try {
                $loc = DB::table('item_physical_location')->where('object_id', $objectId)->first();
                if ($loc) {
                    $itemLocation = (array) $loc;
                }
            } catch (\Exception $e) {
                // Table may not exist
            }
        }

        // Watermark settings
        $watermarkSetting = null;
        $watermarkTypes = collect();
        $customWatermarks = collect();
        if ($objectId) {
            try {
                $watermarkSetting = DB::table('object_watermark_setting')->where('object_id', $objectId)->first();
            } catch (\Exception $e) {
                // Table may not exist
            }
        }
        try {
            $watermarkTypes = DB::table('watermark_type')->where('active', 1)->orderBy('name')->get();
        } catch (\Exception $e) {
            // Table may not exist
        }
        try {
            $customWatermarks = DB::table('custom_watermark')
                ->where('active', 1)
                ->where(function ($q) use ($objectId) {
                    $q->whereNull('object_id');
                    if ($objectId) {
                        $q->orWhere('object_id', $objectId);
                    }
                })
                ->orderBy('name')
                ->get();
        } catch (\Exception $e) {
            // Table may not exist
        }

        // Display standards: taxonomy 70 (information object templates:
        // ISAD(G), Museum (CCO), Gallery, ...), the same list the archival
        // description editor offers. Taxonomy 53 is the material type list
        // (text, cartographic, ...), which is why a new item used to open on
        // "cartographic".
        $displayStandards = [];
        try {
            $terms = DB::table('term')
                ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'term.id', $culture, required: true))
                ->where('term.taxonomy_id', 70)
                ->orderBy(I18nFallback::col('term_i18n', 'name'))
                ->select('term.id', I18nFallback::col('term_i18n', 'name', 'name'))
                ->get();
            foreach ($terms as $t) {
                $displayStandards[$t->id] = $t->name;
            }
        } catch (\Exception $e) {
            // Taxonomy may not exist
        }

        // Current display standard; a new item, or one saved before the
        // standard was stored, defaults to the museum standard.
        $currentDisplayStandard = null;
        if ($objectId) {
            $currentDisplayStandard = DB::table('information_object')
                ->where('id', $objectId)
                ->value('display_standard_id');
        }
        $currentDisplayStandard = $currentDisplayStandard ?: $this->museumDisplayStandardId();

        // Source culture
        $sourceCulture = 'English';
        if ($objectId) {
            $sc = DB::table('information_object')->where('id', $objectId)->value('source_culture');
            if ($sc) {
                $sourceCulture = locale_get_display_language($sc, 'en') ?: $sc;
            }
        }

        return compact(
            'physicalObjects',
            'itemLocation',
            'watermarkSetting',
            'watermarkTypes',
            'customWatermarks',
            'displayStandards',
            'currentDisplayStandard',
            'sourceCulture'
        );
    }
}
