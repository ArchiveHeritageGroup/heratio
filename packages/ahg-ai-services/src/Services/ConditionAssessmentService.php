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

    /**
     * Smaller images are enlarged to this long side before sending: the vision
     * model otherwise rescales them itself and answers boxes in a frame we do
     * not know (seen live on 31 December 2026 with a 377x278 image).
     */
    private const MIN_SIDE = 1280;

    private const SEVERITY_COLOUR = ['minor' => '#ffc107', 'moderate' => '#fd7e14', 'severe' => '#dc3545'];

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
        if (! self::readable($imagePath)) {
            return ['success' => false, 'error' => __('The image is encrypted by external tooling and cannot be opened here, so it was not sent.')];
        }
        try {
            [$jpeg, $width, $height, $sentW, $sentH] = $this->jpegBase64($imagePath);
        } catch (\Throwable) {
            return ['success' => false, 'error' => __('The image could not be read.')];
        }

        $min = $minConfidence ?? $this->minConfidence();
        $codes = $this->codes();
        $model = $this->model();
        $started = hrtime(true);
        $boxes = $this->overlayEnabled();
        $reply = $this->ask($model, $this->prompt($codes, $boxes ? [$sentW, $sentH] : null), $jpeg);
        $ms = (int) ((hrtime(true) - $started) / 1e6);
        if ($reply === null) {
            return ['success' => false, 'error' => in_array($this->lastStatus, [401, 403], true)
                ? __('The AI gateway refused the condition key. Check the API key under AI condition settings, or clear it to use the AI services key.')
                : __('The AI gateway did not answer. Try again later.')];
        }

        $parsed = $this->parse($reply, $codes, $min, $boxes ? [$width, $height, $sentW, $sentH] : null);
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
                    'bbox_x' => $d['box'][0] ?? null,
                    'bbox_y' => $d['box'][1] ?? null,
                    'bbox_w' => $d['box'][2] ?? null,
                    'bbox_h' => $d['box'][3] ?? null,
                    'area_percent' => $d['area_percent'] ?? null,
                    'created_at' => now(),
                ]);
            }

            return $id;
        });
        $this->notifyIfPoor($id, $objectId, $grade, $score);
        $overlay = $boxes ? $this->overlay($id) : null;

        return [
            'success' => true,
            'assessment_id' => $id,
            'overlay_base64' => $overlay !== null ? base64_encode($overlay) : null,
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
     * With $size (the original image's width and height, then the width and
     * height of the image as sent), a "bbox_2d" of pixel corners in the sent
     * image [x1, y1, x2, y2] - the vision model's own form - or a "box" of
     * fractions [x, y, w, h] becomes a box in pixels of the original image.
     * The model rounds the image to multiples of 28 pixels, so corners up to
     * 3% past the edge are pulled back in; a box further outside is dropped,
     * the damage kept.
     *
     * @param  array{damage_type: list<string>, damage_severity: list<string>}  $codes
     * @param  array{0: int, 1: int, 2?: int, 3?: int}|null  $size
     * @return array{0: list<array{damage_type: string, severity: string, confidence: float, description: ?string, box?: list<int>, area_percent?: float}>, 1: string}|null
     */
    public function parse(string $reply, array $codes, float $min, ?array $size = null): ?array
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
            $damage = ['damage_type' => $type, 'severity' => $sev, 'confidence' => round($conf, 3), 'description' => $text !== '' ? mb_substr($text, 0, 1000) : null];
            $box = $size ? self::cornersToFractions($d['bbox_2d'] ?? null, (int) ($size[2] ?? $size[0]), (int) ($size[3] ?? $size[1])) : null;
            $box ??= array_values(array_map('floatval', array_slice((array) ($d['box'] ?? []), 0, 4)));
            if ($size && count($box) === 4 && min($box) >= 0 && $box[2] > 0 && $box[3] > 0 && $box[0] + $box[2] <= 1.001 && $box[1] + $box[3] <= 1.001) {
                $damage['box'] = [(int) round($box[0] * $size[0]), (int) round($box[1] * $size[1]), max(1, (int) round($box[2] * $size[0])), max(1, (int) round($box[3] * $size[1]))];
                $damage['area_percent'] = round(min(100, $box[2] * $box[3] * 100), 2);
            }
            $damages[] = $damage;
        }

        return [$damages, mb_substr(trim((string) ($data['recommendations'] ?? $data['summary'] ?? '')), 0, 2000)];
    }

    /** Pixel corners [x1, y1, x2, y2] in a w x h image as fractions [x, y, w, h], or null when not a usable box. */
    private static function cornersToFractions(mixed $c, int $w, int $h): ?array
    {
        if (! is_array($c) || count($c) !== 4 || $w < 1 || $h < 1) {
            return null;
        }
        [$x1, $y1, $x2, $y2] = array_map('floatval', array_values($c));
        if (min($x1, $y1) < 0 || $x2 <= $x1 || $y2 <= $y1 || $x2 > $w * 1.03 || $y2 > $h * 1.03) {
            return null;
        }
        $x2 = min($x2, $w);
        $y2 = min($y2, $h);

        return [$x1 / $w, $y1 / $h, ($x2 - $x1) / $w, ($y2 - $y1) / $h];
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

    /** @param  array{0: int, 1: int}|null  $sent  the size of the image as sent, when boxes are wanted */
    private function prompt(array $codes, ?array $sent = null): string
    {
        $box = $sent ? ',"bbox_2d":[<x1>,<y1>,<x2>,<y2>]' : '';

        return "You are a collections conservator. Examine the object in this photograph for physical damage.\n"
            ."Reply with JSON only, in this form:\n"
            .'{"damages":[{"type":"<damage type>","severity":"<severity>","confidence":<0 to 1>,"location":"<where on the object>","description":"<what you see>"'.$box.'}],"recommendations":"<one or two sentences of care advice>"}'."\n"
            .($sent ? "The image is {$sent[0]} pixels wide and {$sent[1]} pixels high. Give bbox_2d as the pixel corners of the damage in this image: top left (x1, y1) and bottom right (x2, y2).\n" : '')
            .'Damage type must be one of: '.implode(', ', $codes['damage_type']).".\n"
            .'Severity must be one of: '.implode(', ', $codes['damage_severity']).".\n"
            ."List only damage you can actually see. If you see none, reply with an empty damages list. Do not guess at damage hidden from view.";
    }

    public function key(): string
    {
        // Stored encrypted at rest (#1395(D)); reveal() passes plain values through.
        return \AhgCore\Services\SecretCrypto::reveal((string) AhgSettingsService::get('ai_condition_api_key', '')) ?: (string) AiServicesSettings::gatewayKey();
    }

    /** HTTP status of the last failed gateway call, so a refused key is not reported as an outage. */
    private ?int $lastStatus = null;

    private function ask(string $model, string $prompt, string $jpeg): ?string
    {
        $this->lastStatus = null;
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
            $this->lastStatus = $resp->status();
            Log::warning('[ahg-ai] condition gateway call failed', ['status' => $resp->status(), 'model' => $model]);
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] condition gateway call threw: '.$e->getMessage());
        }

        return null;
    }

    /** @return array{0: string, 1: int, 2: int, 3: int, 4: int} the first frame as a base64 JPEG with its long side between MIN_SIDE and MAX_SIDE, the original width and height, and the width and height sent */
    private function jpegBase64(string $path): array
    {
        $img = self::firstFrame($path);
        $width = $img->getImageWidth();
        $height = $img->getImageHeight();
        self::fit($img);
        if (max($width, $height) < self::MIN_SIDE) {
            $img->resizeImage(self::MIN_SIDE, self::MIN_SIDE, \Imagick::FILTER_LANCZOS, 1, true);
        }

        return [base64_encode($img->getImageBlob()), $width, $height, $img->getImageWidth(), $img->getImageHeight()];
    }

    /**
     * False for a master in the foreign AHG-ENC-V2 envelope: Heratio detects it
     * but cannot decrypt it (see EncryptionService), so its bytes are not an image.
     */
    public static function readable(string $path): bool
    {
        $enc = app(\AhgCore\Services\EncryptionService::class);

        return $enc->isFileEncrypted($path) || ! $enc->isFileEncryptedAtRest($path);
    }

    /** First frame of the image; a file in Heratio's own envelope is decrypted in memory. */
    private static function firstFrame(string $path): \Imagick
    {
        $plain = app(\AhgCore\Services\EncryptionService::class)->streamFileDecrypted($path);
        $img = new \Imagick;
        $plain === null ? $img->readImage($path) : $img->readImageBlob($plain);
        $img->setIteratorIndex(0);

        return $img;
    }

    private static function fit(\Imagick $img): void
    {
        if (max($img->getImageWidth(), $img->getImageHeight()) > self::MAX_SIDE) {
            $img->thumbnailImage(self::MAX_SIDE, self::MAX_SIDE, true);
        }
        $img->setImageFormat('jpeg');
        $img->setImageCompressionQuality(85);
    }

    /** Annotated overlays on (ai_condition_overlay_enabled): the model is then asked where each damage is. */
    public function overlayEnabled(): bool
    {
        return (string) AhgSettingsService::get('ai_condition_overlay_enabled', '0') === '1';
    }

    /**
     * The assessed image with a box and label for each located damage, as a
     * JPEG, drawn when asked rather than stored. Null when no damage has a
     * box or the image is gone.
     */
    public function overlay(int $assessmentId): ?string
    {
        $a = DB::table('ahg_ai_condition_assessment')->where('id', $assessmentId)->first(['image_path']);
        $damages = DB::table('ahg_ai_condition_damage')->where('assessment_id', $assessmentId)->whereNotNull('bbox_w')->get();
        if (! $a || $damages->isEmpty() || ! is_file((string) $a->image_path)) {
            return null;
        }
        try {
            $img = self::firstFrame((string) $a->image_path);
            $original = $img->getImageWidth();
            self::fit($img);
            $scale = $original > 0 ? $img->getImageWidth() / $original : 1.0;
            foreach ($damages as $d) {
                $colour = self::SEVERITY_COLOUR[$d->severity] ?? '#dc3545';
                $x = $d->bbox_x * $scale;
                $y = $d->bbox_y * $scale;
                $box = new \ImagickDraw;
                $box->setStrokeColor(new \ImagickPixel($colour));
                $box->setFillOpacity(0);
                $box->setStrokeWidth(3);
                $box->rectangle($x, $y, $x + $d->bbox_w * $scale, $y + $d->bbox_h * $scale);
                $img->drawImage($box);
                $label = new \ImagickDraw;
                $label->setFillColor(new \ImagickPixel($colour));
                $label->setFontSize(16);
                $img->annotateImage($label, $x + 4, max(16, $y - 4), 0, $d->damage_type.' ('.$d->severity.')');
            }

            return $img->getImageBlob();
        } catch (\Throwable $e) {
            Log::warning('[ahg-ai] condition overlay could not be drawn: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Tell the administrators when the grade is at or below the alert grade
     * (ai_condition_notify_grade, a condition_grade code; empty = never).
     */
    private function notifyIfPoor(int $assessmentId, int $objectId, string $grade, float $score): void
    {
        $alert = (string) AhgSettingsService::get('ai_condition_notify_grade', 'poor');
        $order = DB::table('ahg_dropdown')->where('taxonomy', 'condition_grade')->orderBy('sort_order')->pluck('code')->map(fn ($c) => (string) $c)->all();
        $at = array_search($grade, $order, true);
        $limit = array_search($alert, $order, true);
        if ($alert === '' || $at === false || $limit === false || $at < $limit) {
            return;
        }
        $title = DB::table('information_object_i18n')->where('id', $objectId)->orderByRaw('culture = ? desc', [app()->getLocale()])->value('title') ?? ('#'.$objectId);
        app(\AhgCore\Services\NotificationService::class)->notifyAdmins(
            'ai_condition_grade',
            __('AI condition assessment: :grade', ['grade' => $grade]),
            __(':title was assessed :grade (score :score). The assessment waits for review.', ['title' => $title, 'grade' => $grade, 'score' => $score]),
            route('admin.ai.condition.view', $assessmentId),
            'ahg_ai_condition_assessment',
            $assessmentId,
            auth()->id(),
        );
    }
}
