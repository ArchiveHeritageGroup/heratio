<?php

/**
 * DepthMapService - queue, make, store and review depth maps (heratio#1857).
 *
 * A depth map is a derivative of a master image, written next to the image's
 * reference copy and thumbnail (uploads_path/r/<record id>/depth_<name>.png,
 * the folder DigitalObjectService writes derivatives to). It is never a
 * digital_object row, so IIIF, downloads and every other surface keep
 * serving the original; the map is served only through the depth route,
 * which applies the image's own access rules.
 *
 * Generation is batch work: images are queued, and the queue is worked by
 * ahg:depth-generate (scheduled, 06:00-18:00 SAST only) or, for one image on
 * demand, by GenerateDepthMapJob. Each map made by AI is logged with the
 * model, version and licence, an ahg_ai_inference row and a signed receipt.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Services;

use AhgDepth\Contracts\DepthEngine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DepthMapService
{
    public const TABLE = 'ahg_depth_map';

    public function __construct(private DepthEligibility $eligibility, private DepthEngine $engine) {}

    public function row(int $doId): ?object
    {
        return DB::table(self::TABLE)->where('digital_object_id', $doId)->first();
    }

    public function find(int $id): ?object
    {
        return DB::table(self::TABLE)->where('id', $id)->first();
    }

    /**
     * Queue one master image for a depth map through AI.
     *
     * @return array{queued:bool, reason:?string, id:int}
     */
    public function queue(object $do, ?int $userId, ?string $batchRef = null): array
    {
        $row = $this->row((int) $do->id);
        if ($row && (string) $row->status === 'processing') {
            return ['queued' => false, 'reason' => __('A depth map is being made for this image.'), 'id' => (int) $row->id];
        }
        $reason = $this->eligibility->sendRefusal($do, $row);
        if ($reason !== null) {
            // Keep a depth map the archivist already has; otherwise record why it was skipped.
            if (! $row || (string) $row->status !== 'ready') {
                $id = $this->upsert($do, ['status' => 'skipped', 'error' => mb_substr($reason, 0, 1000), 'batch_ref' => $batchRef, 'requested_by' => $userId]);

                return ['queued' => false, 'reason' => $reason, 'id' => $id];
            }

            return ['queued' => false, 'reason' => $reason, 'id' => (int) $row->id];
        }
        $id = $this->upsert($do, ['status' => 'queued', 'error' => null, 'batch_ref' => $batchRef, 'requested_by' => $userId]);

        return ['queued' => true, 'reason' => null, 'id' => $id];
    }

    /**
     * Queue the master images of these records.
     *
     * @param  int[]  $ioIds
     * @return array{queued:int, skipped:int, no_image:int, batch:string}
     */
    public function queueRecords(array $ioIds, ?int $userId, ?string $batchRef = null): array
    {
        $batchRef ??= 'b-'.now()->format('YmdHis').'-'.Str::lower(Str::random(4));
        $counts = ['queued' => 0, 'skipped' => 0, 'no_image' => 0, 'batch' => $batchRef];
        foreach (array_values(array_unique(array_map('intval', $ioIds))) as $ioId) {
            $do = $ioId > 1 ? $this->eligibility->masterForRecord($ioId) : null;
            if (! $do) {
                $counts['no_image']++;

                continue;
            }
            $r = $this->queue($do, $userId, $batchRef);
            $counts[$r['queued'] ? 'queued' : 'skipped']++;
        }

        return $counts;
    }

    /**
     * Queue every image in a collection (the record and all records below it).
     *
     * @return array{queued:int, skipped:int, no_image:int, batch:string}
     */
    public function queueCollection(int $rootIoId, ?int $userId): array
    {
        $root = DB::table('information_object')->where('id', $rootIoId)->first(['id', 'lft', 'rgt']);
        if (! $root) {
            return ['queued' => 0, 'skipped' => 0, 'no_image' => 0, 'batch' => ''];
        }
        $ids = [(int) $root->id];
        if ($root->lft !== null && $root->rgt !== null) {
            $ids = DB::table('information_object as io')
                ->join('digital_object as d', 'd.object_id', '=', 'io.id')
                ->whereBetween('io.lft', [$root->lft, $root->rgt])
                ->whereNull('d.parent_id')->where('d.mime_type', 'like', 'image/%')
                ->distinct()->pluck('io.id')->map(fn ($v) => (int) $v)->all();
        }

        return $this->queueRecords($ids, $userId);
    }

    /**
     * Work the queue: up to $limit queued images, oldest first. Stops at the
     * first "service unavailable" answer so the rest stay queued.
     *
     * @return array{ready:int, failed:int, skipped:int, unavailable:bool, night:bool}
     */
    public function processQueue(int $limit, ?string $batchRef = null): array
    {
        $counts = ['ready' => 0, 'failed' => 0, 'skipped' => 0, 'unavailable' => false, 'night' => false];
        if (! DepthSettings::gpuHours()) {
            $counts['night'] = true;

            return $counts;
        }
        if (! DepthSettings::aiEnabled()) {
            return $counts;
        }
        $q = DB::table(self::TABLE)->where('status', 'queued')->orderBy('id')->limit(max(1, $limit));
        if ($batchRef) {
            $q->where('batch_ref', $batchRef);
        }
        foreach ($q->pluck('id') as $id) {
            $outcome = $this->generate((int) $id);
            if ($outcome === 'unavailable') {
                $counts['unavailable'] = true;
                break;
            }
            if (isset($counts[$outcome]) && is_int($counts[$outcome])) {
                $counts[$outcome]++;
            }
        }

        return $counts;
    }

    /** Make the depth map for one queued row: ready | failed | skipped | unavailable | night | none. */
    public function generate(int $rowId): string
    {
        $row = $this->find($rowId);
        if (! $row || ! in_array((string) $row->status, ['queued', 'failed'], true)) {
            return 'none';
        }
        if (! DepthSettings::gpuHours()) {
            return 'night';
        }
        $do = $this->eligibility->master((int) $row->digital_object_id);
        if (! $do) {
            $this->update($rowId, ['status' => 'skipped', 'error' => __('The master image is gone.')]);

            return 'skipped';
        }
        if (($why = $this->eligibility->sendRefusal($do, $row)) !== null) {
            $this->update($rowId, ['status' => 'skipped', 'error' => mb_substr($why, 0, 1000)]);

            return 'skipped';
        }
        [$bytes, $name] = $this->sourceImage($do);
        if ($bytes === null) {
            $this->update($rowId, ['status' => 'failed', 'error' => __('No readable JPEG, PNG or WebP copy of the image.'), 'attempts' => (int) $row->attempts + 1]);

            return 'failed';
        }

        $this->update($rowId, ['status' => 'processing']);
        $res = $this->engine->estimate($bytes, $name);
        if (! $res['ok']) {
            if ($res['unavailable']) {
                $this->update($rowId, ['status' => 'queued', 'error' => mb_substr((string) $res['error'], 0, 1000)]);

                return 'unavailable';
            }
            $this->update($rowId, ['status' => 'failed', 'error' => mb_substr((string) $res['error'], 0, 1000), 'attempts' => (int) $row->attempts + 1]);

            return 'failed';
        }
        if (! DepthSettings::licenceAllowed($res['licence'])) {
            $this->update($rowId, ['status' => 'failed', 'attempts' => (int) $row->attempts + 1,
                'error' => __('The model ":model" reported the licence ":licence", which is not on the allowed list for commercial use. The map was not stored.', ['model' => (string) $res['model'], 'licence' => (string) ($res['licence'] ?: 'none')])]);

            return 'failed';
        }

        $file = $this->storeFile($do, (string) $res['png']);
        if ($file === null) {
            $this->update($rowId, ['status' => 'failed', 'error' => __('The depth map could not be written next to the image.'), 'attempts' => (int) $row->attempts + 1]);

            return 'failed';
        }
        $receipt = $this->logInference($do, $bytes, (string) $res['png'], $res, $row->requested_by ? (int) $row->requested_by : null);
        $this->update($rowId, $file + [
            'status' => 'ready', 'source' => 'gateway', 'error' => null,
            'review_status' => DepthSettings::requireReview() ? 'pending' : 'accepted',
            'reviewed_by' => null, 'reviewed_at' => null,
            'model' => $res['model'], 'model_version' => $res['version'], 'model_licence' => strtolower((string) $res['licence']),
            'receipt_seq' => $receipt, 'output_hash' => hash('sha256', (string) $res['png']),
            'generated_at' => now(), 'attempts' => (int) $row->attempts + 1,
        ]);

        return 'ready';
    }

    /**
     * A depth map uploaded by staff. Re-encoded as PNG, so only a real image is
     * stored. Accepted at once: a person chose it.
     */
    public function uploadManual(object $do, UploadedFile $file, ?int $userId): ?int
    {
        $png = $this->toPng((string) file_get_contents($file->getRealPath()));
        if ($png === null) {
            return null;
        }
        $stored = $this->storeFile($do, $png);
        if ($stored === null) {
            return null;
        }

        return $this->upsert($do, $stored + [
            'status' => 'ready', 'source' => 'manual', 'review_status' => 'accepted', 'error' => null,
            'model' => null, 'model_version' => null, 'model_licence' => null, 'receipt_seq' => null,
            'output_hash' => hash('sha256', $png), 'generated_at' => now(),
            'requested_by' => $userId, 'reviewed_by' => $userId, 'reviewed_at' => now(),
        ]);
    }

    /** An empty row for an image, so an archivist can include it before any map exists. */
    public function blank(object $do, ?int $userId): object
    {
        $id = $this->upsert($do, ['status' => 'skipped', 'error' => null, 'requested_by' => $userId]);

        return $this->find($id);
    }

    /** accept | disable | reset | include | exclude */
    public function review(object $row, string $action, ?int $userId): void
    {
        $data = match ($action) {
            'accept' => ['review_status' => 'accepted', 'reviewed_by' => $userId, 'reviewed_at' => now()],
            'disable' => ['review_status' => 'disabled', 'reviewed_by' => $userId, 'reviewed_at' => now()],
            'reset' => ['review_status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null],
            'include' => ['include_override' => 1],
            'exclude' => ['include_override' => 0],
            default => [],
        };
        if ($data !== []) {
            $this->update((int) $row->id, $data);
        }
    }

    /** Remove the depth map file and its record. */
    public function delete(object $row): void
    {
        $path = $this->absolutePath($row);
        if ($path !== null && is_file($path)) {
            @unlink($path);
        }
        DB::table(self::TABLE)->where('id', $row->id)->delete();
    }

    /** Absolute path of a stored depth map, only ever inside the uploads path. */
    public function absolutePath(object $row): ?string
    {
        $rel = ltrim((string) ($row->rel_path ?? ''), '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }

        return rtrim((string) config('heratio.uploads_path'), '/').'/'.$rel;
    }

    /**
     * What the record page needs: the image and depth map URLs when the
     * current user may see the Depth view, and the staff status line.
     *
     * @return array{viewable:bool, image:?string, depth:?string, title:string, row:?object, staff:bool, admin_url:?string}|null
     */
    public function panel(int $ioId, bool $preview = false): ?array
    {
        if (! DepthSettings::enabled() && ! $preview) {
            return null;
        }
        $do = $this->eligibility->masterForRecord($ioId);
        if (! $do) {
            return null;
        }
        $row = $this->row((int) $do->id);
        $staff = \AhgCore\Services\MediaProtection::isStaff();
        $viewable = $row && $this->eligibility->maySee($row, $do, $preview);
        if (! $viewable && ! $staff) {
            return null;
        }
        $objs = \AhgCore\Services\DigitalObjectService::getForObject($ioId);
        $image = $objs['reference'] ? \AhgCore\Services\DigitalObjectService::getUrl($objs['reference']) : \AhgCore\Services\DigitalObjectService::getUrl($do);
        $title = (string) DB::table('information_object_i18n')->where('id', $ioId)->orderByRaw("culture = 'en' DESC")->value('title');

        return [
            'viewable' => $viewable,
            'image' => $image,
            'depth' => $viewable ? route('depth.map', ['id' => $do->id] + ($preview ? ['preview' => 1] : [])) : null,
            'title' => $title,
            'row' => $row,
            'staff' => $staff,
            'admin_url' => $staff ? route('depth.admin.show', ['id' => $do->id]) : null,
            'strength' => DepthSettings::strength(),
        ];
    }

    /** Rows for the review page with the record title and slug. */
    public function listing(array $filters, int $perPage = 50)
    {
        $q = DB::table(self::TABLE.' as m')
            ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'm.object_id')->where('i.culture', '=', 'en'))
            ->leftJoin('slug as s', 's.object_id', '=', 'm.object_id')
            ->select('m.*', 'i.title', 's.slug');
        foreach (['status', 'review_status', 'source', 'batch_ref'] as $f) {
            if (! empty($filters[$f])) {
                $q->where('m.'.$f, $filters[$f]);
            }
        }

        return $q->orderByDesc('m.updated_at')->orderByDesc('m.id')->paginate($perPage)->withQueryString();
    }

    /** @return array<string,int> status => count */
    public function counts(): array
    {
        return DB::table(self::TABLE)->select('status', DB::raw('COUNT(*) as n'))->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all();
    }

    /** Write PNG bytes next to the image's derivatives; null on failure. */
    public function storeFile(object $do, string $png): ?array
    {
        $info = @getimagesizefromstring($png);
        if (! is_array($info)) {
            return null;
        }
        $safe = pathinfo((string) $do->name, PATHINFO_FILENAME);
        $safe = str_starts_with($safe, 'master_') ? substr($safe, 7) : $safe;
        $safe = preg_replace('/[^A-Za-z0-9._-]+/', '_', $safe) ?: 'image';
        $uploads = rtrim((string) config('heratio.uploads_path'), '/');
        // Next to the image's own derivatives when its folder is inside the
        // uploads path; else the r/<record id>/ folder new uploads use.
        $master = \AhgCore\Services\DigitalObjectService::resolveDiskPath($do);
        $folder = $master && str_starts_with($master, $uploads.'/') ? substr(dirname($master), strlen($uploads) + 1) : 'r/'.(int) $do->object_id;
        $rel = $folder.'/depth_'.mb_substr($safe, 0, 150).'.png';
        $abs = $uploads.'/'.$rel;
        $dir = dirname($abs);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return null;
        }
        if (@file_put_contents($abs, $png) === false) {
            return null;
        }

        return ['rel_path' => $rel, 'width' => (int) $info[0], 'height' => (int) $info[1], 'byte_size' => strlen($png), 'checksum' => hash('sha256', $png)];
    }

    /** Re-encode any image GD reads as a PNG; PNG bytes pass through when GD is missing. */
    public function toPng(string $bytes): ?string
    {
        $info = @getimagesizefromstring($bytes);
        if (! is_array($info)) {
            return null;
        }
        if (! function_exists('imagecreatefromstring')) {
            return ($info[2] ?? 0) === IMAGETYPE_PNG ? $bytes : null;
        }
        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }
        ob_start();
        imagepng($img, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        return $png !== '' ? $png : null;
    }

    /** The image sent for depth: the JPEG reference copy when there is one, else a JPEG, PNG or WebP master. @return array{0:?string,1:string} */
    private function sourceImage(object $do): array
    {
        $ref = DB::table('digital_object')->where('parent_id', $do->id)->where('usage_id', \AhgCore\Services\DigitalObjectService::USAGE_REFERENCE)
            ->where('mime_type', 'like', 'image/%')->first();
        foreach (array_filter([$ref, $do]) as $candidate) {
            if (! in_array(strtolower((string) $candidate->mime_type), ['image/jpeg', 'image/png', 'image/webp'], true)) {
                continue;
            }
            $path = \AhgCore\Services\DigitalObjectService::resolveDiskPath($candidate);
            if ($path && is_readable($path) && filesize($path) <= 25 * 1024 * 1024) {
                return [(string) file_get_contents($path), (string) $candidate->name];
            }
        }

        return [null, (string) $do->name];
    }

    /** Log the inference: an ahg_ai_inference row for the record's AI history and a signed receipt. Returns the receipt seq. */
    private function logInference(object $do, string $input, string $png, array $res, ?int $userId): ?int
    {
        $model = (string) $res['model'];
        $version = (string) $res['version'];
        if (class_exists(\AhgProvenanceAi\Services\InferenceService::class)) {
            try {
                app(\AhgProvenanceAi\Services\InferenceService::class)->record(new \AhgProvenanceAi\DTO\InferenceRecord(
                    serviceName: 'DEPTH', modelName: $model, modelVersion: $version,
                    inputHash: hash('sha256', $input), outputHash: hash('sha256', $png),
                    targetEntityType: 'information_object', targetEntityId: (int) $do->object_id,
                    targetField: 'depth_map:'.(int) $do->id, confidence: null, endpoint: $this->engine->name(),
                    inputExcerpt: 'image '.(string) $do->name, outputExcerpt: 'depth map (licence '.(string) $res['licence'].')',
                    elapsedMs: (int) $res['ms'], userId: $userId,
                ));
            } catch (\Throwable $e) {
                Log::warning('[depth] provenance row not written: '.$e->getMessage());
            }
        }
        if (! class_exists(\AhgAiCompliance\Services\InferenceLogger::class)) {
            return null;
        }
        try {
            $receipt = app(\AhgAiCompliance\Services\InferenceLogger::class)
                ->log(DepthEligibility::SERVICE, $model, $version, $input, $png, ['latency_ms' => (int) $res['ms']]);

            return $receipt?->seq;
        } catch (\Throwable) {
            return null;
        }
    }

    private function upsert(object $do, array $data): int
    {
        $row = $this->row((int) $do->id);
        if ($row) {
            $this->update((int) $row->id, $data);

            return (int) $row->id;
        }

        return (int) DB::table(self::TABLE)->insertGetId($data + [
            'digital_object_id' => (int) $do->id, 'object_id' => (int) $do->object_id,
            'review_status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function update(int $id, array $data): void
    {
        DB::table(self::TABLE)->where('id', $id)->update($data + ['updated_at' => now()]);
    }
}
