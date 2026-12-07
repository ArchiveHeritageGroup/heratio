<?php

/**
 * GalleryValuationLoanTest - gallery valuations, dashboard, reports and the
 * loan module fixes made for the 9 Dec 2026 gallery demo.
 *
 * Before: valuation save was a 500 (value/appraiser columns do not exist, no
 * artwork on the form); the dashboard counted gallery_artwork, which the
 * editor never writes; report stats read wrong columns and stayed at 0; the
 * exhibitions report read gallery_exhibition; "Record return" from on_loan
 * left the status on_loan; /loan/dashboard showed fixed zeros; loan
 * documents were linked as /uploads//mnt/... (404) and stored under the
 * served uploads folder.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\UploadFolders;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GalleryValuationLoanTest extends TestCase
{
    use DatabaseTransactions;

    private ?User $admin = null;

    private function admin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'gvl-'.$id, 'email' => uniqid('gvl-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $this->admin = User::findOrFail($id);
    }

    private function as()
    {
        return $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class);
    }

    /** A gallery artwork made through the real editor. Returns [id, slug]. */
    private function artwork(string $title): array
    {
        $this->as()->post('/gallery/store', ['title' => $title])->assertRedirect();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id, 'artwork was not created');

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug')];
    }

    private function valuation(int $objectId, float $amount, array $extra = []): void
    {
        $this->as()->post(route('gallery.valuations.store'), $extra + [
            'object_id' => $objectId, 'valuation_type' => 'insurance', 'value_amount' => $amount, 'currency' => 'ZAR',
            'valuation_date' => '2026-11-01', 'appraiser_name' => 'GVL Appraiser', 'notes' => 'GVL note', 'is_current' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function loan(array $row): int
    {
        return (int) DB::table('ahg_loan')->insertGetId($row + ['loan_number' => 'GVL-'.uniqid(), 'loan_type' => 'out', 'sector' => 'gallery',
            'partner_institution' => 'GVL Partner', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_valuation_create_edit_delete_round_trip_tied_to_an_artwork(): void
    {
        [$id, $slug] = $this->artwork('GVL Valued '.uniqid());

        // From the artwork page: ?object_id= preselects the artwork.
        $this->as()->get(route('gallery.valuations.create', ['object_id' => $id]))->assertOk()
            ->assertSee('name="object_id" id="object_id" value="'.$id.'"', false);

        $this->valuation($id, 125000.50, ['valid_until' => '2027-11-01', 'appraiser_organization' => 'GVL Org']);
        $first = DB::table('gallery_valuation')->where('object_id', $id)->first();
        $this->assertNotNull($first);
        $this->assertSame('125000.50', (string) $first->value_amount);
        $this->assertSame('ZAR', $first->currency);
        $this->assertSame('insurance', $first->valuation_type);
        $this->assertSame('2026-11-01', (string) $first->valuation_date);
        $this->assertSame('GVL Appraiser', $first->appraiser_name);
        $this->assertSame('GVL Org', $first->appraiser_organization);
        $this->assertSame('GVL note', $first->notes);
        $this->assertSame(1, (int) $first->is_current);

        // The list shows the real values and the artwork.
        $this->as()->get(route('gallery.valuations', ['object_id' => $id]))->assertOk()
            ->assertSee('ZAR 125,000.50')->assertSee('GVL Appraiser')->assertSee('/gallery/'.$slug, false);

        // A newer current valuation takes the current flag.
        $this->valuation($id, 200000);
        $this->assertSame(0, (int) DB::table('gallery_valuation')->where('id', $first->id)->value('is_current'));
        $this->assertSame(1, DB::table('gallery_valuation')->where('object_id', $id)->where('is_current', 1)->count());

        // Edit: the form is filled, the update is stored.
        $this->as()->get(route('gallery.valuations.edit', $first->id))->assertOk()->assertSee('125000.50')->assertSee('GVL Appraiser');
        $this->as()->post(route('gallery.valuations.update', $first->id), [
            'object_id' => $id, 'valuation_type' => 'market', 'value_amount' => 130000, 'currency' => 'USD',
            'valuation_date' => '2026-10-01', 'appraiser_name' => 'GVL Second',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $edited = DB::table('gallery_valuation')->where('id', $first->id)->first();
        $this->assertSame(['market', '130000.00', 'USD', '2026-10-01', 'GVL Second'],
            [$edited->valuation_type, (string) $edited->value_amount, $edited->currency, (string) $edited->valuation_date, $edited->appraiser_name]);

        // Delete the current one: the other becomes current.
        $currentId = (int) DB::table('gallery_valuation')->where('object_id', $id)->where('is_current', 1)->value('id');
        $this->as()->post(route('gallery.valuations.destroy', $currentId))->assertRedirect();
        $this->assertFalse(DB::table('gallery_valuation')->where('id', $currentId)->exists());
        $this->assertSame(1, (int) DB::table('gallery_valuation')->where('id', $first->id)->value('is_current'));
    }

    public function test_valuation_needs_a_gallery_artwork(): void
    {
        $this->as()->post(route('gallery.valuations.store'), ['valuation_type' => 'insurance', 'value_amount' => 10, 'currency' => 'ZAR', 'valuation_date' => '2026-11-01'])
            ->assertSessionHasErrors('object_id');
        $this->as()->post(route('gallery.valuations.store'), ['object_id' => 1, 'valuation_type' => 'insurance', 'value_amount' => 10, 'currency' => 'ZAR', 'valuation_date' => '2026-11-01'])
            ->assertSessionHasErrors('object_id');
    }

    public function test_artwork_picker_finds_gallery_artworks(): void
    {
        $title = 'GVL Picker '.uniqid();
        [$id] = $this->artwork($title);
        $this->as()->getJson(route('gallery.valuations.search-artworks', ['q' => $title]))->assertOk()
            ->assertJsonPath('results.0.id', $id);
    }

    public function test_dashboard_counts_real_gallery_records_loans_and_valuation_value(): void
    {
        // The page is post-processed by middleware, so read the numbers the
        // controller hands the view from the service and check the page shows them.
        $stats = app(\AhgGallery\Services\GalleryStatsService::class);
        $this->as()->get('/gallery/dashboard')->assertOk();
        $before = $stats->dashboard();
        $b = fn ($k) => $before[$k];

        [$a] = $this->artwork('GVL Dash A '.uniqid());
        [$c] = $this->artwork('GVL Dash B '.uniqid());
        $this->artwork('GVL Dash C '.uniqid());
        $this->valuation($a, 1000);
        $this->valuation($c, 2500.25, ['valuation_date' => '2015-01-15']);
        $this->loan(['status' => 'on_loan']);
        $this->loan(['status' => 'returned']);
        $this->loan(['status' => 'on_loan', 'sector' => 'museum']);
        DB::table('gallery_artist')->insert(['display_name' => 'GVL Artist', 'represented' => 1]);

        $page = $this->as()->get('/gallery/dashboard')->assertOk();
        $after = $stats->dashboard();
        $d = fn ($k) => $after[$k];
        $this->assertSame($b('totalItems') + 3, $d('totalItems'));
        $this->assertSame($b('totalArtists') + 1, $d('totalArtists'));
        $this->assertSame($b('activeLoans') + 1, $d('activeLoans'));
        $this->assertEqualsWithDelta(($b('valueByCurrency')['ZAR'] ?? 0) + 3500.25, $d('valueByCurrency')['ZAR'], 0.001);
        $this->assertSame($b('neverValued') + 1, $d('neverValued'));
        $this->assertSame($b('staleValuations') + 1, $d('staleValuations'));
        $this->assertNotNull($d('lastValuationDate'));
        $this->assertTrue(collect($d('recentItems'))->contains('id', $a), 'new artwork missing from recent items');
        $page->assertSee('data-total-value="ZAR">ZAR '.number_format($d('valueByCurrency')['ZAR'], 2), false)
            ->assertSee('data-never-valued>'.number_format($d('neverValued')), false)
            ->assertSee('<h2 class="mb-0">'.number_format($d('totalItems')).'</h2>', false);
    }

    public function test_gallery_reports_totals_and_exhibitions_report(): void
    {
        $stats = app(\AhgGallery\Services\GalleryStatsService::class);
        $before = $stats->reports();

        [$a] = $this->artwork('GVL Rep '.uniqid());
        $this->valuation($a, 4000, ['valid_until' => now()->addDays(30)->toDateString()]);
        $this->loan(['status' => 'on_loan', 'loan_type' => 'in']);
        $this->loan(['status' => 'draft']);
        DB::table('gallery_artist')->insert(['display_name' => 'GVL Rep Artist', 'represented' => 1, 'is_active' => 1]);
        $title = 'GVL Exhibition '.uniqid();
        DB::table('exhibition')->insert(['title' => $title, 'status' => 'open', 'venue_name' => 'GVL Hall', 'opening_date' => '2026-11-01', 'closing_date' => '2027-01-31']);

        $after = $stats->reports();
        $this->as()->get('/gallery-reports')->assertOk()
            ->assertSee('data-total-value="ZAR">ZAR '.number_format($after['valuations']['valueByCurrency']['ZAR'], 2), false);
        $this->assertSame($before['loans']['total'] + 2, $after['loans']['total']);
        $this->assertSame($before['loans']['active'] + 1, $after['loans']['active']);
        $this->assertSame($before['loans']['incoming'] + 1, $after['loans']['incoming']);
        $this->assertSame($before['loans']['pending'] + 1, $after['loans']['pending']);
        $this->assertSame($before['artists']['represented'] + 1, $after['artists']['represented']);
        $this->assertSame($before['exhibitions']['open'] + 1, $after['exhibitions']['open']);
        $this->assertSame($before['valuations']['current'] + 1, $after['valuations']['current']);
        $this->assertSame($before['valuations']['expiringSoon'] + 1, $after['valuations']['expiringSoon']);
        $this->assertEqualsWithDelta(($before['valuations']['valueByCurrency']['ZAR'] ?? 0) + 4000, $after['valuations']['valueByCurrency']['ZAR'], 0.001);

        $this->as()->get('/gallery-reports/exhibitions')->assertOk()->assertSee($title)->assertSee('GVL Hall');
        $this->as()->get('/gallery-reports/loans')->assertOk()->assertSee('GVL Partner');
        $this->as()->get('/gallery-reports/valuations')->assertOk()->assertSee('ZAR 4,000.00');
    }

    public function test_gallery_loan_addresses_lead_to_the_loan_module(): void
    {
        $this->as()->get('/gallery/loans')->assertRedirect(route('loan.index', ['sector' => 'gallery']));
        $this->as()->get('/gallery/loans/create?type=incoming')->assertRedirect(route('loan.create', ['sector' => 'gallery', 'type' => 'in']));
        $id = $this->loan([]);
        $this->as()->get('/gallery/loans/'.$id)->assertRedirect(route('loan.show', $id));
        $this->as()->post('/gallery/loans/store', ['title' => 'x'])->assertStatus(405);
    }

    public function test_record_return_from_on_loan_sets_returned(): void
    {
        $id = $this->loan(['status' => 'on_loan']);
        DB::table('ahg_loan_object')->insert(['loan_id' => $id, 'object_title' => 'GVL object', 'status' => 'on_display', 'created_at' => now(), 'updated_at' => now()]);

        $this->as()->post(route('loan.return', $id), ['return_date' => '2026-12-01', 'notes' => 'back'])
            ->assertRedirect(route('loan.show', $id))->assertSessionHas('success');

        $loan = DB::table('ahg_loan')->where('id', $id)->first();
        $this->assertSame('returned', $loan->status);
        $this->assertSame('2026-12-01', (string) $loan->return_date);
        $this->assertSame('returned', DB::table('ahg_loan_object')->where('loan_id', $id)->value('status'));
        $this->assertTrue(DB::table('ahg_loan_status_history')->where('loan_id', $id)->where('from_status', 'on_loan')->where('to_status', 'returned')->exists());

        // Not from a draft: refused with an error, status unchanged.
        $draft = $this->loan(['status' => 'draft']);
        $this->as()->post(route('loan.return', $draft), ['return_date' => '2026-12-01'])->assertSessionHas('error');
        $this->assertSame('draft', DB::table('ahg_loan')->where('id', $draft)->value('status'));
    }

    public function test_loan_dashboard_counts_are_real(): void
    {
        $count = function (string $k) {
            $html = $this->as()->get('/loan/dashboard?sector=gallery')->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/data-count="'.$k.'">(\\d+)</', $html);
            preg_match('/data-count="'.$k.'">(\\d+)</', $html, $m);

            return (int) $m[1];
        };
        $keys = ['active', 'overdue', 'returning', 'completed'];
        $b = array_combine($keys, array_map($count, $keys));
        $this->loan(['status' => 'on_loan', 'end_date' => now()->subDays(3)->toDateString()]);
        $this->loan(['status' => 'on_loan', 'end_date' => now()->addDays(10)->toDateString()]);
        $this->loan(['status' => 'closed']);
        $a = array_combine($keys, array_map($count, $keys));

        $this->assertSame($b['active'] + 2, $a['active']);
        $this->assertSame($b['overdue'] + 1, $a['overdue']);
        $this->assertSame($b['returning'] + 1, $a['returning']);
        $this->assertSame($b['completed'] + 1, $a['completed']);
    }

    public function test_loan_document_downloads_through_the_checked_route_and_not_from_uploads(): void
    {
        $dir = sys_get_temp_dir().'/gvl-loan-docs-'.uniqid();
        config(['heratio.loan_documents_path' => $dir]);
        $id = $this->loan(['status' => 'draft']);

        $this->as()->post(route('loan.upload-document', $id), [
            'document' => UploadedFile::fake()->createWithContent('agreement.pdf', '%PDF-1.4 gvl'),
            'document_type' => 'agreement',
        ])->assertRedirect();

        $doc = DB::table('ahg_loan_document')->where('loan_id', $id)->first();
        $this->assertNotNull($doc);
        $this->assertStringStartsNotWith('/', $doc->file_path, 'stored path should be relative to the private folder');
        $this->assertFileExists($dir.'/'.$doc->file_path);
        $this->assertStringStartsNotWith(rtrim((string) config('heratio.uploads_path'), '/'), realpath($dir.'/'.$doc->file_path));

        $this->as()->get(route('loan.show', $id))->assertOk()->assertSee(route('loan.document', [$id, $doc->id]), false)
            ->assertDontSee('/uploads/'.$doc->file_path, false);
        $res = $this->as()->get(route('loan.document', [$id, $doc->id]))->assertOk()->assertDownload('agreement.pdf');
        $this->assertSame('%PDF-1.4 gvl', $res->streamedContent());

        // Another loan's id with this document: not found.
        $other = $this->loan([]);
        $this->as()->get(route('loan.document', [$other, $doc->id]))->assertNotFound();

        // Old documents under the served uploads/loans folder are refused by URL, even to staff.
        $this->actingAs($this->admin());
        $this->assertTrue(UploadFolders::refuses('uploads/loans/MUS-LO-2026-0001/agreement_1.pdf'));

        @unlink($dir.'/'.$doc->file_path);
        @rmdir(dirname($dir.'/'.$doc->file_path));
        @rmdir($dir);
    }

    public function test_valuations_are_staff_only(): void
    {
        // A signed-in user in no staff group (not administrator, editor or contributor).
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'gvl-plain-'.$id, 'email' => uniqid('gvl-plain-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        Cache::forget("acl_groups_{$id}");
        $plain = User::findOrFail($id);
        $vid = (int) DB::table('gallery_valuation')->insertGetId(['object_id' => 1, 'value_amount' => 999, 'currency' => 'ZAR', 'valuation_date' => '2026-01-01']);

        $as = $this->actingAs($plain)->withoutMiddleware(VerifyCsrfToken::class);
        foreach (['/gallery/valuations', '/gallery/valuations/create', '/gallery/valuations/'.$vid, '/gallery/valuations/'.$vid.'/edit',
            '/gallery/valuations/search-artworks?q=ab', '/gallery-reports/valuations'] as $url) {
            $as->get($url)->assertForbidden();
        }
        $as->post('/gallery/valuations/store', ['object_id' => 1, 'value_amount' => 1])->assertForbidden();
        $as->post('/gallery/valuations/'.$vid.'/update', ['object_id' => 1, 'value_amount' => 1])->assertForbidden();
        $as->post('/gallery/valuations/'.$vid.'/delete')->assertForbidden();
        $this->assertTrue(DB::table('gallery_valuation')->where('id', $vid)->exists());

        // The dashboard and reports open, without any valuation figure.
        $as->get('/gallery/dashboard')->assertOk()->assertDontSee('data-total-value', false)
            ->assertDontSee('Total current valuation')->assertDontSee('/gallery/valuations', false);
        $as->get('/gallery-reports')->assertOk()->assertDontSee('data-total-value', false)
            ->assertDontSee('/gallery-reports/valuations', false);
    }

    public function test_venue_create_and_view_round_trip(): void
    {
        $type = array_key_first(\AhgCore\Support\DropdownOptions::resolve('gallery_venue_type', [])) ?? 'gallery';
        $level = array_key_first(\AhgCore\Support\DropdownOptions::resolve('gallery_venue_security_level', [])) ?? '';
        $name = 'GVL Venue '.uniqid();
        $this->as()->get(route('gallery.venues.create'))->assertOk()->assertSee('name="venue_type"', false)->assertSee('name="contact_email"', false);

        $res = $this->as()->post(route('gallery.venues.store'), [
            'name' => $name, 'venue_type' => $type, 'description' => 'GVL description', 'address' => "1 GVL Street\nGVL Town",
            'total_area_sqm' => '420.5', 'max_capacity' => '150', 'climate_controlled' => '1', 'security_level' => $level,
            'contact_name' => 'GVL Contact', 'contact_email' => 'gvl@example.test', 'contact_phone' => '+27 11 000 0000', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $v = DB::table('gallery_venue')->where('name', $name)->first();
        $this->assertNotNull($v, 'venue was not saved');
        $res->assertRedirect(route('gallery.venues.show', $v->id));
        $this->assertSame([$type, 'GVL description', "1 GVL Street\nGVL Town", '420.50', 150, 1, $level ?: null, 'GVL Contact', 'gvl@example.test', '+27 11 000 0000', 1],
            [$v->venue_type, $v->description, $v->address, (string) $v->total_area_sqm, (int) $v->max_capacity, (int) $v->climate_controlled,
                $v->security_level, $v->contact_name, $v->contact_email, $v->contact_phone, (int) $v->is_active]);

        $typeLabel = \AhgCore\Support\DropdownOptions::resolve('gallery_venue_type', [])[$type] ?? $type;
        $this->as()->get(route('gallery.venues.show', $v->id))->assertOk()
            ->assertSee($name)->assertSee($typeLabel)->assertSee('GVL description')->assertSee('420.50')->assertSee('150')
            ->assertSee('GVL Contact')->assertSee('gvl@example.test')->assertSee('+27 11 000 0000');
        $this->as()->get(route('gallery.venues'))->assertOk()->assertSee($name)->assertSee('GVL Contact');

        // A type outside the Dropdown Manager list is refused.
        $this->as()->post(route('gallery.venues.store'), ['name' => 'GVL bad', 'venue_type' => 'no-such-type'])->assertSessionHasErrors('venue_type');
    }
}
