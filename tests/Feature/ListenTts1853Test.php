<?php

namespace Tests\Feature;

use AhgAiServices\Services\TtsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1853: listen to descriptions and transcriptions. The spoken text is
 * built on the server under the page's own access rules; a hidden field is
 * never synthesised; a language without a voice says so; a public record in
 * Setswana plays in its mapped voice. The gateway is replaced by a fake.
 */
class ListenTts1853Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private object $tts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tts = new class extends TtsService
        {
            public array $calls = [];

            public function synthesize(string $text, ?string $voice = null): ?string
            {
                $this->calls[] = ['text' => $text, 'voice' => $voice];

                return 'RIFF-fake-wav-bytes-for-test-'.str_repeat('x', 40);
            }
        };
        $this->app->instance(TtsService::class, $this->tts);
        DB::table('ahg_tts_voice')->whereIn('culture', ['tn', 'xh'])->delete();
        DB::table('ahg_tts_voice')->insert(['culture' => 'tn', 'voice' => 'qa-tn-voice', 'is_active' => 1, 'created_at' => now(), 'updated_at' => now()]);
        config(['atom.element_visibility.isad_content_and_structure_area' => true]);
    }

    private function record(bool $published = true): string
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'tn']);
        DB::table('information_object_i18n')->insert([
            'id' => $id, 'culture' => 'tn', 'title' => 'Dikwalo tsa kgosi QA1853',
            'scope_and_content' => '<p>Lekwalo le le bua ka masimo QA-SCOPE-1853.</p>',
            'access_conditions' => 'Go bulegile go botlhe QA-ACCESS-1853.',
        ]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'xh', 'title' => 'Iincwadi zenkosi QA1853']);
        $slug = 'qa-listen-1853-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);
        $sid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $slug;
    }

    private function spoken(string $slug, string $culture): string
    {
        $script = $this->getJson(route('listen.script', [$slug, 'culture' => $culture]))->assertOk()->json();
        foreach ($script['segments'] as $seg) {
            $this->get(route('listen.audio', [$slug, 'culture' => $culture, 'seg' => $seg['i']]))->assertOk();
        }

        return implode(' ', array_column($this->tts->calls, 'text'));
    }

    public function test_a_public_setswana_record_plays_in_its_mapped_voice(): void
    {
        $slug = $this->record();
        $script = $this->getJson(route('listen.script', [$slug, 'culture' => 'tn']))->assertOk()->json();
        $this->assertTrue($script['has_voice']);
        $this->assertArrayNotHasKey('voice', $script, 'the voice name stays on the server');
        $this->assertSame('tn', $script['culture']);
        $this->assertStringContainsString('Dikwalo tsa kgosi QA1853', $script['segments'][0]['text']);

        $audio = $this->get(route('listen.audio', [$slug, 'culture' => 'tn', 'seg' => 0]))->assertOk();
        $this->assertSame('audio/wav', $audio->headers->get('Content-Type'));
        $this->assertStringStartsWith('RIFF-fake-wav-bytes', $audio->getContent());
        $this->assertSame('qa-tn-voice', $this->tts->calls[0]['voice']);
        $this->assertSame($script['segments'][0]['text'], $this->tts->calls[0]['text'], 'only server-built text is synthesised');

        $all = $this->spoken($slug, 'tn');
        $this->assertStringContainsString('QA-SCOPE-1853', $all);
        $this->assertStringNotContainsString('<p>', $all, 'markup is not read aloud');

        $this->get(route('listen.audio', [$slug, 'culture' => 'tn', 'seg' => 999]))->assertNotFound();
    }

    public function test_a_field_hidden_from_the_visitor_is_not_in_the_audio(): void
    {
        $slug = $this->record();
        config(['atom.element_visibility.isad_content_and_structure_area' => false]);

        $script = $this->getJson(route('listen.script', [$slug, 'culture' => 'tn']))->assertOk()->json();
        $this->assertStringNotContainsString('QA-SCOPE-1853', json_encode($script));
        $all = $this->spoken($slug, 'tn');
        $this->assertStringNotContainsString('QA-SCOPE-1853', $all);
        $this->assertStringContainsString('QA-ACCESS-1853', $all, 'visible fields are still read');

        // Staff see every field on the page, so they hear it too.
        $this->signInAsAdmin();
        $this->tts->calls = [];
        $this->assertStringContainsString('QA-SCOPE-1853', $this->spoken($slug, 'tn'));
    }

    public function test_a_language_with_no_voice_says_so_and_is_not_read(): void
    {
        $slug = $this->record();
        $script = $this->getJson(route('listen.script', [$slug, 'culture' => 'xh']))->assertOk()->json();
        $this->assertSame('xh', $script['culture']);
        $this->assertFalse($script['has_voice']);
        $this->assertStringContainsString('No voice is set up for', $script['message']);
        $this->assertStringContainsString('Iincwadi zenkosi', $script['segments'][0]['text'], 'the text is shown, in its own language');

        $this->getJson(route('listen.audio', [$slug, 'culture' => 'xh', 'seg' => 0]))->assertStatus(409);
        $this->assertSame([], $this->tts->calls, 'never read in the wrong voice');
    }

    public function test_a_draft_record_is_not_found_for_a_guest(): void
    {
        $slug = $this->record(false);
        $this->getJson(route('listen.script', [$slug]))->assertNotFound();
        $this->get(route('listen.audio', [$slug, 'seg' => 0]))->assertNotFound();
        $this->assertSame([], $this->tts->calls);

        $this->signInAsAdmin();
        $this->getJson(route('listen.script', [$slug, 'culture' => 'tn']))->assertOk();
    }

    public function test_only_approved_transcriptions_are_read_page_by_page(): void
    {
        if (! Schema::hasTable('heritage_contribution') || ! Schema::hasTable('heritage_contribution_type')) {
            $this->markTestSkipped('community contributions are not installed');
        }
        $slug = $this->record();
        $id = (int) DB::table('slug')->where('slug', $slug)->value('object_id');
        $type = (int) (DB::table('heritage_contribution_type')->where('code', 'transcription')->value('id')
            ?: DB::table('heritage_contribution_type')->insertGetId(['code' => 'transcription', 'name' => 'Transcription']));
        // Its own contributor: a fresh install has none.
        $contributor = (int) DB::table('heritage_contributor')->insertGetId(['email' => 'qa-listen-1853@example.invalid', 'display_name' => 'QA Listener', 'password_hash' => 'x']);
        foreach ([['QA-PAGE-ONE', 'approved'], ['QA-PENDING', 'pending'], ['QA-PAGE-TWO', 'approved']] as [$text, $status]) {
            DB::table('heritage_contribution')->insert(['contributor_id' => $contributor, 'information_object_id' => $id, 'contribution_type_id' => $type,
                'content' => json_encode(['text' => "Mafoko a {$text}."]), 'status' => $status]);
        }

        $first = $this->getJson(route('listen.script', [$slug, 'part' => 'transcription']))->assertOk()->json();
        $this->assertSame(2, $first['pages']);
        $this->assertTrue($first['has_voice']);
        $this->assertStringContainsString('QA-PAGE-ONE', json_encode($first['segments']));
        $second = $this->getJson(route('listen.script', [$slug, 'part' => 'transcription', 'page' => 2]))->assertOk()->json();
        $this->assertStringContainsString('QA-PAGE-TWO', json_encode($second['segments']));
        $this->assertStringNotContainsString('QA-PENDING', json_encode([$first, $second]));
    }

    public function test_administrators_map_languages_to_voices(): void
    {
        $this->get(route('admin.ai.listen.voices'))->assertRedirect();
        $this->signInAsAdmin();
        $this->get(route('admin.ai.listen.voices'))->assertOk()->assertSee('Listen voices');
        $this->post(route('admin.ai.listen.voices.save'), ['rows' => [
            ['culture' => 'xh', 'voice' => 'qa-xh-voice', 'is_active' => 1],
            ['culture' => 'tn', 'voice' => ''],
        ]])->assertRedirect(route('admin.ai.listen.voices'));
        $this->assertSame('qa-xh-voice', DB::table('ahg_tts_voice')->where('culture', 'xh')->value('voice'));
        $this->assertFalse(DB::table('ahg_tts_voice')->where('culture', 'tn')->exists(), 'clearing a voice removes it');
        $this->post(route('admin.ai.listen.voices.save'), ['rows' => [['culture' => 'bad code!', 'voice' => 'x']]])->assertSessionHasErrors();
    }
}
