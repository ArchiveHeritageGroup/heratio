<?php

/**
 * TreeviewService - Service for Heratio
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



namespace AhgInformationObjectManage\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;

/**
 * Treeview service for information object hierarchy.
 *
 * Migrated from /usr/share/nginx/archive/atom-ahg-plugins/ahgInformationObjectManagePlugin/lib/Services/TreeviewService.php
 *
 * Hierarchical navigation data for the sidebar treeview. Ancestors come from
 * the closure table and sibling order from ahg_node_sibling_order, both
 * through HierarchyQueryService (heratio#1541): records without nested-set
 * bounds used to vanish from breadcrumbs, sibling navigation and the
 * has-children flag. moveAfter() still writes lft/rgt (dual-write).
 */
class TreeviewService
{
    public const ROOT_ID = 1;

    protected string $culture;

    public function __construct(?string $culture = null)
    {
        $this->culture = $culture ?? (string) app()->getLocale();
    }

    /**
     * The hierarchy hover card: title, reference, level, dates, the opening
     * of the scope and content (interface language, else English) and the
     * thumbnail. Null for an unknown record.
     *
     * @return array{title:string, identifier:?string, level:?string, dates:?string, scope:?string, thumbnail:?string, children:int}|null
     */
    public function preview(int $id): ?array
    {
        $io = \Illuminate\Support\Facades\DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as c', 'io.id', $this->culture))
            ->tap(fn ($q) => I18nFallback::join($q, 'term_i18n as lc', 'io.level_of_description_id', $this->culture))
            ->where('io.id', $id)->where('io.id', '>', self::ROOT_ID)
            ->first(['io.id', 'io.identifier',
                I18nFallback::col('c', 'title', 'title'),
                I18nFallback::col('c', 'scope_and_content', 'scope'),
                I18nFallback::col('lc', 'name', 'level')]);
        if (! $io) {
            return null;
        }
        $event = \Illuminate\Support\Facades\DB::table('event as ev')
            ->leftJoin('event_i18n as ei', 'ei.id', '=', 'ev.id')
            ->where('ev.object_id', $id)
            ->whereNotNull(\Illuminate\Support\Facades\DB::raw('COALESCE(ei.date, ev.start_date)'))
            ->orderByRaw('ei.culture = ? DESC', [$this->culture])
            ->first(['ei.date', 'ev.start_date', 'ev.end_date']);
        $dates = $event ? ($event->date ?: trim(($event->start_date ?? '').($event->end_date && $event->end_date !== $event->start_date ? ' - '.$event->end_date : ''))) : null;
        // The same privacy treatment as the record page: personal details masked
        // in the text, and no picture when the record has redactions or its
        // files are still withheld by privacy screening.
        $scopeRaw = class_exists(\AhgInformationObjectManage\Services\PiiMaskingService::class)
            ? \AhgInformationObjectManage\Services\PiiMaskingService::mask($id, (string) $io->scope) : (string) $io->scope;
        $scope = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $scopeRaw), ENT_QUOTES)));
        $scope = preg_replace('/^#+\s*/', '', $scope);
        $thumb = null;
        $noPicture = app(\AhgCore\Services\DisclosureGate::class)->hasRedactions($id)
            || (class_exists(\AhgPrivacy\Services\FileScreeningGate::class) && app(\AhgPrivacy\Services\FileScreeningGate::class)->withholds($id));
        if (! $noPicture) try {
            $objects = \AhgCore\Services\DigitalObjectService::getForObject($id);
            $thumb = $objects['master'] ? (\AhgCore\Services\DigitalObjectService::getThumbnailUrl($objects) ?: null) : null;
        } catch (\Throwable $e) {
            $thumb = null;
        }

        return [
            'title' => (string) ($io->title ?: __('Untitled')),
            'identifier' => $io->identifier ?: null,
            'level' => $io->level ?: null,
            'dates' => $dates ?: null,
            'scope' => $scope !== '' ? mb_strimwidth($scope, 0, 280, '...') : null,
            'thumbnail' => $thumb,
            'children' => (int) \Illuminate\Support\Facades\DB::table('information_object')->where('parent_id', $id)->count(),
        ];
    }

    /**
     * Get full initial treeview data for a node (ancestors + current + children/siblings).
     *
     * Used for the sidebar treeview initial render.
     *
     * @return array Complete treeview data structure
     */
    public function getTreeViewData(int $id, int $limit = 10): array
    {
        // Staff (administrator, editor, contributor) see drafts and restricted
        // records; any other viewer, signed in or not, sees published ones only.
        $isAuthenticated = \AhgCore\Services\MediaProtection::isStaff();
        $numberOfSiblings = $limit;

        $node = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $id)
            ->select(
                'io.id', 'io.identifier', 'io.lft', 'io.rgt',
                'io.parent_id', 'io.level_of_description_id',
                I18nFallback::col('ioi', 'title', 'title'), 's.slug', self::hasChildrenColumn()
            )
            ->first();

        if (!$node) {
            return ['error' => 'Node not found'];
        }

        $ancestors = $this->getAncestors($id);
        $currentNode = $this->formatNode($node);

        $hasChildren = DB::table('information_object')
            ->where('parent_id', $id)
            ->exists();

        // Count total children
        $totalChildren = 0;
        if ($hasChildren) {
            $totalChildren = DB::table('information_object')
                ->where('parent_id', $id)
                ->count();
        }

        $children = [];
        $prevSiblings = [];
        $nextSiblings = [];
        $hasPrevSiblings = false;
        $hasNextSiblings = false;

        if ($hasChildren) {
            $childResult = $this->getChildren($id, $numberOfSiblings + 1);
            $children = $childResult['items'];
            $hasNextSiblings = count($children) > $numberOfSiblings;
            if ($hasNextSiblings) {
                array_pop($children);
            }
        } elseif ($node->parent_id != self::ROOT_ID) {
            // Show siblings when current node has no children
            $prevResult = $this->getSiblings($id, 'prev', $numberOfSiblings);
            $prevSiblings = $prevResult['items'];
            $hasPrevSiblings = $prevResult['hasMore'];

            $nextResult = $this->getSiblings($id, 'next', $numberOfSiblings);
            $nextSiblings = $nextResult['items'];
            $hasNextSiblings = $nextResult['hasMore'];
        }

        return [
            'ancestors' => $ancestors,
            'current' => $currentNode,
            'hasChildren' => $hasChildren,
            'totalChildren' => $totalChildren,
            'children' => $children,
            'hasMore' => $hasNextSiblings,
            'prevSiblings' => $prevSiblings,
            'nextSiblings' => $nextSiblings,
            'hasPrevSiblings' => $hasPrevSiblings,
            'hasNextSiblings' => $hasNextSiblings,
        ];
    }

    /**
     * Get paginated children for lazy loading.
     *
     * @return array ['items' => [...], 'hasMore' => bool]
     */
    public function getChildren(int $parentId, int $limit = 10, int $offset = 0): array
    {
        // Staff (administrator, editor, contributor) see drafts and restricted
        // records; any other viewer, signed in or not, sees published ones only.
        $isAuthenticated = \AhgCore\Services\MediaProtection::isStaff();

        $query = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.parent_id', $parentId)
            ->select(
                'io.id', 'io.identifier', 'io.lft', 'io.rgt',
                'io.parent_id', 'io.level_of_description_id',
                I18nFallback::col('ioi', 'title', 'title'), 's.slug', self::hasChildrenColumn()
            );

        // Publication status filtering for unauthenticated users
        if (!$isAuthenticated) {
            app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($query, 'io.id');
            $query->join('status as st', function ($j) {
                $j->on('io.id', '=', 'st.object_id')
                    ->where('st.type_id', '=', 158);
            })->where('st.status_id', 160);
        }

        // settings.sort_treeview_informationobject (#116): operator-controllable
        // default sort for the description-hierarchy treeview-children listing.
        // AtoM tokens:
        //   manual / lft  -> orderBy lft (default; preserves operator-curated order)
        //   alphabetic    -> orderBy ioi.title
        //   identifier    -> orderBy io.identifier
        // Unrecognised tokens fall through to lft so an operator-typed value
        // can never break the page. Note: getAncestors() + getSiblings() below
        // intentionally stay lft-ordered regardless of this setting because:
        //   - Ancestors render as a breadcrumb (parent -> child); alphabetic
        //     order would mix hierarchy levels nonsensically.
        //   - Siblings power directional navigation ("next" / "previous"); the
        //     lft order IS the navigation order and breaking it would break
        //     the "next sibling" semantics.
        // The setting only applies to the children-listing sort surface.
        $sortToken = \AhgCore\Support\GlobalSettings::sortTreeviewInformationObject();
        switch ($sortToken) {
            case 'alphabetic':
            case 'title':
                $query->orderBy(I18nFallback::col('ioi', 'title'));
                break;
            case 'identifier':
                $query->orderBy('io.identifier');
                break;
            case 'manual':
            case 'lft':
            default:
                $this->hierarchy()->applySiblingOrder($query, 'information_object', 'io.id', 'io.lft');
        }

        // Get total count for hasMore
        $totalChildren = (clone $query)->count();

        // Apply offset and limit
        $items = $query->offset($offset)
            ->limit($limit)
            ->get()
            ->map(function ($row) use ($parentId) {
                $node = $this->formatNode($row);
                $node['parentId'] = $parentId;
                return $node;
            })
            ->all();

        return [
            'items' => $items,
            'hasMore' => ($offset + $limit) < $totalChildren,
        ];
    }

    /**
     * Walk up the tree and return array of ancestors from root down.
     *
     * Excludes ROOT_ID (1) from results.
     *
     * @return array Array of node arrays ordered from root to parent
     */
    public function getAncestors(int $id): array
    {
        $ids = array_values(array_filter(
            $this->hierarchy()->ancestorIds('information_object', $id),
            fn ($a) => $a !== self::ROOT_ID
        ));
        if (! $ids) {
            return [];
        }

        $rows = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->whereIn('io.id', $ids)
            ->select(
                'io.id', 'io.identifier', 'io.lft', 'io.rgt',
                'io.parent_id', 'io.level_of_description_id',
                I18nFallback::col('ioi', 'title', 'title'), 's.slug', self::hasChildrenColumn()
            )
            ->get()
            ->keyBy('id');

        // ancestorIds() is root-most first; keep that order.
        return array_values(array_map(fn ($a) => $this->formatNode($rows[$a]), array_filter($ids, fn ($a) => isset($rows[$a]))));
    }

    /**
     * Get previous or next siblings of a node.
     *
     * Siblings share the parent and sort by sibling order (lft where a node has
     * no sibling-order row); 'next' are those after the current node, 'prev'
     * those before it.
     *
     * @return array ['items' => [...], 'hasMore' => bool]
     */
    public function getSiblings(int $id, string $direction = 'next', int $limit = 5): array
    {
        // Staff (administrator, editor, contributor) see drafts and restricted
        // records; any other viewer, signed in or not, sees published ones only.
        $isAuthenticated = \AhgCore\Services\MediaProtection::isStaff();

        $node = DB::table('information_object')
            ->where('id', $id)
            ->select('id', 'parent_id', 'lft', 'rgt')
            ->first();
        $position = $node ? $this->siblingPosition($node) : null;

        // No node, the root, or a node with neither a sibling order nor lft:
        // it has no position among its siblings.
        if (!$node || $node->parent_id == self::ROOT_ID || $position === null) {
            return ['items' => [], 'hasMore' => false];
        }

        $query = DB::table('information_object as io')
            ->tap(fn ($q) => I18nFallback::join($q, 'information_object_i18n as ioi', 'io.id', $this->culture))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.parent_id', $node->parent_id)
            ->where('io.id', '!=', $node->id)
            ->select(
                'io.id', 'io.identifier', 'io.lft', 'io.rgt',
                'io.parent_id', 'io.level_of_description_id',
                I18nFallback::col('ioi', 'title', 'title'), 's.slug', self::hasChildrenColumn()
            );

        // Publication status filtering for unauthenticated users
        if (!$isAuthenticated) {
            app(\AhgCore\Services\DisclosureGate::class)->excludeRestricted($query, 'io.id');
            $query->join('status as st', function ($j) {
                $j->on('io.id', '=', 'st.object_id')
                    ->where('st.type_id', '=', 158);
            })->where('st.status_id', 160);
        }

        // Same key as applySiblingOrder(); ties (equal positions) break on id.
        $key = 'io.lft';
        if ($this->hasSiblingOrder()) {
            $key = 'COALESCE(sib.sibling_order, io.lft)';
            $query->leftJoin('ahg_node_sibling_order as sib', function ($j) {
                $j->on('sib.node_id', '=', 'io.id')->where('sib.entity', '=', 'information_object');
            });
        }
        if ($direction === 'next') {
            $query->whereRaw("($key > ? OR ($key = ? AND io.id > ?))", [$position, $position, $node->id])
                ->orderByRaw("$key asc")->orderBy('io.id', 'asc');
        } else {
            $query->whereRaw("($key < ? OR ($key = ? AND io.id < ?))", [$position, $position, $node->id])
                ->orderByRaw("$key desc")->orderBy('io.id', 'desc');
        }

        // Get total count
        $totalCount = (clone $query)->count();

        // Get limited results (+1 to detect hasMore)
        $items = $query->limit($limit + 1)
            ->get()
            ->map(function ($row) use ($node) {
                $n = $this->formatNode($row);
                $n['parentId'] = $node->parent_id;
                return $n;
            })
            ->all();

        $hasMore = count($items) > $limit;
        if ($hasMore) {
            array_pop($items);
        }

        // Reverse for previous siblings (queried in descending order)
        if ($direction === 'prev') {
            $items = array_reverse($items);
        }

        return [
            'items' => $items,
            'hasMore' => $hasMore,
        ];
    }

    /**
     * Move a node after another node (drag-drop reorder).
     *
     * Uses the nested set negate-close-open-restore pattern.
     * Both nodes must share the same parent (siblings only).
     *
     * @return bool Success
     */
    public function moveAfter(int $id, int $targetId): bool
    {
        return $this->moveSibling($id, $targetId, false);
    }

    /** Move a node before a sibling - the only way to make a node the first child. */
    public function moveBefore(int $id, int $targetId): bool
    {
        return $this->moveSibling($id, $targetId, true);
    }

    private function moveSibling(int $id, int $targetId, bool $before): bool
    {
        if ($id === $targetId) {
            return false;
        }

        DB::beginTransaction();

        try {
            // Audit H-12: both rows read under the shared nested-set lock.
            $node = \AhgCore\Support\NestedSetLock::forParent('information_object', $id);
            $after = \AhgCore\Support\NestedSetLock::forParent('information_object', $targetId);

            if (!$node || !$after || $node->parent_id !== $after->parent_id) {
                DB::rollBack();

                return false;
            }
            // Without nested-set bounds the shifts below would move unrelated
            // records (a null width is 1); TreeMoveService orders those by
            // sibling order instead.
            if (!($node->lft > 0 && $node->rgt > 0 && $after->lft > 0 && $after->rgt > 0)) {
                DB::rollBack();

                return false;
            }

            $width = $node->rgt - $node->lft + 1;
            $newPos = $before ? $after->lft : $after->rgt + 1;

            // Step 1: Temporarily set node values to negative (to avoid conflicts)
            DB::table('information_object')
                ->where('lft', '>=', $node->lft)
                ->where('rgt', '<=', $node->rgt)
                ->update([
                    'lft' => DB::raw('lft * -1'),
                    'rgt' => DB::raw('rgt * -1'),
                ]);

            // Step 2: Close the gap left by the moved node
            DB::table('information_object')
                ->where('lft', '>', $node->rgt)
                ->decrement('lft', $width);

            DB::table('information_object')
                ->where('rgt', '>', $node->rgt)
                ->decrement('rgt', $width);

            // Recalculate newPos if it was affected by the gap closure
            if ($newPos > $node->rgt) {
                $newPos -= $width;
            }

            // Step 3: Open gap at the new position
            DB::table('information_object')
                ->where('lft', '>=', $newPos)
                ->increment('lft', $width);

            DB::table('information_object')
                ->where('rgt', '>=', $newPos)
                ->increment('rgt', $width);

            // Step 4: Move the node to the new position
            $offset = $newPos - $node->lft;
            DB::table('information_object')
                ->where('lft', '<', 0)
                ->update([
                    'lft' => DB::raw('(lft * -1) + ' . $offset),
                    'rgt' => DB::raw('(rgt * -1) + ' . $offset),
                ]);

            // #1333 dual-write: same-parent reorder leaves the closure tree
            // unchanged; only the sibling order moves. Re-derive it from lft.
            app(\AhgCore\Services\ClosureMaintenanceService::class)
                ->resyncSiblingOrder('information_object', $node->parent_id !== null ? (int) $node->parent_id : null);

            DB::commit();

            return true;
        } catch (\Exception $e) {
            DB::rollBack();

            return false;
        }
    }

    private function hierarchy(): \AhgCore\Services\HierarchyQueryService
    {
        return app(\AhgCore\Services\HierarchyQueryService::class);
    }

    /** Whether io has any child; rgt - lft > 1 was false for children without bounds. */
    private static function hasChildrenColumn(): \Illuminate\Contracts\Database\Query\Expression
    {
        return DB::raw('EXISTS (SELECT 1 FROM information_object tv_c WHERE tv_c.parent_id = io.id) AS has_children');
    }

    /** The node's sort key among its siblings: its sibling order, else its lft. */
    private function siblingPosition(object $node): ?int
    {
        $order = $this->hasSiblingOrder() ? DB::table('ahg_node_sibling_order')
            ->where('entity', 'information_object')->where('node_id', $node->id)
            ->value('sibling_order') : null;

        return $order ?? $node->lft;
    }

    private function hasSiblingOrder(): bool
    {
        return \Illuminate\Support\Facades\Schema::hasTable('ahg_node_sibling_order');
    }

    /**
     * Format a database row into a treeview node array.
     */
    private function formatNode(object $row): array
    {
        $hasChildren = (bool) $row->has_children;

        return [
            'id' => (int) $row->id,
            'title' => $row->title ?? '',
            'slug' => $row->slug ?? '',
            'identifier' => $row->identifier ?? '',
            'levelOfDescriptionId' => $row->level_of_description_id ? (int) $row->level_of_description_id : null,
            'parentId' => isset($row->parent_id) ? (int) $row->parent_id : null,
            'lft' => (int) $row->lft,
            'rgt' => (int) $row->rgt,
            'hasChildren' => $hasChildren,
        ];
    }
}
