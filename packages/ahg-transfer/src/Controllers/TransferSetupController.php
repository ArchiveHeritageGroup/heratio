<?php

/**
 * heratio#1855 - admin screen for transferring bodies, destinations and
 * records officers. Admin route middleware only.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Controllers;

use AhgTransfer\Services\TransferSetupService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class TransferSetupController extends Controller
{
    public function __construct(private TransferSetupService $setup) {}

    public function index()
    {
        return view('ahg-transfer::setup', [
            'bodies' => $this->setup->bodies(),
            'destinations' => $this->setup->destinations(),
            'levels' => $this->setup->levels(),
            'packagers' => $this->setup->packagers(),
        ]);
    }

    public function saveBody(Request $request, ?int $id = null)
    {
        $d = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('transfer_body', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'jurisdiction' => ['nullable', 'string', 'max:20'],
            'api_key_id' => ['nullable', 'integer', 'exists:ahg_api_key,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $this->setup->saveBody($d, $id);

        return redirect()->route('transfer.setup')->with('success', __('Transferring body saved.'));
    }

    public function saveDestination(Request $request, ?int $id = null)
    {
        $d = $request->validate([
            'code' => ['required', 'string', 'max:50', Rule::unique('transfer_destination', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'],
            'level' => ['required', Rule::in(array_keys($this->setup->levels()))],
            'jurisdiction' => ['nullable', 'string', 'max:20'],
            'repository_id' => ['nullable', 'integer', 'exists:repository,id'],
            'packager' => ['required', Rule::in($this->setup->packagers())],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $this->setup->saveDestination($d, $id);

        return redirect()->route('transfer.setup')->with('success', __('Destination saved.'));
    }

    public function addOfficer(Request $request, int $body)
    {
        abort_unless(\Illuminate\Support\Facades\DB::table('transfer_body')->where('id', $body)->exists(), 404);
        $d = $request->validate(['username' => ['required', 'string', 'max:255']]);
        $this->setup->addOfficer($body, $d['username']);

        return redirect()->route('transfer.setup')->with('success', __('Records officer added.'));
    }

    public function removeOfficer(int $body, int $user)
    {
        $this->setup->removeOfficer($body, $user);

        return redirect()->route('transfer.setup')->with('success', __('Records officer removed.'));
    }
}
