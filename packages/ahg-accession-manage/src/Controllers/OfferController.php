<?php

/**
 * heratio#1849 - offers, outcomes and appraisal-out decisions.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgAccessionManage\Controllers;

use AhgAccessionManage\Services\AccessionService;
use AhgAccessionManage\Services\OfferService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OfferController extends Controller
{
    private function svc(): OfferService
    {
        return new OfferService(app()->getLocale());
    }

    /** ponytail: a plain select of donors (capped at 1000); swap for an autocomplete if a site holds more. */
    private function donors(): array
    {
        return DB::table('donor')->join('actor_i18n as ai', 'ai.id', '=', 'donor.id')
            ->where('ai.culture', app()->getLocale())->orderBy('ai.authorized_form_of_name')->limit(1000)
            ->pluck('ai.authorized_form_of_name', 'donor.id')->all();
    }

    private function choices(): array
    {
        $svc = $this->svc();

        return [
            'outcomes' => $svc->outcomes(), 'reasons' => $svc->reasons(), 'disposalClasses' => $svc->disposalClasses(),
            'defaultDisposalClassId' => $svc->defaultDisposalClassId(), 'templates' => $svc->templates(),
            'users' => DB::table('user')->orderBy('username')->pluck('username', 'id')->all(),
        ];
    }

    private function decisionRules(): array
    {
        $svc = $this->svc();

        return [
            'outcome' => ['nullable', Rule::in(array_keys($svc->outcomes()))],
            'reason' => ['nullable', Rule::in(array_keys($svc->reasons()))],
            'reason_note' => ['nullable', 'string', 'max:5000'],
            'referred_to' => ['nullable', 'string', 'max:255'],
            'decided_by' => ['nullable', 'integer', 'exists:user,id'],
            'disposal_class_id' => ['nullable', 'integer', 'exists:rm_disposal_class,id'],
            'criteria' => ['nullable', 'array'],
            'criteria.*.criterion_name' => ['nullable', 'string', 'max:255'],
            'criteria.*.score' => ['nullable', 'integer', 'between:1,5'],
            'criteria.*.weight' => ['nullable', 'numeric'],
            'criteria.*.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function index(Request $request)
    {
        $filters = $request->only(['donor', 'from', 'to', 'outcome', 'kind']);

        return view('ahg-accession-manage::offers.index', [
            'offers' => $this->svc()->search($filters), 'filters' => $filters, 'outcomes' => $this->svc()->outcomes(),
        ]);
    }

    public function create(Request $request)
    {
        $accession = $request->filled('accession') ? (new AccessionService(app()->getLocale()))->getBySlug((string) $request->input('accession')) : null;

        return view('ahg-accession-manage::offers.create', ['accession' => $accession, 'donors' => $this->donors()] + $this->choices());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'kind' => ['required', Rule::in(['offer', 'appraisal_out'])],
            'accession_id' => ['nullable', 'required_if:kind,appraisal_out', 'integer', 'exists:accession,id'],
            'donor_id' => ['nullable', 'integer', 'exists:donor,id'],
            'offered_by' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:20000'],
            'extent' => ['nullable', 'string', 'max:255'],
            'material_dates' => ['nullable', 'string', 'max:255'],
            'date_offered' => ['nullable', 'date'],
        ] + $this->decisionRules());
        $id = DB::transaction(fn () => $this->svc()->create($data, auth()->id()));

        return redirect()->route('accession.offers.show', $id)->with('success', __('Offer recorded.'));
    }

    public function show(int $id)
    {
        $offer = $this->svc()->find($id);
        abort_unless($offer, 404);

        return view('ahg-accession-manage::offers.show', ['offer' => $offer, 'criteria' => json_decode((string) $offer->criteria, true) ?: []] + $this->choices());
    }

    public function decide(Request $request, int $id)
    {
        abort_unless($this->svc()->find($id), 404);
        $data = $request->validate(['outcome' => ['required']] + $this->decisionRules());
        DB::transaction(fn () => $this->svc()->decide($id, $data, auth()->id()));

        return redirect()->route('accession.offers.show', $id)->with('success', __('Outcome recorded.'));
    }

    public function report(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $rows = $this->svc()->report($from, $to);
        if ($request->input('format') === 'csv') {
            $outcomes = $this->svc()->outcomes();
            $reasons = $this->svc()->reasons();

            return new StreamedResponse(function () use ($rows, $outcomes, $reasons) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Kind', 'Outcome', 'Reason', 'Total']);
                foreach ($rows as $r) {
                    fputcsv($out, [$r->kind, $r->outcome ? ($outcomes[$r->outcome] ?? $r->outcome) : 'Open', $r->reason ? ($reasons[$r->reason] ?? $r->reason) : '', $r->total]);
                }
                fclose($out);
            }, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="offers-report.csv"']);
        }

        return view('ahg-accession-manage::offers.report', [
            'rows' => $rows, 'from' => $from, 'to' => $to, 'outcomes' => $this->svc()->outcomes(), 'reasons' => $this->svc()->reasons(),
        ]);
    }

    public function ric(int $id)
    {
        $doc = $this->svc()->toRic($id, rtrim((string) (config('ric.base_uri') ?: url('/')), '/'));
        abort_unless($doc, 404);

        return response()->json($doc, 200, ['Content-Type' => 'application/ld+json'], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }
}
