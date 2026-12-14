<?php

/**
 * AccessionIntakeService - data behind the accession side pages (appraisal,
 * valuation, containers, checklist, attachments, timeline, intake
 * configuration and numbering).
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

namespace AhgAccessionManage\Services;

use AhgCore\Support\I18nFallback;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * These pages used to be shells: the controller passed empty collections and
 * the POST handlers redirected with a success message without saving. This
 * ports the PSIS ahgAccessionManagePlugin services (AccessionIntakeService,
 * AccessionAppraisalService, AccessionContainerService) onto the same
 * accession_* tables, which Heratio already installs.
 */
class AccessionIntakeService
{
    public function __construct(private string $culture = 'en') {}

    // ── Appraisal & valuation ─────────────────────────────────────

    public function currentAppraisal(int $accessionId): ?object
    {
        return DB::table('accession_appraisal')->where('accession_id', $accessionId)
            ->orderByDesc('id')->first();
    }

    public function saveAppraisal(int $accessionId, array $data, ?int $userId): int
    {
        $id = (int) DB::table('accession_appraisal')->insertGetId([
            'accession_id' => $accessionId,
            'appraiser_id' => $userId,
            'appraisal_type' => $data['appraisal_type'] ?: 'archival',
            'significance' => $data['significance'] ?: null,
            'recommendation' => $data['recommendation'] ?: 'pending',
            'summary' => $data['notes'] ?: null,
            'appraised_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->addTimelineEvent($accessionId, 'appraised', $userId, 'Appraisal recorded: '.($data['appraisal_type'] ?: 'archival'));

        return $id;
    }

    public function appraisalTemplates(): Collection
    {
        return DB::table('accession_appraisal_template')->orderBy('name')->orderBy('id')->get();
    }

    /** Valuation rows in the shape the valuation page reads (type, amount). */
    public function valuations(int $accessionId): Collection
    {
        return DB::table('accession_valuation_history')->where('accession_id', $accessionId)
            ->orderByDesc('valuation_date')->orderByDesc('id')
            ->get()->map(function ($v) {
                $v->type = $v->valuation_type;
                $v->amount = (float) $v->monetary_value;

                return $v;
            });
    }

    // ── Containers ────────────────────────────────────────────────

    /**
     * Intake containers (accession_container) followed by the storage
     * containers linked to the accession (Link physical storage), so the
     * page shows the same boxes the record page lists.
     */
    public function containers(int $accessionId): Collection
    {
        $intake = DB::table('accession_container')->where('accession_id', $accessionId)
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn ($c) => (object) [
                'type' => $c->container_type, 'name' => $c->label, 'barcode' => $c->barcode,
                'location' => $c->location_detail, 'condition' => $c->condition_status,
                'item_count' => (int) $c->item_count, 'url' => null,
            ]);
        $linked = (new AccessionService($this->culture))->getPhysicalObjects($accessionId)
            ->map(fn ($p) => (object) [
                'type' => $p->type_name, 'name' => $p->name, 'barcode' => null,
                'location' => $p->location, 'condition' => null, 'item_count' => null,
                'url' => route('physicalobject.show', $p->slug),
            ]);

        return $intake->concat($linked)->values();
    }

    // ── Checklist ─────────────────────────────────────────────────

    /**
     * The accession's checklist. Before the first save there are no rows, so
     * the default template's items are shown with keys t0, t1, ... which
     * saveChecklist() turns into rows.
     */
    public function checklist(int $accessionId): Collection
    {
        $rows = DB::table('accession_intake_checklist')->where('accession_id', $accessionId)
            ->orderBy('sort_order')->orderBy('id')->get();
        if ($rows->isNotEmpty()) {
            return $rows->map(fn ($r) => (object) ['id' => $r->id, 'label' => $r->label, 'completed' => (bool) $r->is_completed]);
        }

        return collect($this->templateItems())->values()
            ->map(fn ($item, $i) => (object) ['id' => 't'.$i, 'label' => $item['label'] ?? '', 'completed' => false]);
    }

    /** @param array<int,string> $checked ids (or t-keys) of the ticked items; all others are unticked. */
    public function saveChecklist(int $accessionId, array $checked, ?int $userId): void
    {
        DB::transaction(function () use ($accessionId, $checked, $userId) {
            if (! DB::table('accession_intake_checklist')->where('accession_id', $accessionId)->exists()) {
                $checked = $this->materialiseTemplate($accessionId, $checked);
            }
            $checked = array_map('intval', $checked);
            foreach (DB::table('accession_intake_checklist')->where('accession_id', $accessionId)->get() as $row) {
                $on = in_array((int) $row->id, $checked, true);
                if ($on !== (bool) $row->is_completed) {
                    DB::table('accession_intake_checklist')->where('id', $row->id)->update([
                        'is_completed' => $on ? 1 : 0,
                        'completed_by' => $on ? $userId : null,
                        'completed_at' => $on ? now() : null,
                    ]);
                }
            }
        });
    }

    private function templateItems(): array
    {
        $tpl = DB::table('accession_intake_template')->orderByDesc('is_default')->orderBy('id')->value('items');
        $items = json_decode((string) $tpl, true);

        return is_array($items) ? array_values($items) : [];
    }

    /** Create the rows from the template and translate t-keys to the new row ids. */
    private function materialiseTemplate(int $accessionId, array $checked): array
    {
        $map = [];
        foreach ($this->templateItems() as $i => $item) {
            $map['t'.$i] = (string) DB::table('accession_intake_checklist')->insertGetId([
                'accession_id' => $accessionId,
                'label' => (string) ($item['label'] ?? ''),
                'sort_order' => (int) ($item['sort_order'] ?? $i),
                'created_at' => now(),
            ]);
        }

        return array_map(fn ($v) => $map[$v] ?? $v, $checked);
    }

    // ── Attachments ───────────────────────────────────────────────

    public function attachmentDir(int $accessionId): string
    {
        return rtrim((string) config('heratio.storage_path', storage_path('app')), '/').'/accession-attachments/'.$accessionId;
    }

    public function attachments(int $accessionId): Collection
    {
        return DB::table('accession_attachment')->where('accession_id', $accessionId)
            ->orderByDesc('created_at')->orderByDesc('id')->get()
            ->map(function ($a) use ($accessionId) {
                $a->url = route('accession.attachments-download', [$accessionId, $a->id]);
                $a->stored_name = $a->filename;
                $a->filename = $a->original_name;

                return $a;
            });
    }

    public function storeAttachment(int $accessionId, UploadedFile $file, ?string $category, ?string $description, ?int $userId): int
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $stored = uniqid('att_', true).($ext !== '' ? '.'.$ext : '');
        $size = (int) $file->getSize(); // both are gone once the file is moved
        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');
        $file->move($this->attachmentDir($accessionId), $stored);

        $id = (int) DB::table('accession_attachment')->insertGetId([
            'accession_id' => $accessionId,
            'filename' => $stored,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime_type' => $mime,
            'file_size' => $size,
            'category' => $category ?: 'general',
            'description' => $description ?: null,
            'uploaded_by' => $userId,
            'created_at' => now(),
        ]);
        $this->addTimelineEvent($accessionId, 'note', $userId, 'Attachment added: '.$file->getClientOriginalName());

        return $id;
    }

    /** Absolute path of an attachment of this accession, or null. */
    public function attachmentPath(int $accessionId, int $attachmentId): ?array
    {
        $a = DB::table('accession_attachment')->where('id', $attachmentId)->where('accession_id', $accessionId)->first();
        if (! $a || basename($a->filename) !== $a->filename) {
            return null;
        }
        $path = $this->attachmentDir($accessionId).'/'.$a->filename;

        return is_file($path) ? ['path' => $path, 'name' => $a->original_name, 'mime' => $a->mime_type] : null;
    }

    // ── Timeline ──────────────────────────────────────────────────

    public function addTimelineEvent(int $accessionId, string $type, ?int $userId, ?string $description = null): void
    {
        DB::table('accession_timeline')->insert([
            'accession_id' => $accessionId, 'event_type' => $type, 'actor_id' => $userId,
            'description' => $description, 'created_at' => now(),
        ]);
    }

    /**
     * Workflow log entries and the accession's recorded events (the Event(s)
     * table on the record), newest first, in the shape the page reads.
     */
    public function timeline(int $accessionId): Collection
    {
        $log = DB::table('accession_timeline as t')
            ->leftJoin('user as u', 'u.id', '=', 't.actor_id')
            ->where('t.accession_id', $accessionId)
            ->select('t.created_at', 't.event_type', 't.description', 'u.username')
            ->get()
            ->map(fn ($t) => (object) [
                'created_at' => (string) $t->created_at, 'action' => ucfirst(str_replace('_', ' ', $t->event_type)),
                'user_name' => $t->username, 'notes' => $t->description,
            ]);
        $events = (new AccessionService($this->culture))->getAccessionEvents($accessionId)
            ->map(fn ($e) => (object) [
                'created_at' => (string) $e->date, 'action' => (string) $e->type_name,
                'user_name' => $e->agent, 'notes' => $e->note,
            ]);

        return $log->concat($events)->sortByDesc('created_at')->values();
    }

    // ── Intake configuration & numbering ──────────────────────────

    public function config(string $key): ?string
    {
        $v = DB::table('accession_config')->where('config_key', $key)->whereNull('tenant_id')->orderByDesc('id')->value('config_value');

        return $v === null ? null : (string) $v;
    }

    public function setConfig(string $key, ?string $value): void
    {
        $id = DB::table('accession_config')->where('config_key', $key)->whereNull('tenant_id')->orderByDesc('id')->value('id');
        if ($id) {
            DB::table('accession_config')->where('id', $id)->update(['config_value' => $value, 'updated_at' => now()]);
        } else {
            DB::table('accession_config')->insert(['config_key' => $key, 'config_value' => $value, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    /** A configured default term id, only while the term is still in its taxonomy. */
    public function defaultTermId(string $key, int $taxonomyId): ?int
    {
        $id = (int) $this->config($key);

        return $id > 0 && DB::table('term')->where('id', $id)->where('taxonomy_id', $taxonomyId)->exists() ? $id : null;
    }

    public function numberingMask(): string
    {
        return (string) (DB::table('ahg_settings')->where('setting_key', 'accession_numbering_mask')->value('setting_value') ?: 'ACC-{YYYY}-{####}');
    }

    /** The mask is the same ahg_settings key Settings > Accessions edits and nextAccessionNumber() reads. */
    public function saveNumberingMask(string $mask, ?int $userId): void
    {
        DB::table('ahg_settings')->updateOrInsert(
            ['setting_key' => 'accession_numbering_mask'],
            ['setting_value' => $mask, 'setting_group' => 'accession', 'updated_by' => $userId, 'updated_at' => now()]
        );
    }

    /** Accessions in the intake queue page: every accession with its workflow status. */
    public function queueRows(): Collection
    {
        return DB::table('accession')
            ->tap(fn ($q) => I18nFallback::join($q, 'accession_i18n', 'accession.id', $this->culture))
            ->leftJoin('slug', 'accession.id', '=', 'slug.object_id')
            ->leftJoin('accession_v2', 'accession_v2.accession_id', '=', 'accession.id')
            ->select('accession.id', 'accession.identifier', 'accession.date', 'slug.slug', 'accession.processing_status_id',
                'accession.processing_priority_id', 'accession_v2.status as workflow_status', I18nFallback::col('accession_i18n', 'title', 'title'))
            ->orderByDesc('accession.id')->limit(200)->get()
            ->map(function ($r) {
                $r->status_name = I18nFallback::value('term_i18n', $r->processing_status_id, 'name', $this->culture) ?? $r->workflow_status;
                $r->priority_name = I18nFallback::value('term_i18n', $r->processing_priority_id, 'name', $this->culture);

                return $r;
            });
    }
}
