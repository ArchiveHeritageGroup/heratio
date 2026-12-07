<?php

/**
 * ConditionTrainingService - Service for Heratio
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

namespace AhgAiServices\Services;

use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Support\DropdownOptions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Training data for the AI condition (damage detection) model.
 *
 * Two local jobs, both honest about what Heratio can do today:
 *
 *  - Consent records: for an API client whose assessments might become
 *    training data, who agreed, in what role, on what date, to what scope,
 *    with the signed document kept in private storage. A consent counts only
 *    once staff approve it and stops counting when it is revoked.
 *  - Dataset packages: a ZIP of confirmed assessments that pass every
 *    training-eligibility rule, for download and training elsewhere.
 *
 * Training-eligibility rules (all must hold, fail-closed):
 *  1. The assessment is confirmed by a reviewer.
 *  2. Not a ConAss assessment, and its image is not a ConAss photo
 *     (spectrum_condition_photo.source_type = 'conass'). ConAss photos are
 *     never training data.
 *  3. The record is not restricted (ICIP/TK protocol, ODRL, embargo or
 *     security classification - DisclosureGate::restrictedIds()).
 *  4. A client's assessment needs the client's training switch on and an
 *     approved, unrevoked consent. Assessments made by this institution's own
 *     staff (no API client) are the institution's own data.
 *  5. Images go in only when the consent scope covers images and the file
 *     sits inside the uploads or storage folders.
 *
 * Starting a training run is NOT here: the AI gateway has no training
 * endpoint for the condition model (only the LLM fine-tune passthrough,
 * LlmFinetuneService, which trains a text model). See trainerAvailable().
 */
class ConditionTrainingService
{
    public const SCOPE_IMAGES = 'images_and_annotations';

    public const SCOPE_ANNOTATIONS = 'annotations_only';

    /** Consent scopes from the Dropdown Manager (ai_training_consent_scope). */
    public static function consentScopes(): array
    {
        return DropdownOptions::resolve('ai_training_consent_scope', [
            self::SCOPE_IMAGES => 'Images and damage annotations',
            self::SCOPE_ANNOTATIONS => 'Damage annotations only (no images)',
        ]);
    }

    /**
     * Whether a training run can be started from Heratio. False until the AI
     * gateway offers a condition-model training route.
     * ponytail: hard false today; when the gateway adds the route, probe it
     * here (through AiGateway::base(), never a node) and re-show Start Training.
     */
    public static function trainerAvailable(): bool
    {
        return false;
    }

    /** Folder for consent documents and dataset ZIPs (private, never web-served). */
    public function storageRoot(): string
    {
        return rtrim((string) config('heratio.ai_training_path', storage_path('app/ai-condition-training')), '/');
    }

    // ------------------------------------------------------------ consent

    /** The current (unrevoked) consent per client, keyed by client id. */
    public function activeConsentsByClient(): array
    {
        if (! Schema::hasTable('ahg_ai_condition_training_consent')) {
            return [];
        }

        return DB::table('ahg_ai_condition_training_consent')
            ->whereNull('revoked_at')
            ->orderBy('id')
            ->get()
            ->keyBy('client_id')
            ->all();
    }

    /**
     * Record a client's consent. Any earlier unrevoked consent for the client
     * is revoked as superseded, so there is only ever one current record.
     */
    public function recordConsent(int $clientId, array $data, ?UploadedFile $document, ?int $userId): int
    {
        $path = null;
        $name = null;
        if ($document) {
            $dir = $this->storageRoot() . '/consent/' . $clientId;
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $ext = strtolower($document->getClientOriginalExtension() ?: $document->extension() ?: 'bin');
            $stored = date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.' . preg_replace('/[^a-z0-9]/', '', $ext);
            $document->move($dir, $stored);
            $path = $dir . '/' . $stored;
            $name = mb_substr($document->getClientOriginalName(), 0, 255);
        }

        return DB::transaction(function () use ($clientId, $data, $path, $name, $userId) {
            DB::table('ahg_ai_condition_training_consent')
                ->where('client_id', $clientId)->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'revoked_by' => $userId, 'revoke_reason' => 'Superseded by a newer consent record', 'updated_at' => now()]);

            return (int) DB::table('ahg_ai_condition_training_consent')->insertGetId([
                'client_id' => $clientId,
                'scope' => $data['scope'],
                'agreed_by_name' => $data['agreed_by_name'],
                'agreed_by_role' => $data['agreed_by_role'] ?? null,
                'agreed_at' => $data['agreed_at'],
                'document_path' => $path,
                'document_name' => $name,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $userId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    /** Approve the client's current consent. Returns false when there is none. */
    public function approveConsent(int $clientId, ?int $userId): bool
    {
        return DB::table('ahg_ai_condition_training_consent')
            ->where('client_id', $clientId)->whereNull('revoked_at')->whereNull('approved_at')
            ->update(['approved_at' => now(), 'approved_by' => $userId, 'updated_at' => now()]) > 0;
    }

    /** Revoke the client's current consent (kept on record, no longer counts). */
    public function revokeConsent(int $clientId, ?int $userId, ?string $reason): bool
    {
        return DB::table('ahg_ai_condition_training_consent')
            ->where('client_id', $clientId)->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoked_by' => $userId, 'revoke_reason' => $reason, 'updated_at' => now()]) > 0;
    }

    // ------------------------------------------------------- eligibility

    /**
     * Apply the training-eligibility rules. Returns the eligible assessments
     * (each with damages, image path or null, and its consent) and counts of
     * what was left out and why.
     *
     * @return array{items: Collection, excluded: array<string,int>}
     */
    public function eligibility(?int $clientId = null): array
    {
        $excluded = ['conass' => 0, 'restricted' => 0, 'no_consent' => 0, 'no_damage_data' => 0];
        if (! Schema::hasTable('ahg_ai_condition_assessment')) {
            return ['items' => collect(), 'excluded' => $excluded];
        }

        $q = DB::table('ahg_ai_condition_assessment')->where('is_confirmed', 1);
        if ($clientId !== null) {
            $q->where('api_client_id', $clientId);
        }
        $rows = $q->orderBy('id')->get();

        $restricted = array_flip(app(DisclosureGate::class)->restrictedIds());
        // Audit H-27: another tenant's records, checked for these rows only.
        foreach (\AhgCore\Support\TenantScope::outsideAmong($rows->pluck('information_object_id')->filter()->all()) as $id) {
            $restricted[$id] = true;
        }
        [$conassPaths, $conassNames] = $this->conassPhotoIndex();
        $consents = $this->activeConsentsByClient();
        $clients = Schema::hasTable('ahg_ai_condition_client')
            ? DB::table('ahg_ai_condition_client')->get(['id', 'name', 'is_active', 'can_contribute_training'])->keyBy('id')
            : collect();

        $items = collect();
        foreach ($rows as $a) {
            if (strtolower((string) $a->source) === 'conass') {
                $excluded['conass']++;

                continue;
            }
            if ($a->information_object_id && isset($restricted[(int) $a->information_object_id])) {
                $excluded['restricted']++;

                continue;
            }

            $consent = null;
            if ($a->api_client_id) {
                $client = $clients[(int) $a->api_client_id] ?? null;
                $consent = $consents[(int) $a->api_client_id] ?? null;
                if (! $client || ! $client->can_contribute_training || ! $consent || ! $consent->approved_at) {
                    $excluded['no_consent']++;

                    continue;
                }
            }

            $image = $this->imagePathFor($a);
            if ($image !== null && $this->isConassPhoto($image, $conassPaths, $conassNames)) {
                $excluded['conass']++;

                continue;
            }
            if ($consent && $consent->scope !== self::SCOPE_IMAGES) {
                $image = null;
            }

            $a->damages = DB::table('ahg_ai_condition_damage')->where('assessment_id', $a->id)
                ->get(['damage_type', 'severity', 'confidence', 'bbox_x', 'bbox_y', 'bbox_w', 'bbox_h', 'area_percent', 'location_zone']);
            if ($a->damages->isEmpty() && $a->condition_grade === null) {
                $excluded['no_damage_data']++;

                continue;
            }
            $a->training_image = $image;
            $a->consent = $consent;
            $items->push($a);
        }

        return ['items' => $items, 'excluded' => $excluded];
    }

    /** Every ConAss photo, as full paths and bare file names (names are content hashes). */
    private function conassPhotoIndex(): array
    {
        if (! Schema::hasTable('spectrum_condition_photo') || ! Schema::hasColumn('spectrum_condition_photo', 'source_type')) {
            return [[], []];
        }
        $paths = [];
        $names = [];
        foreach (DB::table('spectrum_condition_photo')->where('source_type', 'conass')->get(['file_path', 'filename']) as $p) {
            if ($p->file_path) {
                $paths[(string) $p->file_path] = true;
                $real = @realpath((string) $p->file_path);
                if ($real) {
                    $paths[$real] = true;
                }
                $names[basename((string) $p->file_path)] = true;
            }
            if ($p->filename) {
                $names[(string) $p->filename] = true;
            }
        }

        return [$paths, $names];
    }

    private function isConassPhoto(string $path, array $paths, array $names): bool
    {
        $real = @realpath($path) ?: $path;

        return isset($paths[$path]) || isset($paths[$real]) || isset($names[basename($path)]);
    }

    /**
     * The assessment's image on disk: its own image_path when that sits inside
     * the uploads or storage folders, else its digital object's file.
     */
    private function imagePathFor(object $a): ?string
    {
        $roots = array_filter(array_map(fn ($r) => @realpath((string) $r) ?: null, [
            config('heratio.uploads_path'), config('heratio.storage_path'),
        ]));

        if (! empty($a->image_path)) {
            $real = @realpath((string) $a->image_path);
            if ($real && is_file($real)) {
                foreach ($roots as $root) {
                    if (str_starts_with($real, rtrim($root, '/') . '/')) {
                        return $real;
                    }
                }
            }
        }
        if (! empty($a->digital_object_id) && Schema::hasTable('digital_object')) {
            $do = DB::table('digital_object')->where('id', $a->digital_object_id)->first(['object_id', 'path', 'name']);

            return $do ? DigitalObjectService::resolveDiskPath($do) : null;
        }

        return null;
    }

    // ------------------------------------------------------------ datasets

    /** Packaged datasets, newest first. */
    public function datasets(): Collection
    {
        if (! Schema::hasTable('ahg_ai_condition_training_dataset')) {
            return collect();
        }

        return DB::table('ahg_ai_condition_training_dataset')->orderByDesc('id')->get()
            ->map(function ($d) {
                $d->excluded = $d->excluded ? json_decode($d->excluded, true) : [];
                $d->available = $d->file_path && is_file($d->file_path);
                unset($d->file_path);

                return $d;
            });
    }

    /**
     * Package the eligible assessments into a ZIP: manifest.json, one
     * annotations/<id>.json per assessment, images/<id>.<ext> where allowed.
     * Returns the dataset row id, or null when nothing is eligible.
     */
    public function buildDataset(?int $clientId, ?int $userId): ?int
    {
        ['items' => $items, 'excluded' => $excluded] = $this->eligibility($clientId);
        if ($items->isEmpty()) {
            return null;
        }

        $dir = $this->storageRoot() . '/datasets';
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file = $dir . '/condition-dataset-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.zip';

        $zip = new \ZipArchive();
        if ($zip->open($file, \ZipArchive::CREATE | \ZipArchive::EXCL) !== true) {
            throw new \RuntimeException('Could not create the dataset file.');
        }

        $images = 0;
        $consentsUsed = [];
        foreach ($items as $a) {
            $imageName = null;
            if ($a->training_image) {
                $ext = strtolower(pathinfo($a->training_image, PATHINFO_EXTENSION)) ?: 'jpg';
                $imageName = 'images/' . $a->id . '.' . preg_replace('/[^a-z0-9]/', '', $ext);
                $zip->addFile($a->training_image, $imageName);
                $images++;
            }
            if ($a->consent) {
                $consentsUsed[$a->consent->id] = [
                    'consent_id' => (int) $a->consent->id, 'client_id' => (int) $a->consent->client_id,
                    'scope' => $a->consent->scope, 'agreed_by' => $a->consent->agreed_by_name,
                    'agreed_by_role' => $a->consent->agreed_by_role, 'agreed_at' => $a->consent->agreed_at,
                    'approved_at' => $a->consent->approved_at,
                ];
            }
            $zip->addFromString('annotations/' . $a->id . '.json', json_encode([
                'assessment_id' => (int) $a->id,
                'information_object_id' => $a->information_object_id ? (int) $a->information_object_id : null,
                'condition_grade' => $a->condition_grade,
                'overall_score' => $a->overall_score,
                'image' => $imageName,
                'consent_id' => $a->consent ? (int) $a->consent->id : null,
                'damages' => $a->damages->map(fn ($d) => [
                    'type' => $d->damage_type, 'severity' => $d->severity, 'confidence' => (float) $d->confidence,
                    'bbox' => $d->bbox_w ? ['x' => (int) $d->bbox_x, 'y' => (int) $d->bbox_y, 'w' => (int) $d->bbox_w, 'h' => (int) $d->bbox_h] : null,
                    'area_percent' => $d->area_percent, 'zone' => $d->location_zone,
                ])->values()->all(),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        $zip->addFromString('manifest.json', json_encode([
            'kind' => 'heratio-condition-training-dataset',
            'created_at' => now()->toIso8601String(),
            'created_by_user_id' => $userId,
            'client_id' => $clientId,
            'assessments' => $items->count(),
            'images' => $images,
            'excluded' => $excluded,
            'rules' => [
                'Confirmed assessments only.',
                'ConAss assessments and ConAss photos are never included.',
                'Records under ICIP/TK protocol, ODRL, embargo or security classification are left out.',
                'Client assessments need the client training switch and an approved, unrevoked consent.',
                'Images only where the consent scope covers images.',
            ],
            'consents' => array_values($consentsUsed),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->close();

        return (int) DB::table('ahg_ai_condition_training_dataset')->insertGetId([
            'name' => 'Condition dataset ' . now()->format('Y-m-d H:i') . ($clientId ? ' (client ' . $clientId . ')' : ''),
            'client_id' => $clientId,
            'file_path' => $file,
            'sha256' => hash_file('sha256', $file),
            'file_size' => filesize($file),
            'assessment_count' => $items->count(),
            'image_count' => $images,
            'annotation_count' => $items->count(),
            'excluded' => json_encode($excluded),
            'created_by' => $userId,
            'created_at' => now(),
        ]);
    }
}
