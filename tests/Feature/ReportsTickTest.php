<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgReports\Services\ReportRunner;
use AhgReports\Services\ReportSourceRegistry;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\FillsRenderedForms;
use Tests\TestCase;

/**
 * QA tick list 11 (reports): every filter narrows its report, every export
 * holds what the screen shows, every row opens its record, and the audit
 * reports have the changes they are named after.
 */
class ReportsTickTest extends TestCase
{
    use DatabaseTransactions, FillsRenderedForms;

    private ?User $admin = null;

    private function admin(): User
    {
        if ($this->admin) {
            return $this->admin;
        }
        $id = $this->object('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'rtt-'.$id, 'email' => 'rtt-'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $this->admin = User::findOrFail($id);
    }

    private function page(string $path)
    {
        return $this->actingAs($this->admin())->get($path);
    }

    private function object(string $class, ?string $created = null, ?string $updated = null): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => $created ?? now(), 'updated_at' => $updated ?? $created ?? now()]);
    }

    /** A record of each kind the six reports list, created on one date and changed on another. */
    private function record(string $kind, string $name, string $created, string $updated): int
    {
        $class = ['accessions' => 'QubitAccession', 'descriptions' => 'QubitInformationObject', 'authorities' => 'QubitActor',
            'donors' => 'QubitDonor', 'repositories' => 'QubitRepository', 'storage' => 'QubitPhysicalObject'][$kind];
        $id = $this->object($class, $created, $updated);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'rtt-'.$id]);
        switch ($kind) {
            case 'accessions':
                DB::table('accession')->insert(['id' => $id, 'identifier' => 'RTT-'.$id, 'source_culture' => 'en', 'created_at' => $created, 'updated_at' => $updated]);
                DB::table('accession_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $name]);
                break;
            case 'descriptions':
                DB::table('information_object')->insert(['id' => $id, 'identifier' => 'RTT-'.$id, 'parent_id' => 1, 'source_culture' => 'en']);
                DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $name]);
                $st = $this->object('QubitStatus');
                DB::table('status')->insert(['id' => $st, 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);
                break;
            case 'storage':
                DB::table('physical_object')->insert(['id' => $id, 'source_culture' => 'en']);
                DB::table('physical_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name, 'location' => '<b>Aisle</b> 4']);
                break;
            default:
                DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en', 'parent_id' => 3]);
                DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
                if ($kind === 'donors') {
                    DB::table('donor')->insert(['id' => $id]);
                } elseif ($kind === 'repositories') {
                    DB::table('repository')->insert(['id' => $id, 'identifier' => 'RTT-'.$id, 'source_culture' => 'en']);
                }
        }

        return $id;
    }

    /** kind => address its rows link to */
    private const SIX = ['accessions' => '/accession/', 'descriptions' => '/', 'authorities' => '/actor/', 'donors' => '/donor/', 'repositories' => '/repository/', 'storage' => '/physicalobject/'];

    public function test_every_filter_of_the_six_reports_narrows_the_list(): void
    {
        foreach (self::SIX as $kind => $prefix) {
            $old = $this->record($kind, 'RTTOLD'.$kind, '2001-03-05 10:00:00', '2002-06-07 10:00:00');
            $this->record($kind, 'RTTNEW'.$kind, '2001-03-06 10:00:00', '2002-06-08 10:00:00');
            $url = "/admin/reports/{$kind}?";

            // Both ends of the window are whole days, on the chosen date column.
            $this->page($url.'dateStart=2001-03-05&dateEnd=2001-03-05')->assertOk()->assertSee('RTTOLD'.$kind)->assertDontSee('RTTNEW'.$kind)
                ->assertSee(url($prefix.'rtt-'.$old), false);
            if ($kind !== 'donors') {
                $this->page($url.'dateStart=2002-06-08&dateEnd=2002-06-08&dateOf=updated_at')->assertSee('RTTNEW'.$kind)->assertDontSee('RTTOLD'.$kind);
            }
            // An emptied start is "no limit", not the default window.
            $this->page($url.'dateStart=&dateEnd=2001-03-31&limit=100')->assertSee('RTTOLD'.$kind)->assertSee('RTTNEW'.$kind);
            // Opened without dates, the default window applies and is shown.
            $r = $this->page("/admin/reports/{$kind}")->assertOk()->assertDontSee('RTTOLD'.$kind);
            $this->assertMatchesRegularExpression('/name="dateStart"[^>]*value="20\d\d-\d\d-\d\d"/', $r->getContent(), $kind);
            // One per page: the second page has the other record and keeps the filters.
            $first = $this->page($url.'dateStart=2001-03-05&dateEnd=2001-03-06&limit=1')->getContent();
            $this->assertStringContainsString('RTTNEW'.$kind, $first);
            $this->assertMatchesRegularExpression('/page=2[^"]*dateStart=2001-03-05/', $first, $kind);
            // An emptied date stays empty on the next page.
            $cleared = $this->page($url.'dateStart=&dateEnd=2001-03-06&limit=1')->getContent();
            $this->assertMatchesRegularExpression('/href="[^"]*page=2[^"]*dateStart=&/', $cleared, $kind);
            $this->page($url.'dateStart=2001-03-05&dateEnd=2001-03-06&limit=1&page=2')->assertSee('RTTOLD'.$kind)->assertDontSee('RTTNEW'.$kind);
        }
    }

    public function test_export_of_the_six_reports_has_every_row_not_only_the_page(): void
    {
        foreach (array_keys(self::SIX) as $kind) {
            foreach (range(1, 3) as $i) {
                $this->record($kind, "RTTEXP{$i}{$kind}", "2001-04-0{$i} 10:00:00", "2001-04-0{$i} 10:00:00");
            }
            // The button is part of the filter form, so it sends the filters along.
            $html = $this->page("/admin/reports/{$kind}?dateStart=2001-04-01&dateEnd=2001-04-30&limit=1")->getContent();
            $this->assertMatchesRegularExpression('/<button type="submit" name="export" value="csv"/', $html, $kind);
            $form = $this->formFromHtml($html, "/admin/reports/{$kind}", 'QA', true);
            $csv = $this->actingAs($this->admin())->get($form['action'].'?'.http_build_query($form['fields'] + ['export' => 'csv']));
            $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));
            $body = $csv->streamedContent();
            foreach (range(1, 3) as $i) {
                $this->assertStringContainsString("RTTEXP{$i}{$kind}", $body);
            }
        }
    }

    public function test_description_level_and_status_and_authority_type_filters(): void
    {
        $io = $this->record('descriptions', 'RTTLEVEL', '2001-05-01 10:00:00', '2001-05-01 10:00:00');
        $level = (int) DB::table('term')->where('taxonomy_id', 34)->value('id');
        $other = (int) DB::table('term')->where('taxonomy_id', 34)->where('id', '!=', $level)->value('id');
        DB::table('information_object')->where('id', $io)->update(['level_of_description_id' => $level]);
        $u = '/admin/reports/descriptions?dateStart=2001-05-01&dateEnd=2001-05-01';
        $this->page("{$u}&level={$level}&publicationStatus=160")->assertSee('RTTLEVEL');
        $this->page("{$u}&level={$other}")->assertDontSee('RTTLEVEL');
        $this->page("{$u}&publicationStatus=159")->assertDontSee('RTTLEVEL');

        $actor = $this->record('authorities', 'RTTTYPE', '2001-05-01 10:00:00', '2001-05-01 10:00:00');
        [$a, $b] = DB::table('term')->where('taxonomy_id', 32)->limit(2)->pluck('id')->all();
        DB::table('actor')->where('id', $actor)->update(['entity_type_id' => $a]);
        $u = '/admin/reports/authorities?dateStart=2001-05-01&dateEnd=2001-05-01';
        $this->page("{$u}&entityType={$a}")->assertSee('RTTTYPE');
        $this->page("{$u}&entityType={$b}")->assertDontSee('RTTTYPE');
    }

    public function test_storage_location_is_shown_as_text(): void
    {
        $this->record('storage', 'RTTBOX', '2001-07-01 10:00:00', '2001-07-01 10:00:00');
        $this->page('/admin/reports/storage?dateStart=2001-07-01&dateEnd=2001-07-01')->assertSee('RTTBOX')->assertDontSee('<b>Aisle</b>', false);
    }

    public function test_malformed_filter_values_never_break_a_report(): void
    {
        $bad = http_build_query(['dateStart' => 'abc', 'dateEnd' => '2026-13-45', 'date_from' => 'x', 'limit' => '0', 'page' => '-4', 'dateOf' => ['a'],
            'className' => ['b'], 'sort' => 'zz', 'culture' => "en'x", 'actionUser' => ['c'], 'userAction' => ['d'], 'level' => ['e'], 'entityType' => 'q', 'dropd' => ['f'], 'objectType' => ['g']]);
        $seen = 0;
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (in_array('GET', $route->methods()) && str_starts_with($route->uri(), 'admin/reports/') && ! str_contains($route->uri(), '{') && ! str_contains($route->uri(), 'builder')) {
                $this->assertLessThan(500, $this->page('/'.$route->uri().'?'.$bad)->getStatusCode(), $route->uri());
                $this->assertLessThan(500, $this->page('/'.$route->uri().'?page=99999999999999999999&limit=100')->getStatusCode(), $route->uri());
                $seen++;
            }
        }
        $this->assertGreaterThan(30, $seen);
    }

    public function test_recent_updates_names_the_records_and_filters_by_type_and_date(): void
    {
        $io = $this->record('descriptions', 'RTTRECENTIO', '2001-08-01 10:00:00', '2001-08-09 10:00:00');
        $donor = $this->record('donors', 'RTTRECENTDONOR', '2001-08-02 10:00:00', '2001-08-09 10:00:00');
        $u = '/admin/reports/recent?dateStart=2001-08-09&dateEnd=2001-08-09';
        $this->page($u)->assertSee('RTTRECENTIO')->assertSee(url('/rtt-'.$io), false)->assertSee('RTT-'.$io)
            ->assertSee('RTTRECENTDONOR')->assertSee(url('/donor/rtt-'.$donor), false);
        $this->page($u.'&className=QubitDonor')->assertSee('RTTRECENTDONOR')->assertDontSee('RTTRECENTIO');
        $this->page('/admin/reports/recent?dateStart=2001-08-01&dateEnd=2001-08-01&dateOf=created_at')->assertSee('RTTRECENTIO')->assertDontSee('RTTRECENTDONOR');
    }

    public function test_activity_filters_by_user_action_and_date(): void
    {
        foreach ([['rttuser1', 'create', 'RTTACT1'], ['rttuser2', 'delete', 'RTTACT2']] as [$u, $a, $t]) {
            DB::table('ahg_audit_log')->insert(['uuid' => \Illuminate\Support\Str::uuid(), 'username' => $u, 'action' => $a, 'entity_type' => 'actor', 'entity_title' => $t, 'created_at' => '2001-09-01 10:00:00']);
        }
        $u = '/admin/reports/activity?dateStart=2001-09-01&dateEnd=2001-09-01';
        $this->page($u)->assertSee('RTTACT1')->assertSee('RTTACT2');
        $this->page($u.'&actionUser=rttuser1')->assertSee('RTTACT1')->assertDontSee('RTTACT2');
        $this->page($u.'&userAction=delete')->assertSee('RTTACT2')->assertDontSee('RTTACT1');
        $this->page($u.'&actionUser=rttuser1&userAction=delete')->assertDontSee('RTTACT1')->assertDontSee('RTTACT2');
        $this->page('/admin/reports/activity?dateStart=2001-09-02&dateEnd=2001-09-03')->assertDontSee('RTTACT1');
    }

    public function test_taxonomy_report_dates_and_sort_orders(): void
    {
        foreach (['RTTTAXA' => '2001-10-02', 'RTTTAXB' => '2001-10-01'] as $name => $day) {
            $id = $this->object('QubitTaxonomy', "{$day} 10:00:00");
            DB::table('taxonomy')->insert(['id' => $id, 'usage' => 'rtt', 'parent_id' => 30, 'source_culture' => 'en']);
            DB::table('taxonomy_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);
        }
        $u = '/admin/reports/taxonomy?dateStart=2001-10-01&dateEnd=2001-10-02&sort=';
        $this->page($u.'nameUp')->assertSeeInOrder(['RTTTAXA', 'RTTTAXB']);
        $this->page($u.'nameDown')->assertSeeInOrder(['RTTTAXB', 'RTTTAXA']);
        $this->page($u.'updatedUp')->assertSeeInOrder(['RTTTAXB', 'RTTTAXA']);
        $this->page($u.'updatedDown')->assertSeeInOrder(['RTTTAXA', 'RTTTAXB']);
        $this->page('/admin/reports/taxonomy?dateStart=2001-10-02&dateEnd=2001-10-02&dateOf=updated_at')->assertSee('RTTTAXA')->assertDontSee('RTTTAXB');
    }

    /** report => [kind that makes a row in it] */
    private const LISTINGS = ['report-accession' => 'accessions', 'report-authority-record' => 'authorities', 'report-donor' => 'donors',
        'report-information-object' => 'descriptions', 'report-physical-storage' => 'storage', 'report-repository' => 'repositories'];

    public function test_listing_reports_filter_by_date_and_culture(): void
    {
        $i18n = ['accessions' => ['accession_i18n', 'title'], 'descriptions' => ['information_object_i18n', 'title'], 'storage' => ['physical_object_i18n', 'name']];
        foreach (self::LISTINGS as $report => $kind) {
            $id = $this->record($kind, 'RTTLIST'.$kind, '2001-11-01 10:00:00', '2001-11-01 10:00:00');
            [$table, $col] = $i18n[$kind] ?? ['actor_i18n', 'authorized_form_of_name'];
            DB::table($table)->insert(['id' => $id, 'culture' => 'af', $col => 'RTTAFR'.$kind]);
            $u = "/admin/reports/{$report}?dateStart=2001-11-01&dateEnd=";
            $this->page($u.'2001-11-01&culture=en')->assertOk()->assertSee('RTTLIST'.$kind)->assertDontSee('RTTAFR'.$kind);
            $this->page($u.'2001-11-01&culture=af')->assertSee('RTTAFR'.$kind);
            $this->page("/admin/reports/{$report}?dateEnd=2001-10-31")->assertDontSee('RTTLIST'.$kind);
            $this->page("/admin/reports/{$report}?dateStart=2001-11-02&dateEnd=2001-11-30")->assertDontSee('RTTLIST'.$kind);
            $csv = $this->page($u.'2001-11-01&culture=en&export=csv')->streamedContent();
            $this->assertStringContainsString('RTTLIST'.$kind, $csv);
        }
        foreach (['report-access', 'report-spatial-analysis', 'report-taxonomy-audit', 'report-updates', 'report-user', 'report'] as $report) {
            $this->page("/admin/reports/{$report}?dateStart=2001-11-01&dateEnd=2001-11-02&date_from=2001-11-01&date_to=2001-11-02&culture=af")->assertOk();
        }
    }

    /** The six listings that are not one record type each: dates, culture and page size really change the rows. */
    public function test_other_listing_reports_filter_by_date_culture_and_page_size(): void
    {
        $day = '2001-11-05 10:00:00';
        $secret = $this->record('descriptions', 'RTTSIXACC', $day, $day);
        DB::table('object_protocol')->insert(['target_type' => 'information_object', 'target_id' => $secret, 'label_family' => 'tk', 'label_code' => 'tk_secret', 'access_condition' => 'sacred_secret', 'created_at' => now(), 'updated_at' => now()]);
        \AhgCore\Services\TermProtocolGate::forgetMemo();
        $place = $this->record('descriptions', 'RTTSIXGEO', $day, $day);
        foreach (['latitude' => '-33.9', 'longitude' => '18.4'] as $name => $value) {
            $p = $this->object('QubitProperty');
            DB::table('property')->insert(['id' => $p, 'object_id' => $place, 'name' => $name, 'source_culture' => 'en']);
            DB::table('property_i18n')->insert(['id' => $p, 'culture' => 'en', 'value' => $value]);
        }
        foreach ([$secret => 'RTTAFRACC', $place => 'RTTAFRGEO'] as $id => $title) {
            DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'af', 'title' => $title]);
        }
        $term = $this->object('QubitTerm', $day);
        DB::table('term')->insert(['id' => $term, 'taxonomy_id' => 35, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert([['id' => $term, 'culture' => 'en', 'name' => 'RTTSIXTERM'], ['id' => $term, 'culture' => 'af', 'name' => 'RTTAFRTERM']]);
        DB::table('ahg_audit_log')->insert(['uuid' => \Illuminate\Support\Str::uuid(), 'username' => 'rttsix', 'action' => 'update', 'entity_type' => 'actor', 'entity_title' => 'RTTSIXLOG', 'created_at' => $day]);

        $expect = ['report-access' => ['RTTSIXACC', 'RTTAFRACC'], 'report-spatial-analysis' => ['RTTSIXGEO', 'RTTAFRGEO'], 'report-taxonomy-audit' => ['RTTSIXTERM', 'RTTAFRTERM'],
            'report-updates' => ['RTTSIXLOG', null], 'report-user' => ['RTTSIXLOG', null]];
        foreach ($expect as $report => [$en, $af]) {
            $u = "/admin/reports/{$report}?";
            $this->page($u.'dateStart=2001-11-05&dateEnd=2001-11-05&culture=en')->assertOk()->assertSee($en);
            $this->page($u.'dateStart=2001-11-06&dateEnd=2001-11-07&culture=en')->assertOk()->assertDontSee($en);
            $this->page($u.'dateStart=2001-11-01&dateEnd=2001-11-04&culture=en')->assertOk()->assertDontSee($en);
            if ($af) {
                $this->page($u.'dateStart=2001-11-05&dateEnd=2001-11-05&culture=af')->assertSee($af)->assertDontSee($en);
            }
        }
        $count = fn (string $q) => count($this->rowsOf($this->page('/admin/reports/report?'.$q)->assertOk()->getContent()));
        $this->assertGreaterThanOrEqual(1, $count('date_from=2001-11-05&date_to=2001-11-05'));
        $this->assertStringNotContainsString('2001-11-05', $this->page('/admin/reports/report?date_from=2001-11-06&date_to=2001-11-07')->getContent());

        // Page size, on every listing and audit report that offers one.
        foreach (range(1, 30) as $i) {
            foreach (['actor', 'information_object', 'donor', 'acl_permission', 'physical_object', 'repository', 'term'] as $type) {
                DB::table('ahg_audit_log')->insert(['uuid' => \Illuminate\Support\Str::uuid(), 'username' => 'rttsize', 'action' => 'update', 'entity_type' => $type, 'entity_title' => 'RTTSIZE'.$i, 'created_at' => '2001-12-20 10:00:00']);
            }
        }
        foreach (['audit/actor', 'audit/description', 'audit/donor', 'audit/permissions', 'audit/physical-storage', 'audit/repository', 'audit/taxonomy', 'report-updates', 'report-user'] as $report) {
            $u = "/admin/reports/{$report}?dateStart=2001-12-20&dateEnd=2001-12-20&limit=";
            $this->assertCount(25, $this->rowsOf($this->page($u.'25')->getContent()), $report);
            $this->assertGreaterThanOrEqual(30, count($this->rowsOf($this->page($u.'50')->getContent())), $report);
        }
    }

    /** The data rows of the report table on a page. */
    private function rowsOf(string $html): array
    {
        $d = new \DOMDocument;
        @$d->loadHTML('<?xml encoding="utf-8">'.$html);

        return array_values(array_filter(iterator_to_array((new \DOMXPath($d))->query('//table/tbody/tr')), fn ($r) => $r->getElementsByTagName('td')->length > 1));
    }

    public function test_access_report_gives_the_reason_a_record_is_withheld(): void
    {
        $id = $this->record('descriptions', 'RTTWITHHELD', '2001-12-01 10:00:00', '2001-12-01 10:00:00');
        DB::table('object_protocol')->insert(['target_type' => 'information_object', 'target_id' => $id, 'label_family' => 'tk', 'label_code' => 'tk_secret', 'access_condition' => 'sacred_secret', 'created_at' => now(), 'updated_at' => now()]);
        \AhgCore\Services\TermProtocolGate::forgetMemo();
        $this->page('/admin/reports/report-access?dateStart=2001-12-01&dateEnd=2001-12-01')->assertSee('RTTWITHHELD')->assertSee('Community protocol');
    }

    public function test_every_audit_report_lists_its_own_changes(): void
    {
        $types = ['actor' => 'actor', 'description' => 'museum_object', 'donor' => 'donor', 'permissions' => 'acl_permission',
            'physical-storage' => 'physical_object', 'repository' => 'repository', 'taxonomy' => 'term'];
        foreach ($types as $report => $type) {
            DB::table('ahg_audit_log')->insert(['uuid' => \Illuminate\Support\Str::uuid(), 'username' => 'rtt'.$report, 'action' => 'update', 'entity_type' => $type,
                'entity_title' => 'RTTAUD'.$report, 'created_at' => '2002-01-05 23:30:00', 'metadata' => json_encode(['details' => ['path' => 'x', 'changed_fields' => ['scope_and_content'], 'before' => [], 'after' => []]])]);
        }
        foreach ($types as $report => $type) {
            $u = "/admin/reports/audit/{$report}?dateStart=2002-01-05&dateEnd=";
            $r = $this->page($u.'2002-01-05&limit=50')->assertOk()->assertSee('RTTAUD'.$report)->assertSee('rtt'.$report)->assertSee('scope and content')->assertSee('Updated');
            foreach (array_diff(array_keys($types), [$report]) as $other) {
                $r->assertDontSee('RTTAUD'.$other);
            }
            $this->page("/admin/reports/audit/{$report}?dateStart=2002-01-06&dateEnd=2002-01-07")->assertDontSee('RTTAUD'.$report);
            $this->page("/admin/reports/audit/{$report}?dateEnd=2002-01-04")->assertDontSee('RTTAUD'.$report);
        }
    }

    /** Changes through the museum editor and the permission screens were never written to the audit log. */
    public function test_museum_and_permission_changes_reach_the_audit_log(): void
    {
        Route::post('/museum/rtt-edit', function () {
            request()->attributes->add(['audit.diff' => ['changed_fields' => ['title'], 'before' => ['title' => 'RTT before'], 'after' => ['title' => 'RTT vase']],
                'audit.object_id' => 987654, 'audit.object_type' => 'museum_object']);

            return 'ok';
        })->middleware('web');
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->actingAs($this->admin())->post('/museum/rtt-edit')->assertOk();
        $row = DB::table('ahg_audit_log')->where('entity_id', 987654)->first();
        $this->assertSame(['museum_object', 'update', 'RTT vase'], [$row->entity_type, $row->action, $row->entity_title]);
        $this->page('/admin/reports/audit/description')->assertSee('RTT vase');

        $name = 'RTT group '.uniqid();
        $this->actingAs($this->admin())->post('/admin/acl/group/store', ['name' => $name, 'description' => 'x'])->assertRedirect();
        $row = DB::table('ahg_audit_log')->where('entity_type', 'acl_permission')->orderByDesc('id')->first();
        $this->assertNotNull($row);
        $this->assertSame(['permission_change', $name], [$row->action, $row->entity_title]);
        $this->page('/admin/reports/audit/permissions')->assertSee($name)->assertSee('Permissions changed');
        // Looking at a permission page is not a change.
        $before = DB::table('ahg_audit_log')->where('entity_type', 'acl_permission')->count();
        $this->page('/admin/acl/groups');
        $this->assertSame($before, DB::table('ahg_audit_log')->where('entity_type', 'acl_permission')->count());
    }

    public function test_select_page_opens_the_report_of_each_type(): void
    {
        $html = $this->page('/admin/reports/select')->assertOk()->getContent();
        foreach (\AhgReports\Services\ReportService::SELECT_ROUTES as $code => $route) {
            $this->assertStringContainsString('value="'.$code.'"', $html);
            $this->page('/admin/reports/select?objectType='.$code)->assertRedirect(route($route));
        }
    }

    public function test_storage_browse_by_strong_room_and_location_and_drafts(): void
    {
        $this->record('storage', 'RTTROOM1', '2001-01-01 10:00:00', '2001-01-01 10:00:00');
        $two = $this->record('storage', 'RTTROOM2', '2001-01-01 10:00:00', '2001-01-01 10:00:00');
        DB::table('physical_object_i18n')->where('id', $two)->update(['location' => 'RTTLOC2']);
        $u = '/admin/reports/browse?action=search';
        $rows = function ($q) use ($u) {
            preg_match_all('/RTTROOM\d/', explode('id="storage-search-results"', $this->page($u.$q)->assertOk()->getContent())[1], $m);

            return array_values(array_unique($m[0]));
        };
        $this->assertSame(['RTTROOM1'], $rows('&dropd=RTTROOM1'));
        $this->assertSame(['RTTROOM2'], $rows('&dropl=RTTLOC2'));
        $this->assertSame([], $rows('&dropd=RTTROOM1&dropl=RTTLOC2'));
        $csv = $this->page('/admin/reports/browse?export=strongrooms&dropd=RTTROOM2')->streamedContent();
        $this->assertStringContainsString('RTTROOM2', $csv);
        $this->assertStringNotContainsString('RTTROOM1', $csv);

        $draft = $this->record('descriptions', 'RTTDRAFT', now()->addDay(), now()->addDay());
        DB::table('status')->where('object_id', $draft)->update(['status_id' => 159]);
        $this->page('/admin/reports/browse-publish')->assertSee('RTTDRAFT')->assertSee('rtt-'.$draft, false);
    }

    /** Every option of the spatial form changes the result; the boxes keep what was sent. */
    public function test_spatial_export_uses_every_field(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $term = function (int $taxonomy, string $name): int {
            $id = $this->object('QubitTerm');
            DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomy, 'source_culture' => 'en']);
            DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);

            return $id;
        };
        $tag = function (int $io, int $term): void {
            DB::table('object_term_relation')->insert(['id' => $this->object('QubitObjectTermRelation'), 'object_id' => $io, 'term_id' => $term]);
        };
        $site = $this->record('descriptions', 'RTTSITE', '2001-01-01 10:00:00', '2001-01-01 10:00:00');
        $bare = $this->record('descriptions', 'RTTBARE', '2001-01-01 10:00:00', '2001-01-01 10:00:00');
        DB::table('information_object')->where('id', $bare)->update(['parent_id' => $site]);
        foreach (['rttlat' => '-25.5', 'rttlng' => '28.5'] as $name => $value) {
            $p = $this->object('QubitProperty');
            DB::table('property')->insert(['id' => $p, 'object_id' => $site, 'name' => $name, 'source_culture' => 'en']);
            DB::table('property_i18n')->insert(['id' => $p, 'culture' => 'en', 'value' => $value]);
        }
        $level = (int) DB::table('term')->where('taxonomy_id', 34)->value('id');
        DB::table('information_object')->where('id', $site)->update(['level_of_description_id' => $level]);
        $place = $term(42, 'RTTland');
        $paint = $term(35, 'RTT paint');
        $cut = $term(35, 'RTT cut');
        foreach ([$place, $paint, $cut] as $t) {
            $tag($site, $t);
        }
        $base = ['coordinate_source' => 'property', 'latitude_property' => 'rttlat', 'longitude_property' => 'rttlng', 'painted_terms' => '', 'engraved_terms' => ''];
        $run = function (array $fields) use ($base) {
            $r = $this->actingAs($this->admin())->post('/admin/reports/spatial-analysis?format=json', $fields + $base + ['export' => '1']);

            return collect($r->isRedirect() ? [] : $r->json('rows'))->keyBy('site_name');
        };
        $all = $run([]);
        $this->assertSame('-25.5', $all['RTTSITE']['latitude']);
        $this->assertSame('28.5', $all['RTTSITE']['longitude']);
        $this->assertTrue($all->has('RTTBARE'));
        $this->assertSame('FALSE', $all['RTTSITE']['is_painted']);
        $this->assertSame(['RTTSITE'], $run(['require_coordinates' => '1'])->keys()->all());
        $this->assertFalse($run(['top_level_only' => '1'])->has('RTTBARE'));
        $this->assertSame(['RTTSITE'], $run(['subject_filter_terms' => 'RTT paint'])->keys()->all());
        $byPlace = $run(['places' => [$place]]);
        $this->assertSame(['RTTSITE'], $byPlace->keys()->all());
        $this->assertSame('RTTland', $byPlace['RTTSITE']['place_country']);
        $byLevel = $run(['level_of_description' => $level]);
        $this->assertTrue($byLevel->has('RTTSITE') && ! $byLevel->has('RTTBARE'));
        $this->assertSame('TRUE', $run(['painted_terms' => 'RTT paint'])['RTTSITE']['is_painted']);
        $this->assertSame('TRUE', $run(['engraved_terms' => 'RTT cut'])['RTTSITE']['is_engraved']);
        foreach (array_keys(app(\AhgReports\Services\SpatialAnalysisExport::class)->sources()) as $source) {
            $this->actingAs($this->admin())->post('/admin/reports/spatial-analysis', ['coordinate_source' => $source, 'preview' => '1'] + $base)->assertOk();
        }

        $html = $this->actingAs($this->admin())->post('/admin/reports/spatial-analysis', ['preview' => '1', 'require_coordinates' => '1', 'subject_filter_terms' => 'RTT paint'] + $base)->assertOk()->assertSee('RTTSITE')->getContent();
        $this->assertStringContainsString('value="rttlat"', $html);
        $this->assertMatchesRegularExpression('/name="subject_filter_terms"[^>]*>RTT paint</', $html);
        $csv = $this->actingAs($this->admin())->post('/admin/reports/spatial-analysis', ['export' => '1', 'require_coordinates' => '1'] + $base)->streamedContent();
        $this->assertStringContainsString('RTTSITE', $csv);
    }

    /** Create and edit forms of the builder, for every source: each column, position, filter and sort is saved and shown again. */
    public function test_builder_saves_and_shows_every_field_for_every_source(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $ops = array_keys(ReportRunner::operators());
        foreach (array_keys(ReportSourceRegistry::options()) as $source) {
            $cols = array_keys(ReportSourceRegistry::get($source)['columns']);
            $this->page('/admin/reports/builder/create?source='.$source)->assertOk()->assertSee("def[{$source}][position][{$cols[0]}]", false);
            $make = function (array $order, int $shift) use ($source, $cols, $ops) {
                $filters = $sort = [];
                foreach (range(0, 2) as $i) {
                    $filters[] = ['column' => $cols[($i + $shift) % count($cols)], 'operator' => $ops[($i + $shift) % count($ops)], 'value' => '20'.$i.$shift];
                    $sort[] = ['column' => $cols[($i + $shift) % count($cols)], 'dir' => $i % 2 ? 'asc' : 'desc'];
                }

                return ['columns' => $cols, 'position' => array_combine($order, range(1, count($order))), 'filters' => $filters, 'sort' => $sort];
            };
            $check = function (int $id, array $order, array $def) use ($source) {
                $saved = json_decode(DB::table('ahg_report')->where('id', $id)->value('query_definition'), true);
                $this->assertEquals([$order, $def['filters'], $def['sort']], [$saved['columns'], $saved['filters'], $saved['sort']], $source);
                $f = $this->formFromHtml($this->page("/admin/reports/builder/{$id}/edit")->getContent(), '/admin/reports/builder/'.$id, 'QA', true)['fields'];
                foreach ($order as $i => $col) {
                    $this->assertSame((string) ($i + 1), $f["def[{$source}][position][{$col}]"]);
                }
                foreach ($def['filters'] as $i => $row) {
                    foreach ($row as $k => $v) {
                        $this->assertSame($v, $f["def[{$source}][filters][{$i}][{$k}]"], "{$source} filter {$i} {$k}");
                    }
                }
                foreach ($def['sort'] as $i => $row) {
                    foreach ($row as $k => $v) {
                        $this->assertSame($v, $f["def[{$source}][sort][{$i}][{$k}]"], "{$source} sort {$i} {$k}");
                    }
                }

                return $f;
            };
            $category = array_key_first(\AhgCore\Support\DropdownOptions::resolve('report_category', ['General' => 'General']));
            $order = array_reverse($cols);
            $def = $make($order, 0);
            $this->actingAs($this->admin())->post('/admin/reports/builder/store', ['name' => 'RTT '.$source, 'description' => 'D1', 'category' => $category,
                'visibility' => 'shared', 'data_source' => $source, 'def' => [$source => $def]])->assertRedirect()->assertSessionHasNoErrors();
            $id = (int) DB::table('ahg_report')->where('name', 'RTT '.$source)->value('id');
            $f = $check($id, $order, $def);
            $this->assertSame(['RTT '.$source, 'D1', (string) $category, 'shared', $source], [$f['name'], $f['description'], $f['category'], $f['visibility'], $f['data_source']]);

            $def = $make($cols, 3);
            $this->actingAs($this->admin())->put("/admin/reports/builder/{$id}", ['name' => 'RTT2 '.$source, 'description' => 'D2', 'category' => $category,
                'visibility' => 'public', 'data_source' => $source, 'def' => [$source => $def]])->assertRedirect()->assertSessionHasNoErrors();
            $f = $check($id, $cols, $def);
            $this->assertSame(['RTT2 '.$source, 'D2', 'public'], [$f['name'], $f['description'], $f['visibility']]);
            $this->page("/admin/reports/builder/{$id}/view")->assertOk()->assertSee('RTT2 '.$source)->assertSee('D2');

            // Saving the edit form as it opens changes nothing; clearing the optional fields clears only those.
            $before = DB::table('ahg_report')->where('id', $id)->value('query_definition');
            $html = $this->page("/admin/reports/builder/{$id}/edit")->getContent();
            preg_match_all('/<input[^>]*name="def\['.$source.'\]\[columns\]\[\]"[^>]*>/', $html, $boxes);
            foreach ($boxes[0] as $box) {
                if (preg_match('/\schecked\b/', $box) && preg_match('/value="([^"]+)"/', $box, $m)) {
                    $f["def[{$source}][columns][]"][] = $m[1];
                }
            }
            $this->assertEqualsCanonicalizing($cols, $f["def[{$source}][columns][]"]);
            $this->actingAs($this->admin())->put("/admin/reports/builder/{$id}", $this->nested($f))->assertSessionHasNoErrors();
            $this->assertEquals(json_decode($before, true), json_decode(DB::table('ahg_report')->where('id', $id)->value('query_definition'), true), $source.' resaved');
            $sent = $this->nested($f);
            $sent['description'] = '';
            $sent['def'][$source]['filters'] = $sent['def'][$source]['sort'] = [['column' => '', 'operator' => '', 'value' => '', 'dir' => 'asc']];
            $this->actingAs($this->admin())->put("/admin/reports/builder/{$id}", $sent)->assertSessionHasNoErrors();
            $row = DB::table('ahg_report')->where('id', $id)->first();
            $now = json_decode($row->query_definition, true);
            $again = $this->formFromHtml($this->page("/admin/reports/builder/{$id}/edit")->getContent(), '/admin/reports/builder/'.$id, 'QA', true)['fields'];
            $this->assertSame(['', [], [], 'RTT2 '.$source, 'public', $f['category']], [(string) $row->description, $now['filters'], $now['sort'], $row->name, $again['visibility'], $again['category']]);
            $this->assertEquals($cols, $now['columns']);
        }
    }

    /** Form fields by their HTML names, as the nested array a browser sends. */
    private function nested(array $fields): array
    {
        $q = [];
        foreach ($fields as $k => $v) {
            foreach ((array) $v as $one) {
                $q[] = urlencode($k).'='.urlencode((string) $one);
            }
        }
        parse_str(implode('&', $q), $out);

        return $out;
    }

    public function test_listing_page_links_keep_an_emptied_date(): void
    {
        foreach (range(1, 11) as $i) {
            $this->record('donors', 'RTTPAGE'.$i, '2001-01-01 10:00:00', '2001-01-01 10:00:00');
        }
        $this->page('/admin/reports/report-donor?dateStart=&dateEnd=2001-01-01&limit=10')->assertSee('dateStart=&amp;dateEnd=2001-01-01&amp;limit=10&amp;page=2', false);
    }

    public function test_builder_messages_show_once_and_copy_and_delete_work(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->actingAs($this->admin());
        $once = fn ($r, string $text) => $this->assertSame(1, substr_count($r->assertOk()->getContent(), $text), $text);
        $once($this->followingRedirects()->post('/admin/reports/builder/store', ['name' => 'RTT msg', 'data_source' => 'accession', 'def' => ['accession' => ['columns' => ['title']]]]), 'Report saved.');
        $id = (int) DB::table('ahg_report')->where('name', 'RTT msg')->value('id');
        $once($this->followingRedirects()->put("/admin/reports/builder/{$id}", ['name' => 'RTT msg', 'data_source' => 'accession', 'def' => ['accession' => ['columns' => ['title']]]]), 'Report updated.');
        $once($this->followingRedirects()->post("/admin/reports/builder/{$id}/clone"), 'Report copied.');
        $this->assertSame(1, DB::table('ahg_report')->where('name', 'RTT msg (Copy)')->count());
        $this->assertStringContainsString('return confirm(', $this->get("/admin/reports/builder/{$id}/view")->getContent());
        $once($this->followingRedirects()->post("/admin/reports/builder/{$id}/delete"), 'Report deleted.');
        $this->assertSame(0, DB::table('ahg_report')->where('id', $id)->count());
        $this->withExceptionHandling()->get("/admin/reports/builder/{$id}/clone")->assertNotFound(); // copying is a POST only
        // Without a name or a column nothing is saved and the form says why.
        $n = DB::table('ahg_report')->count();
        $this->from('/admin/reports/builder/create')->followingRedirects()->post('/admin/reports/builder/store', ['data_source' => 'accession', 'def' => ['accession' => []]])->assertSee('alert-danger', false);
        $this->assertSame($n, DB::table('ahg_report')->count());
    }

    public function test_spatial_listing_shows_records_with_coordinates(): void
    {
        $io = $this->record('descriptions', 'RTTCOORD', '2001-01-01 10:00:00', '2001-01-01 10:00:00');
        foreach (['latitude' => '-33.9', 'longitude' => '18.4'] as $name => $value) {
            $p = $this->object('QubitProperty');
            DB::table('property')->insert(['id' => $p, 'object_id' => $io, 'name' => $name, 'source_culture' => 'en']);
            DB::table('property_i18n')->insert(['id' => $p, 'culture' => 'en', 'value' => $value]);
        }
        $this->page('/admin/reports/report-spatial-analysis')->assertSee('RTTCOORD')->assertSee('-33.9')->assertSee('18.4')->assertSee('export=csv', false);
    }

    /** Every condition can be used on every column without breaking the report. */
    public function test_every_condition_runs_on_every_column(): void
    {
        $runner = app(ReportRunner::class);
        $n = 0;
        foreach (array_keys(ReportSourceRegistry::options()) as $source) {
            foreach (array_keys(ReportSourceRegistry::get($source)['columns']) as $col) {
                foreach (array_keys(ReportRunner::operators()) as $op) {
                    foreach (['2026-01-01', 'abc%'] as $value) {
                        $def = $runner->normalise($source, ['columns' => [$col], 'filters' => [['column' => $col, 'operator' => $op, 'value' => $value]], 'sort' => [['column' => $col, 'dir' => 'desc']]]);
                        $this->assertIsInt($runner->count($source, $def), "{$source} {$col} {$op} {$value}");
                        $n++;
                    }
                }
            }
        }
        $this->assertGreaterThan(1000, $n);

        // "is <day>" on a date with a time finds that whole day.
        $id = $this->record('accessions', 'RTTDAY', '2001-02-03 14:00:00', '2001-02-03 14:00:00');
        $names = fn (string $op, string $day) => collect($runner->page('accession', $runner->normalise('accession', ['columns' => ['title', 'created'],
            'filters' => [['column' => 'created', 'operator' => $op, 'value' => $day], ['column' => 'title', 'operator' => 'eq', 'value' => 'RTTDAY']]]), 1, 10))->count();
        $this->assertSame([1, 1, 0, 0], [$names('eq', '2001-02-03'), $names('lte', '2001-02-03'), $names('gt', '2001-02-03'), $names('empty', '')], (string) $id);
    }

    public function test_every_filter_box_of_the_reports_has_a_label(): void
    {
        foreach (Route::getRoutes()->getRoutes() as $route) {
            if (! in_array('GET', $route->methods()) || ! str_starts_with($route->uri(), 'admin/reports/') || str_contains($route->uri(), '{')) {
                continue;
            }
            $r = $this->page('/'.$route->uri());
            if ($r->getStatusCode() !== 200) {
                continue;
            }
            preg_match_all('/<(?:input|select|textarea)\b[^>]*\bname="(dateStart|dateEnd|date_from|date_to|dateOf|limit|culture|level|publicationStatus|entityType|className|sort|actionUser|userAction|objectType)"[^>]*>/', $r->getContent(), $m, PREG_SET_ORDER);
            foreach ($m as [$tag, $name]) {
                if (str_contains($tag, 'type="hidden"')) {
                    continue;
                }
                $this->assertMatchesRegularExpression('/\bid="([^"]+)"/', $tag, $route->uri().' '.$name);
                preg_match('/\bid="([^"]+)"/', $tag, $id);
                $this->assertStringContainsString('for="'.$id[1].'"', $r->getContent(), $route->uri().' '.$name);
            }
        }
    }
}
