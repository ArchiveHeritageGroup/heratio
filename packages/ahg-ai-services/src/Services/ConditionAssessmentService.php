<?php

/**
 * ConditionAssessmentService - AI condition assessment of one image (heratio#1865).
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

declare(strict_types=1);

namespace AhgAiServices\Services;

use AhgAiServices\Support\AiServicesSettings;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\AiOptOutService;
use AhgCore\Support\AiGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends one image to a vision model through the AHG AI gateway and stores what
 * it finds as a PENDING assessment for staff review. Nothing is written into a
 * condition report: a reviewer confirms or dismisses the proposal on the
 * assessment page. The gateway meters the call, so the energy estimate
 * (heratio#1804) counts it like any other gateway call.
 *
 * Settings (AI condition settings page): ai_condition_service_url (empty = the
 * gateway's chat route; must be on the gateway host), ai_condition_api_key
 * (empty = the AI services gateway key), ai_condition_min_confidence (damage
 * below it is dropped), ai_condition_model (empty = the vision OCR model).
 */
class ConditionAssessmentService
{
    /** Points taken off 100 per damage, by severity. */
    public const DEDUCTION = ['minor' => 5.0, 'moderate' => 15.0, 'severe' => 30.0];

    /** Lowest score for each grade, best first (condition_grade dropdown codes). */
    public const GRADE_FLOOR = ['excellent' => 90, 'good' => 75, 'fair' => 60, 'poor' => 40, 'unacceptable' => 20, 'critical' => 0];

    private const MAX_SIDE = 1600;

    /** @var callable|null fn(string $model, string $prompt, string $jpegBase64): ?string, for tests */
    private $asker;

    public function __construct(?callable $asker = null)
    {
        $this->asker = $asker;
    }

    public function minConfidence(): float
    {
        $v = (float) AhgSettingsService::get('ai_condition_min_confidence', '0.5');

        return max(0.0, min(1.0, $v));
    }

    public function model(): string
    {
        return (string) AhgSettingsService::get('ai_condition_model', '') ?: VisionOcrService::DEFAULT_MODEL;
    }

    /** The chat url, or '' when it is not on the AI gateway (the gateway rule: never a GPU node). */
    public function url(): string
    {
        $url = trim((string) AhgSettingsService::get('ai_condition_service_url', ''));
        if ($url === '') {
            return AiGateway::url('ollama/api/chat');
        }

        return AiGateway::host() !== '' && parse_url($url, PHP_URL_HOST) === AiGateway::host() ? $url : '';
    }

    /** Why an assessment cannot run here, or null when it can. */
    public function unavailableReason(): ?string
    {
        if ($this->asker !== null) {
            return null;
        }
        if ($this->url() === '') {
            return __('The condition service address is not on the AI gateway. Clear it, or set it to an address on the gateway.');
        }
        if ($this->key() === '') {
            return __('No AI gateway key is set for condition assessment.');
        }

        return null;
    }

    /**
     * Assess one image of a record and store the result as a pending proposal.
     *
     * @return array{success: bool, error?: string, assessment_id?: int, overall_score?: float, condition_grade?: string, damages?: list<array>, recommendations?: string}
     */
    public function assess(int $objectId, string $imagePath, string $source = 'manual', ?int $digitalObjectId = null, ?float $minConfidence = null): array
    {
        if (AiOptOutService::isExcluded($objectId)) {
            return ['success' => false, 'error' => AiOptOutService::message($objectId)];
        }
        if (isset(array_flip(\AhgCore\Services\TermProtocolService::restrictedRecordIds())[$objectId])) {
            return ['success' => false, 'error' => __('This record is under a community protocol, so its images are not sent to AI.')];
        }
        if ($reason = $this->unavailableReason()) {
            return ['success' => false, 'error' => $reason];
        }
        try {
            $jpeg = $this->jpegBase64($imagePath);
        } catch (\Throwable) {
            return ['success' => false, 'error' => __('The image could not be read.')];
        }

        $min = $minConfidence ?? $this->minConfidence();
        $codes = $this->codes();
        $model = $this->model();
        $started = hrtime(true);
        $reply = $this->ask($model, $this->prompt($codes), $jpeg);
        $ms = (int) ((hrtime(true) - $started) / 1e6);
        if ($reply === null) {
            return ['success' => false, 'error' => __('The AI gateway did not answer. Try again later.')];
        }

        $parsed = $this->parse($reply, $codes, $min);
        if ($parsed === null) {
            Log::warning('[ahg-ai] condition reply was not usable JSON', ['model' => $model]);

            return ['success' => false, 'error' => __('The model did not return a usable assessment. Try again or assess by hand.')];
        }
        [$damages, $notes] = $parsed;
        $score = self::score($damages);
        $grade = self::grade($score);

        $id = DB::transaction(function () use ($objectId, $digitalObjectId, $imagePath, $score, $grade, $damages, $notes, $model, $ms, $min, $source) {
            $id = (int) DB::table('ahg_ai_condition_assessment')->insertGetId([
                'information_object_id' => $objectId,
                'digital_object_id' => $digitalObjectId,
                'image_path' => mb_substr($imagePath, 0, 1024),
                'overall_score' => $score,
                'condition_grade' => $grade,
                'damage_count' => count($damages),
                'recommendations' => $notes !== '' ? $notes : null,
                'model_version' => mb_substr($model, 0, 50),
                'processing_time_ms' => $ms,
                'confidence_threshold' => $min,
                'source' => $source,
                'is_confirmed' => 0,
                'review_status' => 'pending',
                'created_by' => auth()->id(),
                'created_at' => now(),
            ]);
            foreach ($damages as $d) {
                DB::table('ahg_ai_condition_damage')->insert([
                    'assessment_id' => $id,
                    'damage_type' => $d['damage_type'],
                    'severity' => $d['severity'],
                    'confidence' => $d['confidence'],
                    'description' => $d['description'],
                    'score_deduction' => self::DEDUCTION[$d['severity']],
                    'created_at' => now(),
                ]);
            }

            return $id;
        });

        return [
            'success' => true,
            'assessment_id' => $id,
            'overall_score' => $score,
            'condition_grade' => $grade,
            'damages' => $damages,
            'recommendations' => $notes,
        ];
    }

    /**
     * Keep damages whose type and severity are known codes and whose confidence
     * reaches the threshold. Null when the reply is not a JSON object.
     *
     * @param  array{damage_type: list<string>, damage_severity: list<string>}  $codes
     * @return array{0: list<array{damage_type: string, severity: string, confidence: float, description: ?string}>, 1: string}|null
     */
    public function parse(string $reply, array $codes, float $min): ?array
    {
        $reply = trim((string) preg_replace('/^```(?:json)?|```$/m', '', trim($reply)));
        $data = json_decode($reply, true);
        if (! is_array($data)) {
            return null;
        }
        $damages = [];
        foreach ((array) ($data['damages'] ?? []) as $d) {
            if (! is_array($d)) {
                continue;
            }
            $type = strtolower(trim((string) ($d['type'] ?? $d['damage_type'] ?? '')));
            $sev = strtolower(trim((string) ($d['severity'] ?? '')));
            $conf = (float) ($d['confidence'] ?? 0);
            if (! in_array($type, $codes['damage_type'], true) || ! isset(self::DEDUCTION[$sev]) || ! in_array($sev, $codes['damage_severity'], true) || $conf < $min || $conf > 1) {
                continue;
            }
            $where = trim((string) ($d['location'] ?? ''));
            $what = trim((string) ($d['description'] ?? ''));
            $text = trim($where.($where !== '' && $what !== '' ? ': ' : '').$what);
            $damages[] = ['damage_type' => $type, 'severity' => $sev, 'confidence' => round($conf, 3), 'description' => $text !== '' ? mb_substr($text, 0, 1000) : null];
        }

        return [$damages, mb_substr(trim((string) ($data['recommendations'] ?? $data['summary'] ?? '')), 0, 2000)];
    }

    /** 100 less the deduction for each damage, never below 0. */
    public static function score(array $damages): float
    {
        $score = 100.0;
        foreach ($damages as $d) {
            $score -= self::DEDUCTION[$d['severity']] ?? 0.0;
        }

        return max(0.0, $score);
    }

    public static function grade(float $score): string
    {
        foreach (self::GRADE_FLOOR as $grade => $floor) {
            if ($score >= $floor) {
                return $grade;
            }
        }

        return 'critical';
    }

    /** @return array{damage_type: list<string>, damage_severity: list<string>} */
    private function codes(): array
    {
        $out = [];
        foreach (['damage_type', 'damage_severity'] as $group) {
            $out[$group] = DB::table('ahg_dropdown')->where('taxonomy', $group)->where('is_active', 1)->orderBy('sort_order')->pluck('code')->map(fn ($c) => (string) $c)->all();
        }

        return $out;
    }

    private function prompt(array $codes): string
    {
        return "You are a collections conservator. Examine the object in this photograph for physical damage.\n"
            ."Reply with JSON only, in this form:\n"
            .'{"damages":[{"type":"<damage type>","severity":"<severity>","confidence":<0 to 1>,"location":"<where on the object>","description":"<what you see>"}],"recommendations":"<one or two sentences of care advice>"}'."\n"
            .'Damage type must be one of: '.implode(', ', $codes['damage_type']).".\n"
            .'Severity must be one of: '.implode(', ', $codes['damage_severity']).".\n"
            ."List only damage you can actually see. If you see none, reply with an empty damages list. Do not guess at damage hidden from view.";
    }

    public function key(): string
    {
        // Stored encrypted at rest (#1395(D)); reveal() passes plain values through.
        return \AhgCore\Services\SecretCrypto::reveal((string) AhgSettingsService::get('ai_condition_api_key', '')) ?: (string) AiServicesSettings::gatewayKey();
    }

    private function ask(string $model, string $prompt, string $jpeg): ?string
    {
        if ($this->asker !== null) {
            return ($this->asker)($model, $prompt, $jpeg);
        }
        $body = ['model' => $model, 'stream' => false, 'format' => 'json', 'options' => ['temperature' => 0],
            'messages' => [['role' => 'user', 'content' => $prompt, 'images' => [$jpeg]]]];
        try {
            $resp = Http::withToken($this->key())->timeout(300)->post($this->url(), $body);
            if ($resp->successful()) {
                return (string) $resp->json('message.content', '');
            }
            Log::warning('[ahg-ai] condition gateway call failed', ['status' => $resp->status(), 'model' => $model]);
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] condition gateway call threw: '.$e->getMessage());
        }

        return null;
    }

    /** First frame as a JPEG no larger than MAX_SIDE on its long side, base64. */
    private function jpegBase64(string $path): string
    {
        $img = new \Imagick($path);
        $img->setIteratorIndex(0);
        if (max($img->getImageWidth(), $img->getImageHeight()) > self::MAX_SIDE) {
            $img->thumbnailImage(self::MAX_SIDE, self::MAX_SIDE, true);
        }
        $img->setImageFormat('jpeg');
        $img->setImageCompressionQuality(85);

        return base64_encode($img->getImageBlob());
    }
}
