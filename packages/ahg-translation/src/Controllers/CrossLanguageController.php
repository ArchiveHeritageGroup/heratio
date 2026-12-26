<?php

/**
 * heratio#1852 - reviewed translations of descriptions.
 *
 *   GET  /admin/translation/reviews                         queue + coverage report
 *   POST /admin/translation/reviews/{id}/request            machine draft for review
 *   GET  /admin/translation/reviews/{id}/{culture}          review one draft
 *   POST /admin/translation/reviews/{id}/{culture}/approve  becomes the record's translation
 *   POST /admin/translation/reviews/{id}/{culture}/reject   set aside
 *
 * All behind auth + acl:translate. "Read in [language]" for visitors is the
 * existing /read/{slug}?lang= page.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace AhgTranslation\Controllers;

use AhgTranslation\Services\CrossLanguage\LanguageLabel;
use AhgTranslation\Services\CrossLanguage\TranslationReviewService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class CrossLanguageController extends Controller
{
    private const CULTURE = 'regex:/^[a-z]{2,3}$/';

    public function __construct(private TranslationReviewService $reviews)
    {
    }

    public function index()
    {
        return view('ahg-translation::cross-language.reviews', [
            'coverage' => $this->reviews->coverage(),
            'queue' => $this->reviews->queue(),
        ]);
    }

    public function request(Request $request, int $id)
    {
        $this->record($id);
        $data = $request->validate(['lang' => ['required', 'string', self::CULTURE]]);
        $r = $this->reviews->requestDraft($id, $data['lang'], (int) auth()->id());
        if (! $r['ok']) {
            return back()->with('error', $r['reason']);
        }

        return redirect()->route('ahgtranslation.reviews.show', [$id, $data['lang']])->with('success', __(':n fields translated by machine and waiting for review.', ['n' => $r['queued']]));
    }

    public function show(int $id, string $culture)
    {
        $record = $this->record($id);
        abort_unless(preg_match('/^[a-z]{2,3}$/', $culture) === 1, 404);

        return view('ahg-translation::cross-language.review', [
            'record' => $record,
            'culture' => $culture,
            'language' => LanguageLabel::of($culture),
            'rows' => $this->reviews->pending($id, $culture),
            'existing' => DB::table('information_object_i18n')->where('id', $id)->where('culture', $culture)->first(),
            'fieldLabels' => TranslationReviewService::FIELDS,
        ]);
    }

    public function approve(Request $request, int $id, string $culture)
    {
        $this->record($id);
        $data = $request->validate([
            'text' => 'array',
            'text.*' => 'nullable|string|max:65000',
            'overwrite' => 'nullable|boolean',
        ]);
        $edited = array_intersect_key((array) ($data['text'] ?? []), TranslationReviewService::FIELDS);
        $r = $this->reviews->approve($id, $culture, (int) auth()->id(), $edited, (bool) ($data['overwrite'] ?? false));
        if (! $r['ok']) {
            return back()->withInput()->with('error', $r['reason']);
        }

        return redirect()->route('ahgtranslation.reviews.index')->with('success', __('The :lang translation is now part of the record.', ['lang' => LanguageLabel::of($culture)]));
    }

    public function reject(Request $request, int $id, string $culture)
    {
        $this->record($id);
        $data = $request->validate(['note' => 'nullable|string|max:2000']);
        $this->reviews->reject($id, $culture, (int) auth()->id(), $data['note'] ?? null);

        return redirect()->route('ahgtranslation.reviews.index')->with('notice', __('The draft was rejected.'));
    }

    /** The description, with its slug and title in its own language; 404 when there is none. */
    private function record(int $id): object
    {
        $source = $this->reviews->sourceCulture($id);
        $row = DB::table('information_object as io')
            ->leftJoin('information_object_i18n as i', fn ($j) => $j->on('i.id', '=', 'io.id')->where('i.culture', '=', $source))
            ->leftJoin('slug as s', 's.object_id', '=', 'io.id')
            ->where('io.id', $id)->where('io.id', '<>', 1)
            ->select('io.id', 'io.source_culture', 'i.title', 's.slug')->first();
        abort_if($row === null, 404);

        return $row;
    }
}
