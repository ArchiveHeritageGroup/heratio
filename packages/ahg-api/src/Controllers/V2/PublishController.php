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
     */
    public function execute(string $slug, Request $request): JsonResponse
    {
        $id = \AhgCore\Models\Slug::idFor($slug);
        if (! $id) {
            return $this->error('Not Found', "Description '{$slug}' not found.", 404);
        }

        $force = $request->boolean('force', false);

        // Audit H-04: publish:write, the publish permission on this record, its
        // tenant and the declared lock. Forcing past readiness and workflow is
        // for administrators only, with a reason that is logged.
        if ($deny = \AhgApi\Services\ApiWriteGuard::publish($request, (int) $id, $force)) {
            return $deny;
        }
        if ($force) {
            $userId = (int) $this->apiUserId($request);
            if (! \AhgCore\Services\AclService::isAdministrator((object) ['id' => $userId])) {
                return $this->error('Forbidden', 'Only an administrator may force publication.', 403);
            }
            $reason = trim((string) $request->input('reason', ''));
            if (mb_strlen($reason) < 5) {
                return $this->error('Unprocessable Entity', 'A forced publication needs a reason (at least 5 characters).', 422);
            }
            \Illuminate\Support\Facades\Log::warning('api.publish.forced', ['object_id' => (int) $id, 'user_id' => $userId, 'api_key_id' => $this->apiKeyId($request), 'reason' => $reason]);
            try {
                if (class_exists(\AhgAuditTrail\Services\AuditService::class)) {
                    app(\AhgAuditTrail\Services\AuditService::class)->log('publish', (int) $id, $userId, [
                        'object_type' => 'information_object',
                        'details' => ['forced' => true, 'reason' => $reason, 'api_key_id' => $this->apiKeyId($request)],
                    ]);
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Check readiness (unless forced)
        if (! $force) {
            $io = DB::table('information_object as io')
                ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
                ->where('io.id', $id)
                ->select(I18nFallback::col('ioi', 'title', 'title'), 'io.level_of_description_id')
                ->first();

            if (empty($io->title) || empty($io->level_of_description_id)) {
                return $this->error('Precondition Failed', 'Description not ready for publication. An administrator may force it with force=true and a reason.', 412);
            }
        }
        // Workflow approval (required, not completed, or unreadable) is
        // checked in ApiWriteGuard::publish above and blocks publication.

        // Set publication status to published
        DB::table('status')
            ->where('object_id', $id)
            ->where('type_id', TermId::STATUS_TYPE_PUBLICATION)
            ->update(['status_id' => TermId::PUBLICATION_STATUS_PUBLISHED]);

        DB::table('object')->where('id', $id)->update(['updated_at' => now()]);

        $this->webhooks->trigger('item.published', 'informationobject', $id, ['slug' => $slug]);

        return $this->success([
            'published' => true,
            'object_id' => $id,
            'slug' => $slug,
        ]);
    }
}
