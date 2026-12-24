<?php

/**
 * heratio#1832 - multi-language NER groundwork: the language of each run
 * (given, from the record, detected), sent to the gateway and recorded;
 * reviewer correction with audit; gazetteer entries per language; the
 * evaluation maths; and the hours rule for live evaluation calls.
 *
 * No real AI call is made: every gateway request is faked.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiServices\Services\NerEvaluationService;
use AhgAiServices\Services\NerGazetteerService;
use AhgAiServices\Services\NerLanguageService;
use AhgAiServices\Services\NerService;
use AhgAiServices\Support\NerLanguageDetector;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class NerLanguages1832Test extends TestCase
{
    use DatabaseTransactions;

    private int $io;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ahg_ner_evaluation'] as $t) {
            if (! Schema::hasTable($t) || ! Schema::hasColumn('ahg_ner_extraction', 'language')) {
                $this->markTestSkipped('heratio#1832 migration not run in this database.');
            }
        }
        Http::preventStrayRequests();
        Http::fake([
            '*/ner/extract' => Http::response(['success' => true, 'model' => 'ahg-ner-v1', 'model_version' => '0.0.0',
                'entities' => ['PERSON' => ['Nelson Mandela'], 'GPE' => ['eMvezo'], 'ORG' => [], 'DATE' => ['1918']],
                'entities_v2' => [['type' => 'PERSON', 'value' => 'Nelson Mandela', 'start' => 1, 'end' => 15]]]),
            '*/health' => Http::response(['models' => ['ner' => 'ahg-ner-v1'], 'version' => '2.1.0', 'status' => 'ok']),
            '*' => Http::response(['detail' => 'not faked'], 404),
        ]);
        DB::table('ahg_ner_settings')->updateOrInsert(['setting_key' => 'ner_enabled'], ['setting_value' => '1']);

        $this->io = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $this->io, 'identifier' => 'NER-1832', 'source_culture' => 'en', 'lft' => 5100200, 'rgt' => 5100201]);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Letters']);
        DB::table('slug')->insert(['object_id' => $this->io, 'slug' => 'ner-1832-'.$this->io]);
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function user(int $group): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'ner-'.$id, 'email' => uniqid('ner-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function sentLanguage(): array
    {
        return collect(Http::recorded())->map(fn ($pair) => $pair[0])
            ->filter(fn (HttpRequest $r) => str_ends_with($r->url(), '/ner/extract'))
            ->map(fn (HttpRequest $r) => $r->data()['language'] ?? null)->values()->all();
    }

    public function test_detector_tells_the_six_languages_apart_on_sample_sentences(): void
    {
        $samples = [
            'en' => 'The minutes of the meeting were signed by the chairman in Durban.',
            'af' => 'Die notule van die vergadering is deur die voorsitter in Kaapstad onderteken.',
            'zu' => 'Abantu abaningi bahlangana eThekwini ngoba bafuna ukuthi umhlangano uqale manje.',
            'xh' => 'Abantu abaninzi badibana eKapa kwaye bafuna ukuba intlanganiso iqale ngoku.',
            'st' => 'Batho ba bangata ba kopane Maseru hobane ba batla hore kopano e qale hona jwale.',
            'tn' => 'Batho ba bantsi ba kopane kwa Gaborone gonne ba batla gore kopano e simolole jaanong.',
        ];
        foreach ($samples as $lang => $text) {
            $this->assertSame($lang, NerLanguageDetector::detect($text)['code'], "sample {$lang}");
        }
        $this->assertNull(NerLanguageDetector::detect('Mandela 1990')['code'], 'too short to tell');
        $this->assertSame('zu', NerLanguageDetector::detect("Hints from image metadata: date 1950; place Durban\n\nUNelson Mandela wazalelwa eMvezo ngo-1918.")['code'],
            'the English hint line is ignored');
    }

    public function test_language_given_is_sent_to_the_gateway_and_recorded_on_the_run(): void
    {
        $ner = app(NerService::class);
        $entities = $ner->extractAndRecord('UNelson Mandela wazalelwa eMvezo ngo-1918.', $this->io);
        $this->assertSame(['zu'], $this->sentLanguage(), 'detected isiZulu went to the gateway');

        $inference = DB::table('ahg_ai_inference')->where('target_entity_id', $this->io)->where('service_name', 'NER')->orderByDesc('id')->first();
        $this->assertNotNull($inference);
        $this->assertSame('zu', $inference->language);
        $this->assertSame(NerLanguageService::DETECTED, $inference->language_source);
        $this->assertNotNull($inference->language_confidence);

        $ner->createAccessPoints($this->io, $entities, 'UNelson Mandela wazalelwa eMvezo ngo-1918.');
        $run = DB::table('ahg_ner_extraction')->where('object_id', $this->io)->orderByDesc('id')->first();
        $this->assertSame('zu', $run->language);
        $this->assertSame(NerLanguageService::DETECTED, $run->language_source);

        // Given beats everything, and goes to the gateway as given.
        $ner->extract('Some English words about the archive and the letters.', null, 'st');
        $this->assertSame('st', NerLanguageService::lastCode());
        $this->assertSame(['zu', 'st'], $this->sentLanguage());
    }

    public function test_language_comes_from_the_record_then_the_file_then_detection(): void
    {
        $prop = $this->objectRow('QubitProperty');
        DB::table('property')->insert(['id' => $prop, 'object_id' => $this->io, 'name' => 'language', 'source_culture' => 'en']);
        DB::table('property_i18n')->insert(['id' => $prop, 'culture' => 'en', 'value' => serialize(['af', 'nl'])]);

        $r = NerLanguageService::resolve('Words that look English to the detector, the and of.', null, null, $this->io);
        $this->assertSame(['af', NerLanguageService::RECORD], [$r['code'], $r['source']]);

        $do = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $do, 'object_id' => $this->io, 'usage_id' => 140, 'name' => 'x.pdf', 'path' => '/uploads/r/x/', 'language' => 'zu_ZA']);
        $r = NerLanguageService::resolve('anything at all here', null, $do);
        $this->assertSame(['zu', NerLanguageService::DIGITAL_OBJECT], [$r['code'], $r['source']]);

        DB::table('digital_object')->where('id', $do)->update(['language' => null]);
        $r = NerLanguageService::resolve('anything at all here', null, $do);
        $this->assertSame(['af', NerLanguageService::RECORD], [$r['code'], $r['source']], 'falls back to the record behind the file');

        $r = NerLanguageService::resolve('Die notule van die vergadering is deur die voorsitter onderteken.');
        $this->assertSame(['af', NerLanguageService::DETECTED], [$r['code'], $r['source']]);

        $r = NerLanguageService::resolve('Tutu 1990');
        $this->assertSame([null, NerLanguageService::UNKNOWN], [$r['code'], $r['source']]);
        $this->assertSame('en', NerLanguageService::normalise('ENG'));
        $this->assertNull(NerLanguageService::normalise('not a code'));
    }

    public function test_reviewer_corrects_the_language_and_it_is_audited(): void
    {
        $run = (int) DB::table('ahg_ner_extraction')->insertGetId(['object_id' => $this->io, 'backend_used' => 'local', 'status' => 'completed',
            'entity_count' => 2, 'extracted_at' => now(), 'language' => 'zu', 'language_source' => 'detected', 'language_confidence' => 0.6]);

        // Someone who may not edit the record is refused.
        $plain = $this->user(99);
        AclService::forgetUser();
        $this->actingAs($plain)->post(route('admin.ai.ner.language.correct', $run), ['language' => 'xh'])->assertForbidden();
        $this->assertSame('zu', DB::table('ahg_ner_extraction')->where('id', $run)->value('language'));

        $admin = $this->user(100);
        AclService::forgetUser();
        $this->actingAs($admin)->post(route('admin.ai.ner.language.correct', $run), ['language' => 'not a code'])->assertSessionHasErrors('language');
        $this->actingAs($admin)->post(route('admin.ai.ner.language.correct', $run), ['language' => 'xho'])->assertRedirect();

        $row = DB::table('ahg_ner_extraction')->where('id', $run)->first();
        $this->assertSame('xh', $row->language);
        $this->assertSame(NerLanguageService::CORRECTED, $row->language_source);
        $this->assertSame('zu', $row->language_original, 'the first assumption is kept');
        $this->assertSame($admin->id, (int) $row->language_corrected_by);

        // A second correction keeps the original assumption, not the first correction.
        NerLanguageService::correct($run, 'zu', $admin->id);
        $this->assertSame('zu', DB::table('ahg_ner_extraction')->where('id', $run)->value('language_original'));
        $this->assertGreaterThan(0, DB::table('security_audit_log')->where('object_type', 'ner_extraction')->where('object_id', $this->io)->count());

        // The review screen shows it.
        $this->assertSame($run, NerLanguageService::latestForObjects([$this->io])[$this->io]->id);
    }

    public function test_gazetteer_uses_general_entries_and_the_runs_language_only(): void
    {
        DB::table('ahg_ner_custom_entity')->insert([
            ['entity_type' => 'place', 'label' => 'Zxqplace General', 'language' => null, 'is_active' => 1],
            ['entity_type' => 'place', 'label' => 'Zxqplace Zulu', 'language' => 'zu', 'is_active' => 1],
            ['entity_type' => 'place', 'label' => 'Zxqplace Afrikaans', 'language' => 'af', 'is_active' => 1],
        ]);
        $text = 'Zxqplace General, Zxqplace Zulu and Zxqplace Afrikaans.';
        $g = app(NerGazetteerService::class);

        $zu = $g->scan($text, 'zu')['buckets']['places'];
        $this->assertContains('Zxqplace General', $zu);
        $this->assertContains('Zxqplace Zulu', $zu);
        $this->assertNotContains('Zxqplace Afrikaans', $zu);

        $all = $g->scan($text)['buckets']['places'];
        $this->assertContains('Zxqplace Afrikaans', $all, 'without a language every entry is used, as before');
    }

    public function test_evaluation_maths_on_a_tiny_fixture(): void
    {
        $gold = [
            [['text' => 'Nelson Mandela', 'type' => 'person'], ['text' => 'eMvezo', 'type' => 'place'], ['text' => '1918', 'type' => 'date']],
            [['text' => 'John Dube', 'type' => 'person'], ['text' => 'eThekwini', 'type' => 'place']],
        ];
        $pred = [
            NerEvaluationService::fromBuckets(['persons' => ['nelson  mandela'], 'places' => [], 'dates' => ['1918'], 'organizations' => ['Ilanga']]),
            NerEvaluationService::fromBuckets(['persons' => ['John Dube'], 'places' => ['Durban']]),
        ];
        $s = NerEvaluationService::score($gold, $pred);

        $this->assertSame(['tp' => 2, 'fp' => 0, 'fn' => 0], array_intersect_key($s['per_type']['person'], ['tp' => 0, 'fp' => 0, 'fn' => 0]));
        $this->assertSame(['tp' => 0, 'fp' => 1, 'fn' => 2], array_intersect_key($s['per_type']['place'], ['tp' => 0, 'fp' => 0, 'fn' => 0]));
        $this->assertSame(1.0, $s['per_type']['person']['f1']);
        $this->assertSame(0.0, $s['per_type']['organization']['precision']);
        $this->assertNull($s['per_type']['organization']['recall'], 'no gold organisations: recall undefined, not zero');
        // micro: tp 3, fp 2, fn 2 -> P 0.6, R 0.6, F1 0.6
        $this->assertSame([3, 2, 2], [$s['micro']['tp'], $s['micro']['fp'], $s['micro']['fn']]);
        $this->assertSame(0.6, $s['micro']['precision']);
        $this->assertSame(0.6, $s['micro']['f1']);

        $bad = tempnam(sys_get_temp_dir(), 'nerbad');
        file_put_contents($bad, "{\"text\":\"x\",\"entities\":[{\"text\":\"y\",\"type\":\"colour\"}]}\n");
        try {
            NerEvaluationService::readFile($bad);
            $this->fail('an unknown entity type must be refused');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('Line 1', $e->getMessage());
        } finally {
            @unlink($bad);
        }
    }

    public function test_evaluate_command_refuses_outside_the_hours_and_runs_inside_them(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'nereval');
        file_put_contents($file, json_encode(['text' => 'UNelson Mandela wazalelwa eMvezo ngo-1918.', 'entities' => [
            ['text' => 'Nelson Mandela', 'type' => 'person'], ['text' => 'eMvezo', 'type' => 'place'], ['text' => '1918', 'type' => 'date']]])."\n");
        try {
            Carbon::setTestNow(Carbon::parse('2026-12-24 20:30', 'Africa/Johannesburg'));
            $this->artisan('ahg:ner-evaluate', ['--lang' => 'zu', '--file' => $file])->assertExitCode(1);
            $this->assertSame([], $this->sentLanguage(), 'nothing was sent at night');
            $this->assertSame(0, DB::table('ahg_ner_evaluation')->where('file_sha256', hash_file('sha256', $file))->count());

            Carbon::setTestNow(Carbon::parse('2026-12-24 10:00', 'Africa/Johannesburg'));
            $this->artisan('ahg:ner-evaluate', ['--lang' => 'zul', '--file' => $file])->assertExitCode(0);
            $run = DB::table('ahg_ner_evaluation')->where('file_sha256', hash_file('sha256', $file))->first();
            $this->assertNotNull($run);
            $this->assertSame('zu', $run->language);
            $this->assertSame('ahg-ner-v1', $run->model_name);
            $this->assertSame(1, (int) $run->sample_size);
            $this->assertSame(3, (int) $run->gold_entities);
            $this->assertSame(['zu'], $this->sentLanguage(), 'the evaluation language went to the gateway');
            $this->assertSame('1.0000', (string) $run->micro_recall);
        } finally {
            Carbon::setTestNow();
            @unlink($file);
        }

        $admin = $this->user(100);
        AclService::forgetUser();
        $this->actingAs($admin)->get(route('admin.ai.ner.evaluations'))->assertOk()->assertSee('ahg-ner-v1');
    }
}
