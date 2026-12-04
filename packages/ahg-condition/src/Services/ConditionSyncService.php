<?php

/**
 * ConditionSyncService - the standard ConAss-to-Heratio condition interface
 * (version 1): ConAss publishes its field dictionary as a versioned condition
 * template, then pushes assessments, photos, site surveys and final reports,
 * each keyed on ConAss's deterministic id so a resend never duplicates.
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

namespace AhgCondition\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ConditionSyncService
{
    /** ConAss repair category => Heratio overall condition, rating and treatment priority. */
    private const HEADLINE = [
        'good' => ['good', 'low'],
        'fair' => ['fair', 'normal'],
        'bad' => ['poor', 'high'],
        // Values used before the Good/Fair/Bad categories (trial runs).
        'local minimal repair' => ['fair', 'normal'],
        'reformat only' => ['fair', 'normal'],
        'outsourced specialist repair' => ['poor', 'high'],
    ];

    public function __construct(private ?int $apiKeyId = null)
    {
    }

    public function forKey(?int $apiKeyId): self
    {
        return new self($apiKeyId);
    }

    /** Where photos and reports are kept: never inside a folder a web server serves. */
    public static function storageRoot(): string
    {
        return rtrim((string) (config('heratio.condition_sync_path') ?: storage_path('app/condition-sync')), '/');
    }

    // -------------------------------------------------------------- templates

    /**
     * Store ConAss's field dictionary. A new template version is made only
     * when the dictionary changed; checks keep the version they were made with.
     *
     * @return array{id:int, template_id:int, code:string, version:int, created:bool}
     */
    public function putTemplate(string $code, array $data): array
    {
        $dictionary = [
            'name' => (string) $data['name'],
            'material_type' => (string) ($data['material_type'] ?? 'conass'),
            'sections' => array_values(array_map(fn ($s) => [
                'name' => (string) $s['name'],
                'fields' => array_values(array_map(fn ($f) => [
                    'name' => (string) $f['name'],
                    'label' => (string) ($f['label'] ?? $f['name']),
                    'type' => (string) ($f['type'] ?? 'text'),
                    'options' => array_values((array) ($f['options'] ?? [])),
                    'required' => (bool) ($f['required'] ?? false),
                ], (array) $s['fields'])),
            ], (array) $data['sections'])),
        ];
        $hash = hash('sha256', json_encode($dictionary, JSON_UNESCAPED_UNICODE));

        $latest = DB::table('condition_sync_template')->where('code', $code)->orderByDesc('version')->first();
        if ($latest && $latest->dictionary_hash === $hash) {
            return ['id' => (int) $latest->id, 'template_id' => (int) $latest->template_id, 'code' => $code, 'version' => (int) $latest->version, 'created' => false];
        }
        $version = $latest ? (int) $latest->version + 1 : 1;

        return DB::transaction(function () use ($code, $version, $dictionary, $hash, $data) {
            $templateId = (int) DB::table('spectrum_condition_template')->insertGetId([
                'name' => mb_substr($dictionary['name'].' (v'.$version.')', 0, 255),
                'code' => $code.'.v'.$version,
                'material_type' => mb_substr($dictionary['material_type'], 0, 100),
                'description' => 'Field dictionary published by ConAss'.(empty($data['app_version']) ? '' : ' '.$data['app_version']).'. Do not edit by hand: ConAss owns these fields.',
                'is_active' => 1,
                'is_default' => 0,
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($dictionary['sections'] as $si => $section) {
                $sectionId = (int) DB::table('spectrum_condition_template_section')->insertGetId([
                    'template_id' => $templateId, 'name' => mb_substr($section['name'], 0, 255), 'sort_order' => $si, 'is_required' => 0,
                ]);
                foreach ($section['fields'] as $fi => $field) {
                    DB::table('spectrum_condition_template_field')->insert([
                        'section_id' => $sectionId,
                        'field_name' => mb_substr($field['name'], 0, 100),
                        'field_label' => mb_substr($field['label'], 0, 255),
                        'field_type' => mb_substr($field['type'], 0, 76),
                        'options' => $field['options'] ? json_encode($field['options'], JSON_UNESCAPED_UNICODE) : null,
                        'is_required' => $field['required'] ? 1 : 0,
                        'sort_order' => $fi,
                    ]);
                }
            }
            $id = (int) DB::table('condition_sync_template')->insertGetId([
                'code' => $code, 'version' => $version, 'template_id' => $templateId, 'dictionary_hash' => $hash,
                'app_version' => isset($data['app_version']) ? mb_substr((string) $data['app_version'], 0, 50) : null,
                'dictionary' => json_encode($dictionary, JSON_UNESCAPED_UNICODE), 'created_at' => now(),
            ]);

            return ['id' => $id, 'template_id' => $templateId, 'code' => $code, 'version' => $version, 'created' => true];
        });
    }

    public function getTemplate(string $code, ?int $version = null): ?array
    {
        $row = DB::table('condition_sync_template')->where('code', $code)
            ->when($version, fn ($q) => $q->where('version', $version))
            ->orderByDesc('version')->first();
        if (! $row) {
            return null;
        }

        return [
            'code' => $row->code, 'version' => (int) $row->version, 'template_id' => (int) $row->template_id,
            'app_version' => $row->app_version, 'dictionary_hash' => $row->dictionary_hash,
            'created_at' => $row->created_at, 'dictionary' => json_decode($row->dictionary, true),
        ];
    }

    // --------------------------------------------------------------- profiles

    /** @return array{profile_id:int, repository_id:?int, linked:bool} */
    public function putProfile(string $externalId, array $data): array
    {
        $row = [
            'name' => mb_substr((string) $data['name'], 0, 255),
            'location' => isset($data['location']) ? mb_substr((string) $data['location'], 0, 255) : null,
            'payload' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'api_key_id' => $this->apiKeyId,
        ];
        $existing = DB::table('condition_sync_profile')->where('external_id', $externalId)->first();
        if ($existing) {
            DB::table('condition_sync_profile')->where('id', $existing->id)->update($row);
            $id = (int) $existing->id;
        } else {
            $id = (int) DB::table('condition_sync_profile')->insertGetId($row + ['external_id' => $externalId, 'created_at' => now()]);
        }
        $repo = DB::table('condition_sync_profile')->where('id', $id)->value('repository_id');

        return ['profile_id' => $id, 'repository_id' => $repo ? (int) $repo : null, 'linked' => (bool) $repo];
    }

    // ------------------------------------------------------------ assessments

    /**
     * One ConAss assessment. Returns status "created", "updated" or
     * "unchanged" with the check id, or "queued" when no single record matched.
     */
    public function putAssessment(string $externalId, array $data): array
    {
        $template = DB::table('condition_sync_template')
            ->where('code', $data['template_code'])->where('version', (int) $data['template_version'])->first();
        if (! $template) {
            throw new ConditionSyncException('Unknown template '.$data['template_code'].' version '.$data['template_version'].'. Publish it with PUT /templates/{code} first.', 422);
        }

        $objectId = $this->linkedObject($externalId);
        $reason = null;
        if (! $objectId) {
            $profile = DB::table('condition_sync_profile')->where('external_id', (string) ($data['profile_id'] ?? ''))->first();
            if (! $profile) {
                $reason = 'Profile not known to Heratio yet';
            } elseif (! $profile->repository_id) {
                $reason = 'Profile not yet linked to a repository';
            } else {
                [$objectId, $reason] = $this->match($data, (int) $profile->repository_id);
                if ($objectId) {
                    $this->remember('item', $externalId, $objectId, $objectId);
                }
            }
        }

        if (! $objectId) {
            $this->queue($externalId, $data, $reason ?? 'No single matching record');

            return ['status' => 'queued', 'reason' => $reason];
        }

        DB::table('condition_sync_queue')->where('external_id', $externalId)->where('status', 'queued')
            ->update(['status' => 'linked', 'object_id' => $objectId, 'resolved_at' => now()]);

        return $this->upsertCheck($externalId, $data, $objectId, $template);
    }

    /** Staff picked the record for a queued assessment: remember it and apply. */
    public function resolveQueued(int $queueId, int $objectId, ?int $userId): array
    {
        $item = DB::table('condition_sync_queue')->where('id', $queueId)->first();
        if (! $item) {
            throw new ConditionSyncException('Queue item not found.', 404);
        }
        $this->remember('item', $item->external_id, $objectId, $objectId);
        DB::table('condition_sync_queue')->where('id', $queueId)->update([
            'status' => 'linked', 'object_id' => $objectId, 'resolved_by' => $userId, 'resolved_at' => now(),
        ]);

        return $this->putAssessment($item->external_id, json_decode($item->payload, true));
    }

    private function linkedObject(string $externalId): ?int
    {
        $id = DB::table('condition_sync_link')->where('kind', 'item')->where('external_id', $externalId)->value('local_id');

        return $id ? (int) $id : null;
    }

    /**
     * Museum reference, then ISBN, then title (and author) in the profile's
     * repository. Only a single confident candidate is a match.
     *
     * @return array{0:?int, 1:?string}
     */
    public function match(array $data, int $repositoryId): array
    {
        $ref = trim((string) ($data['book_id'] ?? ''));
        if ($ref !== '') {
            $ids = DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
                ->where('p.name', 'alternativeIdentifiers')->where('pi.value', $ref)->pluck('p.object_id')
                ->merge(DB::table('information_object')->where('identifier', $ref)->pluck('id'))
                ->map(fn ($v) => (int) $v)->unique()->values()->all();
            if ($one = $this->single($ids, $repositoryId)) {
                return [$one, null];
            }
            if (count($ids) > 1) {
                return [null, 'Museum reference matches more than one record'];
            }
        }

        $isbn = strtoupper(preg_replace('/[^0-9Xx]/', '', (string) ($data['isbn'] ?? '')));
        if (strlen($isbn) >= 10) {
            $ids = DB::table('library_item')->whereNotNull('isbn')
                ->whereRaw("UPPER(REPLACE(REPLACE(isbn, '-', ''), ' ', '')) = ?", [$isbn])
                ->pluck('information_object_id')->map(fn ($v) => (int) $v)->unique()->values()->all();
            if ($one = $this->single($ids, $repositoryId)) {
                return [$one, null];
            }
        }

        $title = trim((string) ($data['title'] ?? ''));
        if ($title !== '') {
            $ids = DB::table('information_object as io')->join('information_object_i18n as i', 'i.id', '=', 'io.id')
                ->where('io.repository_id', $repositoryId)->whereRaw('LOWER(TRIM(i.title)) = ?', [mb_strtolower($title)])
                ->distinct()->pluck('io.id')->map(fn ($v) => (int) $v)->all();
            $author = trim((string) ($data['author'] ?? ''));
            if (count($ids) > 1 && $author !== '') {
                $ids = DB::table('event as e')->join('actor_i18n as a', 'a.id', '=', 'e.actor_id')
                    ->whereIn('e.object_id', $ids)->where('a.authorized_form_of_name', 'like', '%'.$author.'%')
                    ->distinct()->pluck('e.object_id')->map(fn ($v) => (int) $v)->all();
            }
            if (count($ids) === 1) {
                return [$ids[0], null];
            }
            if (count($ids) > 1) {
                return [null, 'Title matches more than one record'];
            }
        }

        return [null, 'No matching record'];
    }

    /** One id, or the only one of several that sits in the repository. */
    private function single(array $ids, int $repositoryId): ?int
    {
        if (count($ids) === 1) {
            return $ids[0];
        }
        if (count($ids) > 1) {
            $inRepo = DB::table('information_object')->whereIn('id', $ids)->where('repository_id', $repositoryId)->pluck('id')->all();
            if (count($inRepo) === 1) {
                return (int) $inRepo[0];
            }
        }

        return null;
    }

    private function queue(string $externalId, array $data, string $reason): void
    {
        $row = [
            'profile_external_id' => isset($data['profile_id']) ? (string) $data['profile_id'] : null,
            'reason' => mb_substr($reason, 0, 255),
            'status' => 'queued',
            'payload' => json_encode($data, JSON_UNESCAPED_UNICODE),
            'api_key_id' => $this->apiKeyId,
        ];
        if (DB::table('condition_sync_queue')->where('external_id', $externalId)->exists()) {
            DB::table('condition_sync_queue')->where('external_id', $externalId)->update($row);
        } else {
            DB::table('condition_sync_queue')->insert($row + ['external_id' => $externalId, 'created_at' => now()]);
        }
    }

    /**
     * One check per item per assessment date: a new date makes a new check
     * (history), the same date updates it. Only changed field values are written.
     */
    private function upsertCheck(string $externalId, array $data, int $objectId, object $template): array
    {
        $assessedAt = \Illuminate\Support\Carbon::parse((string) $data['assessed_at']);
        $checkKey = $externalId.'@'.$assessedAt->toDateString();
        $fields = (array) ($data['fields'] ?? []);
        [$condition, $priority] = self::HEADLINE[mb_strtolower(trim((string) ($fields['repair_category'] ?? '')))] ?? [null, null];
        if ($condition === null) {
            foreach (self::HEADLINE as $label => $pair) {
                if (str_starts_with(mb_strtolower(trim((string) ($fields['repair_category'] ?? ''))), $label)) {
                    [$condition, $priority] = $pair;
                    break;
                }
            }
        }

        $check = [
            'object_id' => $objectId,
            'condition_reference' => mb_substr('CA-'.$assessedAt->format('Ymd').'-'.$objectId, 0, 50),
            'condition_check_reference' => mb_substr($checkKey, 0, 255),
            'check_date' => $assessedAt->format('Y-m-d H:i:s'),
            'check_reason' => 'ConAss condition assessment',
            'checked_by' => mb_substr((string) ($data['assessor'] ?? ''), 0, 255),
            'overall_condition' => $condition,
            'condition_rating' => $condition,
            'treatment_priority' => $priority,
            'recommended_treatment' => isset($fields['repair_needed']) ? $this->asText($fields['repair_needed']) : null,
            'condition_note' => isset($fields['repair_comment']) ? $this->asText($fields['repair_comment']) : null,
            'template_id' => (int) $template->template_id,
            'material_type' => 'conass',
        ];

        return DB::transaction(function () use ($checkKey, $check, $fields, $template, $data, $objectId, $externalId) {
            $link = DB::table('condition_sync_link')->where('kind', 'check')->where('external_id', $checkKey)->first();
            $status = 'unchanged';
            if ($link && DB::table('spectrum_condition_check')->where('id', $link->local_id)->exists()) {
                $checkId = (int) $link->local_id;
                $current = (array) DB::table('spectrum_condition_check')->where('id', $checkId)->first(array_keys($check));
                $diff = array_filter($check, fn ($v, $k) => (string) ($current[$k] ?? '') !== (string) ($v ?? ''), ARRAY_FILTER_USE_BOTH);
                if ($diff) {
                    DB::table('spectrum_condition_check')->where('id', $checkId)->update($diff + ['updated_at' => now()]);
                    $status = 'updated';
                }
            } else {
                $checkId = (int) DB::table('spectrum_condition_check')->insertGetId($check + ['workflow_state' => 'completed', 'created_at' => now(), 'updated_at' => now()]);
                $status = 'created';
            }

            $fieldIds = DB::table('spectrum_condition_template_field as f')
                ->join('spectrum_condition_template_section as s', 's.id', '=', 'f.section_id')
                ->where('s.template_id', $template->template_id)->pluck('f.id', 'f.field_name');
            $existing = DB::table('spectrum_condition_check_data')->where('condition_check_id', $checkId)->get()->keyBy('field_id');
            foreach ($fields as $name => $value) {
                if (! isset($fieldIds[$name])) {
                    continue; // kept in the raw payload below
                }
                $fieldId = (int) $fieldIds[$name];
                $text = $this->asText($value);
                if (isset($existing[$fieldId])) {
                    if ((string) $existing[$fieldId]->field_value !== (string) $text) {
                        DB::table('spectrum_condition_check_data')->where('id', $existing[$fieldId]->id)->update(['field_value' => $text, 'updated_at' => now()]);
                        $status = $status === 'unchanged' ? 'updated' : $status;
                    }
                } else {
                    DB::table('spectrum_condition_check_data')->insert([
                        'condition_check_id' => $checkId, 'template_id' => (int) $template->template_id,
                        'field_id' => $fieldId, 'field_value' => $text, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $status = $status === 'unchanged' ? 'updated' : $status;
                }
            }

            $payload = json_encode($data, JSON_UNESCAPED_UNICODE);
            if (! $link || $link->payload !== $payload || (int) $link->local_id !== $checkId) {
                $this->remember('check', $checkKey, $checkId, $objectId, null, (int) $template->id, $payload);
            }
            $this->keepMuseumReference($objectId, (string) ($data['book_id'] ?? ''));

            if ($status !== 'unchanged') {
                $this->audit('condition-sync.assessment', 'spectrum_condition_check', $checkId, ['external_id' => $externalId, 'result' => $status]);
            }

            return ['status' => $status, 'check_id' => $checkId, 'object_id' => $objectId];
        });
    }

    /** The museum reference is saved on the record as an alternative identifier. */
    private function keepMuseumReference(int $objectId, string $ref): void
    {
        $ref = trim($ref);
        if ($ref === '' || DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
            ->where('p.object_id', $objectId)->where('p.name', 'alternativeIdentifiers')->where('pi.value', $ref)->exists()) {
            return;
        }
        $culture = (string) (DB::table('information_object')->where('id', $objectId)->value('source_culture') ?: 'en');
        $id = (int) DB::table('property')->insertGetId([
            'object_id' => $objectId, 'scope' => 'Museum reference', 'name' => 'alternativeIdentifiers', 'source_culture' => $culture, 'serial_number' => 0,
        ]);
        DB::table('property_i18n')->insert(['id' => $id, 'culture' => $culture, 'value' => $ref]);
    }

    // ----------------------------------------------------------------- photos

    public function putPhoto(string $assessmentExternalId, string $photoExternalId, UploadedFile $file, array $meta): array
    {
        $this->assertSha($file, (string) $meta['sha256']);
        $link = DB::table('condition_sync_link')->where('kind', 'check')->where('external_id', 'like', $this->likeEscape($assessmentExternalId).'@%')
            ->orderByDesc('external_id')->first();
        if (! $link) {
            $queued = DB::table('condition_sync_queue')->where('external_id', $assessmentExternalId)->where('status', 'queued')->exists();
            throw new ConditionSyncException($queued
                ? 'The assessment is waiting in the match queue. Send the photo again once it is linked.'
                : 'Unknown assessment. Send the assessment before its photos.', 409);
        }

        $sha = strtolower((string) $meta['sha256']);
        $annotations = $meta['annotations'] ?? null;
        $annotationsJson = $annotations === null || $annotations === '' ? null
            : (is_string($annotations) ? json_encode(json_decode($annotations, true), JSON_UNESCAPED_UNICODE) : json_encode($annotations, JSON_UNESCAPED_UNICODE));
        $row = [
            'condition_check_id' => (int) $link->local_id,
            'source_type' => 'conass',
            'photo_type' => mb_substr((string) ($meta['role'] ?? 'other'), 0, 50),
            'caption' => isset($meta['title']) ? mb_substr((string) $meta['title'], 0, 500) : null,
            'photo_date' => isset($meta['captured_at']) ? \Illuminate\Support\Carbon::parse((string) $meta['captured_at'])->toDateString() : null,
            'annotations' => $annotationsJson,
            'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => mb_substr((string) $file->getMimeType(), 0, 100),
            'file_size' => (int) $file->getSize(),
        ];
        $size = @getimagesize($file->getRealPath());
        if ($size) {
            $row += ['width' => (int) $size[0], 'height' => (int) $size[1]];
        }

        $photoLink = DB::table('condition_sync_link')->where('kind', 'photo')->where('external_id', $photoExternalId)->first();
        $existing = $photoLink ? DB::table('spectrum_condition_photo')->where('id', $photoLink->local_id)->first() : null;
        $path = $this->store($file, 'photos', $sha);
        $row += ['filename' => basename($path), 'file_path' => $path];

        if ($existing) {
            $diff = array_filter($row, fn ($v, $k) => (string) ($existing->{$k} ?? '') !== (string) ($v ?? ''), ARRAY_FILTER_USE_BOTH);
            if (isset($diff['annotations']) && json_decode((string) $existing->annotations, true) == json_decode((string) $row['annotations'], true)) {
                unset($diff['annotations']);
            }
            if (! $diff && $photoLink->sha256 === $sha) {
                return ['status' => 'unchanged', 'photo_id' => (int) $existing->id];
            }
            DB::table('spectrum_condition_photo')->where('id', $existing->id)->update($diff + ['updated_at' => now()]);
            $photoId = (int) $existing->id;
            $status = 'updated';
        } else {
            $photoId = (int) DB::table('spectrum_condition_photo')->insertGetId($row + ['is_primary' => 0, 'sort_order' => 0, 'created_at' => now()]);
            $status = 'created';
        }
        $this->remember('photo', $photoExternalId, $photoId, $link->object_id ? (int) $link->object_id : null, $sha, null,
            json_encode(array_diff_key($meta, ['sha256' => 1]) + ['assessment' => $assessmentExternalId], JSON_UNESCAPED_UNICODE));
        $this->audit('condition-sync.photo', 'spectrum_condition_photo', $photoId, ['external_id' => $photoExternalId, 'result' => $status]);

        return ['status' => $status, 'photo_id' => $photoId];
    }

    // ---------------------------------------------------------------- surveys

    public function putSurvey(string $profileExternalId, string $surveyExternalId, array $data): array
    {
        if (! DB::table('condition_sync_profile')->where('external_id', $profileExternalId)->exists()) {
            throw new ConditionSyncException('Unknown profile. Send the profile first.', 409);
        }
        $answers = json_encode(array_values((array) $data['answers']), JSON_UNESCAPED_UNICODE);
        $hash = hash('sha256', $answers.'|'.$data['dictionary_version']);
        $row = [
            'profile_external_id' => $profileExternalId,
            'dictionary_version' => mb_substr((string) $data['dictionary_version'], 0, 50),
            'questions' => isset($data['questions']) ? json_encode($data['questions'], JSON_UNESCAPED_UNICODE) : null,
            'answers' => $answers,
            'answers_hash' => $hash,
            'submitted_at' => isset($data['submitted_at']) ? \Illuminate\Support\Carbon::parse((string) $data['submitted_at'])->format('Y-m-d H:i:s') : null,
            'api_key_id' => $this->apiKeyId,
        ];
        $existing = DB::table('condition_sync_survey')->where('external_id', $surveyExternalId)->first();
        if ($existing && $existing->answers_hash === $hash && $existing->questions === $row['questions']) {
            return ['status' => 'unchanged', 'survey_id' => (int) $existing->id];
        }
        if ($existing) {
            DB::table('condition_sync_survey')->where('id', $existing->id)->update($row);
            $id = (int) $existing->id;
        } else {
            $id = (int) DB::table('condition_sync_survey')->insertGetId($row + ['external_id' => $surveyExternalId, 'created_at' => now()]);
        }
        $this->audit('condition-sync.survey', 'condition_sync_survey', $id, ['external_id' => $surveyExternalId, 'result' => $existing ? 'updated' : 'created']);

        return ['status' => $existing ? 'updated' : 'created', 'survey_id' => $id];
    }

    // ---------------------------------------------------------------- reports

    /**
     * A final report (condition or cost estimation PDF). The newest report of
     * a type is the current one for the profile; earlier ones stay as history.
     */
    public function putReport(string $profileExternalId, string $reportExternalId, UploadedFile $file, array $meta): array
    {
        if (! DB::table('condition_sync_profile')->where('external_id', $profileExternalId)->exists()) {
            throw new ConditionSyncException('Unknown profile. Send the profile first.', 409);
        }
        $this->assertSha($file, (string) $meta['sha256']);
        $sha = strtolower((string) $meta['sha256']);
        $type = mb_substr((string) $meta['report_type'], 0, 50);
        $existing = DB::table('condition_sync_report')->where('external_id', $reportExternalId)->first();
        $covers = array_values(array_filter((array) ($meta['covers'] ?? []), 'is_string'));
        // Stored first, so a resend after the storage folder moved repoints the row.
        $path = $this->store($file, 'reports', $sha);
        if ($existing && $existing->sha256 === $sha && $existing->file_path === $path
            && json_decode((string) $existing->covers, true) == $covers && $existing->report_type === $type) {
            return ['status' => 'unchanged', 'report_id' => (int) $existing->id, 'current' => (bool) $existing->is_current];
        }
        $row = [
            'profile_external_id' => $profileExternalId,
            'report_type' => $type,
            'title' => isset($meta['title']) ? mb_substr((string) $meta['title'], 0, 255) : null,
            'file_path' => $path,
            'original_filename' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => mb_substr((string) $file->getMimeType(), 0, 100),
            'file_size' => (int) $file->getSize(),
            'sha256' => $sha,
            'covers' => json_encode($covers, JSON_UNESCAPED_UNICODE),
            'generated_at' => isset($meta['generated_at']) ? \Illuminate\Support\Carbon::parse((string) $meta['generated_at'])->format('Y-m-d H:i:s') : now(),
            'api_key_id' => $this->apiKeyId,
        ];

        return DB::transaction(function () use ($existing, $row, $reportExternalId, $profileExternalId, $type) {
            if ($existing) {
                DB::table('condition_sync_report')->where('id', $existing->id)->update($row);
                $id = (int) $existing->id;
            } else {
                $id = (int) DB::table('condition_sync_report')->insertGetId($row + ['external_id' => $reportExternalId, 'created_at' => now()]);
            }
            // The newest report of this type for the profile is current.
            $currentId = DB::table('condition_sync_report')->where('profile_external_id', $profileExternalId)->where('report_type', $type)
                ->orderByDesc('generated_at')->orderByDesc('id')->value('id');
            DB::table('condition_sync_report')->where('profile_external_id', $profileExternalId)->where('report_type', $type)
                ->update(['is_current' => DB::raw('id = '.(int) $currentId)]);
            $this->audit('condition-sync.report', 'condition_sync_report', $id, ['external_id' => $reportExternalId, 'result' => $existing ? 'updated' : 'created']);

            return ['status' => $existing ? 'updated' : 'created', 'report_id' => $id, 'current' => (int) $currentId === $id];
        });
    }

    // ----------------------------------------------------------------- status

    public function status(?string $since): array
    {
        $since = $since ? \Illuminate\Support\Carbon::parse($since) : null;
        $links = DB::table('condition_sync_link')->when($since, fn ($q) => $q->where('updated_at', '>=', $since))
            ->orderBy('updated_at')->limit(5000)->get(['kind', 'external_id', 'local_id', 'object_id', 'updated_at']);

        return [
            'counts' => DB::table('condition_sync_link')->selectRaw('kind, COUNT(*) AS n')->groupBy('kind')->pluck('n', 'kind'),
            'queued' => DB::table('condition_sync_queue')->where('status', 'queued')->orderBy('id')->get(['external_id', 'profile_external_id', 'reason', 'updated_at']),
            'profiles' => DB::table('condition_sync_profile')->orderBy('id')->get(['external_id', 'name', 'repository_id', 'updated_at']),
            'surveys' => DB::table('condition_sync_survey')->when($since, fn ($q) => $q->where('updated_at', '>=', $since))->get(['external_id', 'profile_external_id', 'dictionary_version', 'updated_at']),
            'reports' => DB::table('condition_sync_report')->when($since, fn ($q) => $q->where('updated_at', '>=', $since))->get(['external_id', 'profile_external_id', 'report_type', 'is_current', 'sha256', 'updated_at']),
            'held' => $links,
        ];
    }

    // ---------------------------------------------------------------- helpers

    public function log(string $endpoint, ?string $externalId, string $result, ?string $message = null): void
    {
        DB::table('condition_sync_log')->insert([
            'api_key_id' => $this->apiKeyId, 'endpoint' => mb_substr($endpoint, 0, 40),
            'external_id' => $externalId !== null ? mb_substr($externalId, 0, 191) : null,
            'result' => mb_substr($result, 0, 20), 'message' => $message !== null ? mb_substr($message, 0, 500) : null,
            'created_at' => now(),
        ]);
    }

    private function remember(string $kind, string $externalId, int $localId, ?int $objectId, ?string $sha = null, ?int $templateVersionId = null, ?string $payload = null): void
    {
        $row = array_filter([
            'local_id' => $localId, 'object_id' => $objectId, 'sha256' => $sha,
            'template_version_id' => $templateVersionId, 'payload' => $payload, 'api_key_id' => $this->apiKeyId,
        ], fn ($v) => $v !== null);
        if (DB::table('condition_sync_link')->where('kind', $kind)->where('external_id', $externalId)->exists()) {
            DB::table('condition_sync_link')->where('kind', $kind)->where('external_id', $externalId)->update($row + ['updated_at' => now()]);
        } else {
            DB::table('condition_sync_link')->insert($row + ['kind' => $kind, 'external_id' => $externalId, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function assertSha(UploadedFile $file, string $sha): void
    {
        if (! preg_match('/^[0-9a-fA-F]{64}$/', $sha) || ! hash_equals(strtolower($sha), hash_file('sha256', $file->getRealPath()))) {
            throw new ConditionSyncException('The file does not match its sha256.', 422);
        }
    }

    /** Content-addressed, outside every served folder. */
    private function store(UploadedFile $file, string $kind, string $sha): string
    {
        $ext = strtolower(preg_replace('/[^A-Za-z0-9]/', '', (string) ($file->getClientOriginalExtension() ?: $file->extension())) ?: 'bin');
        $dir = self::storageRoot().'/'.$kind.'/'.substr($sha, 0, 2);
        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new ConditionSyncException('Storage is not writable.', 500);
        }
        $path = $dir.'/'.$sha.'.'.$ext;
        if (! is_file($path)) {
            copy($file->getRealPath(), $path);
        }

        return $path;
    }

    private function asText(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value;
    }

    private function likeEscape(string $s): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $s);
    }

    private function audit(string $action, string $entityType, int $entityId, array $meta): void
    {
        try {
            if (class_exists(\AhgAuditTrail\Services\AuditLogger::class)) {
                app(\AhgAuditTrail\Services\AuditLogger::class)->logAction($action, $entityType, $entityId, $meta + ['api_key_id' => $this->apiKeyId]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
