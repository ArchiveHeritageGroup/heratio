<?php

/**
 * ShelfScanTest - catalogue a bookcase from shelf photos (heratio#1783).
 *
 * The gateway and Open Library are faked with Http::fake, using spine
 * readings from the hand-built Smuts House shelf list.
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

namespace Tests\Feature;

use AhgAiServices\Services\VisionOcrService;
use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgLibrary\Services\LibraryIsbnProviderService;
use AhgLibrary\Services\LibraryService;
use AhgLibrary\Services\ShelfScanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ShelfScanTest extends TestCase
{
    use DatabaseTransactions;

    private string $dir;

    /** Spines as read, left to right (shelf 1 of the Smuts House list, cut down). */
    private const TILE = ['spines' => [
        ['left' => 0.00, 'right' => 0.24, 'title' => 'Defence of Philosophic Doubt', 'author' => 'Arthur James Balfour', 'imprint' => 'Hodder and Stoughton', 'other' => 'New edition, 12/6 net', 'legibility' => 'clear'],
        ['left' => 0.25, 'right' => 0.49, 'title' => '', 'author' => '', 'imprint' => '', 'other' => 'pale paper-covered spine', 'legibility' => 'illegible'],
        ['left' => 0.50, 'right' => 0.74, 'title' => 'Decadence', 'author' => 'A.J. Balfour', 'imprint' => '', 'other' => '', 'legibility' => 'clear'],
        ['left' => 0.75, 'right' => 0.99, 'title' => 'The Foundations of Belief', 'author' => 'Arthur Balfour', 'imprint' => 'Longmans', 'other' => '', 'legibility' => 'probable'],
    ]];

    private const BOOKS = ['books' => [
        ['position' => 1, 'title' => 'A Defence of Philosophic Doubt: Being an Essay on the Foundations of Belief', 'author' => 'Arthur James Balfour', 'author_dates' => '1848-1930', 'first_year' => '1879', 'publisher' => 'London: Macmillan', 'language' => 'English', 'notes' => 'Copy on shelf is a later new edition.'],
        // Nothing was read at position 2; an identification from the neighbours alone must be dropped.
        ['position' => 2, 'title' => 'Essays Speculative and Political', 'author' => 'Arthur James Balfour', 'author_dates' => '', 'first_year' => '', 'publisher' => '', 'language' => '', 'notes' => ''],
        ['position' => 3, 'title' => 'Decadence: Henry Sidgwick Memorial Lecture', 'author' => 'Arthur James Balfour', 'author_dates' => '1848-1930', 'first_year' => '1908', 'publisher' => 'Cambridge: Cambridge University Press', 'language' => 'English', 'notes' => ''],
        ['position' => 4, 'title' => 'The Foundations of Belief: Being Notes Introductory to the Study of Theology', 'author' => 'Arthur James Balfour', 'author_dates' => '1848-1930', 'first_year' => '1895', 'publisher' => 'London: Longmans, Green', 'language' => 'English', 'notes' => ''],
    ]];

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable(ShelfScanService::SPINE)) {
            $this->markTestSkipped('Shelf scan migration not applied to the test database.');
        }
        $this->dir = sys_get_temp_dir().'/shelfscan-test-'.uniqid();
        mkdir($this->dir.'/in', 0775, true);
        config(['heratio.storage_path' => $this->dir.'/storage', 'heratio.uploads_path' => $this->dir.'/uploads']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function service(): ShelfScanService
    {
        // No real one-second waits between Open Library calls in a test.
        return new ShelfScanService(new VisionOcrService, app(LibraryService::class), app(LibraryIsbnProviderService::class), fn () => null);
    }

    private function fakeHttp(): void
    {
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'openlibrary.org')) {
                $title = strtolower((string) ($request->data()['title'] ?? ''));
                $docs = match (true) {
                    str_contains($title, 'defence') => [['key' => '/works/OL1W', 'title' => 'A defence of philosophic doubt', 'author_name' => ['Arthur James Balfour'], 'first_publish_year' => 1879]],
                    str_contains($title, 'decadence') => [['key' => '/works/OL3W', 'title' => 'Decadence', 'author_name' => ['Arthur James Balfour Balfour'], 'first_publish_year' => 1908]],
                    // Same title, wrong author: must not be accepted.
                    str_contains($title, 'foundations') => [['key' => '/works/OL4W', 'title' => 'The foundations of belief', 'author_name' => ['Someone Else'], 'first_publish_year' => 1901]],
                    default => [],
                };

                return Http::response(['docs' => $docs]);
            }
            $prompt = (string) ($request->data()['messages'][0]['content'] ?? '');
            $reply = match (true) {
                str_contains($prompt, 'List every shelf row') => ['shelves' => [['top' => 0.0, 'bottom' => 1.0, 'cut_off' => false]]],
                str_contains($prompt, 'Locate every book spine') => self::TILE,
                str_contains($prompt, 'This is one book spine') => ['title' => '', 'author' => '', 'imprint' => '', 'other' => '', 'legibility' => 'illegible'],
                str_contains($prompt, 'Spines:') => self::BOOKS,
                default => [],
            };

            return Http::response(['message' => ['content' => json_encode($reply)]]);
        });
    }

    private function photo(string $name, string $colour): UploadedFile
    {
        $img = new \Imagick;
        $img->newImage(160, 200, new \ImagickPixel($colour));
        $img->setImageFormat('jpeg');
        $path = $this->dir.'/in/'.$name.'.jpg';
        $img->writeImage($path);

        return new UploadedFile($path, $name.'.jpg', 'image/jpeg', null, true);
    }

    private function shelf(string $photo, int $band, bool $cut, array $titles): array
    {
        $spines = [];
        foreach ($titles as $i => $t) {
            $spines[] = ['title' => $t, 'author' => '', 'imprint' => '', 'other' => '', 'legibility' => $t === '' ? 'illegible' : ($cut ? 'partial' : 'clear'), 'x0' => $i * 40, 'x1' => $i * 40 + 38, 'y0' => 0, 'y1' => 100];
        }

        return ['photo' => $photo, 'band' => $band, 'cut' => $cut, 'top' => 0, 'bottom' => 100, 'spines' => $spines];
    }

    public function test_a_shelf_seen_in_two_photos_is_kept_once_in_its_first_place(): void
    {
        $shelf3 = ['Appearance and Reality', 'Essays on Truth and Reality', 'The Principles of Logic', 'Contemporary Philosophy', 'Science and Religion'];
        $shelves = [
            $this->shelf('121649', 0, false, ['Defence of Philosophic Doubt', 'Decadence', 'Theism and Humanism']),
            $this->shelf('121649', 1, true, $shelf3),
            $this->shelf('121652', 0, false, array_merge($shelf3, [''])),
            $this->shelf('121652', 1, false, ['Holism and Evolution', 'The Mind and its Place in Nature', 'Scientific Thought']),
        ];

        $out = $this->service()->dedupeShelves($shelves);

        $this->assertCount(3, $out);
        $this->assertSame([1, 2, 3], array_column($out, 'shelf'));
        // The uncut reading from the second photo replaces the cut one, in the same place.
        $this->assertSame('121652', $out[1]['photo']);
        $this->assertSame(['121649'], $out[1]['also_in']);
        $this->assertSame([1, 2, 3, 4, 5, 6], array_column($out[1]['spines'], 'position'));
        $this->assertSame('Holism and Evolution', $out[2]['spines'][0]['title']);
    }

    public function test_a_match_needs_title_similarity_over_0_7_and_the_author_surname(): void
    {
        $svc = $this->service();

        $this->assertNotNull($svc->acceptScore('The Foundations of Belief: Being Notes', 'Arthur James Balfour', 'The foundations of belief', ['Arthur James Balfour']));
        $this->assertNull($svc->acceptScore('The Foundations of Belief', 'Arthur James Balfour', 'The foundations of belief', ['Someone Else']));
        $this->assertNull($svc->acceptScore('The Foundations of Belief', 'Arthur James Balfour', 'The Philosophy of Belief', ['Arthur James Balfour']));
        $this->assertLessThanOrEqual(0.7, ShelfScanService::similarity(ShelfScanService::norm('The Philosophy of Belief'), ShelfScanService::norm('The Foundations of Belief')));
        $this->assertSame('balfour', ShelfScanService::surname('Arthur James Balfour; ed. J.A. Smith'));

        // Through the search: the wrong-author candidate is skipped, the right one accepted,
        // and Open Library is called no faster than once a second.
        Http::fake(['openlibrary.org/*' => Http::response(['docs' => [
            ['key' => '/works/OL9W', 'title' => 'Studies in Human Nature', 'author_name' => ['Somebody Else'], 'first_publish_year' => 1950],
            ['key' => '/works/OL7W', 'title' => 'Studies in human nature', 'author_name' => ['J. B. Baillie'], 'first_publish_year' => 1921],
        ]])]);
        $waits = [];
        $svc = new ShelfScanService(new VisionOcrService, app(LibraryService::class), app(LibraryIsbnProviderService::class), function (int $us) use (&$waits) {
            $waits[] = $us;
        });
        $m = $svc->olMatch('https://openlibrary.org', 'Studies in Human Nature', 'James Black Baillie');
        $svc->olMatch('https://openlibrary.org', 'Studies in Human Nature', 'James Black Baillie');

        $this->assertSame('/works/OL7W', $m['key']);
        $this->assertSame('1921', $m['first_year']);
        $this->assertCount(1, $waits);
        $this->assertGreaterThan(900_000, $waits[0]);
    }

    public function test_a_job_keeps_as_read_and_identified_apart_makes_unpublished_drafts_and_reruns_without_duplicates(): void
    {
        $this->fakeHttp();
        $svc = $this->service();
        $jobId = $svc->createOrExtendJob('Test bookcase', [$this->photo('p1', '#884422'), $this->photo('p2', '#224488')], null);

        $svc->run($jobId);

        $job = DB::table(ShelfScanService::JOB)->where('id', $jobId)->first();
        $this->assertSame('done', $job->status, (string) $job->message);
        // Both photos show the same shelf: one shelf of four positions, not two.
        $rows = DB::table(ShelfScanService::SPINE)->where('job_id', $jobId)->orderBy('position')->get();
        $this->assertCount(4, $rows);
        $this->assertSame([1], $rows->pluck('shelf')->unique()->values()->all());
        $this->assertSame([4, 3, 2, 3], [(int) $job->positions_count, (int) $job->identified_count, (int) $job->matched_count, (int) $job->draft_count]);

        // As read and identified are separate fields.
        $this->assertSame('Defence of Philosophic Doubt', $rows[0]->read_title);
        $this->assertSame('A Defence of Philosophic Doubt: Being an Essay on the Foundations of Belief', $rows[0]->id_title);
        $this->assertSame('Hodder and Stoughton', $rows[0]->read_imprint);
        $this->assertSame('London: Macmillan', $rows[0]->id_publisher);
        $this->assertSame('/works/OL1W', $rows[0]->ol_key);
        $this->assertSame('1879', $rows[0]->ol_first_year);
        // Nothing read at position 2: no identification, no draft, and flagged.
        $this->assertNull($rows[1]->id_title);
        $this->assertNull($rows[1]->library_item_id);
        $this->assertSame(1, (int) $rows[1]->to_check);
        // Same title but the wrong author on Open Library: not linked.
        $this->assertNull($rows[3]->ol_key);
        $this->assertSame(1, (int) $rows[3]->to_check);

        // Drafts are unpublished and carry the spine crop as evidence.
        foreach ([$rows[0], $rows[2], $rows[3]] as $r) {
            $ioId = (int) DB::table('library_item')->where('id', $r->library_item_id)->value('information_object_id');
            $this->assertGreaterThan(0, $ioId);
            $this->assertSame(TermId::PUBLICATION_STATUS_DRAFT, (int) DB::table('status')->where('object_id', $ioId)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->value('status_id'));
            $this->assertNotNull($r->evidence_link_id);
            $this->assertSame('evidence', DB::table('information_object_digital_object')->where('id', $r->evidence_link_id)->value('role'));
        }
        $title = DB::table('information_object_i18n')->where('id', DB::table('library_item')->where('id', $rows[0]->library_item_id)->value('information_object_id'))->value('title');
        $this->assertSame($rows[0]->id_title, $title);

        // Every call went to the gateway or to Open Library.
        foreach (Http::recorded() as [$req]) {
            $this->assertTrue(str_contains($req->url(), '/ai/v1/') || str_contains($req->url(), 'openlibrary.org'), $req->url());
        }

        // Confirm keeps the draft unpublished and clears "To check".
        $svc->review((int) $rows[3]->id, ['id_title' => 'The Foundations of Belief', 'legibility' => 'clear'], 'confirm', null);
        $confirmed = DB::table(ShelfScanService::SPINE)->where('id', $rows[3]->id)->first();
        $this->assertSame('confirmed', $confirmed->status);
        $this->assertSame(0, (int) $confirmed->to_check);
        $ioId = (int) DB::table('library_item')->where('id', $rows[3]->library_item_id)->value('information_object_id');
        $this->assertSame(TermId::PUBLICATION_STATUS_DRAFT, (int) DB::table('status')->where('object_id', $ioId)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->value('status_id'));

        // Running again, and uploading the same photos again, updates instead of duplicating.
        $items = DB::table('library_item')->count();
        $links = DB::table('information_object_digital_object')->count();
        $this->assertSame($jobId, $svc->createOrExtendJob('Test bookcase', [$this->photo('p1', '#884422')], null));
        $svc->run($jobId);

        $again = DB::table(ShelfScanService::SPINE)->where('job_id', $jobId)->orderBy('position')->get();
        $this->assertCount(4, $again);
        $this->assertSame($rows->pluck('library_item_id')->all(), $again->pluck('library_item_id')->all());
        $this->assertSame($items, DB::table('library_item')->count());
        $this->assertSame($links, DB::table('information_object_digital_object')->count());
        $this->assertCount(2, json_decode((string) DB::table(ShelfScanService::JOB)->where('id', $jobId)->value('photos'), true));
        // The reviewer's identification survives the re-run.
        $this->assertSame('The Foundations of Belief', DB::table(ShelfScanService::SPINE)->where('id', $rows[3]->id)->value('id_title'));

        // The spreadsheet has the three sheets.
        $path = $this->dir.'/out.xlsx';
        file_put_contents($path, $svc->exportXlsx($jobId));
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $this->assertSame(['About', 'Books', 'Authors'], $book->getSheetNames());
        $this->assertSame('Defence of Philosophic Doubt', $book->getSheetByName('Books')->getCell('D2')->getValue());
    }

    public function test_the_admin_pages_render_and_need_a_login(): void
    {
        $this->fakeHttp();
        $svc = $this->service();
        $jobId = $svc->createOrExtendJob('Page bookcase', [$this->photo('p3', '#446622')], null);
        $svc->run($jobId);
        $spine = DB::table(ShelfScanService::SPINE)->where('job_id', $jobId)->orderBy('position')->first();

        $this->assertAdminGated($this->get('/library-manage/shelf-scan'));

        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'shelfscan-'.$id, 'email' => uniqid('shelfscan-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        $admin = User::findOrFail($id);

        $this->actingAs($admin)->get('/library-manage/shelf-scan')->assertOk()->assertSee('Page bookcase');
        $this->actingAs($admin)->get("/library-manage/shelf-scan/$jobId")->assertOk()->assertSee('p3');
        $this->actingAs($admin)->get("/library-manage/shelf-scan/$jobId/review?filter=all")->assertOk()->assertSee('Defence of Philosophic Doubt');
        $this->actingAs($admin)->get("/library-manage/shelf-scan/spine/{$spine->id}/crop")->assertOk();
        $this->actingAs($admin)->get("/library-manage/shelf-scan/$jobId/export")->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->actingAs($admin)->post("/library-manage/shelf-scan/spine/{$spine->id}", ['id_title' => 'A Defence of Philosophic Doubt', 'legibility' => 'clear', 'action' => 'confirm'])
            ->assertRedirect();
        $this->assertSame('confirmed', DB::table(ShelfScanService::SPINE)->where('id', $spine->id)->value('status'));
    }

    public function test_overlapping_shelf_rows_merge_and_a_missed_shelf_is_still_read(): void
    {
        $bands = $this->service()->shelfBands([
            [0.08, 0.41, false],
            [0.25, 0.60, true],   // shelf 2 marked twice: overlaps the next row by more than half
            [0.27, 0.66, false],
            // 0.66 to 1.0 left uncovered: the cut-off shelf at the bottom edge
        ]);

        $this->assertCount(3, $bands);
        $this->assertEqualsWithDelta(0.25 - 0.02, $bands[1][0], 0.001);
        $this->assertEqualsWithDelta(0.66 + 0.01, $bands[1][1], 0.001);
        $this->assertTrue($bands[2][2], 'the strip at the bottom edge is read as a cut-off row');
        $this->assertEqualsWithDelta(1.0, $bands[2][1], 0.001);
    }

    public function test_a_rerun_matches_published_records_in_the_collection_and_never_duplicates_or_unpublishes_them(): void
    {
        $this->fakeHttp();
        $svc = $this->service();
        $lib = app(LibraryService::class);
        $published = TermId::PUBLICATION_STATUS_PUBLISHED;
        $collection = $lib->create(['title' => 'ZZ Philosophy shelves', 'identifier' => 'ZZ-PHIL', 'publication_status_id' => $published]);
        // Loaded by hand earlier: one by identifier, one only by its shelf location.
        $byIdentifier = $lib->create(['title' => 'A Defence of Philosophic Doubt', 'identifier' => 'ZZ-PHIL-S1-01', 'publisher' => 'Macmillan',
            'parent_id' => $collection, 'publication_status_id' => $published]);
        $byShelf = $lib->create(['title' => 'Decadence', 'identifier' => 'ZZ-OTHER-7', 'responsibility_statement' => 'Arthur James Balfour',
            'shelf_location' => 'Philosophy bookcase, shelf 1 (from top), position 3 (from left)', 'parent_id' => $collection, 'publication_status_id' => $published]);
        $statusOf = fn (int $io) => (int) DB::table('status')->where('object_id', $io)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->value('status_id');
        $items = DB::table('library_item')->count();

        $jobId = $svc->createOrExtendJob('ZZ bookcase', [$this->photo('p4', '#663311')], null, $collection, 'ZZ-PHIL');
        $svc->run($jobId);

        $rows = DB::table(ShelfScanService::SPINE)->where('job_id', $jobId)->orderBy('position')->get()->keyBy('position');
        $ioOf = fn ($r) => (int) DB::table('library_item')->where('id', $r->library_item_id)->value('information_object_id');
        // Positions 1 and 3 are the published records; only position 4 is a new draft.
        $this->assertSame($byIdentifier, $ioOf($rows[1]));
        $this->assertSame($byShelf, $ioOf($rows[3]));
        $this->assertSame($items + 1, DB::table('library_item')->count());
        $this->assertSame([1, 0, 1, 0], [(int) $rows[1]->existing_match, (int) $rows[2]->existing_match, (int) $rows[3]->existing_match, (int) $rows[4]->existing_match]);

        // Published records stay published, keep their values, get only empty fields filled, and no evidence image.
        $this->assertSame($published, $statusOf($byIdentifier));
        $this->assertSame($published, $statusOf($byShelf));
        $item = DB::table('library_item')->where('information_object_id', $byIdentifier)->first();
        $this->assertSame('Macmillan', $item->publisher);
        $this->assertSame('Arthur James Balfour (1848-1930)', $item->responsibility_statement);
        $this->assertSame('A Defence of Philosophic Doubt', DB::table('information_object_i18n')->where('id', $byIdentifier)->value('title'));
        $this->assertNull($rows[1]->evidence_link_id);
        $this->assertSame(0, DB::table('information_object_digital_object')->where('information_object_id', $byIdentifier)->count());
        // The differing imprint goes to the review queue.
        $diff = json_decode((string) $rows[1]->differences, true);
        $this->assertEquals(['record' => 'Macmillan', 'scan' => 'Hodder and Stoughton'], $diff['publisher']);
        $this->assertSame(1, (int) $rows[1]->to_check);
        $this->assertStringContainsString('publisher', (string) $rows[1]->to_check_reason);

        // The new draft is in the collection, numbered like the others, and unpublished.
        $new = $ioOf($rows[4]);
        $this->assertSame($collection, (int) DB::table('information_object')->where('id', $new)->value('parent_id'));
        $this->assertSame('ZZ-PHIL-S1-04', DB::table('information_object')->where('id', $new)->value('identifier'));
        $this->assertSame(TermId::PUBLICATION_STATUS_DRAFT, $statusOf($new));

        // Confirming a catalogued record leaves it published and clears "To check".
        $svc->review((int) $rows[1]->id, ['id_title' => 'Something else entirely', 'legibility' => 'clear'], 'confirm', null);
        $this->assertSame($published, $statusOf($byIdentifier));
        $this->assertSame('A Defence of Philosophic Doubt', DB::table('information_object_i18n')->where('id', $byIdentifier)->value('title'));
        $this->assertSame(0, (int) DB::table(ShelfScanService::SPINE)->where('id', $rows[1]->id)->value('to_check'));

        // A re-run, and a second scan of the same collection, add nothing.
        $svc->run($jobId);
        $other = $svc->createOrExtendJob('ZZ bookcase again', [$this->photo('p5', '#663311')], null, $collection, 'ZZ-PHIL');
        $svc->run($other);
        $this->assertSame($items + 1, DB::table('library_item')->count());
        $this->assertSame($new, $ioOf(DB::table(ShelfScanService::SPINE)->where('job_id', $other)->where('position', 4)->first()));
        $this->assertSame($published, $statusOf($byShelf));
    }

    public function test_the_queued_scan_is_a_chain_of_short_jobs(): void
    {
        $this->fakeHttp();
        $svc = $this->service();
        app()->instance(ShelfScanService::class, $svc);
        $jobId = $svc->createOrExtendJob('Chain bookcase', [$this->photo('c1', '#884422'), $this->photo('c2', '#224488')], null);

        // The chain is one job a photo, then de-duplication, then drafts.
        \Illuminate\Support\Facades\Bus::fake();
        $svc->dispatch($jobId);
        \Illuminate\Support\Facades\Bus::assertChained([
            \AhgLibrary\Jobs\ShelfScanPhotoJob::class,
            \AhgLibrary\Jobs\ShelfScanPhotoJob::class,
            \AhgLibrary\Jobs\ShelfScanDedupeJob::class,
            \AhgLibrary\Jobs\ShelfScanDraftJob::class,
        ]);
        foreach ([new \AhgLibrary\Jobs\ShelfScanPhotoJob($jobId, 0), new \AhgLibrary\Jobs\ShelfScanDedupeJob($jobId),
            new \AhgLibrary\Jobs\ShelfScanIdentifyJob($jobId, 0), new \AhgLibrary\Jobs\ShelfScanDraftJob($jobId)] as $link) {
            $this->assertLessThanOrEqual(1800, $link->timeout);
        }

    }

    public function test_the_chain_on_the_sync_queue_gives_the_same_result_as_a_single_run(): void
    {
        $this->fakeHttp();
        $svc = $this->service();
        app()->instance(ShelfScanService::class, $svc);
        $jobId = $svc->createOrExtendJob('Chain bookcase', [$this->photo('c1', '#884422'), $this->photo('c2', '#224488')], null);

        // De-duplication adds one identification job a shelf to the chain.
        config(['queue.default' => 'sync']);
        $svc->dispatch($jobId);

        $job = DB::table(ShelfScanService::JOB)->where('id', $jobId)->first();
        $this->assertSame('done', $job->status, (string) $job->message);
        $this->assertSame([4, 3, 2, 3], [(int) $job->positions_count, (int) $job->identified_count, (int) $job->matched_count, (int) $job->draft_count]);
        $this->assertSame((int) $job->progress_total, (int) $job->progress_done);
        $this->assertSame(2 + 1 + 1 + 1, (int) $job->progress_total, 'two photos, de-duplication, one shelf, drafts');
    }

    public function test_a_title_invented_for_spines_that_are_not_side_by_side_is_flagged_for_a_reread(): void
    {
        $sp = fn ($t, $a = '') => ['title' => $t, 'author' => $a, 'imprint' => '', 'other' => '', 'legibility' => 'clear', 'x0' => 0, 'x1' => 1];
        $out = $this->service()->flagRepeats([
            $sp('Theism and Humanism', 'Balfour'),
            $sp('The Great Gatsby'),
            $sp('Proceedings 1910-1911'), $sp('Proceedings 1911-1912'), $sp('Proceedings 1908-1909'),
            $sp('Emergent Evolution', 'Lloyd Morgan'),
            $sp('The Great Gatsby'),
            $sp('The Science and Philosophy of the Organism', 'Driesch'),
            $sp('Leib und Seele', 'Driesch'),
            $sp('The Science and Philosophy of the Organism', 'Driesch'),
        ]);

        $this->assertSame(['partial', 'partial'], [$out[1]['legibility'], $out[6]['legibility']]);
        $this->assertTrue($out[1]['suspect']);
        // Three alike side by side with no number and no author are flagged too.
        $run = $this->service()->flagRepeats([$sp('The Great Gatsby'), $sp('The Great Gatsby'), $sp('The Great Gatsby'), $sp('Ethics', 'Aristotle')]);
        $this->assertSame(['partial', 'partial', 'partial', 'clear'], array_column($run, 'legibility'));
        // Numbered volumes side by side, and repeats with an author, are left alone.
        $this->assertSame(['clear', 'clear', 'clear', 'clear', 'clear'], [$out[2]['legibility'], $out[3]['legibility'], $out[4]['legibility'], $out[7]['legibility'], $out[9]['legibility']]);
    }

    public function test_a_spine_read_but_not_identified_gets_a_second_pass_from_its_photo_and_stays_to_check(): void
    {
        $crop = $this->dir.'/crop.jpg';
        $img = new \Imagick;
        $img->newImage(30, 200, new \ImagickPixel('#aa8855'));
        $img->setImageFormat('jpeg');
        $img->writeImage($crop);
        Http::fake(function (Request $request) {
            if (str_contains($request->url(), 'openlibrary.org')) {
                return Http::response(['docs' => []]);
            }
            $prompt = (string) ($request->data()['messages'][0]['content'] ?? '');
            $this->assertStringContainsString('First reading and neighbours', $prompt);
            $this->assertStringContainsString('Alice A. Bailey', $prompt, 'the neighbours are given');
            $this->assertNotEmpty($request->data()['messages'][0]['images'] ?? [], 'the spine photo is sent');
            $this->assertSame(VisionOcrService::DEFAULT_FALLBACK_MODEL, $request->data()['model']);

            return Http::response(['message' => ['content' => json_encode(['title' => 'From Intellect to Intuition', 'author' => 'Alice A. Bailey', 'author_dates' => '1880-1949', 'first_year' => '1932', 'publisher' => '', 'language' => 'English', 'notes' => ''])]]);
        });
        $sp = fn ($t, $id, $a, $c = null) => ['title' => $t, 'author' => '', 'imprint' => '', 'other' => '', 'legibility' => 'probable', 'x0' => 0, 'x1' => 1, 'y0' => 0, 'y1' => 1,
            'position' => 0, 'crop' => $c, 'id_title' => $id, 'id_author' => $a, 'id_author_dates' => '', 'id_first_year' => '', 'id_publisher' => '', 'id_language' => '', 'id_notes' => ''];
        $shelves = [['shelf' => 1, 'photo' => 'p', 'band' => 0, 'cut' => false, 'top' => 0, 'bottom' => 1, 'spines' => [
            array_merge($sp('A Treatise on White Magic', 'A Treatise on White Magic', 'Alice A. Bailey'), ['position' => 1]),
            array_merge($sp('FROM DISTILLED TO ENTI', '', '', $crop), ['position' => 2]),
            array_merge($sp('', '', ''), ['position' => 3, 'legibility' => 'illegible']),
        ]]];

        $out = $this->service()->secondPass($shelves);

        $this->assertSame('FROM DISTILLED TO ENTI', $out[0]['spines'][1]['title'], 'as read is kept');
        $this->assertSame('From Intellect to Intuition', $out[0]['spines'][1]['id_title']);
        $this->assertTrue($out[0]['spines'][1]['second_pass']);
        $this->assertSame('', $out[0]['spines'][2]['id_title'], 'a spine with nothing read is not sent');
        $this->assertCount(1, Http::recorded(), 'one gateway call');

        $jobId = (int) DB::table(ShelfScanService::JOB)->insertGetId(['name' => 'Second pass', 'status' => 'running', 'photos' => '[]', 'created_at' => now(), 'updated_at' => now()]);
        $this->service()->persist($jobId, $this->service()->match($out, false));
        $row = DB::table(ShelfScanService::SPINE)->where('job_id', $jobId)->where('position', 2)->first();
        $this->assertSame(1, (int) $row->to_check);
        $this->assertStringContainsString('spine photo alone', (string) $row->to_check_reason);
    }
}
