<?php

/**
 * heratio#1862 - reparative review: dashboard, scans, queue, review page,
 * decisions and the optional AI suggestion. Staff who may edit records.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgReparative\Controllers;

use AhgCore\Services\AhgSettingsService;
use AhgCore\Support\DropdownOptions;
use AhgReparative\Services\AiSuggestionService;
use AhgReparative\Services\ContentNoteService;
use AhgReparative\Services\FieldCatalogue;
use AhgReparative\Services\PackService;
use AhgReparative\Services\ReviewService;
use AhgReparative\Services\ScanService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReviewController extends Controller
{
    public const STATUSES = ['open' => 'Open', 'deferred' => 'Deferred', 'accepted' => 'Revision accepted', 'edited' => 'Revision edited', 'kept' => 'Kept as is'];

    public function __construct(private ReviewService $review, private ScanService $scans, private ContentNoteService $notes, private AiSuggestionService $ai)
    {
    }

    public function index()
    {
        return view('reparative::index', [
            'counts' => DB::table('reparative_match')->select('status', DB::raw('COUNT(*) AS n'))->groupBy('status')->pluck('n', 'status'),
            'scans' => DB::table('reparative_scan')->orderByDesc('id')->limit(10)->get(),
            'packs' => DB::table('reparative_pack')->where('is_active', 1)->orderBy('name')->get(),
            'types' => collect(FieldCatalogue::TYPES)->map(fn ($t, $k) => FieldCatalogue::label($k))->all(),
            'aiEnabled' => AiSuggestionService::enabled(),
        ]);
    }

    public function scan(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in(['all', 'collection', 'record', 'changed'])],
            'entity_type' => ['nullable', Rule::in(array_keys(FieldCatalogue::TYPES))],
            'target' => ['nullable', 'required_if:scope,collection,record', 'string', 'max:255'],
        ]);
        $type = in_array($data['scope'], ['collection'], true) ? 'information_object' : ($data['entity_type'] ?? 'information_object');
        $id = null;
        if (in_array($data['scope'], ['collection', 'record'], true)) {
            $id = $this->resolve((string) $data['target'], $type);
            if ($id === null) {
                return back()->withInput()->withErrors(['target' => __('No record was found for that slug or id.')]);
            }
        }
        $scan = $this->scans->run($data['scope'], $id, $type, 'user', (int) auth()->id());
        if ($scan->status !== 'finished') {
            return back()->withErrors(['scope' => __('The scan failed: :e', ['e' => $scan->error])]);
        }

        return redirect()->route('reparative.queue', $id && $data['scope'] === 'collection' ? ['collection_id' => $id] : [])
            ->with('success', __(':records records and :fields fields scanned; :matches matches found.', ['records' => $scan->records_scanned, 'fields' => $scan->fields_scanned, 'matches' => $scan->matches_found]));
    }

    public function queue(Request $request)
    {
        $f = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(self::STATUSES))],
            'severity' => ['nullable', 'string', 'max:20'],
            'category' => ['nullable', 'string', 'max:100'],
            'entity_type' => ['nullable', Rule::in(array_keys(FieldCatalogue::TYPES))],
            'collection_id' => ['nullable', 'integer'],
            'pack_id' => ['nullable', 'integer'],
        ]);
        $f['status'] ??= 'open';
        $matches = DB::table('reparative_match as m')->join('reparative_rule as r', 'r.id', '=', 'm.rule_id')
            ->where('m.status', $f['status'])
            ->when($f['severity'] ?? null, fn ($q, $v) => $q->where('m.severity', $v))
            ->when($f['category'] ?? null, fn ($q, $v) => $q->where('m.category', $v))
            ->when($f['entity_type'] ?? null, fn ($q, $v) => $q->where('m.entity_type', $v))
            ->when($f['collection_id'] ?? null, fn ($q, $v) => $q->where('m.collection_id', $v))
            ->when($f['pack_id'] ?? null, fn ($q, $v) => $q->where('m.pack_id', $v))
            ->select('m.*', 'r.term')
            ->orderByRaw("FIELD(m.severity, 'high', 'medium', 'low')")->orderBy('m.id')
            ->paginate(50)->withQueryString();
        $matches->getCollection()->transform(fn ($m) => tap($m, fn ($m) => $m->record = FieldCatalogue::describe($m->entity_type, (int) $m->entity_id)));

        return view('reparative::queue', $this->lookups() + ['matches' => $matches, 'filters' => $f, 'statuses' => self::STATUSES]);
    }

    public function show(int $match)
    {
        $m = $this->review->match($match);
        $text = FieldCatalogue::read($m->entity_type, (int) $m->entity_id, $m->culture, $m->field_name);
        $fresh = $text !== null && hash('sha256', $text) === $m->text_hash;
        $suggestion = $m->ai_suggestion ? json_decode($m->ai_suggestion, true) : null;

        return view('reparative::match', $this->lookups() + [
            'm' => $m, 'record' => FieldCatalogue::describe($m->entity_type, (int) $m->entity_id), 'text' => $text, 'fresh' => $fresh,
            'proposal' => $fresh ? (($suggestion['kind'] ?? '') === 'revision' ? $suggestion['text'] : $this->review->proposal($m, $text)) : $text,
            'suggestion' => $suggestion, 'alternatives' => json_decode((string) $m->alternatives, true) ?: [],
            'history' => $this->review->history($m->entity_type, (int) $m->entity_id), 'notes' => $this->notes->forEntity($m->entity_type, (int) $m->entity_id),
            'noteTypes' => ContentNoteService::types(), 'aiEnabled' => AiSuggestionService::enabled(), 'aiBlocked' => $this->ai->blocked($m),
            'blur' => AhgSettingsService::getBool('reparative_blur_severe', true),
        ]);
    }

    public function decide(Request $request, int $match)
    {
        $data = $request->validate([
            'outcome' => ['required', Rule::in(array_intersect(DropdownOptions::codes('reparative_decision_outcome', array_keys(ReviewService::OUTCOMES)), array_keys(ReviewService::OUTCOMES)))],
            'revised_text' => ['nullable', 'required_if:outcome,accept,edit', 'string', 'max:65000'],
            'reason' => ['nullable', 'required_if:outcome,keep', 'string', 'max:2000'],
            'note' => ['nullable', 'string', 'max:5000'],
            'note_type' => ['nullable', 'required_with:note', Rule::in(array_keys(ContentNoteService::types()))],
            'note_public' => ['nullable', 'boolean'],
            'ai_used' => ['nullable', 'boolean'],
        ], [
            'reason.required_if' => __('Give a reason for keeping the wording as it is, for example that it is a quoted historical title.'),
            'revised_text.required_if' => __('Enter the revised text.'),
        ]);
        $m = $this->review->match($match);
        $aiUsed = ! empty($data['ai_used']) && $m->ai_suggestion;
        $decision = $this->review->decide($match, $data['outcome'], $data['revised_text'] ?? null, $data['reason'] ?? null, (int) auth()->id(), (bool) $aiUsed);
        if ($aiUsed) {
            $ai = json_decode($m->ai_suggestion, true);
            $this->ai->recordReview((int) $decision->id, trim((string) ($ai['text'] ?? '')) !== trim((string) ($data['revised_text'] ?? $data['note'] ?? '')), $data['reason'] ?? null);
        }
        if (! empty($data['note'])) {
            $this->notes->save(['entity_type' => $m->entity_type, 'entity_id' => $m->entity_id, 'note_type' => $data['note_type'], 'note' => $data['note'],
                'culture' => $m->culture ?: app()->getLocale(), 'is_public' => $data['note_public'] ?? false, 'decision_id' => $decision->id, 'ai_assisted' => $aiUsed], null, (int) auth()->id());
        }
        $next = DB::table('reparative_match')->where('status', 'open')->where('id', '>', $match)->orderBy('id')->value('id');

        return ($next ? redirect()->route('reparative.match', $next) : redirect()->route('reparative.queue'))
            ->with('success', __('Decision recorded: :o.', ['o' => DropdownOptions::resolve('reparative_decision_outcome', [])[$data['outcome']] ?? $data['outcome']]));
    }

    public function suggest(Request $request, int $match)
    {
        $data = $request->validate(['kind' => ['required', Rule::in(['revision', 'note'])]]);
        $res = $this->ai->suggest($this->review->match($match), $data['kind']);

        return redirect()->route('reparative.match', $match)->with($res['ok'] ? 'success' : 'error', $res['ok'] ? __('Suggestion received. Review it before using it.') : $res['reason']);
    }

    public function history(string $type, int $entity)
    {
        abort_unless(isset(FieldCatalogue::TYPES[$type]), 404);

        return view('reparative::history', [
            'type' => $type, 'entity' => $entity, 'record' => FieldCatalogue::describe($type, $entity),
            'history' => $this->review->history($type, $entity), 'notes' => $this->notes->forEntity($type, $entity),
            'noteTypes' => ContentNoteService::types(), 'versioned' => FieldCatalogue::VERSIONED[$type] ?? null,
        ]);
    }

    private function lookups(): array
    {
        return [
            'categories' => DropdownOptions::resolve(PackService::CATEGORY_TAXONOMY, []),
            'severities' => DropdownOptions::resolve(PackService::SEVERITY_TAXONOMY, ['high' => 'High', 'medium' => 'Medium', 'low' => 'Low']),
            'outcomes' => DropdownOptions::known('reparative_decision_outcome', ['accept' => __('Revision accepted'), 'edit' => __('Revision edited and accepted'), 'keep' => __('Kept as is'), 'defer' => __('Deferred')]),
            'types' => collect(FieldCatalogue::TYPES)->map(fn ($t, $k) => FieldCatalogue::label($k))->all(),
        ];
    }

    /** A slug or numeric id to an entity id of the given kind. */
    public static function resolve(string $target, string $type): ?int
    {
        $target = trim($target);
        $id = ctype_digit($target) ? (int) $target : (int) DB::table('slug')->where('slug', $target)->value('object_id');
        if ($id <= 0) {
            return null;
        }
        $table = FieldCatalogue::TYPES[$type][0];
        $key = FieldCatalogue::TYPES[$type][1];

        return DB::table($table)->where($key, $id)->exists() ? $id : null;
    }
}
