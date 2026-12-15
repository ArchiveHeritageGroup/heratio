<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Database\Factories\InformationObjectFactory;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\MintsApiAdmin;
use Tests\TestCase;

/** Heritage tick list: what visitors may see, every filter, every sub-form field. */
class HeritageTickTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use MintsApiAdmin;

    private function admin(): void
    {
        $this->actingAs(\AhgCore\Models\User::findOrFail($this->mintApiAdmin()->id));
    }

    private function record(string $title, bool $published = true): object
    {
        $io = InformationObjectFactory::new()->withI18n(['title' => $title])->create();
        $io->slug = 'qa-ht-'.uniqid();
        DB::table('slug')->updateOrInsert(['object_id' => $io->id], ['slug' => $io->slug]);
        DB::table('status')->updateOrInsert(['object_id' => $io->id, 'type_id' => 158], ['status_id' => $published ? 160 : 159]);

        return $io;
    }

    private function actor(string $name, string $class): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-ht-'.uniqid()]);
        DB::table('status')->insert(['id' => (int) DB::table('status')->max('id') + 1, 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return $id;
    }

    private function asset(array $x = []): int
    {
        return (int) DB::table('heritage_asset')->insertGetId($x + ['recognition_status' => 'recognised', 'current_carrying_amount' => 1000, 'initial_carrying_amount' => 1000, 'created_at' => now()]);
    }

    public function test_visitors_find_creators_not_donors_or_drafts(): void
    {
        $pub = $this->record('QA public record');
        $draft = $this->record('QA draft record', false);
        $creator = $this->actor('Qazart Creator', 'QubitActor');
        $hidden = $this->actor('Qazart Draftonly', 'QubitActor');
        $donor = $this->actor('Qazart Donor', 'QubitDonor');
        foreach ([[$creator, $pub], [$donor, $pub], [$hidden, $draft]] as [$a, $io]) {
            $ev = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('event')->insert(['id' => $ev, 'object_id' => $io->id, 'actor_id' => $a, 'type_id' => 111, 'source_culture' => 'en']);
        }
        $names = array_column($this->getJson('/heritage/creators/autocomplete?q=qazart')->assertOk()->json('results'), 'name');
        $this->assertSame(['Qazart Creator'], $names);
        $this->get('/heritage')->assertOk()->assertDontSee('Qazart Donor')->assertDontSee('Qazart Draftonly');
        $this->getJson('/heritage/creators/autocomplete?q=%25')->assertJsonPath('results', []);
    }

    public function test_entities_come_from_public_records_only(): void
    {
        $pub = $this->record('QA public mention');
        $draft = $this->record('QA draft mention', false);
        $node = fn (string $v) => (int) DB::table('heritage_entity_graph_node')->insertGetId(['entity_type' => 'person', 'canonical_value' => $v,
            'normalized_value' => mb_strtolower($v), 'display_label' => $v, 'occurrence_count' => 9999, 'created_at' => now()]);
        $seen = $node('Qazent Seen');
        $secret = $node('Qazent Secret');
        foreach ([[$seen, $pub], [$seen, $draft], [$secret, $draft]] as [$n, $io]) {
            DB::table('heritage_entity_graph_object')->insert(['node_id' => $n, 'object_id' => $io->id, 'mention_count' => 1, 'confidence' => 0.9]);
        }
        DB::table('heritage_entity_graph_edge')->insert(['source_node_id' => $seen, 'target_node_id' => $secret, 'co_occurrence_count' => 3, 'weight' => 1]);

        $this->get('/heritage/entity/'.$seen)->assertOk()->assertSee('QA public mention')->assertDontSee('QA draft mention')->assertDontSee('Qazent Secret')
            ->assertSee(route('informationobject.show', $pub->slug), false);
        $this->get('/heritage/entity/'.$secret)->assertNotFound();
        foreach (['/heritage/api/entity/search?q=qazent', '/heritage/api/graph/stats', '/heritage/graph/data', '/heritage/graph/data?search=qazent&entity_type=person',
            '/heritage/api/entity/'.$seen.'/related', '/heritage/api/entity/person/Qazent%20Seen'] as $u) {
            $body = $this->get($u)->assertOk()->getContent();
            $this->assertStringNotContainsString('Qazent Secret', $body, $u);
            $this->assertStringNotContainsString('QA draft mention', $body, $u);
        }
        $this->getJson('/heritage/api/entity/person/Qazent%20Seen')->assertJsonPath('objects.0.title', 'QA public mention');
        $this->assertSame(['Qazent Seen'], array_column($this->getJson('/heritage/api/entity/search?q=qazent')->json('results'), 'value'));
        $this->assertSame([], $this->getJson('/heritage/graph/data?search=qazent&entity_type=place')->json('nodes'));
        $this->assertSame(['Qazent Seen'], array_column($this->getJson('/heritage/graph/data?focus='.$seen)->json('nodes'), 'value'));
        $this->get('/heritage/graph')->assertOk()->assertSee('heritage\\/graph\\/data', false);

        // the record forms do not confirm a draft exists
        $this->get('/heritage/access/request/'.$draft->slug)->assertNotFound();
        $this->get('/heritage/access/request/'.$pub->slug)->assertOk()->assertSee('href="'.route('informationobject.show', $pub->slug).'"', false);
    }

    /** With HERITAGE_POPUP_DIR set, keeps the pages for the browser check of the pop-ups. */
    public function test_admin_lists_offer_the_pop_ups(): void
    {
        $this->admin();
        $io = $this->record('QA popup record');
        DB::table('heritage_access_request')->insert(['user_id' => auth()->id(), 'object_id' => $io->id, 'justification' => 'QA', 'status' => 'pending', 'created_at' => now()]);
        DB::table('heritage_popia_flag')->insert(['object_id' => $io->id, 'flag_type' => 'health', 'severity' => 'critical', 'description' => 'QA crit', 'is_resolved' => 0, 'created_at' => now()]);
        foreach (['access-requests', 'popia'] as $page) {
            $html = $this->get('/heritage/admin/'.$page)->assertOk()->assertSee('QA popup record')->assertSee('data-bs-toggle="modal"', false)->getContent();
            if ($dir = getenv('HERITAGE_POPUP_DIR')) {
                file_put_contents("$dir/$page.html", $html);
            }
        }
    }

    public function test_search_finds_by_word_and_hides_drafts(): void
    {
        $visible = $this->record('Qazword visible');
        $hidden = $this->record('Qazword hidden', false);
        // The search index finds both; the draft must still be left out.
        $this->app->instance(\AhgSearch\Services\ElasticsearchService::class, new class([$visible->id, $hidden->id]) extends \AhgSearch\Services\ElasticsearchService
        {
            public function __construct(private array $ids) {}

            public function rankedIoIds(string $query, string $culture = 'en', int $size = 2000): ?array
            {
                $ids = str_contains($query, 'Qazword') ? $this->ids : [];

                return ['ids' => $ids, 'total' => count($ids)];
            }
        });
        $this->get('/heritage/search?q=Qazword')->assertOk()->assertSee('Qazword visible')->assertDontSee('Qazword hidden');
        $this->get('/heritage/search?q=Qaznothing')->assertOk()->assertDontSee('Qazword visible');
    }

    public function test_another_contributors_review_notes_stay_private(): void
    {
        $this->admin();
        $io = $this->record('QA notes');
        $this->post('/heritage/contribute/'.$io->slug, ['type_code' => 'transcription', 'content' => ['text' => 'x']]);
        $id = DB::table('heritage_contribution')->where('information_object_id', $io->id)->value('id');
        $this->getJson('/heritage/api/contribution/'.$id)->assertOk()->assertJsonPath('data.status', 'pending');
        $this->actingAs(\AhgCore\Models\User::findOrFail($this->plainUser()));
        $this->getJson('/heritage/api/contribution/'.$id)->assertNotFound();
    }

    private function plainUser(): int
    {
        $id = $this->actor('QA plain', 'QubitUser');
        DB::table('user')->insert(['id' => $id, 'username' => 'qa-'.uniqid(), 'email' => uniqid('qa', true).'@example.test', 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 99]);

        return $id;
    }

    /** Every field of the four ledger forms is stored and readable on the record page. */
    public function test_ledger_forms_show_every_field_entered(): void
    {
        $this->admin();
        $id = $this->asset();
        foreach ([['add-valuation', 'valuation', 'heritage_valuation_history'], ['add-impairment', 'impairment', 'heritage_impairment_assessment'],
            ['add-movement', 'movement', 'heritage_movement_register'], ['add-journal', 'journal', 'heritage_journal_entry']] as [$page, $action, $table]) {
            $form = $this->formFromHtml($this->get("/heritage/accounting/$page/$id")->assertOk()->getContent(), "accounting/$id/$action");
            $this->post("/heritage/accounting/$id/$action", $form['fields'])->assertRedirect()->assertSessionHasNoErrors();
            $row = (array) DB::table($table)->where('heritage_asset_id', $id)->orderByDesc('id')->first();
            $html = html_entity_decode($this->get('/heritage/accounting/'.$id)->assertOk()->getContent(), ENT_QUOTES);
            foreach ($form['fields'] as $name => $value) {
                $this->assertArrayHasKey($name, $row, "$page has no column for $name");
                if (is_numeric($value)) {
                    $this->assertEqualsWithDelta((float) $value, (float) $row[$name], 0.001, "$page $name");
                } else {
                    $this->assertSame((string) $value, (string) $row[$name], "$page $name");
                }
                if (in_array($form['types'][$name], ['text', 'textarea', 'date'], true)) {
                    $this->assertStringContainsString($value, $html, "$page $name shown");
                }
            }
            foreach (['insurance_value', 'recoverable_amount', 'impairment_loss', 'new_value', 'debit_amount'] as $money) {
                if (isset($form['fields'][$money])) {
                    $this->assertStringContainsString(number_format((float) $form['fields'][$money], 2), $html, "$page $money shown");
                }
            }
        }
    }

    public function test_reserve_movement_fields_rules_and_filters(): void
    {
        $this->admin();
        $io = $this->record('QA oci');
        $id = $this->asset(['information_object_id' => $io->id]);
        $valuer = (int) DB::table('ahg_valuer')->insertGetId(['name' => 'QA Valuer Q', 'active' => 1, 'created_at' => now()]);
        $base = ['heritage_asset_id' => $id, 'information_object_id' => $io->id, 'valuation_date' => '2025-05-06', 'currency' => 'USD'];

        foreach (['revaluation' => ['previous_value', 'new_value'], 'impairment' => ['amount'], 'reversal' => ['amount'], 'disposal' => ['disposal_proceeds', 'carrying_at_disposal']] as $type => $need) {
            $this->post('/admin/heritage/oci', $base + ['movement_type' => $type])->assertSessionHasErrors($need);
        }
        $this->post('/admin/heritage/oci', ['heritage_asset_id' => 999999999, 'movement_type' => 'impairment', 'amount' => 5] + $base)->assertSessionHasErrors('heritage_asset_id');
        $this->assertSame(0, DB::table('ahg_heritage_oci_movement')->where('heritage_asset_id', $id)->count());

        $this->post('/admin/heritage/oci', $base + ['movement_type' => 'revaluation', 'previous_value' => 1000, 'new_value' => 1500, 'valuer_id' => $valuer,
            'valuation_method' => 'QA method', 'reason' => 'QA reason'])->assertRedirect(route('heritage.oci.index'))->assertSessionHasNoErrors();
        $m = DB::table('ahg_heritage_oci_movement')->where('heritage_asset_id', $id)->first();
        $this->assertSame([$io->id, $valuer, 'QA method', 'USD', '2025-05-06'], [(int) $m->information_object_id, (int) $m->valuer_id, $m->valuation_method, $m->currency, substr((string) $m->valuation_date, 0, 10)]);
        $this->assertEqualsWithDelta(500, (float) $m->amount, 0.01);
        $u = '/admin/heritage/oci?heritage_asset_id='.$id;
        $this->get($u)->assertSee('QA method')->assertSee('QA Valuer Q')->assertSee('Previous Value 1,000.00')->assertSee('New Value 1,500.00')->assertSee('Record '.$io->id);

        $this->post('/admin/heritage/oci', ['valuation_date' => '2025-08-01', 'movement_type' => 'disposal', 'disposal_proceeds' => 1600, 'carrying_at_disposal' => 1500, 'reason' => 'QA sold'] + $base)->assertSessionHasNoErrors();
        $this->get($u)->assertSee('QA sold')->assertSee('Disposal Proceeds 1,600.00');

        $this->get($u.'&from=2025-07-01')->assertSee('QA sold')->assertDontSee('QA method');
        $this->get($u.'&to=2025-07-01')->assertSee('QA method')->assertDontSee('QA sold');
        $this->get($u.'&from=2025-05-01&to=2025-05-31&movement_type='.$m->movement_type)->assertSee('QA method')->assertDontSee('QA sold');
        $this->get($u.'&from=2025-07-01&movement_type='.$m->movement_type)->assertDontSee('QA method')->assertDontSee('QA sold');
    }

    public function test_valuer_search_and_status_filters_combine(): void
    {
        $this->admin();
        DB::table('ahg_valuer')->insert([['name' => 'Qazval One', 'credential' => 'QA cred', 'professional_body' => 'QA body', 'accreditation_number' => 'QA-77', 'active' => 1, 'created_at' => now()],
            ['name' => 'Qazval Two', 'credential' => null, 'professional_body' => null, 'accreditation_number' => null, 'active' => 0, 'created_at' => now()]]);
        $u = '/admin/heritage/valuers';
        foreach (['Qazval', 'QA cred', 'QA body', 'QA-77'] as $q) {
            $this->get($u.'?q='.urlencode($q))->assertSee('Qazval One');
        }
        $this->get($u.'?q=Qazval&active=0')->assertSee('Qazval Two')->assertDontSee('Qazval One');
        $this->get($u.'?q=Qazval&active=1')->assertSee('Qazval One')->assertDontSee('Qazval Two');
        $this->get($u.'?q=Qazval&active=')->assertSee('Qazval One')->assertSee('Qazval Two');
    }

    public function test_report_filters_apply_clear_and_combine(): void
    {
        $this->admin();
        $std = DB::table('heritage_accounting_standard')->where('is_active', 1)->orderBy('id')->limit(2)->pluck('id')->all();
        $cls = DB::table('heritage_asset_class')->orderBy('id')->limit(2)->pluck('id')->all();
        $a = $this->asset(['information_object_id' => $this->record('Qazasset Alpha')->id, 'accounting_standard_id' => $std[0], 'asset_class_id' => $cls[0], 'recognition_status' => 'recognised']);
        $b = $this->asset(['information_object_id' => $this->record('Qazasset Beta')->id, 'accounting_standard_id' => $std[1], 'asset_class_id' => $cls[1], 'recognition_status' => 'pending']);
        $link = fn (int $id) => 'accounting/'.$id.'"';
        foreach (['/heritage/reports/asset-register', '/heritage/accounting/browse'] as $u) {
            $this->get($u)->assertOk()->assertSee('Qazasset Alpha')->assertSee('Qazasset Beta');
            foreach (['standard_id='.$std[0], 'class_id='.$cls[0], 'status=recognised', "standard_id={$std[0]}&class_id={$cls[0]}&status=recognised"] as $q) {
                $this->get($u.'?'.$q)->assertSee('Qazasset Alpha')->assertDontSee('Qazasset Beta');
            }
            $this->get($u."?standard_id={$std[0]}&status=pending")->assertDontSee('Qazasset Alpha')->assertDontSee('Qazasset Beta');
            $this->get($u.'?standard_id=&class_id=&status=')->assertSee('Qazasset Alpha')->assertSee('Qazasset Beta')->assertSee($link($a), false);
        }
        $this->get('/heritage/accounting?standard_id='.$std[0])->assertOk()->assertSee('Qazasset Alpha')->assertDontSee('Qazasset Beta');

        foreach ([[$a, '2025-02-10', 'QA room A'], [$b, '2025-06-10', 'QA room B']] as [$id, $d, $to]) {
            DB::table('heritage_movement_register')->insert(['heritage_asset_id' => $id, 'movement_date' => $d, 'movement_type' => 'transfer', 'to_location' => $to, 'created_at' => now()]);
        }
        $u = '/heritage/reports/movement';
        $this->get($u.'?from=2025-01-01&to=2025-12-31')->assertSee('QA room A')->assertSee('QA room B')->assertSee('Qazasset Alpha');
        $this->get($u.'?from=2025-03-01&to=2025-12-31')->assertSee('QA room B')->assertDontSee('QA room A');
        $this->get($u.'?from=2025-01-01&to=2025-03-01')->assertSee('QA room A')->assertDontSee('QA room B');

        $u = '/heritage/reports/roll-forward?from=2025-01-01&to=2025-12-31';
        $this->get($u)->assertOk();
        DB::table('heritage_asset')->whereIn('id', [$a, $b])->update(['recognition_status' => 'recognised', 'recognition_date' => '2024-01-01']);
        $svc = app(\AhgHeritageManage\Services\HeritageRollForwardService::class);
        $classes = function (string $q) use ($u, $svc) {
            parse_str((string) parse_url($u.$q, PHP_URL_QUERY), $p);
            $rows = array_column($svc->compute($p['from'], $p['to'], isset($p['standard_id']) ? (int) $p['standard_id'] : null, isset($p['class_id']) ? (int) $p['class_id'] : null)['by_class'], 'class');
            $page = $this->get($u.$q)->assertOk()->getContent();
            foreach ($rows as $c) {
                $this->assertStringContainsString('<td>'.e($c).'</td>', $page);
            }

            return $rows;
        };
        $names = DB::table('heritage_asset_class')->whereIn('id', $cls)->orderBy('id')->pluck('name')->all();
        $this->assertEmpty(array_diff($names, $classes('')));
        $this->assertContains($names[0], $classes('&standard_id='.$std[0]));
        $this->assertNotContains($names[1], $classes('&standard_id='.$std[0]));
        $this->assertSame([$names[1]], $classes('&class_id='.$cls[1]));
        $this->assertNotContains($names[1], $classes('&standard_id='.$std[0].'&class_id='.$cls[1]));
        $this->get('/heritage/reports/roll-forward?from=2025-12-31&to=2025-01-01')->assertSessionHasErrors();
        $this->get('/heritage/grap/national-treasury-report?fy=2024')->assertOk()->assertSee('2024');
        $this->assertStringContainsString('register-2024', (string) $this->get('/heritage/grap/national-treasury-report?fy=2024&export=csv')->assertOk()->headers->get('content-disposition'));

        $r = DB::table('heritage_compliance_rule')->select('standard_id', 'code')->get()->groupBy('standard_id');
        [$s1, $s2] = $r->keys()->take(2)->all();
        $html = $this->get('/heritage/hadmin/rules?standard_id='.$s1)->assertOk()->getContent();
        $this->assertSame($r[$s1]->count(), substr_count($html, '/toggle"'));
    }

    public function test_landing_settings_save_reload_and_show(): void
    {
        $this->admin();
        // the first form on the page only picks the language
        $html = fn () => preg_replace('~<form[^>]*method="get".*?</form>~is', '', $this->get('/heritage/admin/config')->assertOk()->getContent());
        $form = $this->formFromHtml($html(), 'admin/config');
        unset($form['fields']['lang'], $form['fields']['show_stats']);
        $form['fields']['suggested_searches'] = "QA first\nQA second";
        $form['fields']['hero_rotation_seconds'] = '9';
        $this->post('/heritage/admin/config', $form['fields'])->assertRedirect()->assertSessionHasNoErrors();
        $c = DB::table('heritage_landing_config')->first();
        $this->assertSame(['QA first', 'QA second'], json_decode($c->suggested_searches, true));
        $this->assertSame([1, 1, 1, 1, 0], [(int) $c->show_filters, (int) $c->show_curated_stories, (int) $c->show_community_activity, (int) $c->show_recent_additions, (int) $c->show_stats]);
        $edit = $this->formFromHtml($html(), 'admin/config', 'QA', true);
        foreach (['hero_tagline', 'hero_subtext', 'hero_search_placeholder', 'hero_effect', 'hero_rotation_seconds'] as $k) {
            $this->assertSame((string) $form['fields'][$k], (string) $c->$k, $k);
            $this->assertSame((string) $form['fields'][$k], (string) $edit['fields'][$k], "$k reloads");
        }
        $this->get('/heritage')->assertOk()->assertSee($c->hero_tagline)->assertSee($c->hero_subtext)->assertSee($c->hero_search_placeholder)->assertSee('QA first')
            ->assertSee('heritage-explore-by', false)->assertSee('heritage-contribute-inner', false)->assertDontSee('heritage-hero-stats', false);

        // the switches, the effect and the rotation time reach the page; a slide shows its own words inside its dates
        $slide = ['image_path' => '/x.jpg', 'is_enabled' => 1, 'ken_burns' => 1, 'created_at' => now()];
        DB::table('heritage_hero_slide')->delete();
        DB::table('heritage_hero_slide')->insert([$slide + ['title' => 'QA slide now', 'subtitle' => 'QA sub', 'photographer_credit' => 'QA credit', 'cta_text' => 'QA go', 'cta_url' => '/heritage/search',
            'overlay_type' => 'solid', 'overlay_color' => '#112233', 'overlay_opacity' => 0.3, 'display_duration' => null, 'start_date' => null, 'end_date' => null],
            $slide + ['title' => 'QA slide over', 'subtitle' => null, 'photographer_credit' => null, 'cta_text' => null, 'cta_url' => null,
            'overlay_type' => 'none', 'overlay_color' => null, 'overlay_opacity' => null, 'display_duration' => 5, 'start_date' => null, 'end_date' => '2020-01-01']]);
        DB::table('heritage_landing_config')->update(['show_filters' => 0, 'show_community_activity' => 0, 'show_stats' => 1, 'hero_effect' => 'fade', 'hero_rotation_seconds' => 13]);
        $this->get('/heritage')->assertOk()->assertDontSee('heritage-explore-by', false)->assertDontSee('heritage-contribute-inner', false)->assertSee('heritage-hero-stats', false)
            ->assertSee('QA slide now')->assertSee('QA sub')->assertSee('QA credit')->assertSee('QA go')->assertSee('background: #112233; opacity: 0.3', false)
            ->assertSee('data-duration="13"', false)->assertDontSee('active kenburns', false)->assertDontSee('QA slide over');
        DB::table('heritage_landing_config')->update(['hero_effect' => 'kenburns']);
        $this->get('/heritage')->assertSee('active kenburns', false);
    }

    public function test_regions_install_activate_uninstall(): void
    {
        $this->admin();
        $r = 'qa_region';
        DB::table('heritage_regional_config')->insert(['region_code' => $r, 'region_name' => 'QA Region', 'countries' => '["QA"]', 'default_currency' => 'USD',
            'is_installed' => 1]);
        $std = (int) DB::table('heritage_accounting_standard')->insertGetId(['code' => 'QASTD', 'name' => 'QA Standard', 'country' => 'QA', 'is_active' => 1, 'region_code' => $r]);
        $this->post("/heritage/hadmin/region/$r/install")->assertRedirect(route('heritage.hadmin.regions'))->assertSessionHas('info');
        $this->get("/heritage/hadmin/region/$r")->assertOk()->assertSee('QA Region');
        $this->get('/heritage/hadmin/regions')->assertOk()->assertSee("region/$r", false);
        $this->post("/heritage/hadmin/region/$r/activate")->assertSessionHas('success');
        $this->assertSame($r, app(\AhgHeritageManage\Services\HeritageAdminService::class)->activeConfig()?->region_code);

        // refused while an asset uses its standard, then removed
        $asset = $this->asset(['accounting_standard_id' => $std]);
        $this->post("/heritage/hadmin/region/$r/uninstall")->assertSessionHas('error');
        DB::table('heritage_asset')->where('id', $asset)->delete();
        $this->post("/heritage/hadmin/region/$r/uninstall")->assertSessionHas('success');
        $this->assertSame(0, (int) DB::table('heritage_regional_config')->where('region_code', $r)->value('is_installed'));
        $this->assertFalse(DB::table('heritage_accounting_standard')->where('id', $std)->exists());
    }

    public function test_accounting_settings_keep_the_chosen_standards(): void
    {
        $this->admin();
        $codes = DB::table('heritage_accounting_standard')->orderBy('id')->limit(2)->pluck('id')->all();
        $this->post('/heritage/accounting/settings', ['enabled' => [$codes[0]]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([$codes[0]], DB::table('heritage_accounting_standard')->where('is_active', 1)->pluck('id')->all());
        $this->get('/heritage/accounting/settings')->assertOk();
    }

    /** Each contribution type: every field on its form is stored and the reviewer sees it. */
    public function test_every_contribution_type_keeps_all_its_fields(): void
    {
        $this->admin();
        foreach (['transcription', 'identification', 'context', 'correction', 'translation', 'tag'] as $type) {
            $io = $this->record('QA type '.$type);
            $html = $this->get("/heritage/contribute/{$io->slug}?type=$type")->assertOk()->assertSee('show active" id="form-'.$type.'"', false)->getContent();
            $form = $this->formFromHtml(strstr($html, 'id="form-'.$type.'"') ?: '', '/heritage/contribute/');
            $this->assertSame($type, $form['fields']['type_code'] ?? null, 'the chosen type is the one sent');
            parse_str(http_build_query($form['fields']), $post);
            $this->assertNotEmpty($post['content'], $type);
            $this->post('/heritage/contribute/'.$io->slug, $post)->assertRedirect(route('heritage.my-contributions'));
            $c = DB::table('heritage_contribution')->where('information_object_id', $io->id)->first();
            $this->assertEquals($post['content'], json_decode($c->content, true), $type);
            $page = html_entity_decode($this->get('/heritage/review/'.$c->id)->assertOk()->getContent(), ENT_QUOTES);
            foreach ($post['content'] as $k => $v) {
                $this->assertStringContainsStringIgnoringCase(str_replace('_', ' ', (string) $v), str_replace('_', ' ', $page), "$type $k on the review page");
            }
        }
    }

    /** Valuer, compliance rule and standard: each field stores, reloads, changes alone and clears. */
    public function test_every_field_of_the_setup_forms(): void
    {
        $this->admin();
        foreach ([['/admin/heritage/valuers/create', 'heritage/valuers', 'ahg_valuer', '/admin/heritage/valuers/%d/edit', '/admin/heritage/valuers/%d', 'valuers/'],
            ['/heritage/hadmin/rule/add', 'rule/add', 'heritage_compliance_rule', '/heritage/hadmin/rule/%d/edit', '/heritage/hadmin/rule/%d', 'hadmin/rule/'],
            ['/heritage/hadmin/standard/add', 'standard/add', 'heritage_accounting_standard', '/heritage/hadmin/standard/%d/edit', '/heritage/hadmin/standard/%d', 'hadmin/standard/']] as [$add, $act, $table, $editUrl, $put, $editAct]) {
            $html = $this->get($add)->assertOk()->getContent();
            $form = $this->formFromHtml($html, $act);
            if (isset($form['fields']['code'])) {
                $form['fields']['code'] = 'QA_'.strtoupper(substr(uniqid(), -6));
            }
            if (str_contains($html, 'valuation_methods[]')) {
                preg_match_all('/name="valuation_methods\[\]"[^>]*value="([^"]+)"|value="([^"]+)"[^>]*name="valuation_methods\[\]"/', $html, $mm);
                $form['fields']['valuation_methods'] = array_slice(array_values(array_filter(array_merge($mm[1], $mm[2]))), 0, 2);
            }
            $max = (int) DB::table($table)->max('id');
            $this->post(parse_url($form['action'], PHP_URL_PATH), $form['fields'])->assertRedirect()->assertSessionHasNoErrors();
            $row = (array) DB::table($table)->where('id', '>', $max)->first();
            $norm = function ($v) {
                $v = is_string($v) && str_starts_with($v, '[') ? json_decode($v, true) : $v;

                return is_array($v) ? implode(', ', $v) : (is_numeric($v) ? (string) (float) $v : trim((string) $v));
            };
            $fields = array_diff_key($form['fields'], ['_submitted' => 1]);
            foreach ($fields as $k => $v) {
                $this->assertArrayHasKey($k, $row, "$table has no $k");
                $this->assertSame($norm($v), $norm($row[$k]), "$table $k stored");
            }
            $edit = $this->formFromHtml($this->get(sprintf($editUrl, $row['id']))->assertOk()->getContent(), $editAct.$row['id'], 'QA', true);
            $now = $edit['fields'] + (isset($fields['valuation_methods']) ? ['valuation_methods' => $fields['valuation_methods']] : []);
            foreach ($fields as $k => $v) {
                $this->assertSame($norm($v), $norm($now[$k] ?? null), "$table $k reloads");
            }
            foreach ($fields as $k => $v) {
                if (! in_array($form['types'][$k] ?? '', ['text', 'textarea', 'email', 'number'], true)) {
                    continue;
                }
                $new = match ($form['types'][$k]) { 'number' => '42', 'email' => 'changed@example.test', default => $k === 'code' ? 'QA_CHG'.random_int(100, 999) : 'QA changed '.$k };
                $this->put(sprintf($put, $row['id']), [$k => $new] + $now)->assertRedirect()->assertSessionHasNoErrors();
                $after = (array) DB::table($table)->find($row['id']);
                $this->assertSame($norm($new), $norm($after[$k]), "$table $k changes");
                foreach ($fields as $other => $ov) {
                    if ($other !== $k) {
                        $this->assertSame($norm($ov), $norm($after[$other]), "$table $other kept when $k changes");
                    }
                }
                $r = $this->put(sprintf($put, $row['id']), [$k => ''] + $now);
                if (! session('errors')) {
                    $this->assertContains($norm(((array) DB::table($table)->find($row['id']))[$k]), ['', '0', '99', '100'], "$table $k clears");
                } else {
                    $this->assertContains($k, ['name', 'code', 'country', 'error_message'], "$k is required");
                }
                $this->app['session']->flush();
                $this->admin();
            }
        }
    }
}
