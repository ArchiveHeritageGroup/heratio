<?php

/**
 * ActorSplitController - split one authority record into two (heratio#1816).
 *
 * Kept out of ActorController so that hotspot does not grow (audit H-26). It
 * extends it only to reuse the same record gates (getActorById) and form
 * choices.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgActorManage\Controllers;

use AhgActorManage\Services\AuthoritySplitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ActorSplitController extends ActorController
{
    /** Split one authority record into two (heratio#1816). */
    public function split(int $id, AuthoritySplitService $splitter)
    {
        $actor = $this->getActorById($id) ?? abort(404);
        abort_unless(\AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', $id), 403);

        return view('ahg-actor-manage::authority.split', [
            'actor' => $actor,
            'parts' => $splitter->parts($id),
            'entityTypes' => $this->service->getFormChoices()['entityTypes'],
        ]);
    }

    public function splitStore(Request $request, int $id, AuthoritySplitService $splitter)
    {
        $actor = $this->getActorById($id) ?? abort(404);
        abort_unless(\AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', $id), 403);
        $data = $request->validate([
            'authorized_form_of_name' => 'required|string|max:1024',
            'entity_type_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('term', 'id')->where('taxonomy_id', 32)],
            'dates_of_existence' => 'nullable|string|max:1024',
            'notes' => 'nullable|string|max:5000',
            'names' => 'array', 'names.*' => 'integer',
            'relations' => 'array', 'relations.*' => 'integer',
            'links' => 'array', 'links.*' => ['string', 'regex:/^(event|relation):\d+$/'],
        ]);
        $newId = $splitter->split($id, $data, (int) auth()->id());
        $slug = DB::table('slug')->where('object_id', $newId)->value('slug');

        return redirect()->route('actor.show', $slug)->with('success', __('Split from :name. Check both records.', ['name' => $actor->name]));
    }
}
