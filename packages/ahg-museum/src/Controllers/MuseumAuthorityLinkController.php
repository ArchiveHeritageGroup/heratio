<?php

/**
 * MuseumAuthorityLinkController - link authority records to museum objects (heratio#1815).
 *
 * Kept out of MuseumController so that hotspot does not grow (audit H-26). It
 * extends it only to reuse the same museum service and gates.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgMuseum\Controllers;

use AhgMuseum\Services\MuseumAuthorityLinkService;
use Illuminate\Http\Request;

class MuseumAuthorityLinkController extends MuseumController
{
    /** Link an authority record to museum objects (heratio#1815). */
    public function authorityLink(string $slug)
    {
        $actor = MuseumAuthorityLinkService::actorBySlug($slug) ?? abort(404);

        return view('ahg-museum::museum.authority-link', [
            'actor' => $actor,
            'links' => MuseumAuthorityLinkService::linksForActor((int) $actor->id),
            'roles' => MuseumAuthorityLinkService::roles(),
        ]);
    }

    public function authorityLinkStore(Request $request, string $slug)
    {
        $actor = MuseumAuthorityLinkService::actorBySlug($slug) ?? abort(404);
        $data = $request->validate([
            'identifiers' => 'required|string|max:5000',
            'role' => ['required', 'integer', \Illuminate\Validation\Rule::in(array_keys(MuseumAuthorityLinkService::roles()))],
        ]);
        $made = MuseumAuthorityLinkService::link((int) $actor->id, $data['identifiers'], (int) $data['role'], (int) auth()->id());

        return redirect()->route('museum.authority-link', $slug)
            ->with('success', $made ? trans_choice(':count museum object linked.|:count museum objects linked.', $made) : __('Those objects were already linked in that role.'));
    }

    public function authorityUnlink(string $slug, int $event)
    {
        $actor = MuseumAuthorityLinkService::actorBySlug($slug) ?? abort(404);
        abort_unless(MuseumAuthorityLinkService::unlink((int) $actor->id, $event), 404);

        return redirect()->route('museum.authority-link', $slug)->with('success', __('Link removed.'));
    }
}
