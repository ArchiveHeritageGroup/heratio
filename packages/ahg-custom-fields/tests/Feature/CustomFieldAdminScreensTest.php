<?php

/**
 * CustomFieldAdminScreensTest - every field, button and link on the three
 * custom field admin screens (QA tick list 13): list, add and edit.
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
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomFieldAdminScreensTest extends TestCase
{
    use DatabaseTransactions;

    private const FLAGS = ['is_required', 'is_active', 'is_repeatable', 'is_visible_edit', 'is_visible_public', 'include_in_export', 'is_searchable'];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('custom_field_definition')->update(['is_active' => 0]);   // only ours on the forms (rolled back)
        foreach (['oil' => 'Oil paint', 'ink' => 'Ink'] as $code => $label) {
            DB::table('ahg_dropdown')->insert(['taxonomy' => 'zz_cfa_medium', 'taxonomy_label' => 'ZZ CFA Medium', 'code' => $code, 'label' => $label, 'is_active' => 1]);
        }
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'cfa-'.$id, 'email' => uniqid('cfa-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");
        $this->admin = User::findOrFail($id);
    }

    private function web()
    {
        return $this->actingAs($this->admin)->withoutMiddleware(VerifyCsrfToken::class);
    }

    /** Every input of the definition form, filled with a distinct value. */
    private function full(string $suffix = ''): array
    {
        return [
            'field_label' => 'ZZ CFA Label'.$suffix, 'field_key' => 'zz_cfa_key'.$suffix, 'entity_type' => Cf::GALLERY,
            'field_type' => 'dropdown', 'dropdown_taxonomy' => 'zz_cfa_medium', 'help_text' => 'ZZ help'.$suffix,
            'default_value' => 'oil', 'validation_rule' => 'max:40', 'sort_order' => '7', 'field_group' => 'ZZ Group'.$suffix,
        ] + array_fill_keys(self::FLAGS, '1');
    }

    private function row(string $key): ?object
    {
        return DB::table('custom_field_definition')->where('field_key', $key)->first();
    }

    /** What the browser submits for #cf-definition-form. */
    private function formValues(string $html): array
    {
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $xp = new \DOMXPath($doc);
        $form = $xp->query('//form[@id="cf-definition-form"]')->item(0);
        $this->assertNotNull($form);
        $out = [];
        foreach ($xp->query('.//input|.//select|.//textarea', $form) as $el) {
            $name = $el->getAttribute('name');
            if ($name === '' || $name === '_token') {
                continue;
            }
            if ($el->nodeName === 'select') {
                $out[$name] = '';
                foreach ($el->getElementsByTagName('option') as $o) {
                    if ($o->hasAttribute('selected')) {
                        $out[$name] = $o->getAttribute('value');
                    }
                }
            } elseif ($el->nodeName === 'textarea') {
                $out[$name] = $el->textContent;
            } elseif ($el->getAttribute('type') === 'checkbox') {
                if ($el->hasAttribute('checked')) {
                    $out[$name] = $el->getAttribute('value');
                }
            } else {
                $out[$name] = $el->getAttribute('value');
            }
        }

        return $out;
    }

    private function selectValues(string $html, string $name): array
    {
        preg_match('#<select[^>]*name="'.preg_quote($name, '#').'"[^>]*>(.*?)</select>#s', $html, $m);
        preg_match_all('#<option value="([^"]*)"#', $m[1] ?? '', $o);

        return array_values(array_filter($o[1], fn ($v) => $v !== ''));
    }

    public function test_create_saves_every_field_and_the_list_shows_it(): void
    {
        $add = $this->web()->get(route('customFields.add'))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('customFields.save').'"', $add);
        $this->assertStringContainsString('Create Field', $add);
        $this->assertStringNotContainsString('name="id"', $add);
        foreach (['Back to List', 'Cancel'] as $text) {
            $this->assertMatchesRegularExpression('#href="'.preg_quote(route('customFields.index'), '#').'"[^>]*>(<i[^>]*></i>\s*)?'.$text.'#', $add);
        }

        $list = $this->web()->post(route('customFields.save'), $this->full())->assertRedirect(route('customFields.index'));
        $row = $this->row('zz_cfa_key');
        $this->assertNotNull($row);
        foreach ($this->full() as $col => $value) {
            $this->assertSame((string) $value, (string) $row->{$col}, $col);
        }

        // List: label, key, entity, type, group, flags, order, edit and delete for the row; notice once.
        $html = $this->web()->followingRedirects()->post(route('customFields.save'), $this->full('2'))->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'Custom field saved.'));
        foreach (['ZZ CFA Label2', 'zz_cfa_key2', 'Gallery artwork', 'dropdown', 'ZZ Group2'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $start = strpos($html, 'ZZ CFA Label2');
        $tr = substr($html, $start, strpos($html, '</tr>', $start) - $start);
        // The order cell holds the number and the move up / move down buttons.
        $this->assertMatchesRegularExpression('#<td class="text-nowrap">\s*7\s*<form#', substr($html, strrpos(substr($html, 0, $start), '<tr'), strpos($html, '</tr>', $start) - strrpos(substr($html, 0, $start), '<tr')));
        $this->assertSame(4, substr_count($tr, '>Yes</span>'), 'required, searchable, public and repeatable shown');
        $this->assertStringContainsString('href="'.route('customFields.edit', $this->row('zz_cfa_key2')->id).'"', $tr);
        $this->assertStringContainsString('action="'.route('customFields.delete', $this->row('zz_cfa_key2')->id).'"', $tr);
        $this->assertStringContainsString('href="'.route('customFields.add').'"', $html);
        $this->assertStringContainsString('href="'.route('customFields.export').'"', $html);
    }

    public function test_unticked_boxes_save_off_through_the_hidden_zero(): void
    {
        $data = array_merge($this->full(), array_fill_keys(self::FLAGS, '0'));   // hidden 0, box unticked
        $this->web()->post(route('customFields.save'), $data)->assertRedirect(route('customFields.index'));
        foreach (self::FLAGS as $flag) {
            $this->assertSame(0, (int) $this->row('zz_cfa_key')->{$flag}, $flag);
        }
    }

    public function test_edit_form_reloads_every_value_and_saves_each_change_alone(): void
    {
        $this->web()->post(route('customFields.save'), $this->full());
        $id = (int) $this->row('zz_cfa_key')->id;
        $html = $this->web()->get(route('customFields.edit', $id))->assertOk()->getContent();
        $this->assertStringContainsString('Update Field', $html);
        $loaded = $this->formValues($html);
        $this->assertSame((string) $id, $loaded['id']);
        foreach ($this->full() as $col => $value) {
            $this->assertSame((string) $value, (string) ($loaded[$col] ?? ''), 'reloaded '.$col);
        }

        $changes = [
            'field_label' => 'ZZ CFA Renamed', 'field_key' => 'zz_cfa_renamed', 'entity_type' => Cf::MUSEUM,
            'field_type' => 'multiselect', 'dropdown_taxonomy' => 'zz_cfa_medium2', 'help_text' => 'ZZ help changed',
            'default_value' => 'ink', 'validation_rule' => 'max:12', 'sort_order' => '3', 'field_group' => 'ZZ Group changed',
        ];
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'zz_cfa_medium2', 'taxonomy_label' => 'ZZ CFA Two', 'code' => 'x', 'label' => 'X', 'is_active' => 1]);
        foreach ($changes + array_fill_keys(self::FLAGS, null) as $col => $new) {
            $before = (array) DB::table('custom_field_definition')->where('id', $id)->first();
            $post = $this->formValues($this->web()->get(route('customFields.edit', $id))->getContent());
            if ($new === null) {   // a flag: untick the box, the hidden 0 is posted
                $post[$col] = '0';
                $expect = 0;
            } else {
                $post[$col] = $new;
                $expect = $new;
            }
            $this->web()->post(route('customFields.save'), $post)->assertRedirect(route('customFields.index'))->assertSessionHasNoErrors();
            $after = (array) DB::table('custom_field_definition')->where('id', $id)->first();
            $this->assertSame((string) $expect, (string) $after[$col], 'changed '.$col);
            unset($before[$col], $before['updated_at'], $after[$col], $after['updated_at']);
            $this->assertSame($before, $after, 'others kept when '.$col.' changed');
        }
        $this->assertSame(1, DB::table('custom_field_definition')->where('field_label', 'ZZ CFA Renamed')->count(), 'the hidden id updates, no new row');
    }

    public function test_clearing_optional_fields_saves_empty(): void
    {
        $this->web()->post(route('customFields.save'), array_merge($this->full(), ['field_type' => 'text']));
        $id = (int) $this->row('zz_cfa_key')->id;
        $post = array_merge($this->formValues($this->web()->get(route('customFields.edit', $id))->getContent()), [
            'field_key' => '', 'dropdown_taxonomy' => '', 'help_text' => '', 'default_value' => '', 'validation_rule' => '', 'sort_order' => '', 'field_group' => '',
        ]);
        $this->web()->post(route('customFields.save'), $post)->assertRedirect(route('customFields.index'))->assertSessionHasNoErrors();
        $row = DB::table('custom_field_definition')->where('id', $id)->first();
        foreach (['dropdown_taxonomy', 'help_text', 'default_value', 'validation_rule', 'field_group'] as $col) {
            $this->assertNull($row->{$col}, $col);
        }
        $this->assertSame(0, (int) $row->sort_order);
        // The key cannot be empty: a cleared key is made again from the label.
        $this->assertSame('zz_cfa_label', $row->field_key);
    }

    public function test_select_options_come_from_their_sources_once_each(): void
    {
        $svc = app(Cf::class);
        // A list whose rows carry two labels was offered twice.
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'zz_cfa_medium', 'taxonomy_label' => 'ZZ CFA Medium (old label)', 'code' => 'tempera', 'label' => 'Tempera', 'is_active' => 1]);
        $html = $this->web()->get(route('customFields.add'))->assertOk()->getContent();
        $this->assertSame(array_keys($svc->getEntityTypes()), $this->selectValues($html, 'entity_type'));
        $this->assertSame(array_keys($svc->getFieldTypes()), $this->selectValues($html, 'field_type'));
        $lists = $this->selectValues($html, 'dropdown_taxonomy');
        $this->assertSame(1, count(array_keys($lists, 'zz_cfa_medium', true)));
        $this->assertSame(count(array_unique($lists)), count($lists), 'no list offered twice');
        $this->assertSame(DB::table('ahg_dropdown')->where('is_active', 1)->distinct()->count('taxonomy'), count($lists));
    }

    public function test_settings_take_effect_on_the_gallery_form_and_page(): void
    {
        $make = fn (array $over) => $this->web()->post(route('customFields.save'), array_merge($this->full(), $over))->assertSessionHasNoErrors();
        $make(['field_key' => 'zz_shown', 'field_label' => 'ZZ Shown', 'field_type' => 'text', 'dropdown_taxonomy' => '', 'default_value' => 'ZZ default', 'is_required' => '0', 'is_repeatable' => '0']);
        $make(['field_key' => 'zz_repeat', 'field_label' => 'ZZ Repeat', 'field_type' => 'text', 'dropdown_taxonomy' => '', 'default_value' => '', 'is_required' => '0', 'is_repeatable' => '1', 'field_group' => '']);
        $make(['field_key' => 'zz_staff', 'field_label' => 'ZZ Staff only', 'field_type' => 'text', 'dropdown_taxonomy' => '', 'default_value' => '', 'is_required' => '0', 'is_repeatable' => '0', 'is_visible_public' => '0']);
        $make(['field_key' => 'zz_off', 'field_label' => 'ZZ Inactive', 'field_type' => 'text', 'dropdown_taxonomy' => '', 'is_required' => '0', 'is_active' => '0']);
        $make(['field_key' => 'zz_noedit', 'field_label' => 'ZZ Not on form', 'field_type' => 'text', 'dropdown_taxonomy' => '', 'is_required' => '0', 'is_visible_edit' => '0']);

        $add = $this->web()->get('/gallery/add')->assertOk()->getContent();
        $this->assertStringContainsString('<h3 class="h6 mt-2 mb-3">ZZ Group</h3>', $add, 'field group heading');
        $this->assertStringContainsString('<div class="form-text">ZZ help</div>', $add, 'help text');
        $this->assertStringContainsString('name="cf[zz_shown]" value="ZZ default"', $add, 'default value on a new record');
        $this->assertStringContainsString('name="cf[zz_repeat][]"', $add);
        $this->assertStringContainsString('data-cf-add>Add another', $add, 'repeatable');
        $this->assertStringNotContainsString('cf[zz_off]', $add, 'inactive field not offered');
        $this->assertStringNotContainsString('cf[zz_noedit]', $add, 'not shown on the edit form');

        // Validation rule max:40 refuses a longer value.
        $title = 'ZZ CFA '.uniqid();
        $this->web()->from('/gallery/add')->post('/gallery/store', ['title' => $title, Cf::FORM_MARKER => '1', 'cf' => ['zz_shown' => str_repeat('x', 41)]])
            ->assertSessionHasErrors('cf.zz_shown');
        $this->web()->post('/gallery/store', ['title' => $title, Cf::FORM_MARKER => '1', 'cf' => ['zz_shown' => 'ZZ one', 'zz_repeat' => ['ZZ r1', 'ZZ r2'], 'zz_staff' => 'ZZ secret']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $slug = (string) DB::table('slug')->where('object_id', $id)->value('slug');
        $this->assertStringNotContainsString('ZZ default', $this->web()->get('/gallery/'.$slug.'/edit')->getContent(), 'default only on new records');

        $staff = $this->web()->get('/gallery/'.$slug)->assertOk()->getContent();
        $this->assertStringContainsString('ZZ secret', $staff);
        DB::table('status')->updateOrInsert(['object_id' => $id, 'type_id' => 158], ['status_id' => 160]);   // published
        auth()->logout();
        \AhgCore\Services\AclService::forgetUser();
        $guest = $this->get('/gallery/'.$slug)->assertOk()->getContent();
        $this->assertStringContainsString('ZZ one', $guest);
        $this->assertStringNotContainsString('ZZ secret', $guest, 'not visible to the public');
    }

    public function test_delete_asks_first_and_removes_the_definition_and_its_values(): void
    {
        $this->web()->post(route('customFields.save'), $this->full());
        $id = (int) $this->row('zz_cfa_key')->id;
        DB::table('custom_field_value')->insert(['field_definition_id' => $id, 'object_id' => 1, 'value_text' => 'x']);
        $list = $this->web()->get(route('customFields.index'))->getContent();
        $this->assertMatchesRegularExpression('#action="'.preg_quote(route('customFields.delete', $id), '#').'".*?name="_method" value="DELETE".*?onclick="return confirm\(#s', $list);

        $html = $this->web()->followingRedirects()->delete(route('customFields.delete', $id))->assertOk()->getContent();
        $this->assertNull($this->row('zz_cfa_key'));
        $this->assertSame(0, DB::table('custom_field_value')->where('field_definition_id', $id)->count());
        $this->assertSame(1, substr_count($html, 'Custom field deleted.'));
        $this->assertStringNotContainsString('zz_cfa_key', $html);
    }

    public function test_export_downloads_the_listed_definitions(): void
    {
        $this->web()->post(route('customFields.save'), $this->full());
        $res = $this->web()->get(route('customFields.export'))->assertOk();
        $this->assertStringContainsString('attachment; filename="custom_fields_export.csv"', $res->headers->get('Content-Disposition'));
        $rows = array_map('str_getcsv', array_filter(explode("\n", preg_replace('/^\xEF\xBB\xBF/', '', $res->getContent()))));
        $header = array_shift($rows);
        $this->assertSame('field_key', $header[0]);
        $this->assertSame(DB::table('custom_field_definition')->count(), count($rows));
        $mine = array_values(array_filter($rows, fn ($r) => $r[0] === 'zz_cfa_key'))[0];
        $this->assertSame(['zz_cfa_key', 'ZZ CFA Label', 'dropdown', Cf::GALLERY, 'ZZ Group'], array_slice($mine, 0, 5));
    }

    public function test_a_refused_save_lists_each_error_once(): void
    {
        $html = $this->web()->from(route('customFields.add'))->followingRedirects()
            ->post(route('customFields.save'), ['field_label' => '', 'entity_type' => Cf::GALLERY, 'field_type' => 'text'])->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'The field label field is required.'));
    }
}
