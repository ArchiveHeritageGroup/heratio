<?php

/**
 * heratio#1848 - mandates as linked entities.
 *
 * A mandate is a RiC rule (ric_rule). ahg_mandate_link links it to the agents
 * it authorises (entity_type actor) and the functions it governs (entity_type
 * function), with dates in force. Country modules can load their own
 * legislation as a starter list through importStarterList(); the core ships
 * none, so it stays jurisdiction-neutral.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRic\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MandateService
{
    public const TABLE = 'ahg_mandate_link';

    public const ENTITY_TYPES = ['actor', 'function'];

    public function __construct(private ?string $culture = null)
    {
        $this->culture ??= app()->getLocale() ?: 'en';
    }

    public function installed(): bool
    {
        return Schema::hasTable(self::TABLE);
    }

    /** Rule types from the Dropdown Manager (law, regulation, policy, delegation, mandate...). */
    public function types(): array
    {
        return DB::table('ahg_dropdown')->where('taxonomy', 'ric_rule_type')->where('is_active', 1)
            ->orderBy('sort_order')->pluck('label', 'code')->all();
    }

    /** All rules that can be picked as a mandate, by title. */
    public function options(): array
    {
        return DB::table('ric_rule as r')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n as i', 'r.id', $this->culture))
            ->select('r.id', I18nFallback::col('i', 'title', 'title'), 'r.citation')
            ->orderBy('title')->limit(2000)->get()
            ->mapWithKeys(fn ($r) => [$r->id => trim(($r->title ?: '#'.$r->id).($r->citation ? ' ('.$r->citation.')' : ''))])->all();
    }

    /** Mandates linked to an actor or a function, with dates. */
    public function linksFor(string $entityType, int $entityId): array
    {
        if (! $this->installed()) {
            return [];
        }

        return DB::table(self::TABLE.' as l')
            ->join('ric_rule as r', 'r.id', '=', 'l.rule_id')
            ->tap(fn ($q) => I18nFallback::join($q, 'ric_rule_i18n as i', 'r.id', $this->culture))
            ->leftJoin('slug', 'slug.object_id', '=', 'r.id')
            ->where('l.entity_type', $entityType)->where('l.entity_id', $entityId)
            ->orderBy('l.start_date')->orderBy('l.id')
            ->select('l.*', I18nFallback::col('i', 'title', 'title'), 'r.type_id', 'r.citation', 'r.jurisdiction', 'r.text_url',
                'r.start_date as in_force_from', 'r.end_date as in_force_to', 'slug.slug')
            ->get()->all();
    }

    /** Agents and functions a mandate is linked to, with names and slugs. */
    public function linksForRule(int $ruleId): array
    {
        if (! $this->installed()) {
            return [];
        }
        $rows = DB::table(self::TABLE)->where('rule_id', $ruleId)->orderBy('entity_type')->orderBy('start_date')->get();
        foreach ($rows as $r) {
            $r->slug = DB::table('slug')->where('object_id', $r->entity_id)->value('slug');
            $r->name = $r->entity_type === 'actor'
                ? $this->i18n('actor_i18n', 'authorized_form_of_name', $r->entity_id)
                : $this->i18n('function_object_i18n', 'authorized_form_of_name', $r->entity_id);
        }

        return $rows->all();
    }

    private function i18n(string $table, string $col, int $id): ?string
    {
        return DB::table($table)->where('id', $id)->orderByRaw('culture = ? desc', [$this->culture])->value($col);
    }

    public function link(int $ruleId, string $entityType, int $entityId, array $data = [], ?int $userId = null): int
    {
        if (! in_array($entityType, self::ENTITY_TYPES, true)) {
            throw new \InvalidArgumentException('Mandates link to actors or functions.');
        }

        return (int) DB::table(self::TABLE)->insertGetId([
            'rule_id' => $ruleId, 'entity_type' => $entityType, 'entity_id' => $entityId,
            'start_date' => $data['start_date'] ?? null, 'end_date' => $data['end_date'] ?? null,
            'note' => $data['note'] ?? null, 'created_by' => $userId, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function unlink(int $linkId, string $entityType, int $entityId): void
    {
        DB::table(self::TABLE)->where('id', $linkId)->where('entity_type', $entityType)->where('entity_id', $entityId)->delete();
    }

    /** Make a new mandate (a RiC rule) and return its id. */
    public function createMandate(array $data): int
    {
        $id = (new RicEntityService($this->culture))->createRule([
            'title' => $data['title'], 'type_id' => $data['type_id'] ?? 'mandate',
            'jurisdiction' => $data['jurisdiction'] ?? null,
            'start_date' => $data['in_force_from'] ?? null, 'end_date' => $data['in_force_to'] ?? null,
            'description' => $data['description'] ?? null,
        ]);
        DB::table('ric_rule')->where('id', $id)->update([
            'citation' => $data['citation'] ?? null, 'text_url' => $data['text_url'] ?? null,
        ]);

        return $id;
    }

    /**
     * Load a starter list of mandates (a country module's legislation, for
     * example). Rows: title, type_id, citation, jurisdiction, in_force_from,
     * in_force_to, text_url. A row whose citation (or title) already exists is
     * skipped, so the list can be loaded again safely.
     *
     * @return int number of mandates added
     */
    public function importStarterList(array $rows): int
    {
        $added = 0;
        foreach ($rows as $row) {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $exists = ! empty($row['citation'])
                ? DB::table('ric_rule')->where('citation', $row['citation'])->exists()
                : DB::table('ric_rule_i18n')->where('title', $title)->exists();
            if ($exists) {
                continue;
            }
            $this->createMandate($row + ['title' => $title]);
            $added++;
        }

        return $added;
    }
}
