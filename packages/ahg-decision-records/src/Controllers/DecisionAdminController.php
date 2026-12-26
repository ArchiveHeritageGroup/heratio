<?php

/**
 * DecisionAdminController - systems, legal holds, disposal and handover.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgDecisionRecords\Controllers;

use AhgDecisionRecords\Services\DecisionHandoverService;
use AhgDecisionRecords\Services\DecisionRetentionService;
use AhgDecisionRecords\Services\DecisionSystemService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DecisionAdminController extends Controller
{
    public function __construct(
        private DecisionSystemService $systems,
        private DecisionRetentionService $retention,
    ) {
    }

    public function systems()
    {
        return view('decision-records::systems', ['systems' => $this->systems->all()]);
    }

    public function createSystem()
    {
        return $this->systemForm(null);
    }

    public function editSystem(int $id)
    {
        $system = $this->systems->find($id);
        abort_unless($system, 404);

        return $this->systemForm($system);
    }

    public function storeSystem(Request $request)
    {
        $data = $request->validate($this->systems->rules());
        $this->systems->save($data, (int) auth()->id());

        return redirect()->route('decision-records.systems')->with('success', __('Decision system registered.'));
    }

    public function updateSystem(Request $request, int $id)
    {
        abort_unless($this->systems->find($id), 404);
        $data = $request->validate($this->systems->rules($id));
        $this->systems->save($data, (int) auth()->id(), $id);

        return redirect()->route('decision-records.systems')->with('success', __('Decision system saved.'));
    }

    public function holds()
    {
        return view('decision-records::holds', ['holds' => $this->retention->activeHolds(), 'systems' => $this->systems->all()]);
    }

    public function placeHold(Request $request)
    {
        $data = $request->validate($this->retention->holdRules());
        $this->retention->placeHold($data, (int) auth()->id());

        return back()->with('success', __('Legal hold placed. Disposal of the records it covers is blocked until it is released.'));
    }

    public function releaseHold(Request $request, int $id)
    {
        $data = $request->validate(['release_reason' => ['required', 'string', 'max:5000']]);
        $ok = $this->retention->releaseHold($id, (int) auth()->id(), $data['release_reason']);

        return back()->with($ok ? 'success' : 'error', $ok ? __('Legal hold released.') : __('That hold is not active.'));
    }

    public function dispose(Request $request, int $recordId)
    {
        $data = $request->validate($this->retention->disposeRules());
        try {
            $this->retention->dispose($recordId, (int) auth()->id(), $data['reason']);
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('Decision record disposed of. Its identity, hash and the signed disposal event are kept.'));
    }

    public function handoverForm()
    {
        return view('decision-records::handover', ['systems' => $this->systems->all()]);
    }

    public function handover(Request $request, DecisionHandoverService $handover)
    {
        $data = $request->validate($handover->rules());
        try {
            $r = $handover->handover($data, auth()->user()->username ?? null);
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('decision-records.handover')
            ->with('success', __(':n requests handed over as accession :id.', ['n' => $r['requests'], 'id' => $r['accession_id']]));
    }

    private function systemForm(?object $system)
    {
        return view('decision-records::system-form', [
            'system' => $system,
            'disposalClasses' => $this->systems->disposalClasses(),
            'keys' => $this->systems->captureKeys(),
        ]);
    }
}
