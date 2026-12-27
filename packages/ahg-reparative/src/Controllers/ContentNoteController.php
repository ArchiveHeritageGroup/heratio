<?php

/**
 * heratio#1862 - historical-context and content notes on records.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Controllers;

use AhgReparative\Services\ContentNoteService;
use AhgReparative\Services\FieldCatalogue;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ContentNoteController extends Controller
{
    public function __construct(private ContentNoteService $notes)
    {
    }

    public function index()
    {
        $notes = $this->notes->all();
        $notes->getCollection()->transform(fn ($n) => tap($n, fn ($n) => $n->record = FieldCatalogue::describe($n->entity_type, (int) $n->entity_id)));

        return view('reparative::notes', [
            'notes' => $notes, 'noteTypes' => ContentNoteService::types(),
            'types' => collect(FieldCatalogue::TYPES)->map(fn ($t, $k) => FieldCatalogue::label($k))->all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'entity_type' => ['required', Rule::in(array_keys(FieldCatalogue::TYPES))],
            'target' => ['required', 'string', 'max:255'],
        ]);
        $id = ReviewController::resolve($data['target'], $data['entity_type']);
        if ($id === null) {
            return back()->withInput()->withErrors(['target' => __('No record was found for that slug or id.')]);
        }
        $this->notes->save($data + ['entity_id' => $id], null, (int) auth()->id());

        return back()->with('success', __('Content note saved.'));
    }

    public function update(Request $request, int $note)
    {
        abort_unless(DB::table('reparative_content_note')->where('id', $note)->exists(), 404);
        $this->notes->save($request->validate($this->rules()), $note, (int) auth()->id());

        return back()->with('success', __('Content note saved.'));
    }

    public function destroy(int $note)
    {
        $this->notes->delete($note);

        return back()->with('success', __('Content note removed.'));
    }

    private function rules(): array
    {
        return [
            'note_type' => ['required', Rule::in(array_keys(ContentNoteService::types()))],
            'note' => ['required', 'string', 'max:5000'],
            'culture' => ['required', 'string', 'max:16', 'regex:/^[a-zA-Z]{2,3}([_-][a-zA-Z0-9]{2,8})*$/'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }
}
