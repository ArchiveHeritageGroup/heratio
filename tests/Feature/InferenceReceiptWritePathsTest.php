<?php

/**
 * InferenceReceiptWritePathsTest - every AI service path that calls the
 * EU AI Act Article 12 InferenceLogger actually appends a signed receipt
 * to ai_inference_log for an inference. The gateway is faked with
 * Http::fake and stray requests are refused, so nothing leaves the host.
 *
 * Covered: LlmService::complete and ::completeFull (gateway Ollama path;
 * ChatbotService and DocumentFieldExtractor reach the log only through
 * completeFull), GuardrailService::inspect, HtrService::extract,
 * NerService::extract (gateway API path), DonutService::extract,
 * EmbeddedMetadataContextService::logContextEvent and the C2PA
 * WriteC2paSidecar listener.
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

use AhgAiServices\DTO\AiContextHints;
use AhgAiServices\Services\DonutService;
use AhgAiServices\Services\EmbeddedMetadataContextService;
use AhgAiServices\Services\GuardrailService;
use AhgAiServices\Services\HtrService;
use AhgAiServices\Services\LlmService;
use AhgAiServices\Services\NerService;
use AhgC2pa\Events\AiOutputProduced;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InferenceReceiptWritePathsTest extends TestCase
{
    use DatabaseTransactions;

    private const LLM_TEXT = 'A fake gateway answer for the receipt test.';

    private int $startSeq;

    protected function setUp(): void
    {
        parent::setUp();
        $this->startSeq = (int) (DB::table('ai_inference_log')->max('seq') ?? -1);

        // One fake gateway for every path; anything else is a stray request.
        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            if (str_ends_with($url, '/ollama/api/generate')) {
                return Http::response(['model' => 'fake-llm:1b', 'response' => self::LLM_TEXT, 'prompt_eval_count' => 3, 'eval_count' => 5]);
            }
            if (str_ends_with($url, '/ner/extract')) {
                return Http::response(['success' => true, 'model' => 'fake-ner', 'model_version' => '1', 'entities' => ['persons' => ['Jan Smit'], 'organizations' => [], 'places' => [], 'dates' => []]]);
            }
            if (str_ends_with($url, '/extract')) {
                return Http::response(['model' => 'fake-vision', 'model_version' => '2', 'text' => 'fake read']);
            }

            return Http::response('unexpected '.$url, 404);
        });
    }

    /** Receipts written since setUp for one service, oldest first. */
    private function receipts(string $service): \Illuminate\Support\Collection
    {
        return DB::table('ai_inference_log')->where('seq', '>', $this->startSeq)->where('service', $service)->orderBy('seq')->get();
    }

    private function assertOneReceipt(string $service, ?string $outputBody = null): object
    {
        $rows = $this->receipts($service);
        $this->assertCount(1, $rows, "expected one {$service} receipt");
        $row = $rows->first();
        $this->assertSame(64, strlen($row->entry_hash));
        $this->assertNotSame('', $row->signature);
        if ($outputBody !== null) {
            $this->assertSame(hash('sha256', $outputBody), $row->output_fingerprint);
        }

        return $row;
    }

    private function llmConfig(): int
    {
        return (int) DB::table('ahg_llm_config')->insertGetId([
            'provider' => 'ollama', 'name' => 'receipt-test-'.uniqid(), 'is_active' => 1, 'is_default' => 0,
            'endpoint_url' => 'https://ai.theahg.co.za/ai/v1', 'model' => 'fake-llm:1b', 'max_tokens' => 50, 'timeout_seconds' => 5,
        ]);
    }

    private function tempFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'receipt-test-');
        file_put_contents($path, 'fake image bytes');
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }

    public function test_llm_complete_writes_a_receipt(): void
    {
        $text = app(LlmService::class)->complete('Describe this record.', ['config_id' => $this->llmConfig()]);

        $this->assertSame(self::LLM_TEXT, $text);
        $row = $this->assertOneReceipt('llm', self::LLM_TEXT);
        $this->assertSame('fake-llm:1b', $row->model_id);
    }

    public function test_llm_complete_full_writes_a_receipt(): void
    {
        $res = app(LlmService::class)->completeFull('system text', 'user text', $this->llmConfig());

        $this->assertTrue($res['success']);
        $row = $this->assertOneReceipt('llm', self::LLM_TEXT);
        $this->assertSame(hash('sha256', "system:system text\nuser:user text"), $row->input_fingerprint);
    }

    public function test_llm_call_also_receipts_the_guardrail_decision(): void
    {
        app(LlmService::class)->completeFull('system text', 'user text', $this->llmConfig());

        $this->assertCount(1, $this->receipts('guardrail'));
    }

    public function test_guardrail_inspect_writes_a_receipt(): void
    {
        (new GuardrailService())->inspect(['provider' => 'ollama', 'system_prompt' => '', 'user_prompt' => 'hello']);

        $row = $this->assertOneReceipt('guardrail');
        $this->assertSame(hash('sha256', 'user:hello'), $row->input_fingerprint);
    }

    public function test_htr_extract_writes_a_receipt(): void
    {
        $this->assertNotNull(app(HtrService::class)->extract($this->tempFile()));

        $row = $this->assertOneReceipt('htr');
        $this->assertSame('fake-vision', $row->model_id);
    }

    public function test_ner_extract_writes_a_receipt(): void
    {
        $out = app(NerService::class)->extract('Jan Smit wrote to the council.');

        $this->assertIsArray($out);
        $row = $this->assertOneReceipt('ner');
        $this->assertSame('fake-ner', $row->model_id);
    }

    public function test_donut_extract_writes_a_receipt(): void
    {
        $this->assertNotNull(app(DonutService::class)->extract($this->tempFile()));

        $row = $this->assertOneReceipt('donut');
        $this->assertSame('fake-vision', $row->model_id);
    }

    public function test_embedded_context_event_writes_a_receipt(): void
    {
        app(EmbeddedMetadataContextService::class)->logContextEvent('llm', 4242, new AiContextHints(dateHint: '1952'));

        $row = $this->assertOneReceipt('inference_context_used');
        $this->assertSame(hash('sha256', 'digital_object:4242'), $row->input_fingerprint);
    }

    public function test_c2pa_listener_links_the_output_into_the_chain(): void
    {
        Event::dispatch(new AiOutputProduced(4242, 'ai-generated', 'fake-llm:1b', null, self::LLM_TEXT));

        $row = $this->assertOneReceipt('c2pa', self::LLM_TEXT);
        $this->assertSame('fake-llm:1b', $row->model_id);
    }

    public function test_receipts_written_here_form_a_valid_chain(): void
    {
        app(LlmService::class)->completeFull('s', 'u', $this->llmConfig());

        $rows = DB::table('ai_inference_log')->where('seq', '>', $this->startSeq)->orderBy('seq')->get();
        $this->assertGreaterThanOrEqual(2, $rows->count());
        $prev = DB::table('ai_inference_log')->where('seq', $this->startSeq)->value('entry_hash');
        foreach ($rows as $row) {
            if ($prev !== null) {
                $this->assertSame($prev, $row->prev_hash);
            }
            $prev = $row->entry_hash;
        }
    }
}
