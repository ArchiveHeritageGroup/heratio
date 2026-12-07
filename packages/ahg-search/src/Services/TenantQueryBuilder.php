<?php

/**
 * TenantQueryBuilder - the Elasticsearch clause that keeps a multi-tenant
 * search inside the caller's tenant (GHSA-fqxh-fv8c-mq23, audit H-27).
 * Pure functions, no I/O, so the query shapes are unit-tested without an index.
 *
 * The tenant arrives as subtree roots (AhgCore\Support\TenantScope::
 * searchAnchors()): a description is in the tenant when it, or one of its
 * indexed `ancestors`, is a root, and neither it nor an ancestor is one of
 * that root's holes. That is a few terms per tenant instead of the id of
 * every record in every other tenant, which the old filter sent and which
 * stopped working past index.max_terms_count (65,536).
 *
 * legacy() is the old ids filter, kept only for an index built before
 * `ancestors` was mapped; ElasticsearchService picks it after reading the
 * mapping, so an old index never runs a filter it cannot evaluate.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgSearch\Services;

class TenantQueryBuilder
{
    /** Matches no document (a tenant with no records, or a misconfigured one). */
    public static function matchNone(): array
    {
        return ['bool' => ['must_not' => [['match_all' => (object) []]]]];
    }

    /**
     * The description-index clause for these anchors.
     *
     * @param  array{roots: int[], holes: array<int, int[]>, orphans: int[]}  $anchors
     */
    public static function ioClause(array $anchors): array
    {
        $roots = array_values(array_unique(array_map('intval', $anchors['roots'] ?? [])));
        if ($roots === []) {
            return self::matchNone();
        }
        $holes = $anchors['holes'] ?? [];

        $plain = [];
        $should = [];
        foreach ($roots as $root) {
            $rootHoles = array_values(array_unique(array_map('intval', $holes[$root] ?? [])));
            if ($rootHoles === []) {
                $plain[] = $root;

                continue;
            }
            $should[] = ['bool' => [
                'should' => self::selfOrAncestor([$root]),
                'minimum_should_match' => 1,
                'must_not' => self::selfOrAncestor($rootHoles),
            ]];
        }
        if ($plain !== []) {
            array_unshift($should, ['bool' => ['should' => self::selfOrAncestor($plain), 'minimum_should_match' => 1]]);
        }

        $clause = ['bool' => ['should' => $should, 'minimum_should_match' => 1]];
        $orphans = array_values(array_unique(array_map('intval', $anchors['orphans'] ?? [])));
        if ($orphans !== []) {
            $clause['bool']['must_not'] = self::selfOrAncestor($orphans);
        }

        return $clause;
    }

    /**
     * The clause for a search over several indices: documents in the other
     * indices pass, description documents must satisfy $ioClause. The other
     * indices are named (not "anything but the description index"), so an
     * index name that does not match fails closed rather than open.
     *
     * @param  array<int,string>  $otherIndices
     */
    public static function multiIndexClause(array $ioClause, array $otherIndices): array
    {
        return ['bool' => [
            'should' => [
                ['terms' => ['_index' => array_values($otherIndices)]],
                $ioClause,
            ],
            'minimum_should_match' => 1,
        ]];
    }

    /**
     * The old filter: drop these record ids. Object ids are unique across
     * entity types, so it leaves actor, repository and term documents alone.
     * Null when there is nothing to drop.
     *
     * @param  array<int,int>  $outsideIds
     */
    public static function legacy(array $outsideIds): ?array
    {
        return $outsideIds ? ['bool' => ['must_not' => [['ids' => ['values' => array_map('strval', array_values($outsideIds))]]]]] : null;
    }

    /** @param int[] $ids */
    private static function selfOrAncestor(array $ids): array
    {
        return [
            ['ids' => ['values' => array_map('strval', $ids)]],
            ['terms' => ['ancestors' => $ids]],
        ];
    }
}
