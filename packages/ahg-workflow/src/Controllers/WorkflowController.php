<?php

/**
 * WorkflowController - Controller for Heratio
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

namespace AhgWorkflow\Controllers;

use AhgWorkflow\Services\SpectrumComplianceService;
use AhgWorkflow\Services\SpectrumProcedureCatalog;
use AhgWorkflow\Services\WorkflowDiagramService;
use AhgWorkflow\Services\WorkflowBulkService;
use AhgWorkflow\Services\WorkflowEdgeService;
use AhgWorkflow\Services\WorkflowService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkflowController extends Controller
{
    protected WorkflowService $service;

    public function __construct(WorkflowService $service)
    {
        $this->service = $service;
    }

    /**
     * Workflow dashboard with stats, tasks, and recent activity.
     */
    public function dashboard()
    {
        $userId = auth()->id();
        $stats = $this->service->getStats($userId);
        $myTasks = $this->service->getMyTasks($userId);
        $poolTasks = $this->service->getPoolTasks($userId);
        $recentHistory = $this->service->getHistory(20);

        return view('ahg-workflow::dashboard', [
            'stats' => $stats,
            'myTasks' => $myTasks,
            'poolTasks' => $poolTasks,
            'recentHistory' => $recentHistory,
        ]);
    }

    /**
     * My tasks with optional status filter.
     */
    public function myTasks(Request $request)
    {
        $userId = auth()->id();
        $status = $request->get('status');
        $tasks = $this->service->getMyTasks($userId, $status);

        return view('ahg-workflow::my-tasks', [
            'tasks' => $tasks,
            'currentStatus' => $status,
        ]);
    }

    /**
     * Pool tasks available to claim.
     */
    public function pool()
    {
        $userId = auth()->id();
        $tasks = $this->service->getPoolTasks($userId);

        return view('ahg-workflow::pool', [
            'tasks' => $tasks,
        ]);
    }

    /**
     * View a single task with full details.
     */
    public function viewTask(int $id)
    {
        $task = $this->service->getTask($id);

        if (! $task) {
            abort(404, 'Task not found');
        }

        return view('ahg-workflow::view-task', [
            'task' => $task,
        ]);
    }

    /**
     * Claim a task.
     */
    public function claimTask(int $id)
    {
        $userId = auth()->id();
        $result = $this->service->claimTask($id, $userId);

        if ($result) {
            return redirect()->route('workflow.task', $id)->with('success', __('Task claimed successfully.'));
        }

        return redirect()->route('workflow.pool')->with('error', __('Unable to claim task. It may have already been claimed.'));
    }

    /**
     * Release a task back to the pool.
     */
    public function releaseTask(Request $request, int $id)
    {
        $userId = auth()->id();
        $comment = $request->input('comment');
        $result = $this->service->releaseTask($id, $userId, $comment);

        if ($result) {
            return redirect()->route('workflow.pool')->with('success', __('Task released back to pool.'));
        }

        return redirect()->route('workflow.task', $id)->with('error', __('Unable to release task.'));
    }

    /**
     * Approve a task.
     */
    public function approveTask(Request $request, int $id)
    {
        $request->validate([
            'comment' => 'nullable|string|max:5000',
        ]);

        $userId = auth()->id();
        $result = $this->service->approveTask($id, $userId, $request->input('comment'));

        if ($result) {
            // Spectrum Phase C2 - apply cross-procedure chain rules
            try {
                $svc = new SpectrumComplianceService;
                $chain = $svc->applyChainOnTaskApproved($id);
                if (($chain['spawned'] ?? 0) > 0) {
                    return redirect()->route('workflow.my-tasks')->with('success', __('Task approved. The collections procedure chain started downstream tasks: :count.', ['count' => $chain['spawned']]));
                }
            } catch (\Throwable $e) {
                // chain spawn is best-effort - don't block approval
            }

            return redirect()->route('workflow.my-tasks')->with('success', __('Task approved successfully.'));
        }

        return redirect()->route('workflow.task', $id)->with('error', __('Unable to approve task.'));
    }

    /**
     * Reject a task.
     */
    public function rejectTask(Request $request, int $id)
    {
        $request->validate([
            'comment' => 'required|string|max:5000',
        ]);

        $userId = auth()->id();
        $result = $this->service->rejectTask($id, $userId, $request->input('comment'));

        if ($result) {
            return redirect()->route('workflow.my-tasks')->with('success', __('Task rejected.'));
        }

        return redirect()->route('workflow.task', $id)->with('error', __('Unable to reject task.'));
    }

    /**
     * Activity log / history.
     */
    public function history()
    {
        $history = $this->service->getHistory(200);

        return view('ahg-workflow::history', [
            'history' => $history,
        ]);
    }

    /**
     * Queue overview.
     */
    public function queues()
    {
        $queues = $this->service->getQueues();

        return view('ahg-workflow::queues', [
            'queues' => $queues,
        ]);
    }

    /**
     * Overdue tasks.
     */
    public function overdue(Request $request)
    {
        $userId = $request->get('user_id');
        $queueId = $request->get('queue_id');
        $tasks = $this->service->getOverdueTasks($userId ? (int) $userId : null, $queueId ? (int) $queueId : null);

        return view('ahg-workflow::overdue', [
            'tasks' => $tasks,
            'filterUserId' => $userId,
            'filterQueueId' => $queueId,
        ]);
    }

    /**
     * Admin: list workflows.
     */
    public function admin(Request $request)
    {
        // Spectrum#A - optional filter to find workflows for a given procedure
        $spectrumFilter = $request->query('spectrum');
        if ($spectrumFilter !== null) {
            $spectrumFilter = SpectrumProcedureCatalog::normalize($spectrumFilter);   // null if invalid
        }

        $workflows = $this->service->getWorkflows($spectrumFilter);

        return view('ahg-workflow::admin', [
            'workflows' => $workflows,
            'workflowRequiredForPublish' => $this->service->isWorkflowRequiredForPublish(),
            'spectrumProcedures' => SpectrumProcedureCatalog::all(),
            'spectrumFilter' => $spectrumFilter,
        ]);
    }

    /**
     * Save workflow settings (e.g. require approval before publish).
     */
    public function saveSettings(Request $request)
    {
        $enabled = $request->has('workflow_required_for_publish') ? '1' : '0';

        DB::table('ahg_settings')->updateOrInsert(
            ['setting_key' => 'workflow_required_for_publish'],
            ['setting_value' => $enabled, 'setting_group' => 'workflow']
        );

        return redirect()->route('workflow.admin')->with('success', __('Workflow settings saved.'));
    }

    /**
     * Admin: create workflow (GET/POST).
     */
    public function createWorkflow(Request $request)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'scope_type' => 'required|string|max:50',
                'trigger_event' => 'required|string|max:50',
                'applies_to' => 'required|string|max:50',
            ]);

            $data = $request->only([
                'name', 'description', 'scope_type', 'scope_id', 'trigger_event',
                'applies_to', 'is_active', 'is_default', 'require_all_steps',
                'allow_parallel', 'auto_archive_days', 'notification_enabled',
            ]);
            $data['is_active'] = $request->has('is_active') ? 1 : 0;
            $data['is_default'] = $request->has('is_default') ? 1 : 0;
            $data['require_all_steps'] = $request->has('require_all_steps') ? 1 : 0;
            $data['allow_parallel'] = $request->has('allow_parallel') ? 1 : 0;
            $data['notification_enabled'] = $request->has('notification_enabled') ? 1 : 0;
            $data['created_by'] = auth()->id();

            $id = $this->service->createWorkflow($data);

            return redirect()->route('workflow.admin.edit', $id)->with('success', __('Workflow created. Now add steps.'));
        }

        return view('ahg-workflow::create-workflow');
    }

    /**
     * Admin: edit workflow (GET/POST) with steps.
     */
    public function editWorkflow(Request $request, int $id)
    {
        $workflow = $this->service->getWorkflow($id);

        if (! $workflow) {
            abort(404, 'Workflow not found');
        }

        if ($request->isMethod('post')) {
            $request->validate([
                'name' => 'required|string|max:255',
                'description' => 'nullable|string',
                'scope_type' => 'required|string|max:50',
                'trigger_event' => 'required|string|max:50',
                'applies_to' => 'required|string|max:50',
            ]);

            $data = $request->only([
                'name', 'description', 'scope_type', 'scope_id', 'trigger_event',
                'applies_to', 'auto_archive_days', 'spectrum_procedure',
            ]);
            $data['is_active'] = $request->has('is_active') ? 1 : 0;
            $data['is_default'] = $request->has('is_default') ? 1 : 0;
            $data['require_all_steps'] = $request->has('require_all_steps') ? 1 : 0;
            $data['allow_parallel'] = $request->has('allow_parallel') ? 1 : 0;
            $data['notification_enabled'] = $request->has('notification_enabled') ? 1 : 0;

            $this->service->updateWorkflow($id, $data);

            return redirect()->route('workflow.admin.edit', $id)->with('success', __('Workflow updated.'));
        }

        return view('ahg-workflow::edit-workflow', [
            'workflow' => $workflow,
            'spectrumProcedures' => SpectrumProcedureCatalog::all(),
            'stepTypeOptions' => \AhgCore\Support\DropdownOptions::resolve('workflow_step_type', []),
            'actionRequiredOptions' => \AhgCore\Support\DropdownOptions::resolve('workflow_step_action_required', []),
        ]);
    }

    /**
     * heratio#143 Phase 1 - read-only visual diagram of a workflow.
     */
    public function diagram(int $id)
    {
        $workflow = $this->service->getWorkflow($id);
        if (! $workflow) {
            abort(404, 'Workflow not found');
        }

        $svc = new WorkflowDiagramService;

        return view('ahg-workflow::diagram', [
            'workflow' => $workflow,
            'svg' => $svc->render((int) $id),
            'fallback' => $svc->textFallback((int) $id),
            'spectrumLabel' => SpectrumProcedureCatalog::label($workflow->spectrum_procedure ?? null),
        ]);
    }

    /**
     * Spectrum#B - install (or re-install) the Spectrum 5.1 procedure pack via
     * the Artisan command. Idempotent default; --overwrite is opt-in via
     * the form checkbox.
     */
    public function installSpectrumPack(Request $request)
    {
        $overwrite = $request->boolean('overwrite');
        $args = [];
        if ($overwrite) {
            $args['--overwrite'] = true;
        }

        try {
            \Illuminate\Support\Facades\Artisan::call('workflow:seed-spectrum', $args);
            $output = \Illuminate\Support\Facades\Artisan::output();

            return redirect()->route('workflow.admin')->with('success', __('Collections procedure pack installed. :output', ['output' => trim(strrchr($output, "\n") ?: $output)]));
        } catch (\Throwable $e) {
            return redirect()->route('workflow.admin')->with('error', __('Install failed: :error', ['error' => $e->getMessage()]));
        }
    }

    /**
     * heratio#143 Phase 3 - drag-drop designer canvas.
     */
    public function designer(int $id)
    {
        $workflow = $this->service->getWorkflow($id);
        if (! $workflow) {
            abort(404, 'Workflow not found');
        }

        $steps = DB::table('ahg_workflow_step')
            ->where('workflow_id', $id)
            ->orderBy('step_order')
            ->orderBy('id')
            ->get(['id', 'name', 'step_order', 'step_type', 'is_optional']);

        $edges = (new WorkflowEdgeService)->getEdges($id);

        return view('ahg-workflow::designer', [
            'workflow' => $workflow,
            'steps' => $steps,
            'edges' => $edges,
        ]);
    }

    /**
     * heratio#143 Phase 3 - AJAX save endpoint. Replaces ALL edges for a
     * workflow with the supplied set, after DAG validation.
     */
    public function designerSave(Request $request, int $id)
    {
        $workflow = $this->service->getWorkflow($id);
        if (! $workflow) {
            return response()->json(['ok' => false, 'errors' => ['Workflow not found.']], 404);
        }

        $raw = $request->input('edges', []);
        if (! is_array($raw)) {
            return response()->json(['ok' => false, 'errors' => ['edges must be an array.']], 422);
        }

        $edges = [];
        foreach ($raw as $e) {
            if (! is_array($e)) {
                continue;
            }
            $edges[] = [
                'from_step_id' => (int) ($e['from_step_id'] ?? 0),
                'to_step_id' => (int) ($e['to_step_id'] ?? 0),
                'condition_expr' => isset($e['condition_expr']) ? (string) $e['condition_expr'] : null,
            ];
        }

        $result = (new WorkflowEdgeService)->replaceEdges($id, $edges);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    /**
     * heratio#143 Phase 2 - task progress overlay on the workflow diagram.
     */
    public function taskDiagram(int $taskId)
    {
        $task = $this->service->getTask($taskId);
        if (! $task) {
            abort(404, 'Task not found');
        }

        $svc = new WorkflowDiagramService;
        $payload = $svc->renderForTask($taskId);
        $workflow = $this->service->getWorkflow((int) $task->workflow_id);

        return view('ahg-workflow::task-diagram', [
            'task' => $task,
            'workflow' => $workflow,
            'svg' => $payload['svg'],
            'statusMap' => $payload['statusMap'],
            'fallback' => $svc->textFallback((int) $task->workflow_id),
            'spectrumLabel' => SpectrumProcedureCatalog::label($workflow->spectrum_procedure ?? null),
        ]);
    }

    /**
     * Admin: delete workflow.
     */
    public function deleteWorkflow(int $id)
    {
        $this->service->deleteWorkflow($id);

        return redirect()->route('workflow.admin')->with('success', __('Workflow deleted.'));
    }

    /**
     * Admin: add step to a workflow.
     */
    public function addStep(Request $request, int $workflowId)
    {
        abort_unless($this->service->getWorkflow($workflowId), 404, 'Workflow not found');
        $this->service->addStep($workflowId, $this->stepInput($request));

        return redirect()->route('workflow.admin.edit', $workflowId)->with('success', __('Step added.'));
    }

    /**
     * Admin: edit a step in place, keeping its id so task history stays linked (heratio#1818).
     */
    public function updateStep(Request $request, int $id)
    {
        $step = DB::table('ahg_workflow_step')->where('id', $id)->first();
        abort_unless($step, 404, 'Step not found');

        $data = $this->stepInput($request, $step);
        $this->service->updateStep($id, $data);
        \AhgCore\Support\AuditLog::captureMutation($id, 'ahg_workflow_step', 'update', ['data' => array_diff_assoc(array_map('strval', array_map(fn ($x) => $x ?? '', $data)), array_map('strval', array_map(fn ($x) => $x ?? '', (array) $step)))]);

        return redirect()->route('workflow.admin.edit', $step->workflow_id)->with('success', __('Step updated.'));
    }

    /**
     * Validated step fields from the add or edit form. A value no longer in the
     * Dropdown Manager is still accepted when the step already holds it.
     */
    private function stepInput(Request $request, ?object $step = null): array
    {
        $types = array_keys(\AhgCore\Support\DropdownOptions::resolve('workflow_step_type', []));
        $actions = array_keys(\AhgCore\Support\DropdownOptions::resolve('workflow_step_action_required', []));
        if ($step) {
            $types[] = $step->step_type;
            $actions[] = $step->action_required;
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:5000',
            'step_order' => 'nullable|integer|min:1|max:999',
            'step_type' => ['required', 'string', 'max:50', \Illuminate\Validation\Rule::in($types)],
            'action_required' => ['required', 'string', 'max:50', \Illuminate\Validation\Rule::in($actions)],
            'escalation_days' => 'nullable|integer|min:0|max:365',
            'instructions' => 'nullable|string|max:5000',
        ]);
        if ($step && ($data['step_order'] ?? null) === null) {
            unset($data['step_order']);
        }
        $data['pool_enabled'] = $request->has('pool_enabled') ? 1 : 0;
        $data['is_optional'] = $request->has('is_optional') ? 1 : 0;
        $data['is_active'] = $request->has('is_active') ? 1 : 0;

        return $data;
    }

    /**
     * Admin: delete step.
     */
    public function deleteStep(int $id)
    {
        $step = \Illuminate\Support\Facades\DB::table('ahg_workflow_step')->where('id', $id)->first();

        if (! $step) {
            abort(404, 'Step not found');
        }

        $this->service->deleteStep($id);

        return redirect()->route('workflow.admin.edit', $step->workflow_id)->with('success', __('Step deleted.'));
    }

    /**
     * Publish readiness: evaluate gates for an object.
     */
    public function publishReadiness(int $objectId)
    {
        $evaluation = $this->service->evaluateGates($objectId);

        if (! $evaluation['object']) {
            abort(404, 'Object not found');
        }

        return view('ahg-workflow::publish-readiness', [
            'evaluation' => $evaluation,
            'objectId' => $objectId,
        ]);
    }

    /**
     * Admin: list gate rules.
     */
    public function gateAdmin()
    {
        $rules = $this->service->getGateRules();

        return view('ahg-workflow::gate-admin', [
            'rules' => $rules,
        ]);
    }

    /**
     * Admin: edit/create gate rule (GET/POST).
     */
    public function gateRuleEdit(Request $request, ?int $id = null)
    {
        $rule = $id ? $this->service->getGateRule($id) : null;

        if ($request->isMethod('post')) {
            $request->validate([
                'name' => 'required|string|max:255',
                'rule_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(WorkflowService::GATE_RULE_TYPES))],
                'error_message' => 'required|string|max:500',
                'severity' => 'required|string|max:50',
            ]);

            $data = $request->only([
                'name', 'rule_type', 'entity_type', 'level_of_description_id',
                'material_type', 'repository_id', 'field_name', 'rule_config',
                'error_message', 'severity', 'sort_order',
            ]);
            $data['is_active'] = $request->has('is_active') ? 1 : 0;

            $savedId = $this->service->saveGateRule($data, $id);

            return redirect()->route('workflow.gates.admin')->with('success', $id ? 'Gate rule updated.' : 'Gate rule created.');
        }

        return view('ahg-workflow::gate-edit', [
            'rule' => $rule,
        ]);
    }

    /**
     * Admin: delete gate rule.
     */
    public function deleteGateRule(int $id)
    {
        $this->service->deleteGateRule($id);

        return redirect()->route('workflow.gates.admin')->with('success', __('Gate rule deleted.'));
    }

    public function addStepForm(Request $request, int $workflowId)
    {
        return view('ahg-workflow::add-step', ['record' => (object) []]);
    }

    public function bulkPreview(Request $request)
    {
        // Pending/in-progress tasks selectable for a bulk operation.
        $rows = DB::table('ahg_workflow_task as t')
            ->leftJoin('ahg_workflow as w', 'w.id', '=', 't.workflow_id')
            ->whereIn('t.status', ['pending', 'in_progress', 'claimed', 'submitted'])
            ->orderByDesc('t.created_at')
            ->limit(500)
            ->get(['t.id', 't.object_id', 't.object_type', 't.status', 't.priority', 't.assigned_to', 'w.name as workflow_name']);

        return view('ahg-workflow::bulk-preview', ['rows' => $rows]);
    }

    /**
     * Bulk operations (#1134, PSIS parity). Each accepts JSON
     * { task_ids: [int], ... } and returns the per-task success/failed report.
     */
    public function bulkTransition(Request $request)
    {
        $data = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'integer',
            'action' => 'required|string|in:approve,reject,cancel',
            'comment' => 'nullable|string|max:2000',
        ]);

        return response()->json((new WorkflowBulkService)->bulkTransition(
            $data['task_ids'], $data['action'], (int) auth()->id(), $data['comment'] ?? null
        ));
    }

    public function bulkAssign(Request $request)
    {
        $data = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'integer',
            'target_user_id' => 'required|integer',
            'comment' => 'nullable|string|max:2000',
        ]);

        return response()->json((new WorkflowBulkService)->bulkAssign(
            $data['task_ids'], (int) $data['target_user_id'], (int) auth()->id(), $data['comment'] ?? null
        ));
    }

    public function bulkNote(Request $request)
    {
        $data = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'integer',
            'note' => 'required|string|max:2000',
        ]);

        return response()->json((new WorkflowBulkService)->bulkAddNote(
            $data['task_ids'], $data['note'], (int) auth()->id()
        ));
    }

    public function bulkPriority(Request $request)
    {
        $data = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'integer',
            'priority' => 'required|string|in:low,normal,high,urgent',
        ]);

        return response()->json((new WorkflowBulkService)->bulkChangePriority(
            $data['task_ids'], $data['priority'], (int) auth()->id()
        ));
    }

    public function bulkMoveQueue(Request $request)
    {
        $data = $request->validate([
            'task_ids' => 'required|array|min:1',
            'task_ids.*' => 'integer',
            'queue_id' => 'required|integer',
        ]);

        return response()->json((new WorkflowBulkService)->bulkMoveToQueue(
            $data['task_ids'], (int) $data['queue_id'], (int) auth()->id()
        ));
    }

    public function myWork(Request $request)
    {
        return view('ahg-workflow::my-work', [
            'rows' => $this->service->getOpenTasksFor([(int) auth()->id()], $this->workFilters($request)),
            'queues' => $this->service->getQueues(),
        ]);
    }

    /**
     * Publish simulation: what the rules say and what the public would see.
     * Stores nothing and publishes nothing.
     */
    public function publishSimulate(int $objectId)
    {
        $evaluation = $this->service->evaluateGates($objectId, false);
        if (! $evaluation['object']) {
            abort(404, 'Object not found');
        }

        $io = $evaluation['object'];
        $name = fn (string $table, string $column, $id) => $id
            ? DB::table($table)->where('id', $id)->whereIn('culture', [app()->getLocale(), $io->source_culture])
                ->orderByRaw('culture = ? DESC', [app()->getLocale()])->value($column)
            : null;

        return view('ahg-workflow::publish-simulate', [
            'objectId' => $objectId,
            'gates' => collect($evaluation['results'])->map(fn ($r) => (object) [
                'name' => $r->rule_name,
                'status' => $r->status,
                'message' => $r->details,
            ]),
            'allPassed' => $evaluation['summary']['fail'] === 0,
            'preview' => [
                __('Title') => $io->title ?? null,
                __('Identifier') => $io->identifier,
                __('Level of description') => $name('term_i18n', 'name', $io->level_of_description_id),
                __('Repository') => $name('actor_i18n', 'authorized_form_of_name', $io->repository_id),
                __('Scope and content') => $io->scope_and_content ?? null,
                __('Extent and medium') => $io->extent_and_medium ?? null,
                __('Conditions governing access') => $io->access_conditions ?? null,
                __('Conditions governing reproduction') => $io->reproduction_conditions ?? null,
                __('Digital objects') => DB::table('digital_object')->where('object_id', $objectId)->whereNull('parent_id')->pluck('name')->implode(', '),
            ],
            'slug' => DB::table('slug')->where('object_id', $objectId)->value('slug'),
        ]);
    }

    public function teamWork(Request $request)
    {
        $filters = $this->workFilters($request);
        // 98 and 99 are the built-in "anonymous" and "authenticated" groups: everybody, not a team.
        $groups = DB::table('acl_group as g')
            ->leftJoin('acl_group_i18n as gi', fn ($j) => $j->on('gi.id', '=', 'g.id')->where('gi.culture', app()->getLocale()))
            ->leftJoin('acl_group_i18n as ge', fn ($j) => $j->on('ge.id', '=', 'g.id')->where('ge.culture', 'en'))
            ->whereNotIn('g.id', [1, 98, 99])
            ->selectRaw('g.id, COALESCE(gi.name, ge.name) as name')->orderBy('name')
            ->get()->filter(fn ($g) => $g->name)->pluck('name', 'id');

        $groupId = (int) ($request->input('group_id')
            ?: DB::table('acl_user_group')->where('user_id', auth()->id())->whereIn('group_id', $groups->keys())->value('group_id'));
        $members = DB::table('acl_user_group')->where('group_id', $groupId)->pluck('user_id')->all();

        return view('ahg-workflow::team-work', [
            'groups' => $groups,
            'groupId' => $groupId,
            'members' => $this->service->getTeamSummary($members),
            'rows' => $this->service->getOpenTasksFor($members, $filters),
            'queues' => $this->service->getQueues(),
        ]);
    }

    /** The workflow events of one record; ?format=csv or json downloads them. */
    public function timeline(Request $request, int $id)
    {
        $filters = $request->validate(['date_from' => 'nullable|date', 'date_to' => 'nullable|date', 'format' => 'nullable|in:csv,json']);
        $record = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->on('i.culture', '=', 'io.source_culture'))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $id)->first(['io.id', 'i.title', 's.slug']);
        if (! $record) {
            abort(404, 'Object not found');
        }

        $icons = ['approved' => 'check', 'rejected' => 'times', 'claimed' => 'hand-paper', 'released' => 'undo', 'started' => 'play', 'completed' => 'flag-checkered', 'comment' => 'comment'];
        $events = collect($this->service->getObjectHistory($id, $filters))->map(fn ($h) => (object) [
            'icon' => $icons[$h->action] ?? 'circle',
            'title' => ucfirst(str_replace('_', ' ', $h->action)),
            'date' => $h->performed_at,
            'performer' => $h->performer_name ?? $h->username ?? __('System'),
            'workflow' => $h->workflow_name,
            'from_status' => $h->from_status,
            'to_status' => $h->to_status,
            'description' => $h->comment,
        ]);

        $format = $filters['format'] ?? null;
        if ($format === 'json') {
            return response()->json(['object_id' => $id, 'events' => $events]);
        }
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($events) {
                $out = fopen('php://output', 'w');
                $columns = ['date', 'title', 'performer', 'workflow', 'from_status', 'to_status', 'description'];
                fputcsv($out, $columns);
                foreach ($events as $e) {
                    // A leading = + - @ would run as a formula in a spreadsheet.
                    fputcsv($out, array_map(fn ($c) => preg_replace('/^([=+\-@\t\r])/', "'$1", (string) $e->$c), $columns));
                }
                fclose($out);
            }, "timeline_{$id}.csv", ['Content-Type' => 'text/csv']);
        }

        return view('ahg-workflow::timeline', ['events' => $events, 'record' => $record]);
    }

    private function workFilters(Request $request): array
    {
        return $request->validate([
            'queue_id' => 'nullable|integer',
            'group_id' => 'nullable|integer',
            'status' => 'nullable|string|max:50',
            'priority' => 'nullable|string|max:50',
        ]);
    }

    // =========================================================================
    // Spectrum Phase C - compliance dashboard, chain rules, per-object, export
    // =========================================================================

    public function spectrumDashboard(Request $request)
    {
        $svc = new SpectrumComplianceService;
        $overdueDays = (int) $request->input('overdue_days', 30);

        return view('ahg-workflow::spectrum-dashboard', [
            'heatmap' => $svc->heatmap('information_object', $overdueDays),
            'overdueDays' => $overdueDays,
            'statuses' => SpectrumComplianceService::STATUSES,
        ]);
    }

    public function spectrumExportCsv(Request $request)
    {
        $svc = new SpectrumComplianceService;
        $overdueDays = (int) $request->input('overdue_days', 30);
        $heatmap = $svc->heatmap('information_object', $overdueDays);

        $filename = 'spectrum_compliance_'.date('Y-m-d').'.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($heatmap) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['procedure_code', 'procedure', 'total_objects', 'not_started', 'in_progress', 'completed', 'overdue', 'rejected', 'percent_completed']);
            foreach ($heatmap as $code => $row) {
                fputcsv($out, [
                    $code,
                    $row['label'],
                    $row['total_objects'],
                    $row['totals']['not_started'],
                    $row['totals']['in_progress'],
                    $row['totals']['completed'],
                    $row['totals']['overdue'],
                    $row['totals']['rejected'],
                    $row['percent_completed'],
                ]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function spectrumChainRules()
    {
        $svc = new SpectrumComplianceService;

        return view('ahg-workflow::spectrum-chain-rules', [
            'rules' => $svc->getChainRules(),
            'procedures' => SpectrumProcedureCatalog::all(),
        ]);
    }

    public function spectrumChainSave(Request $request)
    {
        $svc = new SpectrumComplianceService;
        try {
            $svc->saveChainRule([
                'id' => $request->input('id'),
                'from_procedure' => $request->input('from_procedure'),
                'to_procedure' => $request->input('to_procedure'),
                'trigger_event' => $request->input('trigger_event', 'on_complete'),
                'is_active' => $request->has('is_active'),
                'notes' => $request->input('notes'),
            ]);

            return redirect()->route('workflow.spectrum.chain')->with('success', __('Chain rule saved.'));
        } catch (\Throwable $e) {
            return redirect()->route('workflow.spectrum.chain')->with('error', $e->getMessage());
        }
    }

    public function spectrumChainDelete(Request $request, int $id)
    {
        $svc = new SpectrumComplianceService;
        $svc->deleteChainRule($id);

        return redirect()->route('workflow.spectrum.chain')->with('success', __('Chain rule deleted.'));
    }
}
