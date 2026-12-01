<?php

/**
 * DisposalManifestController - screens for disposal manifests.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace AhgRecordsManage\Controllers;

use AhgCore\Support\DropdownOptions;
use AhgRecordsManage\Services\DisposalActionTypes;
use AhgRecordsManage\Services\DisposalManifestService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DisposalManifestController extends Controller
{
    public function __construct(private DisposalManifestService $service) {}

    private function shared(): array
    {
        return [
            'statuses' => DropdownOptions::resolve('rm_manifest_status', ['draft' => 'Draft', 'submitted' => 'Sent to the authority', 'decided' => 'Decided', 'completed' => 'Completed', 'cancelled' => 'Cancelled']),
            'decisions' => DropdownOptions::resolve('rm_manifest_decision', ['pending' => 'Waiting', 'approved' => 'Approved', 'refused' => 'Refused', 'held' => 'Held back']),
            'actionTypes' => array_intersect_key(DisposalActionTypes::labels(), array_flip(DisposalManifestService::ACTIONS)),
        ];
    }

    public function index(Request $request)
    {
        return view('ahg-records::manifests.index', $this->shared() + ['manifests' => $this->service->paginate($request->query('status')), 'status' => $request->query('status')]);
    }

    public function due(Request $request)
    {
        $action = in_array($request->query('action'), DisposalManifestService::ACTIONS, true) ? $request->query('action') : 'destroy';

        return view('ahg-records::manifests.due', $this->shared() + ['action' => $action, 'records' => $this->service->due($action), 'total' => $this->service->countDue($action)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'action_type' => ['required', Rule::in(DisposalManifestService::ACTIONS)],
            'transfer_destination' => 'nullable|string|max:255',
            // 200 rows x 3 fields stays under PHP's 1000 input variables on the decision form.
            'records' => 'required|array|min:1|max:200',
            'records.*' => 'integer',
        ]);

        return $this->attempt(function () use ($data) {
            $id = $this->service->create($data['title'], $data['action_type'], $data['records'], (int) auth()->id(), $data['transfer_destination'] ?? null);

            return redirect()->route('records.manifests.show', $id)->with('success', __('Manifest created.'));
        });
    }

    public function show(int $id)
    {
        $this->service->completeIfDone($id);
        $m = $this->manifest($id);
        $items = $this->service->items($id);

        return view('ahg-records::manifests.show', $this->shared() + [
            'm' => $m, 'items' => $items, 'letters' => json_decode((string) $m->letters, true) ?: [], 'lastAuthority' => $this->service->lastAuthority(),
            'intact' => $m->content_hash === null || hash_equals($m->content_hash, $this->service->contentHash($items)),
            'toClear' => count(array_filter($items, fn ($i) => $i->action_status === 'approved')),
            'toExecute' => count(array_filter($items, fn ($i) => $i->action_status === 'cleared')),
            'undecided' => count(array_filter($items, fn ($i) => in_array($i->decision, ['pending', 'held'], true))),
        ]);
    }

    public function removeItem(int $id, int $n)
    {
        $ok = $this->service->removeItem($id, $n, (int) auth()->id());

        return redirect()->route('records.manifests.show', $id)->with($ok ? 'success' : 'error', $ok ? __('Record removed from the manifest.') : __('This cannot be done while the manifest has its current status.'));
    }

    public function submit(Request $request, int $id)
    {
        $data = $request->validate(['authority_name' => 'required|string|max:255']);

        return $this->attempt(function () use ($id, $data) {
            $this->service->submit($id, $data['authority_name'], (int) auth()->id());

            return redirect()->route('records.manifests.show', $id)->with('success', __('The manifest is marked as sent and its list is fixed. Download it and send it to the authority.'));
        });
    }

    public function cancel(Request $request, int $id)
    {
        $data = $request->validate(['reason' => 'required|string|max:2000']);

        return $this->attempt(function () use ($id, $data) {
            $this->service->cancel($id, (int) auth()->id(), $data['reason']);

            return redirect()->route('records.manifests.show', $id)->with('success', __('Manifest cancelled.'));
        });
    }

    public function decide(Request $request, int $id)
    {
        $data = $request->validate([
            'authority_number' => 'nullable|string|max:100',
            'decision_date' => 'nullable|date|before_or_equal:today',
            'letter' => 'nullable|file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
            'items' => 'required|array',
            'items.*.decision' => ['required', Rule::in(['pending', 'approved', 'refused', 'held'])],
            'items.*.reason' => 'nullable|string|max:2000',
            'items.*.authority_number' => 'nullable|string|max:100',
        ]);

        return $this->attempt(function () use ($request, $id, $data) {
            $n = $this->service->decide($id, $data['authority_number'] ?? null, $data['decision_date'] ?? null, $data['items'], (int) auth()->id(), $request->file('letter'));

            return redirect()->route('records.manifests.show', $id)->with('success', __('Decision recorded. :n record(s) approved.', ['n' => $n]));
        });
    }

    public function clear(int $id)
    {
        $this->manifest($id);
        [$ok, $no] = $this->service->clearAll($id, (int) auth()->id());
        $back = redirect()->route('records.manifests.show', $id);
        if ($no) {
            $back->with('error', __(':n record(s) could not be cleared: they are on hold, or you recorded the decision yourself.', ['n' => $no]));
        }

        return $ok ? $back->with('success', __(':n record(s) cleared.', ['n' => $ok])) : $back;
    }

    public function execute(int $id)
    {
        $this->manifest($id);
        $r = $this->service->executeAll($id, (int) auth()->id());
        $back = redirect()->route('records.manifests.show', $id);
        if ($r['errors']) {
            $back->with('error', implode(' ', array_slice($r['errors'], 0, 5)).(count($r['errors']) > 5 ? ' '.__('And :n more.', ['n' => count($r['errors']) - 5]) : ''));
        }

        return $r['done'] ? $back->with('success', __(':done record(s) done, :left left.', ['done' => $r['done'], 'left' => $r['left']])) : $back;
    }

    public function csv(int $id)
    {
        $m = $this->manifest($id);
        $items = $this->service->items($id);

        return response()->streamDownload(function () use ($m, $items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Manifest', 'No', 'Record', 'Reference', 'Title', 'Dates', 'Schedule', 'Disposal class', 'Due date', 'Files', 'Decision', 'Authority number', 'Reason']);
            foreach ($items as $k => $i) {
                // A leading = + - @ would run as a formula in a spreadsheet.
                fputcsv($out, array_map(fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v, [$m->manifest_number, $k + 1, $i->information_object_id, $i->reference, $i->title, $i->record_dates, $i->schedule_ref, $i->class_ref, $i->due_date, $i->file_count, $i->decision, $i->authority_number, $i->decision_reason]));
            }
            fclose($out);
        }, $m->manifest_number.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(int $id)
    {
        $m = $this->manifest($id);
        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $dompdf->loadHtml(view('ahg-records::manifests.pdf', $this->shared() + ['m' => $m, 'items' => $this->service->items($id)])->render(), 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        return response($dompdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$m->manifest_number.'.pdf"']);
    }

    public function letter(int $id, int $n)
    {
        $l = (json_decode((string) $this->manifest($id)->letters, true) ?: [])[$n] ?? null;
        abort_if(! $l || ! Storage::disk('local')->exists($l['path']), 404);

        return Storage::disk('local')->download($l['path'], str_replace(['/', '\\', '%'], '-', $l['name']));
    }

    private function manifest(int $id): object
    {
        $m = $this->service->find($id);
        abort_if(! $m, 404);

        return $m;
    }

    private function attempt(callable $fn)
    {
        try {
            return $fn();
        } catch (\RuntimeException $e) {
            // A database error is a RuntimeException too; its text is not for the page.
            if ($e instanceof \PDOException) {
                throw $e;
            }

            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
