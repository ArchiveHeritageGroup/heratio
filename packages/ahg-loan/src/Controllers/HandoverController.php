<?php

/*
 * heratio#1800 - handover document: print it filled in, record it signed,
 * download the signed copy.
 *
 * Copyright (C) 2026 Johan Pieterse - The Archive Heritage Group (Pty) Ltd.
 * Part of Heratio. Licensed under the GNU AGPL v3.
 */

namespace AhgLoan\Controllers;

use AhgLoan\Services\HandoverService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class HandoverController extends Controller
{
    /** The document, filled in from the record, with the form to record it signed. */
    public function show(string $type, int $id, string $direction)
    {
        $subject = HandoverService::subject($type, $id) ?? abort(404);

        return view('ahg-loan::handover.show', [
            'subject' => $subject,
            'direction' => $direction,
            'signedOut' => HandoverService::satisfied($type, $id, 'out'),
            'records' => HandoverService::forSubject($type, $id),
            'wording' => \AhgCore\Services\AhgSettingsService::getLocalized('artwork_handover_wording',
                __('The items listed were handed over in the condition described. The receiver keeps them safe, in the place named, under the conditions stated, until they are returned.')),
        ]);
    }

    /** Record the signed document (both names and dates, the scanned signed copy). */
    public function sign(Request $request, string $type, int $id, string $direction)
    {
        HandoverService::subject($type, $id) ?? abort(404);
        $data = $request->validate([
            'handed_by_name' => 'required|string|max:255',
            'handed_by_date' => 'required|date',
            'received_by_name' => 'required|string|max:255',
            'received_by_date' => 'required|date',
            'remarks' => 'nullable|array',
            'remarks.*' => 'nullable|string|max:2000',
            'signed_copy' => 'required|file|max:20480|mimes:pdf,jpg,jpeg,png,tif,tiff',
        ]);
        HandoverService::sign($type, $id, $direction, $data, $request->file('signed_copy'), auth()->id());

        return redirect()->route('loan.handover', [$type, $id, $direction])
            ->with('success', $direction === 'out' ? __('Signed handover document recorded.') : __('Signed return document recorded.'));
    }

    public function download(int $handover)
    {
        $file = HandoverService::file($handover) ?? abort(404);

        return response()->download($file['path'], $file['name'] ?: basename($file['path']), ['Content-Type' => $file['mime'] ?: 'application/octet-stream']);
    }
}
