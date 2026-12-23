<?php

namespace Tests\Feature;

use AhgWorkflow\Services\WorkflowService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1818: a workflow step is edited in place from the workflow edit
 * page, keeping its id so tasks and history stay linked to it.
 */
class WorkflowStepEditTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    public function test_a_step_is_edited_in_place_and_read_back(): void
    {
        $this->signInAsAdmin();
        $svc = app(WorkflowService::class);
        $wf = $svc->createWorkflow(['name' => 'QA step edit workflow']);
        $step = $svc->addStep($wf, ['name' => 'QA first look', 'step_type' => 'review', 'action_required' => 'approve_reject']);
        $svc->addStep($wf, ['name' => 'QA second look', 'step_type' => 'review', 'action_required' => 'approve_reject']);

        $html = $this->get(route('workflow.admin.edit', $wf))->assertOk()->getContent();
        $this->assertStringContainsString('id="step-'.$step.'"', $html, 'each step has its edit row');
        $form = $this->formFromHtml(substr($html, strpos($html, 'id="step-'.$step.'"')), '/step/'.$step.'/update', 'QA', true)['fields'];
        $this->assertSame('QA first look', $form['name'], 'the edit form is prefilled from the step');
        $this->assertSame('review', $form['step_type']);

        $form = array_merge($form, ['name' => 'QA curator sign-off', 'step_type' => 'sign_off', 'action_required' => 'acknowledge',
            'step_order' => '5', 'escalation_days' => '3', 'instructions' => 'Check the condition report first', 'is_optional' => '1']);
        unset($form['pool_enabled']);
        $this->post(route('workflow.admin.step.update', $step), $form)
            ->assertRedirect(route('workflow.admin.edit', $wf))->assertSessionHas('success');

        $row = DB::table('ahg_workflow_step')->where('id', $step)->first();
        $this->assertSame('QA curator sign-off', $row->name);
        $this->assertSame('sign_off', $row->step_type);
        $this->assertSame('acknowledge', $row->action_required);
        $this->assertSame(5, (int) $row->step_order);
        $this->assertSame(3, (int) $row->escalation_days);
        $this->assertSame('Check the condition report first', $row->instructions);
        $this->assertSame([1, 0, 1], [(int) $row->is_optional, (int) $row->pool_enabled, (int) $row->is_active]);
        $this->assertSame(2, DB::table('ahg_workflow_step')->where('workflow_id', $wf)->count(), 'edited in place, not re-added');

        // Validated like the add form: an unknown type is refused and nothing changes.
        $this->post(route('workflow.admin.step.update', $step), array_merge($form, ['step_type' => 'not_a_type', 'name' => 'QA changed']))
            ->assertSessionHasErrors('step_type');
        $this->assertSame('QA curator sign-off', DB::table('ahg_workflow_step')->where('id', $step)->value('name'));

        $this->get(route('workflow.admin.edit', $wf))->assertSee('QA curator sign-off');
        $this->post(route('workflow.admin.step.update', 999999999), $form)->assertNotFound();

        // The add form shares the same fields and still adds a step.
        $html = $this->get(route('workflow.admin.edit', $wf))->getContent();
        $add = $this->formFromHtml($html, '/'.$wf.'/step/add', 'QA', true)['fields'];
        $this->assertSame(['', 'review', 'approve_reject', 'step-new'], [$add['name'], $add['step_type'], $add['action_required'], $add['_form']]);
        $this->post(route('workflow.admin.step.add', $wf), array_merge($add, ['name' => 'QA third look']))->assertSessionHas('success');
        $this->assertSame(3, DB::table('ahg_workflow_step')->where('workflow_id', $wf)->count());
    }
}
