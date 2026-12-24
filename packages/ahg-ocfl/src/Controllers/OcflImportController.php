<?php

/**
 * OcflImportController - the ingest screen for OCFL 1.1 objects made by other
 * systems (heratio#1789). Lists the objects waiting in the OCFL drop folder
 * and imports one through OcflImportService, the same service as
 * `php artisan ocfl:import`.
 *
 * Only objects found in the drop folder can be imported: the form names one of
 * them by its relative path, never a free server path.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgOcfl\Controllers;

use AhgOcfl\Import\OcflImportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OcflImportController extends Controller
{
    public function index(OcflImportService $service)
    {
        return view('ahg-ocfl::import', [
            'inbox' => OcflImportService::inbox(),
            'objects' => $service->inboxObjects(),
            'recent' => $service->recent(),
        ]);
    }

    public function import(Request $request, OcflImportService $service)
    {
        $data = $request->validate([
            'object' => 'required|string|max:2048',
            'parent_id' => 'nullable|integer|exists:information_object,id',
            'repository_id' => 'nullable|integer|exists:repository,id',
            'accession' => 'nullable|string|max:255',
        ]);
        $paths = array_column($service->inboxObjects(), 'path');
        if (! in_array($data['object'], $paths, true)) {
            return back()->withErrors(['object' => __('That object is not in the OCFL drop folder.')]);
        }

        // ponytail: runs in the request; a very large deposit belongs on the command line (ocfl:import) until this is queued.
        $result = $service->importObject(OcflImportService::inbox().'/'.$data['object'], [
            'parent_id' => (int) ($data['parent_id'] ?? 1) ?: 1,
            'repository_id' => isset($data['repository_id']) ? (int) $data['repository_id'] : null,
            'accession' => $data['accession'] ?? null,
            'user_id' => auth()->id(),
        ]);

        if ($result['status'] === 'imported') {
            return redirect()->route('ingest.ocfl')->with('success', __(':object imported as a new record with :do digital objects, :v versions and :e history events.', [
                'object' => $result['object'], 'do' => $result['digital_objects'], 'v' => $result['versions'], 'e' => $result['provenance_events'],
            ]));
        }

        return redirect()->route('ingest.ocfl')->with('error', $result['object'].': '.implode(' ', $result['errors'] ?? []));
    }
}
