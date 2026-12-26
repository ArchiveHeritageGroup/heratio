<?php

/**
 * heratio#1845 - one function: file plan class, ISDF function, RiC Activity type.
 *
 * A function (function_object) is the hub. File plan classes point at it
 * (rm_fileplan_node.function_object_id); records sit under a class
 * (rm_record_fileplan_node) and so under its function; retention hangs off
 * the class's disposal class and schedule; agents perform it, recorded either
 * as an ISAAR relation or as a dated authority-function link
 * (ahg_actor_function_link). This service reads all of those as one.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgFunctionManage\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FunctionHubService
{
    public function __construct(private ?string $culture = null)
    {
        $this->culture ??= app()->getLocale() ?: 'en';
    }

    private function has(string $table): bool
    {
        static $seen = [];

        return $seen[$table] ??= Schema::hasTable($table);
    }

    private function functionName(int $id): ?string
    {
        return DB::table('function_object_i18n')->where('id', $id)->orderByRaw('culture = ? desc', [$this->culture])->value('authorized_form_of_name');
    }

    /** All functions, id => name, for pickers. */
    public function options(): array
    {
        return DB::table('function_object as f')
            ->leftJoin('function_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'f.id')->where('i.culture', $this->culture))
            ->orderBy('i.authorized_form_of_name')->limit(5000)
            ->pluck('i.authorized_form_of_name', 'f.id')->map(fn ($n, $id) => $n ?: '#'.$id)->all();
    }

    /** File plan classes that are this function, with their retention rule. */
    public function fileplanNodes(int $functionId): array
    {
        if (! $this->has('rm_fileplan_node')) {
            return [];
        }

        return DB::table('rm_fileplan_node as n')
            ->leftJoin('rm_disposal_class as dc', 'dc.id', '=', 'n.disposal_class_id')
            ->leftJoin('rm_retention_schedule as rs', 'rs.id', '=', 'dc.retention_schedule_id')
            ->where('n.function_object_id', $functionId)
            ->orderBy('n.lft')
            ->select('n.id', 'n.code', 'n.title', 'n.node_type', 'n.retention_period', 'n.disposal_action', 'n.parent_id',
                'dc.id as disposal_class_id', 'dc.class_ref', 'dc.title as disposal_class_title', 'dc.retention_period_years',
                'dc.retention_trigger', 'dc.disposal_action as class_disposal_action',
                'rs.schedule_ref', 'rs.title as schedule_title', 'rs.disposal_authority_number')
            ->get()->all();
    }

    /** Records filed under this function's classes. */
    public function records(int $functionId, int $limit = 200): array
    {
        if (! $this->has('rm_record_fileplan_node') || ! $this->has('rm_fileplan_node')) {
            return [];
        }

        return DB::table('rm_record_fileplan_node as r')
            ->join('rm_fileplan_node as n', 'n.id', '=', 'r.fileplan_node_id')
            ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'r.information_object_id')->where('i.culture', $this->culture))
            ->leftJoin('information_object as io', 'io.id', '=', 'r.information_object_id')
            ->leftJoin('slug', 'slug.object_id', '=', 'r.information_object_id')
            ->where('n.function_object_id', $functionId)
            ->orderBy('io.identifier')->limit($limit)
            ->select('r.information_object_id as id', 'io.identifier', 'i.title', 'slug.slug', 'n.code as class_code')
            ->get()->all();
    }

    /**
     * Agents that perform this function, from both stores: ISAAR relations
     * (either direction) and dated authority-function links.
     */
    public function agents(int $functionId): array
    {
        $out = [];
        $rel = DB::table('relation')
            ->where(fn ($q) => $q->where('subject_id', $functionId)->orWhere('object_id', $functionId))
            ->get(['subject_id', 'object_id', 'start_date', 'end_date']);
        foreach ($rel as $r) {
            $actorId = (int) ($r->subject_id == $functionId ? $r->object_id : $r->subject_id);
            if (DB::table('actor')->where('id', $actorId)->exists()) {
                $out[$actorId] ??= $this->agentRow($actorId, null, $r->start_date ?? null, $r->end_date ?? null);
            }
        }
        if ($this->has('ahg_actor_function_link')) {
            foreach (DB::table('ahg_actor_function_link')->where('function_id', $functionId)->orderBy('sort_order')->get() as $l) {
                $out[(int) $l->actor_id] = $this->agentRow((int) $l->actor_id, $l->relation_type, $l->date_from, $l->date_to);
            }
        }

        return array_values($out);
    }

    private function agentRow(int $actorId, ?string $role, ?string $from, ?string $to): object
    {
        return (object) [
            'id' => $actorId,
            'name' => DB::table('actor_i18n')->where('id', $actorId)->orderByRaw('culture = ? desc', [$this->culture])->value('authorized_form_of_name'),
            'slug' => DB::table('slug')->where('object_id', $actorId)->value('slug'),
            'role' => $role, 'date_from' => $from, 'date_to' => $to,
        ];
    }

    /** Functions an agent performs, from both stores, with dates. */
    public function functionsForAgent(int $actorId): array
    {
        $out = [];
        $rel = DB::table('relation')
            ->where(fn ($q) => $q->where('subject_id', $actorId)->orWhere('object_id', $actorId))
            ->get(['subject_id', 'object_id', 'start_date', 'end_date']);
        foreach ($rel as $r) {
            $fid = (int) ($r->subject_id == $actorId ? $r->object_id : $r->subject_id);
            if (DB::table('function_object')->where('id', $fid)->exists()) {
                $out[$fid] ??= $this->functionRow($fid, null, $r->start_date ?? null, $r->end_date ?? null);
            }
        }
        if ($this->has('ahg_actor_function_link')) {
            foreach (DB::table('ahg_actor_function_link')->where('actor_id', $actorId)->orderBy('sort_order')->get() as $l) {
                if (DB::table('function_object')->where('id', $l->function_id)->exists()) {
                    $out[(int) $l->function_id] = $this->functionRow((int) $l->function_id, $l->relation_type, $l->date_from, $l->date_to);
                }
            }
        }

        return array_values($out);
    }

    private function functionRow(int $fid, ?string $role, ?string $from, ?string $to): object
    {
        return (object) ['id' => $fid, 'name' => $this->functionName($fid), 'slug' => DB::table('slug')->where('object_id', $fid)->value('slug'),
            'role' => $role, 'date_from' => $from, 'date_to' => $to];
    }

    /** The function a record sits under, through its file plan class; null when none. */
    public function functionForRecord(int $ioId): ?object
    {
        if (! $this->has('rm_record_fileplan_node')) {
            return null;
        }
        $row = DB::table('rm_record_fileplan_node as r')
            ->join('rm_fileplan_node as n', 'n.id', '=', 'r.fileplan_node_id')
            ->leftJoin('rm_disposal_class as dc', 'dc.id', '=', 'n.disposal_class_id')
            ->where('r.information_object_id', $ioId)
            ->select('n.id as node_id', 'n.code', 'n.title as node_title', 'n.function_object_id', 'dc.class_ref', 'dc.title as disposal_class_title')
            ->first();
        if (! $row) {
            return null;
        }
        $row->function_name = $row->function_object_id ? $this->functionName((int) $row->function_object_id) : null;
        $row->function_slug = $row->function_object_id ? DB::table('slug')->where('object_id', $row->function_object_id)->value('slug') : null;

        return $row;
    }
}
