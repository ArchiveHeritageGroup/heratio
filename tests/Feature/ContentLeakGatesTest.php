<?php

/**
 * ContentLeakGatesTest - public endpoints that hand back record content
 * (PDF text, transcripts, autocomplete titles) answer only for records a
 * visitor may see; browse sort direction cannot carry SQL; a signed-in user
 * cannot open another user's chatbot conversation.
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

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContentLeakGatesTest extends TestCase
{
    use DatabaseTransactions;

    private function record(string $title, bool $published): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'leak-gate-'.$id]);
        $sid = DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $id;
    }

    private function digitalObject(int $ioId, string $mime, string $name): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert([
            'id' => $id, 'object_id' => $ioId, 'usage_id' => 140, 'mime_type' => $mime,
            'name' => $name, 'path' => '/uploads/r/'.$ioId.'/', 'byte_size' => 1,
        ]);

        return $id;
    }

    public function test_pdf_text_of_a_draft_record_is_refused(): void
    {
        $doId = $this->digitalObject($this->record('Draft PDF '.uniqid(), false), 'application/pdf', 'x.pdf');

        $this->getJson('/tts/pdfText?id='.$doId)
            ->assertJson(['success' => false, 'error' => 'Digital object not found']);
    }

    public function test_pdf_text_of_a_published_record_reaches_the_file_step(): void
    {
        $doId = $this->digitalObject($this->record('Public PDF '.uniqid(), true), 'application/pdf', 'x.pdf');

        // No file exists on disk, so the published record gets past the gate
        // and stops at the file lookup instead.
        $this->getJson('/tts/pdfText?id='.$doId)
            ->assertJson(['success' => false, 'error' => 'PDF file not found on disk']);
    }

    public function test_transcript_follows_the_record(): void
    {
        foreach ([false, true] as $published) {
            $ioId = $this->record('Interview '.uniqid(), $published);
            $doId = $this->digitalObject($ioId, 'audio/mpeg', 'talk.mp3');
            DB::table('media_transcription')->insert([
                'digital_object_id' => $doId, 'object_id' => $ioId, 'full_text' => 'secret words', 'segments' => '[]',
            ]);
            DB::table('media_snippets')->insert(['digital_object_id' => $doId, 'title' => 'clip', 'start_time' => 0, 'end_time' => 1]);

            foreach (['/media/transcription/'.$doId, '/media/transcription/'.$doId.'/vtt', '/media/transcription/'.$doId.'/srt'] as $url) {
                $this->get($url)->assertStatus($published ? 200 : 404);
            }
            $this->getJson('/media/snippets/'.$doId)->assertJsonCount($published ? 1 : 0, 'snippets');
        }
    }

    public function test_heritage_autocomplete_suggests_only_published_titles(): void
    {
        $tag = 'Zqx'.substr(md5(uniqid()), 0, 8);
        $this->record($tag.' draft', false);
        $pub = $this->record($tag.' public', true);

        $data = $this->getJson('/heritage/api/autocomplete?q='.$tag)->assertOk()->json('data');

        $this->assertSame([$pub], array_column($data, 'id'));
    }

    public function test_browse_sort_direction_cannot_carry_sql(): void
    {
        $sql = [];
        DB::listen(function ($q) use (&$sql) { $sql[] = $q->sql; });

        $this->get('/actor/browse?entityType=132&sortDir='.rawurlencode('asc,(SELECT 4242)'));
        $this->get('/repository/browse?thematicArea=1&sortDir='.rawurlencode('asc,(SELECT 4242)'));

        $this->assertEmpty(array_filter($sql, fn ($s) => str_contains($s, 'SELECT 4242')));
    }

    public function test_chatbot_session_cannot_name_another_user(): void
    {
        $me = new User;
        $me->id = 424201;
        $this->actingAs($me);

        $controller = app(\AhgAiChatbot\Controllers\ChatbotController::class);
        $resolve = new \ReflectionMethod($controller, 'resolveSessionId');
        $request = Request::create('/chatbot/history', 'GET', ['_session' => 'user:1']);

        $this->assertSame(hash('sha256', 'user:424201'), $resolve->invoke($controller, $request));
    }

    public function test_finding_aids_are_private_files_served_only_for_visible_records(): void
    {
        $draft = $this->record('Draft with finding aid', false);
        $public = $this->record('Public with finding aid', true);
        $dir = \AhgCore\Support\FindingAidStore::dir();
        $this->assertStringNotContainsString('/public', $dir, 'finding aids are not on the public disk');
        try {
            foreach ([$draft, $public] as $id) {
                file_put_contents($dir.'/finding-aid-'.$id.'.pdf', '%PDF-1.4 test');
            }
            // Guests: the route needs sign-in, and the files are no longer on the public disk.
            $this->get('/informationobject/leak-gate-'.$draft.'/findingaid/download')->assertRedirect();
            $this->assertFileDoesNotExist(storage_path('app/public/downloads/finding-aid-'.$draft.'.pdf'));

            // A signed-in reader who is not staff gets only the visible record's finding aid.
            $uid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
            DB::table('actor')->insert(['id' => $uid, 'source_culture' => 'en']);
            DB::table('user')->insert(['id' => $uid, 'username' => 'fa-'.$uid, 'email' => uniqid('fa-', true).'@example.test', 'password_hash' => \Illuminate\Support\Facades\Hash::make('x'), 'active' => 1]);
            DB::table('acl_user_group')->insert(['user_id' => $uid, 'group_id' => 99]);
            \Illuminate\Support\Facades\Cache::forget("acl_groups_{$uid}");
            $this->actingAs(\AhgCore\Models\User::query()->findOrFail($uid));
            $this->get('/informationobject/leak-gate-'.$draft.'/findingaid/download')->assertNotFound();
            $this->get('/informationobject/leak-gate-'.$public.'/findingaid/download')->assertOk();
        } finally {
            @unlink($dir.'/finding-aid-'.$draft.'.pdf');
            @unlink($dir.'/finding-aid-'.$public.'.pdf');
        }
    }

    public function test_captions_splats_and_verify_downloads_follow_the_record(): void
    {
        foreach ([false, true] as $published) {
            $ioId = $this->record('Talk '.uniqid(), $published);
            $doId = $this->digitalObject($ioId, 'video/mp4', 'talk.mp4');
            $track = DB::table('media_caption_track')->insertGetId([
                'digital_object_id' => $doId, 'track_type' => 'caption', 'label' => 'English', 'language_code' => 'en',
                'is_sdh' => 0, 'is_default' => 1, 'active' => 1, 'vtt_content' => "WEBVTT\n\n00:00.000 --> 00:01.000\nsecret words",
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $captions = $this->get('/media-streaming/captions/'.$track);
            $published ? $captions->assertOk()->assertSee('secret words') : $captions->assertNotFound();

            $splat = $this->digitalObject($ioId, 'application/octet-stream', 'scene.splat');
            if (! $published) {
                $this->get('/splat/do/'.$splat.'/raw')->assertNotFound();
                $this->get('/splat/do/'.$splat)->assertNotFound();
                $this->get('/verify/'.$doId.'/download')->assertNotFound();
            }
        }
    }
}
