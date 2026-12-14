<?php

/**
 * LabelTickListTest - the label template screens, barcode assign, scan and
 * storage container screens (docs/qa/tick-lists/08-ahg-label.md).
 *
 * Fixed with it (8 Dec 2026): page size, barcode source and QR target were
 * class constants shown as raw codes ("call_number"); they now come from the
 * Dropdown Manager (label_page_size, label_barcode_source, label_qr_target),
 * restricted to the codes the label code acts on. The template list did not
 * show the Repository setting or what the QR holds.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgLabel\Services\BarcodeService;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LabelTickListTest extends TestCase
{
    use DatabaseTransactions;

    private string $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = 'QA'.strtoupper(substr(uniqid(), -6));
    }

    private function as()
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'qa-label-'.$id, 'email' => uniqid('qa-label-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return $this->actingAs(User::findOrFail($id))->withoutMiddleware(VerifyCsrfToken::class);
    }

    private function form(array $over = []): array
    {
        return $over + [
            'name' => $this->u.' Sheet', 'page_size' => 'Letter', 'columns' => 4, 'rows' => 10, 'label_width_mm' => '50.80',
            'label_height_mm' => '25.40', 'margin_mm' => '12.50', 'gutter_mm' => '3.00', 'font_size_pt' => 11,
            'show_title' => '1', 'show_identifier' => '0', 'show_repository' => '1', 'show_barcode' => '1',
            'barcode_source' => 'call_number', 'show_qr' => '1', 'qr_target' => 'identifier', 'is_default' => '0',
        ];
    }

    private function record(string $title): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => 'QA-LBL-'.$id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        $slug = 'qa-lbl-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    private function box(string $name, ?int $recordId = null): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitPhysicalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('physical_object')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('physical_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-box-'.$id]);
        if ($recordId !== null) {
            $rel = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('relation')->insert(['id' => $rel, 'subject_id' => $id, 'object_id' => $recordId, 'type_id' => TermId::RELATION_HAS_PHYSICAL_OBJECT, 'source_culture' => 'en']);
        }

        return $id;
    }

    public function test_template_create_saves_every_field_and_the_list_and_form_show_it(): void
    {
        $as = $this->as();
        $html = $as->get(route('ahglabel.templates.create'))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('ahglabel.templates.store').'"', $html);
        $this->assertStringContainsString('href="'.route('ahglabel.templates.index').'"', $html, 'Cancel and breadcrumb');
        foreach (['show_title', 'show_identifier', 'show_repository', 'show_barcode', 'show_qr', 'is_default'] as $flag) {
            $this->assertStringContainsString('<input type="hidden" name="'.$flag.'" value="0">', $html, $flag);
        }
        $this->assertStringContainsString('>Call number</option>', $html, 'labels, not raw codes');
        $this->assertStringContainsString('>Same code as the barcode</option>', $html);

        $as->followingRedirects()->post(route('ahglabel.templates.store'), $this->form())->assertOk()->assertSee('Label template created.');
        $t = DB::table('label_template')->where('name', $this->u.' Sheet')->first();
        $this->assertSame(['Letter', 4, 10, 50.8, 25.4, 12.5, 3.0, 11, 1, 0, 1, 1, 'call_number', 1, 'identifier', 0], [
            $t->page_size, (int) $t->columns, (int) $t->rows, (float) $t->label_width_mm, (float) $t->label_height_mm, (float) $t->margin_mm,
            (float) $t->gutter_mm, (int) $t->font_size_pt, (int) $t->show_title, (int) $t->show_identifier, (int) $t->show_repository,
            (int) $t->show_barcode, $t->barcode_source, (int) $t->show_qr, $t->qr_target, (int) $t->is_default,
        ]);

        $list = $as->get(route('ahglabel.templates.index'))->assertOk()->getContent();
        foreach ([$this->u.' Sheet', 'Letter', '4 &times; 10', '50.8 &times; 25.4', 'repository', 'barcode: Call number', 'QR: Same code as the barcode'] as $text) {
            $this->assertStringContainsString($text, $list, $text);
        }
        $this->assertStringContainsString('href="'.route('ahglabel.templates.edit', $t->id).'"', $list);
        $this->assertStringContainsString('href="'.route('ahglabel.templates.create').'"', $list);

        // the edit screen is the same form, reloaded with every stored value
        $edit = $as->get(route('ahglabel.templates.edit', $t->id))->assertOk()->getContent();
        $this->assertStringContainsString('action="'.route('ahglabel.templates.update', $t->id).'"', $edit);
        $this->assertStringContainsString('value="'.$this->u.' Sheet"', $edit);
        foreach (['Letter', 'call_number'] as $code) {
            $this->assertMatchesRegularExpression('/<option value="'.$code.'"\s+selected/', $edit, $code);
        }
        $this->assertMatchesRegularExpression('/<option value="identifier"\s+selected>Same code/', $edit);
        foreach (['value="4"', 'value="10"', 'value="50.8"', 'value="25.4"', 'value="12.5"', 'value="3"', 'value="11"'] as $v) {
            $this->assertStringContainsString($v, $edit, $v);
        }
        $this->assertMatchesRegularExpression('/id="show_repository"\s+checked/', $edit);
        $this->assertDoesNotMatchRegularExpression('/id="show_identifier"\s+checked/', $edit);
    }

    public function test_template_update_default_and_delete(): void
    {
        $as = $this->as();
        $as->post(route('ahglabel.templates.store'), $this->form());
        $id = (int) DB::table('label_template')->where('name', $this->u.' Sheet')->value('id');

        $as->followingRedirects()->put(route('ahglabel.templates.update', $id), $this->form(['name' => $this->u.' Renamed', 'show_repository' => '0', 'is_default' => '1', 'page_size' => 'A4']))
            ->assertOk()->assertSee('Label template updated.');
        $t = DB::table('label_template')->where('id', $id)->first();
        $this->assertSame([$this->u.' Renamed', 0, 1, 'A4', 'call_number'], [$t->name, (int) $t->show_repository, (int) $t->is_default, $t->page_size, $t->barcode_source]);
        $this->assertSame(1, DB::table('label_template')->where('is_default', 1)->count(), 'only one default');

        // a code the label code has no behaviour for is refused
        $as->put(route('ahglabel.templates.update', $id), $this->form(['barcode_source' => 'title']))->assertSessionHasErrors('barcode_source');

        $list = $as->get(route('ahglabel.templates.index'))->getContent();
        $this->assertStringContainsString("confirm('Delete this template?')", $list);
        $as->followingRedirects()->delete(route('ahglabel.templates.destroy', $id))->assertOk()->assertSee('Label template deleted.')->assertDontSee($this->u.' Renamed');
        $this->assertFalse(DB::table('label_template')->where('id', $id)->exists());
    }

    public function test_template_option_labels_come_from_the_dropdown_manager(): void
    {
        DB::table('ahg_dropdown')->where('taxonomy', 'label_barcode_source')->where('code', 'isbn')->delete();
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'label_barcode_source', 'taxonomy_label' => 'Label barcode source', 'code' => 'isbn', 'label' => $this->u.' Book number', 'sort_order' => 5, 'is_active' => 1]);
        DB::table('ahg_dropdown')->where('taxonomy', 'label_page_size')->where('code', 'Letter')->delete();
        DB::table('ahg_dropdown')->insert(['taxonomy' => 'label_page_size', 'taxonomy_label' => 'Label page size', 'code' => 'Letter', 'label' => 'Letter', 'sort_order' => 20, 'is_active' => 0]);
        // a code the label code does not know is never offered
        DB::table('ahg_dropdown')->insertOrIgnore(['taxonomy' => 'label_page_size', 'taxonomy_label' => 'Label page size', 'code' => 'QA9', 'label' => 'QA9', 'sort_order' => 30, 'is_active' => 1]);

        $html = $this->as()->get(route('ahglabel.templates.create'))->assertOk()->getContent();
        $this->assertStringContainsString('>'.$this->u.' Book number</option>', $html);
        $this->assertStringNotContainsString('<option value="Letter"', $html, 'switched off in the Dropdown Manager');
        $this->assertStringNotContainsString('<option value="QA9"', $html);
        $this->assertStringContainsString('<option value="A4"', $html);
    }

    public function test_barcode_assign_saves_code_and_note(): void
    {
        [$id, $slug] = $this->record($this->u.' Assignable');
        $as = $this->as();
        $form = route('ahgspectrum.barcode-assign.form', ['slug' => $slug]);
        $html = $as->get($form)->assertOk()->getContent();
        $this->assertStringContainsString('name="object_id" value="'.$id.'"', $html);
        $this->assertStringContainsString('href="'.route('ahglabel.index', $slug).'"', $html, 'Back to the label');

        $as->followingRedirects()->post(route('ahgspectrum.barcode-assign'), ['object_id' => $id, 'barcode' => $this->u.'-STK', 'label' => $this->u.' sticker note'])
            ->assertOk()->assertSee('Barcode '.$this->u.'-STK assigned')->assertSee($this->u.'-STK')->assertSee($this->u.' sticker note');
        $row = DB::table('spectrum_object_barcode')->where('object_id', $id)->first();
        $this->assertSame([$this->u.'-STK', $this->u.' sticker note'], [$row->barcode, $row->label]);
        $as->post(route('ahgspectrum.barcode-assign'), ['object_id' => $id, 'barcode' => ''])->assertSessionHasErrors('barcode');
    }

    public function test_scan_screens_fields_and_go(): void
    {
        [$id, $slug] = $this->record($this->u.' Scannable');
        $as = $this->as();
        $as->get('/admin/spectrum/barcode/scan')->assertRedirect(route('ahglabel.scan'));
        $html = $as->get(route('ahglabel.scan'))->assertOk()->getContent();
        foreach (['name="code"', 'name="subject"', 'name="camera"', 'name="mode" id="modeMove" value="move"', 'name="mode" id="modeCheck" value="check"', 'name="open"', 'id="scanCamera"'] as $needle) {
            $this->assertStringContainsString($needle, $html, $needle);
        }
        $this->assertStringContainsString('action="'.route('ahglabel.scan.post').'"', $html);

        // Go: finds the record by identifier and offers it as the next subject
        $as->post(route('ahglabel.scan.post'), ['code' => 'QA-LBL-'.$id, 'mode' => 'check'])->assertOk()
            ->assertSee($this->u.' Scannable')->assertSee('value="record:'.$id.'"', false);
        // "Open the record page after scanning it" goes straight to the record
        $as->post(route('ahglabel.scan.post'), ['code' => 'QA-LBL-'.$id, 'open' => '1'])->assertRedirect(url('/'.$slug));
        $as->post(route('ahglabel.scan.post'), ['code' => ''])->assertSessionHasErrors('code');
        $as->post(route('ahglabel.scan.post'), ['code' => 'QA-LBL-'.$id, 'subject' => 'nonsense'])->assertSessionHasErrors('subject');
    }

    public function test_containers_list_show_and_labels(): void
    {
        [$rid, $slug] = $this->record($this->u.' In a box');
        $box = $this->box($this->u.' Box', $rid);
        $as = $this->as();

        $list = $as->get(route('ahglabel.containers'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('ahglabel.scan').'"', $list);
        $this->assertStringContainsString('action="'.route('ahglabel.container.labels').'"', $list);
        $this->assertStringContainsString('name="ids[]" value="'.$box.'"', $list);
        $this->assertStringContainsString('href="'.route('ahglabel.container', ['id' => $box]).'"', $list);

        $show = $as->get(route('ahglabel.container', ['id' => $box]))->assertOk()->getContent();
        $this->assertStringContainsString($this->u.' Box', $show);
        $this->assertStringContainsString('href="'.url('/'.$slug).'"', $show);
        $this->assertStringContainsString('href="'.route('ahglabel.containers').'"', $show);
        $as->get('/'.$slug)->assertOk();

        $labels = $as->post(route('ahglabel.container.labels'), ['ids' => [$box]])->assertOk()->getContent();
        $this->assertStringContainsString($this->u.' Box', $labels);
        $this->assertStringContainsString(BarcodeService::codeForBox($box), $labels);
        $as->post(route('ahglabel.container.labels'), ['ids' => []])->assertSessionHasErrors('ids');

        $loc = (int) DB::table('ahg_storage_location')->insertGetId(['name' => $this->u.' Shelf', 'slug' => 'qa-shelf-'.strtolower($this->u), 'location_type' => 'shelf', 'level' => 0, 'created_at' => now(), 'updated_at' => now()]);
        $as->get(route('ahglabel.location.labels', ['ids' => [$loc]]))->assertOk()->assertSee($this->u.' Shelf')->assertSee(BarcodeService::codeForLocation($loc));
    }
}
