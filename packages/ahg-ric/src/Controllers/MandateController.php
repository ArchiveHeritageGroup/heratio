<?php

/**
 * heratio#1848 - link mandates to an authority record or a function.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgRic\Controllers;

use AhgRic\Services\MandateService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MandateController extends Controller
{
    /** @return object{id:int, slug:string, name:?string, text:?string, type:string} */
    private function entity(string $type, string $slug): object
    {
        $id = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
        $culture = app()->getLocale();
        if ($type === 'actor') {
            abort_unless($id && DB::table('actor')->where('id', $id)->exists(), 404);
            $row = DB::table('actor_i18n')->where('id', $id)->orderByRaw('culture = ? desc', [$culture])->first(['authorized_form_of_name', 'mandates']);
            $name = $row->authorized_form_of_name ?? null;
            $text = $row->mandates ?? null;
            $back = route('actor.show', $slug);
        } else {
            abort_unless($id && DB::table('function_object')->where('id', $id)->exists(), 404);
            $row = DB::table('function_object_i18n')->where('id', $id)->orderByRaw('culture = ? desc', [$culture])->first(['authorized_form_of_name', 'legislation']);
            $name = $row->authorized_form_of_name ?? null;
            $text = $row->legislation ?? null;
            $back = route('function.show', $slug);
        }

        return (object) compact('id', 'slug', 'name', 'text', 'type', 'back');
    }

    public function index(string $type, string $slug)
    {
        $e = $this->entity($type, $slug);
        $svc = new MandateService();

        return view('ahg-ric::mandates.index', [
            'entity' => $e, 'links' => $svc->linksFor($type, $e->id), 'options' => $svc->options(), 'types' => $svc->types(),
        ]);
    }

    public function store(Request $request, string $type, string $slug)
    {
        $e = $this->entity($type, $slug);
        $svc = new MandateService();
        $data = $request->validate([
            'mode' => ['required', Rule::in(['existing', 'new'])],
            'rule_id' => ['nullable', 'required_if:mode,existing', 'integer', 'exists:ric_rule,id'],
            'title' => ['nullable', 'required_if:mode,new', 'string', 'max:1000'],
            'type_id' => ['nullable', Rule::in(array_keys($svc->types()))],
            'citation' => ['nullable', 'string', 'max:500'],
            'jurisdiction' => ['nullable', 'string', 'max:500'],
            'text_url' => ['nullable', 'url', 'max:1024'],
            'in_force_from' => ['nullable', 'date'],
            'in_force_to' => ['nullable', 'date', 'after_or_equal:in_force_from'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'note' => ['nullable', 'string', 'max:5000'],
        ]);
        DB::transaction(function () use ($svc, $data, $e) {
            $ruleId = $data['mode'] === 'new' ? $svc->createMandate($data) : (int) $data['rule_id'];
            $svc->link($ruleId, $e->type, $e->id, $data, auth()->id());
        });

        return redirect()->route('mandates.index', [$type, $slug])->with('success', __('Mandate linked.'));
    }

    public function destroy(string $type, string $slug, int $link)
    {
        $e = $this->entity($type, $slug);
        (new MandateService())->unlink($link, $e->type, $e->id);

        return redirect()->route('mandates.index', [$type, $slug])->with('success', __('Link removed. The mandate itself is kept.'));
    }
}
