<?php

namespace AhgApi\Controllers\V1;

use AhgCore\Support\StatusRow;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgApi\Concerns\PaginatesApiResponse;
use AhgCore\Support\I18nFallback;

class InformationObjectApiController extends Controller
{
    use PaginatesApiResponse;

    protected string $culture = 'en';

    public function __construct()
    {
        $this->culture = app()->getLocale();
    }

    /**
     * GET /api/v1/informationobjects
     *
     * Paginated list of archival descriptions.
     */
    public function index(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->get('page', 1));
        $limit = min(100, max(1, (int) $request->get('limit', 10)));
        $sort = $request->get('sort', 'updated');
        $sortDir = $request->get('sort_direction', 'desc');
        $repositoryFilter = $request->get('repository');
        $levelFilter = $request->get('level');
        $parentFilter = $request->get('parent');
        $offset = ($page - 1) * $limit;

        $query = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $this->culture))
            ->join('object', 'information_object.id', '=', 'object.id')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->leftJoin('status', function ($j) {
                $j->on('information_object.id', '=', 'status.object_id')
                    ->where('status.type_id', '=', 158);
            })
            ->where('information_object.id', '!=', 1) // Exclude root
            ->where('status.status_id', '=', 160) // Published only
            ->tap(fn ($q) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, 'information_object.id')); // #1384/#1389 ICIP/TK + ODRL

        if ($repositoryFilter) {
            $query->where('information_object.repository_id', $repositoryFilter);
        }

        if ($levelFilter) {
            $query->where('information_object.level_of_description_id', $levelFilter);
        }

        if ($parentFilter) {
            $query->where('information_object.parent_id', $parentFilter);
        }

        $total = $query->count();

        // Sort
        switch ($sort) {
            case 'alphabetic':
            case 'title':
                $query->orderBy(I18nFallback::col('information_object_i18n', 'title'), $sortDir);
                break;
            case 'identifier':
                $query->orderBy('information_object.identifier', $sortDir);
                break;
            default: // 'updated'
                $query->orderBy('object.updated_at', $sortDir);
                break;
        }

        $rows = $query
            ->select([
                'information_object.id',
                'information_object.identifier',
                'information_object.level_of_description_id',
                'information_object.repository_id',
                'information_object.parent_id',
                I18nFallback::col('information_object_i18n', 'title', 'title'),
                'object.created_at',
                'object.updated_at',
                'slug.slug',
            ])
            ->offset($offset)
            ->limit($limit)
            ->get();

        // Resolve level names
        $levelIds = $rows->pluck('level_of_description_id')->filter()->unique()->values()->toArray();
        $levelNames = [];
        if (! empty($levelIds)) {
            $levelNames = I18nFallback::pluck('term_i18n', $levelIds, 'name', $this->culture);
        }

        // Resolve repository names
        $repoIds = $rows->pluck('repository_id')->filter()->unique()->values()->toArray();
        $repoNames = [];
        if (! empty($repoIds)) {
            $repoNames = I18nFallback::pluck('actor_i18n', $repoIds, 'authorized_form_of_name', $this->culture);
        }

        $data = $rows->map(function ($row) use ($levelNames, $repoNames) {
            return [
                'id' => $row->id,
                'slug' => $row->slug,
                'identifier' => $row->identifier,
                'title' => $row->title,
                'level_of_description' => $levelNames[$row->level_of_description_id] ?? null,
                'repository' => $repoNames[$row->repository_id] ?? null,
                'parent_id' => $row->parent_id != 1 ? $row->parent_id : null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ];
        });

        return $this->paginatedResponse($data, $total, $page, $limit, 'informationobjects');
    }

    /**
     * GET /api/v1/informationobjects/search?query=X
     *
     * Search information objects by title, identifier, scope and content.
     */
    public function search(Request $request): JsonResponse
    {
        $queryStr = $request->get('query') ?? $request->get('q') ?? '';
        if (empty($queryStr)) {
            return response()->json([
                'error' => 'Bad Request',
                'message' => 'The "query" parameter is required.',
            ], 400);
        }

        $page = max(1, (int) $request->get('page', 1));
        $limit = min(100, max(1, (int) $request->get('limit', 10)));
        $offset = ($page - 1) * $limit;

        $searchTerm = '%'.$queryStr.'%';

        $query = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $this->culture))
            ->join('object', 'information_object.id', '=', 'object.id')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->leftJoin('status', function ($j) {
                $j->on('information_object.id', '=', 'status.object_id')
                    ->where('status.type_id', '=', 158);
            })
            ->where('information_object.id', '!=', 1)
            ->where('status.status_id', '=', 160)
            ->tap(fn ($q) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, 'information_object.id')) // #1384/#1389 ICIP/TK + ODRL
            ->where(function ($q) use ($searchTerm) {
                $q->where(I18nFallback::col('information_object_i18n', 'title'), 'LIKE', $searchTerm)
                    ->orWhere('information_object.identifier', 'LIKE', $searchTerm)
                    ->orWhere(I18nFallback::col('information_object_i18n', 'scope_and_content'), 'LIKE', $searchTerm)
                    ->orWhere(I18nFallback::col('information_object_i18n', 'archival_history'), 'LIKE', $searchTerm);
            });

        $total = $query->count();

        $rows = $query
            ->select([
                'information_object.id',
                'information_object.identifier',
                'information_object.level_of_description_id',
                'information_object.repository_id',
                I18nFallback::col('information_object_i18n', 'title', 'title'),
                'object.updated_at',
                'slug.slug',
            ])
            ->orderByRaw('CASE WHEN COALESCE(information_object_i18n.title, information_object_i18n_fb.title) LIKE ? THEN 0 ELSE 1 END', [$searchTerm])
            ->orderBy('object.updated_at', 'desc')
            ->offset($offset)
            ->limit($limit)
            ->get();

        // Resolve level names
        $levelIds = $rows->pluck('level_of_description_id')->filter()->unique()->values()->toArray();
        $levelNames = [];
        if (! empty($levelIds)) {
            $levelNames = I18nFallback::pluck('term_i18n', $levelIds, 'name', $this->culture);
        }

        $data = $rows->map(function ($row) use ($levelNames) {
            return [
                'id' => $row->id,
                'slug' => $row->slug,
                'identifier' => $row->identifier,
                'title' => $row->title,
                'level_of_description' => $levelNames[$row->level_of_description_id] ?? null,
            ];
        });

        return $this->paginatedResponse($data, $total, $page, $limit, 'informationobjects/search');
    }

    /**
     * GET /api/v1/informationobjects/{slug}
     *
     * Full information object with all ISAD fields, events, creators, access points.
     * Accepts both slug and numeric ID.
     */
    public function show(string $idOrSlug): JsonResponse
    {
        // Try to resolve ID - check if it's numeric first, then look up slug
        $objectId = is_numeric($idOrSlug)
            ? (int) $idOrSlug
            : \AhgCore\Models\Slug::idFor($idOrSlug);

        if (! $objectId) {
            return response()->json([
                'error' => 'Not Found',
                'message' => "Description '{$idOrSlug}' not found.",
            ], 404);
        }

        $io = DB::table('information_object')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n', 'information_object.id', $this->culture))
            ->join('object', 'information_object.id', '=', 'object.id')
            ->join('slug', 'information_object.id', '=', 'slug.object_id')
            ->leftJoin('status', function ($j) {
                $j->on('information_object.id', '=', 'status.object_id')
                    ->where('status.type_id', '=', 158);
            })
            ->where('information_object.id', $objectId)
            ->where('information_object.id', '!=', 1) // Exclude root
            ->where('status.status_id', '=', 160) // Published only - never leak drafts to anon
            ->tap(fn ($q) => app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($q, 'information_object.id')) // #1384/#1389 ICIP/TK + ODRL
            ->select([
                'information_object.id',
                'information_object.identifier',
                'information_object.oai_local_identifier',
                'information_object.level_of_description_id',
                'information_object.collection_type_id',
                'information_object.repository_id',
                'information_object.parent_id',
                'information_object.description_status_id',
                'information_object.description_detail_id',
                'information_object.description_identifier',
                'information_object.source_standard',
                'information_object.display_standard_id',
                'information_object.lft',
                'information_object.rgt',
                'information_object.source_culture',
                I18nFallback::col('information_object_i18n', 'title', 'title'),
                I18nFallback::col('information_object_i18n', 'alternate_title', 'alternate_title'),
                I18nFallback::col('information_object_i18n', 'edition', 'edition'),
                I18nFallback::col('information_object_i18n', 'extent_and_medium', 'extent_and_medium'),
                I18nFallback::col('information_object_i18n', 'archival_history', 'archival_history'),
                I18nFallback::col('information_object_i18n', 'acquisition', 'acquisition'),
                I18nFallback::col('information_object_i18n', 'scope_and_content', 'scope_and_content'),
                I18nFallback::col('information_object_i18n', 'appraisal', 'appraisal'),
                I18nFallback::col('information_object_i18n', 'accruals', 'accruals'),
                I18nFallback::col('information_object_i18n', 'arrangement', 'arrangement'),
                I18nFallback::col('information_object_i18n', 'access_conditions', 'access_conditions'),
                I18nFallback::col('information_object_i18n', 'reproduction_conditions', 'reproduction_conditions'),
                I18nFallback::col('information_object_i18n', 'physical_characteristics', 'physical_characteristics'),
                I18nFallback::col('information_object_i18n', 'finding_aids', 'finding_aids'),
                I18nFallback::col('information_object_i18n', 'location_of_originals', 'location_of_originals'),
                I18nFallback::col('information_object_i18n', 'location_of_copies', 'location_of_copies'),
                I18nFallback::col('information_object_i18n', 'related_units_of_description', 'related_units_of_description'),
                I18nFallback::col('information_object_i18n', 'institution_responsible_identifier', 'institution_responsible_identifier'),
                I18nFallback::col('information_object_i18n', 'rules', 'rules'),
                I18nFallback::col('information_object_i18n', 'sources', 'sources'),
                I18nFallback::col('information_object_i18n', 'revision_history', 'revision_history'),
                'object.created_at',
                'object.updated_at',
                'slug.slug',
            ])
            ->first();

        if (! $io) {
            return response()->json([
                'error' => 'Not Found',
                'message' => "Description '{$idOrSlug}' not found.",
            ], 404);
        }

        // Level of description
        $levelName = null;
        if ($io->level_of_description_id) {
            $levelName = I18nFallback::value('term_i18n', $io->level_of_description_id, 'name', $this->culture);
        }

        // Repository
        $repository = null;
        if ($io->repository_id) {
            $repository = DB::table('repository')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $this->culture, required: true))
                ->join('slug as repo_slug', 'repository.id', '=', 'repo_slug.object_id')
                ->where('repository.id', $io->repository_id)
                ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), 'repo_slug.slug')
                ->first();
        }

        // Events
        $events = DB::table('event')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $this->culture))
            ->where('event.object_id', $io->id)
            ->select(
                'event.id',
                'event.type_id',
                'event.actor_id',
                'event.start_date',
                'event.end_date',
                I18nFallback::col('event_i18n', 'date', 'date_display'),
                I18nFallback::col('event_i18n', 'name', 'event_name')
            )
            ->get();

        // Resolve event type names
        $eventTypeIds = $events->pluck('type_id')->filter()->unique()->values()->toArray();
        $eventTypeNames = [];
        if (! empty($eventTypeIds)) {
            $eventTypeNames = I18nFallback::pluck('term_i18n', $eventTypeIds, 'name', $this->culture);
        }

        // Resolve actor names for events
        $actorIds = $events->pluck('actor_id')->filter()->unique()->values()->toArray();
        $actorNames = [];
        if (! empty($actorIds)) {
            $actorNames = I18nFallback::pluck('actor_i18n', $actorIds, 'authorized_form_of_name', $this->culture);
        }

        $eventsData = $events->map(function ($event) use ($eventTypeNames, $actorNames) {
            return [
                'id' => $event->id,
                'type' => $eventTypeNames[$event->type_id] ?? null,
                'type_id' => $event->type_id,
                'actor' => $actorNames[$event->actor_id] ?? null,
                'actor_id' => $event->actor_id,
                'date_display' => $event->date_display,
                'start_date' => $event->start_date,
                'end_date' => $event->end_date,
            ];
        });

        // Creators (creation events)
        $creators = DB::table('event')
            ->join('actor', 'event.actor_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'event.actor_id', $this->culture, required: true))
            ->join('slug as creator_slug', 'event.actor_id', '=', 'creator_slug.object_id')
            ->where('event.object_id', $io->id)
            ->where('event.type_id', 111)
            ->whereNotNull('event.actor_id')
            ->select(
                'event.actor_id as id',
                I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                I18nFallback::col('actor_i18n', 'dates_of_existence', 'dates_of_existence'),
                I18nFallback::col('actor_i18n', 'history', 'history'),
                'actor.entity_type_id',
                'creator_slug.slug'
            )
            ->distinct()
            ->get()
            ->map(function ($creator) {
                return [
                    'id' => $creator->id,
                    'name' => $creator->name,
                    'slug' => $creator->slug,
                    'dates_of_existence' => $creator->dates_of_existence,
                    'history' => $creator->history,
                ];
            });

        // Subject access points (taxonomy 35)
        $subjects = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $this->culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $io->id)
            ->where('term.taxonomy_id', 35)
            ->pluck(I18nFallback::col('term_i18n', 'name', 'name'));

        // Place access points (taxonomy 42)
        $places = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $this->culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $io->id)
            ->where('term.taxonomy_id', 42)
            ->pluck(I18nFallback::col('term_i18n', 'name', 'name'));

        // Genre access points (taxonomy 78)
        $genres = DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $this->culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $io->id)
            ->where('term.taxonomy_id', 78)
            ->pluck(I18nFallback::col('term_i18n', 'name', 'name'));

        // Name access points (via relation table)
        $nameAccessPoints = DB::table('relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'relation.object_id', $this->culture, required: true))
            ->where('relation.subject_id', $io->id)
            ->where('relation.type_id', 161)
            ->pluck(I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name'));

        // Publication status
        $publicationStatus = null;
        $statusRow = DB::table('status')
            ->where('object_id', $io->id)
            ->where('type_id', 158)
            ->first();
        if ($statusRow && $statusRow->status_id) {
            $publicationStatus = I18nFallback::value('term_i18n', $statusRow->status_id, 'name', $this->culture);
        }

        // Notes
        $notes = DB::table('note')
            ->tap(fn ($q) => I18nFallback::join($q, 'note_i18n', 'note.id', $this->culture, required: true))
            ->where('note.object_id', $io->id)
            ->select('note.type_id', I18nFallback::col('note_i18n', 'content', 'content'))
            ->get();

        $noteTypeIds = $notes->pluck('type_id')->filter()->unique()->values()->toArray();
        $noteTypeNames = [];
        if (! empty($noteTypeIds)) {
            $noteTypeNames = I18nFallback::pluck('term_i18n', $noteTypeIds, 'name', $this->culture);
        }

        $notesData = $notes->map(function ($note) use ($noteTypeNames) {
            return [
                'type' => $noteTypeNames[$note->type_id] ?? null,
                'content' => $note->content,
            ];
        });

        // Description term names
        $descStatusName = $this->termName($io->description_status_id);
        $descDetailName = $this->termName($io->description_detail_id);

        // Build response
        $data = [
            'id' => $io->id,
            'slug' => $io->slug,
            'identifier' => $io->identifier,
            'oai_local_identifier' => $io->oai_local_identifier,
            'title' => $io->title,
            'alternate_title' => $io->alternate_title,
            'level_of_description' => $levelName,
            'level_of_description_id' => $io->level_of_description_id,
            'repository' => $repository ? [
                'id' => $repository->id,
                'name' => $repository->name,
                'slug' => $repository->slug,
            ] : null,
            'publication_status' => $publicationStatus,
            'description_status' => $descStatusName,
            'description_detail' => $descDetailName,
            'description_identifier' => $io->description_identifier,
            'source_standard' => $io->source_standard,
            'source_culture' => $io->source_culture,
            'parent_id' => $io->parent_id != 1 ? $io->parent_id : null,
            // ISAD(G) fields
            'edition' => $io->edition,
            'extent_and_medium' => $io->extent_and_medium,
            'archival_history' => $io->archival_history,
            'acquisition' => $io->acquisition,
            'scope_and_content' => $io->scope_and_content,
            'appraisal' => $io->appraisal,
            'accruals' => $io->accruals,
            'arrangement' => $io->arrangement,
            'access_conditions' => $io->access_conditions,
            'reproduction_conditions' => $io->reproduction_conditions,
            'physical_characteristics' => $io->physical_characteristics,
            'finding_aids' => $io->finding_aids,
            'location_of_originals' => $io->location_of_originals,
            'location_of_copies' => $io->location_of_copies,
            'related_units_of_description' => $io->related_units_of_description,
            'institution_responsible_identifier' => $io->institution_responsible_identifier,
            'rules' => $io->rules,
            'sources' => $io->sources,
            'revision_history' => $io->revision_history,
            // Related data
            'events' => $eventsData->values(),
            'creators' => $creators->values(),
            'access_points' => [
                'subjects' => $subjects->values(),
                'places' => $places->values(),
                'genres' => $genres->values(),
                'names' => $nameAccessPoints->values(),
            ],
            'notes' => $notesData->values(),
            'created_at' => $io->created_at,
            'updated_at' => $io->updated_at,
        ];

        return response()->json(['data' => $data]);
    }

    /**
     * POST /api/v1/informationobjects - Create a new description.
     */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'title' => 'required|string|max:1024',
            'parent_slug' => 'nullable|string',
            'parent_id' => 'nullable|integer',
            'identifier' => 'nullable|string|max:255',
            'level_of_description_id' => 'nullable|integer',
            'repository_id' => 'nullable|integer',
            'scope_and_content' => 'nullable|string',
            'extent_and_medium' => 'nullable|string',
            'archival_history' => 'nullable|string',
            'acquisition' => 'nullable|string',
            'appraisal' => 'nullable|string',
            'accruals' => 'nullable|string',
            'arrangement' => 'nullable|string',
            'access_conditions' => 'nullable|string',
            'reproduction_conditions' => 'nullable|string',
            'physical_characteristics' => 'nullable|string',
            'finding_aids' => 'nullable|string',
            'location_of_originals' => 'nullable|string',
            'location_of_copies' => 'nullable|string',
            'related_units_of_description' => 'nullable|string',
            'rules' => 'nullable|string',
            'sources' => 'nullable|string',
            'revision_history' => 'nullable|string',
            'publication_status' => 'nullable|in:draft,published',
        ]);

        // Resolve parent
        $parentId = $input['parent_id'] ?? 1;
        if (! empty($input['parent_slug'])) {
            $parentId = \AhgCore\Models\Slug::idFor((string) $input['parent_slug']);
            if (! $parentId) {
                return response()->json(['error' => 'Parent not found.'], 400);
            }
        }

        $parent = DB::table('information_object')->where('id', $parentId)->first();
        if (! $parent) {
            return response()->json(['error' => 'Parent not found.'], 400);
        }

        // Audit H-03/H-04/H-06: tenant of the parent, create permission on it,
        // and publication only with publish:write. (repository_id is not
        // taken on V1 create; the record inherits its parent's.)
        if ($deny = \AhgApi\Services\ApiWriteGuard::create($request, (int) $parentId, null, $input)) {
            return $deny;
        }

        try {
            return DB::transaction(function () use ($input, $parent, $parentId) {
                // Audit H-12: parent re-read under the shared nested-set lock.
                $parent = \AhgCore\Support\NestedSetLock::forParent('information_object', (int) $parentId) ?? $parent;
                // Shift nested set only if lft/rgt values exist
                $rgt = $parent->rgt ?? 1;
                if ($parent->lft !== null && $parent->rgt !== null) {
                    DB::table('information_object')->where('lft', '>', $rgt)->update(['lft' => DB::raw('lft + 2')]);
                    DB::table('information_object')->where('rgt', '>=', $rgt)->update(['rgt' => DB::raw('rgt + 2')]);
                }

                $objectId = DB::table('object')->insertGetId([
                    'class_name' => 'QubitInformationObject',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Validate level_of_description_id if provided
                $lodId = $input['level_of_description_id'] ?? null;
                if ($lodId && ! DB::table('term')->where('id', $lodId)->exists()) {
                    $lodId = null; // Fall back to null if invalid
                }

                DB::table('information_object')->insert([
                    'id' => $objectId,
                    'identifier' => $input['identifier'] ?? null,
                    'level_of_description_id' => $lodId,
                    'repository_id' => null,
                    'parent_id' => $parentId,
                    'lft' => $rgt,
                    'rgt' => $rgt + 1,
                    'source_culture' => $this->culture,
                ]);

                // #1462 - closure tree alongside lft/rgt; closure is what
                // descendant queries actually read.
                \AhgCore\Services\RecordCreationService::ensureClosureNode((int) $objectId, $parentId !== null ? (int) $parentId : null);

                $i18nFields = ['title', 'scope_and_content', 'extent_and_medium', 'archival_history',
                    'acquisition', 'appraisal', 'accruals', 'arrangement', 'access_conditions',
                    'reproduction_conditions', 'physical_characteristics', 'finding_aids',
                    'location_of_originals', 'location_of_copies', 'related_units_of_description',
                    'rules', 'sources', 'revision_history'];
                $i18nData = ['id' => $objectId, 'culture' => $this->culture];
                foreach ($i18nFields as $field) {
                    if (isset($input[$field])) {
                        $i18nData[$field] = $input[$field];
                    }
                }
                DB::table('information_object_i18n')->insert($i18nData);

                // Generate slug
                $base = \Illuminate\Support\Str::slug($input['title']) ?: 'untitled';
                $slug = $base;
                $counter = 1;
                while (DB::table('slug')->where('slug', $slug)->exists()) {
                    $slug = "{$base}-{$counter}";
                    $counter++;
                }
                DB::table('slug')->insert(['object_id' => $objectId, 'slug' => $slug]);

                // Publication status
                $statusId = ($input['publication_status'] ?? 'draft') === 'published' ? 160 : 159;
                StatusRow::set($objectId, 158, $statusId);

                return response()->json([
                    'id' => $objectId,
                    'slug' => $slug,
                    'parent_id' => $parentId,
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json(['error' => 'Create failed: '.$e->getMessage()], 500);
        }
    }

    /**
     * PUT /api/v1/informationobjects/{slug} - Update a description.
     * Accepts both slug and numeric ID.
     */
    public function update(string $slugOrId, Request $request): JsonResponse
    {
        // Resolve object ID from slug or numeric ID
        $id = is_numeric($slugOrId)
            ? (int) $slugOrId
            : \AhgCore\Models\Slug::idFor($slugOrId);

        // Verify the record exists
        if (! $id || ! DB::table('information_object')->where('id', $id)->exists()) {
            return response()->json(['error' => 'Not found.'], 404);
        }

        $input = $request->validate([
            'title' => 'nullable|string|max:1024',
            'identifier' => 'nullable|string|max:255',
            'level_of_description_id' => 'nullable|integer',
            'repository_id' => 'nullable|integer',
            'scope_and_content' => 'nullable|string',
            'extent_and_medium' => 'nullable|string',
            'archival_history' => 'nullable|string',
            'acquisition' => 'nullable|string',
            'appraisal' => 'nullable|string',
            'accruals' => 'nullable|string',
            'arrangement' => 'nullable|string',
            'access_conditions' => 'nullable|string',
            'reproduction_conditions' => 'nullable|string',
            'physical_characteristics' => 'nullable|string',
            'finding_aids' => 'nullable|string',
            'location_of_originals' => 'nullable|string',
            'location_of_copies' => 'nullable|string',
            'related_units_of_description' => 'nullable|string',
            'rules' => 'nullable|string',
            'sources' => 'nullable|string',
            'revision_history' => 'nullable|string',
            'publication_status' => 'nullable|in:draft,published',
        ]);

        // Audit H-03..H-06: tenant (record and destination repository), update
        // permission, declared lock, publication only with publish:write.
        if ($deny = \AhgApi\Services\ApiWriteGuard::update($request, (int) $id, $input)) {
            return $deny;
        }

        try {
            DB::transaction(function () use ($id, $input) {
                $baseFields = ['identifier', 'repository_id'];
                $baseUpdate = array_intersect_key($input, array_flip($baseFields));
                if (! empty($baseUpdate)) {
                    DB::table('information_object')->where('id', $id)->update($baseUpdate);
                }

                // Handle level_of_description_id separately with validation
                if (isset($input['level_of_description_id'])) {
                    $lodId = $input['level_of_description_id'];
                    if ($lodId && ! DB::table('term')->where('id', $lodId)->exists()) {
                        $lodId = null;
                    }
                    DB::table('information_object')->where('id', $id)->update(['level_of_description_id' => $lodId]);
                }

                $i18nFields = ['title', 'scope_and_content', 'extent_and_medium', 'archival_history',
                    'acquisition', 'appraisal', 'accruals', 'arrangement', 'access_conditions',
                    'reproduction_conditions', 'physical_characteristics', 'finding_aids',
                    'location_of_originals', 'location_of_copies', 'related_units_of_description',
                    'rules', 'sources', 'revision_history'];
                $i18nUpdate = array_intersect_key($input, array_flip($i18nFields));
                if (! empty($i18nUpdate)) {
                    DB::table('information_object_i18n')->where('id', $id)->where('culture', $this->culture)->update($i18nUpdate);
                }

                if (isset($input['publication_status'])) {
                    $statusId = $input['publication_status'] === 'published' ? 160 : 159;
                    DB::table('status')->where('object_id', $id)->where('type_id', 158)->update(['status_id' => $statusId]);
                }

                DB::table('object')->where('id', $id)->update(['updated_at' => now()]);
            });
        } catch (\Exception $e) {
            return response()->json(['error' => 'Update failed: '.$e->getMessage()], 500);
        }

        return response()->json(['id' => $id, 'parent_id' => DB::table('information_object')->where('id', $id)->value('parent_id')]);
    }

    /**
     * DELETE /api/v1/informationobjects/{slug} - Delete a description.
     * Accepts both slug and numeric ID.
     */
    public function destroy(string $slugOrId): JsonResponse
    {
        try {
            // Resolve object ID from slug or numeric ID
            $id = is_numeric($slugOrId)
                ? (int) $slugOrId
                : \AhgCore\Models\Slug::idFor($slugOrId);

            if (! $id) {
                return response()->json(['error' => 'Not found.'], 404);
            }

            $io = DB::table('information_object')->where('id', $id)->first();
            if (! $io) {
                return response()->json(['error' => 'Not found.'], 404);
            }

            // Audit H-05: delete scope and permission, tenant, declared lock.
            if ($deny = \AhgApi\Services\ApiWriteGuard::delete(request(), (int) $id)) {
                return $deny;
            }

            $hasChildren = DB::table('information_object')->where('parent_id', $id)->exists();
            if ($hasChildren) {
                return response()->json(['error' => 'Cannot delete: has children.'], 409);
            }

            // heratio#1740: a held record is not deleted.
            if ($hold = \AhgCore\Services\LegalHoldGate::holdOn((int) $id)) {
                return response()->json(['error' => (new \AhgCore\Services\RecordUnderLegalHoldException($hold, (int) $id))->getMessage(), 'legal_hold_id' => $hold->id], 423);
            }

            // Audit H-11: one transaction for relations, events, notes and
            // note_i18n, status, slug, i18n, object, closure and the nested-set
            // gap, in FK-safe order - the same canonical delete the web UI and
            // V2 use. A failure part way rolls the whole delete back.
            \AhgInformationObjectManage\Services\InformationObjectService::delete((int) $id);

            return response()->json(null, 204);
        } catch (\Throwable $e) {
            // Logged, not echoed: the exception text can carry SQL and schema.
            \Illuminate\Support\Facades\Log::error('[api-v1] information object delete failed', ['id' => $id ?? null, 'error' => $e->getMessage()]);

            return response()->json(['error' => 'Delete failed.'], 500);
        }
    }

    /**
     * GET /api/v1/informationobjects/{slug}/digitalobject - Download the master digital object.
     */
    public function digitalObject(string $slug): \Symfony\Component\HttpFoundation\Response
    {
        $objectId = \AhgCore\Models\Slug::idFor($slug);
        if (! $objectId) {
            return response()->json(['error' => 'Not found.'], 404);
        }

        // Publication-status gate - never serve a draft/unpublished record's
        // master binary to an anonymous caller (mirrors the rest of the public API).
        if (! $this->isPublished((int) $objectId)) {
            return response()->json(['error' => 'Not found.'], 404);
        }

        // #1391 - ICIP/TK + ODRL restricted records must not serve their master
        // on this raw path, and a record with PII visual-redaction regions must
        // never ship its ORIGINAL master (no redacted rendition exists here).
        $gate = app(\AhgCore\Services\DisclosureGate::class);
        if ($gate->isRestricted((int) $objectId)) {
            return response()->json(['error' => 'Not found.'], 404);
        }
        if ($gate->hasRedactions((int) $objectId)) {
            abort(403, 'Access to this file is restricted pending redaction.');
        }

        $do = DB::table('digital_object')
            ->where('object_id', $objectId)
            ->where('usage_id', 166) // Master
            ->first();

        if (! $do || ! $do->path) {
            return response()->json(['error' => 'No digital object found.'], 404);
        }

        // ODRL gate - a restricted/embargoed dataset's master file must be
        // inaccessible on this raw-download path, not merely unlinked from the
        // landing page (mirrors ahg-media-streaming/ahg-c2pa, #1347/#1362).
        // Guarded: if the research/ODRL stack isn't installed there are no
        // policies to enforce, so the download proceeds (fail-open only when the
        // whole policy engine is absent). Open objects carry no prohibition.
        if (class_exists(\AhgResearch\Services\OdrlService::class)
            && ! app(\AhgResearch\Services\OdrlService::class)->isDigitalObjectPermitted((int) $do->id, 'use')) {
            abort(403, 'Access denied by rights policy.');
        }

        // Try public storage first, then absolute path
        $storagePath = storage_path('app/public/'.$do->path);
        if (! file_exists($storagePath)) {
            $storagePath = $do->path; // Absolute path
        }
        if (! file_exists($storagePath)) {
            // Try uploads directory
            $storagePath = config('heratio.uploads_path').'/'.$do->path;
        }
        if (! file_exists($storagePath)) {
            return response()->json(['error' => 'Digital object file not found on disk.'], 404);
        }

        return response()->download($storagePath, $do->name ?? basename($storagePath), [
            'Content-Type' => $do->mime_type ?? 'application/octet-stream',
        ]);
    }

    /**
     * GET /api/v1/informationobjects/tree/{slug} - Get the hierarchy tree.
     */
    public function tree(string $slug): JsonResponse
    {
        $objectId = \AhgCore\Models\Slug::idFor($slug);
        if (! $objectId) {
            return response()->json(['error' => 'Not found.'], 404);
        }

        $io = DB::table('information_object')->where('id', $objectId)->first();
        // Published-only gate - never expose a draft/unpublished record's tree to anon.
        if (! $io || ! $this->isPublished((int) $objectId)) {
            return response()->json(['error' => 'Not found.'], 404);
        }

        // Get all ancestors (path to root)
        $ancestors = [];
        $currentId = $io->parent_id;
        while ($currentId && $currentId != 1) {
            $ancestor = DB::table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
                ->join('slug', 'io.id', '=', 'slug.object_id')
                ->leftJoin('status', function ($j) {
                    $j->on('io.id', '=', 'status.object_id')
                        ->where('status.type_id', '=', 158);
                })
                ->where('io.id', $currentId)
                ->where('status.status_id', '=', 160) // Published ancestors only
                ->select('io.id', 'io.parent_id', 'io.level_of_description_id', I18nFallback::col('ioi', 'title', 'title'), 'slug.slug')
                ->first();

            if (! $ancestor) {
                break;
            }
            array_unshift($ancestors, [
                'id' => $ancestor->id,
                'slug' => $ancestor->slug,
                'title' => $ancestor->title,
                'level' => $this->termName($ancestor->level_of_description_id),
            ]);
            $currentId = $ancestor->parent_id;
        }

        // Get immediate children (published only - drafts are never exposed)
        $children = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->join('slug', 'io.id', '=', 'slug.object_id')
            ->leftJoin('status', function ($j) {
                $j->on('io.id', '=', 'status.object_id')
                    ->where('status.type_id', '=', 158);
            })
            ->where('io.parent_id', $objectId)
            ->where('status.status_id', '=', 160)
            ->select('io.id', 'io.level_of_description_id', 'io.lft', 'io.rgt', I18nFallback::col('ioi', 'title', 'title'), 'slug.slug')
            ->orderBy('io.lft')
            ->get()
            ->map(function ($child) {
                return [
                    'id' => $child->id,
                    'slug' => $child->slug,
                    'title' => $child->title,
                    'level' => $this->termName($child->level_of_description_id),
                    'has_children' => ($child->rgt - $child->lft) > 1,
                ];
            });

        // Get title for current node
        $title = DB::table('information_object_i18n')
            ->where('id', $objectId)
            ->where('culture', $this->culture)
            ->value('title');

        return response()->json([
            'data' => [
                'id' => $io->id,
                'slug' => $slug,
                'title' => $title,
                'level' => $this->termName($io->level_of_description_id),
                'ancestors' => $ancestors,
                'children' => $children->values(),
                'total_descendants' => (int) (($io->rgt - $io->lft - 1) / 2),
            ],
        ]);
    }

    /**
     * GET /api/records/{slug}/children
     *
     * Get children of a record (for legacy /api/records route).
     * Accepts both slug and numeric ID.
     */
    public function children(string $slug): JsonResponse
    {
        // Resolve object ID from slug or numeric ID
        $objectId = is_numeric($slug)
            ? (int) $slug
            : \AhgCore\Models\Slug::idFor($slug);

        if (! $objectId) {
            return response()->json([
                'error' => 'Not Found',
                'message' => "Record '{$slug}' not found.",
            ], 404);
        }

        $io = DB::table('information_object')->where('id', $objectId)->first();
        // Published-only gate - a draft parent's child list is never exposed to anon.
        if (! $io || ! $this->isPublished((int) $objectId)) {
            return response()->json([
                'error' => 'Not Found',
                'message' => "Record '{$slug}' not found.",
            ], 404);
        }

        // Get immediate children (published only - never leak draft children or
        // their publication_status_id to an anonymous caller).
        $children = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->join('slug', 'io.id', '=', 'slug.object_id')
            ->leftJoin('status', function ($j) {
                $j->on('io.id', '=', 'status.object_id')
                    ->where('status.type_id', '=', 158);
            })
            ->where('io.parent_id', $objectId)
            ->where('status.status_id', '=', 160)
            ->select('io.id', 'io.level_of_description_id', I18nFallback::col('ioi', 'title', 'title'), 'slug.slug', 'status.status_id')
            ->orderBy('io.lft')
            ->get()
            ->map(function ($child) {
                return [
                    'id' => $child->id,
                    'slug' => $child->slug,
                    'title' => $child->title,
                    'level_of_description_id' => $child->level_of_description_id,
                    'level' => $this->termName($child->level_of_description_id),
                    'publication_status_id' => $child->status_id,
                ];
            });

        return response()->json([
            'data' => $children->values(),
            'meta' => [
                'parent_id' => $objectId,
                'total' => $children->count(),
            ],
        ]);
    }

    /**
     * Is the given information object Published?
     *
     * Mirrors the public-API publication gate used by index()/search() and the
     * open-data controllers: status.type_id=158 (publication status),
     * status_id=160 (Published). The synthetic root (id=1) is never "published".
     */
    protected function isPublished(int $objectId): bool
    {
        if ($objectId === 1) {
            return false;
        }

        return \AhgCore\Services\DisclosureGate::isPublished($objectId);
    }

    /**
     * Resolve a term name by ID.
     */
    protected function termName(?int $termId): ?string
    {
        if (! $termId) {
            return null;
        }

        return I18nFallback::value('term_i18n', $termId, 'name', $this->culture);
    }

}
