<?php

namespace AhgApi\Controllers\V2;

use AhgApi\Services\WebhookService;
use AhgCore\Constants\TermId;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use AhgCore\Support\I18nFallback;

class PublishController extends BaseApiController
{
    public function __construct(protected WebhookService $webhooks)
    {
        parent::__construct();
    }

    /**
     * GET /api/v2/publish/readiness/{slug}
     */
    public function readiness(string $slug): JsonResponse
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        if (! $id) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        $io = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->where('io.id', $id)
            ->select('io.id', 'io.identifier', 'io.level_of_description_id', 'io.repository_id',
                I18nFallback::col('ioi', 'title', 'title'), I18nFallback::col('ioi', 'scope_and_content', 'scope_and_content'))
            ->first();

        $blockers = [];

        if (empty($io->title)) {
            $blockers[] = ['field' => 'title', 'message' => 'Title is required.'];
        }
        if (empty($io->level_of_description_id)) {
            $blockers[] = ['field' => 'level_of_description_id', 'message' => 'Level of description is required.'];
        }
        if (empty($io->identifier)) {
            $blockers[] = ['field' => 'identifier', 'message' => 'Identifier (reference code) is recommended.'];
        }

        // Check current status
        $status = DB::table('status')->where('object_id', $id)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->first();
        $isPublished = $status && $status->status_id == TermId::PUBLICATION_STATUS_PUBLISHED;

        return $this->success([
            'slug' => $slug,
            'is_published' => $isPublished,
            'ready' => empty($blockers),
            'blockers' => $blockers,
        ]);
    }

    /**
     * POST /api/v2/publish/execute/{slug}
     *
     * Audit H-24: an adapter over PublishDescription, which owns the
     * authorisation (publish:write, permission, tenant, declared lock,
     * workflow), the administrator-only force with a logged reason, the
     * readiness check, the transaction, audit and the after-commit webhook.
     */
    public function execute(string $slug, Request $request): JsonResponse
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        if (! $id) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        try {
            \AhgInformationObjectManage\Services\Description\PublishDescription::handle(
                \AhgCore\Domain\Description\Caller::fromRequest($request),
                (int) $id,
                true,
                $request->boolean('force', false),
                (string) $request->input('reason', '')
            );
        } catch (\AhgCore\Domain\Description\DescriptionRefused $r) {
            if ($r->authorization) {
                return response()->json($r->body(), $r->status);
            }

            return $r->reason === 'not_found'
                ? $this->error('Not Found', "Description '{$slug}' not found.", 404)
                : $this->error($r->error, $r->getMessage(), $r->status);
        }

        return $this->success([
            'published' => true,
            'object_id' => $id,
            'slug' => $slug,
        ]);
    }
}
