<?php

/**
 * heratio#1847 - place details: dated names, dated hierarchy, coordinates
 * and the authority match the archivist accepts.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTermTaxonomy\Controllers;

use AhgTermTaxonomy\Services\PlaceService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PlaceController extends Controller
{
    private function place(string $slug): object
    {
        $id = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
        $svc = new PlaceService();
        abort_unless($id && $svc->isPlace($id), 404);
        $name = DB::table('term_i18n')->where('id', $id)->orderByRaw('culture = ? desc', [app()->getLocale()])->value('name');

        return (object) ['id' => $id, 'slug' => $slug, 'name' => $name];
    }

    private function back(string $slug, string $msg)
    {
        return redirect()->route('term.place', $slug)->with('success', $msg);
    }

    public function show(Request $request, string $slug)
    {
        $p = $this->place($slug);
        $svc = new PlaceService();
        $q = trim((string) $request->input('q', ''));

        return view('ahg-term-taxonomy::place', [
            'place' => $p,
            'ric' => $svc->ricPlace($p->id) ?? ($svc->syncFromTerm($p->id) ? $svc->ricPlace($p->id) : null),
            'names' => $svc->names($p->id),
            'nameTypes' => $svc->nameTypes(),
            'hierarchy' => $svc->hierarchy($p->id),
            'matches' => $svc->acceptedMatches($p->id),
            'query' => $q,
            'candidates' => ($q !== '' && auth()->check()) ? $svc->lookup($q) : [],
            'placeOptions' => DB::table('term')->join('term_i18n as ti', fn ($j) => $j->on('ti.id', '=', 'term.id')->where('ti.culture', app()->getLocale()))
                ->where('term.taxonomy_id', PlaceService::PLACE_TAXONOMY)->where('term.id', '!=', $p->id)
                ->orderBy('ti.name')->limit(2000)->pluck('ti.name', 'term.id')->all(),
        ]);
    }

    public function addName(Request $request, string $slug)
    {
        $p = $this->place($slug);
        $svc = new PlaceService();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:500'],
            'language' => ['nullable', 'string', 'max:16'],
            'name_type' => ['nullable', Rule::in(array_keys($svc->nameTypes()))],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_preferred' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        $svc->addName($p->id, $data, auth()->id());

        return $this->back($slug, __('Name added.'));
    }

    public function removeName(string $slug, int $name)
    {
        (new PlaceService())->removeName($this->place($slug)->id, $name);

        return $this->back($slug, __('Name removed.'));
    }

    public function addParent(Request $request, string $slug)
    {
        $p = $this->place($slug);
        $data = $request->validate([
            'parent_term_id' => ['required', 'integer', Rule::exists('term', 'id')->where('taxonomy_id', PlaceService::PLACE_TAXONOMY)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
        (new PlaceService())->addParent($p->id, (int) $data['parent_term_id'], $data);

        return $this->back($slug, __('Place added to the hierarchy.'));
    }

    public function removeParent(string $slug, int $parent)
    {
        (new PlaceService())->removeParent($this->place($slug)->id, $parent);

        return $this->back($slug, __('Removed from the hierarchy.'));
    }

    public function coordinates(Request $request, string $slug)
    {
        $p = $this->place($slug);
        $data = $request->validate([
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
        ]);
        (new PlaceService())->setCoordinates($p->id, isset($data['latitude']) ? (float) $data['latitude'] : null, isset($data['longitude']) ? (float) $data['longitude'] : null);

        return $this->back($slug, __('Coordinates saved.'));
    }

    public function acceptMatch(Request $request, string $slug)
    {
        $p = $this->place($slug);
        $data = $request->validate([
            'source' => ['required', 'string', 'max:30'],
            'external_id' => ['nullable', 'string', 'max:100'],
            'external_uri' => ['required', 'url', 'max:1024', 'regex:#^https://(www\.geonames\.org|sws\.geonames\.org|www\.wikidata\.org)/#'],
            'authorized_name' => ['nullable', 'string', 'max:1024'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);
        (new PlaceService())->acceptMatch($p->id, $data, auth()->id());

        return $this->back($slug, __('Authority match accepted.'));
    }
}
