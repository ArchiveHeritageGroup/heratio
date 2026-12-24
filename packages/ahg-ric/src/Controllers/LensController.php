<?php

/**
 * LensController - contextual lenses on the screen (heratio#1798): a user's
 * lenses, made from a preset, from nothing or from an exchanged definition,
 * revised and run; each result shown as a graph and as an accessible table,
 * both from the one kept result and checked again for whoever looks.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace AhgRic\Controllers;

use AhgRic\Lens\LensDefinition;
use AhgRic\Lens\LensError;
use AhgRic\Lens\LensService;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LensController extends Controller
{
    public function __construct(private LensService $lenses) {}

    public function index()
    {
        return view('ahg-ric::lenses.index', ['lenses' => $this->lenses->mine(), 'presets' => $this->labels('ric_lens_preset')]);
    }

    public function create(Request $request)
    {
        $preset = (string) $request->query('preset', '');
        $start = LensDefinition::PRESETS[$preset] ?? ['direction' => 'both', 'depth' => 1, 'predicates' => []];
        $definition = ['title' => '', 'purpose' => '', 'seeds' => [], 'predicates' => array_map([LensDefinition::class, 'iri'], $start['predicates']),
            'direction' => $start['direction'], 'depth' => $start['depth'], 'entityTypes' => [], 'assertionKinds' => ['documented'],
            'reviewStatuses' => ['accepted'], 'limits' => []];

        return $this->form($definition, isset(LensDefinition::PRESETS[$preset]) ? $preset : null, null);
    }

    public function store(Request $request)
    {
        $request->validate(['preset' => 'nullable|string|max:30', 'definition_json' => 'nullable|string|max:200000']);
        $preset = isset(LensDefinition::PRESETS[(string) $request->input('preset')]) ? (string) $request->input('preset') : null;
        try {
            $id = $this->lenses->create($this->parsed($request), $preset);
        } catch (LensError $e) {
            return back()->withInput()->withErrors(['lens' => $e->getMessage()]);
        }

        return redirect()->route('ric.lenses.show', $id)->with('success', __('Lens kept as revision 1.'));
    }

    public function show(int $id)
    {
        $lens = $this->managed($id);
        $revision = $this->lenses->revision($id);

        return view('ahg-ric::lenses.show', ['lens' => $lens, 'revision' => $revision, 'definition' => json_decode($revision->definition, true),
            'revisions' => DB::table('ric_lens_revision')->where('lens_id', $id)->orderByDesc('number')->get(['number', 'created_at']),
            'runs' => $this->lenses->runs($id), 'statuses' => $this->labels('ric_lens_run_status')]);
    }

    public function edit(int $id)
    {
        $lens = $this->managed($id);

        return $this->form(json_decode($this->lenses->revision($id)->definition, true), $lens->preset, $lens);
    }

    public function update(Request $request, int $id)
    {
        $lens = $this->managed($id);
        $request->validate(['definition_json' => 'nullable|string|max:200000']);
        try {
            $number = $this->lenses->revise($lens, $this->parsed($request));
        } catch (LensError $e) {
            return back()->withInput()->withErrors(['lens' => $e->getMessage()]);
        }

        return redirect()->route('ric.lenses.show', $id)->with('success', __('Lens kept as revision :n.', ['n' => $number]));
    }

    public function run(int $id)
    {
        $uuid = $this->lenses->run($this->managed($id));

        return redirect()->route('ric.lenses.result', $uuid);
    }

    /** The current revision in the CDKR exchange form, for another Heratio or RelaRiC to take in. */
    public function definition(int $id)
    {
        $this->managed($id);
        $revision = $this->lenses->revision($id);
        $data = ['revision' => (int) $revision->number] + json_decode($revision->definition, true);

        return response()->json($data, 200, [], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    public function result(string $uuid)
    {
        return $this->resultView($uuid, 'table');
    }

    public function graph(string $uuid)
    {
        return $this->resultView($uuid, 'graph');
    }

    private function resultView(string $uuid, string $view)
    {
        $run = $this->lenses->findRun($uuid);
        abort_if($run === null, 404);
        $lens = $this->lenses->lens((int) $run->lens_id);

        return view('ahg-ric::lenses.result', ['run' => $run, 'lens' => $lens, 'result' => $this->lenses->present($run), 'view' => $view,
            'mayManage' => $lens && $this->lenses->mayManage($lens), 'predicates' => $this->predicateLabels()]);
    }

    private function parsed(Request $request): LensDefinition
    {
        $json = trim((string) $request->input('definition_json', ''));
        if ($json !== '') {
            $data = json_decode($json, true);
            if (! is_array($data) || array_is_list($data)) {
                throw new LensError(__('The lens definition is not a JSON object.'));
            }

            return LensDefinition::parse($data);
        }

        return LensDefinition::parse($this->lenses->fromForm($request->only(['title', 'purpose', 'seeds', 'predicates', 'direction', 'depth',
            'entityTypes', 'assertionKinds', 'reviewStatuses', 'limits'])));
    }

    private function managed(int $id): object
    {
        $lens = $this->lenses->lens($id);
        abort_if($lens === null || ! $this->lenses->mayManage($lens), 404);

        return $lens;
    }

    private function form(array $definition, ?string $preset, ?object $lens)
    {
        $seeds = array_map(fn ($iri) => (string) $iri, $definition['seeds'] ?? []);

        return view('ahg-ric::lenses.form', ['definition' => $definition, 'seedText' => implode("\n", $seeds), 'preset' => $preset, 'lens' => $lens,
            'predicates' => $this->predicateLabels(), 'entityTypes' => array_keys(LensDefinition::ENTITY_TYPES),
            'directions' => $this->labels('ric_lens_direction'), 'kinds' => $this->labels('ric_lens_assertion_kind'),
            'reviews' => $this->labels('ric_lens_review_status'), 'presets' => $this->labels('ric_lens_preset'),
            'ceiling' => LensDefinition::CEILING, 'defaults' => LensDefinition::DEFAULT_LIMITS]);
    }

    /** @return array<string, string> code => label */
    private function labels(string $taxonomy): array
    {
        return DB::table('ahg_dropdown')->where('taxonomy', $taxonomy)->where('is_active', 1)->orderBy('sort_order')->pluck('label', 'code')->all();
    }

    /** Every relation type a lens may follow, full IRI => a readable phrase. */
    private function predicateLabels(): array
    {
        $out = [];
        foreach (array_keys(LensDefinition::knownPredicates()) as $p) {
            $out[LensDefinition::iri($p)] = trim(strtolower(preg_replace('/(?<!^)[A-Z]/', ' $0', substr($p, 5))));
        }

        return $out;
    }
}
