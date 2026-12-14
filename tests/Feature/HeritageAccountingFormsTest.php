<?php

namespace Tests\Feature;

use Database\Factories\InformationObjectFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

/**
 * QA tick list 14: every field on the heritage accounting, valuer, compliance
 * rule and accounting standard forms, posted exactly as the screen renders it
 * and read back (C saved, R shown, U reloads and saves, U2 untouched by another
 * edit, D cleared to empty).
 */
class HeritageAccountingFormsTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use MintsApiAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(\AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id));
    }

    private function send(array $form, array $override = [])
    {
        $data = array_merge($form['fields'], $override);
        $path = parse_url($form['action'], PHP_URL_PATH);

        return $form['method'] === 'PUT' ? $this->put($path, $data) : $this->post($path, $data);
    }

    /** Posted value equals stored value (numbers by value, dates by day). */
    private function assertStored(array $posted, object $row, array $skip = []): array
    {
        $checked = [];
        foreach ($posted as $name => $value) {
            if (in_array($name, $skip, true) || ! property_exists($row, $name) || $value === '' || $value === null) {
                continue;
            }
            $stored = $row->$name;
            $list = is_string($stored) && str_starts_with($stored, '[') ? json_decode($stored, true) : null;
            if (is_array($list)) {
                $stored = implode(', ', $list);
            }
            if (is_numeric($value) && is_numeric($stored)) {
                $this->assertEqualsWithDelta((float) $value, (float) $stored, 0.001, $name);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $value)) {
                $this->assertSame(substr((string) $value, 0, 10), substr((string) $stored, 0, 10), $name);
            } else {
                $this->assertSame((string) $value, (string) $stored, $name);
            }
            $checked[] = $name;
        }

        return $checked;
    }

    /** Text values of $form that the page must show. */
    private function assertShown(string $url, array $fields, array $types, array $only = []): void
    {
        $html = $this->get($url)->assertOk()->getContent();
        foreach ($fields as $name => $value) {
            if (($only && ! in_array($name, $only, true)) || ! in_array($types[$name] ?? '', ['text', 'textarea'], true)) {
                continue;
            }
            $this->assertStringContainsString(e($value), $html, "$name shown on $url");
        }
    }

    public function test_heritage_asset_full_round_trip(): void
    {
        $io = InformationObjectFactory::new()->withI18n(['title' => 'QA asset record'])->create();
        $form = $this->formFromHtml($this->get('/heritage/accounting/add')->assertOk()->getContent(), 'accounting/store');
        $form['fields']['information_object_id'] = (string) $io->id;
        $form['fields']['recognition_status'] = 'recognised';
        $form['fields']['insurance_required'] = '1';

        $this->send($form)->assertRedirect()->assertSessionHasNoErrors();
        $asset = DB::table('heritage_asset')->orderByDesc('id')->first();
        $checked = $this->assertStored($form['fields'], $asset);
        $this->assertGreaterThan(40, count($checked), 'most asset fields stored');
        $this->assertSame([], array_values(array_diff(array_keys(array_filter($form['fields'], fn ($v) => $v !== '' && $v !== null)), $checked)), 'every field filled in is stored');
        $this->assertSame(1, (int) $asset->insurance_required);

        $this->assertShown('/heritage/accounting/'.$asset->id, $form['fields'], $form['types']);

        // U: the edit form reloads every stored value
        $edit = $this->formFromHtml($this->get('/heritage/accounting/'.$asset->id.'/edit')->assertOk()->getContent(), 'accounting/'.$asset->id, 'QA', true);
        foreach ($checked as $name) {
            $this->assertArrayHasKey($name, $edit['fields'], $name);
        }
        $this->assertStored($edit['fields'], $asset);

        // U + U2: change one field, every other stays
        $this->send($edit, ['donor_name' => 'QA changed donor'])->assertRedirect(route('heritage.accounting.view', $asset->id));
        $after = DB::table('heritage_asset')->find($asset->id);
        $this->assertSame('QA changed donor', $after->donor_name);
        $this->assertStored(array_diff_key($form['fields'], ['donor_name' => 1]), $after);

        // D: clearing saves empty; unticking saves 0
        $this->send($edit, ['notes' => '', 'insurance_provider' => '', 'insurance_required' => '0', 'donor_name' => 'QA changed donor'])->assertRedirect();
        $cleared = DB::table('heritage_asset')->find($asset->id);
        $this->assertNull($cleared->notes);
        $this->assertNull($cleared->insurance_provider);
        $this->assertSame(0, (int) $cleared->insurance_required);
    }

    public function test_valuer_create_edit_clear_delete(): void
    {
        $form = $this->formFromHtml($this->get('/admin/heritage/valuers/create')->assertOk()->getContent(), 'admin/heritage/valuers');
        $this->send($form)->assertRedirect()->assertSessionHasNoErrors();
        $v = DB::table('ahg_valuer')->orderByDesc('id')->first();
        $this->assertGreaterThan(5, count($this->assertStored($form['fields'], $v)));
        $this->get('/admin/heritage/valuers')->assertSee(e($v->name), false);
        $this->get('/admin/heritage/valuers?q='.urlencode($v->name))->assertSee(e($v->name), false);

        $edit = $this->formFromHtml($this->get('/admin/heritage/valuers/'.$v->id.'/edit')->assertOk()->getContent(), 'admin/heritage/valuers/'.$v->id, 'QA', true);
        $this->assertStored($edit['fields'], $v);
        $field = isset($edit['fields']['notes']) ? 'notes' : 'phone';
        $this->send($edit, [$field => 'QA edited'])->assertRedirect();
        $after = DB::table('ahg_valuer')->find($v->id);
        $this->assertSame('QA edited', $after->$field);
        $this->assertSame($v->name, $after->name);
        $this->send($edit, [$field => ''])->assertRedirect();
        $this->assertEmpty(DB::table('ahg_valuer')->where('id', $v->id)->value($field));

        $this->delete('/admin/heritage/valuers/'.$v->id)->assertRedirect();
        $gone = DB::table('ahg_valuer')->find($v->id);
        $this->assertTrue($gone === null || (int) ($gone->active ?? 0) === 0);
    }

    public function test_compliance_rule_and_standard_round_trip_toggle_delete(): void
    {
        foreach ([['/heritage/hadmin/standard/add', 'standard/add', 'heritage_accounting_standard', 'standard'], ['/heritage/hadmin/rule/add', 'rule/add', 'heritage_compliance_rule', 'rule']] as [$url, $action, $table, $kind]) {
            $form = $this->formFromHtml($this->get($url)->assertOk()->getContent(), $action);
            if (isset($form['fields']['code'])) {
                $form['fields']['code'] = 'QA_'.strtoupper(substr(uniqid(), -6));
            }
            $max = (int) DB::table($table)->max('id');
            $this->send($form)->assertRedirect()->assertSessionHasNoErrors();
            $row = DB::table($table)->where('id', '>', $max)->orderByDesc('id')->first();
            $this->assertNotNull($row, $kind.' saved');
            $this->assertGreaterThan(3, count($this->assertStored($form['fields'], $row)), $kind);

            $edit = $this->formFromHtml($this->get("/heritage/hadmin/$kind/{$row->id}/edit")->assertOk()->getContent(), "hadmin/$kind/{$row->id}", 'QA', true);
            $this->assertStored($edit['fields'], $row);
            $this->send($edit, ['description' => 'QA edited description'])->assertRedirect();
            $after = DB::table($table)->find($row->id);
            $this->assertSame('QA edited description', $after->description);
            $this->assertSame($row->name, $after->name);
            $this->send($edit, ['description' => ''])->assertRedirect();
            $this->assertEmpty(DB::table($table)->where('id', $row->id)->value('description'));

            $before = (int) DB::table($table)->where('id', $row->id)->value('is_active');
            $this->post("/heritage/hadmin/$kind/{$row->id}/toggle")->assertRedirect();
            $this->assertSame(1 - $before, (int) DB::table($table)->where('id', $row->id)->value('is_active'));
            $this->delete("/heritage/hadmin/$kind/{$row->id}")->assertRedirect();
            $this->assertFalse(DB::table($table)->where('id', $row->id)->exists());
        }
    }

    public function test_asset_sub_forms_save(): void
    {
        $id = (int) DB::table('heritage_asset')->insertGetId(['recognition_status' => 'recognised', 'current_carrying_amount' => 1000, 'initial_carrying_amount' => 1000, 'created_at' => now()]);
        foreach ([['add-valuation', 'valuation', 'heritage_valuation_history', 'heritage_asset_id'], ['add-impairment', 'impairment', 'heritage_impairment_assessment', 'heritage_asset_id'],
            ['add-journal', 'journal', 'heritage_journal_entry', 'heritage_asset_id'], ['add-movement', 'movement', 'heritage_movement_register', 'heritage_asset_id']] as [$page, $action, $table, $fk]) {
            $html = $this->get("/heritage/accounting/$page/$id")->assertOk()->getContent();
            $form = $this->formFromHtml($html, "accounting/$id/$action");
            $before = DB::table($table)->where($fk, $id)->count();
            $this->send($form)->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($before + 1, DB::table($table)->where($fk, $id)->count(), $page);
            $row = DB::table($table)->where($fk, $id)->orderByDesc('id')->first();
            $this->assertGreaterThan(1, count($this->assertStored($form['fields'], $row, ['new_value', 'previous_value'])), $page);
            $this->get('/heritage/accounting/'.$id)->assertOk();
        }
    }

    public function test_settings_and_oci_record(): void
    {
        $form = $this->formFromHtml($this->get('/heritage/accounting/settings')->assertOk()->getContent(), 'accounting/settings');
        $this->send($form)->assertRedirect()->assertSessionHasNoErrors();

        $id = (int) DB::table('heritage_asset')->insertGetId(['recognition_status' => 'recognised', 'current_carrying_amount' => 500, 'initial_carrying_amount' => 500, 'created_at' => now()]);
        $this->post('/admin/heritage/oci', ['heritage_asset_id' => $id, 'movement_type' => 'impairment', 'amount' => 50, 'valuation_date' => '2025-04-01', 'reason' => 'QA oci', 'currency' => 'USD'])
            ->assertRedirect(route('heritage.oci.index'));
        $this->assertTrue(DB::table('ahg_heritage_oci_movement')->where('heritage_asset_id', $id)->where('reason', 'QA oci')->exists());
        $this->get('/admin/heritage/oci?heritage_asset_id='.$id)->assertSee('QA oci');
        $this->get('/admin/heritage/oci?heritage_asset_id='.$id.'&movement_type=disposal')->assertDontSee('QA oci');
        $this->post('/admin/heritage/oci', ['heritage_asset_id' => $id, 'movement_type' => 'revaluation_up', 'valuation_date' => '2025-04-01'])->assertSessionHasErrors('movement_type');
    }
}
