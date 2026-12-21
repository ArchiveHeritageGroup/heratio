<?php

/**
 * Security pages under Admin > Security reach the pages that do the work:
 * a user's clearance page from the clearances list, the watermark trace from
 * the watermark settings, and the declassification form from the scheduled
 * declassification list and the object security page. The trace form used
 * to GET a page that ignored the code, and the list's "Process" button
 * posted to a handler that saved nothing but reported success.
 */

namespace AhgAcl\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AclSecurityReachabilityTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private int $io;

    private int $secret;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdmin();

        $now = now();
        $level = (int) DB::table('security_classification')->max('level') + 1;
        $this->secret = (int) DB::table('security_classification')->insertGetId(['code' => 'TS'.random_int(1000, 9999), 'level' => $level, 'name' => 'Test Secret', 'requires_justification' => 0, 'requires_approval' => 0, 'requires_2fa' => 0, 'watermark_required' => 0, 'download_allowed' => 1, 'print_allowed' => 1, 'copy_allowed' => 1, 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        $this->io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $now, 'updated_at' => $now]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $this->io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => 'ACL-T-1', 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Cabinet memoranda 1961']);
    }

    public function test_clearances_list_opens_each_users_clearance_page(): void
    {
        // A username that is not a slug: the old link (by username) could not be built for it.
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'clerk@example.test', 'email' => 'clerk-'.$id.'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);

        $this->get(route('acl.clearances'))->assertOk()
            ->assertSee(route('acl.user-clearance', ['id' => $id]), false);
        $this->get(route('acl.user-clearance', ['id' => $id]))->assertOk()->assertSee('clerk@example.test');
    }

    public function test_watermark_trace_is_linked_and_finds_the_download(): void
    {
        $this->get(route('acl.watermark-settings'))->assertOk()->assertSee(route('acl.trace-watermark'), false);
        $this->get(route('acl.trace-watermark'))->assertOk()->assertSee(route('acl.trace-watermark-result'), false);

        DB::table('security_watermark_log')->insert(['user_id' => auth()->id(), 'object_id' => $this->io, 'watermark_type' => 'visible', 'watermark_text' => 'Issued to tester', 'watermark_code' => 'ABCDEF123456', 'ip_address' => '10.0.0.9', 'created_at' => now()]);

        $this->post(route('acl.trace-watermark-result'), ['watermark_code' => 'abcdef123456'])->assertOk()
            ->assertSee('Watermark Found')->assertSee('Cabinet memoranda 1961')->assertSee('10.0.0.9');
        $this->post(route('acl.trace-watermark-result'), ['watermark_code' => 'ZZZZZZ999999'])->assertOk()
            ->assertSee('No watermark found');

        // The older address opens the same page.
        $this->get('/admin/security-clearance/trace-watermark')->assertRedirect(route('acl.trace-watermark'));
    }

    public function test_declassification_list_and_object_page_open_the_declassification_form(): void
    {
        DB::table('object_security_classification')->insert(['object_id' => $this->io, 'classification_id' => $this->secret, 'classified_by' => auth()->id(), 'assigned_by' => auth()->id(), 'classified_at' => now(), 'assigned_at' => now(), 'active' => 1]);
        DB::table('object_declassification_schedule')->insert(['object_id' => $this->io, 'from_classification_id' => $this->secret, 'scheduled_date' => now()->subDay()->toDateString(), 'processed' => 0, 'created_at' => now()]);

        $target = route('security-clearance.declassification', ['id' => $this->io]);
        $this->get(route('acl.declassification'))->assertOk()->assertSee($target, false)
            ->assertDontSee('/admin/acl/declassify"', false);
        $this->get(route('acl.object-view', ['id' => $this->io]))->assertOk()->assertSee($target, false);
        $this->get($target)->assertOk()->assertSee('Cabinet memoranda 1961');
    }
}
