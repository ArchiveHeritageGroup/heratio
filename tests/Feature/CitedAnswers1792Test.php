<?php

/**
 * CitedAnswers1792Test - heratio#1792: the chatbot answers collection questions
 * from passages of file text, citing record and page, and never from a record
 * the asker may not see.
 *
 * No live AI: embeddings, Qdrant and the model are all Http::fake'd and any
 * other request is refused.
 *
 * Copyright (C) 2026 Johan Pieterse
 * AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiChatbot\Services\ChatbotService;
use AhgAiChatbot\Services\PassageIndexService;
use AhgAiChatbot\Services\PassageRetriever;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use AhgCore\Support\StatusRow;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CitedAnswers1792Test extends TestCase
{
    use DatabaseTransactions;

    private const PAGE1 = 'Annual report of the gardens committee listing roses and hedges planted that spring.';
    private const PAGE2 = 'The meeting of the Board was held in Bloemfontein on 4 March 1952 with Mr Pretorius in the chair.';
    private const SECRET = 'Confidential minute: the Board met secretly in Bloemfontein to discuss the Kimberley land sale.';

    /** @var array<string,int> published | draft => record id */
    private array $io = [];

    /** @var array<string,int> published | draft => digital object id */
    private array $do = [];

    /** Model replies to hand back, in order. */
    private array $replies = [];

    /** System prompts the fake model received. */
    private array $prompts = [];

    /** @var array<int,mixed> temperature sent with each model call */
    private array $temperatures = [];

    /** Passage ids the fake passage collection returns. */
    private array $vectorHits = [];

    /** Record hits the fake record collection returns. */
    private array $recordHits = [];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ahg_chatbot_passage', 'iiif_ocr_text', 'digital_object', 'ahg_llm_config', 'ahg_settings'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped("table {$t} missing - run the heratio#1792 migration");
            }
        }

        $lft = (int) DB::table('information_object')->max('rgt') + 1000;
        foreach (['published', 'draft'] as $i => $kind) {
            $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => 'T1792-' . $kind,
                'lft' => $lft + $i * 2, 'rgt' => $lft + $i * 2 + 1]);
            DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => "Board minutes {$kind}", 'scope_and_content' => 'Minutes.']);
            DB::table('slug')->insert(['object_id' => $id, 'slug' => "board-minutes-{$kind}-{$id}"]);
            StatusRow::set($id, DisclosureGate::STATUS_TYPE_PUBLICATION, $kind === 'draft' ? 159 : DisclosureGate::STATUS_PUBLISHED);
            $this->io[$kind] = $id;

            $doId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('digital_object')->insert(['id' => $doId, 'object_id' => $id, 'path' => '/uploads/t1792/', 'name' => "minutes-{$kind}.pdf"]);
            $this->do[$kind] = $doId;
            DB::table('iiif_ocr_text')->insert(['digital_object_id' => $doId, 'object_id' => $id,
                'full_text' => $kind === 'draft' ? self::SECRET : self::PAGE1 . "\f" . self::PAGE2]);
        }

        foreach (['chatbot_passages_enabled' => '1', 'chatbot_passage_count' => '4', 'chatbot_passage_words' => '300',
                  'chatbot_passage_overlap' => '50', 'chatbot_passage_collection' => 'heratio_passages'] as $k => $v) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => $k], ['setting_value' => $v, 'setting_group' => 'ai_chatbot']);
        }
        AhgSettingsService::clearCache();

        DB::table('ahg_llm_config')->update(['is_default' => 0]);
        DB::table('ahg_llm_config')->insert(['provider' => 'ollama', 'name' => 'cited-1792-' . uniqid(), 'is_active' => 1, 'is_default' => 1,
            'endpoint_url' => 'https://ai.theahg.co.za/ai/v1', 'model' => 'fake-llm:1b', 'max_tokens' => 200, 'timeout_seconds' => 5]);

        Http::preventStrayRequests();
        Http::fake(function (HttpRequest $request) {
            $url = $request->url();
            if (str_ends_with($url, '/ollama/api/embed')) {
                return Http::response(['embeddings' => [[0.1, 0.2, 0.3]]]);
            }
            if (str_ends_with($url, '/collections/heratio_passages') || str_contains($url, '/collections/heratio_passages/points?wait')) {
                return Http::response(['status' => 'ok', 'result' => ['status' => 'completed']]);
            }
            if (str_contains($url, '/collections/heratio_passages/points/search')) {
                return Http::response(['result' => array_map(fn ($id) => ['id' => $id, 'score' => 0.9], $this->vectorHits)]);
            }
            if (str_contains($url, '/points/search')) {
                return Http::response(['result' => $this->recordHits]);
            }
            if (str_ends_with($url, '/_search')) {
                return Http::response(['hits' => ['hits' => []]]);
            }
            if (str_ends_with($url, '/ollama/api/generate')) {
                $this->prompts[] = (string) ($request->data()['system'] ?? '');
                $this->temperatures[] = $request->data()['options']['temperature'] ?? null;

                return Http::response(['model' => 'fake-llm:1b', 'response' => array_shift($this->replies) ?? '', 'prompt_eval_count' => 3, 'eval_count' => 5]);
            }

            return Http::response('unexpected ' . $url, 404);
        });
    }

    private function build(): void
    {
        app(PassageIndexService::class)->rebuild(array_values($this->io));
    }

    /** Insert a passage directly, as a stale index entry would be. */
    private function stalePassage(string $kind, string $text): int
    {
        return (int) DB::table(PassageIndexService::TABLE)->insertGetId(['object_id' => $this->io[$kind], 'digital_object_id' => $this->do[$kind],
            'page_number' => 1, 'passage_no' => 1, 'source' => 'ocr', 'text' => $text, 'created_at' => now()]);
    }

    private function passageId(int $page): int
    {
        return (int) DB::table(PassageIndexService::TABLE)->where('object_id', $this->io['published'])->where('page_number', $page)->value('id');
    }

    private function ask(string $question): array
    {
        return app(ChatbotService::class)->dispatch('t1792-' . uniqid(), $question, null, null, 'en');
    }

    public function test_passages_are_built_with_record_file_and_page_pointers(): void
    {
        $this->build();

        $rows = DB::table(PassageIndexService::TABLE)->whereIn('object_id', array_values($this->io))->orderBy('page_number')->get();
        $this->assertCount(2, $rows, 'two pages of the published record, none of the draft');
        $this->assertSame([1, 2], $rows->pluck('page_number')->map(fn ($p) => (int) $p)->all());
        $this->assertSame([$this->io['published']], $rows->pluck('object_id')->map(fn ($p) => (int) $p)->unique()->values()->all());
        $this->assertSame($this->do['published'], (int) $rows[1]->digital_object_id);
        $this->assertSame(self::PAGE2, $rows[1]->text);
        $this->assertNull($rows[1]->embedded_at);
    }

    public function test_long_text_is_split_with_overlap(): void
    {
        $words = implode(' ', array_map(fn ($i) => "w{$i}", range(1, 700)));
        $parts = PassageIndexService::split($words, 300, 50);

        $this->assertCount(3, $parts);
        $this->assertStringStartsWith('w251 ', $parts[1]);
        $this->assertStringEndsWith('w700', $parts[2]);
        $this->assertSame([1 => 'a', 2 => 'b'], PassageIndexService::formFeedPages("a\fb"));
    }

    public function test_embedding_writes_points_with_page_payload_through_the_gateway(): void
    {
        $this->build();
        DB::table(PassageIndexService::TABLE)->whereNotIn('object_id', array_values($this->io))->update(['embedded_at' => now()]);

        $r = app(PassageIndexService::class)->embedPending(50);

        $this->assertSame(2, $r['embedded']);
        Http::assertSent(fn (HttpRequest $req) => str_contains($req->url(), 'ai.theahg.co.za') && str_ends_with($req->url(), '/ollama/api/embed'));
        Http::assertSent(fn (HttpRequest $req) => str_contains($req->url(), '/points?wait=true')
            && collect($req->data()['points'] ?? [])->contains(fn ($p) => $p['payload']['page'] === 2 && $p['payload']['object_id'] === $this->io['published']));
        $this->assertSame(0, DB::table(PassageIndexService::TABLE)->whereIn('object_id', array_values($this->io))->whereNull('embedded_at')->count());
    }

    public function test_answer_uses_only_retrieved_passages_and_cites_record_and_page(): void
    {
        $this->build();
        $secret = $this->stalePassage('draft', self::SECRET);
        $this->vectorHits = [$this->passageId(2), $secret];
        $this->replies = ['The Board met in Bloemfontein on 4 March 1952 [1].'];

        $res = $this->ask('Where did the Board meet in Bloemfontein?');

        $this->assertTrue($res['success']);
        $this->assertSame('passages', $res['mode'] ?? null);
        $this->assertCount(1, $this->prompts);
        $this->assertStringContainsString(self::PAGE2, $this->prompts[0]);
        $this->assertStringContainsString('page 2', $this->prompts[0]);
        $this->assertStringNotContainsString('Confidential minute', $this->prompts[0], 'a draft record passage reached the model');
        $this->assertStringNotContainsString('SOURCES - extracted', $this->prompts[0], 'record excerpts mixed into a passage prompt');
        $this->assertStringContainsString('[1]', $res['reply']);
        $this->assertCount(1, $res['sources']);
        $this->assertSame($this->io['published'], $res['sources'][0]['object_id']);
        $this->assertSame(2, $res['sources'][0]['page']);
        $this->assertSame('[1]', $res['sources'][0]['ref']);
        $this->assertSame('page 2', $res['sources'][0]['page_label']);
    }

    public function test_restricted_record_passages_are_never_sent_or_cited_for_a_guest(): void
    {
        $secret = $this->stalePassage('draft', self::SECRET);
        $this->vectorHits = [$secret];
        $this->replies = ['I could not find anything in the catalogue matching your query.'];

        $this->assertSame([], (new PassageRetriever())->search('Kimberley land sale', 5));
        $res = $this->ask('What about the Kimberley land sale?');

        $this->assertNotSame('passages', $res['mode'] ?? null, 'only a restricted passage matched, so no passage turn');
        foreach ($this->prompts as $p) {
            $this->assertStringNotContainsString('Kimberley', $p);
        }
        $this->assertNotContains($this->io['draft'], array_column($res['sources'], 'object_id'));
        $this->assertStringNotContainsString('board-minutes-draft', json_encode($res['sources']));
    }

    public function test_unsupported_answer_says_so_and_lists_closest_records(): void
    {
        $this->build();
        $this->vectorHits = [$this->passageId(2), $this->passageId(1)];
        $this->replies = [\AhgAiChatbot\Services\PassageAnswerService::NOT_SUPPORTED];

        $res = $this->ask('Who designed the Bloemfontein town hall?');

        $this->assertTrue($res['success']);
        $this->assertContains('no_supported_answer', $res['flags']);
        $this->assertStringContainsString('could not find a passage', $res['reply']);
        $this->assertStringContainsString('Board minutes published', $res['reply']);
        $this->assertCount(1, $res['sources'], 'each closest record once');
        $this->assertSame('closest_record', $res['sources'][0]['kind']);
    }

    public function test_reply_citing_a_passage_not_supplied_is_not_presented(): void
    {
        $this->build();
        $this->vectorHits = [$this->passageId(2)];
        $this->replies = ['The Board met in Bloemfontein [7].'];

        $res = $this->ask('Where did the Board meet in Bloemfontein?');

        $this->assertContains('no_supported_answer', $res['flags']);
        $this->assertStringNotContainsString('[7]', $res['reply']);
    }

    /** heratio#1869: "[N1]" copied from the prompt is read as [1], and no stray marker is shown. */
    public function test_a_copied_n_marker_is_read_as_its_number_and_not_shown(): void
    {
        $this->build();
        $this->vectorHits = [$this->passageId(2)];
        $this->replies = ['The Board met in Bloemfontein on 4 March 1952 [N1]. [N]'];

        $res = $this->ask('Where did the Board meet in Bloemfontein?');

        $this->assertNotContains('no_supported_answer', $res['flags']);
        $this->assertStringContainsString('[1]', $res['reply']);
        $this->assertStringNotContainsString('[N', $res['reply']);
        $this->assertCount(1, $res['sources']);
        $this->assertStringContainsString('for example [1]', $this->prompts[0], 'the prompt shows a concrete marker');
    }

    /** heratio#1869: a cited answer followed by the refusal phrase as a disclaimer is kept, without the disclaimer. */
    public function test_a_trailing_refusal_sentence_does_not_discard_a_cited_answer(): void
    {
        $this->build();
        $this->vectorHits = [$this->passageId(2)];
        $this->replies = ['The Board met in Bloemfontein on 4 March 1952 [1]. However, there is no supported answer regarding who chaired the meeting...'];

        $res = $this->ask('Where did the Board meet in Bloemfontein?');

        $this->assertNotContains('no_supported_answer', $res['flags']);
        $this->assertSame('The Board met in Bloemfontein on 4 March 1952 [1].', $res['reply']);
        $this->assertCount(1, $res['sources']);
        $this->assertSame('passage', $res['sources'][0]['kind']);

        $svc = new \AhgAiChatbot\Services\PassageAnswerService();
        $this->assertSame('NO SUPPORTED ANSWER', $svc->dropStrayRefusal('NO SUPPORTED ANSWER'), 'a bare refusal stays a refusal');
        $this->assertSame('There is no supported answer here.', $svc->dropStrayRefusal('There is no supported answer here.'));
    }

    /** heratio#1869: output tokens are counted apart from input tokens. */
    public function test_input_and_output_tokens_are_both_recorded(): void
    {
        $this->build();
        $this->vectorHits = [$this->passageId(2)];
        $this->replies = ['The Board met in Bloemfontein on 4 March 1952 [1].'];

        $res = $this->ask('Where did the Board meet in Bloemfontein?');

        $this->assertSame(3, $res['tokens_in']);
        $this->assertSame(5, $res['tokens_out']);
    }

    /** heratio#1869: an answer that repeats the question's own words is not refused as ungrounded. */
    public function test_words_echoed_from_the_question_do_not_count_against_grounding(): void
    {
        $this->build();
        $this->vectorHits = [$this->passageId(1)];
        $this->replies = ['Presented at the Bloemfontein Gardens Festival Exhibition, according to the organisers: roses and hedges [1].'];

        $res = $this->ask('What was presented at the Bloemfontein Gardens Festival Exhibition, according to the organisers?');

        $this->assertNotContains('no_supported_answer', $res['flags']);
        $this->assertStringContainsString('roses and hedges', $res['reply']);
    }

    /** heratio#1869: the same text on several records takes one slot, and answers are asked for at a low temperature. */
    public function test_repeated_passage_text_takes_one_slot_and_temperature_is_low(): void
    {
        $this->build();
        $copy = $this->stalePassage('published', self::PAGE2);
        $this->vectorHits = [$this->passageId(2), $copy, $this->passageId(1)];

        $found = (new PassageRetriever())->search('Board meeting in Bloemfontein', 8);
        $texts = array_column($found, 'text');
        $this->assertSame(count($texts), count(array_unique($texts)), 'a repeated text took two slots');
        $this->assertContains(self::PAGE1, $texts, 'the next distinct passage moves up');

        $this->replies = ['The Board met in Bloemfontein on 4 March 1952 [1].'];
        $this->ask('Where did the Board meet in Bloemfontein?');
        $this->assertEqualsWithDelta(0.1, (float) end($this->temperatures), 0.0001);
    }

    public function test_record_level_path_still_works_when_passages_are_off(): void
    {
        DB::table('ahg_settings')->where('setting_key', 'chatbot_passages_enabled')->update(['setting_value' => '0']);
        AhgSettingsService::clearCache();
        $this->build();
        $this->vectorHits = [$this->passageId(2)];
        $this->recordHits = [['id' => $this->io['published'], 'score' => 0.9, 'payload' => [
            'title' => 'Board minutes published', 'slug' => 'board-minutes-published-' . $this->io['published'],
            'scope_and_content' => 'Minutes.', 'database' => DB::connection()->getDatabaseName()]]];
        $this->replies = ['Minutes [1].'];

        $res = $this->ask('Board minutes');

        $this->assertTrue($res['success']);
        $this->assertArrayNotHasKey('mode', $res);
        $this->assertStringContainsString('SOURCES - extracted from the Heratio catalogue', $this->prompts[0]);
        $this->assertStringNotContainsString(self::PAGE2, $this->prompts[0]);
        $this->assertSame('[1]', $res['sources'][0]['ref']);
    }

    public function test_keyword_terms_prefer_names_and_fusion_rewards_agreement(): void
    {
        $this->assertSame(['Board', 'Bloemfontein'], PassageRetriever::terms('Where did the Board meet in Bloemfontein?'));
        $this->assertSame(['gardens', 'roses'], PassageRetriever::terms('what about gardens and roses'));
        $this->assertSame([2, 1, 3], array_keys(PassageRetriever::fuse([[1, 2], [2, 3]])));
    }
}
