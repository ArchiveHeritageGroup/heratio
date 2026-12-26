<?php

/**
 * heratio#1845 - the mapping step: link each file plan class to an existing
 * function, make a function from the class, or leave it alone. A dry run
 * shows what would happen; applying logs every change. Nothing is deleted.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRecordsManage\Controllers;

use AhgFunctionManage\Services\FunctionHubService;
use AhgFunctionManage\Services\FunctionService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FunctionMappingController extends Controller
{
    private function nodes()
    {
        return DB::table('rm_fileplan_node as n')
            ->leftJoin('function_object_i18n as fi', fn ($j) => $j->on('fi.id', '=', 'n.function_object_id')->where('fi.culture', app()->getLocale()))
            ->orderBy('n.lft')->orderBy('n.code')
            ->select('n.id', 'n.code', 'n.title', 'n.description', 'n.depth', 'n.node_type', 'n.function_object_id', 'fi.authorized_form_of_name as function_name')
            ->get();
    }

    public function index()
    {
        return view('ahg-records::fileplan.functions', [
            'nodes' => $this->nodes(),
            'functionOptions' => (new FunctionHubService())->options(),
            'plan' => null,
        ]);
    }

    public function apply(Request $request)
    {
        $data = $request->validate([
            'map' => ['required', 'array'],
            'map.*' => ['nullable', 'string', 'regex:/^(keep|create|clear|f:\d+)$/'],
            'dry_run' => ['nullable', 'boolean'],
        ]);
        $nodes = $this->nodes()->keyBy('id');
        $plan = [];
        foreach ($data['map'] as $nodeId => $choice) {
            $node = $nodes[(int) $nodeId] ?? null;
            if (! $node || ! $choice || $choice === 'keep') {
                continue;
            }
            if ($choice === 'create') {
                $plan[] = ['node' => $node, 'action' => 'created', 'function_id' => null, 'label' => __('Make a new function ":t"', ['t' => $node->title])];
            } elseif ($choice === 'clear') {
                if ($node->function_object_id) {
                    $plan[] = ['node' => $node, 'action' => 'cleared', 'function_id' => null, 'label' => __('Unlink from ":f" (the function is kept)', ['f' => $node->function_name])];
                }
            } else {
                $fid = (int) substr($choice, 2);
                if ($fid !== (int) $node->function_object_id && DB::table('function_object')->where('id', $fid)->exists()) {
                    $plan[] = ['node' => $node, 'action' => 'linked', 'function_id' => $fid, 'label' => __('Link to an existing function')];
                }
            }
        }

        if (! empty($data['dry_run'])) {
            return view('ahg-records::fileplan.functions', [
                'nodes' => $nodes->values(), 'functionOptions' => (new FunctionHubService())->options(), 'plan' => $plan, 'map' => $data['map'],
            ]);
        }

        $done = 0;
        DB::transaction(function () use ($plan, &$done) {
            foreach ($plan as $step) {
                $node = $step['node'];
                $fid = $step['function_id'];
                if ($step['action'] === 'created') {
                    $fid = (new FunctionService(app()->getLocale()))->create([
                        'authorized_form_of_name' => $node->title,
                        'description_identifier' => $node->code,
                        'description' => $node->description,
                        'classification' => $node->code,
                    ]);
                }
                DB::table('rm_fileplan_node')->where('id', $node->id)->update(['function_object_id' => $fid, 'updated_at' => now()]);
                DB::table('rm_function_mapping_log')->insert([
                    'fileplan_node_id' => $node->id, 'function_object_id' => $fid, 'previous_function_object_id' => $node->function_object_id,
                    'action' => $step['action'], 'user_id' => Auth::id(), 'created_at' => now(),
                ]);
                $done++;
            }
        });

        return redirect()->route('records.fileplan.functions')->with('success', trans_choice(':count class mapped.|:count classes mapped.', $done, ['count' => $done]));
    }
}
