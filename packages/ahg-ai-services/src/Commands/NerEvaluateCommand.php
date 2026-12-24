<?php

/**
 * ahg:ner-evaluate - measure NER quality for one language against an
 * annotated JSONL file (heratio#1832). Makes real NER calls through the AHG
 * gateway, so it runs only inside the allowed hours (ner_evaluate_hours).
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3 or later.
 */

namespace AhgAiServices\Commands;

use AhgAiServices\Services\NerEvaluationService;
use AhgAiServices\Services\NerLanguageService;
use Illuminate\Console\Command;

class NerEvaluateCommand extends Command
{
    protected $signature = 'ahg:ner-evaluate
        {--lang= : Language of the sentences, ISO 639 code (zu, st, af, en ...)}
        {--file= : Annotated JSONL file (see the NER user guide for the format)}';

    protected $description = 'Measure NER precision, recall and F1 for one language against annotated sentences';

    public function handle(NerEvaluationService $svc): int
    {
        $lang = NerLanguageService::normalise((string) $this->option('lang'));
        $file = (string) $this->option('file');
        if ($lang === null || $file === '') {
            $this->error('Give --lang (an ISO 639 code) and --file (an annotated JSONL file).');

            return self::INVALID;
        }
        try {
            NerEvaluationService::readFile($file);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::INVALID;
        }
        if (! NerEvaluationService::allowedNow()) {
            $this->error('Outside the hours set for live NER calls (setting ner_evaluate_hours). Nothing was sent.');

            return self::FAILURE;
        }

        $r = $svc->evaluate($file, $lang);
        $fmt = fn ($v) => $v === null ? '-' : number_format((float) $v, 3);
        $rows = [];
        foreach ($r['score']['per_type'] as $type => $c) {
            $rows[] = [$type, $c['tp'], $c['fp'], $c['fn'], $fmt($c['precision']), $fmt($c['recall']), $fmt($c['f1'])];
        }
        $m = $r['score']['micro'];
        $rows[] = ['all', $m['tp'], $m['fp'], $m['fn'], $fmt($m['precision']), $fmt($m['recall']), $fmt($m['f1'])];
        $this->info("Language {$lang}, model {$r['model']}, {$r['sample_size']} sentences (run #{$r['id']}).");
        $this->table(['Type', 'TP', 'FP', 'FN', 'Precision', 'Recall', 'F1'], $rows);

        return self::SUCCESS;
    }
}
