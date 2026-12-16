<?php

/**
 * RdfImportController - Service for Heratio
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

namespace AhgRic\Controllers;

use AhgRic\Services\RdfImportService;
use AhgRic\Services\SparqlQueryService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RdfImportController extends Controller
{
    public function form()
    {
        return view('ahg-ric::import', [
            'result'       => null,
            'committed'    => null,
            'sparqlEnabled'=> \AhgRic\Support\FusekiEndpoint::storeBase() !== '',
        ]);
    }

    public function run(Request $request)
    {
        $request->validate([
            'format'  => 'required|in:turtle,jsonld,rdfxml',
            'payload' => 'nullable|string',
            'file'    => 'nullable|file|max:10240',
            'commit'  => 'nullable|in:0,1',
        ]);

        $payload = $request->input('payload') ?: '';
        if ($request->hasFile('file')) {
            $payload = (string) file_get_contents($request->file('file')->getRealPath());
        }

        if (trim($payload) === '') {
            return back()->with('error', __('Provide a file upload or paste an RDF document.'))->withInput();
        }

        $svc = new RdfImportService();

        try {
            $result = $svc->dryRun($payload, $request->input('format'));
        } catch (\Throwable $e) {
            return back()->with('error', __('Parse error: :message', ['message' => $e->getMessage()]))->withInput();
        }

        $committed = null;
        if ($request->input('commit') === '1') {
            try {
                $committed = $svc->commit($payload, $request->input('format'), app()->getLocale());
            } catch (\Throwable $e) {
                return back()
                    ->with('error', __('Commit failed: :message', ['message' => $e->getMessage()]))
                    ->with('result', $result)
                    ->withInput();
            }
        }

        return view('ahg-ric::import', [
            'result'        => $result,
            'committed'     => $committed,
            'sparqlEnabled' => \AhgRic\Support\FusekiEndpoint::storeBase() !== '',
        ]);
    }

    /**
     * GET /api/sparql - read-only SPARQL proxy to the configured Fuseki endpoint.
     * Blocks UPDATE / INSERT / DELETE / LOAD / DROP / CLEAR / CREATE keywords.
     */
    public function sparqlProxy(Request $request)
    {
        $query = (string) ($request->input('query') ?? $request->getContent());
        if (trim($query) === '') {
            return response()->json(['error' => 'Missing query parameter or body.'], 400);
        }

        // Read-only, no SERVICE (the store would fetch any address a caller names).
        if ($no = \AhgRic\Support\SparqlGuard::refusal($query)) {
            return response()->json(['error' => $no[1]], $no[0]);
        }

        try {
            $svc = new SparqlQueryService();
            $bindings = $svc->executeQuery($query);
            return response()->json($bindings);
        } catch (\Throwable $e) {
            // The backend message can carry internal addresses: log it, do not return it.
            \Illuminate\Support\Facades\Log::warning('[sparql-proxy] query failed: '.mb_substr($e->getMessage(), 0, 500));

            return response()->json(['error' => 'Query failed.'], 502);
        }
    }
}
