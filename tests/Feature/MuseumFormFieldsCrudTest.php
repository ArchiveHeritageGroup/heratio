<?php

/**
 * MuseumFormFieldsCrudTest - every field on the museum add and edit form
 * (docs/qa/tick-lists/02-ahg-museum.md, S1 and S16) is proven one by one:
 *
 *   C   a value posted on create is stored (the edit form reloads it)
 *   R   it is shown on the record page
 *   U   a changed value saves and reloads
 *   U2  saving the form with another field changed keeps it
 *   D   clearing it saves empty
 *
 * plus the option source of every select. The record is made under the
 * Print template, the one template that shows every field (the edition
 * fields are hidden in the other thirteen).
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
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MuseumFormFieldsCrudTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    private array $refs = [];

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->withoutMiddleware([VerifyCsrfToken::class]);
        $this->admin = $this->makeAdmin();
        $this->refs = $this->references();
        // The ICIP select lists the cached vocabulary labels (filled on dev, empty here).
        foreach (['Open', 'Restricted', 'CulturallySensitive', 'GenderRestricted', 'AgeRestricted', 'DeceasedPersonsContent', 'SacredSecret'] as $c) {
            $uri = 'https://heratio.theahg.co.za/vocabulary/icip#'.$c;
            if (! DB::table('vocabulary_label_cache')->where('uri', $uri)->where('culture', 'en')->exists()) {
                DB::table('vocabulary_label_cache')->insert(['uri' => $uri, 'culture' => 'en', 'preferred_label' => 'QA '.$c, 'source_vocabulary' => 'icip']);
            }
        }
    }

    private function makeAdmin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'mff-'.$id, 'email' => uniqid('mff-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /** Ids the selects point at: actors, a repository, containers, watermarks, standards. */
    private function references(): array
    {
        $actor = function (string $name): int {
            $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
            DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
            DB::table('slug')->insert(['object_id' => $id, 'slug' => 'mff-actor-'.$id]);

            return $id;
        };
        $container = function (string $name): int {
            $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitPhysicalObject', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('physical_object')->insert(['id' => $id, 'source_culture' => 'en']);
            DB::table('physical_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name, 'location' => 'QA strongroom']);

            return $id;
        };
        $repos = DB::table('repository')->pluck('id')->all();
        if ($repos === []) {
            $this->markTestSkipped('no repository in the test database');
        }
        $wm = DB::table('watermark_type')->where('active', 1)->orderBy('id')->pluck('id')->all();
        $std = DB::table('term')->where('taxonomy_id', 70)->orderBy('id')->pluck('id')->all();
        $cw = DB::table('custom_watermark')->insertGetId([
            'object_id' => null, 'name' => 'QA global mark', 'filename' => 'qa.png', 'file_path' => '/tmp/qa.png',
            'position' => 'center', 'opacity' => 0.4, 'created_by' => $this->admin->id, 'active' => 1, 'created_at' => now(),
        ]);

        return [
            'creator1' => $actor('QA Sekoto, Gerard'), 'creator2' => $actor('QA Stern, Irma'),
            'repo1' => (int) $repos[0], 'repo2' => (int) ($repos[1] ?? $repos[0]),
            'box1' => $container('QA box one'), 'box2' => $container('QA box two'),
            'wm1' => (int) $wm[0], 'wm2' => (int) ($wm[1] ?? $wm[0]), 'cw' => (int) $cw,
            'std1' => (int) $std[0], 'std2' => (int) ($std[1] ?? $std[0]),
        ];
    }

    /**
     * name => [first value, changed value, may be cleared, text the record page shows for the first value (null: none)].
     * Selects show their Dropdown Manager label; the label is looked up from the code.
     */
    private function fields(): array
    {
        $r = $this->refs;

        return [
            'work_type' => ['QA vessel', 'QA jar', false, 'QA vessel'],
            'work_type_qualifier' => ['possibly', 'probably', true, 'label:museum_work_type_qualifier'],
            'components_count' => ['3 parts', '4 parts', true, '3 parts'],
            'object_number' => ['QA-MFF-001', 'QA-MFF-002', false, 'QA-MFF-001'],
            'title_type' => ['repository', 'descriptive', false, 'label:cco_title_type'],
            'title_language' => ['Afrikaans', 'isiZulu', true, 'Afrikaans'],
            'alternate_title' => ['QA alt title one', 'QA alt title two', true, 'QA alt title one'],
            'creator_display' => ['QA Gerard Sekoto (1913-1993)', 'QA Irma Stern', false, 'QA Gerard Sekoto (1913-1993)'],
            'creator' => [$r['creator1'], $r['creator2'], false, 'QA Sekoto, Gerard'],
            'creator_role' => ['printmaker', 'painter', false, 'printmaker'],
            'attribution_qualifier' => ['workshop_of', 'circle_of', true, 'label:cco_attribution_qualifier'],
            'creation_date_display' => ['ca. 1947', 'ca. 1950', false, 'ca. 1947'],
            'creation_date_earliest' => ['1945-01-01', '1946-01-01', true, '1945'],
            'creation_date_latest' => ['1949-12-31', '1951-12-31', true, '1949'],
            'creation_place' => ['QA Sophiatown', 'QA Paris', true, 'QA Sophiatown'],
            'culture' => ['QA Urban South African', 'QA Parisian', true, 'QA Urban South African'],
            'style' => ['QA Expressionist', 'QA Realist', true, 'QA Expressionist'],
            'period' => ['QA Mid-century', 'QA Interwar', true, 'QA Mid-century'],
            'school_group' => ['QA Polly Street', 'QA Amadlozi', true, 'QA Polly Street'],
            'dimensions_display' => ['QA 50 x 60 cm', 'QA 51 x 61 cm', false, 'QA 50 x 60 cm'],
            'height_value' => ['47.3', '48.1', true, '47.3'],
            'width_value' => ['61.7', '62.9', true, '61.7'],
            'depth_value' => ['2.9', '3.4', true, '2.9'],
            'weight_value' => ['1.5 kg', '1.7 kg', true, '1.5 kg'],
            'dimension_notes' => ['QA sight size', 'QA frame size', true, 'QA sight size'],
            'materials_display' => ['QA ink on paper', 'QA oil on board', false, 'QA ink on paper'],
            'materials' => ['QA ink', 'QA oil paint', true, 'QA ink'],
            'techniques' => ['QA linocut', 'QA etching', true, 'QA linocut'],
            'support' => ['QA wove paper', 'QA board', false, 'QA wove paper'],
            'subject_display' => ['QA township street scene', 'QA portrait', true, 'QA township street scene'],
            'subjects_depicted' => ['QA street; QA people', 'QA woman', true, 'QA street; QA people'],
            'iconography' => ['QA everyday life', 'QA motherhood', true, 'QA everyday life'],
            'named_subjects' => ['QA Sophiatown', 'QA Orlando', true, 'QA Sophiatown'],
            'inscriptions' => ['QA signed lower right', 'QA titled verso', true, 'QA signed lower right'],
            'signature' => ['QA G. Sekoto', 'QA I. Stern', true, 'QA G. Sekoto'],
            'marks' => ['QA collector stamp', 'QA dealer label', true, 'QA collector stamp'],
            'edition_number' => ['7', '8', true, '7'],
            'edition_size' => ['25', '30', true, '25'],
            'state' => ['QA second state', 'QA third state', true, 'QA second state'],
            'impression_quality' => ['very_good', 'fair', true, 'label:museum_impression_quality'],
            'description' => ['QA description of the print', 'QA changed description', true, 'QA description of the print'],
            'physical_description' => ['QA slight foxing', 'QA clean sheet', true, 'QA slight foxing'],
            'condition_summary' => ['good', 'fair', true, 'label:museum_condition_summary'],
            'condition_notes' => ['QA small tear top edge', 'QA tear repaired', true, 'QA small tear top edge'],
            'repository' => [$r['repo1'], $r['repo2'], false, null],
            'location_within_repository' => ['QA drawer 12', 'QA drawer 14', true, 'QA drawer 12'],
            'credit_line' => ['QA gift of the artist', 'QA purchased 1990', true, 'QA gift of the artist'],
            'related_works' => ['QA study for the oil', 'QA later version', true, 'QA study for the oil'],
            'relationship_type' => ['study_for', 'variant_of', true, 'label:museum_relationship_type'],
            'rights_statement' => ['QA in copyright', 'QA public domain', true, 'QA in copyright'],
            'copyright_holder' => ['QA Sekoto estate', 'QA Stern trust', true, 'QA Sekoto estate'],
            'reproduction_conditions' => ['QA ask first', 'QA free for study', true, 'QA ask first'],
            'icip_sensitivity' => ['https://heratio.theahg.co.za/vocabulary/icip#Open', 'https://heratio.theahg.co.za/vocabulary/icip#CulturallySensitive', true, null],
            // Item physical location (storage and access).
            'item_physical_object_id' => [$r['box1'], $r['box2'], true, 'QA box one'],
            'item_barcode' => ['QA-BC-0001', 'QA-BC-0002', true, 'QA-BC-0001'],
            'item_box_number' => ['QA-B7', 'QA-B8', true, 'QA-B7'],
            'item_folder_number' => ['QA-F3', 'QA-F4', true, 'QA-F3'],
            'item_shelf' => ['QA-S2', 'QA-S3', true, 'QA-S2'],
            'item_row' => ['QA-R1', 'QA-R2', true, 'QA-R1'],
            'item_position' => ['QA-P5', 'QA-P6', true, 'QA-P5'],
            'item_item_number' => ['QA-I9', 'QA-I10', true, 'QA-I9'],
            'item_extent_value' => ['2.50', '3.75', true, '2.50'],
            'item_extent_unit' => ['folders', 'boxes', true, 'label:physical_extent_unit'],
            'item_condition_status' => ['fair', 'poor', true, 'label:condition_rating'],
            'item_access_status' => ['restricted', 'offsite', true, 'label:physical_access_status'],
            'item_condition_notes' => ['QA corner bumped', 'QA corner repaired', true, 'QA corner bumped'],
            'item_location_notes' => ['QA moved for audit', 'QA back on shelf', true, 'QA moved for audit'],
            // Watermark settings (object_watermark_setting): settings, shown on the edit form only.
            'watermark_enabled' => ['1', null, true, null],
            'watermark_type_id' => [$r['wm1'], $r['wm2'], true, null],
            'custom_watermark_id' => [$r['cw'], null, true, null],
            'new_watermark_position' => ['top_left', 'bottom_right', false, null],
            'new_watermark_opacity' => ['60', '30', false, null],
            // Administration area.
            'displayStandard' => [$r['std1'], $r['std2'], false, null],
        ];
    }

    private function create(array $data): array
    {
        $title = 'QA museum fields '.uniqid();
        $this->actingAs($this->admin)
            ->post('/museum/store', ['template' => 'print', 'title' => $title, 'saveAnyway' => '1'] + $data)
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id, 'the record was created');

        return [$id, DB::table('slug')->where('object_id', $id)->value('slug'), $title];
    }

    /** The value a reloaded form holds for one control (select: the selected option). */
    private function formValue(string $html, string $name): ?string
    {
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $x = new \DOMXPath($dom);
        $node = $x->query('//*[@name="'.$name.'"]')->item(0);
        $this->assertNotNull($node, "the form has a control named {$name}");
        $tag = strtolower($node->nodeName);
        if ($tag === 'textarea') {
            return trim($node->textContent);
        }
        if ($tag === 'select') {
            $sel = $x->query('.//option[@selected]', $node)->item(0);

            return $sel ? $sel->getAttribute('value') : null;
        }
        if (in_array(strtolower($node->getAttribute('type')), ['checkbox', 'radio'], true)) {
            return $node->hasAttribute('checked') ? '1' : null;
        }

        return $node->getAttribute('value');
    }

    private function editHtml(string $slug): string
    {
        return $this->actingAs($this->admin)->get('/museum/'.$slug.'/edit')->assertOk()->getContent();
    }

    private function showText(string $spec, string $value): string
    {
        if (str_starts_with($spec, 'label:')) {
            $label = DB::table('ahg_dropdown')->where('taxonomy', substr($spec, 6))->where('code', $value)->value('label');

            return (string) ($label ?? $value);
        }

        return $spec;
    }

    private function normalise(string $name, $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (in_array($name, ['height_value', 'width_value', 'depth_value', 'item_extent_value'], true)) {
            return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        }

        return (string) $value;
    }

    private function assertReloads(string $html, array $expected, string $stage): void
    {
        foreach ($expected as $name => $value) {
            $this->assertSame(
                $this->normalise($name, $value),
                $this->normalise($name, $this->formValue($html, $name)),
                "{$stage}: {$name} reloads on the edit form"
            );
        }
    }

    /** C + R + U + U2 + D for every field, one record. */
    public function test_every_field_creates_shows_updates_keeps_and_clears(): void
    {
        $fields = $this->fields();
        $first = array_map(fn ($f) => $f[0], $fields);
        $first = array_filter($first, fn ($v) => $v !== null);

        // C: every first value is stored and reloads.
        [$id, $slug, $title] = $this->create($first);
        $this->assertReloads($this->editHtml($slug), $first, 'C');

        // R: the record page shows them.
        $show = $this->actingAs($this->admin)->get('/museum/'.$slug)->assertOk()->getContent();
        $missing = [];
        foreach ($fields as $name => [$v1, , , $spec]) {
            if ($spec !== null && ! str_contains($show, e($this->showText($spec, (string) $v1)))) {
                $missing[] = $name.' ('.$this->showText($spec, (string) $v1).')';
            }
        }
        $this->assertSame([], $missing, 'R: every field is shown on the record page');

        // U: every changed value saves and reloads (the whole form is posted, as the browser does).
        $second = [];
        foreach ($fields as $name => [$v1, $v2]) {
            $second[$name] = $v2;
        }
        $posted = array_filter($second, fn ($v) => $v !== null);
        $this->actingAs($this->admin)->put('/museum/'.$slug, ['template' => 'print', 'title' => $title, 'saveAnyway' => '1'] + $posted)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertReloads($this->editHtml($slug), $second, 'U');

        // U2: posting the form again with only the title changed keeps every value.
        $this->actingAs($this->admin)->put('/museum/'.$slug, ['template' => 'print', 'title' => $title.' renamed', 'saveAnyway' => '1'] + $posted)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($title.' renamed', DB::table('information_object_i18n')->where('id', $id)->value('title'));
        $this->assertReloads($this->editHtml($slug), $second, 'U2');

        // D: clearing each optional field saves it empty.
        $cleared = $posted;
        foreach ($fields as $name => [, , $clearable]) {
            if ($clearable) {
                $cleared[$name] = '';
            }
        }
        unset($cleared['watermark_enabled']); // an unticked box is not posted
        // One location field stays filled, so the location row is kept and each
        // other location field is seen cleared on it (all blank removes the row).
        $cleared['item_location_notes'] = $second['item_location_notes'];
        $this->actingAs($this->admin)->put('/museum/'.$slug, ['template' => 'print', 'title' => $title, 'saveAnyway' => '1'] + $cleared)
            ->assertRedirect()->assertSessionHasNoErrors();
        $html = $this->editHtml($slug);
        foreach ($fields as $name => [, , $clearable]) {
            if ($clearable && $name !== 'item_location_notes') {
                $this->assertNull($this->normalise($name, $this->formValue($html, $name)), "D: {$name} is empty after clearing");
            }
        }
        $this->assertSame(0, (int) DB::table('object_watermark_setting')->where('object_id', $id)->value('watermark_enabled'), 'D: unticking watermark saves off');

        $cleared['item_location_notes'] = '';
        $this->actingAs($this->admin)->put('/museum/'.$slug, ['template' => 'print', 'title' => $title, 'saveAnyway' => '1'] + $cleared)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNull($this->formValue($this->editHtml($slug), 'item_location_notes') ?: null, 'D: item_location_notes is empty after clearing');
        $this->assertFalse(DB::table('information_object_physical_location')->where('information_object_id', $id)->exists(), 'all location fields blank removes the row');
    }

    /** The "Additional fields" (custom fields of every type, one repeatable) on the museum form: C R U U2 D. */
    public function test_custom_fields_create_show_update_keep_and_clear(): void
    {
        DB::table('custom_field_definition')->update(['is_active' => 0]); // only ours (rolled back)
        foreach (['oil' => 'QA Oil paint', 'ink' => 'QA Ink', 'clay' => 'QA Clay'] as $code => $label) {
            DB::table('ahg_dropdown')->insert(['taxonomy' => 'qa_mff_medium', 'taxonomy_label' => 'QA medium', 'code' => $code, 'label' => $label, 'is_active' => 1]);
        }
        $types = ['text' => 1, 'textarea' => 0, 'number' => 0, 'date' => 0, 'boolean' => 0, 'dropdown' => 0, 'multiselect' => 0, 'url' => 0];
        $i = 0;
        foreach ($types as $type => $repeatable) {
            DB::table('custom_field_definition')->insert([
                'field_key' => 'qa_mff_'.$type, 'field_label' => 'QA MFF '.$type, 'field_type' => $type,
                'entity_type' => \AhgCustomFields\Services\CustomFieldService::MUSEUM, 'is_active' => 1, 'is_visible_edit' => 1,
                'is_visible_public' => 1, 'is_repeatable' => $repeatable, 'sort_order' => $i++,
                'dropdown_taxonomy' => in_array($type, ['dropdown', 'multiselect'], true) ? 'qa_mff_medium' : null,
            ]);
        }
        $v1 = ['qa_mff_text' => ['QA first copy', 'QA second copy'], 'qa_mff_textarea' => 'QA long note', 'qa_mff_number' => '12.5',
            'qa_mff_date' => '2024-03-15', 'qa_mff_boolean' => '1', 'qa_mff_dropdown' => 'oil', 'qa_mff_multiselect' => ['oil', 'ink'], 'qa_mff_url' => 'https://example.org/qa-one'];
        $v2 = ['qa_mff_text' => ['QA changed copy'], 'qa_mff_textarea' => 'QA changed note', 'qa_mff_number' => '7',
            'qa_mff_date' => '2025-01-02', 'qa_mff_boolean' => '0', 'qa_mff_dropdown' => 'clay', 'qa_mff_multiselect' => ['clay'], 'qa_mff_url' => 'https://example.org/qa-two'];
        $stored = fn (int $id) => app(\AhgCustomFields\Services\CustomFieldService::class)
            ->fieldsWithValues(\AhgCustomFields\Services\CustomFieldService::MUSEUM, $id)->pluck('value', 'field_key')->all();

        $add = $this->actingAs($this->admin)->get('/museum/add')->assertOk()->getContent();
        $this->assertStringContainsString('name="cf[qa_mff_text][]"', $add, 'the repeatable field posts a list');
        $this->assertStringContainsString('data-cf-add', $add, 'Add another is offered for the repeatable field');
        $this->assertStringContainsString('name="cf_present" value="1"', $add);

        [$id, $slug, $title] = $this->create(['cf_present' => '1', 'cf' => $v1] + $this->required());
        $s = $stored($id);
        $this->assertSame(['QA first copy', 'QA second copy'], $s['qa_mff_text'], 'C: both copies of the repeatable field');
        $this->assertSame('12.5', $s['qa_mff_number']);
        $this->assertSame(['oil', 'ink'], $s['qa_mff_multiselect']);
        $this->assertTrue($s['qa_mff_boolean']);
        $show = $this->actingAs($this->admin)->get('/museum/'.$slug)->assertOk()->getContent();
        foreach (['QA first copy', 'QA long note', '12.5', 'QA Oil paint', 'QA Oil paint; QA Ink', 'https://example.org/qa-one'] as $text) {
            $this->assertStringContainsString($text, $show, "R: {$text} on the record page");
        }
        $edit = $this->editHtml($slug);
        $this->assertStringContainsString('value="QA second copy"', $edit, 'U: the edit form reloads the values');
        $this->assertSame('oil', $this->formValue($edit, 'cf[qa_mff_dropdown]'));

        // U: changed values save.
        $put = fn (array $cf, array $extra = []) => $this->actingAs($this->admin)
            ->put('/museum/'.$slug, ['template' => 'print', 'title' => $title, 'saveAnyway' => '1', 'cf_present' => '1', 'cf' => $cf] + $extra + $this->required())
            ->assertRedirect()->assertSessionHasNoErrors();
        $put($v2);
        $s = $stored($id);
        $this->assertSame(['QA changed copy'], $s['qa_mff_text']);
        $this->assertSame('clay', $s['qa_mff_dropdown']);
        $this->assertFalse((bool) $s['qa_mff_boolean'], 'D: unticking saves off');
        $this->assertSame('https://example.org/qa-two', $s['qa_mff_url']);

        // U2: changing another field keeps them.
        $put($v2, ['style' => 'QA other field changed']);
        $this->assertSame($s, $stored($id));

        // D: clearing each saves empty.
        $put(['qa_mff_text' => [''], 'qa_mff_textarea' => '', 'qa_mff_number' => '', 'qa_mff_date' => '', 'qa_mff_dropdown' => '', 'qa_mff_multiselect' => [], 'qa_mff_url' => '']);
        foreach ($stored($id) as $key => $value) {
            $this->assertEmpty($value, "D: {$key} is empty after clearing");
        }
    }

    /** A new watermark image (PNG) is stored as a custom watermark and selected for the object. */
    public function test_new_watermark_image_upload_is_stored_and_selected(): void
    {
        $tmp = sys_get_temp_dir().'/mff-wm-'.uniqid();
        mkdir($tmp, 0777, true);
        config(['heratio.uploads_path' => $tmp]);
        $im = imagecreatetruecolor(20, 20);
        $png = $tmp.'/mark.png';
        imagepng($im, $png);
        $file = new \Illuminate\Http\UploadedFile($png, 'mark.png', 'image/png', null, true);

        [$id, $slug, $title] = $this->create($this->required());
        $this->actingAs($this->admin)->put('/museum/'.$slug, ['template' => 'print', 'title' => $title, 'saveAnyway' => '1',
            'watermark_enabled' => '1', 'watermark_type_id' => $this->refs['wm1'], 'new_watermark_name' => 'QA object mark',
            'new_watermark_file' => $file, 'new_watermark_position' => 'tile', 'new_watermark_opacity' => '55',
            'new_watermark_global' => '1', 'regenerate_watermark' => '1'] + $this->required())
            ->assertRedirect()->assertSessionHasNoErrors();

        $setting = DB::table('object_watermark_setting')->where('object_id', $id)->first();
        $custom = DB::table('custom_watermark')->where('id', $setting->custom_watermark_id)->first();
        $this->assertSame('QA object mark', $custom->name);
        $this->assertNull($custom->object_id, 'Make available globally: no owning object');
        $this->assertFileExists($custom->file_path);
        $this->assertNull($setting->watermark_type_id, 'an uploaded mark replaces the system pick');
        $this->assertSame('tile', $setting->position);
        $this->assertEquals(0.55, (float) $setting->opacity);
        $this->assertSame((string) $custom->id, $this->formValue($this->editHtml($slug), 'custom_watermark_id'), 'the edit form reloads the new mark');
        exec('rm -rf '.escapeshellarg($tmp));
    }

    /** Every select offers the values of the list it names. */
    public function test_select_options_come_from_their_sources(): void
    {
        $html = $this->actingAs($this->admin)->get('/museum/add?template=print')->assertOk()->getContent();
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $x = new \DOMXPath($dom);
        $options = function (string $name) use ($x): array {
            $out = [];
            foreach ($x->query('//select[@name="'.$name.'"]//option') as $o) {
                if ($o->getAttribute('value') !== '') {
                    $out[] = $o->getAttribute('value');
                }
            }
            sort($out);

            return $out;
        };
        $dropdown = function (string $taxonomy): array {
            $v = DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)->pluck('code')->map(fn ($c) => (string) $c)->all();
            sort($v);

            return $v;
        };
        foreach ([
            'work_type_qualifier' => 'museum_work_type_qualifier',
            'title_type' => 'cco_title_type',
            'attribution_qualifier' => 'cco_attribution_qualifier',
            'impression_quality' => 'museum_impression_quality',
            'condition_summary' => 'museum_condition_summary',
            'relationship_type' => 'museum_relationship_type',
            'item_extent_unit' => 'physical_extent_unit',
            'item_condition_status' => 'condition_rating',
            'item_access_status' => 'physical_access_status',
            'new_watermark_position' => 'watermark_position',
        ] as $name => $taxonomy) {
            $this->assertNotEmpty($dropdown($taxonomy), "{$taxonomy} has values");
            $this->assertSame($dropdown($taxonomy), $options($name), "{$name} offers the Dropdown Manager list {$taxonomy}");
        }

        $repos = DB::table('repository')->pluck('id')->map(fn ($v) => (string) $v)->sort()->values()->all();
        $this->assertSame($repos, array_values($options('repository')), 'repository lists the repositories');
        $this->assertContains((string) $this->refs['box1'], $options('item_physical_object_id'), 'storage container lists the containers');
        $wm = DB::table('watermark_type')->where('active', 1)->pluck('id')->map(fn ($v) => (string) $v)->sort()->values()->all();
        $this->assertSame($wm, array_values($options('watermark_type_id')), 'system watermark lists the active watermark types');
        $this->assertContains((string) $this->refs['cw'], $options('custom_watermark_id'), 'custom watermark lists the global marks');
        $std = DB::table('term')->where('taxonomy_id', 70)->pluck('id')->map(fn ($v) => (string) $v)->sort()->values()->all();
        $this->assertSame($std, array_values($options('displayStandard')), 'display standard lists taxonomy 70');
        $this->assertCount(7, $options('icip_sensitivity'), 'ICIP lists the seven sensitivity levels');
    }

    /** Ticking "new default for existing children" copies the display standard to the children. */
    public function test_display_standard_cascades_to_children_when_ticked(): void
    {
        [$id, $slug, $title] = $this->create(['displayStandard' => $this->refs['std1']] + $this->required());
        [$childId] = $this->create(['displayStandard' => $this->refs['std1'], 'parent_id' => $id] + $this->required());
        DB::table('information_object')->where('id', $childId)->update(['parent_id' => $id]);

        $this->actingAs($this->admin)->put('/museum/'.$slug, ['template' => 'print', 'title' => $title, 'saveAnyway' => '1', 'displayStandard' => $this->refs['std2']] + $this->required())
            ->assertRedirect();
        $this->assertSame($this->refs['std1'], (int) DB::table('information_object')->where('id', $childId)->value('display_standard_id'), 'unticked: the child keeps its standard');

        $this->actingAs($this->admin)->put('/museum/'.$slug, ['template' => 'print', 'title' => $title, 'saveAnyway' => '1', 'displayStandard' => $this->refs['std2'], 'displayStandardUpdateDescendants' => '1'] + $this->required())
            ->assertRedirect();
        $this->assertSame($this->refs['std2'], (int) DB::table('information_object')->where('id', $childId)->value('display_standard_id'), 'ticked: the child takes the new standard');
    }

    private function required(): array
    {
        return ['work_type' => 'QA print', 'object_number' => 'QA-'.uniqid(), 'repository' => $this->refs['repo1']];
    }
}
