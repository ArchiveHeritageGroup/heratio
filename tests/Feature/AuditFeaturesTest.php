<?php

/**
 * AuditFeaturesTest - the small features the audit found missing or hidden:
 *  1. Privacy complaints: the add, edit and self-service forms save.
 *  2. Research project share links: a read-only public page, revocable,
 *     showing only records DisclosureGate allows.
 *  3. Research journal export: CSV and printable PDF, own entries only.
 *  4. Self-registration lands in the Pending Registrations queue; approval
 *     activates the account.
 *  5. AI condition training: consent records and dataset packages; ConAss
 *     photos never become training data.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgAiServices\Services\ConditionTrainingService;
use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\AhgSettingsService;
use AhgCore\Services\DisclosureGate;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuditFeaturesTest extends TestCase
{
    use DatabaseTransactions;

    private ?string $trainingDir = null;

    protected function setUp(): void
    {
        parent::setUp();
        AclService::forgetUser();
        AhgSettingsService::clearCache();
    }

    protected function tearDown(): void
    {
        if ($this->trainingDir && is_dir($this->trainingDir)) {
            exec('rm -rf ' . escapeshellarg($this->trainingDir));
        }
        AhgSettingsService::clearCache();
        parent::tearDown();
    }

    private function user(bool $admin = false): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'af-'.$id, 'email' => uniqid('af-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $admin ? 100 : 99]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function record(int $status = 160): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => "AF-$id"]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => "Audit feature $id"]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => "af-rec-$id"]);
        DB::table('status')->insert(['id' => \AhgCore\Support\StatusRow::allocateId(), 'object_id' => $id, 'type_id' => 158, 'status_id' => $status]);

        return $id;
    }

    private function researcher(User $u): int
    {
        return (int) DB::table('research_researcher')->insertGetId([
            'user_id' => $u->id, 'first_name' => 'Ada', 'last_name' => 'Tester', 'email' => $u->email, 'created_at' => now(),
        ]);
    }

    private function noCsrf(): self
    {
        return $this->withoutMiddleware([VerifyCsrfToken::class, \AhgPrivacy\Middleware\EnsureDataProtectionEnabled::class]);
    }

    // 1. Privacy complaints ---------------------------------------------------

    public function test_complaint_add_edit_and_self_service_forms_save(): void
    {
        $admin = $this->user(true);
        $this->actingAs($admin)->noCsrf()
            ->post(route('ahgprivacy.complaint-add.store'), ['complainant_name' => 'Pat Doe', 'complaint_type' => 'not-a-type'])
            ->assertSessionHasErrors('complaint_type');

        $this->actingAs($admin)->noCsrf()->post(route('ahgprivacy.complaint-add.store'), [
            'complainant_name' => 'Pat Doe', 'complainant_email' => 'pat@example.test', 'complaint_type' => 'other',
            'description' => 'Logged by staff', 'assigned_to' => $admin->id,
        ])->assertRedirect();
        $row = DB::table('privacy_complaint')->where('description', 'Logged by staff')->first();
        $this->assertNotNull($row);
        $this->assertStringStartsWith('CMP-', $row->reference_number);
        $this->assertSame('received', $row->status);

        $this->actingAs($admin)->noCsrf()->post(route('ahgprivacy.complaint-edit.store'), [
            'id' => $row->id, 'complainant_name' => 'Pat Doe', 'complaint_type' => 'other', 'status' => 'resolved', 'resolution' => 'Sorted',
        ])->assertRedirect(route('ahgprivacy.complaint-view', ['id' => $row->id]));
        $row = DB::table('privacy_complaint')->find($row->id);
        $this->assertSame('resolved', $row->status);
        $this->actingAs($admin)->noCsrf()->get(route('ahgprivacy.complaint-add'))->assertOk()->assertSee(route('ahgprivacy.complaint-add.store'), false);
        $this->actingAs($admin)->noCsrf()->get(route('ahgprivacy.complaint-edit', ['id' => $row->id]))->assertOk()->assertSee(route('ahgprivacy.complaint-edit.store'), false);
        $this->assertNotNull($row->resolved_date);

        // A signed-in data subject lodges one from the self-service form.
        $this->actingAs($this->user())->noCsrf()->post(route('ahgprivacy.complaint.store'), [
            'complainant_name' => 'Sam Subject', 'complainant_email' => 'sam@example.test', 'complaint_type' => 'marketing',
            'description' => 'Self-service complaint', 'assigned_to' => $admin->id,
        ])->assertRedirect(route('ahgprivacy.complaint-confirmation'))->assertSessionHas('complaint_reference');
        $self = DB::table('privacy_complaint')->where('description', 'Self-service complaint')->first();
        $this->assertNull($self->assigned_to, 'a data subject cannot assign the complaint');
    }

    // 2. Research project share links -------------------------------------------

    public function test_shared_project_link_is_opt_in_revocable_and_gated(): void
    {
        if (! Schema::hasColumn('research_project', 'share_enabled_at')) {
            $this->markTestSkipped('share_enabled_at migration not applied');
        }
        $owner = $this->user();
        $rid = $this->researcher($owner);
        $pid = (int) DB::table('research_project')->insertGetId([
            'owner_id' => $rid, 'title' => 'Shared Project AF', 'description' => 'About the project',
            'share_token' => bin2hex(random_bytes(32)), 'created_at' => now(),
        ]);
        DB::table('research_project_collaborator')->insert(['project_id' => $pid, 'researcher_id' => $rid, 'role' => 'owner', 'status' => 'accepted']);
        $published = $this->record(160);
        $draft = $this->record(159);
        DB::table('research_project_resource')->insert([
            ['project_id' => $pid, 'resource_type' => 'information_object', 'object_id' => $published, 'title' => 'Published item AF', 'notes' => 'secret note AF'],
            ['project_id' => $pid, 'resource_type' => 'information_object', 'object_id' => $draft, 'title' => 'Draft item AF', 'notes' => null],
        ]);

        // The token every project gets at creation does not open anything.
        $creationToken = DB::table('research_project')->where('id', $pid)->value('share_token');
        $this->get(route('research.sharedProject', $creationToken))->assertNotFound();

        $this->actingAs($owner)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('research.shareProject', $pid), ['form_action' => 'generate_token'])->assertRedirect();
        $token = DB::table('research_project')->where('id', $pid)->value('share_token');
        $this->assertNotSame($creationToken, $token);
        $this->actingAs($owner)->get(route('research.shareProject', $pid))->assertOk()->assertSee(route('research.sharedProject', $token), false);

        auth()->logout();
        $this->get(route('research.sharedProject', $token))->assertOk()
            ->assertSee('Shared Project AF')->assertSee('Published item AF')
            ->assertDontSee('Draft item AF')->assertDontSee('secret note AF');

        // A collaborator who is not the owner cannot change the link.
        $other = $this->user();
        $orid = $this->researcher($other);
        DB::table('research_project_collaborator')->insert(['project_id' => $pid, 'researcher_id' => $orid, 'role' => 'contributor', 'status' => 'accepted']);
        $this->actingAs($other)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('research.shareProject', $pid), ['form_action' => 'revoke_token'])->assertForbidden();

        $this->actingAs($owner)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('research.shareProject', $pid), ['form_action' => 'revoke_token'])->assertRedirect();
        auth()->logout();
        $this->get(route('research.sharedProject', $token))->assertNotFound();
    }

    // 3. Research journal export ------------------------------------------------

    public function test_journal_export_csv_and_print_view_are_owner_only(): void
    {
        $me = $this->user();
        $rid = $this->researcher($me);
        $someoneElse = $this->researcher($this->user());
        DB::table('research_journal_entry')->insert([
            ['researcher_id' => $rid, 'entry_date' => '2026-12-01', 'title' => 'My entry AF', 'content' => '<p>=SUM(A1) notes</p>', 'content_format' => 'html', 'entry_type' => 'manual'],
            ['researcher_id' => $someoneElse, 'entry_date' => '2026-12-01', 'title' => 'Not mine AF', 'content' => 'x', 'content_format' => 'html', 'entry_type' => 'manual'],
        ]);

        $csv = $this->actingAs($me)->get(route('research.exportJournal', ['format' => 'csv']));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', $csv->headers->get('Content-Type'));
        $body = $csv->streamedContent();
        $this->assertStringContainsString('My entry AF', $body);
        $this->assertStringNotContainsString('Not mine AF', $body);
        $this->assertStringContainsString("'=SUM(A1) notes", $body, 'formula-like cells are neutralised');

        $this->actingAs($me)->get(route('research.exportJournal', ['format' => 'pdf']))
            ->assertOk()->assertSee('My entry AF')->assertDontSee('Not mine AF');
        $this->actingAs($me)->get(route('research.exportJournal', ['format' => 'exe']))->assertSessionHasErrors('format');
        $page = $this->actingAs($me)->get(route('research.journal'))->getContent();
        $this->assertStringContainsString(route('research.exportJournal', ['format' => 'csv']), $page);
    }

    // 4. Self-registration queue ------------------------------------------------

    public function test_self_registration_queues_and_approval_activates(): void
    {
        DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'registration_enabled'], ['setting_value' => '1', 'setting_group' => 'security']);
        AhgSettingsService::clearCache();

        $name = 'afreg'.substr(uniqid(), -8);
        $this->withoutMiddleware([VerifyCsrfToken::class, \Illuminate\Routing\Middleware\ThrottleRequests::class])->post('/user/register', [
            'username' => $name, 'email' => $name.'@example.test', 'password' => 'Str0ng-pass-AF', 'password_confirmation' => 'Str0ng-pass-AF',
        ])->assertRedirect(route('login'));
        $user = DB::table('user')->where('username', $name)->first();
        $this->assertSame(0, (int) $user->active);
        $req = DB::table('user_registration_request')->where('user_id', $user->id)->first();
        $this->assertNotNull($req, 'register writes a queue row');
        $this->assertSame('pending', $req->status);

        $admin = $this->user(true);
        $this->actingAs($admin)->get(route('user.registration.pending'))->assertOk()->assertSee($name);
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post(route('user.registration.approve'), ['request_id' => $req->id])
            ->assertRedirect(route('user.registration.pending'));
        $this->assertSame(1, (int) DB::table('user')->where('id', $user->id)->value('active'));
        $this->assertSame('approved', DB::table('user_registration_request')->where('id', $req->id)->value('status'));

        // Off by default: the form answers 404 when the setting is off.
        DB::table('ahg_settings')->where('setting_key', 'registration_enabled')->update(['setting_value' => '0']);
        AhgSettingsService::clearCache();
        $this->get('/user/register')->assertNotFound();
    }

    // 5. AI condition training --------------------------------------------------

    public function test_training_consent_and_dataset_never_include_conass(): void
    {
        if (! Schema::hasTable('ahg_ai_condition_training_consent')) {
            $this->markTestSkipped('training migration not applied');
        }
        $this->trainingDir = sys_get_temp_dir() . '/af-training-' . uniqid();
        $uploads = $this->trainingDir . '/uploads';
        mkdir($uploads, 0775, true);
        config(['heratio.ai_training_path' => $this->trainingDir . '/store', 'heratio.uploads_path' => $uploads, 'heratio.storage_path' => $uploads]);
        $this->app->instance(DisclosureGate::class, new class extends DisclosureGate
        {
            public function restrictedIds(): array
            {
                return [];
            }
        });

        $okImage = $uploads . '/ok.jpg';
        $conassImage = $uploads . '/conassphoto123.jpg';
        file_put_contents($okImage, 'jpg');
        file_put_contents($conassImage, 'jpg');
        DB::table('spectrum_condition_photo')->insert(['source_type' => 'conass', 'filename' => 'conassphoto123.jpg', 'file_path' => $conassImage, 'original_filename' => 'c.jpg']);

        $clientId = (int) DB::table('ahg_ai_condition_client')->insertGetId(['name' => 'AF Client', 'api_key' => 'af-'.uniqid(), 'can_contribute_training' => 1]);
        $mk = fn (array $a) => (int) DB::table('ahg_ai_condition_assessment')->insertGetId($a + ['is_confirmed' => 1, 'review_status' => 'confirmed', 'condition_grade' => 'fair', 'source' => 'manual']);
        $own = $mk(['image_path' => $okImage]);
        $conassPhoto = $mk(['image_path' => $conassImage]);
        $conassSource = $mk(['source' => 'conass']);
        $client = $mk(['api_client_id' => $clientId, 'image_path' => $okImage]);
        $unconfirmed = $mk(['is_confirmed' => 0, 'image_path' => $okImage]);
        foreach ([$own, $conassPhoto, $conassSource, $client, $unconfirmed] as $id) {
            DB::table('ahg_ai_condition_damage')->insert(['assessment_id' => $id, 'damage_type' => 'tear', 'confidence' => 0.9, 'bbox_x' => 1, 'bbox_y' => 2, 'bbox_w' => 3, 'bbox_h' => 4]);
        }

        $svc = app(ConditionTrainingService::class);
        $ids = fn () => $svc->eligibility()['items']->pluck('id')->all();
        $this->assertSame([$own], $ids(), 'client data needs consent; ConAss and unconfirmed never count');

        $admin = $this->user(true);
        $http = $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class);
        $http->post(route('settings.ai-condition.client.upload-consent'), [
            'id' => $clientId, 'scope' => 'annotations_only', 'agreed_by_name' => 'Dr Example', 'agreed_by_role' => 'Director',
            'agreed_at' => '2026-12-01', 'consent_doc' => UploadedFile::fake()->create('consent.pdf', 10, 'application/pdf'),
        ])->assertRedirect();
        $consent = DB::table('ahg_ai_condition_training_consent')->where('client_id', $clientId)->first();
        $this->assertSame('Dr Example', $consent->agreed_by_name);
        $this->assertNull($consent->approved_at);
        $this->assertSame([$own], $ids(), 'unapproved consent does not count');

        $http->post(route('settings.ai-condition.client.approve-training'), ['id' => $clientId, 'approve_action' => 'approve'])->assertRedirect();
        $items = $svc->eligibility()['items']->keyBy('id');
        $this->assertEqualsCanonicalizing([$own, $client], $items->keys()->all());
        $this->assertNull($items[$client]->training_image, 'annotations-only consent keeps the image out');

        $res = $http->postJson(route('admin.ai.condition.api.training.datasets.build'))->assertOk()->json();
        $ds = DB::table('ahg_ai_condition_training_dataset')->find($res['dataset_id']);
        $this->assertSame(2, (int) $ds->assessment_count);
        $this->assertSame(1, (int) $ds->image_count);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($ds->file_path) === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        $this->assertContains('images/'.$own.'.jpg', $names);
        $this->assertNotContains('annotations/'.$conassPhoto.'.json', $names);
        $this->assertNotContains('annotations/'.$conassSource.'.json', $names);
        $this->actingAs($admin)->get(route('admin.ai.condition.api.training.datasets.download', $ds->id))->assertOk();

        $http->post(route('settings.ai-condition.client.approve-training'), ['id' => $clientId, 'approve_action' => 'revoke'])->assertRedirect();
        $this->assertSame([$own], $ids(), 'revoked consent stops counting');
        $this->actingAs($admin)->get(route('admin.ai.condition.training'))->assertOk()->assertSee(route('admin.ai.condition.api.training.datasets.build'), false);
        $this->actingAs($admin)->get(route('settings.ai-condition'))->assertOk()->assertSee('AF Client')->assertSee(route('settings.ai-condition.client.upload-consent'), false);
        $this->assertFalse(ConditionTrainingService::trainerAvailable());
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('admin.ai.condition.api.training.start'));
    }
}
