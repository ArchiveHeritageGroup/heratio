<?php

/**
 * The form templates list shows the saved templates with their field counts
 * and filters by type. It used to be an empty placeholder table.
 */

namespace AhgForms\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FormTemplatesPageTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    public function test_templates_are_listed_with_field_counts_and_filtered_by_type(): void
    {
        $this->signInAsAdmin();
        $accession = DB::table('ahg_form_template')->insertGetId(['name' => 'Intake checklist ZQ', 'description' => 'Used at the loading bay', 'form_type' => 'accession', 'is_default' => 1, 'is_system' => 0, 'is_active' => 1]);
        $record = DB::table('ahg_form_template')->insertGetId(['name' => 'Quick item form ZQ', 'form_type' => 'information_object', 'is_default' => 0, 'is_system' => 1, 'is_active' => 0]);
        foreach (['box_number', 'received_by', 'condition'] as $f) {
            DB::table('ahg_form_field')->insert(['template_id' => $accession, 'field_name' => $f, 'label' => ucfirst($f)]);
        }

        $page = $this->get(route('forms.templates'))->assertOk()
            ->assertSee('Intake checklist ZQ')->assertSee('Used at the loading bay')->assertSee('Quick item form ZQ')
            ->assertSee(route('forms.builder', $accession), false)
            ->assertSee(route('forms.preview', $accession), false)
            ->assertSee(route('forms.template.export', $accession), false)
            ->assertDontSee('No records found.');
        $html = $page->getContent();
        $row = substr($html, strpos($html, 'Intake checklist ZQ'), 1500);
        $this->assertMatchesRegularExpression('#<td>\s*3\s*</td>#', $row, 'field count');
        $this->assertStringContainsString('Default', $row);

        $this->get(route('forms.templates', ['type' => 'accession']))->assertOk()
            ->assertSee('Intake checklist ZQ')->assertDontSee('Quick item form ZQ')
            ->assertSee('<option value="accession" selected', false);
        $this->assertNotNull($record);
    }
}
