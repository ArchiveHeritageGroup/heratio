<?php

/**
 * ShelfScanService - catalogue a bookcase from shelf photos (heratio#1783).
 *
 * The steps follow the hand-built Smuts House shelf list (20 November 2026):
 *
 *   1. Shelves. The fast vision model marks each shelf row on a reduced copy
 *      of the photo (top and bottom as fractions of the height).
 *   2. Tiles. Each shelf is cut into overlapping tiles, enlarged 2x, and every
 *      spine is read left to right: title, author and imprint as printed,
 *      other marks, and a legibility grade. Spines seen in two tiles are
 *      merged by their position on the photo. A spine graded partial or
 *      illegible is cropped on its own, enlarged 4x and re-read with the
 *      fallback model.
 *   3. De-duplication. A shelf seen in two photos (the bottom of one and the
 *      top of the next) is recognised by its run of titles; the better
 *      reading is kept, in the place where the shelf was first seen.
 *   4. Identification. The text model is given each shelf's readings in
 *      order and identifies the works, using the author order of the shelf to
 *      resolve worn spines from the books beside them. As read and identified
 *      values are kept in separate fields.
 *   5. Matching. Open Library search, 1 request a second. A match is accepted
 *      only when the title similarity is over 0.7 and the author's surname
 *      matches. Its first_publish_year is kept for comparison only.
 *   6. Drafts. Each spine with a title becomes an unpublished library item
 *      draft with its spine crop attached as evidence. Running the job again
 *      updates its rows and drafts by shelf and position.
 *
 * Every model call goes through the AI gateway via VisionOcrService::chat().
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

namespace AhgLibrary\Services;

use AhgAiServices\Services\VisionOcrService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ShelfScanService
{
    use ShelfScan\ReadsShelfPhotos;
    use ShelfScan\IdentifiesSpines;
    use ShelfScan\WritesShelfDrafts;

    public const JOB = 'library_shelf_scan_job';

    public const SPINE = 'library_shelf_scan_spine';

    public const LEGIBILITY = ['clear', 'probable', 'partial', 'illegible'];

    public const MATCH_THRESHOLD = 0.7;

    private const OL_DEFAULT_HOST = 'https://openlibrary.org';

    private const TILE_OVERLAP = 0.25;

    private const PROMPT_SHELVES = <<<'TXT'
Locate every shelf row of books in the image, from top to bottom, including a row cut off by the top or bottom edge of the image.
Output JSON only: {"shelves": [...]} with one object per row, each with:
"bbox_2d": [x1, y1, x2, y2] in pixels, covering the book spines of that row;
"cut_off": true when the row is cut off by the top or bottom edge, otherwise false.
TXT;

    // The fast vision model places boxes in pixels of the image it is given
    // (bbox_2d), not in fractions; asked for fractions it spaces them evenly.
    private const PROMPT_TILE = <<<'TXT'
Locate every book spine in the image, from left to right, and read it. Spine text often runs vertically.
Output JSON only: {"spines": [...]} with one object per spine, each with:
"bbox_2d": [x1, y1, x2, y2] in pixels;
"title", "author", "imprint": the words printed on the spine for each, copied exactly, or "" if none can be read;
"other": other printed marks (edition, series, volume, price), or "";
"legibility": "clear", "probable", "partial" or "illegible".
TXT;

    /** Tiles are sent with sides in multiples of 28 and at least 896 x 896 pixels, so the model reads them unresized. */
    private const TILE_SIDE = 896;

    private const PROMPT_SPINE = <<<'TXT'
This is one book spine, enlarged from a shelf photo. Read what is printed on it exactly, without correcting, completing or guessing words that are not visible.
Reply only with JSON: {"title":"","author":"","imprint":"","other":"","legibility":"clear"}
legibility is one of clear, probable, partial or illegible. Use an empty string for anything not printed or not readable.
TXT;

    private const PROMPT_IDENTIFY = <<<'TXT'
These are the book spines on one library shelf, read left to right from a photo. "title", "author" and "imprint" are what is printed on the spine; "other" is any other mark.
Books on this shelf stand roughly in order of author surname, so the books beside a worn or partly read spine help to identify it.
For each position identify the published work: its full title, the author's full name, the author's life dates (for example 1848-1930), the year of the first edition, the first publisher (place: publisher) and the language.
Leave a field empty when you are not reasonably sure. Do not identify a spine from its neighbours alone when nothing on it could be read.
A reading that does not fit the shelf at all (for example a famous novel among works of philosophy) is probably a misreading: leave its identification empty and say so in the notes.
Add a short note when the identification is uncertain or the copy looks like a later edition.
Reply only with JSON: {"books":[{"position":1,"title":"","author":"","author_dates":"","first_year":"","publisher":"","language":"","notes":""}]}

Spines:
TXT;

    private const PROMPT_SECOND_PASS = <<<'TXT'
This is one book spine from a library shelf, enlarged from a photo. A first reading of it is given below with the books standing beside it, which are shelved roughly in order of author surname.
Identify the published work on this spine from what you can see, using the first reading and the neighbours only as hints. Leave every field empty when you cannot identify it with reasonable confidence; never name a famous book that does not match the spine.
Reply only with JSON: {"title":"","author":"","author_dates":"","first_year":"","publisher":"","language":"","notes":""}

First reading and neighbours:
TXT;

    /** @var callable fn(int $microseconds): void */
    private $sleep;

    private float $lastOlCall = 0.0;

    private int $failedCalls = 0;

    private int $calls = 0;

    public function __construct(
        private VisionOcrService $vision,
        private LibraryService $library,
        private LibraryIsbnProviderService $providers,
        ?callable $sleep = null,
    ) {
        $this->sleep = $sleep ?? static fn (int $us) => usleep($us);
    }

    // ── Jobs ─────────────────────────────────────────────────────────────

    /** Root folder for photos and crops, under the Heratio storage path (not the shared uploads). */
    public static function storageRoot(): string
    {
        return rtrim((string) config('heratio.storage_path', base_path('uploads')), '/').'/library/shelf-scan';
    }

    /**
     * Create a job for a bookcase, or add photos to the job of the same name,
     * so uploading the same bookcase again re-runs that job. Photos already in
     * the job (same checksum) are not added twice.
     *
     * A collection and identifier prefix, when given, are stored on the job:
     * existing records are matched there, and new drafts are made there.
     *
     * @param  list<UploadedFile>  $files
     */
    public function createOrExtendJob(string $name, array $files, ?int $userId, ?int $collectionId = null, ?string $identifierPrefix = null): int
    {
        $name = trim($name);
        $job = DB::table(self::JOB)->where('name', $name)->orderByDesc('id')->first();
        $jobId = $job ? (int) $job->id : (int) DB::table(self::JOB)->insertGetId([
            'name' => $name, 'status' => 'queued', 'photos' => '[]', 'created_by' => $userId,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $photos = json_decode((string) ($job->photos ?? '[]'), true) ?: [];
        $known = array_column($photos, 'sha1');
        $dir = self::storageRoot().'/'.$jobId.'/photos';
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        foreach ($files as $file) {
            $sha1 = sha1_file($file->getRealPath());
            if (in_array($sha1, $known, true)) {
                continue;
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
            $file->move($dir, $sha1.'.'.$ext);
            $photos[] = ['sha1' => $sha1, 'file' => $sha1.'.'.$ext, 'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)];
            $known[] = $sha1;
        }
        usort($photos, fn ($a, $b) => strcmp($a['name'], $b['name']));

        $update = ['photos' => json_encode($photos), 'status' => 'queued', 'message' => null, 'updated_at' => now()];
        if ($collectionId) {
            $update['collection_id'] = $collectionId;
        }
        if ($identifierPrefix !== null && trim($identifierPrefix) !== '') {
            $update['identifier_prefix'] = trim($identifierPrefix);
        }
        DB::table(self::JOB)->where('id', $jobId)->update($update);

        return $jobId;
    }

    /**
     * Queue a job as a chain: one job a photo, then de-duplication (which
     * adds one identification job a shelf to the chain), then matching and
     * drafts. Each link stays well inside the queue timeout.
     */
    public function dispatch(int $jobId): void
    {
        $photos = json_decode((string) DB::table(self::JOB)->where('id', $jobId)->value('photos'), true) ?: [];
        $this->start($jobId, count($photos));
        $chain = [];
        foreach (array_keys($photos) as $i) {
            $chain[] = new \AhgLibrary\Jobs\ShelfScanPhotoJob($jobId, $i);
        }
        $chain[] = new \AhgLibrary\Jobs\ShelfScanDedupeJob($jobId);
        $chain[] = new \AhgLibrary\Jobs\ShelfScanDraftJob($jobId);
        \Illuminate\Support\Facades\Bus::chain($chain)->dispatch();
    }

    /** Run (or re-run) a stored job end to end in this process, as the artisan command does. */
    public function run(int $jobId): void
    {
        $photos = json_decode((string) DB::table(self::JOB)->where('id', $jobId)->value('photos'), true) ?: [];
        $this->start($jobId, count($photos));
        try {
            foreach (array_keys($photos) as $i) {
                $this->photoStage($jobId, $i);
            }
            for ($n = $this->dedupeStage($jobId), $i = 0; $i < $n; $i++) {
                $this->identifyStage($jobId, $i);
            }
            $this->draftStage($jobId);
        } catch (\Throwable $e) {
            $this->fail($jobId, $e);
        }
    }

    public function start(int $jobId, int $photoCount): void
    {
        $dir = self::storageRoot().'/'.$jobId;
        foreach (glob($dir.'/readings/*.json') ?: [] as $f) {
            unlink($f);
        }
        $this->progress($jobId, ['status' => 'queued', 'started_at' => now(), 'finished_at' => null,
            'progress_done' => 0, 'progress_total' => $photoCount + 2, 'message' => __('Reading the shelves')]);
    }

    public function fail(int $jobId, \Throwable $e): void
    {
        Log::warning('[ahg-library] shelf scan '.$jobId.' failed: '.$e->getMessage());
        $this->progress($jobId, ['status' => 'failed', 'finished_at' => now(), 'message' => mb_substr($e->getMessage(), 0, 500)]);
    }

    /** Stage 1, one photo: find its shelves, read the spines, save the readings. */
    public function photoStage(int $jobId, int $index): void
    {
        $photos = json_decode((string) DB::table(self::JOB)->where('id', $jobId)->value('photos'), true) ?: [];
        $p = $photos[$index] ?? null;
        if (! $p) {
            return;
        }
        $this->progress($jobId, ['status' => 'running', 'message' => __('Reading the shelves')]);
        $dir = self::storageRoot().'/'.$jobId;
        [$calls, $failed] = [$this->calls, $this->failedCalls];
        $shelves = $this->readPhoto($p['name'], $dir.'/photos/'.$p['file'], $dir.'/crops');
        if ($this->calls > $calls && $this->failedCalls - $failed === $this->calls - $calls) {
            throw new \RuntimeException('The AI gateway did not answer. Try again during the day.');
        }
        $this->writeJson($dir.'/readings/'.sprintf('%03d', $index).'.json', $shelves);
        DB::table(self::JOB)->where('id', $jobId)->increment('progress_done');
    }

    /** Stage 2: de-duplicate the shelves of all photos; returns the number of shelves. */
    public function dedupeStage(int $jobId): int
    {
        $dir = self::storageRoot().'/'.$jobId;
        $all = [];
        foreach (glob($dir.'/readings/*.json') ?: [] as $f) {
            foreach ($this->readJson($f) as $shelf) {
                $all[] = $shelf;
            }
        }
        $shelves = $this->dedupeShelves($all);
        $this->writeJson($dir.'/shelves.json', $shelves);
        DB::table(self::JOB)->where('id', $jobId)->update(['progress_total' => DB::raw('progress_total + '.count($shelves)), 'message' => __('Identifying the books')]);
        DB::table(self::JOB)->where('id', $jobId)->increment('progress_done');

        return count($shelves);
    }

    /** Stage 3, one shelf: identify its books. */
    public function identifyStage(int $jobId, int $shelfIndex): void
    {
        $path = self::storageRoot().'/'.$jobId.'/shelves.json';
        $shelves = $this->readJson($path);
        if (! isset($shelves[$shelfIndex])) {
            return;
        }
        $shelves[$shelfIndex] = $this->secondPass($this->identify([$shelves[$shelfIndex]]))[0];
        $this->writeJson($path, $shelves);
        DB::table(self::JOB)->where('id', $jobId)->increment('progress_done');
    }

    /** Stage 4: match against Open Library, then write the rows and drafts. */
    public function draftStage(int $jobId): void
    {
        $this->progress($jobId, ['message' => __('Matching against Open Library')]);
        $shelves = $this->match($this->readJson(self::storageRoot().'/'.$jobId.'/shelves.json'));
        $this->progress($jobId, ['message' => __('Creating drafts')]);
        $this->persist($jobId, $shelves);
        DB::table(self::JOB)->where('id', $jobId)->increment('progress_done');
        $this->progress($jobId, array_merge(['status' => 'done', 'finished_at' => now(), 'message' => null], $this->counts($jobId)));
    }

    private function writeJson(string $path, array $data): void
    {
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        file_put_contents($path, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    private function readJson(string $path): array
    {
        return is_file($path) ? (json_decode((string) file_get_contents($path), true) ?: []) : [];
    }

    /**
     * Read, de-duplicate, identify and match, writing nothing to the database.
     *
     * @param  array<string,string>  $paths  photo name => file
     * @return array{shelves: list<array>, counts: array<string,int>}
     */
    public function dryRun(array $paths, ?string $cropDir = null): array
    {
        return $this->summary($this->match($this->secondPass($this->identify($this->scan($paths, $cropDir))), false));
    }

    /**
     * Replay saved readings (the JSON a dry run writes): de-duplicate,
     * identify, second pass and match again without reading the photos.
     * Writes nothing to the database.
     */
    public function replay(array $shelves): array
    {
        return $this->summary($this->match($this->secondPass($this->identify($this->dedupeShelves($shelves))), false));
    }

    private function summary(array $shelves): array
    {
        $counts = ['positions' => 0, 'identified' => 0, 'matched' => 0, 'shelves' => count($shelves)];
        foreach ($shelves as $s) {
            foreach ($s['spines'] as $sp) {
                $counts['positions']++;
                $counts['identified'] += ($sp['id_title'] ?? '') !== '' ? 1 : 0;
                $counts['matched'] += ($sp['ol_key'] ?? '') !== '' ? 1 : 0;
            }
        }

        return ['shelves' => $shelves, 'counts' => $counts + ['gateway_calls' => $this->calls, 'gateway_failures' => $this->failedCalls]];
    }

    // ── Steps 1-3: shelves, tiles, de-duplication ────────────────────────

    /**
     * @param  array<string,string>  $paths  photo name => file, in shelf order
     * @return list<array{photo: string, band: int, cut: bool, top: int, bottom: int, spines: list<array>}>
     */
    public function scan(array $paths, ?string $cropDir = null, ?callable $tick = null): array
    {
        $all = [];
        foreach ($paths as $name => $path) {
            foreach ($this->readPhoto((string) $name, $path, $cropDir) as $shelf) {
                $all[] = $shelf;
            }
            if ($tick) {
                $tick();
            }
        }

        return $this->dedupeShelves($all);
    }

    private function progress(int $jobId, array $fields): void
    {
        DB::table(self::JOB)->where('id', $jobId)->update($fields + ['updated_at' => now()]);
    }

    /** One gateway call, parsed as JSON; null when the call or the parse failed. */
    private function askJson(string $model, string $prompt, ?string $imageBase64 = null): ?array
    {
        $this->calls++;
        $images = $imageBase64 !== null ? [$imageBase64] : [];
        $reply = $this->vision->chat($model, $prompt, $images, true);
        if ($reply === null) {
            // One retry: the gateway answers 500 while a model is loading,
            // and a busy node can time out once.
            ($this->sleep)(5_000_000);
            $reply = $this->vision->chat($model, $prompt, $images, true);
        }
        if ($reply === null) {
            $this->failedCalls++;

            return null;
        }
        $reply = (string) preg_replace('/<think>.*?<\/think>/s', '', $reply);
        $a = strpos($reply, '{');
        $b = strrpos($reply, '}');
        $data = $a !== false && $b !== false ? json_decode(substr($reply, $a, $b - $a + 1), true) : null;

        return is_array($data) ? $data : null;
    }

    private static function str(mixed $v, int $max): string
    {
        return mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $max);
    }

    /** Lower-case letters and spaces only, for comparing titles. */
    public static function norm(string $s): string
    {
        return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/[^\p{L} ]/u', '', mb_strtolower($s))));
    }

    /** 0..1, the same measure as difflib's ratio in the hand-built list (2 x matches / total length). */
    public static function similarity(string $a, string $b): float
    {
        if ($a === '' && $b === '') {
            return 1.0;
        }
        similar_text($a, $b, $pct);

        return $pct / 100;
    }

    /** The title before a subtitle or volume statement. */
    public static function shortTitle(string $title): string
    {
        $t = trim(preg_split('/[:(]/', $title)[0] ?? $title);

        return trim((string) preg_replace('/,?\s+(vol|band)\b.*$/i', '', $t));
    }

    /** The first author's surname, lower case; empty when no author is known. */
    public static function surname(string $author): string
    {
        $first = trim(preg_split('/;|\band\b/', $author)[0] ?? '');
        $first = trim((string) preg_replace('/^(ed\.|edited by)\s+/i', '', $first));
        $first = trim(explode(',', $first)[0]);
        $words = preg_split('/\s+/', $first, -1, PREG_SPLIT_NO_EMPTY);

        return $words ? mb_strtolower((string) end($words)) : '';
    }
}
