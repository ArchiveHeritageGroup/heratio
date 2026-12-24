<?php

/**
 * NerLanguageController - correct the language a NER run assumed, and show
 * the measured quality per language (heratio#1832).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3 or later.
 */

namespace AhgAiServices\Controllers;

use AhgAiServices\Services\NerEvaluationService;
use AhgAiServices\Services\NerLanguageService;
use AhgAiServices\Support\TranslationLanguages;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class NerLanguageController extends Controller
{
    /** A reviewer who may edit the record sets the run's language. */
    public function correct(Request $request, int $extraction)
    {
        $data = $request->validate(['language' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z]{2,3}([_-][A-Za-z]{2,4})?$/']]);
        $run = DB::table('ahg_ner_extraction')->where('id', $extraction)->first();
        abort_unless($run && Schema::hasColumn('ahg_ner_extraction', 'language'), 404);
        abort_unless(\AhgCore\Services\AclService::hasPermission((int) auth()->id(), 'update', (int) $run->object_id), 403);
        $code = NerLanguageService::normalise($data['language']);
        if ($code === null) {
            return back()->withErrors(['language' => __('Not a language code.')]);
        }
        NerLanguageService::correct($extraction, $code, (int) auth()->id());

        return back()->with('success', __('Language of the NER run set to :code.', ['code' => $code]));
    }

    /** Measured NER quality per language (ahg:ner-evaluate runs). */
    public function evaluations()
    {
        $ready = Schema::hasTable('ahg_ner_evaluation');

        return view('ahg-ai-services::ner-evaluations', [
            'ready' => $ready,
            'latest' => $ready ? NerEvaluationService::latestPerLanguage() : collect(),
            'history' => $ready ? DB::table('ahg_ner_evaluation')->orderByDesc('id')->limit(50)->get() : collect(),
            'saLanguages' => array_keys(TranslationLanguages::SA_OFFICIAL),
        ]);
    }
}
