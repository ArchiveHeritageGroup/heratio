<?php

namespace AhgForms\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * The template edit form renders select fields whatever shape their options
 * are stored in. Options saved as [{label, value}] objects (the default
 * record template's level of description) used to give a 500 error.
 */
class TemplateEditRenderTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    public function test_select_options_render_in_every_stored_shape(): void
    {
        $this->signInAsAdmin();
        $id = DB::table('ahg_form_template')->insertGetId(['name' => 'Option shapes ZQ', 'form_type' => 'information_object', 'is_default' => 0, 'is_system' => 0, 'is_active' => 1]);
        $shapes = [
            'objects_zq' => '[{"label": "Fonds", "value": "fonds"}, {"label": "Series", "value": "series"}]',
            'list_zq' => '["Good", "Fair"]',
            'map_zq' => '{"p": "Paper", "v": "Vellum"}',
        ];
        $order = 0;
        foreach ($shapes as $name => $json) {
            DB::table('ahg_form_field')->insert(['template_id' => $id, 'field_name' => $name, 'label' => $name, 'field_type' => 'select', 'options_json' => $json, 'sort_order' => ++$order]);
        }

        $this->get(route('forms.template.edit', ['entityType' => 'information_object', 'entityId' => 999999991, 'templateId' => $id]))
            ->assertOk()
            ->assertSee('<option value="fonds"', false)->assertSee('Series')
            ->assertSee('<option value="Good"', false)
            ->assertSee('<option value="v"', false)->assertSee('Vellum');
    }
}
