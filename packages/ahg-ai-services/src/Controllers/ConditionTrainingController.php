<?php

/**
 * ConditionTrainingController - Controller for Heratio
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

namespace AhgAiServices\Controllers;

use AhgAiServices\Services\ConditionTrainingService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * AI condition training: client consent records (settings page) and
 * dataset packages (Model Training page). Admin only (see routes).
 * Starting a training run is not offered: the AI gateway has no
 * condition-model training endpoint (ConditionTrainingService::trainerAvailable).
 */
class ConditionTrainingController extends Controller
{
    public function __construct(private ConditionTrainingService $training)
    {
    }

    /** GET training/status - what can be packaged now, and whether a trainer exists. */
    public function status()
    {
        ['items' => $items, 'excluded' => $excluded] = $this->training->eligibility();

        return response()->json(['success' => true, 'data' => [
            'eligible' => $items->count(),
            'with_images' => $items->filter(fn ($a) => $a->training_image !== null)->count(),
            'excluded' => $excluded,
            'trainer_available' => ConditionTrainingService::trainerAvailable(),
            'trainer_note' => __('The AI gateway has no training endpoint for the condition model yet, so training cannot be started from Heratio. Download a dataset package to train the model elsewhere.'),
        ]]);
    }

    /** GET training/datasets - packaged datasets. */
    public function datasets()
    {
        return response()->json(['success' => true, 'data' => $this->training->datasets()->values()]);
    }

    /** POST training/datasets - package every eligible assessment (all clients + own). */
    public function buildDataset(Request $request)
    {
        $request->validate(['client_id' => 'nullable|integer|exists:ahg_ai_condition_client,id']);
        $clientId = $request->filled('client_id') ? (int) $request->input('client_id') : null;

        return $this->buildResult($request, $clientId);
    }

    /** GET training/datasets/{id}/download - the ZIP, from private storage. */
    public function downloadDataset(int $id)
    {
        $d = DB::table('ahg_ai_condition_training_dataset')->where('id', $id)->first();
        abort_unless($d && $d->file_path && is_file($d->file_path), 404);
        abort_unless(str_starts_with(realpath($d->file_path) ?: '', (realpath($this->training->storageRoot()) ?: $this->training->storageRoot()) . '/'), 404);

        return response()->download($d->file_path, 'condition-dataset-' . $d->id . '.zip', ['Content-Type' => 'application/zip']);
    }

    // ------------------------------------------------------------ consent

    /** POST client/upload-consent - record who agreed, when, to what scope, with the signed document. */
    public function uploadConsent(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|integer|exists:ahg_ai_condition_client,id',
            'scope' => ['required', 'string', Rule::in(array_keys(ConditionTrainingService::consentScopes()))],
            'agreed_by_name' => 'required|string|max:255',
            'agreed_by_role' => 'nullable|string|max:255',
            'agreed_at' => 'required|date|before_or_equal:today',
            'notes' => 'nullable|string|max:5000',
            'consent_doc' => 'required|file|max:20480|mimes:pdf,doc,docx,jpg,jpeg,png',
        ]);

        $this->training->recordConsent((int) $data['id'], $data, $request->file('consent_doc'), auth()->id());

        return $this->back($request, true, __('Consent recorded. Approve it to let this client\'s assessments into training datasets.'));
    }

    /** POST client/approve-training - approve or revoke the client's current consent. */
    public function approveTraining(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|integer|exists:ahg_ai_condition_client,id',
            'approve_action' => 'required|string|in:approve,revoke',
            'reason' => 'nullable|string|max:1000',
        ]);
        $clientId = (int) $data['id'];

        if ($data['approve_action'] === 'approve') {
            $ok = $this->training->approveConsent($clientId, auth()->id());

            return $this->back($request, $ok, $ok ? __('Training consent approved.') : __('There is no recorded consent waiting for approval for this client.'));
        }

        $ok = $this->training->revokeConsent($clientId, auth()->id(), $data['reason'] ?? null);

        return $this->back($request, $ok, $ok ? __('Training consent revoked. New datasets will leave this client\'s assessments out.') : __('This client has no current consent to revoke.'));
    }

    /** POST client/push-training - package one client's eligible assessments as a dataset. */
    public function pushTraining(Request $request)
    {
        $data = $request->validate(['client_id' => 'required|integer|exists:ahg_ai_condition_client,id']);

        return $this->buildResult($request, (int) $data['client_id']);
    }

    /** GET client/consent/{id}/document - the signed consent document. */
    public function consentDocument(int $id)
    {
        $c = DB::table('ahg_ai_condition_training_consent')->where('id', $id)->first();
        abort_unless($c && $c->document_path && is_file($c->document_path), 404);
        abort_unless(str_starts_with(realpath($c->document_path) ?: '', (realpath($this->training->storageRoot()) ?: $this->training->storageRoot()) . '/'), 404);

        return response()->download($c->document_path, $c->document_name ?: basename($c->document_path));
    }

    private function buildResult(Request $request, ?int $clientId)
    {
        $id = $this->training->buildDataset($clientId, auth()->id());
        if ($id === null) {
            return $this->back($request, false, __('No assessments are eligible for training yet. Only confirmed assessments with consent, and never ConAss photos, can be packaged.'));
        }

        return $this->back($request, true, __('Dataset packaged. Download it from the Model Training page.'), ['dataset_id' => $id]);
    }

    /** JSON for the page scripts, redirect back for plain forms. */
    private function back(Request $request, bool $ok, string $message, array $extra = [])
    {
        if ($request->expectsJson()) {
            return response()->json($ok ? ['success' => true, 'message' => $message] + $extra : ['success' => false, 'error' => $message], $ok ? 200 : 422);
        }

        return back()->with($ok ? 'notice' : 'error', $message);
    }
}
