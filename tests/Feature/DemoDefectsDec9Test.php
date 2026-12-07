<?php

/**
 * Defects found before the 9 Dec 2026 client demo.
 *
 * - /exhibition listed cancelled and archived exhibitions as Currently Open and
 *   as calendar openings; the counter and the list used different rules, and
 *   the object count included withdrawn placements and deleted records.
 * - Deleting a gallery artwork left its valuations and live exhibition
 *   placements behind (museum delete left the placements too).
 * - The ingest Map page showed "Map &amp; Enrich" and its Data Preview showed
 *   "Row 1 -" with no values for gallery sessions.
 * - Success messages were shown twice: by the layout and by the page itself.
 * - The report builder PDF printed its Generated time in UTC.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU Affero General Public License v3.0 or later.
 */

namespace Tests\Feature;

use AhgArtworkRequest\Services\ArtworkRequestService as Requests;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgExhibition\Services\ExhibitionService;
use AhgGallery\Services\GalleryService;
use AhgIngest\Services\IngestService;
use AhgMuseum\Services\MuseumService;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemoDefectsDec9Test extends TestCase
{
    use DatabaseTransactions;

    private ?User $admin = null;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        AclService::forgetUser();
    }

    private function admin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dd9-'.$id, 'email' => uniqid('dd9-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $this->admin = User::findOrFail($id);
    }

    private function as()
    {
        return $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class);
    }

    /** A record with a slug; returns [id, slug]. */
    private function record(string $title): array
    {
        $lft = random_int(950000000, 959000000) * 2;
        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "DD9-$io", 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => "$title $io"]);
        DB::table('slug')->insert(['object_id' => $io, 'slug' => "dd9-rec-$io"]);

        return [$io, "dd9-rec-$io"];
    }

    private function exhibition(string $status, string $open, ?string $close): int
    {
        return (int) DB::table('exhibition')->insertGetId([
            'title' => "DD9 $status ".uniqid(), 'slug' => 'dd9-'.uniqid(), 'exhibition_type' => 'temporary',
            'status' => $status, 'opening_date' => $open, 'closing_date' => $close,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function place(int $exhibitionId, int $ioId, bool $withdrawn = false): int
    {
        return (int) DB::table('exhibition_object')->insertGetId([
            'exhibition_id' => $exhibitionId, 'information_object_id' => $ioId,
            'withdrawn_at' => $withdrawn ? now() : null, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    // ------------------------------------------------------------ 1. exhibitions

    public function test_dashboard_panels_follow_status_and_counter_matches_list(): void
    {
        DB::table('exhibition')->delete();
        $past = now()->subDays(10)->toDateString();
        $future = now()->addDays(10)->toDateString();
        $later = now()->addDays(20)->toDateString();

        $open = $this->exhibition('open', $past, $later);
        $closing = $this->exhibition('closing', $past, $future);
        $canceled = $this->exhibition('canceled', $past, $later);
        $archived = $this->exhibition('archived', $past, $later);
        $planned = $this->exhibition('planning', $future, $later);
        $canceledFuture = $this->exhibition('canceled', $future, $later);

        $svc = new ExhibitionService('en');
        $current = array_column($svc->getCurrentExhibitions(50), 'id');
        $this->assertEqualsCanonicalizing([$open, $closing], array_map('intval', $current));
        $this->assertSame(count($current), $svc->getStatistics()['current_exhibitions']);

        $upcoming = array_map('intval', array_column($svc->getUpcomingExhibitions(50), 'id'));
        $this->assertSame([$planned], $upcoming);
        $this->assertSame(1, $svc->getStatistics()['upcoming_exhibitions']);

        DB::table('exhibition_event')->insert(['exhibition_id' => $canceled, 'title' => 'DD9 cancelled talk', 'event_type' => 'lecture', 'event_date' => $future, 'created_at' => now(), 'updated_at' => now()]);
        $titles = implode('|', array_column($svc->getCalendarEvents(30, 50), 'title'));
        $this->assertStringNotContainsString('DD9 canceled', $titles);
        $this->assertStringNotContainsString('DD9 archived', $titles);
        $this->assertStringNotContainsString('DD9 cancelled talk', $titles);
        $this->assertStringContainsString('DD9 planning', $titles);
        unset($canceledFuture, $archived);
    }

    public function test_object_count_counts_current_existing_objects_only(): void
    {
        $ex = $this->exhibition('open', now()->subDay()->toDateString(), now()->addDays(5)->toDateString());
        [$live] = $this->record('DD9 live');
        [$gone] = $this->record('DD9 withdrawn');
        $this->place($ex, $live);
        $this->place($ex, $gone, true);
        $this->place($ex, 2147480000); // record no longer exists

        $row = collect((new ExhibitionService('en'))->getCurrentExhibitions(500))->firstWhere('id', $ex);
        $this->assertNotNull($row);
        $this->assertSame(1, (int) $row['object_count']);
    }

    // ------------------------------------------------------------ 2. deletes

    public function test_gallery_delete_removes_valuations_and_withdraws_placements(): void
    {
        $this->as();
        [$io, $slug] = $this->record('DD9 gallery delete');
        DB::table('gallery_valuation')->insert(['object_id' => $io, 'valuation_type' => 'insurance', 'value_amount' => 1000, 'currency' => 'ZAR', 'valuation_date' => '2026-11-01']);
        $ex = $this->exhibition('open', '2026-11-01', '2027-01-31');
        $eo = $this->place($ex, $io);

        app(GalleryService::class)->delete($slug);

        $this->assertSame(0, DB::table('gallery_valuation')->where('object_id', $io)->count());
        $row = DB::table('exhibition_object')->where('id', $eo)->first();
        $this->assertNotNull($row, 'placement history was deleted');
        $this->assertNotNull($row->withdrawn_at);
    }

    public function test_museum_delete_withdraws_placements(): void
    {
        $this->as();
        [$io, $slug] = $this->record('DD9 museum delete');
        $eo = $this->place($this->exhibition('open', '2026-11-01', '2027-01-31'), $io);

        app(MuseumService::class)->delete($slug);

        $this->assertNotNull(DB::table('exhibition_object')->where('id', $eo)->value('withdrawn_at'));
    }

    // ------------------------------------------------------------ 3. ingest map

    public function test_map_page_escapes_once_and_previews_mapped_values(): void
    {
        $svc = new IngestService();
        $sid = $svc->createSession($this->admin()->id, ['title' => 'DD9 map', 'sector' => 'gallery', 'standard' => 'cco']);
        DB::table('ingest_session')->where('id', $sid)->update(['sector' => 'gallery', 'source' => 'wizard']);
        DB::table('ingest_row')->insert(['session_id' => $sid, 'row_number' => 1, 'data' => json_encode(['Title of work' => 'Harbour at Dusk', 'Maker' => 'Example Artist'])]);
        DB::table('ingest_mapping')->insert([
            ['session_id' => $sid, 'source_column' => 'Title of work', 'target_field' => 'title', 'is_ignored' => 0],
            ['session_id' => $sid, 'source_column' => 'Maker', 'target_field' => 'creator', 'is_ignored' => 0],
        ]);

        $html = $this->as()->get("/ingest/$sid/map")->assertOk()->getContent();
        $this->assertStringNotContainsString('&amp;amp;', $html);
        $this->assertStringContainsString('Harbour at Dusk', $html);
        $this->assertStringContainsString('Example Artist', $html);
    }

    // ------------------------------------------------------------ 4. flash once

    public function test_valuation_saved_message_shows_once(): void
    {
        [$io] = $this->record('DD9 flash valuation');
        $html = $this->as()->withSession(['success' => 'DD9 Valuation saved.'])
            ->get(route('gallery.valuations', ['object_id' => $io]))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'DD9 Valuation saved.'));
    }

    public function test_request_submitted_message_shows_once(): void
    {
        [$io] = $this->record('DD9 flash request');
        $rid = Requests::create([
            'requester_user_id' => $this->admin()->id, 'requester_name' => 'dd9', 'requester_email' => 'dd9@example.test',
            'department' => 'Law', 'purpose' => 'office', 'requested_from' => '2027-01-05', 'requested_to' => '2027-02-05',
            'placement_building' => 'B', 'placement_room' => '1', 'placement_occupant' => 'X',
        ], [$io], true);
        $html = $this->as()->withSession(['success' => 'DD9 Request submitted.'])
            ->get(route('artwork-request.view', ['id' => $rid]))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'DD9 Request submitted.'));
    }

    public function test_report_saved_message_shows_once(): void
    {
        $this->as()->post(route('reports.builder.store'), [
            'name' => 'DD9 flash report', 'category' => 'Collections', 'visibility' => 'private',
            'data_source' => 'gallery_artwork',
            'def' => ['gallery_artwork' => ['columns' => ['title'], 'position' => ['title' => 1]]],
        ])->assertRedirect();
        $id = (int) DB::table('ahg_report')->where('name', 'DD9 flash report')->value('id');
        $html = $this->as()->withSession(['success' => 'DD9 Report saved.'])
            ->get(route('reports.builder.view', $id))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'DD9 Report saved.'));
    }

    // ------------------------------------------------------------ 5. PDF time

    public function test_pdf_generated_time_is_in_display_timezone(): void
    {
        config(['heratio.display_timezone' => 'Africa/Johannesburg']);
        Carbon::setTestNow(Carbon::parse('2026-12-07 19:59:00', 'UTC'));
        try {
            $html = view('ahg-reports::report-builder.pdf', [
                'title' => 'DD9', 'labels' => ['title' => 'Title'], 'types' => [], 'rows' => [], 'total' => 0, 'truncated' => false,
            ])->render();
        } finally {
            Carbon::setTestNow();
        }
        $this->assertStringContainsString('2026-12-07 21:59', $html);
    }
}
