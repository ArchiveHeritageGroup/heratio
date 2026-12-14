<?php

/**
 * ConditionPagesTest - the condition check pages show the checks they load,
 * a photo added on a check page is filed against that check, annotations are
 * read from the photo store, and the report form offers ratings and damage
 * types from the Dropdown Manager while older stored values stay readable.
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

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ConditionPagesTest extends TestCase
{
    use DatabaseTransactions;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->tmp = sys_get_temp_dir().'/cond-pages-'.uniqid();
        mkdir($this->tmp, 0777, true);
        config(['heratio.storage_path' => $this->tmp, 'heratio.uploads_path' => $this->tmp]);
        $this->withoutMiddleware([VerifyCsrfToken::class]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->tmp));
        parent::tearDown();
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'cpt-'.$id, 'email' => uniqid('cpt-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function record(): array
    {
        $lft = 960000000 + random_int(1, 40000000) * 2;
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'source_culture' => 'en', 'lft' => $lft, 'rgt' => $lft + 1, 'parent_id' => 1]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Condition page work '.$id]);
        $slug = 'cpt-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    private function check(int $io, array $extra = []): int
    {
        return (int) DB::table('spectrum_condition_check')->insertGetId($extra + [
            'object_id' => $io,
            'condition_check_reference' => 'CC-PAGES-'.uniqid(),
            'check_date' => '2026-11-30 10:00:00',
            'check_reason' => 'loan_out',
            'checked_by' => 'Conservator Pages',
            'overall_condition' => 'poor',
            'condition_description' => 'Flaking paint along the lower edge',
            'recommendations' => 'Consolidate before any move',
            'created_at' => now(),
        ]);
    }

    private function jpg(): UploadedFile
    {
        $im = imagecreatetruecolor(40, 30);
        $p = $this->tmp.'/src-'.uniqid().'.jpg';
        imagejpeg($im, $p);

        return new UploadedFile($p, 'damage.jpg', 'image/jpeg', null, true);
    }

    // ------------------------------------------------- 6. real data on pages

    public function test_check_view_page_shows_the_check(): void
    {
        [$io] = $this->record();
        $id = $this->check($io);
        $ref = DB::table('spectrum_condition_check')->where('id', $id)->value('condition_check_reference');

        $this->actingAs($this->admin())->get(route('condition.view', $id))->assertOk()
            ->assertSee($ref)
            ->assertSee('Flaking paint along the lower edge')
            ->assertSee('Consolidate before any move')
            ->assertSee('Conservator Pages')
            ->assertSee("Condition page work $io")
            ->assertSee('Poor');
    }

    public function test_printable_report_shows_the_check(): void
    {
        [$io] = $this->record();
        $id = $this->check($io);
        $ref = DB::table('spectrum_condition_check')->where('id', $id)->value('condition_check_reference');

        $this->actingAs($this->admin())->get(route('condition.export', $id))->assertOk()
            ->assertSee('Condition report')
            ->assertSee($ref)
            ->assertSee('Flaking paint along the lower edge');
    }

    public function test_list_shows_checks_and_filters_by_condition(): void
    {
        [$io] = $this->record();
        $id = $this->check($io);
        $ref = DB::table('spectrum_condition_check')->where('id', $id)->value('condition_check_reference');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('condition.list', ['condition' => 'poor']))->assertOk()->assertSee($ref);
        AclService::forgetUser();
        $this->actingAs($admin)->get(route('condition.list', ['condition' => 'excellent']))->assertOk()->assertDontSee($ref);
    }

    public function test_record_checks_page_lists_its_checks(): void
    {
        [$io, $slug] = $this->record();
        $id = $this->check($io);
        $ref = DB::table('spectrum_condition_check')->where('id', $id)->value('condition_check_reference');

        $this->actingAs($this->admin())->get(route('condition.check', $slug))->assertOk()
            ->assertSee($ref)->assertSee('Conservator Pages');
    }

    public function test_template_pages_show_templates_sections_and_fields(): void
    {
        $tid = (int) DB::table('spectrum_condition_template')->insertGetId([
            'name' => 'Pages test template', 'code' => 'pages_'.uniqid(), 'material_type' => 'painting',
            'description' => 'For oil on canvas', 'is_active' => 1,
        ]);
        $sid = (int) DB::table('spectrum_condition_template_section')->insertGetId(['template_id' => $tid, 'name' => 'Paint layer', 'sort_order' => 1]);
        DB::table('spectrum_condition_template_field')->insert([
            'section_id' => $sid, 'field_name' => 'cracking', 'field_label' => 'Cracking pattern', 'field_type' => 'select',
            'options' => json_encode(['None', 'Fine', 'Wide']), 'is_required' => 1, 'sort_order' => 1,
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('condition.templates'))->assertOk()
            ->assertSee('Pages test template')->assertSee('For oil on canvas');
        AclService::forgetUser();
        $this->actingAs($admin)->get(route('condition.template.view', $tid))->assertOk()
            ->assertSee('Paint layer')->assertSee('Cracking pattern')->assertSee('None, Fine, Wide');
    }

    // ---------------------------------------- 5. photos go to the right record

    public function test_check_page_photo_is_filed_against_the_check(): void
    {
        [$io] = $this->record();
        $checkId = $this->check($io);

        // A report on another record that shares the check's number: the old
        // upload form posted the check id to the report route and the photo
        // landed on this report.
        [$otherIo] = $this->record();
        if (! DB::table('condition_report')->where('id', $checkId)->exists()) {
            DB::table('condition_report')->insert(['id' => $checkId, 'information_object_id' => $otherIo, 'assessment_date' => '2026-11-01', 'created_at' => now(), 'updated_at' => now()]);
        }

        $admin = $this->admin();
        $page = $this->actingAs($admin)->get(route('io.condition.spectrum.show', $checkId))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('io.condition.check.photo.upload', $checkId).'"', $page);
        $this->assertStringNotContainsString('action="'.route('io.condition.photo.upload', $checkId).'"', $page);

        AclService::forgetUser();
        $this->actingAs($admin)->post(route('io.condition.check.photo.upload', $checkId), [
            'photo' => $this->jpg(), 'image_type' => 'damage', 'caption' => 'Lower edge',
        ])->assertRedirect(route('io.condition.spectrum.show', $checkId));

        $photo = DB::table('spectrum_condition_photo')->where('caption', 'Lower edge')->orderByDesc('id')->first();
        $this->assertNotNull($photo);
        $this->assertSame($checkId, (int) $photo->condition_check_id);
        $this->assertSame('check', $photo->source_type);
        $this->assertSame(0, DB::table('spectrum_condition_photo')->where('source_type', 'report')->where('source_id', $checkId)->where('caption', 'Lower edge')->count());
    }

    public function test_annotations_are_read_from_the_photo_store_not_a_leftover_row(): void
    {
        [$io] = $this->record();
        $checkId = $this->check($io);
        $photoId = (int) DB::table('spectrum_condition_photo')->insertGetId([
            'condition_check_id' => $checkId, 'source_type' => 'check', 'filename' => 'p.jpg',
            'annotations' => json_encode([['label' => 'real mark']]), 'created_at' => now(),
        ]);
        // A leftover condition_image row with the same number.
        if (! DB::table('condition_image')->where('id', $photoId)->exists()) {
            $reportId = (int) DB::table('condition_report')->insertGetId(['information_object_id' => $io, 'assessment_date' => '2026-11-01', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('condition_image')->insert(['id' => $photoId, 'condition_report_id' => $reportId, 'annotations' => json_encode([['label' => 'stale mark']])]);
        }

        $this->actingAs($this->admin())->getJson(route('io.condition.annotation', $photoId))
            ->assertOk()->assertJsonPath('annotations.0.label', 'real mark');
    }

    // ------------------------------------- ratings and damage from dropdowns

    public function test_report_form_offers_dropdown_codes_and_stores_codes(): void
    {
        [$io, $slug] = $this->record();
        DB::table('ahg_dropdown')->insertOrIgnore([
            'taxonomy' => 'damage_type', 'taxonomy_label' => 'Damage Type', 'code' => 'pages_bloom', 'label' => 'Pages bloom', 'sort_order' => 999, 'is_active' => 1,
        ]);
        $admin = $this->admin();

        $html = $this->actingAs($admin)->get(route('io.condition.create', $slug))->assertOk()->getContent();
        $this->assertStringContainsString('<option value="critical"', $html);
        $this->assertMatchesRegularExpression('#<option value="pages_bloom"\s*>Pages bloom</option>#', $html);
        $this->assertStringContainsString('<option value="loan_out"', $html);
        $this->assertStringNotContainsString('<option value="Good"', $html);

        AclService::forgetUser();
        $this->actingAs($admin)->post(route('io.condition.store', $slug), [
            'assessment_date' => '2026-12-01', 'overall_rating' => 'Good',
        ])->assertSessionHasErrors('overall_rating');

        AclService::forgetUser();
        $this->actingAs($admin)->post(route('io.condition.store', $slug), [
            'assessment_date' => '2026-12-01', 'overall_rating' => 'critical', 'context' => 'loan_out',
            'damage_type' => ['pages_bloom'], 'damage_severity' => ['moderate'], 'damage_location' => ['verso'],
        ])->assertSessionHasNoErrors();
        $report = DB::table('condition_report')->where('information_object_id', $io)->orderByDesc('id')->first();
        $this->assertSame('critical', $report->overall_rating);
        $this->assertSame('pages_bloom', DB::table('condition_damage')->where('condition_report_id', $report->id)->value('damage_type'));
    }

    public function test_older_stored_rating_and_damage_still_show_a_label(): void
    {
        [$io] = $this->record();
        $reportId = (int) DB::table('condition_report')->insertGetId([
            'information_object_id' => $io, 'assessment_date' => '2026-01-01', 'overall_rating' => 'unacceptable', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('condition_damage')->insert(['condition_report_id' => $reportId, 'damage_type' => 'insect_damage', 'location' => 'overall', 'severity' => 'minor', 'created_at' => now()]);

        $this->actingAs($this->admin())->get(route('io.condition.show', $reportId))->assertOk()
            ->assertSee('Unacceptable')->assertSee('Insect Damage');
    }
}
