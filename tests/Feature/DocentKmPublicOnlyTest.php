<?php

/**
 * DocentKmPublicOnlyTest - the exhibition docent takes background text from
 * the knowledge base only out of Heratio's published help guides, never from
 * internal agent notes or source code, whatever the knowledge base returns.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgExhibition\Services\KmContextService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocentKmPublicOnlyTest extends TestCase
{
    public function test_only_help_guide_passages_reach_the_docent(): void
    {
        config(['heratio.km.base_url' => 'https://km.example.test', 'heratio.km.web_api_key' => 'test-key']);
        Http::fake(['km.example.test/*' => Http::response([
            // What a plain ask returns: a generated answer drawn from everything.
            'answer' => 'INTERNAL-ANSWER',
            'results' => [
                ['source' => 'agent', 'category' => 'agent:research', 'text' => 'INTERNAL-AGENT-NOTE'],
                ['source' => 'atom', 'category' => 'atom-source', 'text' => 'INTERNAL-SOURCE-CODE'],
                ['source' => 'heratio', 'category' => 'session-log', 'text' => 'INTERNAL-SESSION-LOG'],
                ['source' => 'heratio', 'category' => 'heratio-help', 'text' => 'Condition reports record an object\'s state.'],
                ['source' => 'heratio', 'category' => 'user-guide [context]', 'text' => 'Photos can be annotated.'],
            ],
        ])]);

        $snippet = app(KmContextService::class)->ask('How are objects checked?');

        $this->assertStringContainsString('Condition reports record', (string) $snippet);
        $this->assertStringContainsString('Photos can be annotated', (string) $snippet);
        foreach (['INTERNAL-ANSWER', 'INTERNAL-AGENT-NOTE', 'INTERNAL-SOURCE-CODE', 'INTERNAL-SESSION-LOG'] as $secret) {
            $this->assertStringNotContainsString($secret, (string) $snippet);
        }
        Http::assertSent(fn ($r) => $r['raw'] === true && $r['source'] === 'heratio');
    }

    public function test_no_help_passage_means_no_background_text(): void
    {
        config(['heratio.km.base_url' => 'https://km.example.test', 'heratio.km.web_api_key' => 'test-key']);
        Http::fake(['km.example.test/*' => Http::response([
            'answer' => 'INTERNAL-ANSWER',
            'results' => [['source' => 'agent', 'category' => 'agent:research', 'text' => 'INTERNAL-AGENT-NOTE']],
        ])]);

        $this->assertNull(app(KmContextService::class)->ask('Who are the partners?'));
    }
}
