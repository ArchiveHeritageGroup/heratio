<?php

/**
 * A form assignment can be deleted from its list, and a system template
 * cannot be deleted even when the request is sent by hand.
 */

namespace AhgForms\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class FormDeletesTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private function template(int $system): int
    {
        return (int) DB::table('ahg_form_template')->insertGetId(['name' => 'Delete test ZQ', 'form_type' => 'accession', 'is_default' => 0, 'is_system' => $system, 'is_active' => 1]);
    }

    public function test_an_assignment_is_deleted_from_the_list(): void
    {
        DB::table('ahg_form_assignment')->delete();
        $keep = (int) DB::table('ahg_form_assignment')->insertGetId(['template_id' => $this->template(0), 'priority' => 200]);
        $gone = (int) DB::table('ahg_form_assignment')->insertGetId(['template_id' => $this->template(0), 'priority' => 1]);

        $this->post(route('forms.assignment.delete'), ['id' => $gone]);
        $this->assertTrue(DB::table('ahg_form_assignment')->where('id', $gone)->exists(), 'a guest is refused');

        $this->signInAsAdmin();
        $form = $this->formFromHtml($this->get(route('forms.assignments'))->assertOk()->getContent(), 'assignment/delete');
        $this->assertSame((string) $gone, $form['fields']['id']);
        $this->post($form['action'], $form['fields'])->assertRedirect(route('forms.assignments'));
        $this->assertSame([$keep], DB::table('ahg_form_assignment')->pluck('id')->all());
        $this->post($form['action'], $form['fields'])->assertSessionHasErrors('id');
    }

    public function test_a_system_template_is_not_deleted(): void
    {
        $this->signInAsAdmin();
        [$system, $own] = [$this->template(1), $this->template(0)];
        foreach ([$system, $own] as $id) {
            DB::table('ahg_form_field')->insert(['template_id' => $id, 'field_name' => 'title', 'field_type' => 'text', 'label' => 'Title', 'sort_order' => 1]);
        }

        $this->post(route('forms.post'), ['action' => 'delete', 'id' => $system])->assertSessionHas('error');
        $this->post(route('forms.post'), ['action' => 'delete', 'id' => $own])->assertSessionHas('notice');

        $this->assertSame([$system], DB::table('ahg_form_template')->whereIn('id', [$system, $own])->pluck('id')->all());
        $this->assertSame([$system], DB::table('ahg_form_field')->whereIn('template_id', [$system, $own])->pluck('template_id')->all());
    }
}
