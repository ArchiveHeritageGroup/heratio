<?php

/**
 * GalleryMuseumCustomFieldsTest - custom fields on the gallery and museum forms.
 *
 * Administrators define fields for "Gallery artwork" and "Museum object" at
 * Admin > Custom fields; the fields appear in their own section on the add
 * and edit forms, are saved and reloaded, shown on the record page, kept
 * when other fields are edited or a template hides other fields, and their
 * required flag is enforced. A save refused for missing template fields
 * reopens the collapsed sections that hold them.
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
use AhgCustomFields\Services\CustomFieldService as Cf;
use AhgCustomFields\Services\FormSections;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GalleryMuseumCustomFieldsTest extends TestCase
{
    use DatabaseTransactions;

    private const TAXONOMY = 'zz_cf_medium';

    /** One value per field type, as the form posts it. */
    private const VALUES = [
        'zz_text' => 'Acquired 2019',
        'zz_textarea' => "Line one\nLine two",
        'zz_number' => '12.5',
        'zz_date' => '2024-03-15',
        'zz_boolean' => '1',
        'zz_dropdown' => 'oil',
        'zz_multiselect' => ['oil', 'ink'],
        'zz_url' => 'https://example.org/artwork',
    ];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('custom_field_definition')->update(['is_active' => 0]);   // only ours count (rolled back)
        foreach (['oil' => 'Oil paint', 'ink' => 'Ink', 'clay' => 'Clay'] as $code => $label) {
            DB::table('ahg_dropdown')->insert(['taxonomy' => self::TAXONOMY, 'taxonomy_label' => 'ZZ Medium', 'code' => $code, 'label' => $label, 'is_active' => 1]);
        }
        $this->admin = $this->makeAdmin();
    }

    private function makeAdmin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'cfgm-'.$id, 'email' => uniqid('cfgm-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function web()
    {
        return $this->actingAs($this->admin)->withoutMiddleware(VerifyCsrfToken::class);
    }

    /** Define one field of every type for $entity through the admin screen. */
    private function defineAllTypes(string $entity): void
    {
        foreach (array_keys(self::VALUES) as $i => $key) {
            $type = substr($key, 3);
            $this->web()->post(route('customFields.save'), [
                'field_label' => 'ZZ '.ucfirst($type), 'field_key' => $key, 'field_type' => $type,
                'entity_type' => $entity, 'sort_order' => $i,
                'dropdown_taxonomy' => in_array($type, ['dropdown', 'multiselect'], true) ? self::TAXONOMY : null,
                'is_active' => 1, 'is_visible_edit' => 1, 'is_visible_public' => 1,
            ])->assertRedirect(route('customFields.index'))->assertSessionHasNoErrors();
        }
    }

    /** Create a record through the web form; returns [id, slug]. */
    private function createRecord(string $sector, array $extra = []): array
    {
        $title = 'ZZ CF '.$sector.' '.uniqid();
        $this->web()->post("/{$sector}/store", ['title' => $title, 'work_type' => 'painting'] + $extra)
            ->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id);

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug'), $title];
    }

    /** field_key => stored value for one record. */
    private function stored(string $entity, int $id): array
    {
        return app(Cf::class)->fieldsWithValues($entity, $id)->pluck('value', 'field_key')->all();
    }

    private function assertAllTypesStored(string $entity, int $id): void
    {
        $this->assertSame([
            'zz_text' => 'Acquired 2019',
            'zz_textarea' => "Line one\nLine two",
            'zz_number' => '12.5',
            'zz_date' => '2024-03-15',
            'zz_boolean' => true,
            'zz_dropdown' => 'oil',
            'zz_multiselect' => ['oil', 'ink'],
            'zz_url' => 'https://example.org/artwork',
        ], $this->stored($entity, $id));
    }

    public function test_admin_can_define_a_gallery_field_of_each_type(): void
    {
        $html = $this->web()->get(route('customFields.add'))->assertOk()->getContent();
        $this->assertStringContainsString('<option value="gallery_artwork"', $html);
        $this->assertStringContainsString('<option value="museum_object"', $html);

        $this->defineAllTypes(Cf::GALLERY);

        $types = DB::table('custom_field_definition')->where('entity_type', Cf::GALLERY)->where('is_active', 1)->pluck('field_type')->all();
        sort($types);
        $this->assertSame(['boolean', 'date', 'dropdown', 'multiselect', 'number', 'text', 'textarea', 'url'], $types);
        $this->assertStringContainsString('Gallery artwork', $this->web()->get(route('customFields.index'))->assertOk()->getContent());
    }

    public function test_gallery_round_trip_edit_form_and_show_page(): void
    {
        $this->defineAllTypes(Cf::GALLERY);

        $add = $this->web()->get('/gallery/add')->assertOk()->getContent();
        $this->assertStringContainsString('id="custom-fields-collapse"', $add);
        $this->assertStringContainsString('name="cf[zz_text]"', $add);

        [$id, $slug] = $this->createRecord('gallery', [Cf::FORM_MARKER => '1', 'cf' => self::VALUES]);
        $this->assertAllTypesStored(Cf::GALLERY, $id);

        $edit = $this->web()->get('/gallery/'.$slug.'/edit')->assertOk()->getContent();
        $this->assertStringContainsString('name="cf[zz_text]" value="Acquired 2019"', $edit);
        $this->assertStringContainsString('name="cf[zz_date]" value="2024-03-15"', $edit);
        $this->assertStringContainsString('name="cf[zz_boolean]" value="1" checked', $edit);
        $this->assertStringContainsString('<option value="oil" selected>Oil paint</option>', $edit);

        $show = $this->web()->get('/gallery/'.$slug)->assertOk()->getContent();
        $this->assertStringContainsString('id="customFieldsArea"', $show);
        foreach (['ZZ Text', 'Acquired 2019', 'Line one<br />', '12.5', '2024-03-15', 'Oil paint; Ink', 'href="https://example.org/artwork"'] as $needle) {
            $this->assertStringContainsString($needle, $show);
        }
    }

    public function test_museum_round_trip_and_fields_stay_with_their_record_type(): void
    {
        $this->defineAllTypes(Cf::MUSEUM);
        DB::table('custom_field_definition')->insert(['field_key' => 'zz_gallery_only', 'field_label' => 'ZZ Gallery only', 'field_type' => 'text', 'entity_type' => Cf::GALLERY, 'is_active' => 1]);

        $add = $this->web()->get('/museum/add')->assertOk()->getContent();
        $this->assertStringContainsString('name="cf[zz_url]"', $add);
        $this->assertStringNotContainsString('cf[zz_gallery_only]', $add);

        [$id, $slug] = $this->createRecord('museum', [Cf::FORM_MARKER => '1', 'cf' => self::VALUES]);
        $this->assertAllTypesStored(Cf::MUSEUM, $id);

        $this->assertStringContainsString('name="cf[zz_text]" value="Acquired 2019"', $this->web()->get('/museum/'.$slug.'/edit')->assertOk()->getContent());
        $show = $this->web()->get('/museum/'.$slug)->assertOk()->getContent();
        $this->assertStringContainsString('id="customFieldsArea"', $show);
        $this->assertStringContainsString('Oil paint; Ink', $show);
    }

    public function test_editing_other_fields_keeps_the_custom_values(): void
    {
        $this->defineAllTypes(Cf::GALLERY);
        [$id, $slug, $title] = $this->createRecord('gallery', [Cf::FORM_MARKER => '1', 'cf' => self::VALUES]);

        // The edit form posts the values it loaded along with a changed field.
        $this->web()->put('/gallery/'.$slug, ['title' => $title, 'work_type' => 'oil painting', Cf::FORM_MARKER => '1', 'cf' => self::VALUES])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertAllTypesStored(Cf::GALLERY, $id);
        $this->assertSame('oil painting', DB::table('museum_metadata')->where('object_id', $id)->value('work_type'));

        // A save without the custom fields section (API, import) leaves them alone.
        $this->web()->put('/gallery/'.$slug, ['title' => $title, 'work_type' => 'tempera'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertAllTypesStored(Cf::GALLERY, $id);

        // Emptying one field clears only that field.
        $this->web()->put('/gallery/'.$slug, ['title' => $title, Cf::FORM_MARKER => '1', 'cf' => ['zz_text' => ''] + self::VALUES])
            ->assertRedirect()->assertSessionHasNoErrors();
        $after = $this->stored(Cf::GALLERY, $id);
        $this->assertNull($after['zz_text']);
        $this->assertSame('https://example.org/artwork', $after['zz_url']);
    }

    public function test_a_template_that_hides_fields_does_not_touch_custom_fields(): void
    {
        $this->defineAllTypes(Cf::GALLERY);
        [$id, $slug, $title] = $this->createRecord('gallery', [Cf::FORM_MARKER => '1', 'cf' => self::VALUES]);

        // Natural specimen hides creator, style and signature; Save anyway.
        $this->web()->put('/gallery/'.$slug, ['title' => $title, 'template' => 'natural_specimen', 'saveAnyway' => '1', Cf::FORM_MARKER => '1', 'cf' => self::VALUES])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertAllTypesStored(Cf::GALLERY, $id);

        // The section is not a template field, so the template script never hides it.
        $edit = $this->web()->get('/gallery/'.$slug.'/edit')->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="template" value="natural_specimen">', $edit);
        $start = strpos($edit, 'id="customFieldsAccordion"');
        $this->assertNotFalse($start);
        $section = substr($edit, $start, strpos($edit, '</form>', $start) - $start);
        $this->assertStringNotContainsString('data-field=', $section);
        $this->assertStringContainsString('name="cf[zz_text]" value="Acquired 2019"', $section);
    }

    public function test_required_custom_fields_are_enforced(): void
    {
        DB::table('custom_field_definition')->insert(['field_key' => 'zz_required', 'field_label' => 'ZZ Accession source', 'field_type' => 'text', 'entity_type' => Cf::GALLERY, 'is_required' => 1, 'is_active' => 1]);
        DB::table('custom_field_definition')->insert(['field_key' => 'zz_required', 'field_label' => 'ZZ Accession source', 'field_type' => 'text', 'entity_type' => Cf::MUSEUM, 'is_required' => 1, 'is_active' => 1]);

        $title = 'ZZ CF required '.uniqid();
        $this->web()->from('/gallery/add')->post('/gallery/store', ['title' => $title, Cf::FORM_MARKER => '1', 'cf' => ['zz_required' => ' ']])
            ->assertRedirect('/gallery/add')->assertSessionHasErrors('cf.zz_required');
        $this->assertNull(DB::table('information_object_i18n')->where('title', $title)->value('id'));

        // The refused form reopens the custom fields section with the message.
        $html = $this->web()->from('/gallery/add')->followingRedirects()
            ->post('/gallery/store', ['title' => $title, Cf::FORM_MARKER => '1', 'cf' => ['zz_required' => '']])->getContent();
        $this->assertStringContainsString('id="custom-fields-collapse" class="accordion-collapse collapse show"', $html);
        $this->assertStringContainsString('ZZ Accession source is required.', $html);

        [$id, $slug, $mTitle] = $this->createRecord('museum', [Cf::FORM_MARKER => '1', 'cf' => ['zz_required' => 'Gift']]);
        $this->web()->from('/museum/'.$slug.'/edit')->put('/museum/'.$slug, ['title' => $mTitle, Cf::FORM_MARKER => '1', 'cf' => ['zz_required' => '']])
            ->assertSessionHasErrors('cf.zz_required');
        $this->assertSame('Gift', $this->stored(Cf::MUSEUM, $id)['zz_required']);
    }

    public function test_refused_template_save_opens_the_sections_with_missing_fields(): void
    {
        $html = $this->web()->from('/gallery/add')->followingRedirects()->post('/gallery/store', [
            'template' => 'print', 'title' => 'ZZ CF print '.uniqid(), 'work_type' => 'etching',
        ])->assertOk()->getContent();
        $this->assertStringContainsString('id="cco-template-errors"', $html);
        // Edition number and size live in the collapsed State/Edition section.
        $this->assertMatchesRegularExpression('/<div id="collapseStateEdition" class="accordion-collapse collapse show" '.FormSections::MARKER.'="1"/', $html);
        $this->assertMatchesRegularExpression('/data-bs-target="#collapseStateEdition" aria-expanded="true"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<div id="collapseStylesPeriods"[^>]*'.FormSections::MARKER.'/', $html);

        $html = $this->web()->from('/museum/add')->followingRedirects()->post('/museum/store', [
            'template' => 'painting', 'title' => 'ZZ CF painting '.uniqid(),
        ])->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div id="collapseMaterials" class="accordion-collapse collapse show" '.FormSections::MARKER.'="1"/', $html);
        $this->assertMatchesRegularExpression('/<div id="collapseMeasurements" class="accordion-collapse collapse show" '.FormSections::MARKER.'="1"/', $html);
    }

    public function test_form_sections_opens_only_panes_holding_the_fields(): void
    {
        $html = '<button class="accordion-button collapsed" data-bs-target="#a" aria-expanded="false">A</button>'
            .'<div id="a" class="accordion-collapse collapse"><div data-field="title_type"></div></div>'
            .'<button class="accordion-button collapsed" data-bs-target="#b" aria-expanded="false">B</button>'
            .'<div id="b" class="accordion-collapse collapse"><div data-field="title"></div></div>';

        $out = FormSections::openFor($html, ['title']);
        $this->assertStringContainsString('<div id="b" class="accordion-collapse collapse show" data-opened-for-errors="1">', $out);
        $this->assertStringContainsString('<div id="a" class="accordion-collapse collapse">', $out);
        $this->assertStringContainsString('data-bs-target="#b" aria-expanded="true"', $out);
        $this->assertStringContainsString('data-bs-target="#a" aria-expanded="false"', $out);
        $this->assertSame($html, FormSections::openFor($html, []));
    }
}
