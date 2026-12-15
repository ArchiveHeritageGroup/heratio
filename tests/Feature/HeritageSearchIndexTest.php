<?php

namespace Tests\Feature;

use AhgSearch\Services\ElasticsearchService;
use Database\Factories\InformationObjectFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The heritage search takes its matches from the search index. Its MySQL text
 * match ran for minutes on a 450k-record catalogue and hit the statement time
 * limit, so every search answered 500. The text match stays only as the
 * fallback for a site whose index cannot answer.
 */
class HeritageSearchIndexTest extends TestCase
{
    use DatabaseTransactions;

    private function record(string $title): object
    {
        $io = InformationObjectFactory::new()->withI18n(['title' => $title])->create();
        DB::table('slug')->updateOrInsert(['object_id' => $io->id], ['slug' => 'qa-hs-'.uniqid()]);
        DB::table('status')->updateOrInsert(['object_id' => $io->id, 'type_id' => 158], ['status_id' => 160]);

        return $io;
    }

    /** @param array{ids: array<int,int>, total: int}|null $answer */
    private function index(?array $answer): void
    {
        $this->app->instance(ElasticsearchService::class, new class($answer) extends ElasticsearchService
        {
            public function __construct(private ?array $answer) {}

            public function rankedIoIds(string $query, string $culture = 'en', int $size = 2000): ?array
            {
                return $this->answer;
            }
        });
    }

    public function test_results_come_from_the_search_index(): void
    {
        $hit = $this->record('QA Heritage Zebra Index Hit');
        $this->record('QA Heritage Zebra Not In Index');
        $this->index(['ids' => [$hit->id], 'total' => 1]);

        $this->get(route('heritage.search', ['q' => 'Zebra']))
            ->assertOk()
            ->assertSee('QA Heritage Zebra Index Hit')
            ->assertDontSee('QA Heritage Zebra Not In Index');
    }

    public function test_no_index_matches_means_no_results(): void
    {
        $this->record('QA Heritage Okapi Record');
        $this->index(['ids' => [], 'total' => 0]);

        $this->get(route('heritage.search', ['q' => 'Okapi']))
            ->assertOk()
            ->assertDontSee('QA Heritage Okapi Record');
    }

    public function test_without_an_index_the_text_match_still_answers(): void
    {
        $this->record('QA Heritage Quagga Fallback');
        $this->index(null);

        $this->get(route('heritage.search', ['q' => 'Quagga']))
            ->assertOk()
            ->assertSee('QA Heritage Quagga Fallback');
    }
}
