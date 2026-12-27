<?php

/**
 * DepthEligibility - which images may have a depth map, which may be sent to
 * the AI gateway, and who may see the Depth view (heratio#1857).
 *
 * Sending out: never when AI is off, when the record or its collection opted
 * out of AI (heratio#1803), when the depth service is halted under the AI
 * oversight policy, when the record is restricted (community protocol, ICIP,
 * ODRL, embargo, security classification, another tenant), carries visual
 * redactions, or waits for privacy screening (heratio#1574).
 *
 * Documents and text-heavy images are excluded by default: a master that is
 * not an image, an image with more recognised text than depth_text_threshold,
 * or a record whose level of description or genre is in depth_exclude_terms.
 * An archivist may include such an image on purpose (include_override).
 *
 * Seeing: the depth map follows the image. A visitor sees it only on a
 * published, unrestricted record without redactions or a screening hold;
 * staff see it on what they may edit; redacted records show no Depth view
 * except to administrators.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDepth\Services;

use AhgCore\Services\AiOptOutService;
use AhgCore\Services\DigitalObjectService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Services\MediaProtection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DepthEligibility
{
    public const SERVICE = 'depth_estimation';

    private const GENRE_TAXONOMY = 78;

    /** The master digital object of a record when it is an image, else null. */
    public function masterForRecord(int $ioId): ?object
    {
        $master = DigitalObjectService::getForObject($ioId)['master'] ?? null;

        return $master && $this->isImage($master) ? $master : null;
    }

    /** A master image digital object by id (null for derivatives and non-images). */
    public function master(int $doId): ?object
    {
        $do = DB::table('digital_object')->where('id', $doId)->first();
        if (! $do || $do->parent_id || ! $do->object_id || ! $this->isImage($do)) {
            return null;
        }

        return $do;
    }

    public function isImage(object $do): bool
    {
        return str_starts_with(strtolower((string) $do->mime_type), 'image/');
    }

    /** Why this image counts as a document or text-heavy, or null when it is a photograph. */
    public function documentReason(object $do): ?string
    {
        if (! $this->isImage($do)) {
            return __('Not an image.');
        }
        $threshold = DepthSettings::textThreshold();
        if ($threshold > 0 && Schema::hasTable('iiif_ocr_text')) {
            $len = (int) DB::table('iiif_ocr_text')
                ->where(fn ($q) => $q->where('digital_object_id', $do->id)->orWhere('object_id', $do->object_id))
                ->sum(DB::raw('CHAR_LENGTH(COALESCE(full_text, \'\'))'));
            if ($len > $threshold) {
                return __('Text-heavy image (:n characters of recognised text).', ['n' => $len]);
            }
        }
        $terms = DepthSettings::excludeTerms();
        if ($terms !== []) {
            foreach ($this->recordTermNames((int) $do->object_id) as $name) {
                if (in_array(mb_strtolower($name), $terms, true)) {
                    return __('Excluded as a document (":name").', ['name' => $name]);
                }
            }
        }

        return null;
    }

    /** Document exclusion after an archivist's choice to include the image anyway. */
    public function excluded(object $do, ?object $row): ?string
    {
        if ($row && (int) ($row->include_override ?? 0) === 1 && $this->isImage($do)) {
            return null;
        }

        return $this->documentReason($do);
    }

    /** Why this image may not be sent to the AI gateway, or null when it may. */
    public function sendRefusal(object $do, ?object $row = null): ?string
    {
        if (! DepthSettings::aiEnabled()) {
            return __('Depth maps through AI are switched off.');
        }
        $ioId = (int) $do->object_id;
        if (AiOptOutService::isExcluded($ioId)) {
            return __(AiOptOutService::MESSAGE);
        }
        if (class_exists(\AhgAiCompliance\Services\OversightService::class)
            && app(\AhgAiCompliance\Services\OversightService::class)->isHalted(self::SERVICE)) {
            return __('Depth estimation is halted under the AI oversight policy.');
        }
        if (($why = $this->restriction($ioId)) !== null) {
            return $why;
        }

        return $this->excluded($do, $row);
    }

    /** A restriction that keeps the image from leaving Heratio or from visitors, or null. */
    public function restriction(int $ioId): ?string
    {
        $gate = app(DisclosureGate::class);
        if ($gate->isRestricted($ioId) || DisclosureGate::isWithheld($ioId)) {
            return __('The record is restricted (protocol, rights policy, embargo or classification).');
        }
        if ($gate->hasRedactions($ioId)) {
            return __('The image has redactions.');
        }
        if (class_exists(\AhgPrivacy\Services\FileScreeningGate::class)
            && app(\AhgPrivacy\Services\FileScreeningGate::class)->withholds($ioId)) {
            return __('The files wait for privacy screening.');
        }

        return null;
    }

    /** May the current user see this depth map? $preview lets staff see one that is not accepted yet. */
    public function maySee(object $row, object $do, bool $preview = false): bool
    {
        if ((string) $row->status !== 'ready' || empty($row->rel_path)) {
            return false;
        }
        $user = auth()->user();
        $isAdmin = $user && \AhgCore\Services\AclService::isAdministrator($user);
        if ($preview) {
            return $isAdmin || (MediaProtection::isStaff() && ! app(DisclosureGate::class)->hasRedactions((int) $do->object_id));
        }
        if (! DepthSettings::enabled() || ! $this->shown($row) || $this->excluded($do, $row) !== null) {
            return false;
        }
        if ($isAdmin) {
            return true;
        }
        $ioId = (int) $do->object_id;
        if ($this->restriction($ioId) !== null) {
            return false;
        }

        return MediaProtection::isStaff() || DisclosureGate::isPublished($ioId);
    }

    /** The archivist's review lets the effect show. */
    public function shown(object $row): bool
    {
        $review = (string) $row->review_status;
        if ($review === 'disabled') {
            return false;
        }

        return $review === 'accepted' || ! DepthSettings::requireReview() || (string) $row->source === 'manual';
    }

    /** @return list<string> level of description and genre names of a record */
    private function recordTermNames(int $ioId): array
    {
        try {
            $ids = [];
            $level = DB::table('information_object')->where('id', $ioId)->value('level_of_description_id');
            if ($level) {
                $ids[] = (int) $level;
            }
            if (Schema::hasTable('object_term_relation')) {
                foreach (DB::table('object_term_relation as r')->join('term as t', 't.id', '=', 'r.term_id')
                    ->where('r.object_id', $ioId)->where('t.taxonomy_id', self::GENRE_TAXONOMY)->pluck('t.id') as $id) {
                    $ids[] = (int) $id;
                }
            }

            return $ids === [] ? [] : DB::table('term_i18n')->whereIn('id', $ids)->pluck('name')->filter()->map(fn ($n) => (string) $n)->unique()->values()->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
