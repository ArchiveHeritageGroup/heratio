<?php

/**
 * heratio#1846 - review the provenance proposed from linked accessions.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgAccessionManage\Controllers;

use AhgAccessionManage\Services\ProvenanceProposalService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProvenanceProposalController extends Controller
{
    private function description(string $slug): object
    {
        $io = DB::table('slug')
            ->join('information_object as io', 'io.id', '=', 'slug.object_id')
            ->where('slug.slug', $slug)
            ->select('io.id', 'io.source_culture', 'slug.slug')->first();
        abort_unless($io, 404);
        $i18n = DB::table('information_object_i18n')->where('id', $io->id)
            ->orderByRaw('culture = ? desc', [$io->source_culture])
            ->select('title', 'archival_history', 'acquisition')->first();

        return (object) ((array) $io + (array) ($i18n ?? []));
    }

    public function index(string $slug)
    {
        $io = $this->description($slug);
        $svc = new ProvenanceProposalService(app()->getLocale());

        return view('ahg-accession-manage::provenance-proposals', [
            'io' => $io,
            'proposals' => $svc->forDescription((int) $io->id),
            'statusLabels' => DB::table('ahg_dropdown')->where('taxonomy', 'provenance_proposal_status')->pluck('label', 'code')->all(),
            'userNames' => DB::table('user')->pluck('username', 'id')->all(),
        ]);
    }

    public function decide(Request $request, string $slug)
    {
        $io = $this->description($slug);
        $data = $request->validate([
            'proposal_id' => ['required', 'integer', Rule::exists(ProvenanceProposalService::TABLE, 'id')->where('information_object_id', $io->id)],
            'action' => ['required', Rule::in(array_merge(ProvenanceProposalService::ACTIONS, ['acknowledge']))],
            'text' => ['nullable', 'string', 'max:65000', 'required_if:action,edited'],
        ]);
        $svc = new ProvenanceProposalService(app()->getLocale());
        if ($data['action'] === 'acknowledge') {
            $svc->acknowledge((int) $data['proposal_id'], auth()->id());
            $msg = __('The accession change is marked as seen. The description was not changed.');
        } else {
            $svc->decide((int) $data['proposal_id'], $data['action'], $data['text'] ?? null, auth()->id());
            $msg = $data['action'] === 'declined' ? __('Proposal declined. The description was not changed.') : __('Provenance written to the description.');
        }

        return redirect()->route('provenance-proposals.index', $io->slug)->with('success', $msg);
    }
}
