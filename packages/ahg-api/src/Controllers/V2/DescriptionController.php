<?php

namespace AhgApi\Controllers\V2;

use AhgApi\Services\EmbeddedMetadataService;
use AhgApi\Services\WebhookService;
use AhgCore\Constants\TermId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class DescriptionController extends BaseApiController
{
    protected EmbeddedMetadataService $embedded;

    public function __construct(protected WebhookService $webhooks, ?EmbeddedMetadataService $embedded = null)
    {
        parent::__construct();
        $this->embedded = $embedded ?? new EmbeddedMetadataService();
    }

    /**
     * GET /api/v2/descriptions
     */
    public function index(Request $request): JsonResponse
    {
        ['page' => $page, 'limit' => $limit, 'sort' => $sort, 'sortDir' => $sortDir] = $this->paginationParams($request);
        $offset = $this->listOffset($request, $page, $limit);

        $query = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->join('object', 'io.id', '=', 'object.id')
            ->join('slug', 'io.id', '=', 'slug.object_id')
            ->leftJoin('status', function ($j) {
                $j->on('io.id', '=', 'status.object_id')->where('status.type_id', TermId::STATUS_TYPE_PUBLICATION);
            })
            ->where('io.id', '!=', 1)
            ->where('status.status_id', TermId::PUBLICATION_STATUS_PUBLISHED);

        // #1384/#1389 - ICIP/TK + ODRL gate (fail-closed) on top of publication
        app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($query, 'io.id');

        if ($repo = $request->get('repository')) {
            $repoId = is_numeric($repo) ? $repo : \AhgCore\Models\Slug::idFor($repo);
            if ($repoId) {
                $query->where('io.repository_id', $repoId);
            }
        }
        if ($level = $request->get('level')) {
            $query->where('io.level_of_description_id', $level);
        }
        if ($parent = $request->get('parent')) {
            $query->where('io.parent_id', $parent);
        }

        $total = $query->count();

        // A parent's children list in archival order unless a sort is asked for.
        if ($parent && ! $request->filled('sort')) {
            $sort = 'archival';
        }
        match ($sort) {
            'alphabetic', 'title' => $query->orderBy(I18nFallback::col('ioi', 'title'), $sortDir),
            'identifier' => $query->orderBy('io.identifier', $sortDir),
            'archival' => $query->orderBy('io.lft'),
            default => $query->orderBy('object.updated_at', $sortDir),
        };

        $rows = $query->select(
            'io.id', 'io.identifier', 'io.level_of_description_id', 'io.repository_id', 'io.parent_id',
            I18nFallback::col('ioi', 'title', 'title'), 'object.created_at', 'object.updated_at', 'slug.slug'
        )->offset($offset)->limit($limit)->get();

        $levelNames = $this->resolveTermNames($rows->pluck('level_of_description_id'));
        $repoNames = $this->resolveRepoNames($rows->pluck('repository_id'));

        $data = $rows->map(fn ($r) => [
            'id' => $r->id,
            'slug' => $r->slug,
            'identifier' => $r->identifier,
            'title' => $r->title,
            'level_of_description' => $levelNames[$r->level_of_description_id] ?? null,
            'repository' => $repoNames[$r->repository_id] ?? null,
            'parent_id' => $r->parent_id != 1 ? $r->parent_id : null,
            'created_at' => $r->created_at,
            'updated_at' => $r->updated_at,
        ]);

        return $this->listing($data, $total, $limit, $offset, '/api/v2/descriptions');
    }

    /**
     * GET /api/v2/descriptions/{slug}
     */
    public function show(string $slug, Request $request): JsonResponse
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        if (! $id) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        $io = $this->visibleQuery()
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->join('object', 'io.id', '=', 'object.id')
            ->join('slug', 'io.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->select('io.*', I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ioi', 'alternate_title', 'alternate_title'), I18nFallback::col('ioi', 'edition', 'edition'), I18nFallback::col('ioi', 'extent_and_medium', 'extent_and_medium'), I18nFallback::col('ioi', 'archival_history', 'archival_history'), I18nFallback::col('ioi', 'acquisition', 'acquisition'), I18nFallback::col('ioi', 'scope_and_content', 'scope_and_content'), I18nFallback::col('ioi', 'appraisal', 'appraisal'), I18nFallback::col('ioi', 'accruals', 'accruals'), I18nFallback::col('ioi', 'arrangement', 'arrangement'), I18nFallback::col('ioi', 'access_conditions', 'access_conditions'), I18nFallback::col('ioi', 'reproduction_conditions', 'reproduction_conditions'), I18nFallback::col('ioi', 'physical_characteristics', 'physical_characteristics'), I18nFallback::col('ioi', 'finding_aids', 'finding_aids'), I18nFallback::col('ioi', 'location_of_originals', 'location_of_originals'), I18nFallback::col('ioi', 'location_of_copies', 'location_of_copies'), I18nFallback::col('ioi', 'related_units_of_description', 'related_units_of_description'), I18nFallback::col('ioi', 'institution_responsible_identifier', 'institution_responsible_identifier'), I18nFallback::col('ioi', 'rules', 'rules'), I18nFallback::col('ioi', 'sources', 'sources'), I18nFallback::col('ioi', 'revision_history', 'revision_history'), 'object.created_at', 'object.updated_at', 'slug.slug')
            ->first();

        if (! $io) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        $data = $this->buildShowData($io);

        // If ?full=true, include relations (matches AtoM getFullDescription)
        if ($request->boolean('full', true)) {
            $data['events'] = $this->getEvents($io->id);
            $data['creators'] = $this->getCreators($io->id);
            $data['access_points'] = $this->getAccessPoints($io->id);
            // PSIS-shaped fields (#1558): one client reads both catalogues.
            $data['dates'] = $this->getDates($data['events']);
            $data['names'] = $this->getNames($io->id);
            $data['subjects'] = $this->getTerms($io->id, 35);
            $data['places'] = $this->getTerms($io->id, 42);
            $data['notes'] = $this->getNotes($io->id);
            $data['digital_objects'] = $this->getDigitalObjects($io->id, $this->apiUser($request));
            $data['properties'] = $this->getProperties($io->id);
            $data['hierarchy'] = $this->getHierarchy($io->id);
            $data['children_count'] = $this->getChildrenCount($io->id);
            $data['provenance'] = $this->getProvenance($io->id, $this->isStaff($request));
        }

        // Rights and Local Contexts labels in force, on every read (MCP v0.9,
        // same block as PSIS). If they cannot be read, say so: a client must
        // not take "unavailable" for "none apply".
        try {
            $data['rights'] = app(\AhgApi\Services\RightsBlockService::class)->forObject((int) $io->id, $this->isStaff($request));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('api.rights_failed: '.$e->getMessage());
            $data['rights'] = \AhgApi\Services\RightsBlockService::UNAVAILABLE;
        }

        // Issue #747 - opt-in embedded EXIF/IPTC/XMP block. Default OFF to
        // keep the description response lean for typical browse traffic.
        if ($this->wantsEmbeddedMetadata($request)) {
            $block = $this->embedded->forInformationObject((int) $io->id, $this->apiUserId($request));
            if ($block !== null) {
                $data['embedded_metadata'] = $block;
            }
        }

        return $this->success($data);
    }

    /**
     * GET /api/v2/descriptions/{slug}/text?start=0&chars=20000 (#1560)
     *
     * The text held for a record's files - legacy extracted text (the
     * "transcript" property), IIIF OCR and audio/video transcriptions - paged by
     * character offset. Offered only where a visitor may see the record (same
     * gate as show, same 404) and its reference copy: a record with visual
     * redaction regions gives no text, since OCR can carry what the image hides.
     * A "transcript" privacy field rule redacts it for everyone but admins.
     */
    /**
     * Descriptions the v2 reads may show: published, and not restricted by
     * ICIP/TK protocol, ODRL, classification or embargo (DisclosureGate).
     * One gate for show() and ric(), so they cannot drift apart.
     */
    protected function visibleQuery()
    {
        return DB::table('information_object as io')
            // #1384/#1389 - never resolve an ICIP/TK- or ODRL-restricted record
            ->whereNotIn('io.id', app(\AhgCore\Services\DisclosureGate::class)->restrictedIds())
            // #1391 - published only (v2 show previously had NO publication gate)
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))->from('status')
                    ->whereColumn('status.object_id', 'io.id')
                    ->where('status.type_id', TermId::STATUS_TYPE_PUBLICATION)
                    ->where('status.status_id', TermId::PUBLICATION_STATUS_PUBLISHED);
            });
    }

    /**
     * GET /api/v2/descriptions/{slug}/ric - the record in Records in Contexts
     * (RiC-O 1.1 JSON-LD) with its parent and parts, for the AHG Archives MCP's
     * RiC read (heratio#1558 ric_query). Built from the database through the
     * same gate as the description read, never from the triple store, which is
     * not filtered for visibility (GHSA-8mvw-pgwp-74vw).
     *
     * Parent and parts are listed only when they pass the gate themselves.
     * For callers who are not staff, files (rico:hasInstantiation) are left out,
     * since get_record_image / get_record_text give them under their own rules,
     * and the name of whoever confirmed an AI result is removed. A record with
     * redacted fields is refused to callers who may not see it unredacted:
     * field-level redaction knows the description's field names, not RiC's.
     */
    public function ric(string $slug, Request $request): JsonResponse
    {
        $io = $this->visibleQuery()->join('slug', 'io.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)->select('io.id', 'io.parent_id')->first();
        if (! $io) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }
        if (! class_exists(\AhgRic\Services\RicSerializationService::class)) {
            return $this->error('Not Implemented', 'RiC needs the ahg-ric package', 501);
        }
        $userId = $this->apiUserId($request);
        if (class_exists(\AhgPrivacy\Services\PrivacyRedactionService::class)) {
            $privacy = app(\AhgPrivacy\Services\PrivacyRedactionService::class);
            $profile = $privacy->getPrivacyProfile((int) $io->id);
            if ($profile && ! $profile->fields->isEmpty() && ! $privacy->canViewUnredacted($userId ? (int) $userId : null)) {
                return $this->error('Forbidden', "This record has redacted fields; read it with GET /api/v2/descriptions/{$slug}, which applies them.", 403);
            }
        }
        $staff = $this->isStaff($request);

        $ric = app(\AhgRic\Services\RicSerializationService::class)->serializeRecord((int) $io->id, ['include_children' => false]);
        $ric['url'] = url('/'.$slug);

        $link = fn ($r) => ['@id' => url('/'.$r->slug), 'rico:title' => $r->title, 'rico:identifier' => $r->identifier];
        $listed = fn ($q) => $q->join('slug', 'io.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->select('io.id', 'slug.slug', I18nFallback::col('ioi', 'title', 'title'), 'io.identifier');
        if ($io->parent_id && ($parent = $listed($this->visibleQuery()->where('io.id', $io->parent_id))->first())) {
            $ric['rico:isOrWasIncludedIn'] = $link($parent);
        }
        $parts = $listed($this->visibleQuery()->where('io.parent_id', $io->id))->orderBy('io.lft')->limit(self::RIC_PARTS_MAX + 1)->get();
        if ($parts->isNotEmpty()) {
            $ric['rico:hasOrHadPart'] = $parts->take(self::RIC_PARTS_MAX)->map($link)->values()->all();
            $ric['parts_truncated'] = $parts->count() > self::RIC_PARTS_MAX;
        }

        if (! $staff) {
            unset($ric['rico:hasInstantiation']);
            $ric = self::withoutKey($ric, 'ahg:humanConfirmedBy');
        }

        return $this->success($ric);
    }

    private const RIC_PARTS_MAX = 100;

    /** $data with every $key removed at any depth. */
    private static function withoutKey(array $data, string $key): array
    {
        unset($data[$key]);
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = self::withoutKey($v, $key);
            }
        }

        return $data;
    }

    public function text(string $slug, Request $request): JsonResponse
    {
        $id = (int) \AhgCore\Models\Slug::idFor($slug);
        $gate = app(\AhgCore\Services\DisclosureGate::class);
        if (! $id || ! $gate->allows($id)) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }
        if ($gate->hasRedactions($id)) {
            return $this->success(['slug' => $slug, 'texts' => [], 'note' => "You may not view this record's files."]);
        }

        // Own parameter names, as PSIS: limit/skip mean list paging elsewhere.
        $offset = max(0, (int) $request->get('start', 0));
        $chars = max(1, min((int) $request->get('chars', 20000), 50000));
        $doIds = DB::table('digital_object')->where('object_id', $id)->whereNull('parent_id')->pluck('id')->all();

        $sources = [];
        if ($doIds) {
            foreach (DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
                ->whereIn('p.object_id', $doIds)->where('p.name', 'transcript')
                ->get(['p.object_id', 'pi.culture', 'pi.value']) as $r) {
                $sources[] = ['extracted text', (int) $r->object_id, $r->culture, (string) $r->value];
            }
            foreach ([['iiif_ocr_text', 'ocr'], ['media_transcription', 'media transcription']] as [$table, $label]) {
                foreach (DB::table($table)->whereIn('digital_object_id', $doIds)
                    ->get(['digital_object_id', 'language', 'full_text']) as $r) {
                    $sources[] = [$label, (int) $r->digital_object_id, $r->language, (string) $r->full_text];
                }
            }
        }

        $privacy = app(\AhgPrivacy\Services\PrivacyRedactionService::class);
        $rule = $privacy->canViewUnredacted($this->apiUserId($request))
            ? null : $privacy->getPrivacyProfile($id)?->fields->firstWhere('field_name', 'transcript');

        $texts = [];
        foreach ($sources as [$source, $doId, $language, $full]) {
            $full = trim($full);
            if ($full === '') {
                continue;
            }
            if ($rule) {
                $full = $privacy->redactValue($full, $rule->redaction_type, $rule->redaction_pattern);
            }
            $length = mb_strlen($full);
            $texts[] = [
                'source' => $source, 'digital_object_id' => $doId, 'language' => $language,
                'length' => $length, 'offset' => $offset,
                'text' => mb_substr($full, $offset, $chars), 'more' => $offset + $chars < $length,
            ];
        }

        return $this->success(['slug' => $slug, 'texts' => $texts]);
    }

    /**
     * JSON:API style `?include=` opt-in: comma-delimited relationship names.
     * Accepts both `embedded_metadata` and the hyphenated alias.
     */
    protected function wantsEmbeddedMetadata(Request $request): bool
    {
        $include = (string) $request->query('include', '');
        if ($include === '') {
            return false;
        }
        $parts = array_map('trim', explode(',', $include));

        return in_array('embedded_metadata', $parts, true)
            || in_array('embedded-metadata', $parts, true);
    }

    /**
     * POST /api/v2/descriptions
     */
    public function store(Request $request): JsonResponse
    {
        $input = $request->validate([
            'title' => 'required|string|max:1024',
            'parent_slug' => 'nullable|string',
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
            // #1496 ISAD(G) 3.1.3 Date(s). Both halves are kept deliberately:
            // start/end are normalised and sortable, date_display preserves what
            // the archivist actually wrote ("circa 1890s"). Neither alone is
            // enough. Type resolves through the Event Types vocabulary rather
            // than accepting a free string.
            'dates' => 'sometimes|array',
            'dates.*.type' => 'required_with:dates|string|max:255',
            'dates.*.start_date' => 'nullable|date',
            'dates.*.end_date' => 'nullable|date',
            'dates.*.date_display' => 'nullable|string|max:1024',
        ]);

        // Audit H-10: every check runs before the first write, so a refused
        // request leaves nothing behind.
        if ($bad = $this->invalidEventType($input['dates'] ?? [])) {
            return $bad;
        }

        // Resolve parent
        $parentId = 1; // root
        if (! empty($input['parent_slug'])) {
            $parentId = \AhgCore\Models\Slug::idFor($input['parent_slug']);
            if (! $parentId) {
                return $this->error('Bad Request', "Parent '{$input['parent_slug']}' not found.", 400);
            }
        }

        // Audit H-02..H-06: scope, tenant, ACL, publication - also when a
        // batch or sync request calls this method directly.
        if ($deny = \AhgApi\Services\ApiWriteGuard::create($request, (int) $parentId, isset($input['repository_id']) ? (int) $input['repository_id'] : null, $input)) {
            return $deny;
        }

        $created = DB::transaction(function () use ($input, $parentId) {
            // Audit H-12: serialise nested-set writers. Every shift touches the
            // root row, so locking it first (then the parent) gives one lock
            // order, and rgt is read under the lock instead of before it.
            DB::table('information_object')->where('id', 1)->lockForUpdate()->value('id');
            $parent = DB::table('information_object')->where('id', $parentId)->lockForUpdate()->first();
            if (! $parent) {
                return null;
            }

            // Idempotency (#1435): a client that re-runs (e.g. an Archivematica
            // re-upload of the same DIP) gets the existing child back when it
            // sends the same identifier under the same parent. Titles are not
            // identity (audit H-12): two series called "Correspondence" are two
            // records. Retries without an identifier use the Idempotency-Key
            // header (api.idempotency middleware).
            if (! empty($input['identifier'])) {
                $existing = DB::table('information_object as io')
                    ->join('slug', 'slug.object_id', '=', 'io.id')
                    ->where('io.parent_id', $parentId)
                    ->where('io.identifier', $input['identifier'])
                    ->select('io.id', 'slug.slug')
                    ->first();
                if ($existing) {
                    return ['id' => (int) $existing->id, 'slug' => $existing->slug, 'existing' => true];
                }
            }

            // Shift nested set to make room
            $rgt = $parent->rgt;
            DB::table('information_object')->where('lft', '>', $rgt)->update(['lft' => DB::raw('lft + 2')]);
            DB::table('information_object')->where('rgt', '>=', $rgt)->update(['rgt' => DB::raw('rgt + 2')]);

            // Create object row
            $objectId = DB::table('object')->insertGetId([
                'class_name' => 'QubitInformationObject',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Create information_object row
            DB::table('information_object')->insert([
                'id' => $objectId,
                'identifier' => $input['identifier'] ?? null,
                'level_of_description_id' => $input['level_of_description_id'] ?? null,
                'repository_id' => $input['repository_id'] ?? null,
                'parent_id' => $parentId,
                'lft' => $rgt,
                'rgt' => $rgt + 1,
                'source_culture' => $this->culture,
            ]);

            // #1462 - closure tree alongside lft/rgt; closure is what
            // descendant queries actually read. Called directly (not through
            // the error-swallowing ensureClosureNode) so a closure failure
            // rolls the whole create back and the two never disagree (H-12).
            app(\AhgCore\Services\ClosureMaintenanceService::class)
                ->addNode('information_object', (int) $objectId, (int) $parentId);

            // Create i18n row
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

            // Create slug
            $slug = $this->generateSlug($input['title']);
            DB::table('slug')->insert(['object_id' => $objectId, 'slug' => $slug]);

            // Set publication status (default draft)
            $statusId = ($input['publication_status'] ?? 'draft') === 'published'
                ? TermId::PUBLICATION_STATUS_PUBLISHED
                : TermId::PUBLICATION_STATUS_DRAFT;
            DB::table('status')->insert([
                // #1470: status.id must be an object id, not one from status's
                // own AUTO_INCREMENT counter.
                'id' => \AhgCore\Support\StatusRow::allocateId(),
                'object_id' => $objectId,
                'type_id' => TermId::STATUS_TYPE_PUBLICATION,
                'status_id' => $statusId,
            ]);

            // #1496: ISAD(G) 3.1.3 Date(s). Written through EventRow so the event
            // is a proper class-table-inheritance child of `object` rather than a
            // row with an invented id. Types were checked before the transaction.
            if (! empty($input['dates'])) {
                \AhgCore\Support\EventRow::replaceFor($objectId, $input['dates'], $this->culture);
            }

            return ['id' => (int) $objectId, 'slug' => $slug, 'existing' => false];
        });

        if ($created === null) {
            return $this->error('Bad Request', 'Parent not found.', 400);
        }

        if ($created['existing']) {
            return $this->success([
                'id' => $created['id'],
                'slug' => $created['slug'],
                'title' => $input['title'],
                'existing' => true,
            ], 200);
        }

        // Committed: only now is anyone told (H-28).
        $this->webhooks->trigger('item.created', 'informationobject', $created['id'], [
            'slug' => $created['slug'],
            'title' => $input['title'],
            'identifier' => $input['identifier'] ?? null,
        ]);

        return $this->success([
            'id' => $created['id'],
            'slug' => $created['slug'],
            'title' => $input['title'],
        ], 201);
    }

    /**
     * An unknown event type is rejected rather than stored as NULL. A date that
     * silently loses its type is worse than a refused request: the record looks
     * complete and the caller never learns it was dropped. Checked before any
     * write (audit H-10).
     */
    protected function invalidEventType(array $dates): ?JsonResponse
    {
        foreach ($dates as $i => $d) {
            if (\AhgCore\Support\EventRow::resolveType((string) ($d['type'] ?? '')) === null) {
                return $this->error(
                    'Unprocessable Entity',
                    "dates.{$i}.type '".($d['type'] ?? '')."' is not a known event type. Valid types: "
                        .implode(', ', \AhgCore\Support\EventRow::types()).'.',
                    422
                );
            }
        }

        return null;
    }

    /**
     * PUT /api/v2/descriptions/{slug}
     */
    public function update(string $slug, Request $request): JsonResponse
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        if (! $id) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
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
            // #1496 ISAD(G) 3.1.3 Date(s). Both halves are kept deliberately:
            // start/end are normalised and sortable, date_display preserves what
            // the archivist actually wrote ("circa 1890s"). Neither alone is
            // enough. Type resolves through the Event Types vocabulary rather
            // than accepting a free string.
            'dates' => 'sometimes|array',
            'dates.*.type' => 'required_with:dates|string|max:255',
            'dates.*.start_date' => 'nullable|date',
            'dates.*.end_date' => 'nullable|date',
            'dates.*.date_display' => 'nullable|string|max:1024',
        ]);

        // Audit H-10: refuse before the first write. Returning an error from
        // inside DB::transaction() commits whatever ran before it.
        if ($bad = $this->invalidEventType($input['dates'] ?? [])) {
            return $bad;
        }

        // Audit H-02..H-06: scope, tenant, ACL, declared lock, publication.
        if ($deny = \AhgApi\Services\ApiWriteGuard::update($request, (int) $id, $input)) {
            return $deny;
        }

        // #1536: last modified moves only if this request changes the content.
        $fingerprintBefore = \AhgInformationObjectManage\Services\InformationObjectService::contentFingerprint((int) $id);

        // Any failure in here throws, rolls back, and reaches the client as an
        // error; the success response and webhook below run only after commit.
        DB::transaction(function () use ($id, $input, $fingerprintBefore) {
            // Update base table fields
            $baseFields = ['identifier', 'level_of_description_id', 'repository_id'];
            $baseUpdate = array_intersect_key($input, array_flip($baseFields));
            if (! empty($baseUpdate)) {
                DB::table('information_object')->where('id', $id)->update($baseUpdate);
            }

            // Update i18n fields
            $i18nFields = ['title', 'scope_and_content', 'extent_and_medium', 'archival_history',
                'acquisition', 'appraisal', 'accruals', 'arrangement', 'access_conditions',
                'reproduction_conditions', 'physical_characteristics', 'finding_aids',
                'location_of_originals', 'location_of_copies', 'related_units_of_description',
                'rules', 'sources', 'revision_history'];

            // #1496: dates are replaced wholesale when the key is present, and
            // left completely alone when it is absent - so a PUT that does not
            // mention dates cannot silently delete them.
            if (array_key_exists('dates', $input)) {
                \AhgCore\Support\EventRow::replaceFor($id, $input['dates'] ?? [], $this->culture);
            }

            $i18nUpdate = array_intersect_key($input, array_flip($i18nFields));
            if (! empty($i18nUpdate)) {
                DB::table('information_object_i18n')
                    ->where('id', $id)
                    ->where('culture', $this->culture)
                    ->update($i18nUpdate);
            }

            // Update publication status
            if (isset($input['publication_status'])) {
                $statusId = $input['publication_status'] === 'published'
                    ? TermId::PUBLICATION_STATUS_PUBLISHED
                    : TermId::PUBLICATION_STATUS_DRAFT;
                DB::table('status')
                    ->where('object_id', $id)
                    ->where('type_id', TermId::STATUS_TYPE_PUBLICATION)
                    ->update(['status_id' => $statusId]);
            }

            // Update timestamp - only on a real change (#1536)
            \AhgInformationObjectManage\Services\InformationObjectService::touchIfChanged((int) $id, $fingerprintBefore);
        });

        $this->webhooks->trigger('item.updated', 'informationobject', $id, [
            'slug' => $slug,
            'title' => $input['title'] ?? null,
        ]);

        return $this->success(['id' => $id, 'slug' => $slug, 'message' => 'Description updated.']);
    }

    /**
     * DELETE /api/v2/descriptions/{slug}
     */
    public function destroy(string $slug): JsonResponse
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        if (! $id) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        // Check for children
        $io = DB::table('information_object')->where('id', $id)->first();
        if (! $io) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        // Audit H-02/H-05: the delete scope and permission, tenant and the
        // declared-record lock - batch calls this method directly.
        if ($deny = \AhgApi\Services\ApiWriteGuard::delete(request(), (int) $id)) {
            return $deny;
        }

        $hasChildren = DB::table('information_object')
            ->where('parent_id', $id)
            ->exists();

        if ($hasChildren) {
            return $this->error('Conflict', 'Cannot delete description with children. Delete children first.', 409);
        }

        // heratio#1740: a held record is not deleted.
        if ($hold = \AhgCore\Services\LegalHoldGate::holdOn((int) $id)) {
            return $this->error('Locked', (new \AhgCore\Services\RecordUnderLegalHoldException($hold, (int) $id))->getMessage(), 423);
        }

        // Audit H-11: the one canonical delete - a single transaction, note ids
        // read before notes go (so note_i18n is cleared), events, relations,
        // status, slug, i18n, closure and the nested-set gap. A failure anywhere
        // rolls all of it back and throws, so no success or webhook follows.
        \AhgInformationObjectManage\Services\InformationObjectService::delete((int) $id);

        $this->webhooks->trigger('item.deleted', 'informationobject', $id, ['slug' => $slug]);

        return $this->success(['id' => $id, 'slug' => $slug, 'message' => 'Description deleted.']);
    }

    // -- Helper methods --

    protected function buildShowData(object $io): array
    {
        $repo = null;
        if ($io->repository_id) {
            $repo = DB::table('repository')
                ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'repository.id', $this->culture, required: true))
                ->join('slug as rs', 'repository.id', '=', 'rs.object_id')
                ->where('repository.id', $io->repository_id)
                ->select('repository.id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), 'rs.slug')
                ->first();
        }

        $pubStatus = null;
        $statusRow = DB::table('status')->where('object_id', $io->id)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->first();
        if ($statusRow) {
            $pubStatus = $this->termName($statusRow->status_id);
        }

        return [
            'id' => $io->id,
            'slug' => $io->slug,
            'identifier' => $io->identifier,
            'title' => $io->title,
            'level_of_description' => $this->termName($io->level_of_description_id),
            'level_of_description_id' => $io->level_of_description_id,
            'repository' => $repo ? ['id' => $repo->id, 'name' => $repo->name, 'slug' => $repo->slug] : null,
            'publication_status' => $pubStatus,
            'description_status' => $this->termName($io->description_status_id ?? null),
            'description_detail' => $this->termName($io->description_detail_id ?? null),
            'parent_id' => ($io->parent_id ?? 1) != 1 ? $io->parent_id : null,
            'extent_and_medium' => $io->extent_and_medium ?? null,
            'archival_history' => $io->archival_history ?? null,
            'acquisition' => $io->acquisition ?? null,
            'scope_and_content' => $io->scope_and_content ?? null,
            'appraisal' => $io->appraisal ?? null,
            'accruals' => $io->accruals ?? null,
            'arrangement' => $io->arrangement ?? null,
            'access_conditions' => $io->access_conditions ?? null,
            'reproduction_conditions' => $io->reproduction_conditions ?? null,
            'physical_characteristics' => $io->physical_characteristics ?? null,
            'finding_aids' => $io->finding_aids ?? null,
            'location_of_originals' => $io->location_of_originals ?? null,
            'location_of_copies' => $io->location_of_copies ?? null,
            'related_units_of_description' => $io->related_units_of_description ?? null,
            'rules' => $io->rules ?? null,
            'sources' => $io->sources ?? null,
            'revision_history' => $io->revision_history ?? null,
            'created_at' => $io->created_at,
            'updated_at' => $io->updated_at,
        ];
    }

    protected function getEvents(int $objectId): array
    {
        $events = DB::table('event')
            ->tap(fn ($q) => I18nFallback::join($q, 'event_i18n', 'event.id', $this->culture))
            ->where('event.object_id', $objectId)
            ->select('event.id', 'event.type_id', 'event.actor_id', 'event.start_date', 'event.end_date',
                I18nFallback::col('event_i18n', 'date', 'date_display'), I18nFallback::col('event_i18n', 'name', 'event_name'))
            ->get();

        $typeNames = $this->resolveTermNames($events->pluck('type_id'));
        $actorNames = $this->resolveActorNames($events->pluck('actor_id'));

        return $events->map(fn ($e) => [
            'id' => $e->id,
            'type' => $typeNames[$e->type_id] ?? null,
            'type_id' => $e->type_id,
            'actor' => $actorNames[$e->actor_id] ?? null,
            'actor_id' => $e->actor_id,
            'date_display' => $e->date_display,
            'start_date' => $e->start_date,
            'end_date' => $e->end_date,
        ])->values()->toArray();
    }

    protected function getCreators(int $objectId): array
    {
        return DB::table('event')
            ->join('actor', 'event.actor_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'event.actor_id', $this->culture, required: true))
            ->join('slug as cs', 'event.actor_id', '=', 'cs.object_id')
            ->where('event.object_id', $objectId)
            ->where('event.type_id', TermId::EVENT_TYPE_CREATION)
            ->whereNotNull('event.actor_id')
            ->tap(fn ($q) => \AhgCore\Services\AclService::addActorVisibilityCriteria($q, 'actor.id'))
            ->select('event.actor_id as id', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'),
                I18nFallback::col('actor_i18n', 'dates_of_existence', 'dates_of_existence'), I18nFallback::col('actor_i18n', 'history', 'history'), 'cs.slug')
            ->distinct()
            ->get()
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug,
                'dates_of_existence' => $c->dates_of_existence, 'history' => $c->history])
            ->values()->toArray();
    }

    protected function getAccessPoints(int $objectId): array
    {
        $getTerms = fn (int $taxonomyId) => DB::table('object_term_relation')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n', 'object_term_relation.term_id', $this->culture, required: true))
            ->join('term', 'object_term_relation.term_id', '=', 'term.id')
            ->where('object_term_relation.object_id', $objectId)
            ->where('term.taxonomy_id', $taxonomyId)
            ->pluck(I18nFallback::col('term_i18n', 'name', 'name'))->values()->toArray();

        $names = DB::table('relation')
            ->join('actor', 'relation.object_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'relation.object_id', $this->culture, required: true))
            ->where('relation.subject_id', $objectId)
            ->where('relation.type_id', TermId::RELATION_NAME_ACCESS_POINT)
            ->tap(fn ($q) => \AhgCore\Services\AclService::addActorVisibilityCriteria($q, 'actor.id'))
            ->pluck(I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'authorized_form_of_name'))->values()->toArray();

        return [
            'subjects' => $getTerms(35),
            'places' => $getTerms(42),
            'genres' => $getTerms(78),
            'names' => $names,
        ];
    }

    protected function getNotes(int $objectId): array
    {
        $notes = DB::table('note')
            ->tap(fn ($q) => I18nFallback::join($q, 'note_i18n', 'note.id', $this->culture, required: true))
            ->where('note.object_id', $objectId)
            ->select('note.type_id', I18nFallback::col('note_i18n', 'content', 'content'))
            ->get();

        $typeNames = $this->resolveTermNames($notes->pluck('type_id'));

        return $notes->map(fn ($n) => [
            'type' => $typeNames[$n->type_id] ?? null,
            'content' => $n->content,
        ])->values()->toArray();
    }

    /**
     * Digital objects with links to the copies the caller may open (#1561):
     * thumbnail and reference derivatives by their usage rows, the master only
     * with readMaster. Links are plain paths on this site. A record with
     * redaction regions offers no reference or master, which the upload gate
     * would refuse anyway.
     */
    protected function getDigitalObjects(int $objectId, ?object $user = null): array
    {
        $objects = DB::table('digital_object')
            ->where('object_id', $objectId)
            ->whereNull('parent_id')
            ->select('id', 'name', 'path', 'mime_type', 'byte_size', 'checksum', 'usage_id')
            ->get();
        if ($objects->isEmpty()) {
            return [];
        }

        $derivatives = DB::table('digital_object')
            ->whereIn('parent_id', $objects->pluck('id'))
            ->select('parent_id', 'usage_id', 'path', 'name')
            ->get()->groupBy('parent_id');
        $redacted = app(\AhgCore\Services\DisclosureGate::class)->hasRedactions($objectId);
        $resource = (object) ['id' => $objectId];
        $may = fn (string $action) => $user && \AhgCore\Services\AclService::check($resource, $action, $user);
        $link = fn ($row) => $row && $row->path ? rtrim($row->path, '/').'/'.$row->name : null;

        return $objects->map(function ($row) use ($derivatives, $redacted, $may, $link) {
            $byUsage = ($derivatives[$row->id] ?? collect())->keyBy('usage_id');
            $master = ! $redacted && $may('readMaster') ? $link($row) : null;

            return [
                'id' => $row->id,
                'name' => $row->name,
                'mime_type' => $row->mime_type,
                'byte_size' => $master ? $row->byte_size : null,
                'checksum' => $master ? $row->checksum : null,
                'thumbnail_url' => $link($byUsage[TermId::DO_USAGE_THUMBNAIL] ?? null),
                'reference_url' => $redacted ? null : $link($byUsage[TermId::DO_USAGE_REFERENCE] ?? null),
                'master_url' => $master,
            ];
        })->values()->toArray();
    }

    /**
     * Get custom properties for an information object.
     * Ported from AtoM ApiRepository::getProperties().
     */
    protected function getProperties(int $objectId): array
    {
        $props = DB::table('property as p')
            ->tap(fn ($q) => I18nFallback::join($q, 'property_i18n as pi', 'p.id', $this->culture))
            ->where('p.object_id', $objectId)
            ->select('p.name', I18nFallback::col('pi', 'value', 'value'))
            ->get();

        $result = [];
        foreach ($props as $prop) {
            if ($prop->name && $prop->value) {
                $result[$prop->name] = $prop->value;
            }
        }

        return $result;
    }

    /**
     * Get ancestor hierarchy (breadcrumb) for an information object.
     * Ported from AtoM ApiRepository::getHierarchy().
     */
    protected function getHierarchy(int $objectId): array
    {
        $current = DB::table('information_object')
            ->where('id', $objectId)
            ->select('parent_id', 'lft', 'rgt')
            ->first();

        if (! $current || $current->parent_id == 1) {
            return [];
        }

        $ancIds = app(\AhgCore\Services\HierarchyQueryService::class)->ancestorIds('information_object', (int) $objectId, false); // heratio#1541, root-most first

        $ancestors = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('slug', 'io.id', '=', 'slug.object_id')
            ->whereIn('io.id', $ancIds)
            ->where('io.id', '!=', 1)
            ->select('io.id', 'slug.slug', I18nFallback::col('ioi', 'title', 'title'), 'io.lft')
            ->orderByRaw($ancIds ? 'FIELD(io.id, '.implode(',', array_map('intval', $ancIds)).')' : 'io.id')
            ->get();

        $visible = array_flip(app(\AhgCore\Services\DisclosureGate::class)->filterIds($ancestors->pluck('id')->all()));

        return $ancestors->filter(fn ($row) => isset($visible[(int) $row->id]))->map(fn ($row) => [
            'id' => $row->id,
            'slug' => $row->slug,
            'title' => $row->title,
        ])->values()->toArray();
    }

    /**
     * Get direct children count for an information object.
     * Ported from AtoM ApiRepository::getChildrenCount().
     */
    protected function getChildrenCount(int $objectId): int
    {
        $gate = app(\AhgCore\Services\DisclosureGate::class);
        $query = DB::table('information_object')->where('parent_id', $objectId);
        $gate->wherePublished($query);

        return $gate->excludeRestricted($query, 'information_object.id')->count();
    }

    /**
     * PSIS "dates": one entry per event, as written and normalised.
     */
    protected function getDates(array $events): array
    {
        return array_map(fn ($e) => [
            'event_type' => $e['type'],
            'date_display' => $e['date_display'],
            'start_date' => $e['start_date'],
            'end_date' => $e['end_date'],
            'actor' => $e['actor'],
        ], $events);
    }

    /**
     * People and organisations linked to the record (creators and other event
     * actors, then name access points), visible authority records only.
     */
    protected function getNames(int $objectId): array
    {
        $visible = fn ($q) => \AhgCore\Services\AclService::addActorVisibilityCriteria($q, 'actor.id');
        $events = DB::table('event')
            ->join('actor', 'event.actor_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $this->culture, required: true))
            ->leftJoin('slug', 'actor.id', '=', 'slug.object_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 'event.type_id', $this->culture))
            ->where('event.object_id', $objectId)
            ->tap($visible)
            ->select('actor.id', 'slug.slug', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), I18nFallback::col('ti', 'name', 'relation_type'))
            ->get();
        $points = DB::table('relation')
            ->join('actor', 'relation.object_id', '=', 'actor.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'actor_i18n', 'actor.id', $this->culture, required: true))
            ->leftJoin('slug', 'actor.id', '=', 'slug.object_id')
            ->where('relation.subject_id', $objectId)
            ->where('relation.type_id', TermId::RELATION_NAME_ACCESS_POINT)
            ->tap($visible)
            ->select('actor.id', 'slug.slug', I18nFallback::col('actor_i18n', 'authorized_form_of_name', 'name'), DB::raw("'Subject' as relation_type"))
            ->get();

        return $events->concat($points)->unique(fn ($r) => $r->id.'|'.$r->relation_type)->map(fn ($r) => [
            'id' => $r->id, 'slug' => $r->slug, 'name' => $r->name, 'relation_type' => $r->relation_type,
        ])->values()->toArray();
    }

    /** Access points from one taxonomy, as {id, name}. */
    protected function getTerms(int $objectId, int $taxonomyId): array
    {
        return DB::table('object_term_relation as otr')
            ->join('term as t', 'otr.term_id', '=', 't.id')
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as ti', 't.id', $this->culture, required: true))
            ->where('otr.object_id', $objectId)
            ->where('t.taxonomy_id', $taxonomyId)
            ->select('t.id', I18nFallback::col('ti', 'name', 'name'))
            ->get()->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values()->toArray();
    }

    /**
     * The provenance chain (#1561), as PSIS gives it: null when none is
     * recorded or it is not public; sale details for staff only.
     */
    protected function getProvenance(int $objectId, bool $staff): ?array
    {
        $rec = DB::table('provenance_overview')->where('information_object_id', $objectId)->first();
        $entries = DB::table('provenance_entry')->where('information_object_id', $objectId)->orderBy('sequence')->get();
        if ((! $rec && $entries->isEmpty()) || ($rec && ! $rec->is_public && ! $staff) || (! $rec && ! $staff)) {
            return null;
        }
        $when = fn ($q, $d) => trim(($q ? $q.' ' : '').$d) ?: null;

        return [
            'summary' => $rec->provenance_summary ?? null,
            'current_status' => $rec->current_status ?? null,
            'acquisition_type' => $rec->acquisition_type ?? null,
            'certainty' => $rec->certainty_level ?? null,
            'has_gaps' => (bool) ($rec->has_gaps ?? false),
            'is_complete' => (bool) ($rec->is_complete ?? false),
            'entries' => $entries->map(fn ($e) => [
                'sequence' => (int) $e->sequence,
                'owner' => $e->owner_name, 'owner_type' => $e->owner_type, 'location' => $e->owner_location,
                'from' => $when($e->start_date_qualifier, $e->start_date), 'to' => $when($e->end_date_qualifier, $e->end_date),
                'transfer' => $e->transfer_type, 'transfer_details' => $e->transfer_details,
                'certainty' => $e->certainty, 'sources' => $e->sources,
                'is_gap' => (bool) $e->is_gap, 'gap_explanation' => $e->gap_explanation,
            ] + ($staff ? ['sale_price' => $e->sale_price, 'sale_currency' => $e->sale_currency,
                'auction_house' => $e->auction_house, 'auction_lot' => $e->auction_lot] : []))->values()->toArray(),
            'events' => [],
        ];
    }

    protected function resolveTermNames($ids): array
    {
        $ids = $ids->filter()->unique()->values()->toArray();
        if (empty($ids)) {
            return [];
        }

        return DB::table('term_i18n')->whereIn('id', $ids)->where('culture', $this->culture)->pluck('name', 'id')->toArray();
    }

    protected function resolveRepoNames($ids): array
    {
        $ids = $ids->filter()->unique()->values()->toArray();
        if (empty($ids)) {
            return [];
        }

        return DB::table('actor_i18n')->whereIn('id', $ids)->where('culture', $this->culture)->pluck('authorized_form_of_name', 'id')->toArray();
    }

    protected function resolveActorNames($ids): array
    {
        $ids = $ids->filter()->unique()->values()->toArray();
        if (empty($ids)) {
            return [];
        }

        return DB::table('actor_i18n')->whereIn('id', $ids)->where('culture', $this->culture)->pluck('authorized_form_of_name', 'id')->toArray();
    }
}
