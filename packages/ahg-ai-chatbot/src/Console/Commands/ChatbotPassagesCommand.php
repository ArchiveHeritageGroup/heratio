<?php

/**
 * ChatbotPassagesCommand - heratio#1792
 *
 * (Re)builds the chatbot's passages from the text inside records' files and
 * embeds them into Qdrant through the AHG AI gateway.
 *
 *   php artisan ahg:chatbot-passages                 every record with file text
 *   php artisan ahg:chatbot-passages --record=123    one or more records
 *   php artisan ahg:chatbot-passages --no-embed      split and store only
 *   php artisan ahg:chatbot-passages --embed-only    embed what is waiting
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace AhgAiChatbot\Console\Commands;

use AhgAiChatbot\Services\PassageIndexService;
use Illuminate\Console\Command;

class ChatbotPassagesCommand extends Command
{
    protected $signature = 'ahg:chatbot-passages
        {--record=* : Only these record ids}
        {--no-embed : Split and store passages, but do not embed them}
        {--embed-only : Only embed passages that are waiting}
        {--batch=200 : Passages embedded per Qdrant write}';

    protected $description = 'Build chatbot passages (with page pointers) from OCR and transcript text, and embed them through the AI gateway';

    public function handle(PassageIndexService $index): int
    {
        if (! $this->option('embed-only')) {
            $ids = array_map('intval', (array) $this->option('record')) ?: $index->candidateRecordIds();
            $total = ['records' => 0, 'passages' => 0, 'withheld' => 0];
            foreach (array_chunk($ids, 100) as $chunk) {
                foreach ($index->rebuild($chunk) as $k => $v) {
                    $total[$k] += $v;
                }
            }
            $this->info(sprintf('Passages: %d from %d records (%d records withheld - not public, screened, redacted or opted out).',
                $total['passages'], $total['records'], $total['withheld']));
        }
        if ($this->option('no-embed')) {
            return self::SUCCESS;
        }

        $embedded = 0;
        $failed = 0;
        $after = 0;
        do {
            $r = $index->embedPending(max(1, (int) $this->option('batch')), $after);
            $embedded += $r['embedded'];
            $failed += $r['failed'];
            $after = $r['last'];
        } while ($after > 0);
        $this->info(sprintf('Embedded into %s: %d, failed: %d.', PassageIndexService::collection(), $embedded, $failed));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
