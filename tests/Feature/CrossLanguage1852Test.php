<?php

namespace Tests\Feature;

use AhgTranslation\Services\CrossLanguage\CrossLanguageSearchService;
use AhgTranslation\Services\CrossLanguage\NameShield;
use AhgTranslation\Services\CrossLanguage\TranslationEngine;
use AhgTranslation\Services\CrossLanguage\TranslationReviewService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1852: a search in isiZulu finds an English description and says it
 * came through translation; names are not translated; an approved translation
 * becomes the record's own (i18n), is searchable and records its reviewer;
 * unsupported pairs are reported, never replaced by English. The translator is
 * a fake: no test calls the network.
 */
class CrossLanguage1852Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    /** @var object{dict:array<string,string>,calls:list<array{0:string,1:string,2:string}>,unsupported:list<string>} */
    private object $fake;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fake = new class implements TranslationEngine
        {
            public array $dict = [];

            public array $calls = [];

            public array $unsupported = ['ve'];

            public function translate(string $text, string $target, string $source): ?string
            {
                $this->calls[] = [$text, $target, $source];

                return strtr($text, $this->dict[$source.'>'.$target] ?? []);
            }

            public function unsupportedReason(string $source, string $target): ?string
            {
                foreach ([$source, $target] as $c) {
                    if (in_array($c, $this->unsupported, true)) {
                        return 'no translator for '.$c;
                    }
                }

                return null;
            }
        };
        $this->app->instance(TranslationEngine::class, $this->fake);
        Cache::forget('ahg_translation:description_cultures');
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'ahg_display_count_cache_ttl'], ['setting_value' => '0']);
        \AhgCore\Services\AhgSettingsService::clearCache();
        $r = new \ReflectionClass(\AhgDisplay\Controllers\DisplayController::class);
        $r->setStaticPropertyValue('searchEs', false);
        $r->setStaticPropertyValue('textMatchIdCache', []);
    }

    protected function tearDown(): void
    {
        $r = new \ReflectionClass(\AhgDisplay\Controllers\DisplayController::class);
        $r->setStaticPropertyValue('searchEs', null);
        $r->setStaticPropertyValue('textMatchIdCache', []);
        \AhgCore\Services\AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function word(): string
    {
        return 'zq'.substr(str_shuffle('bcdfghjklmnprstvwxy'), 0, 8);
    }

    private function record(string $title, string $scope = ''): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => $lft, 'rgt' => $lft + 1, 'source_culture' => 'en', 'identifier' => 'CL-'.$id]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title, 'scope_and_content' => $scope]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'cross-language-'.$id]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => 160]);

        return [$id, 'cross-language-'.$id];
    }

    private function place(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => 42, 'parent_id' => 110, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);

        return $id;
    }

    public function test_names_and_quoted_titles_are_shielded_and_restored(): void
    {
        $shield = new NameShield;
        [$masked, $map] = $shield->shield('Letter from Nelson Mandela about "Long Walk" in Port Elizabeth.', ['Nelson Mandela', 'Port Elizabeth', 'Port']);
        $this->assertStringNotContainsString('Mandela', $masked);
        $this->assertStringNotContainsString('Long Walk', $masked);
        $this->assertStringNotContainsString('Elizabeth', $masked);
        $this->assertCount(3, $map, 'the longer place name wins over "Port"');

        [$back, $lost] = $shield->restore(str_replace('Letter from', 'Incwadi evela ku', $masked), $map);
        $this->assertSame('Incwadi evela ku Nelson Mandela about "Long Walk" in Port Elizabeth.', $back);
        $this->assertSame(0, $lost);

        [, $lost] = $shield->restore('Incwadi [[1]]', $map);
        $this->assertSame(2, $lost, 'dropped placeholders are counted for the reviewer');
    }

    public function test_an_isizulu_search_finds_an_english_description_marked_as_found_through_translation(): void
    {
        $en = $this->word();
        $zu = $this->word();
        $placeName = 'Qa'.ucfirst($this->word());
        $this->place($placeName);
        [$id, $slug] = $this->record(ucfirst($en).' photographs of the harbour');
        $this->fake->dict['zu>en'] = [$zu => $en];

        $svc = app(CrossLanguageSearchService::class);
        $terms = $svc->expandTerms(Request::create('/glam/browse', 'GET', ['crossLanguage' => '1', 'queryLang' => 'zu']), $zu.' '.$placeName, null);
        $state = $svc->state();
        $this->assertSame($en.' '.$placeName, $state['translations']['en'] ?? null);
        $this->assertSame([$placeName], $state['names']);
        $this->assertSame([$zu.' '.$placeName, $en.' '.$placeName], $terms, 'both forms are searched');
        foreach ($this->fake->calls as [$sent]) {
            $this->assertStringNotContainsString($placeName, $sent, 'a place name is never sent for translation');
        }

        // Only through the translated query; the original words are not in it.
        $svc->expandTerms(Request::create('/glam/browse', 'GET', ['crossLanguage' => '1', 'queryLang' => 'zu']), $zu, null);
        $this->assertSame([$id], $svc->viaTranslation([$id]));

        // Through the browse itself (database path).
        $page = $this->get('/glam/browse?topLevel=0&type=all&crossLanguage=1&queryLang=zu&query='.$zu)->assertOk();
        $page->assertSee(ucfirst($en).' photographs of the harbour', false)
            ->assertSee(__('Found through translation'), false)
            ->assertSee('"'.$en.'"', false);

        // Switch off: nothing translated, nothing found.
        $this->get('/glam/browse?topLevel=0&type=all&query='.$zu)->assertOk()
            ->assertDontSee(ucfirst($en).' photographs of the harbour', false);
    }

    public function test_an_unsupported_pair_is_reported_and_never_falls_back_to_english(): void
    {
        $this->record('Venda test '.$this->word());
        $svc = app(CrossLanguageSearchService::class);
        $terms = $svc->expandTerms(Request::create('/glam/browse', 'GET', ['crossLanguage' => '1', 'queryLang' => 've']), 'mbudziso', null);

        $this->assertNull($terms, 'the search keeps only the searcher\'s own words');
        $this->assertSame([], $svc->state()['translations']);
        $this->assertStringContainsString('no translator for ve', $svc->state()['problems']['en'] ?? '');
        $this->assertSame([], $this->fake->calls, 'no call is made for a pair the service cannot serve');

        $this->get('/glam/browse?topLevel=0&type=all&crossLanguage=1&queryLang=ve&query=mbudziso')->assertOk()
            ->assertSee('no translator for ve', false);

        // The draft request says so too, and queues nothing.
        [$id] = $this->record('Another '.$this->word());
        $r = app(TranslationReviewService::class)->requestDraft($id, 've', null);
        $this->assertFalse($r['ok']);
        $this->assertStringContainsString('no translator for ve', $r['reason']);
        $this->assertSame(0, DB::table('ahg_translation_review')->where('object_id', $id)->count());

        // And the read-in-language page.
        $read = app(\AhgCore\Services\MultilingualRecordService::class)->translate($id, 've');
        if (($read['lang'] ?? '') === 've') {
            $this->assertStringContainsString('no translator for ve', (string) $read['notice']);
        } else {
            $this->assertNotNull($read['notice'], 'a language the site does not offer is reported, not silently swapped');
        }
    }

    public function test_an_approved_translation_becomes_the_records_own_searchable_and_records_its_reviewer(): void
    {
        $user = $this->signInAsAdmin();
        $enWord = $this->word();
        $zuWord = $this->word();
        $creator = 'Qa '.ucfirst($this->word()).' Dube';
        [$id, $slug] = $this->record(ucfirst($enWord).' of the choir', 'Photographed by '.$creator.' for "The Choir Book".');
        $actor = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $actor, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $actor, 'culture' => 'en', 'authorized_form_of_name' => $creator]);
        $eventId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('event')->insert(['id' => $eventId, 'object_id' => $id, 'actor_id' => $actor, 'type_id' => 111, 'source_culture' => 'en']);
        $this->fake->dict['en>zu'] = [ucfirst($enWord) => ucfirst($zuWord), 'Photographed by' => 'Kuthwetshulwe ngu', 'of the choir' => 'wekwaya', 'for' => 'ye', 'The Choir Book' => 'WRONG'];

        $this->post(route('ahgtranslation.reviews.request', $id), ['lang' => 'zu'])->assertRedirect(route('ahgtranslation.reviews.show', [$id, 'zu']));
        $pending = DB::table('ahg_translation_review')->where('object_id', $id)->where('status', 'pending')->get()->keyBy('field_name');
        $this->assertSame(ucfirst($zuWord).' wekwaya', $pending['title']->machine_text);
        $this->assertStringContainsString($creator, $pending['scope_and_content']->machine_text, 'the creator\'s name is kept');
        $this->assertStringContainsString('"The Choir Book"', $pending['scope_and_content']->machine_text, 'the quoted title is kept');
        $this->assertSame(2, (int) $pending['scope_and_content']->names_protected);
        $this->assertFalse(DB::table('information_object_i18n')->where('id', $id)->where('culture', 'zu')->exists(), 'nothing is part of the record before review');

        $this->get(route('ahgtranslation.reviews.show', [$id, 'zu']))->assertOk()->assertSee(__('Machine translation'), false);
        $cov = collect(app(TranslationReviewService::class)->coverage())->keyBy('culture');
        $this->assertGreaterThanOrEqual(1, $cov['zu']['pending'] ?? 0);

        // A left-over placeholder is refused.
        $this->post(route('ahgtranslation.reviews.approve', [$id, 'zu']), ['text' => ['title' => 'Igama [[1]]']])->assertSessionHas('error');
        $this->assertFalse(DB::table('information_object_i18n')->where('id', $id)->where('culture', 'zu')->exists());

        $this->post(route('ahgtranslation.reviews.approve', [$id, 'zu']), ['text' => ['title' => ucfirst($zuWord).' lekwaya']])
            ->assertRedirect(route('ahgtranslation.reviews.index'));

        $i18n = DB::table('information_object_i18n')->where('id', $id)->where('culture', 'zu')->first();
        $this->assertSame(ucfirst($zuWord).' lekwaya', $i18n->title, 'the reviewer\'s edit is what is stored');
        $this->assertStringContainsString($creator, $i18n->scope_and_content);
        $this->assertSame('en', DB::table('information_object')->where('id', $id)->value('source_culture'), 'the original stays the source');
        $approved = DB::table('ahg_translation_review')->where('object_id', $id)->where('status', 'approved')->get();
        $this->assertCount(2, $approved);
        $this->assertSame((int) $user->id, (int) $approved->first()->reviewer_id);
        $this->assertNotNull($approved->first()->reviewed_at);

        $reviewed = app(TranslationReviewService::class)->reviewed($id);
        $this->assertSame('zu', $reviewed[0]['culture']);
        $this->assertSame($user->username, $reviewed[0]['reviewer']);

        // Shown as the record's own translation (no machine label) on the read page.
        $official = app(\AhgCore\Services\MultilingualRecordService::class)->read($id, 'zu');
        $this->assertSame('official', $official['source']);

        // Searchable: the isiZulu words find the record.
        $this->get('/glam/browse?topLevel=0&type=all&query='.$zuWord)->assertOk()->assertSee(ucfirst($enWord).' of the choir', false);

        // The panel lists it with the reviewer.
        $panel = view('ahg-translation::cross-language._record-panel', ['objectId' => $id, 'slug' => $slug])->render();
        $this->assertStringContainsString($user->username, $panel);
        $this->assertStringContainsString(route('ahgtranslation.reviews.request', $id), $panel);
    }

    public function test_existing_human_text_is_not_replaced_without_asking(): void
    {
        $this->signInAsAdmin();
        $en = $this->word();
        [$id] = $this->record(ucfirst($en).' minutes');
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'zu', 'title' => 'Imizuzu yomuntu']);
        $this->fake->dict['en>zu'] = ['minutes' => 'imizuzu'];

        $this->post(route('ahgtranslation.reviews.request', $id), ['lang' => 'zu'])->assertRedirect();
        $this->post(route('ahgtranslation.reviews.approve', [$id, 'zu']), [])->assertSessionHas('error');
        $this->assertSame('Imizuzu yomuntu', DB::table('information_object_i18n')->where('id', $id)->where('culture', 'zu')->value('title'));

        $this->post(route('ahgtranslation.reviews.approve', [$id, 'zu']), ['overwrite' => 1])->assertRedirect(route('ahgtranslation.reviews.index'));
        $this->assertSame(ucfirst($en).' imizuzu', DB::table('information_object_i18n')->where('id', $id)->where('culture', 'zu')->value('title'));
    }

    public function test_the_review_queue_needs_a_signed_in_translator(): void
    {
        $this->get(route('ahgtranslation.reviews.index'))->assertRedirect();
        $this->signInAsAdmin();
        $this->get(route('ahgtranslation.reviews.index'))->assertOk()->assertSee(__('Coverage by language'), false);
    }
}
