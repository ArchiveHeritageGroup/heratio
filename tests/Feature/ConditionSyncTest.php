<?php

/**
 * ConditionSyncTest - the ConAss condition sync interface (version 1): it is
 * idempotent, checks file hashes, queues what it cannot match and remembers
 * the link, versions the field dictionary, and gives nothing to anyone who is
 * not staff.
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

use AhgCore\Models\AclGroup;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ConditionSyncTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\FillsRenderedForms;

    private string $tmp;

    private string $key;

    private int $repo;

    private int $record;

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        $this->tmp = sys_get_temp_dir().'/cond-sync-'.getmypid().'-'.uniqid();
        config(['heratio.condition_sync_path' => $this->tmp]);
        $this->tag = 'Csy'.substr(md5(uniqid()), 0, 8);

        $this->repo = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $this->repo, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $this->repo, 'source_culture' => 'en']);
        $this->record = $this->record($this->tag.' Philosophy of mind', 'SHM-'.$this->tag.'-01');

        $admin = $this->user([AclGroup::ADMINISTRATOR_ID]);
        $this->key = app(\AhgApi\Services\ApiKeyService::class)->createKey($admin->id, 'ConAss test', ['condition-sync'])['api_key'];
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function record(string $title, string $identifier): int
    {
        static $lft = 950000001;
        $lft += 2;
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => $identifier, 'source_culture' => 'en', 'lft' => $lft, 'rgt' => $lft + 1, 'parent_id' => 1, 'repository_id' => $this->repo]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'csy-'.$id]);

        return $id;
    }

    private function user(array $groups): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'csy-'.$id, 'email' => uniqid('csy-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        foreach ($groups as $g) {
            DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $g]);
        }
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function api(string $method, string $uri, array $data = [], ?string $key = null)
    {
        return $this->json($method, '/api/v2/condition-sync/'.$uri, $data, ['X-API-Key' => $key ?? $this->key]);
    }

    private function dictionary(array $extraField = []): array
    {
        return ['name' => 'ConAss - Bound item assessment', 'app_version' => '1.1', 'sections' => [
            ['name' => 'Identity', 'fields' => [['name' => 'book_id', 'label' => 'Book / shelf identifier']]],
            ['name' => 'Additional details', 'fields' => array_merge([
                ['name' => 'repair_category', 'label' => 'Repair category', 'type' => 'select', 'options' => ['Good', 'Fair', 'Bad']],
                ['name' => 'repair_comment', 'label' => 'Why this repair category?', 'type' => 'textarea'],
                ['name' => 'conditions', 'label' => 'Conditions', 'type' => 'multiselect', 'options' => ['Mould', 'Insect damage']],
            ], $extraField ? [$extraField] : [])],
        ]];
    }

    /** Template, profile linked to the repository, then the assessment payload. */
    private function ready(array $fields = [], array $over = []): array
    {
        $this->api('PUT', 'templates/conass-book', $this->dictionary())->assertOk();
        $this->api('PUT', 'profiles/cmp:9:dev1:profile:37', ['name' => 'Smuts House Museum'])->assertOk();
        DB::table('condition_sync_profile')->where('external_id', 'cmp:9:dev1:profile:37')->update(['repository_id' => $this->repo]);

        return $over + [
            'template_code' => 'conass-book', 'template_version' => 1, 'profile_id' => 'cmp:9:dev1:profile:37',
            'book_id' => 'IA1 1584', 'title' => $this->tag.' Philosophy of mind', 'assessed_at' => '2026-12-03 07:24:00',
            'assessor' => 'SmutsHuis', 'training_eligible' => false,
            'fields' => $fields + ['book_id' => 'IA1 1584', 'repair_category' => 'Fair (Local Minimum Conservation/In-house conservation)', 'repair_comment' => 'Loose spine', 'conditions' => ['Mould']],
        ];
    }

    public function test_resending_changes_nothing_and_one_changed_field_updates_only_that_field(): void
    {
        $payload = $this->ready();
        $first = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $payload)->assertOk()->json('data');
        $this->assertSame('created', $first['status']);
        $this->assertSame($this->record, $first['object_id']);
        $check = DB::table('spectrum_condition_check')->where('id', $first['check_id'])->first();
        $this->assertSame(['fair', 'normal'], [$check->overall_condition, $check->treatment_priority]);

        $rows = fn () => DB::table('spectrum_condition_check_data')->where('condition_check_id', $first['check_id'])->orderBy('id')->get()->keyBy('id');
        DB::table('spectrum_condition_check_data')->where('condition_check_id', $first['check_id'])->update(['updated_at' => '2000-01-01 00:00:00']);
        $before = $rows();

        $again = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $payload)->assertOk()->json('data');
        $this->assertSame(['unchanged', $first['check_id']], [$again['status'], $again['check_id']]);
        $this->assertEquals($before, $rows());
        $this->assertSame(1, DB::table('spectrum_condition_check')->where('object_id', $this->record)->count());

        $payload['fields']['repair_comment'] = 'Loose spine and torn hinge';
        $changed = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $payload)->assertOk()->json('data');
        $this->assertSame('updated', $changed['status']);
        $after = $rows();
        $touched = $after->filter(fn ($r) => $r->updated_at !== '2000-01-01 00:00:00');
        $this->assertCount(1, $touched);
        $this->assertSame('Loose spine and torn hinge', $touched->first()->field_value);

        // The museum reference is saved on the record, and a new date is a new check.
        $this->assertTrue(DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
            ->where('p.object_id', $this->record)->where('p.name', 'alternativeIdentifiers')->where('pi.value', 'IA1 1584')->exists());
        $payload['assessed_at'] = '2027-03-01 09:00:00';
        $this->assertSame('created', $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $payload)->json('data.status'));
        $this->assertSame(2, DB::table('spectrum_condition_check')->where('object_id', $this->record)->count());
    }

    public function test_a_photo_with_a_wrong_sha256_is_refused_and_a_right_one_is_kept_with_its_annotations(): void
    {
        $check = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $this->ready())->json('data.check_id');
        $file = UploadedFile::fake()->image('cover.jpg', 40, 30);
        $sha = hash_file('sha256', $file->getRealPath());
        $marks = json_encode([['x' => 0.5, 'y' => 0.5, 'r' => 0.1, 'kind' => 'circle', 'comment' => 'water damage', 'points_json' => '[]']]);

        $this->post('/api/v2/condition-sync/assessments/cmp:9:dev1:condition:1:1/photos/cmp:9:dev1:photo:1',
            ['file' => $file, 'sha256' => str_repeat('0', 64), 'role' => 'cover'], ['X-API-Key' => $this->key, 'Accept' => 'application/json'])
            ->assertStatus(422);
        $this->assertSame(0, DB::table('spectrum_condition_photo')->where('condition_check_id', $check)->count());

        $this->post('/api/v2/condition-sync/assessments/cmp:9:dev1:condition:1:1/photos/cmp:9:dev1:photo:1',
            ['file' => $file, 'sha256' => $sha, 'role' => 'cover', 'title' => 'Front', 'annotations' => $marks], ['X-API-Key' => $this->key, 'Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.status', 'created');
        $photo = DB::table('spectrum_condition_photo')->where('condition_check_id', $check)->first();
        $this->assertSame('water damage', json_decode($photo->annotations, true)[0]['comment']);
        $this->assertStringStartsWith($this->tmp.'/photos/', $photo->file_path);
        $this->assertFileExists($photo->file_path);
    }

    public function test_an_unmatched_assessment_is_queued_and_its_link_is_remembered(): void
    {
        $payload = $this->ready([], ['book_id' => 'IA9 0001', 'title' => 'Der menschliche Weltbegriff', 'fields' => ['repair_category' => 'Good']]);
        $this->assertSame('queued', $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:7', $payload)->json('data.status'));
        $item = DB::table('condition_sync_queue')->where('external_id', 'cmp:9:dev1:condition:1:7')->first();
        $this->assertSame('queued', $item->status);

        $other = $this->record('Der menschliche Weltbegriff (new record)', 'SHM-'.$this->tag.'-04');
        $this->actingAs($this->user([AclGroup::ADMINISTRATOR_ID]));
        $this->post(route('condition.sync.resolve', $item->id), ['record' => 'csy-'.$other])->assertRedirect();
        $this->assertSame(1, DB::table('spectrum_condition_check')->where('object_id', $other)->count());

        // Next sync of the same item goes straight to the chosen record.
        $payload['fields']['repair_category'] = 'Bad (Outsourced Specialist Conservation)';
        $result = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:7', $payload)->json('data');
        $this->assertSame([$other, 'updated'], [$result['object_id'], $result['status']]);
        $this->assertSame('poor', DB::table('spectrum_condition_check')->where('id', $result['check_id'])->value('overall_condition'));
    }

    public function test_a_changed_dictionary_is_a_new_version_and_old_checks_keep_theirs(): void
    {
        $check = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $this->ready())->json('data.check_id');
        $v1 = DB::table('spectrum_condition_check')->where('id', $check)->value('template_id');

        $this->assertFalse($this->api('PUT', 'templates/conass-book', $this->dictionary())->json('data.created'));
        $v2 = $this->api('PUT', 'templates/conass-book', $this->dictionary(['name' => 'cover_condition', 'label' => 'Cover condition']))->assertOk()->json('data');
        $this->assertSame([2, true], [$v2['version'], $v2['created']]);
        $this->assertNotSame($v1, $v2['template_id']);
        $this->assertSame($v1, DB::table('spectrum_condition_check')->where('id', $check)->value('template_id'));
        $this->assertSame(2, $this->api('GET', 'templates/conass-book')->json('data.version'));
    }

    public function test_nobody_but_staff_gets_condition_sync_data(): void
    {
        $check = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $this->ready())->json('data.check_id');

        // No key, a key without the scope, and a key whose owner is no longer staff.
        $this->json('GET', '/api/v2/condition-sync/status')->assertUnauthorized();
        $researcher = $this->user([]);
        $readKey = app(\AhgApi\Services\ApiKeyService::class)->createKey($researcher->id, 'read', ['read'])['api_key'];
        $this->api('GET', 'status', [], $readKey)->assertStatus(403);
        $demoted = $this->user([AclGroup::ADMINISTRATOR_ID]);
        $staleKey = app(\AhgApi\Services\ApiKeyService::class)->createKey($demoted->id, 'stale', ['read', 'condition-sync'])['api_key'];
        DB::table('acl_user_group')->where('user_id', $demoted->id)->delete();
        Cache::forget("acl_groups_{$demoted->id}");
        AclService::forgetUser();
        $this->api('GET', 'status', [], $staleKey)->assertStatus(403);

        // Anonymous visitors: no staff pages, no files.
        $this->get(route('condition.sync.index'))->assertRedirect();
        $this->get(route('condition.sync.check', $check))->assertRedirect();

        // A signed-in non-staff user sees no ConAss check on the condition pages either.
        $this->actingAs($researcher);
        $this->get(route('condition.sync.check', $check))->assertForbidden();
        $this->get('/condition/'.$check.'/view')->assertNotFound();
        $this->get('/condition/check/'.$check.'/photos')->assertNotFound();
        $this->assertContains($this->getJson('/api/v2/conditions/'.$check)->getStatusCode(), [403, 404]);
        // The record is not published: its condition page is not theirs at all.
        $this->get('/condition/csy-'.$this->record)->assertNotFound();
        DB::table('status')->insert(['id' => $this->record, 'object_id' => $this->record, 'type_id' => 158, 'status_id' => 160]);
        AclService::forgetUser();
        $this->get('/condition/csy-'.$this->record)->assertOk()->assertDontSee('Loose spine');

        // Staff see it on the record's condition tab, linked to the full view.
        $this->actingAs($this->user([AclGroup::ADMINISTRATOR_ID]));
        $this->get('/condition/csy-'.$this->record)->assertOk()->assertSee('Loose spine')->assertSee(route('condition.sync.check', $check), false);
    }

    /** The sync screen's own three forms, posted as rendered. */
    public function test_the_sync_screen_links_retries_and_resolves(): void
    {
        $payload = $this->ready();
        DB::table('condition_sync_profile')->where('external_id', 'cmp:9:dev1:profile:37')->update(['repository_id' => null]);
        DB::table('actor_i18n')->insert(['id' => $this->repo, 'culture' => 'en', 'authorized_form_of_name' => $this->tag.' Museum']);
        foreach ([7, 8] as $n) {
            $this->assertSame('queued', $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:'.$n, ($n === 8 ? ['title' => 'Nothing like it '.$this->tag, 'book_id' => 'ZZ-'.$this->tag] : []) + $payload)->json('data.status'));
        }
        $item = fn (int $n) => DB::table('condition_sync_queue')->where('external_id', 'cmp:9:dev1:condition:1:'.$n)->first();
        $this->actingAs($this->user([AclGroup::ADMINISTRATOR_ID]));
        $index = route('condition.sync.index');
        $profile = DB::table('condition_sync_profile')->where('external_id', 'cmp:9:dev1:profile:37')->value('id');

        $form = $this->formFromHtml($this->get($index)->assertOk()->assertSee($this->tag.' Museum')->getContent(), route('condition.sync.profile', $profile));
        $this->from($index)->post($form['action'], ['repository_id' => $this->repo] + $form['fields'])->assertRedirect($index)->assertSessionHasNoErrors();
        $shown = $this->formFromHtml($this->get($index)->assertSee('Profile link saved')->getContent(), route('condition.sync.profile', $profile), asRendered: true);
        $this->assertSame((string) $this->repo, $shown['fields']['repository_id']);

        $this->from($index)->post(route('condition.sync.retry'))->assertRedirect($index);
        $this->get($index)->assertSee('queued assessment(s) matched.');
        $this->assertNotSame('queued', $item(7)->status);
        $this->assertSame('queued', $item(8)->status);

        $form = $this->formFromHtml($this->get($index)->getContent(), route('condition.sync.resolve', $item(8)->id));
        $this->assertSame(['record'], array_keys($form['fields']));
        $this->from($index)->post($form['action'], ['record' => 'no-such-record-'.$this->tag])->assertSessionHasErrors('record');
        $this->from($index)->post($form['action'], ['record' => 'csy-'.$this->record])->assertSessionHasNoErrors()->assertRedirect($index);
        $this->get($index)->assertSee('Linked. The assessment is now condition check');
        $this->assertNotSame('queued', $item(8)->status);
        $this->assertGreaterThanOrEqual(1, DB::table('spectrum_condition_check')->where('object_id', $this->record)->count());
    }

    public function test_reports_surveys_status_and_the_staff_pages(): void
    {
        $check = $this->api('PUT', 'assessments/cmp:9:dev1:condition:1:1', $this->ready())->json('data.check_id');
        $photo = UploadedFile::fake()->image('cover.jpg', 60, 40);
        $this->post('/api/v2/condition-sync/assessments/cmp:9:dev1:condition:1:1/photos/cmp:9:dev1:photo:1',
            ['file' => $photo, 'sha256' => hash_file('sha256', $photo->getRealPath()), 'role' => 'cover',
             'annotations' => json_encode([
                 ['x' => 0.2, 'y' => 0.3, 'r' => 0.05, 'kind' => 'circle', 'comment' => 'tear', 'points_json' => '[]'],
                 // ConAss rectangles: x/y/r are 0 and points_json holds two opposite corners.
                 ['x' => 0, 'y' => 0, 'r' => 0, 'kind' => 'rectangle', 'comment' => 'loss of material', 'points_json' => '[[0.8909,0.1564],[0.5311,0.0752]]'],
             ])],
            ['X-API-Key' => $this->key, 'Accept' => 'application/json'])->assertOk();

        $this->api('PUT', 'profiles/cmp:9:dev1:profile:37/surveys/cmp:9:dev1:survey:1', [
            'dictionary_version' => 'questions.yaml 2026-11', 'answers' => [['section_id' => 1, 'question_id' => 3, 'value' => 'Yes']],
        ])->assertOk()->assertJsonPath('data.status', 'created');
        $this->api('PUT', 'profiles/cmp:9:dev1:profile:37/surveys/cmp:9:dev1:survey:1', [
            'dictionary_version' => 'questions.yaml 2026-11', 'answers' => [['section_id' => 1, 'question_id' => 3, 'value' => 'Yes']],
        ])->assertJsonPath('data.status', 'unchanged');

        $pdf = fn (string $name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n% ".$name."\n%%EOF");
        $send = function (string $id, $file, string $when) {
            return $this->post('/api/v2/condition-sync/profiles/cmp:9:dev1:profile:37/reports/'.$id, [
                'file' => $file, 'sha256' => hash_file('sha256', $file->getRealPath()), 'report_type' => 'condition',
                'generated_at' => $when, 'covers' => ['cmp:9:dev1:condition:1:1'],
            ], ['X-API-Key' => $this->key, 'Accept' => 'application/json']);
        };
        $send('cmp:9:dev1:report:1', $pdf('first.pdf'), '2026-12-03 11:00:00')->assertOk()->assertJsonPath('data.current', true);
        $send('cmp:9:dev1:report:2', $pdf('second.pdf'), '2026-12-04 11:00:00')->assertOk()->assertJsonPath('data.current', true);
        $this->assertSame([0, 1], DB::table('condition_sync_report')->where('profile_external_id', 'cmp:9:dev1:profile:37')
            ->orderBy('generated_at')->pluck('is_current')->map(fn ($v) => (int) $v)->all());

        $status = $this->api('GET', 'status')->assertOk()->json('data');
        $this->assertSame(1, (int) $status['counts']['check']);

        $this->actingAs($this->user([AclGroup::ADMINISTRATOR_ID]));
        $this->get(route('condition.sync.index'))->assertOk()->assertSee('Smuts House Museum');
        $page = $this->get(route('condition.sync.check', $check))->assertOk()->assertSee('tear')->assertSee('<ellipse', false)->assertSee('loss of material');
        // The back link returns to the record the assessment belongs to.
        $page->assertSee('href="'.url('/csy-'.$this->record).'"', false);
        // The rectangle is the box between its corners, not a diagonal line.
        $this->assertMatchesRegularExpression('/<rect x="0\\.5311" y="0\\.0752" width="0\\.3598" height="0\\.0812"/', preg_replace('/(\\d\\.\\d{4})\\d+/', '$1', $page->getContent()));
        $this->assertStringNotContainsString('<polyline', $page->getContent());
        $photoId = DB::table('spectrum_condition_photo')->where('condition_check_id', $check)->value('id');
        // The general condition photos page shows the photo through the private route,
        // never as an uploads address or a server path, and offers no Delete.
        $photoPath = DB::table('spectrum_condition_photo')->where('id', $photoId)->value('file_path');
        $photosPage = $this->get('/condition/check/'.$check.'/photos')->assertOk();
        $photosPage->assertSee(route('condition.sync.photo', $photoId), false)
            ->assertDontSee($photoPath, false)
            ->assertDontSee(route('condition.photo.delete', $photoId), false);
        $this->get(route('condition.annotate', $photoId))->assertOk()->assertSee(route('condition.sync.photo', $photoId), false);
        $this->postJson(route('condition.photo.delete', $photoId))->assertStatus(409);
        $this->assertTrue(DB::table('spectrum_condition_photo')->where('id', $photoId)->exists());

        $res = $this->get(route('condition.sync.photo', $photoId))->assertOk();
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
    }
}
