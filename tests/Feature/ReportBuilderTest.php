<?php

/**
 * ReportBuilderTest - the Report Builder and the report exports.
 *
 * Before: every builder page except the list was the same placeholder; a
 * created report saved no query (query_definition NULL); /export/csv, /xlsx
 * and /pdf all returned JSON; the data API always 500ed and the columns API
 * ignored its source (P1-P3). The six listing CSV exports wrote fixed
 * headings over wider rows, so values sat under the wrong headings, and only
 * the current page was exported (P4). Twelve report pages had a CSV button
 * that returned the HTML page (P5).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgReports\Services\ReportSourceRegistry;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportBuilderTest extends TestCase
{
    use DatabaseTransactions;

    private array $users = [];

    private function user(int $group = 100): User
    {
        if (isset($this->users[$group])) {
            return $this->users[$group];
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'rbt-'.$id, 'email' => uniqid('rbt-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return $this->users[$group] = User::findOrFail($id);
    }

    private function as(int $group = 100)
    {
        return $this->actingAs($this->user($group))->withoutMiddleware(VerifyCsrfToken::class);
    }

    /** A gallery artwork made through the real editor, with an optional current valuation. */
    private function artwork(string $title, ?float $value = null): int
    {
        // Other suites share heratio_test; a nested-set deadlock with them is retried, not counted.
        for ($try = 0; $try < 3; $try++) {
            $res = $this->as()->post('/gallery/store', ['title' => $title, 'identifier' => 'RBT-'.substr(md5($title), 0, 6)]);
            if ($res->getStatusCode() !== 500) {
                break;
            }
            usleep(300000);
        }
        $res->assertRedirect();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id, 'artwork was not created');
        if ($value !== null) {
            $this->as()->post(route('gallery.valuations.store'), [
                'object_id' => $id, 'valuation_type' => 'insurance', 'value_amount' => $value, 'currency' => 'ZAR',
                'valuation_date' => '2026-11-01', 'appraiser_name' => 'RBT Valuer', 'is_current' => 1,
            ])->assertRedirect()->assertSessionHasNoErrors();
        }

        return $id;
    }

    /** Save a gallery-artwork report through the builder form. */
    private function saveReport(string $prefix, array $extra = []): int
    {
        $this->as()->post(route('reports.builder.store'), $extra + [
            'name' => 'RBT Artworks '.$prefix,
            'description' => 'Artworks with value',
            'category' => 'Collections',
            'visibility' => 'private',
            'data_source' => 'gallery_artwork',
            'def' => ['gallery_artwork' => [
                'columns' => ['title', 'identifier', 'value', 'currency'],
                'position' => ['identifier' => 1, 'title' => 2, 'value' => 3, 'currency' => 4],
                'filters' => [['column' => 'title', 'operator' => 'starts', 'value' => $prefix], ['column' => '', 'operator' => 'contains', 'value' => '']],
                'sort' => [['column' => 'title', 'dir' => 'asc']],
            ]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        return (int) DB::table('ahg_report')->where('name', 'RBT Artworks '.$prefix)->value('id');
    }

    private function csv(string $content): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $rows = array_map('str_getcsv', array_filter(preg_split('/\r?\n/', trim($content)), fn ($l) => $l !== ''));

        return $rows;
    }

    public function test_a_report_definition_is_saved_and_reloaded(): void
    {
        $prefix = 'RBT'.uniqid();
        $id = $this->saveReport($prefix);
        $this->assertGreaterThan(0, $id);
        $row = DB::table('ahg_report')->find($id);
        $this->assertSame('gallery_artwork', $row->data_source);
        $this->assertSame('Collections', $row->category);
        // assertEquals: a MySQL JSON column does not keep key order.
        $this->assertEquals([
            'columns' => ['identifier', 'title', 'value', 'currency'],
            'filters' => [['column' => 'title', 'operator' => 'starts', 'value' => $prefix]],
            'sort' => [['column' => 'title', 'dir' => 'asc']],
        ], json_decode($row->query_definition, true));

        // The edit form shows the saved choices.
        $html = $this->as()->get(route('reports.builder.edit', $id))->assertOk()->getContent();
        $this->assertStringContainsString('value="'.$prefix.'"', $html);
        $this->assertMatchesRegularExpression('/name="def\[gallery_artwork\]\[columns\]\[\]" value="value"\s+checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/name="def\[gallery_artwork\]\[columns\]\[\]" value="artist"\s+checked/', $html);

        // Update: change columns and the sort; the definition follows.
        $this->as()->put(route('reports.builder.update', $id), [
            'name' => 'RBT Artworks '.$prefix, 'data_source' => 'gallery_artwork', 'visibility' => 'shared',
            'def' => ['gallery_artwork' => ['columns' => ['title', 'artist'], 'sort' => [['column' => 'title', 'dir' => 'desc']]]],
        ])->assertRedirect(route('reports.builder.view', $id));
        $row = DB::table('ahg_report')->find($id);
        $this->assertSame(['title', 'artist'], json_decode($row->query_definition, true)['columns']);
        $this->assertSame(1, (int) $row->is_shared);

        // No columns is refused.
        $this->as()->post(route('reports.builder.store'), ['name' => 'RBT none', 'data_source' => 'loan', 'def' => ['loan' => ['columns' => []]]])
            ->assertSessionHasErrors('def.loan.columns');
    }

    public function test_a_report_runs_and_shows_its_rows(): void
    {
        $prefix = 'RBT'.uniqid();
        $this->artwork($prefix.' Alpha', 125000.5);
        $this->artwork($prefix.' Beta');
        $this->artwork('Other '.$prefix);
        $id = $this->saveReport($prefix);

        $html = $this->as()->get(route('reports.builder.view', $id))->assertOk()->getContent();
        $this->assertStringContainsString($prefix.' Alpha', $html);
        $this->assertStringContainsString($prefix.' Beta', $html);
        $this->assertStringNotContainsString('Other '.$prefix, $html);
        $this->assertStringContainsString('125,000.50', $html);
        $this->assertStringContainsString('Current value', $html);
        // Alpha before Beta (sort title ascending).
        $this->assertLessThan(strpos($html, $prefix.' Beta'), strpos($html, $prefix.' Alpha'));

        // The data API answers with the same rows.
        $this->as()->postJson(route('reports.api.data'), ['id' => $id])->assertOk()
            ->assertJsonPath('total', 2)->assertJsonPath('rows.0.title', $prefix.' Alpha')
            ->assertJsonPath('columns.value', 'Current value');
        $this->as()->getJson(route('reports.api.columns', 'loan'))->assertOk()->assertJsonPath('columns.loan_number.label', 'Loan number');
        $this->as()->getJson(route('reports.api.columns', 'user'))->assertNotFound();
    }

    public function test_csv_export_has_every_row_under_the_right_heading(): void
    {
        $prefix = 'RBT'.uniqid();
        $this->artwork($prefix.' Alpha', 125000.5);
        $this->artwork($prefix.' Beta');
        $id = $this->saveReport($prefix);

        $res = $this->as()->get(route('reports.builder.export', [$id, 'csv']))->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $rows = $this->csv($res->streamedContent());
        $this->assertSame(['Identifier', 'Title', 'Current value', 'Currency'], $rows[0]);
        $this->assertCount(3, $rows);
        $this->assertSame([$prefix.' Alpha', '125000.5', 'ZAR'], array_slice($rows[1], 1));
        $this->assertSame([$prefix.' Beta', '', ''], array_slice($rows[2], 1));
        $this->assertStringStartsWith('RBT-', $rows[1][0]);
        foreach ($rows as $r) {
            $this->assertCount(4, $r);
        }
    }

    public function test_xlsx_export_opens_with_the_headings_and_values(): void
    {
        $prefix = 'RBT'.uniqid();
        $this->artwork($prefix.' Alpha', 125000.5);
        $this->artwork($prefix.' Beta');
        $id = $this->saveReport($prefix);

        $res = $this->as()->get(route('reports.builder.export', [$id, 'xlsx']))->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('Content-Type'));
        $file = tempnam(sys_get_temp_dir(), 'rbt').'.xlsx';
        file_put_contents($file, $res->streamedContent());
        $sheet = IOFactory::load($file)->getActiveSheet();
        @unlink($file);

        $this->assertSame(['Identifier', 'Title', 'Current value', 'Currency'], [
            $sheet->getCell('A1')->getValue(), $sheet->getCell('B1')->getValue(), $sheet->getCell('C1')->getValue(), $sheet->getCell('D1')->getValue(),
        ]);
        $this->assertSame($prefix.' Alpha', $sheet->getCell('B2')->getValue());
        $this->assertEqualsWithDelta(125000.5, $sheet->getCell('C2')->getValue(), 0.001);
        $this->assertIsNumeric($sheet->getCell('C2')->getValue());
        $this->assertSame('ZAR', $sheet->getCell('D2')->getValue());
        $this->assertSame($prefix.' Beta', $sheet->getCell('B3')->getValue());
        $this->assertSame(3, $sheet->getHighestDataRow());
    }

    public function test_pdf_export_is_a_pdf(): void
    {
        $prefix = 'RBT'.uniqid();
        $this->artwork($prefix.' Alpha', 99);
        $id = $this->saveReport($prefix);

        $res = $this->as()->get(route('reports.builder.export', [$id, 'pdf']))->assertOk();
        $this->assertSame('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertStringContainsString('.pdf', $res->headers->get('Content-Disposition'));

        // The definition download is JSON, by its route segment.
        $this->as()->get(route('reports.builder.export', [$id, 'json']))->assertOk()->assertJsonPath('data_source', 'gallery_artwork');
        $this->as()->get(route('reports.builder.export', [$id, 'exe']))->assertNotFound();
    }

    public function test_restricted_records_are_left_out(): void
    {
        $prefix = 'RBT'.uniqid();
        $open = $this->artwork($prefix.' Open', 10);
        $embargoed = $this->artwork($prefix.' Embargoed', 20);
        DB::table('embargo')->insert(['object_id' => $embargoed, 'embargo_type' => 'full', 'start_date' => now()->subDay()->toDateString(),
            'status' => 'active', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        // The gate memoises per request; a test reuses one application.
        $this->app->forgetInstance(\AhgCore\Services\DisclosureGate::class);
        $id = $this->saveReport($prefix);

        $this->as()->get(route('reports.builder.view', $id))->assertOk()->assertSee($prefix.' Open')->assertDontSee($prefix.' Embargoed');
        $rows = $this->csv($this->as()->get(route('reports.builder.export', [$id, 'csv']))->streamedContent());
        $this->assertSame([$prefix.' Open'], array_column(array_slice($rows, 1), 1));

        // A valuation of the embargoed record is left out of a valuations report too.
        $this->as()->post(route('reports.builder.store'), [
            'name' => 'RBT Valuations '.$prefix, 'data_source' => 'valuation',
            'def' => ['valuation' => ['columns' => ['title', 'value'], 'filters' => [['column' => 'title', 'operator' => 'starts', 'value' => $prefix]]]],
        ])->assertRedirect();
        $vid = (int) DB::table('ahg_report')->where('name', 'RBT Valuations '.$prefix)->value('id');
        $rows = $this->csv($this->as()->get(route('reports.builder.export', [$vid, 'csv']))->streamedContent());
        $this->assertSame([$prefix.' Open'], array_column(array_slice($rows, 1), 0));
        $this->assertNotNull($open);
    }

    public function test_private_reports_belong_to_their_author_and_delete_works(): void
    {
        $prefix = 'RBT'.uniqid();
        $id = $this->saveReport($prefix); // created by the administrator, private

        // An editor (staff, may open the builder) cannot see someone else's private report.
        $this->as(101)->get(route('reports.builder.view', $id))->assertForbidden();
        $this->as(101)->get(route('reports.builder.index'))->assertOk()->assertDontSee('RBT Artworks '.$prefix);
        DB::table('ahg_report')->where('id', $id)->update(['is_shared' => 1]);
        $this->as(101)->get(route('reports.builder.view', $id))->assertOk();
        $this->as(101)->get(route('reports.builder.edit', $id))->assertForbidden();
        $this->as(101)->post(route('reports.builder.delete', $id))->assertForbidden();

        $this->as()->post(route('reports.builder.delete', $id))->assertRedirect(route('reports.builder.index'));
        $this->assertFalse(DB::table('ahg_report')->where('id', $id)->exists());
    }

    public function test_every_source_runs_with_every_column(): void
    {
        foreach (array_keys(ReportSourceRegistry::options()) as $source) {
            $columns = array_keys(ReportSourceRegistry::get($source)['columns']);
            $filters = [['column' => $columns[0], 'operator' => 'not_empty', 'value' => '']];
            $this->as()->post(route('reports.builder.store'), [
                'name' => 'RBT all '.$source, 'data_source' => $source,
                'def' => [$source => ['columns' => $columns, 'filters' => $filters, 'sort' => [['column' => $columns[1], 'dir' => 'desc']]]],
            ])->assertRedirect()->assertSessionHasNoErrors();
            $id = (int) DB::table('ahg_report')->where('name', 'RBT all '.$source)->value('id');
            $this->as()->get(route('reports.builder.view', $id))->assertOk()->assertDontSee('could not be run');
            $rows = $this->csv($this->as()->get(route('reports.builder.export', [$id, 'csv']))->streamedContent());
            $this->assertCount(count($columns), $rows[0], $source);
        }
    }

    public function test_listing_report_csv_has_aligned_headings_and_all_rows(): void
    {
        // More rows than one page (20), all created today.
        for ($i = 0; $i < 23; $i++) {
            $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en', 'description_identifier' => 'RBT-A'.$i]);
            DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'RBT Actor '.$i, 'dates_of_existence' => '19'.$i]);
        }
        $expected = app(\AhgReports\Services\ReportService::class)->reportAuthorities([])['total'];
        $res = $this->as()->get(route('reports.authorities', ['export' => 'csv']))->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $rows = $this->csv($res->streamedContent());
        $this->assertSame(['Name', 'Type', 'Dates', 'Identifier', 'Created', 'Updated'], $rows[0]);
        $this->assertCount($expected + 1, $rows);
        $this->assertGreaterThan(21, $expected);
        foreach ($rows as $r) {
            $this->assertCount(6, $r);
        }
        $mine = array_values(array_filter($rows, fn ($r) => $r[0] === 'RBT Actor 7'));
        $this->assertSame(['RBT Actor 7', '', '197', 'RBT-A7'], array_slice($mine[0], 0, 4));

        foreach (['accessions', 'descriptions', 'donors', 'repositories', 'storage'] as $report) {
            $res = $this->as()->get(route('reports.'.$report, ['export' => 'csv']))->assertOk();
            $rows = $this->csv($res->streamedContent());
            foreach ($rows as $r) {
                $this->assertCount(count($rows[0]), $r, $report);
            }
        }
    }

    public function test_listing_report_pages_download_real_csv_files(): void
    {
        foreach (['report', 'report-access', 'report-accession', 'report-authority-record', 'report-donor', 'report-information-object',
            'report-physical-storage', 'report-repository', 'report-spatial-analysis', 'report-taxonomy-audit', 'report-updates', 'report-user'] as $page) {
            $this->as()->get(route('reports.'.$page))->assertOk();
            $res = $this->as()->get(route('reports.'.$page, ['export' => 'csv']))->assertOk();
            $this->assertStringContainsString('text/csv', (string) $res->headers->get('Content-Type'), $page);
            $rows = $this->csv($res->streamedContent());
            $this->assertNotEmpty($rows, $page);
            foreach ($rows as $r) {
                $this->assertCount(count($rows[0]), $r, $page);
            }
        }

        // The information-object page lists a real record now, without its internal id.
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'RBT-IO-1', 'parent_id' => 1, 'source_culture' => 'en', 'lft' => 0, 'rgt' => 0]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'RBT listed record']);
        $rows = $this->csv($this->as()->get(route('reports.report-information-object', ['export' => 'csv']))->streamedContent());
        $this->assertSame(['Identifier', 'Title', 'Level of description', 'Publication status', 'Created', 'Updated'], $rows[0]);
        $mine = array_values(array_filter($rows, fn ($r) => $r[0] === 'RBT-IO-1'));
        $this->assertSame('RBT listed record', $mine[0][1]);
        $this->assertNotContains((string) $id, $mine[0]);
    }
}
