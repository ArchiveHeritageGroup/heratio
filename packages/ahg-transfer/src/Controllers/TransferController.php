<?php

/**
 * heratio#1855 - transfer offer and selection, web screens for the archive
 * and for departmental records officers (the portal role).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTransfer\Controllers;

use AhgTransfer\Services\TransferExchangeService;
use AhgTransfer\Services\TransferIngestService;
use AhgTransfer\Services\TransferOfferService;
use AhgTransfer\Services\TransferReceiptService;
use AhgTransfer\Services\TransferReportService;
use AhgTransfer\Support\TransferAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class TransferController extends Controller
{
    public function __construct(private TransferOfferService $offers) {}

    public function index(Request $request)
    {
        $uid = $this->uid();
        if (! TransferAccess::isArchiveStaff($uid) && ! TransferAccess::isOfficer($uid)) {
            abort(403);
        }

        return view('ahg-transfer::index', [
            'rows' => $this->offers->search($uid, $request->only('status', 'body_id')),
            'statuses' => $this->offers->statuses(),
            'isStaff' => TransferAccess::isArchiveStaff($uid),
        ]);
    }

    public function create()
    {
        $bodies = $this->offers->bodies(TransferAccess::bodyIds($this->uid()));
        abort_if(! $bodies, 403);

        return view('ahg-transfer::create', ['bodies' => $bodies, 'destinations' => $this->offers->destinations()]);
    }

    public function store(Request $request, TransferExchangeService $exchange)
    {
        $request->validate([
            'body_id' => 'required|integer', 'destination_id' => 'nullable|integer', 'title' => 'required|string|max:500',
            'description' => 'nullable|string|max:65535', 'custodial_history' => 'nullable|string|max:65535',
            'rights_statement' => 'nullable|string|max:65535', 'disposal_authority' => 'nullable|string|max:255',
            'external_reference' => 'nullable|string|max:100', 'manifest' => 'nullable|file|max:10240|mimes:csv,txt,json',
            'lines' => 'nullable|array|max:5000',
        ]);
        abort_unless(TransferAccess::mayActFor($this->uid(), (int) $request->input('body_id')), 403);
        $data = $request->only('body_id', 'destination_id', 'title', 'description', 'custodial_history', 'rights_statement', 'disposal_authority', 'external_reference');
        $data['lines'] = $request->hasFile('manifest') ? $exchange->linesFromFile($request->file('manifest')->getRealPath()) : (array) $request->input('lines', []);
        $id = $this->offers->submit($data, $this->uid(), $request->hasFile('manifest') ? 'file' : 'portal');

        return redirect()->route('transfer.show', $id)->with('success', __('The offer was submitted. Nothing moves until the archive has decided.'));
    }

    public function show(int $id, TransferReceiptService $receipts)
    {
        $offer = $this->offer($id);
        $isStaff = TransferAccess::isArchiveStaff($this->uid());

        return view('ahg-transfer::show', [
            'offer' => $offer, 'lines' => $this->offers->lines($id), 'issues' => $receipts->issues($id),
            'decisions' => $this->offers->decisions(), 'reasons' => $this->offers->reasons(), 'statuses' => $this->offers->statuses(),
            'isStaff' => $isStaff, 'showOutcome' => $isStaff || $offer->status !== 'submitted',
            'accessionSlug' => $offer->accession_id ? DB::table('slug')->where('object_id', $offer->accession_id)->value('slug') : null,
        ]);
    }

    public function decisionFile(int $id, TransferExchangeService $exchange)
    {
        $offer = $this->offer($id);

        return response()->json($exchange->decision($id), 200, ['Content-Disposition' => 'attachment; filename="'.$offer->reference.'-decision.json"']);
    }

    public function decideLine(Request $request, int $id, int $line)
    {
        $this->staffOffer($id);
        abort_unless((int) DB::table('transfer_offer_line')->where('id', $line)->value('offer_id') === $id, 404);

        return $this->act(fn () => $this->offers->decideLine($line, $request->only('decision', 'reason', 'reason_note'), $this->uid()), $id, __('Line decision saved.'));
    }

    public function answer(Request $request, int $id, int $line)
    {
        $offer = $this->offer($id);
        abort_unless((int) DB::table('transfer_offer_line')->where('id', $line)->value('offer_id') === (int) $offer->id, 404);

        return $this->act(fn () => $this->offers->answerQuery($line, (string) $request->input('answer'), $this->uid()), $id, __('Answer sent to the archive.'));
    }

    public function sendDecision(int $id)
    {
        $this->staffOffer($id);

        return $this->act(fn () => $this->offers->sendDecision($id, $this->uid()), $id, __('The selection was sent to the department.'));
    }

    public function package(int $id, TransferReceiptService $receipts)
    {
        $offer = $this->offer($id);

        return $this->act(fn () => $receipts->package($id, $this->uid()), $id, __('The selected items were packaged.'), $offer);
    }

    public function transmit(int $id, TransferReceiptService $receipts)
    {
        $offer = $this->offer($id);

        return $this->act(fn () => $receipts->markTransmitted($id, $this->uid()), $id, __('The transfer was marked as sent.'), $offer);
    }

    public function receive(int $id, TransferReceiptService $receipts)
    {
        $this->staffOffer($id);

        return $this->act(fn () => $receipts->receiveFromPackage($id, null, $this->uid()), $id, __('The receipt was checked against the selection.'));
    }

    public function resolveIssue(Request $request, int $id, int $issue, TransferReceiptService $receipts)
    {
        $this->staffOffer($id);
        abort_unless((int) DB::table('transfer_receipt_issue')->where('id', $issue)->value('offer_id') === $id, 404);

        return $this->act(fn () => $receipts->resolveIssue($issue, (string) $request->input('resolution'), $this->uid()), $id, __('Resolution recorded.'));
    }

    public function closeReceipt(int $id, TransferReceiptService $receipts)
    {
        $this->staffOffer($id);

        return $this->act(fn () => $receipts->closeReceipt($id, $this->uid()), $id, __('The receipt was closed.'));
    }

    public function ingest(int $id, TransferIngestService $ingest)
    {
        $this->staffOffer($id);

        return $this->act(fn () => $ingest->ingest($id, $this->uid()), $id, __('Ingested: one accession and an AIP were made.'));
    }

    public function report(Request $request, TransferReportService $reports)
    {
        abort_unless(TransferAccess::isArchiveStaff($this->uid()), 403);

        return view('ahg-transfer::report', ['report' => $reports->summary($request->input('from'), $request->input('to')),
            'reasons' => $this->offers->reasons(), 'statuses' => $this->offers->statuses()]);
    }

    /** Packaging and sending are the department's step; the archive may do it for them. */
    private function act(callable $fn, int $id, string $ok, ?object $offer = null)
    {
        if ($offer) {
            abort_unless(TransferAccess::mayActFor($this->uid(), (int) $offer->body_id), 403);
        }
        try {
            $fn();
        } catch (ValidationException $e) {
            return redirect()->route('transfer.show', $id)->withErrors($e->errors());
        }

        return redirect()->route('transfer.show', $id)->with('success', $ok);
    }

    private function offer(int $id): object
    {
        $offer = $this->offers->find($id);
        abort_unless($offer, 404);
        abort_unless(TransferAccess::mayActFor($this->uid(), (int) $offer->body_id), 403);

        return $offer;
    }

    private function staffOffer(int $id): object
    {
        abort_unless(TransferAccess::isArchiveStaff($this->uid()), 403);

        return $this->offer($id);
    }

    private function uid(): ?int
    {
        return auth()->id() ? (int) auth()->id() : null;
    }
}
