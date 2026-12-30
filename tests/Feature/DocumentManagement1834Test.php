<?php

/**
 * DocumentManagement1834Test - heratio#1834 part A, the document view:
 *  - check-out and check-in from the document view make a version with its note;
 *  - two versions' text can be compared, and a file with no text says so;
 *  - an older version can be restored (as a new version);
 *  - only an administrator can break someone else's check-out, with a reason, audited;
 *  - derivatives record the version they came from and show out of date after a new version;
 *  - the document state changes through the Dropdown Manager values, with history;
 *  - users without the rights are refused.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Licensed under the GNU AGPL v3.
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\MediaCheckoutService;
use AhgMediaProcessing\Services\DerivativeLineageService;
use AhgMediaProcessing\Services\DocumentService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentManagement1834Test extends TestCase
{
    use DatabaseTransactions;

    private string $root;

    private int $io;

    private int $master;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ahg_media_checkout', 'ahg_file_version', 'ahg_derivative_lineage', 'ahg_document_state'] as $t) {
            if (! Schema::hasTable($t)) {
                $this->markTestSkipped($t.' not migrated in this database.');
            }
        }
        Queue::fake();
        $this->root = sys_get_temp_dir().'/ahg-dm-'.uniqid();
        mkdir($this->root.'/archive/r/dm', 0777, true);
        config(['heratio.uploads_path' => $this->root.'/archive', 'heratio.storage_path' => $this->root]);

        $this->io = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $this->io, 'identifier' => 'DM-001', 'source_culture' => 'en', 'lft' => 5000200, 'rgt' => 5000201]);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Board minutes']);
        DB::table('slug')->insert(['object_id' => $this->io, 'slug' => 'dm-'.$this->io]);

        file_put_contents($this->root.'/archive/r/dm/minutes.txt', "Item 1: budget\nItem 2: staffing\n");
        $this->master = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $this->master, 'object_id' => $this->io, 'usage_id' => 140, 'name' => 'minutes.txt', 'path' => '/uploads/r/dm/', 'mime_type' => 'text/plain', 'byte_size' => 33]);
    }

    protected function tearDown(): void
    {
        shell_exec('rm -rf '.escapeshellarg($this->root));
        AclService::forgetUser();
        parent::tearDown();
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function user(int $group): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dm-'.$id, 'email' => uniqid('dm-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function as(User $u): static
    {
        AclService::forgetUser();

        return $this->actingAs($u);
    }

    private function checkin(User $u, string $content, string $note): void
    {
        $this->as($u)->post(route('io.digitalobject.checkout', $this->master), ['return' => 'document'])
            ->assertRedirect(route('media.document', $this->master));
        $this->as($u)->post(route('io.digitalobject.checkin', $this->master), [
            'return' => 'document', 'checkin_note' => $note,
            'checkin_file' => UploadedFile::fake()->createWithContent('minutes.txt', $content),
        ])->assertRedirect(route('media.document', $this->master))->assertSessionHas('success');
    }

    public function test_check_in_compare_and_restore_from_the_document_view(): void
    {
        $editor = $this->user(101);
        $this->as($editor)->get(route('media.document', $this->master))->assertOk()
            ->assertSee('Board minutes')->assertSee(__('Current version :v', ['v' => '1.0']))->assertSee(__('Check out'));

        $this->checkin($editor, "Item 1: budget approved\nItem 2: staffing\nItem 3: new building\n", 'Minutes after the meeting');
        $this->assertSame('1.1', MediaCheckoutService::currentVersion($this->master));
        $this->assertNull(MediaCheckoutService::active($this->master));
        $versions = DocumentService::versions(DocumentService::master($this->master));
        $this->assertSame(['1.1', '1.0'], $versions->pluck('label')->all());
        $this->assertStringContainsString('Minutes after the meeting', (string) $versions->first()->note);

        $page = $this->as($editor)->get(route('media.document', ['id' => $this->master, 'a' => '1.0', 'b' => '1.1']))->assertOk();
        $page->assertSee('Item 3: new building')->assertSee('Item 1: budget approved')
            ->assertSee(__('Changes from version :a to version :b', ['a' => '1.0', 'b' => '1.1']));
        $diff = DocumentService::compare($versions->last(), $versions->first());
        $this->assertContains(['type' => '-', 'text' => 'Item 1: budget'], $diff);
        $this->assertContains(['type' => '+', 'text' => 'Item 3: new building'], $diff);
        $this->as($editor)->get(route('media.document', ['id' => $this->master, 'a' => '9.9', 'b' => '1.1']))->assertSessionHasErrors('a');

        // A file with no text cannot be compared, and says so.
        $this->assertNull(DocumentService::text($this->root.'/missing.bin'));
        $bin = $this->root.'/archive/r/dm/blob.bin';
        // Fixed binary bytes: random ones passed as text/plain now and then and
        // failed CI run 52706039946 (30 December 2026).
        file_put_contents($bin, str_repeat("\x00\x9F\x01\xFE", 16));
        $this->assertNull(DocumentService::text($bin), 'binary bytes are not text');
        file_put_contents($this->root.'/looks.txt', "\x01\x02\x03binary\x04\x05\x06 with a .txt name");
        $this->assertNull(DocumentService::text($this->root.'/looks.txt'), 'control bytes are not text, whatever the name');
        $this->assertNull(DocumentService::compare((object) ['path' => $bin, 'name' => 'blob.bin', 'label' => 'x'], $versions->first()));

        // Restore 1.0: its text comes back as version 1.2.
        $old = DB::table('ahg_file_version')->where('digital_object_id', $this->master)->where('version_minor', 0)->value('id');
        $this->as($editor)->post(route('media.document.restore', $this->master), ['version_id' => $old])
            ->assertRedirect(route('media.document', $this->master))->assertSessionHas('success');
        $this->assertSame('1.2', MediaCheckoutService::currentVersion($this->master));
        $this->assertSame("Item 1: budget\nItem 2: staffing\n", file_get_contents($this->root.'/archive/r/dm/minutes.txt'));
        // A version of another file is refused.
        $this->as($editor)->post(route('media.document.restore', $this->master), ['version_id' => 999999999])->assertSessionHasErrors('version_id');
    }

    public function test_only_an_administrator_breaks_a_check_out_with_a_reason(): void
    {
        $holder = $this->user(101);
        $this->as($holder)->post(route('io.digitalobject.checkout', $this->master), ['checkout_note' => 'Editing']);
        $this->assertNotNull(MediaCheckoutService::active($this->master));

        $editor = $this->user(101);
        $this->as($editor)->post(route('media.document.break-lock', $this->master), ['reason' => 'Gone on leave'])->assertForbidden();
        $this->assertNotNull(MediaCheckoutService::active($this->master));

        $admin = $this->user(100);
        $this->as($admin)->get(route('media.document', $this->master))->assertOk()->assertSee(__('Break check-out'));
        $this->as($admin)->post(route('media.document.break-lock', $this->master), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->as($admin)->post(route('media.document.break-lock', $this->master), ['reason' => 'Holder on leave until March'])
            ->assertRedirect(route('media.document', $this->master))->assertSessionHas('success');

        $this->assertNull(MediaCheckoutService::active($this->master));
        $row = DB::table('ahg_media_checkout')->where('digital_object_id', $this->master)->orderByDesc('id')->first();
        $this->assertSame('cancelled', $row->status);
        $this->assertSame($admin->id, (int) $row->closed_by);
        $this->assertStringContainsString('Holder on leave until March', $row->close_note);
        $this->assertSame(1, DB::table('security_audit_log')->where('object_id', $this->io)->where('action', 'media_checkout_broken')->count());
    }

    public function test_derivatives_record_their_version_and_show_out_of_date(): void
    {
        $thumb = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $thumb, 'object_id' => null, 'parent_id' => $this->master, 'usage_id' => 142, 'name' => 'minutes_142.jpg', 'path' => '/uploads/r/dm/', 'mime_type' => 'image/jpeg', 'byte_size' => 1]);
        DerivativeLineageService::recordCurrentDerivatives($this->master);
        DerivativeLineageService::record($this->master, '1.0', 'redacted');

        $rows = DerivativeLineageService::forMaster($this->master);
        $this->assertSame(['redacted', 'thumbnail'], $rows->pluck('kind')->sort()->values()->all());
        $this->assertFalse($rows->firstWhere('kind', 'thumbnail')->out_of_date);

        $editor = $this->user(101);
        $this->as($editor)->get(route('media.document', $this->master))->assertOk()->assertSee(__('made from version :v', ['v' => '1.0']))->assertDontSee(__('Out of date'));

        $this->checkin($editor, "changed\n", 'New text');
        $rows = DerivativeLineageService::forMaster($this->master);
        $this->assertTrue($rows->firstWhere('kind', 'thumbnail')->out_of_date);
        $this->assertTrue($rows->firstWhere('kind', 'redacted')->out_of_date);
        $this->as($editor)->get(route('media.document', $this->master))->assertOk()->assertSee(__('Out of date'))->assertSee(__('Regenerate from the current version'));

        // A newer row for the same derivative wins.
        DerivativeLineageService::recordCurrentDerivatives($this->master);
        $this->assertFalse(DerivativeLineageService::forMaster($this->master)->firstWhere('kind', 'thumbnail')->out_of_date);
    }

    public function test_document_state_changes_with_history(): void
    {
        $editor = $this->user(101);
        $this->assertSame('draft', DocumentService::state($this->master));
        $this->as($editor)->post(route('media.document.state', $this->master), ['state' => 'in_review', 'note' => 'Ready for the chair'])
            ->assertRedirect(route('media.document', $this->master))->assertSessionHas('success');
        $this->assertSame('in_review', DocumentService::state($this->master));
        $this->as($editor)->post(route('media.document.state', $this->master), ['state' => 'nonsense'])->assertSessionHasErrors('state');
        $this->assertSame('in_review', DocumentService::state($this->master));

        $h = DocumentService::stateHistory($this->master)->first();
        $this->assertSame('draft', $h->from_state);
        $this->assertSame('in_review', $h->to_state);
        $this->assertSame('Ready for the chair', $h->note);
        $this->assertSame(1, DB::table('security_audit_log')->where('object_id', $this->io)->where('action', 'document_state')->count());
        $this->as($editor)->get(route('media.document', $this->master))->assertOk()->assertSee('Ready for the chair');
    }

    public function test_users_without_rights_are_refused(): void
    {
        // Not signed in: sent to the login page.
        $this->get(route('media.document', $this->master))->assertRedirect();

        // A signed-in user without editing rights cannot see an unpublished record's document view or change it.
        $reader = $this->user(99);
        $this->as($reader)->get(route('media.document', $this->master))->assertNotFound();
        $this->as($reader)->post(route('media.document.state', $this->master), ['state' => 'approved'])->assertForbidden();
        $this->as($reader)->post(route('media.document.regenerate', $this->master))->assertForbidden();
        $this->as($reader)->post(route('media.document.break-lock', $this->master), ['reason' => 'x x x'])->assertForbidden();
        $this->assertSame('draft', DocumentService::state($this->master));

        // A derivative is not a document.
        $thumb = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $thumb, 'parent_id' => $this->master, 'usage_id' => 142, 'name' => 't.jpg', 'path' => '/uploads/r/dm/', 'mime_type' => 'image/jpeg', 'byte_size' => 1]);
        $this->as($this->user(100))->get(route('media.document', $thumb))->assertNotFound();
    }

    /** The Queue::after hook reads a real serialised job payload, as a worker hands it over. */
    public function test_queue_hook_records_lineage_from_a_real_job_payload(): void
    {
        $thumb = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $thumb, 'object_id' => null, 'parent_id' => $this->master, 'usage_id' => 142, 'name' => 'minutes_142.jpg', 'path' => '/uploads/r/dm/', 'mime_type' => 'image/jpeg', 'byte_size' => 10]);
        $payload = fn (object $cmd) => json_encode([
            'displayName' => get_class($cmd),
            'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
            'data' => ['commandName' => get_class($cmd), 'command' => serialize(clone $cmd)],
        ]);
        $job = fn (object $cmd) => new \Illuminate\Queue\Jobs\SyncJob($this->app, $payload($cmd), 'sync', 'default');

        // A job that is not one of the derivative jobs is ignored.
        DerivativeLineageService::afterJob($job(new \Illuminate\Queue\CallQueuedClosure(new \Laravel\SerializableClosure\SerializableClosure(fn () => null))));
        $this->assertSame(0, DB::table('ahg_derivative_lineage')->where('derivative_do_id', $thumb)->count());

        DerivativeLineageService::afterJob($job(new \AhgCore\Jobs\RegenerateMediaJob($this->master)));
        $row = DB::table('ahg_derivative_lineage')->where('derivative_do_id', $thumb)->first();
        $this->assertNotNull($row);
        $this->assertSame($this->master, (int) $row->master_do_id);
        $this->assertSame(MediaCheckoutService::currentVersion($this->master), $row->source_version);

        DerivativeLineageService::afterJob($job(new \AhgCore\Jobs\GenerateMediaDerivativesJob($this->master)));
        $this->assertSame(2, DB::table('ahg_derivative_lineage')->where('derivative_do_id', $thumb)->count());
    }
}
