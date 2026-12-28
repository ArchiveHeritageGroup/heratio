<?php

/**
 * DisclosureGate - Service for Heratio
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

namespace AhgCore\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single, fail-closed enforcement point for "may this information object be
 * disclosed to a public / ungated consumer?". Centralises the four gates that
 * were previously scattered and partially applied across OAI, the REST/GraphQL
 * APIs, CIDOC/SPARQL, Europeana and the portable export (#1389 / #1384):
 *
 *   - Publication status   - status row type_id=158 / status_id=160.
 *   - ICIP / TK protocols  - icip_access_restriction (direct + applies_to_descendants subtree).
 *                            plus records carrying a restricting community protocol or TK/BC label,
 *                            themselves or through a term (TermProtocolService).
 *   - ODRL access policy   - research_rights_policy 'use' prohibition.
 *   - Embargo              - an active, in-date embargo row, of any type.
 *   - Security class       - an active classification above PUBLIC (level 0),
 *                            plus the subtree when inherit_to_children is set.
 *   - PII redaction (files)- privacy_visual_redaction present ⇒ raw derivative unsafe.
 *   - Tenant               - another tenant's records, when tenant_enforce_filter is on
 *                            (AhgCore\Support\TenantScope; admins are not scoped).
 *
 * Everything routes through here so a surface can never silently ship
 * protocol-restricted, gated, unpublished or redacted content. Fail-closed:
 * on any doubt the record is excluded.
 *
 * The restricted-id set (ICIP, ODRL, embargo, classification) is small and bounded, so it is resolved
 * once and memoised for the request; callers keep (or gain) the cheap
 * publication join and simply add excludeRestricted(), which layers this set
 * and the tenant predicate (an indexed SQL condition, audit H-27) on top.
 */
class DisclosureGate
{
    /** Publication-status taxonomy (AtoM parity). */
    public const STATUS_TYPE_PUBLICATION = 158;
    public const STATUS_PUBLISHED = 160;

    /** @var int[]|null Memoised restricted IO ids (ICIP, ODRL, embargo, classification) for this request. */
    private ?array $restricted = null;

    /** @var int[]|null Memoised ICIP/TK-restricted IO ids (direct + subtree). */
    private ?array $icip = null;

    /** @var int[]|null Memoised ODRL 'use'-prohibited IO ids. */
    private ?array $odrl = null;

    /** @var int[]|null Memoised embargoed IO ids. */
    private ?array $embargo = null;

    /** @var int[]|null Memoised IO ids classified above PUBLIC (direct + subtree). */
    private ?array $classified = null;

    /** @var array<int,bool>|null Memoised IO ids carrying redaction regions. */
    private ?array $redacted = null;

    /**
     * IO ids restricted by ICIP/TK cultural protocol - direct restrictions plus
     * the descendants of any restriction flagged applies_to_descendants. Memoised.
     *
     * @return int[]
     */
    public function icipRestrictedIds(): array
    {
        if ($this->icip !== null) {
            return $this->icip;
        }
        $ids = [];
        if (Schema::hasTable('icip_access_restriction')) {
            $today = now()->toDateString();

            // #1426: only an ACTIVE restriction withholds. A restriction is
            // active when today is within its [start_date, end_date] window
            // (either bound NULL = open-ended). Without this the gate treated a
            // mourning-period / seasonal restriction whose end_date has passed as
            // permanent, and applied a future-dated one immediately. The
            // interactive path (IcipController::getObjectRestrictions) already
            // filters this way; the two enforcement paths now agree.
            $inWindow = function ($q, string $col) use ($today) {
                $q->where(function ($w) use ($col, $today) {
                    $w->whereNull("{$col}start_date")->orWhereDate("{$col}start_date", '<=', $today);
                })->where(function ($w) use ($col, $today) {
                    $w->whereNull("{$col}end_date")->orWhereDate("{$col}end_date", '>=', $today);
                });
            };

            $direct = DB::table('icip_access_restriction');
            $inWindow($direct, '');
            foreach ($direct->pluck('information_object_id') as $id) {
                $ids[(int) $id] = true;
            }

            $roots = DB::table('icip_access_restriction as r')->where('r.applies_to_descendants', 1);
            $inWindow($roots, 'r.');
            foreach ($this->subtreeIds($roots->pluck('r.information_object_id')->all()) as $id) {
                $ids[$id] = true;
            }
        }

        return $this->icip = array_keys($ids);
    }

    /**
     * IO ids carrying an ODRL 'use' prohibition. Records are keyed as
     * 'archival_description' in policies; the legacy alias is accepted too.
     *
     * @return int[]
     */
    public function odrlRestrictedIds(): array
    {
        if ($this->odrl !== null) {
            return $this->odrl;
        }
        $ids = [];
        if (Schema::hasTable('research_rights_policy')) {
            foreach (DB::table('research_rights_policy')
                ->whereIn('target_type', ['archival_description', 'information_object'])
                ->where('action_type', 'use')
                ->where('policy_type', 'prohibition')
                ->pluck('target_id') as $id) {
                $ids[(int) $id] = true;
            }
        }

        return $this->odrl = array_keys($ids);
    }

    /**
     * IO ids under an active embargo: status 'active', started, and not yet
     * ended (NULL end = open-ended). Every embargo type withholds: nothing in
     * the codebase scopes a 'digital_object' or 'metadata_only' embargo more
     * narrowly, so the only safe reading for an ungated consumer is the whole
     * record. Memoised.
     *
     * @return int[]
     */
    public function embargoedIds(): array
    {
        if ($this->embargo !== null) {
            return $this->embargo;
        }
        $ids = [];
        if (Schema::hasTable('embargo')) {
            // heratio#1588: the one "in force today" rule; status alone missed
            // embargoes saved from /embargo and future-dated ones.
            foreach (\AhgCore\Support\EmbargoScope::current(DB::table('embargo'))
                ->pluck('object_id') as $id) {
                $ids[(int) $id] = true;
            }
        }

        return $this->embargo = array_keys($ids);
    }

    /**
     * IO ids with an active security classification above PUBLIC (level 0),
     * plus the descendants of any classification with inherit_to_children set -
     * the same subtree rule as ICIP. Memoised.
     *
     * @return int[]
     */
    public function classifiedIds(): array
    {
        if ($this->classified !== null) {
            return $this->classified;
        }
        $ids = [];
        if (Schema::hasTable('object_security_classification') && Schema::hasTable('security_classification')) {
            $classified = fn () => DB::table('object_security_classification as osc')
                ->join('security_classification as sc', 'sc.id', '=', 'osc.classification_id')
                ->where('osc.active', 1)
                ->where('sc.level', '>', 0);

            foreach ($classified()->pluck('osc.object_id') as $id) {
                $ids[(int) $id] = true;
            }

            foreach ($this->subtreeIds($classified()->where('osc.inherit_to_children', 1)->pluck('osc.object_id')->all()) as $id) {
                $ids[$id] = true;
            }
        }

        return $this->classified = array_keys($ids);
    }

    /**
     * IO ids that must be excluded from any public disclosure for confidentiality
     * reasons beyond publication status: ICIP/TK restriction, ODRL 'use'
     * prohibitions, active embargoes and security classification. Memoised per request.
     *
     * Audit H-27: another tenant's records are NOT in this list any more (it
     * held every out-of-tenant id). Tenant scope is applied by
     * excludeRestricted() (SQL predicate), allows(), isRestricted() and
     * filterIds(); an Elasticsearch query takes the tenant from
     * AhgSearch\Services\ElasticsearchService::tenantIoFilter() (indexed
     * `ancestors`, not an id list) alongside this list.
     *
     * @return int[]
     */
    public function restrictedIds(): array
    {
        if ($this->restricted !== null) {
            return $this->restricted;
        }
        $ids = array_flip($this->icipRestrictedIds());
        // ponytail: a list of ids, fine while protocols mark a few thousand records; past that, add
        // TermProtocolGate::excludeRestrictedRecords() to excludeRestricted() instead.
        foreach ([$this->odrlRestrictedIds(), $this->embargoedIds(), $this->classifiedIds(), TermProtocolService::restrictedRecordIds()] as $set) {
            foreach ($set as $id) {
                $ids[$id] = true;
            }
        }

        return $this->restricted = array_keys($ids);
    }

    /** Is this one record restricted (confidentiality or another tenant's)? */
    public function isRestricted(int $ioId): bool
    {
        return in_array($ioId, $this->restrictedIds(), true) || \AhgCore\Support\TenantScope::isOutside($ioId);
    }

    /**
     * The records inside the subtrees of $rootIds (roots included). The
     * closure covers records without nested-set bounds, which the lft/rgt
     * range alone let through (heratio#1541); the range is kept as well, so
     * a record either source places inside stays withheld (fail-closed).
     *
     * @param  array<int|string>  $rootIds
     * @return int[]
     */
    private function subtreeIds(array $rootIds): array
    {
        $rootIds = array_values(array_unique(array_map('intval', $rootIds)));
        if ($rootIds === [] || ! Schema::hasTable('information_object')) {
            return [];
        }
        $ids = array_fill_keys($rootIds, true);
        if (Schema::hasTable('information_object_closure')) {
            foreach (DB::table('information_object_closure')->whereIn('ancestor', $rootIds)->pluck('descendant') as $id) {
                $ids[(int) $id] = true;
            }
        }
        foreach (DB::table('information_object as io')
            ->join('information_object as anc', function ($j) {
                $j->whereColumn('io.lft', '>=', 'anc.lft')->whereColumn('io.lft', '<=', 'anc.rgt');
            })
            ->whereIn('anc.id', $rootIds)
            ->pluck('io.id') as $id) {
            $ids[(int) $id] = true;
        }

        return array_keys($ids);
    }

    /**
     * Add the confidentiality exclusion to a query builder against the given
     * information-object id column. Does NOT add the publication join - callers
     * keep their existing published INNER join; this layers the restricted set on top.
     * Use wherePublished() as well if the query has no publication gate yet.
     */
    public function excludeRestricted(Builder $query, string $idColumn = 'id'): Builder
    {
        $restricted = $this->restrictedIds();
        if (! empty($restricted)) {
            $query->whereNotIn($idColumn, $restricted);
        }
        // GHSA-fqxh-fv8c-mq23 / audit H-27: another tenant's records, by an
        // indexed predicate rather than a list of every out-of-tenant id.
        \AhgCore\Support\TenantScope::excludeOutside($query, $idColumn);

        return $query;
    }

    /**
     * Add the publication-status gate (published only) to a query builder.
     * `$ioTable` is the aliased information_object table the id lives on.
     */
    public function wherePublished(Builder $query, string $ioTable = 'information_object'): Builder
    {
        if (! Schema::hasTable('status')) {
            return $query;
        }

        // The synthetic root (id 1) is never disclosed, as in allows() and filterIds(),
        // so lists cannot offer a record whose own page answers 404.
        return $query->where($ioTable.'.id', '>', 1)->whereExists(function ($q) use ($ioTable) {
            $q->select(DB::raw(1))->from('status')
                ->whereColumn('status.object_id', $ioTable.'.id')
                ->where('status.type_id', self::STATUS_TYPE_PUBLICATION)
                ->where('status.status_id', self::STATUS_PUBLISHED);
        });
    }

    /**
     * Is this single record publicly disclosable? Published AND not
     * restricted (ICIP, ODRL, embargo, classification). Fail-closed (unknown id ⇒ not published ⇒ false).
     */
    public function allows(int $ioId): bool
    {
        if ($ioId <= 1) {
            return false; // synthetic root / invalid
        }
        if ($this->isRestricted($ioId)) {
            return false;
        }

        return self::isPublished($ioId);
    }

    /**
     * SECURITY: may the current visitor see that this record exists? Staff
     * may; anyone else only once it is published. For pages that name a record
     * outside its own show page (print, tree, verify). Withheld records are
     * handled at every address by Http\Middleware\WithheldRecordGuard.
     */
    public static function visitorMaySee(int $ioId): bool
    {
        return MediaProtection::isStaff() || self::isPublished($ioId);
    }

    /** Withheld by a community protocol, a cultural restriction, a rights policy or a classification (embargoes apart). */
    public static function isWithheld(int $ioId): bool
    {
        $gate = app(self::class);

        return ! TermProtocolGate::allowsRecord($ioId)
            || in_array($ioId, [...$gate->icipRestrictedIds(), ...$gate->odrlRestrictedIds(), ...$gate->classifiedIds()], true);
    }

    /**
     * Publication status only: does this record carry the Published status
     * row (status.type_id=158, status_id=160)? Unlike allows(), this applies
     * NO restriction checks (ICIP, ODRL, embargo, classification) and no root
     * guard - use it where a caller wants publication alone. Fail-closed when
     * the status table is missing. The shared replacement for the private
     * isPublished() copies that used to live in each package.
     */
    public static function isPublished(int $ioId): bool
    {
        if (! Schema::hasTable('status')) {
            return false;
        }

        return DB::table('status')
            ->where('object_id', $ioId)
            ->where('type_id', self::STATUS_TYPE_PUBLICATION)
            ->where('status_id', self::STATUS_PUBLISHED)
            ->exists();
    }

    /**
     * Filter a set of IO ids down to the publicly-disclosable ones.
     *
     * @param  int[]  $ioIds
     * @return int[]
     */
    public function filterIds(array $ioIds): array
    {
        $ioIds = array_values(array_unique(array_map('intval', $ioIds)));
        if (empty($ioIds)) {
            return [];
        }

        $restricted = array_flip($this->restrictedIds());
        $ioIds = array_filter($ioIds, fn ($id) => $id > 1 && ! isset($restricted[$id]));
        $outside = array_flip(\AhgCore\Support\TenantScope::outsideAmong($ioIds));
        $ioIds = array_filter($ioIds, fn ($id) => ! isset($outside[$id]));
        if (empty($ioIds)) {
            return [];
        }

        if (! Schema::hasTable('status')) {
            return []; // fail-closed: cannot prove published
        }

        $published = array_flip(DB::table('status')
            ->whereIn('object_id', $ioIds)
            ->where('type_id', self::STATUS_TYPE_PUBLICATION)
            ->where('status_id', self::STATUS_PUBLISHED)
            ->pluck('object_id')->map('intval')->all());

        return array_values(array_filter($ioIds, fn ($id) => isset($published[$id])));
    }

    /**
     * Does this record carry PII visual-redaction regions? If so its raw
     * derivatives must not be served - callers should withhold the object or
     * serve the redacted rendition. Memoised.
     */
    public function hasRedactions(int $ioId): bool
    {
        $this->loadRedacted();

        return isset($this->redacted[$ioId]);
    }

    /**
     * All IO ids carrying PII visual-redaction regions - for query surfaces that
     * withhold digital objects of redacted records. Memoised.
     *
     * @return int[]
     */
    public function redactedIds(): array
    {
        $this->loadRedacted();

        return array_keys($this->redacted);
    }

    private function loadRedacted(): void
    {
        if ($this->redacted !== null) {
            return;
        }
        $this->redacted = [];
        if (Schema::hasTable('privacy_visual_redaction')) {
            $this->redacted = array_fill_keys(
                DB::table('privacy_visual_redaction')->distinct()->pluck('object_id')->map('intval')->all(),
                true
            );
        }
    }
}
