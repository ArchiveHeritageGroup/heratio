<?php

/**
 * WritesShelfDrafts - part of ShelfScanService (heratio#1783): store spines, unpublished draft records, the review queue, counts and the spreadsheet export.
 *
 * Split out of ShelfScanService for the H-26 complexity rule; it is used only
 * by that class and shares its constants and state.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace AhgLibrary\Services\ShelfScan;

use AhgCore\Constants\TermId;
use AhgCore\Services\AttachedDigitalObjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

trait WritesShelfDrafts
{
    /** Upsert spine rows by (job, shelf, position) and create or update their drafts. */
    public function persist(int $jobId, array $shelves): void
    {
        $job = DB::table(self::JOB)->where('id', $jobId)->first();
        foreach ($shelves as $shelf) {
            foreach ($shelf['spines'] as $sp) {
                $key = ['job_id' => $jobId, 'shelf' => $shelf['shelf'], 'position' => $sp['position']];
                $existing = DB::table(self::SPINE)->where($key)->first();
                $reviewed = $existing && $existing->status !== 'pending';
                [$toCheck, $reason] = self::toCheck($sp['legibility'], (string) ($sp['id_notes'] ?? ''));
                if (! empty($sp['second_pass'])) {
                    [$toCheck, $reason] = [true, trim($reason.'; '.__('Identified from the spine photo alone: confirm from the title page'), '; ')];
                }

                $row = [
                    'photo' => $shelf['photo'],
                    'bbox' => json_encode(['x0' => $sp['x0'] ?? null, 'x1' => $sp['x1'] ?? null, 'y0' => $sp['y0'] ?? null, 'y1' => $sp['y1'] ?? null]),
                    'crop_path' => $sp['crop'] ?? null,
                    'read_title' => self::str($sp['title'], 500) ?: null,
                    'read_author' => self::str($sp['author'], 255) ?: null,
                    'read_imprint' => self::str($sp['imprint'], 255) ?: null,
                    'read_other' => self::str($sp['other'], 500) ?: null,
                    'legibility' => $sp['legibility'],
                    'updated_at' => now(),
                ];
                // A reviewer's identification is never overwritten by a re-run.
                if (! $reviewed) {
                    $row += [
                        'id_title' => ($sp['id_title'] ?? '') ?: null,
                        'id_author' => ($sp['id_author'] ?? '') ?: null,
                        'id_author_dates' => ($sp['id_author_dates'] ?? '') ?: null,
                        'id_first_year' => ($sp['id_first_year'] ?? '') ?: null,
                        'id_publisher' => ($sp['id_publisher'] ?? '') ?: null,
                        'id_language' => ($sp['id_language'] ?? '') ?: null,
                        'id_notes' => ($sp['id_notes'] ?? '') ?: null,
                        'ol_key' => ($sp['ol_key'] ?? '') ?: null,
                        'ol_first_year' => ($sp['ol_first_year'] ?? '') ?: null,
                        'match_score' => $sp['match_score'] ?? null,
                        'to_check' => $toCheck ? 1 : 0,
                        'to_check_reason' => $reason ?: null,
                    ];
                }
                if ($existing) {
                    DB::table(self::SPINE)->where('id', $existing->id)->update($row);
                    $id = (int) $existing->id;
                } else {
                    $id = (int) DB::table(self::SPINE)->insertGetId($key + $row + ['status' => 'pending', 'created_at' => now()]);
                }
                if (! $reviewed) {
                    $this->syncDraft($id, $job);
                }
            }
        }
        DB::table(self::JOB)->where('id', $jobId)->update($this->counts($jobId));
    }

    /**
     * Create or update the unpublished library item draft for one spine row
     * and attach its crop as evidence. Rows with nothing read get no draft.
     *
     * A record already in the catalogue for this shelf and position (see
     * findExisting) is used instead of a new draft, and is never unpublished
     * or overwritten: only its empty fields are filled, and fields that differ
     * are listed on the row for review.
     */
    public function syncDraft(int $spineId, object $job): ?int
    {
        $s = DB::table(self::SPINE)->where('id', $spineId)->first();
        $title = $s ? (string) ($s->id_title ?: $s->read_title) : '';
        if ($title === '' || $s->status === 'rejected') {
            return null;
        }

        $notes = array_filter([
            __('Drafted from a shelf photo (shelf scan #:job, :photo).', ['job' => $s->job_id, 'photo' => $s->photo]),
            $s->read_title || $s->read_author ? __('Spine reads: :text.', ['text' => implode(' / ', array_filter([$s->read_title, $s->read_author, $s->read_imprint, $s->read_other]))]) : null,
            $s->id_first_year || $s->id_publisher ? __('Work first published :year, :publisher.', ['year' => $s->id_first_year ?: '?', 'publisher' => $s->id_publisher ?: '?']) : null,
            $s->ol_first_year ? __('Open Library first year :year (for comparison only; often a reprint).', ['year' => $s->ol_first_year]) : null,
            $s->id_notes,
            $s->to_check_reason ? __('To check: :reason.', ['reason' => $s->to_check_reason]) : null,
        ]);
        $data = [
            'title' => mb_substr($title, 0, 1024),
            'responsibility_statement' => trim(($s->id_author ?: $s->read_author).($s->id_author_dates ? ' ('.$s->id_author_dates.')' : '')) ?: null,
            // The imprint on the spine is this copy's publisher; the first
            // publisher of the work stays in the note.
            'publisher' => $s->read_imprint,
            'edition_statement' => $s->read_other,
            'shelf_location' => mb_substr($job->name.', '.__('shelf :shelf, position :position', ['shelf' => $s->shelf, 'position' => $s->position]), 0, 255),
            'openlibrary_id' => $s->ol_key ? basename((string) $s->ol_key) : null,
            'openlibrary_url' => $s->ol_key ? self::OL_DEFAULT_HOST.$s->ol_key : null,
            'general_note' => implode("\n", $notes),
        ];

        $ioId = $s->library_item_id ? DB::table('library_item')->where('id', $s->library_item_id)->value('information_object_id') : null;
        $existing = (bool) $s->existing_match;
        if (! $ioId && ($found = $this->findExisting($job, (int) $s->shelf, (int) $s->position))) {
            [$ioId, $existing] = [$found, true];
            DB::table(self::SPINE)->where('id', $spineId)->update([
                'library_item_id' => DB::table('library_item')->where('information_object_id', $found)->value('id'),
                'existing_match' => 1,
            ]);
        }
        if ($ioId && $existing) {
            unset($data['general_note']);
            $this->fillExisting($spineId, (int) $ioId, $data);

            return (int) $ioId;
        }

        if ($ioId && ($slug = $this->library->getSlug((int) $ioId))) {
            $this->library->update($slug, $data);
        } else {
            $ioId = $this->library->create($data + [
                'material_type' => 'monograph',
                'publication_status_id' => TermId::PUBLICATION_STATUS_DRAFT,
                'parent_id' => $job->collection_id ?: 1,
                'identifier' => $job->identifier_prefix ? self::identifier((string) $job->identifier_prefix, (int) $s->shelf, (int) $s->position) : null,
            ]);
            DB::table(self::SPINE)->where('id', $spineId)->update([
                'library_item_id' => DB::table('library_item')->where('information_object_id', $ioId)->value('id'),
                'evidence_link_id' => null,
            ]);
            $s->evidence_link_id = null;
        }

        if (! $s->evidence_link_id && $s->crop_path && is_file($s->crop_path) && AttachedDigitalObjectService::available()) {
            try {
                // upload() moves the file it is given, so it gets a copy.
                $tmp = tempnam(sys_get_temp_dir(), 'spine').'.jpg';
                copy($s->crop_path, $tmp);
                $link = app(AttachedDigitalObjectService::class)->attach(
                    (int) $ioId,
                    new UploadedFile($tmp, 'spine-s'.$s->shelf.'-p'.$s->position.'.jpg', 'image/jpeg', null, true),
                    __('Spine photo, shelf :shelf position :position', ['shelf' => $s->shelf, 'position' => $s->position]),
                    'evidence'
                );
                DB::table(self::SPINE)->where('id', $spineId)->update(['evidence_link_id' => $link]);
            } catch (\Throwable $e) {
                Log::warning('[ahg-library] shelf scan evidence attach failed for spine '.$spineId.': '.$e->getMessage());
            }
        }

        return (int) $ioId;
    }

    /** The identifier for a shelf position, as the hand-loaded records have it: PREFIX-S1-01. */
    public static function identifier(string $prefix, int $shelf, int $position): string
    {
        return sprintf('%s-S%d-%02d', $prefix, $shelf, $position);
    }

    /**
     * A library record already in the catalogue for this shelf position: by
     * identifier (PREFIX-S<shelf>-<pos>, with or without a leading zero), or
     * by a shelf location naming the same shelf and position. Only records in
     * the job's collection are considered; without a collection or a prefix
     * nothing is matched, so a scan never claims another bookcase's records.
     */
    public function findExisting(object $job, int $shelf, int $position): ?int
    {
        if (! $job->collection_id && ! $job->identifier_prefix) {
            return null;
        }
        $q = DB::table('information_object as io')->join('library_item as li', 'li.information_object_id', '=', 'io.id');
        if ($job->collection_id) {
            $c = DB::table('information_object')->where('id', $job->collection_id)->first(['id', 'lft', 'rgt']);
            if (! $c) {
                return null;
            }
            $q->where(function ($w) use ($c) {
                $w->where('io.parent_id', $c->id);
                if ((int) $c->lft > 0 && (int) $c->rgt > (int) $c->lft) {
                    $w->orWhere(fn ($r) => $r->where('io.lft', '>', $c->lft)->where('io.rgt', '<', $c->rgt));
                }
            });
        }
        if ($job->identifier_prefix) {
            $p = (string) $job->identifier_prefix;
            $id = (clone $q)->whereIn('io.identifier', [self::identifier($p, $shelf, $position), sprintf('%s-S%d-%d', $p, $shelf, $position)])->value('io.id');
            if ($id) {
                return (int) $id;
            }
        }
        if ($job->collection_id) {
            foreach ((clone $q)->whereNotNull('li.shelf_location')->get(['io.id', 'li.shelf_location']) as $r) {
                if (preg_match('/\bshelf\s+'.$shelf.'\b.*\bposition\s+'.$position.'\b/i', (string) $r->shelf_location)) {
                    return (int) $r->id;
                }
            }
        }

        return null;
    }

    /**
     * Fill only the empty fields of a record that was already in the
     * catalogue, and list the fields whose values differ from the scan.
     */
    private function fillExisting(int $spineId, int $ioId, array $data): void
    {
        $cur = $this->library->getById($ioId);
        if (! $cur) {
            return;
        }
        $fill = [];
        $diff = [];
        foreach ($data as $k => $v) {
            if ($v === null || $v === '') {
                continue;
            }
            $have = trim((string) ($cur->{$k} ?? ''));
            if ($have === '') {
                $fill[$k] = $v;
            } elseif (in_array($k, ['title', 'responsibility_statement', 'publisher', 'edition_statement', 'openlibrary_url'], true) && ! self::sameValue($k, $have, (string) $v)) {
                $diff[$k] = ['record' => $have, 'scan' => (string) $v];
            }
        }
        if ($fill && ($slug = $this->library->getSlug($ioId))) {
            $this->library->update($slug, $fill);
        }

        $row = ['existing_match' => 1, 'differences' => $diff ? json_encode($diff, JSON_UNESCAPED_UNICODE) : null];
        if ($diff) {
            $reason = (string) DB::table(self::SPINE)->where('id', $spineId)->value('to_check_reason');
            $row['to_check'] = 1;
            $row['to_check_reason'] = mb_substr(implode('; ', array_filter([$reason, __('Differs from the catalogue record: :fields', ['fields' => implode(', ', array_keys($diff))])])), 0, 255);
        }
        DB::table(self::SPINE)->where('id', $spineId)->update($row);
    }

    private static function sameValue(string $field, string $a, string $b): bool
    {
        if ($field === 'title') {
            return self::similarity(self::norm(self::shortTitle($a)), self::norm(self::shortTitle($b))) > 0.9;
        }
        [$a, $b] = [self::norm($a), self::norm($b)];

        return $a === $b || str_contains($a, $b) || str_contains($b, $a);
    }

    /**
     * Save a reviewer's identification. Confirm clears "To check" and keeps
     * the draft unpublished; reject leaves the draft as it is, unpublished.
     */
    public function review(int $spineId, array $fields, string $action, ?int $userId): void
    {
        $s = DB::table(self::SPINE)->where('id', $spineId)->first();
        if (! $s) {
            return;
        }
        $row = array_intersect_key($fields, array_flip(['id_title', 'id_author', 'id_author_dates', 'id_first_year', 'id_publisher', 'id_language', 'id_notes', 'legibility']));
        $row = array_map(fn ($v) => $v === '' ? null : $v, $row);
        $row['updated_at'] = now();
        if (in_array($action, ['confirm', 'reject'], true)) {
            $row += ['status' => $action === 'confirm' ? 'confirmed' : 'rejected', 'reviewed_by' => $userId, 'reviewed_at' => now()];
        }
        DB::table(self::SPINE)->where('id', $spineId)->update($row);

        if ($action !== 'reject') {
            $this->syncDraft($spineId, DB::table(self::JOB)->where('id', $s->job_id)->first());
        }
        if ($action === 'confirm') {
            // After the sync, which may list differences again for a catalogue record.
            DB::table(self::SPINE)->where('id', $spineId)->update(['to_check' => 0, 'to_check_reason' => null]);
        }
        DB::table(self::JOB)->where('id', $s->job_id)->update($this->counts((int) $s->job_id));
    }

    /** @return array<string,int> */
    public function counts(int $jobId): array
    {
        $q = fn () => DB::table(self::SPINE)->where('job_id', $jobId);

        return [
            'positions_count' => $q()->count(),
            'identified_count' => $q()->whereNotNull('id_title')->count(),
            'matched_count' => $q()->whereNotNull('ol_key')->count(),
            'draft_count' => $q()->whereNotNull('library_item_id')->where('existing_match', 0)->count(),
        ];
    }

    /** "To check" from the legibility grade and the identification note, as in the hand-built list. */
    public static function toCheck(string $legibility, string $notes): array
    {
        $reasons = [];
        if (in_array($legibility, ['probable', 'partial'], true)) {
            $reasons[] = __('Confirm from the title page');
        }
        if ($legibility === 'illegible') {
            $reasons[] = __('Take the book out and read the title page');
        }
        if (preg_match('/\b(edition|reprint|copy on shelf)\b/i', $notes)) {
            $reasons[] = __('Record the edition and date of this copy');
        }

        return [$reasons !== [], implode('; ', $reasons)];
    }

    /** Legibility codes from the Dropdown Manager, falling back to the seeded four. */
    public static function legibilityCodes(): array
    {
        return self::labels('library_spine_legibility', self::LEGIBILITY);
    }

    /**
     * code => label for a Dropdown Manager taxonomy, or the given codes when
     * the taxonomy is not there.
     *
     * @param  list<string>  $fallback
     */
    public static function labels(string $taxonomy, array $fallback): array
    {
        try {
            $codes = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)->orderBy('sort_order')->pluck('label', 'code')->all();
            if ($codes) {
                return $codes;
            }
        } catch (\Throwable) {
        }

        return array_combine($fallback, array_map('ucfirst', $fallback));
    }

    // ── Spreadsheet ──────────────────────────────────────────────────────

    /** Books, Authors and About sheets as an xlsx binary. */
    public function exportXlsx(int $jobId): string
    {
        $job = DB::table(self::JOB)->where('id', $jobId)->first();
        $rows = DB::table(self::SPINE)->where('job_id', $jobId)->orderBy('shelf')->orderBy('position')->get();

        $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet;
        $about = $book->getActiveSheet()->setTitle('About');
        $books = $book->createSheet()->setTitle('Books');
        $authors = $book->createSheet()->setTitle('Authors');

        $head = [__('Shelf (top=1)'), __('Position (left=1)'), __('Photo'), __('Spine title (as read)'), __('Spine author (as read)'),
            __('Spine imprint (as read)'), __('Other spine marks'), __('Reading'), __('Identified title'), __('Author'), __('Author dates'),
            __('First published'), __('First publisher'), __('Language'), __('Open Library'), __('Open Library first year'), __('To check'),
            __('Notes'), __('Review status'), __('Record'), __('Already catalogued'), __('Differences (record / scan)')];
        $data = [$head];
        $byAuthor = [];
        $legCount = array_fill_keys(self::LEGIBILITY, 0);
        foreach ($rows as $r) {
            $legCount[$r->legibility] = ($legCount[$r->legibility] ?? 0) + 1;
            $slug = $r->library_item_id ? DB::table('library_item as li')->join('slug', 'slug.object_id', '=', 'li.information_object_id')->where('li.id', $r->library_item_id)->value('slug') : null;
            $data[] = [$r->shelf, $r->position, $r->photo, $r->read_title, $r->read_author, $r->read_imprint, $r->read_other, $r->legibility,
                $r->id_title, $r->id_author, $r->id_author_dates, $r->id_first_year, $r->id_publisher, $r->id_language,
                $r->ol_key ? self::OL_DEFAULT_HOST.$r->ol_key : null, $r->ol_first_year, $r->to_check ? ($r->to_check_reason ?: __('Yes')) : null,
                $r->id_notes, $r->status, $slug ? url('/library/'.$slug) : null,
                $r->existing_match ? __('Yes') : null, $r->differences ? implode('; ', array_map(fn ($k, $d) => $k.': '.$d['record'].' / '.$d['scan'], array_keys(json_decode($r->differences, true)), json_decode($r->differences, true))) : null];
            if ($r->id_author) {
                $byAuthor[$r->id_author.'|'.$r->id_author_dates][] = $r->id_title;
            }
        }
        $books->fromArray($data, null, 'A1', true);

        uksort($byAuthor, fn ($a, $b) => [count($byAuthor[$b]), $a] <=> [count($byAuthor[$a]), $b]);
        $adata = [[__('Author'), __('Dates'), __('Books on these shelves'), __('Titles')]];
        foreach ($byAuthor as $k => $titles) {
            [$name, $dates] = explode('|', $k, 2);
            $adata[] = [$name, $dates, count($titles), implode(' | ', array_unique($titles))];
        }
        $authors->fromArray($adata, null, 'A1', true);

        $c = $this->counts($jobId);
        $photos = array_column(json_decode((string) $job->photos, true) ?: [], 'name');
        $about->fromArray([
            [(string) $job->name.' - '.__('shelf list')],
            [__('Source'), __(':n photographs: :list.', ['n' => count($photos), 'list' => implode(', ', $photos)])],
            [__('Method'), __('Each spine was read from enlarged crops of the photographs, then the book was identified (full title, author, first edition) and checked against Open Library. The "as read" columns record only what is visible on the spine; the "Identified" columns describe the work, not necessarily this copy.')],
            [__('Reading'), __('clear :clear, probable :probable, partial :partial, illegible :illegible - :total shelf positions in all.', $legCount + ['total' => $c['positions_count']])],
            [__('Open Library'), __(':n rows link to a matching Open Library work. Its first-year figure often reflects a reprint and is shown for comparison only.', ['n' => $c['matched_count']])],
            [__('Limits'), __('Edition, date and condition of each copy can only be confirmed from the title page. Rows marked "To check" need the book in hand. Every catalogue record made from this list is an unpublished draft.')],
        ], null, 'A1', true);

        foreach ([$books, $authors, $about] as $sheet) {
            $last = $sheet->getHighestColumn();
            $sheet->getStyle('A1:'.$last.$sheet->getHighestRow())->applyFromArray([
                'font' => ['name' => 'Arial', 'size' => 10],
                'alignment' => ['wrapText' => true, 'vertical' => 'top'],
            ]);
        }
        foreach ([$books, $authors] as $sheet) {
            $last = $sheet->getHighestColumn();
            $sheet->getStyle('A1:'.$last.$sheet->getHighestRow())->getBorders()->getAllBorders()->setBorderStyle('thin');
            $sheet->getStyle('A1:'.$last.'1')->applyFromArray([
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '10373E']],
            ]);
            $sheet->freezePane('A2');
            $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
        }
        foreach ([7, 8, 17, 34, 22, 22, 22, 10, 46, 28, 12, 10, 30, 9, 38, 10, 30, 50, 12, 40, 10, 50] as $i => $w) {
            $books->getColumnDimensionByColumn($i + 1)->setWidth($w);
        }
        foreach ([40, 14, 10, 120] as $i => $w) {
            $authors->getColumnDimensionByColumn($i + 1)->setWidth($w);
        }
        $about->getColumnDimension('A')->setWidth(16);
        $about->getColumnDimension('B')->setWidth(120);
        $about->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $about->getStyle('A2:A10')->getFont()->setBold(true);

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book);
        ob_start();
        $writer->save('php://output');
        $bin = (string) ob_get_clean();
        $book->disconnectWorksheets();

        return $bin;
    }

    // ── Helpers ──────────────────────────────────────────────────────────
}
