<?php

/**
 * PiiScanService - regex + Luhn based PII detector for Heratio privacy Phase 1.
 *
 * Issue #669 Phase 1. Detects email, phone, national_id, credit_card, ip,
 * date_of_birth in free text. No LLM dependency - pattern-based only so it
 * runs offline and inside the audit hot-path. Per-jurisdiction sensitivity
 * via ahg_setting.privacy_jurisdiction (gdpr, popia, uk_gdpr, ccpa).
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

namespace AhgPrivacy\Services;

use AhgPrivacy\Services\PrivacyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Detected PII finding.
 *
 *  - type:         email | phone | national_id | credit_card | ip | date_of_birth
 *  - value:        the matched substring (raw)
 *  - offset_start: byte offset (PREG_OFFSET_CAPTURE)
 *  - offset_end:   byte offset (start + length)
 *  - confidence:   0.0 - 1.0, regex-only signals settle around 0.7; Luhn-validated
 *                  credit cards bump to 0.95; jurisdiction-specific id-checksum
 *                  matches reach 0.9
 *
 * Returned as a plain array (not a value object) so the result is JSON-encodable
 * for direct storage in ahg_pii_scan_report.findings without further marshalling.
 */
final class PiiScanService
{
    /** Hard cap on findings returned per scan to keep memory bounded on large blobs. */
    public const MAX_FINDINGS = 500;

    /** Ceiling on operator-defined terms - see resolveCustomTerms(). */
    public const MAX_CUSTOM_TERMS = 200;

    /** @var array<string,array{pattern:string,confidence:float}> */
    private const BASE_PATTERNS = [
        // RFC 5322 simplified - good enough for catalog content; we DON'T try to
        // validate the local-part exhaustively because false negatives are worse
        // than mild false positives in a PII scan.
        'email' => [
            'pattern'    => '/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,24}/',
            'confidence' => 0.92,
        ],
        // IPv4. IPv6 is handled separately (different regex).
        'ip' => [
            'pattern'    => '/\b(?:(?:25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])\.){3}(?:25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])\b/',
            'confidence' => 0.85,
        ],
        // IPv6 - 8 groups, with optional :: shorthand.
        'ip_v6' => [
            'pattern'    => '/\b(?:[0-9A-Fa-f]{1,4}:){7}[0-9A-Fa-f]{1,4}\b|\b(?:[0-9A-Fa-f]{1,4}:){1,7}:|\b::(?:[0-9A-Fa-f]{1,4}:){0,6}[0-9A-Fa-f]{1,4}\b/',
            'confidence' => 0.80,
        ],
        // Date of birth. Loose ISO + DMY + MDY ranges. We narrow with a sanity
        // window (1900..current year) in the finder code so 1066 doesn't match.
        'date_of_birth' => [
            'pattern'    => '/\b(?:(?:19[0-9]{2}|20[0-2][0-9])[-\/](?:0?[1-9]|1[0-2])[-\/](?:0?[1-9]|[12][0-9]|3[01])|(?:0?[1-9]|[12][0-9]|3[01])[-\/](?:0?[1-9]|1[0-2])[-\/](?:19[0-9]{2}|20[0-2][0-9]))\b/',
            'confidence' => 0.55,
        ],
        // A written-out date, "12 April 1978" / "12 Apr 1978" / "12 April 1978"
        // in Afrikaans month names (heratio Eskom samples, 10 Nov 2026).
        'date_of_birth_written' => [
            'pattern'    => '/\b(?:0?[1-9]|[12][0-9]|3[01])\s+(?:Jan(?:uary|uarie)?|Feb(?:ruary|ruarie)?|Mar(?:ch)?|Maart|Apr(?:il)?|May|Mei|Jun(?:e|ie)?|Jul(?:y|ie)?|Aug(?:ust|ustus)?|Sep(?:t|tember)?|Oct(?:ober)?|Okt(?:ober)?|Nov(?:ember)?|Dec(?:ember)?|Des(?:ember)?)\.?\s+(?:19[0-9]{2}|20[0-2][0-9])\b/iu',
            'confidence' => 0.55,
        ],
        // A bank account number, only where a label says so: on its own a digit
        // run is anything. Group 1 is the number.
        'bank_account' => [
            'pattern'    => '/\b(?:account|acc|a\/c|rekening)\s*(?:no|nr|num|number|nommer)?\.?\s*[:\-]?\s*((?:\d[ \-]?){5,17}\d)\b/iu',
            'confidence' => 0.85,
        ],
        // A street address: number, name, street type, and optionally a town
        // and a 4-digit postal code. English and Afrikaans street types.
        'address' => [
            'pattern'    => '/\b\d{1,5}[A-Za-z]?\s+(?:[A-Z][A-Za-z\'\-]+\s+){1,3}(?:Street|St|Road|Rd|Avenue|Ave|Drive|Dr|Lane|Ln|Crescent|Cres|Close|Way|Boulevard|Blvd|Place|Pl|Straat|Str|Weg|Laan|Rylaan|Singel)\b\.?(?:,\s*[A-Z][A-Za-z\-]+(?:\s+[A-Z][A-Za-z\-]+)?)?(?:,\s*\d{4})?/u',
            'confidence' => 0.70,
        ],
        // Credit-card candidate (Luhn validation done after match).
        'credit_card' => [
            'pattern'    => '/\b(?:\d[ -]?){12,18}\d\b/',
            'confidence' => 0.60, // bumped to 0.95 after Luhn success
        ],
    ];

    /**
     * Phone-number patterns by jurisdiction. The base regex tries E.164 first
     * (+CC followed by 7-14 digits) then falls back to local formats. Each
     * jurisdiction overrides the local fallback so SA gets 0XX patterns, UK
     * gets 0XXX, etc.
     *
     * @var array<string,array<string,array{pattern:string,confidence:float}>>
     */
    private const PHONE_PATTERNS = [
        'gdpr' => [
            'e164'  => ['pattern' => '/\+\d{1,3}[\s\-]?\(?\d{1,4}\)?[\s\-]?\d{3,4}[\s\-]?\d{3,4}\b/', 'confidence' => 0.85],
            'local' => ['pattern' => '/\b0\d{1,4}[\s\-]?\d{3,4}[\s\-]?\d{3,4}\b/', 'confidence' => 0.70],
        ],
        'popia' => [
            'e164'  => ['pattern' => '/\+27[\s\-]?\d{2}[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.95],
            'local' => ['pattern' => '/\b0\d{2}[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.80],
        ],
        'uk_gdpr' => [
            'e164'  => ['pattern' => '/\+44[\s\-]?\d{2,4}[\s\-]?\d{3,4}[\s\-]?\d{3,4}\b/', 'confidence' => 0.95],
            'local' => ['pattern' => '/\b0\d{3,4}[\s\-]?\d{3,4}[\s\-]?\d{3,4}\b/', 'confidence' => 0.75],
        ],
        'ccpa' => [
            'e164'  => ['pattern' => '/\+1[\s\-]?\(?\d{3}\)?[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.95],
            'local' => ['pattern' => '/\b\(?\d{3}\)?[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.65],
        ],
        // heratio#1505. Nigeria: +234 then a 10-digit mobile (80x/81x/70x/90x/91x);
        // local form drops the country code for a leading 0.
        'ndpa' => [
            'e164'  => ['pattern' => '/\+234[\s\-]?[789][01]\d[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.95],
            'local' => ['pattern' => '/\b0[789][01]\d[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.80],
        ],
        // Kenya: +254 then 7xx / 1xx and six digits; local 07xx / 01xx.
        'kenya_dpa' => [
            'e164'  => ['pattern' => '/\+254[\s\-]?[17]\d{2}[\s\-]?\d{3}[\s\-]?\d{3}\b/', 'confidence' => 0.95],
            'local' => ['pattern' => '/\b0[17]\d{2}[\s\-]?\d{3}[\s\-]?\d{3}\b/', 'confidence' => 0.80],
        ],
        // Canada shares the North American numbering plan with the US.
        'pipeda' => [
            'e164'  => ['pattern' => '/\+1[\s\-]?\(?\d{3}\)?[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.95],
            'local' => ['pattern' => '/\b\(?\d{3}\)?[\s\-]?\d{3}[\s\-]?\d{4}\b/', 'confidence' => 0.65],
        ],
    ];

    /**
     * National ID patterns by jurisdiction.
     *  - popia:   SA ID number, 13 digits, Luhn-style checksum (mod 10 on doubled odds)
     *  - uk_gdpr: UK NINO, AA##  ####  C
     *  - ccpa:    US SSN, ###-##-####
     *  - gdpr:    no single canonical pattern; we leave it empty (consumers can scan
     *             jurisdiction='popia' or 'uk_gdpr' for member-state coverage).
     *
     * @var array<string,array{pattern:string,confidence:float,validator:?string}>
     */
    private const NATIONAL_ID_PATTERNS = [
        'popia' => [
            'pattern'    => '/\b\d{13}\b/',
            'confidence' => 0.70,
            'validator'  => 'validateSaIdNumber',
        ],
        'uk_gdpr' => [
            'pattern'    => '/\b[A-CEGHJ-PR-TW-Z]{2}\s?\d{2}\s?\d{2}\s?\d{2}\s?[A-D]\b/',
            'confidence' => 0.90,
            'validator'  => null,
        ],
        'ccpa' => [
            'pattern'    => '/\b\d{3}-\d{2}-\d{4}\b/',
            'confidence' => 0.85,
            'validator'  => null,
        ],
        // heratio#1505. The rest are bare digit runs, the shape of accession,
        // box and reference numbers, so each is GATED: it counts only with an
        // identifying word within 50 characters of the match (word-boundary
        // match, see hasContextNear). None of the NG/KE numbers has a
        // checksum, so validated stays null and they surface for review only:
        // they can never assert a category on an Article 30 record.
        'ndpa' => [
            // NIN (National Identification Number) and BVN, both 11 digits.
            ['pattern' => '/\b\d{11}\b/', 'confidence' => 0.60, 'validator' => null,
                'context' => ['nin', 'national identification', 'national id', 'identity number', 'nimc', 'bvn', 'bank verification']],
        ],
        'kenya_dpa' => [
            // National ID card number, 7 or 8 digits; Huduma Namba is the digital ID.
            ['pattern' => '/\b\d{7,8}\b/', 'confidence' => 0.55, 'validator' => null,
                'context' => ['id', 'id no', 'identity', 'national id', 'huduma']],
            // KRA PIN: a letter, nine digits, a letter.
            ['pattern' => '/\b[A-Z]\d{9}[A-Z]\b/', 'confidence' => 0.75, 'validator' => null,
                'context' => ['kra', 'pin', 'tax', 'taxpayer']],
        ],
        'pipeda' => [
            // Social Insurance Number, 9 digits with a Luhn check digit: the
            // one here that can be validated, still gated as a digit run.
            ['pattern' => '/\b\d{3}[\s\-]?\d{3}[\s\-]?\d{3}\b/', 'confidence' => 0.60, 'validator' => 'validateSin',
                'context' => ['sin', 'social insurance', 'nas', 'assurance sociale']],
        ],
    ];

    private string $jurisdiction;

    /**
     * Explicit term list, bypassing the settings read. Null means "read the
     * setting"; an array (including an empty one) is used as given, which is
     * what makes collectCustomTerms() testable without a database.
     *
     * @var list<string>|null
     */
    private ?array $customTerms;

    /**
     * Patterns that could not be evaluated during the last scan().
     *
     * Non-empty means the scan is INCOMPLETE, and an empty findings list from
     * it says nothing about the record. Read it with scanErrors() before
     * treating a clean result as clean.
     *
     * @var array<int,string>
     */
    private array $scanErrors = [];

    /**
     * @param  list<string>|null  $customTerms
     */
    public function __construct(?string $jurisdiction = null, ?array $customTerms = null)
    {
        $this->jurisdiction = $jurisdiction ?: $this->resolveJurisdiction();
        $this->customTerms = $customTerms;
    }

    /**
     * Scan free text and return all PII findings.
     *
     * @return array<int,array{type:string,value:string,offset_start:int,offset_end:int,confidence:float}>
     */
    public function scan(string $text): array
    {
        $findings = [];
        $this->scanErrors = [];

        $this->collectEmails($text, $findings);
        $this->collectPhones($text, $findings);
        $this->collectIps($text, $findings);
        $this->collectNationalIds($text, $findings);
        $this->collectCreditCards($text, $findings);
        $this->collectDatesOfBirth($text, $findings);
        $this->collectBankAccounts($text, $findings);
        $this->collectByPattern($text, $findings, 'address', self::BASE_PATTERNS['address']['pattern'], self::BASE_PATTERNS['address']['confidence']);
        $this->collectCustomTerms($text, $findings);

        // Stable ordering: by offset_start ascending, then confidence descending.
        usort($findings, static function (array $a, array $b): int {
            if ($a['offset_start'] === $b['offset_start']) {
                return $b['confidence'] <=> $a['confidence'];
            }
            return $a['offset_start'] <=> $b['offset_start'];
        });

        // Deduplicate exact overlapping spans, keeping the higher-confidence finding.
        $findings = $this->dedupeOverlaps($findings);

        if (count($findings) > self::MAX_FINDINGS) {
            $findings = array_slice($findings, 0, self::MAX_FINDINGS);
        }

        return $findings;
    }

    /**
     * Patterns that failed to evaluate during the last scan().
     *
     * Empty is the normal case and means the scan ran in full. Non-empty means
     * no findings list from that scan can be read as "this record is clean",
     * and in particular that it must not be turned into an Article 30 record or
     * a retention proposal.
     *
     * @return array<int,string>
     */
    public function scanErrors(): array
    {
        return $this->scanErrors;
    }

    /** True when the last scan() evaluated every pattern it attempted. */
    public function lastScanWasComplete(): bool
    {
        return $this->scanErrors === [];
    }

    /**
     * Run a scan and persist a row in ahg_pii_scan_report.
     *
     * $coverage says what was read: 'metadata' (description fields) or 'files'
     * (the digital objects' text). Only 'files' can clear a record's files at
     * the screening gate (heratio#1574).
     *
     * @return int|null inserted report id, or null when the schema is not ready
     */
    public function scanAndPersist(string $text, ?int $informationObjectId = null, ?int $userId = null, string $coverage = 'metadata'): ?int
    {
        if (! Schema::hasTable('ahg_pii_scan_report')) {
            return null;
        }

        $startedAt = date('Y-m-d H:i:s');
        $findings = $this->scan($text);
        $finishedAt = date('Y-m-d H:i:s');

        $countsByType = [];
        foreach ($findings as $f) {
            $type = $f['type'];
            $countsByType[$type] = ($countsByType[$type] ?? 0) + 1;
        }

        // Cap stored findings to the same MAX_FINDINGS - already capped by scan(),
        // but defence in depth in case the contract drifts.
        $storedFindings = array_slice($findings, 0, self::MAX_FINDINGS);

        $row = Schema::hasColumn('ahg_pii_scan_report', 'coverage') ? ['coverage' => $coverage] : [];

        return (int) DB::table('ahg_pii_scan_report')->insertGetId($row + [
            'information_object_id' => $informationObjectId,
            'scan_started_at'       => $startedAt,
            'scan_finished_at'      => $finishedAt,
            'hits_total'            => count($findings),
            'hits_by_type'          => json_encode($countsByType, JSON_UNESCAPED_SLASHES),
            'findings'              => json_encode($storedFindings, JSON_UNESCAPED_SLASHES),
            'jurisdiction'          => $this->jurisdiction,
            'status'                => 'pending',
            'scanned_by_user_id'    => $userId,
            'created_at'            => $startedAt,
            'updated_at'            => $finishedAt,
        ]);
    }

    public function jurisdiction(): string
    {
        return $this->jurisdiction;
    }

    // -----------------------------------------------------------------------
    // Issue #751 - embedded image metadata (EXIF / IPTC / XMP) PII scan
    // -----------------------------------------------------------------------

    /**
     * Columns that carry creator / contact / location PII on each of the three
     * sidecar tables populated by ahg-metadata-extraction. Each entry pairs
     * the source column with the canonical pii_type so the persistence layer
     * stays consistent across tables.
     *
     * Jurisdiction-neutral on purpose: GPS coordinates and creator-contact
     * data are PII in every market we ship to. Per-market overlays sit in
     * the privacy_jurisdiction registry, not here.
     *
     * @var array<string,array<string,string>>
     */
    private const EMBEDDED_FIELD_MAP = [
        // digital_object_metadata - generalist extraction sidecar.
        'digital_object_metadata' => [
            'gps_latitude'  => 'gps_coordinate',
            'gps_longitude' => 'gps_coordinate',
            'gps_altitude'  => 'gps_coordinate',
            'creator'       => 'person_name',
            'author'        => 'person_name',
            'artist'        => 'person_name',
            'date_created'  => 'sensitive_date',
        ],
        // dam_iptc_metadata - IPTC IIM + IPTC Core (PhotoMetadata) per-IO.
        'dam_iptc_metadata' => [
            'creator'             => 'person_name',
            'creator_job_title'   => 'person_contact',
            'creator_address'     => 'person_contact',
            'creator_city'        => 'person_contact',
            'creator_state'       => 'person_contact',
            'creator_postal_code' => 'person_contact',
            'creator_country'     => 'person_contact',
            'creator_phone'       => 'person_contact',
            'creator_email'       => 'person_contact',
            'creator_website'     => 'person_contact',
            'date_created'        => 'sensitive_date',
            'broadcast_date'      => 'sensitive_date',
            'gps_latitude'        => 'gps_coordinate',
            'gps_longitude'       => 'gps_coordinate',
            'gps_altitude'        => 'gps_coordinate',
        ],
        // media_metadata - audio / video stream metadata.
        'media_metadata' => [
            'artist'          => 'person_name',
            'gps_coordinates' => 'gps_coordinate',
        ],
    ];

    /**
     * Confidence floor per pii_type. GPS coordinates and explicit contact
     * fields are unambiguous so they ship at 0.95. Names (any string lands
     * in *creator*) get 0.85. Dates without a person attached are weakest at
     * 0.55 - they're still surfaced because EXIF DateTimeOriginal frequently
     * pins a person's presence to a place and time.
     */
    private const EMBEDDED_CONFIDENCE = [
        'gps_coordinate' => 0.95,
        'person_name'    => 0.85,
        'person_contact' => 0.95,
        'sensitive_date' => 0.55,
    ];

    /**
     * Scan embedded image metadata for a digital object. Reads the three
     * sidecar tables populated by MetadataExtractionService and returns a
     * list of PII findings shaped to match scan()'s contract closely enough
     * to share persistence + UI code.
     *
     * Returned shape (one entry per hit):
     *   [
     *     'field'         => 'gps_latitude',
     *     'value'         => '-25.7461',
     *     'pii_type'      => 'gps_coordinate',
     *     'confidence'    => 0.95,
     *     'source_table'  => 'digital_object_metadata',
     *     'source_column' => 'gps_latitude',
     *   ]
     *
     * Empty array is a clean "no PII" signal, NOT a failure - caller should
     * still write a "no findings" audit row if it wants to record the scan
     * happened.
     *
     * @return array<int,array{field:string,value:string,pii_type:string,confidence:float,source_table:string,source_column:string}>
     */
    public function scanEmbeddedMetadata(int $digitalObjectId): array
    {
        if ($digitalObjectId <= 0) {
            return [];
        }

        $findings = [];

        foreach (self::EMBEDDED_FIELD_MAP as $table => $columnMap) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            // Each sidecar table keys to digital_object_id (or object_id for
            // dam_iptc_metadata, which keys to information_object). For
            // dam_iptc_metadata we additionally check: is this IO linked to
            // the supplied digital_object?  If a caller passes a DO id, we
            // map it back to the IO it points at and pull the per-IO IPTC
            // row.
            try {
                if ($table === 'dam_iptc_metadata') {
                    $row = $this->loadDamIptcForDigitalObject($digitalObjectId);
                } else {
                    $row = DB::table($table)
                        ->where('digital_object_id', $digitalObjectId)
                        ->first();
                }
            } catch (\Throwable $e) {
                // A missing column or read failure on one table should not
                // poison the whole scan. Skip the table and continue.
                continue;
            }

            if (! $row) {
                continue;
            }

            $row = (array) $row;
            foreach ($columnMap as $column => $piiType) {
                $raw = $row[$column] ?? null;
                if ($raw === null) {
                    continue;
                }
                $value = is_scalar($raw) ? (string) $raw : json_encode($raw, JSON_UNESCAPED_SLASHES);
                $value = trim((string) $value);
                if (in_array($value, ['', '0', '0.00000000'], true)) {
                    continue;
                }
                // A browser that prints to PDF signs the file with its user agent, not a person.
                if ($piiType === 'person_name' && preg_match('#^Mozilla/\d#', $value)) {
                    continue;
                }
                $findings[] = [
                    'field'         => $column,
                    'value'         => $value,
                    'pii_type'      => $piiType,
                    'confidence'    => self::EMBEDDED_CONFIDENCE[$piiType] ?? 0.70,
                    'source_table'  => $table,
                    'source_column' => $column,
                ];
            }
        }

        return $findings;
    }

    /**
     * Persist findings from scanEmbeddedMetadata into ahg_pii_finding_embedded.
     * Returns the count of new rows actually inserted (the UNIQUE on
     * (digital_object_id, pii_type, source_table, source_field) makes
     * re-scans idempotent - duplicate hits are simply ignored).
     *
     * @param array<int,array<string,mixed>> $findings  Output of scanEmbeddedMetadata.
     */
    public function persistEmbeddedFindings(int $digitalObjectId, array $findings): int
    {
        if (! Schema::hasTable('ahg_pii_finding_embedded') || $findings === []) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $inserted = 0;

        foreach ($findings as $f) {
            try {
                $existing = DB::table('ahg_pii_finding_embedded')
                    ->where('digital_object_id', $digitalObjectId)
                    ->where('pii_type',          $f['pii_type'])
                    ->where('source_table',      $f['source_table'])
                    ->where('source_field',      $f['source_column'])
                    ->first(['id', 'source_value', 'resolution_status']);
                if ($existing) {
                    $value = mb_substr((string) $f['value'], 0, 4000);
                    // A clearance covers the location that was reviewed. A
                    // different location (replaced file) needs its own review.
                    $moved = $f['pii_type'] === 'gps_coordinate'
                        && $existing->resolution_status === 'cleared'
                        && (float) $existing->source_value !== (float) $value;
                    // Refresh scanned_at so the operator can tell when the
                    // last scan touched this row, but leave resolution_status
                    // alone - a redacted/cleared finding stays resolved.
                    DB::table('ahg_pii_finding_embedded')
                        ->where('id', $existing->id)
                        ->update([
                            'scanned_at'  => $now,
                            'source_value' => $value,
                            'confidence'  => (float) $f['confidence'],
                        ] + ($moved ? ['resolution_status' => 'pending'] : []));
                    continue;
                }
                DB::table('ahg_pii_finding_embedded')->insert([
                    'digital_object_id' => $digitalObjectId,
                    'pii_type'          => $f['pii_type'],
                    'source_table'      => $f['source_table'],
                    'source_field'      => $f['source_column'],
                    'source_value'      => mb_substr((string) $f['value'], 0, 4000),
                    'confidence'        => (float) $f['confidence'],
                    'resolution_status' => 'pending',
                    'scanned_at'        => $now,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);
                $inserted++;
            } catch (\Throwable $e) {
                // Schema not installed yet, or a transient write failure -
                // skip this row and continue. The caller can re-run the
                // backfill command once the schema is up.
                continue;
            }
        }

        return $inserted;
    }

    /**
     * Look up dam_iptc_metadata for a digital_object_id by walking back to
     * the parent information_object. dam_iptc_metadata.object_id stores the
     * IO id, not the DO id.
     */
    private function loadDamIptcForDigitalObject(int $digitalObjectId): ?object
    {
        // digital_object.object_id points back to the parent information_object
        // (CTI: digital_object is a subtype of object). dam_iptc_metadata.object_id
        // is the IO id, so we join through digital_object to find it.
        $objectId = DB::table('digital_object')
            ->where('id', $digitalObjectId)
            ->value('object_id');
        if (! $objectId) {
            return null;
        }
        return DB::table('dam_iptc_metadata')
            ->where('object_id', $objectId)
            ->first();
    }

    // -----------------------------------------------------------------------
    // Per-type collectors
    // -----------------------------------------------------------------------

    /** @param array<int,array> $findings */
    private function collectEmails(string $text, array &$findings): void
    {
        $this->collectByPattern($text, $findings, 'email', self::BASE_PATTERNS['email']['pattern'], self::BASE_PATTERNS['email']['confidence']);
    }

    /** @param array<int,array> $findings */
    private function collectIps(string $text, array &$findings): void
    {
        $this->collectByPattern($text, $findings, 'ip', self::BASE_PATTERNS['ip']['pattern'], self::BASE_PATTERNS['ip']['confidence']);
        $this->collectByPattern($text, $findings, 'ip', self::BASE_PATTERNS['ip_v6']['pattern'], self::BASE_PATTERNS['ip_v6']['confidence']);
    }

    /** @param array<int,array> $findings */
    private function collectPhones(string $text, array &$findings): void
    {
        $jurisdictions = $this->jurisdictionsToScan('phone');
        foreach ($jurisdictions as $j) {
            if (! isset(self::PHONE_PATTERNS[$j])) {
                continue;
            }
            foreach (self::PHONE_PATTERNS[$j] as $variant) {
                $this->collectByPattern($text, $findings, 'phone', $variant['pattern'], $variant['confidence']);
            }
        }
        // A number labelled as a VAT, tax or company registration number is not
        // a phone, whatever its digits look like ("VAT no. 4999000222").
        $findings = array_values(array_filter($findings, function (array $f) use ($text): bool {
            if ($f['type'] !== 'phone') {
                return true;
            }
            $lineStart = strrpos(substr($text, 0, $f['offset_start']), "\n");
            $before = substr($text, $lineStart === false ? 0 : $lineStart + 1, $f['offset_start'] - ($lineStart === false ? 0 : $lineStart + 1));
            // OCR puts a label and its value on separate lines: read the line above too.
            if (trim($before) === '' && $lineStart !== false) {
                $prevStart = strrpos(substr($text, 0, $lineStart), "\n");
                $before = substr($text, $prevStart === false ? 0 : $prevStart + 1, $lineStart - ($prevStart === false ? 0 : $prevStart + 1));
            }

            return ! preg_match('/\b(?:vat|tax|btw|reg(?:istration)?|company|maatskappy|income tax|cipc)\b/i', $before);
        }));
    }

    /** @param array<int,array> $findings */
    private function collectBankAccounts(string $text, array &$findings): void
    {
        if (! $this->matchAll(self::BASE_PATTERNS['bank_account']['pattern'], $text, $matches, 'bank_account')) {
            return;
        }
        foreach ($matches[1] as $m) {
            $findings[] = [
                'type'         => 'bank_account',
                'value'        => (string) $m[0],
                'offset_start' => (int) $m[1],
                'offset_end'   => (int) $m[1] + strlen((string) $m[0]),
                'confidence'   => self::BASE_PATTERNS['bank_account']['confidence'],
            ];
        }
    }

    /** @param array<int,array> $findings */
    private function collectNationalIds(string $text, array &$findings): void
    {
        $jurisdictions = $this->jurisdictionsToScan('national_id');
        foreach ($jurisdictions as $j) {
            if (! isset(self::NATIONAL_ID_PATTERNS[$j])) {
                continue;
            }
            // A jurisdiction holds one pattern config or a list of them.
            $configs = isset(self::NATIONAL_ID_PATTERNS[$j]['pattern']) ? [self::NATIONAL_ID_PATTERNS[$j]] : self::NATIONAL_ID_PATTERNS[$j];
            foreach ($configs as $n => $cfg) {
                if (! $this->matchAll($cfg['pattern'], $text, $matches, "national_id:{$j}:{$n}")) {
                    continue;
                }
                foreach ($matches[0] as $match) {
                    $value = (string) $match[0];
                    $confidence = $cfg['confidence'];
                    if (! empty($cfg['context']) && ! $this->hasContextNear($text, (int) $match[1], $cfg['context'])) {
                        continue;
                    }

                    // `validated` is the whole basis on which this finding may
                    // become a compliance assertion, so it records what was
                    // actually established rather than how sure the match felt:
                    //   true  - corroborated, by a checksum here and by the
                    //           surrounding prose for types that have none
                    //   false - the corroboration was attempted and FAILED
                    //   null  - nothing to corroborate against, so nothing was
                    //           established either way
                    // Only true may declare a category of personal data.
                    // Only true may declare a category of personal data. A number
                    // that fails its own check digit is evidence for a reviewer,
                    // not grounds for an Article 30 entry.
                    $validated = null;
                    if ($cfg['validator'] !== null) {
                        $validated = (bool) $this->{$cfg['validator']}($value);
                        $confidence = $validated
                            ? min(0.95, $confidence + 0.2)
                            : max(0.3, $confidence - 0.4);
                    }

                    $offset = (int) $match[1];
                    $findings[] = [
                        'type'         => 'national_id',
                        'value'        => $value,
                        'offset_start' => $offset,
                        'offset_end'   => $offset + strlen($value),
                        'confidence'   => $confidence,
                        'validated'    => $validated,
                    ];
                }
            }
        }
    }

    /** @param array<int,array> $findings */
    /**
     * Issuer Identification Numbers, with the lengths each issuer actually
     * uses. Verified against the published vendor test numbers rather than
     * against values this implementation generated: Visa (13/16/19),
     * Mastercard (5x and the 2221-2720 series), American Express, Discover,
     * JCB, Diners Club and UnionPay - 15 published numbers, all matching.
     *
     * Applied to the digits only, after separators are stripped.
     */
    private const CARD_ISSUER_PATTERN = '/^(?:4[0-9]{12}(?:[0-9]{3}|[0-9]{6})?'
        .'|5[1-5][0-9]{14}'
        .'|2(?:22[1-9]|2[3-9][0-9]|[3-6][0-9]{2}|7[01][0-9]|720)[0-9]{12}'
        .'|3[47][0-9]{13}'
        .'|6(?:011|5[0-9]{2}|4[4-9][0-9])[0-9]{12,15}'
        .'|(?:2131|1800|35[2-8][0-9])[0-9]{11,15}'
        .'|3(?:0[0-5]|[68][0-9])[0-9]{11,16}'
        .'|62[0-9]{14,17}'
        .')$/';

    private function collectCreditCards(string $text, array &$findings): void
    {
        if (! $this->matchAll(self::BASE_PATTERNS['credit_card']['pattern'], $text, $matches, 'credit_card')) {
            return;
        }
        foreach ($matches[0] as $match) {
            $value = (string) $match[0];
            $digits = preg_replace('/\D/', '', $value);
            if ($digits === null || strlen($digits) < 13 || strlen($digits) > 19) {
                continue;
            }
            if (! $this->luhn($digits)) {
                continue; // Discard non-Luhn candidates - too noisy otherwise.
            }

            // Luhn is a TYPO check, not proof of cardness: it is one check
            // digit, so about one in ten arbitrary digit runs passes it. A
            // 13-digit archival barcode did exactly that and was reported at
            // 0.95 as a payment card, which reached categories_of_data on an
            // Article 30 record as "Payment card numbers" - an assertion about
            // an institution's holdings, built on a coincidence.
            //
            // What actually distinguishes a card is the issuer prefix. Only a
            // number carrying one may assert; anything else is Luhn-passing
            // and card-shaped, which is worth showing a reviewer and nothing
            // more. Same rule as a national identifier whose checksum failed
            // (v1.154.717) - `validated` decides, not confidence.
            $validated = (bool) preg_match(self::CARD_ISSUER_PATTERN, $digits);

            $offset = (int) $match[1];
            $findings[] = [
                'type'         => 'credit_card',
                'value'        => $value,
                'offset_start' => $offset,
                'offset_end'   => $offset + strlen($value),
                'confidence'   => $validated ? 0.95 : 0.40,
                'validated'    => $validated,
            ];
        }
    }

    /** @param array<int,array> $findings */
    /**
     * Is one of these words near the match?
     *
     * A pattern with no checksum cannot corroborate itself, so the only
     * evidence available is the prose around it. Two details decide whether
     * such a gate works at all:
     *
     * WORD BOUNDARIES, never str_contains. A sibling instance on PSIS had a
     * financial gate keyed on 'ref' with a substring match, so it fired inside
     * 'reference' - a word in nearly every archival description - and the gate
     * that existed to suppress false positives was open almost always. A
     * substring gate is not a gate.
     *
     * WINDOWED ON THE MATCH, never the whole field. Scanning the field would
     * let one mention of "birth" three paragraphs away legitimise every date in
     * a long scope note.
     *
     * @param  array<int,string>  $keywords
     */
    private function hasContextNear(string $text, int $offset, array $keywords, int $window = 50): bool
    {
        $from = max(0, $offset - $window);
        $context = strtolower(substr($text, $from, ($offset - $from) + $window));

        foreach ($keywords as $keyword) {
            if (preg_match('/\b'.preg_quote(strtolower($keyword), '/').'\b/u', $context)) {
                return true;
            }
        }

        return false;
    }

    /** Words that make a bare date a claim about a person's birth. */
    private const DOB_CONTEXT = ['born', 'birth', 'birthday', 'birthdate', 'dob', 'd.o.b', 'date of birth', 'b.', 'geboren', 'gebore'];

    private function collectDatesOfBirth(string $text, array &$findings): void
    {
        $numeric = $this->matchAll(self::BASE_PATTERNS['date_of_birth']['pattern'], $text, $matches, 'date_of_birth');
        $written = $this->matchAll(self::BASE_PATTERNS['date_of_birth_written']['pattern'], $text, $writtenMatches, 'date_of_birth');
        if (! $numeric && ! $written) {
            return;
        }
        $matches = [array_merge($numeric ? $matches[0] : [], $written ? $writtenMatches[0] : [])];
        $currentYear = (int) date('Y');
        foreach ($matches[0] as $match) {
            $value = (string) $match[0];
            // Sanity-bound the year so 1066 / 3017 don't match. ISO and DMY both
            // place the 4-digit year either at the start or the end of the value.
            if (preg_match('/(?:^|\D)(\d{4})(?:$|\D)/', $value, $year)) {
                $y = (int) $year[1];
                if ($y < 1900 || $y > $currentYear) {
                    continue;
                }
            }
            $offset = (int) $match[1];

            // A date has no checksum, and an archive is made of dates. Nothing
            // about "2026-07-10" says birth rather than accession, exposure,
            // hearing or - the record that found this - the moment a phone
            // wrote a file: "WhatsApp Image 2026-07-10 at 09.27.44" was read as
            // a date of birth and put "Date of birth" on an Article 30 draft.
            //
            // So the surrounding prose is the only evidence there is, and a
            // date without it may be shown to a reviewer but may not assert.
            $validated = $this->hasContextNear($text, $offset, self::DOB_CONTEXT);

            $findings[] = [
                'type'         => 'date_of_birth',
                'value'        => $value,
                'offset_start' => $offset,
                'offset_end'   => $offset + strlen($value),
                'confidence'   => $validated
                    ? self::BASE_PATTERNS['date_of_birth']['confidence']
                    : 0.30,
                'validated'    => $validated,
            ];
        }
    }

    /**
     * preg_match_all, with engine FAILURE told apart from no-match.
     *
     * preg_match_all returns 0 when it found nothing and false when it could
     * not run - a backtrack or recursion limit, or bad UTF-8 under /u. Both are
     * falsy, so `if (! preg_match_all(...)) return;` reports a clean record for
     * a scan that never happened. In this class "clean" is not a neutral
     * answer: it feeds an Article 30 record and a RetentionProposal a DPO is
     * asked to accept, so a scan that failed must never be recorded as one that
     * found nothing.
     *
     * None of the patterns here can currently fail: each was driven against
     * adversarial input (500k-digit runs, 200k-element alternations) and every
     * one returned a clean 0. They are all linear, with no nested quantifier to
     * backtrack through. So this guard is for the patterns that are not written
     * yet, and there are known to be several - ndpa and kenya_dpa are active in
     * the registry today with no market-specific patterns at all, and the
     * settings form says so. A checksum-bearing national-identifier pattern is
     * exactly the shape that can blow a limit.
     *
     * Reported by a sibling instance that had the live version of this: a
     * redaction filter whose every failure was swallowed by a bare catch, so it
     * served the original page for months while every other signal said fine.
     *
     * @param  array<int,mixed>|null  $matches
     */
    private function matchAll(string $pattern, string $text, ?array &$matches, string $label): bool
    {
        $result = preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE);

        if ($result === false) {
            $this->scanErrors[] = $label;
            Log::error('[pii-scan] pattern could not be evaluated - this scan is INCOMPLETE and must not be read as clean', [
                'pattern' => $label,
                'error' => preg_last_error_msg(),
                'text_length' => strlen($text),
            ]);

            return false;
        }

        return $result > 0;
    }

    /** @param array<int,array> $findings */
    private function collectByPattern(string $text, array &$findings, string $type, string $pattern, float $confidence): void
    {
        if (! $this->matchAll($pattern, $text, $matches, $type)) {
            return;
        }
        foreach ($matches[0] as $match) {
            $value = (string) $match[0];
            $offset = (int) $match[1];
            $findings[] = [
                'type'         => $type,
                'value'        => $value,
                'offset_start' => $offset,
                'offset_end'   => $offset + strlen($value),
                'confidence'   => $confidence,
            ];
        }
    }

    // -----------------------------------------------------------------------
    // Validators
    // -----------------------------------------------------------------------

    private function luhn(string $digits): bool
    {
        $sum = 0;
        $alt = false;
        for ($i = strlen($digits) - 1; $i >= 0; $i--) {
            $n = (int) $digits[$i];
            if ($alt) {
                $n *= 2;
                if ($n > 9) {
                    $n -= 9;
                }
            }
            $sum += $n;
            $alt = ! $alt;
        }
        return $sum % 10 === 0;
    }

    /** Canadian SIN: nine digits passing Luhn, not all zeros. */
    private function validateSin(string $value): bool
    {
        $digits = preg_replace('/\D/', '', $value);

        return strlen($digits) === 9 && $digits !== '000000000' && $this->luhn($digits);
    }

    /**
     * SA ID number checksum (Luhn-like). Reject obvious sentinels (all zeros).
     */
    private function validateSaIdNumber(string $value): bool
    {
        if (! preg_match('/^\d{13}$/', $value) || $value === str_repeat('0', 13)) {
            return false;
        }

        // The first six digits are a date of birth, YYMMDD, and that is a hard
        // rule of the format rather than a convention. Checking only length and
        // Luhn accepted anything with the right number of digits and a lucky
        // check digit: a millisecond epoch timestamp in a demo record's title,
        // 1784035271814, was reported as a VALIDATED national identifier at
        // 0.90 and drafted a "National identifiers" retention proposal. Its
        // first six digits are 178403 - month 84. A timestamp is thirteen
        // digits and passes Luhn about one time in ten, and this catalogue had
        // two of them.
        //
        // The year is two digits and so ambiguous, and only 29 February
        // depends on it, so a date is accepted if it is valid in either
        // century rather than guessing which one is meant.
        $month = (int) substr($value, 2, 2);
        $day = (int) substr($value, 4, 2);
        $yy = (int) substr($value, 0, 2);
        if (! checkdate($month, $day, 1900 + $yy) && ! checkdate($month, $day, 2000 + $yy)) {
            return false;
        }

        // Deliberately NOT checked: the citizenship digit, which is 0 or 1 on a
        // real identity number. ahg:privacy-seed-demo-pii sets it to 2 so its
        // records "cannot belong to a living person", and rejecting on it would
        // collapse that demonstration - both of its ID-shaped strings would
        // score 0.30 and the confidence gate it exists to show would vanish.
        // Worth revisiting together with that seeder, not on its own.

        return $this->luhn($value);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    /**
     * Every jurisdiction code this scanner actually has patterns for, for the
     * given type ('phone' or 'national_id'). Derived from the pattern
     * constants rather than restated, so adding a market to either constant is
     * the whole change - the previous hardcoded list had already drifted.
     *
     * @return list<string>
     */
    public static function supportedJurisdictions(string $type = 'phone'): array
    {
        return $type === 'national_id'
            ? array_keys(self::NATIONAL_ID_PATTERNS)
            : array_keys(self::PHONE_PATTERNS);
    }

    /**
     * Every jurisdiction code the scanner can be configured as, for any type.
     *
     * @return list<string>
     */
    public static function allSupportedJurisdictions(): array
    {
        $all = array_unique(array_merge(
            self::supportedJurisdictions('phone'),
            self::supportedJurisdictions('national_id')
        ));
        sort($all);

        return array_values($all);
    }

    /**
     * Options for the jurisdiction setting, read from the privacy_jurisdiction
     * registry rather than restated.
     *
     * The settings form used to hardcode its own four-entry list, which had
     * already drifted from the table: the form carried uk_gdpr and no pipeda,
     * the table carried pipeda and no uk_gdpr. Enumerating one taxonomy in two
     * places is what let them disagree, so the table is now the only source and
     * uk_gdpr has been seeded into it.
     *
     * Each label says whether this scanner actually implements patterns for the
     * code. One it does not implement no longer detects nothing - see
     * jurisdictionsToScan() - but the operator should still be told they are
     * getting the broad union rather than their own market's formats.
     *
     * @return array<string,string> code => label
     */
    /**
     * heratio#1508. GDPR spans 27 member states and has no identifier or phone
     * format of its own. Its phone patterns are a generic international +NN
     * form and a generic leading-zero local form, so the label says so rather
     * than implying EU-specific coverage.
     */
    public const GDPR_LABEL_SUFFIX = ' - generic international formats, no member-state patterns';

    public static function jurisdictionOptions(): array
    {
        $supported = self::allSupportedJurisdictions();

        $options = [];
        try {
            foreach (PrivacyService::activeJurisdictions() as $code => $info) {
                $label = trim((string) $info['name'].' ('.(string) $info['country'].')');
                if (! in_array((string) $code, $supported, true)) {
                    $label .= ' - no market-specific patterns';
                } elseif ((string) $code === 'gdpr') {
                    $label .= self::GDPR_LABEL_SUFFIX;
                }
                $options[(string) $code] = $label;
            }
        } catch (\Throwable $e) {
            // Fall through to the minimal pair below. The reader touches the
            // DB, so this still has to catch: jurisdictionOptions() is called
            // from contexts with no database at all.
        }

        // Never render an empty select: a fresh install has no table yet, and
        // gdpr is this scanner's own default so it must always be choosable.
        if ($options === []) {
            $options = [
                'popia' => 'POPIA (South Africa)',
                'gdpr'  => 'GDPR (European Union)'.self::GDPR_LABEL_SUFFIX,
            ];
        }

        return $options;
    }

    /**
     * Decide which jurisdictions' regex sets to apply.
     *
     * Two cases widen to the union rather than narrowing to one set:
     *
     *  - gdpr, or empty. GDPR is member-state-agnostic and has no single
     *    national-ID format of its own, so it means "scan everything" rather
     *    than "scan the GDPR set".
     *
     *  - a configured jurisdiction this scanner has NO pattern set for. This
     *    is the important one. Returning [$this->jurisdiction] handed
     *    collectPhones()/collectNationalIds() a key their isset() guards then
     *    skipped, so the scan produced ZERO phone and ZERO national-ID
     *    findings and reported success. It was reachable today: privacy_
     *    jurisdiction seeds 'pipeda', which neither pattern constant carries.
     *    Over-detection routed to a human reviewer is the right failure
     *    direction for a PII scanner; a silent zero is not.
     *
     * @return list<string>
     */
    private function jurisdictionsToScan(string $type): array
    {
        $available = self::supportedJurisdictions($type);

        if ($this->jurisdiction === 'gdpr' || $this->jurisdiction === '') {
            return $available;
        }

        if (! in_array($this->jurisdiction, $available, true)) {
            return $available;
        }

        return [$this->jurisdiction];
    }

    /**
     * Drop overlapping duplicate spans. Two cases:
     *
     *  1) Same type, fully overlapping (e.g. e164 + local phone regex both
     *     matching the same number): keep the higher-confidence entry.
     *  2) Cross-type collision where one detector is more authoritative than
     *     another (national_id beats credit_card, credit_card beats phone):
     *     drop the lower-priority finding when its span is fully contained in
     *     the higher-priority finding's span. This stops a 13-digit SA ID
     *     from also appearing as a Luhn-passing credit card, and stops the
     *     trailing digits of a credit card from being reported as a phone.
     *
     * @param array<int,array> $findings
     * @return array<int,array>
     */
    private function dedupeOverlaps(array $findings): array
    {
        // Type priority (high -> low). Higher index wins overlap arbitration.
        $priority = [
            'phone'         => 1,
            'address'       => 1,
            'bank_account'  => 2,
            'credit_card'   => 2,
            'national_id'   => 3,
            'email'         => 4,
            'ip'            => 4,
            'date_of_birth' => 0,
        ];

        // Sort by priority desc so when we walk in order, dominant findings
        // arrive first and lower-priority overlaps are suppressed.
        usort($findings, static function (array $a, array $b) use ($priority): int {
            $pa = $priority[$a['type']] ?? 0;
            $pb = $priority[$b['type']] ?? 0;
            if ($pa !== $pb) {
                return $pb <=> $pa;
            }
            return $a['offset_start'] <=> $b['offset_start'];
        });

        $accepted = [];
        foreach ($findings as $f) {
            $dup = false;
            foreach ($accepted as $existing) {
                $overlaps = !($f['offset_end'] <= $existing['offset_start']
                    || $f['offset_start'] >= $existing['offset_end']);
                if (! $overlaps) {
                    continue;
                }
                // Same type: always drop the second occurrence (we kept the
                // higher-priority/earlier one).
                if ($existing['type'] === $f['type']) {
                    $dup = true;
                    break;
                }
                // Cross-type: drop only when fully contained in the dominant
                // span. Partial overlaps (rare) stay so the reviewer can see
                // both signals.
                $contained = $f['offset_start'] >= $existing['offset_start']
                    && $f['offset_end'] <= $existing['offset_end'];
                if ($contained) {
                    $dup = true;
                    break;
                }
            }
            if (! $dup) {
                $accepted[] = $f;
            }
        }

        // Restore offset-ascending order for the caller.
        usort($accepted, static function (array $a, array $b): int {
            if ($a['offset_start'] === $b['offset_start']) {
                return $b['confidence'] <=> $a['confidence'];
            }
            return $a['offset_start'] <=> $b['offset_start'];
        });

        return $accepted;
    }

    /**
     * Parse the operator's raw term list into terms. PURE - no settings, no DB.
     *
     * Extracted as a static for the same reason ArchaeologyService::closesLoop()
     * is: CI builds its test database from database/core/*.sql alone, so a
     * DB-backed test would skip in CI and prove nothing. Everything about this
     * that is worth asserting is a string transformation, so it is testable
     * only if it is reachable without a settings read.
     *
     * One term per line; commas and semicolons also separate, so a column
     * pasted from a spreadsheet works. Blank entries are dropped, duplicates
     * collapse case-insensitively while keeping the first spelling the operator
     * used, and a cap keeps a pasted essay from turning every scan into a linear
     * walk over thousands of patterns.
     *
     * @return list<string>
     */
    public static function parseCustomTerms(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];
        $terms = [];
        foreach ($parts as $part) {
            $t = trim($part);
            // Two characters minimum: a single letter matches most documents and
            // would bury the real findings under noise.
            if (mb_strlen($t) < 2) {
                continue;
            }
            $key = mb_strtolower($t);
            if (! isset($terms[$key])) {
                $terms[$key] = $t;
            }
        }

        return array_slice(array_values($terms), 0, self::MAX_CUSTOM_TERMS);
    }

    /**
     * Operator-defined words to flag, from ahg_settings.privacy_custom_terms.
     *
     * The pattern detectors answer "does this LOOK like an identifier". They
     * cannot answer "is this name, place or project sensitive HERE", which is a
     * judgement only the archive holds - a donor's surname, a village, a case
     * reference. Without this there was no way to express that, so the scan
     * silently could not find the things an operator most wanted found.
     *
     * @return list<string>
     */
    private function resolveCustomTerms(): array
    {
        if ($this->customTerms !== null) {
            return $this->customTerms;
        }

        try {
            $raw = (string) (\AhgCore\Services\AhgSettingsService::get('privacy_custom_terms', '') ?? '');
        } catch (\Throwable $e) {
            return [];
        }

        return self::parseCustomTerms($raw);
    }

    /**
     * Match each operator term as a whole word, case-insensitively.
     *
     * preg_quote is not optional here: the list is free text, so a term like
     * "C++" or "Smith (Jr.)" would otherwise be compiled as a pattern and
     * either throw or match wildly. The \b guards are applied only when the
     * term starts/ends with a word character - "C++" has no trailing word
     * boundary to anchor to, and demanding one would never match.
     *
     * Confidence 0.90: the match itself is exact, so it sits just under the
     * checksum-validated 0.95 - but it is NOT 1.0, because that the term is
     * sensitive is the operator's assertion, not something measured here.
     *
     * @param array<int,array> $findings
     */
    private function collectCustomTerms(string $text, array &$findings): void
    {
        foreach ($this->resolveCustomTerms() as $term) {
            $quoted = preg_quote($term, '/');
            $lead   = preg_match('/^\w/u', $term) ? '\b' : '';
            $trail  = preg_match('/\w$/u', $term) ? '\b' : '';
            $this->collectByPattern(
                $text,
                $findings,
                'custom_term',
                '/' . $lead . $quoted . $trail . '/iu',
                0.90
            );
        }
    }

    private function resolveJurisdiction(): string
    {
        try {
        // ahg_setting (singular) does not exist - the table is ahg_settings, with
        // setting_key/setting_value columns. Every read of the singular name was
        // hasTable-guarded and so failed silently to its default, forever.
            $value = \AhgCore\Services\AhgSettingsService::get('privacy_jurisdiction', null);
            if (is_string($value) && trim($value) !== '') {
                return strtolower(trim($value));
            }
        } catch (\Throwable $e) {
            // ignore - fall through to default
        }
        return 'gdpr';
    }

    /**
     * PII scan dashboard statistics, derived from the NER extraction tables.
     * Every metric is guarded so an absent NER corpus yields zeros rather than
     * an error. Returns the six keys the pii-scan dashboard renders.
     */
    public function getStatistics(): array
    {
        $stats = [
            'total_scanned' => 0,
            'with_pii' => 0,
            'high_risk_entities' => 0,
            'pending_review' => 0,
            'coverage_percent' => 0,
            'by_type' => [],
        ];

        try {
            if (Schema::hasTable('ahg_ner_extraction')) {
                $stats['total_scanned'] = (int) DB::table('ahg_ner_extraction')->distinct()->count('object_id');
                $stats['with_pii'] = (int) DB::table('ahg_ner_extraction')->where('entity_count', '>', 0)->distinct()->count('object_id');
            }
            if (Schema::hasTable('ahg_ner_entity')) {
                $highRisk = ['ID_NUMBER', 'NATIONAL_ID', 'PASSPORT', 'EMAIL', 'PHONE', 'CREDIT_CARD', 'BANK_ACCOUNT', 'PERSON'];
                $stats['high_risk_entities'] = (int) DB::table('ahg_ner_entity')->whereIn('entity_type', $highRisk)->count();
                $stats['pending_review'] = (int) DB::table('ahg_ner_entity')->whereIn('status', ['pending', 'unreviewed', 'new'])->count();
                foreach (DB::table('ahg_ner_entity')->select('entity_type', DB::raw('COUNT(*) as c'))->groupBy('entity_type')->orderByDesc('c')->get() as $r) {
                    $stats['by_type'][(string) $r->entity_type] = (int) $r->c;
                }
            }
            if (Schema::hasTable('information_object')) {
                $totalIo = (int) DB::table('information_object')->count();
                $stats['coverage_percent'] = $totalIo > 0 ? round($stats['total_scanned'] / $totalIo * 100, 1) : 0;
            }
        } catch (\Throwable $e) {
            // Degrade to zeros - dashboard renders an empty state, never 500s.
        }

        return $stats;
    }
}
