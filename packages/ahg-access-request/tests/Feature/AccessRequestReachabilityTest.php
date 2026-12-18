<?php

/**
 * The all-requests list is reachable from the pending queue, and the "Request
 * the original" form on a record submits. It posted to the general request
 * form, which demands a subject, type and scope the page never asks for, so
 * every object request failed validation.
 */

namespace AhgAccessRequest\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccessRequestReachabilityTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private int $io;

    private string $slug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdmin();

        $now = now();
        if (! DB::table('security_classification')->exists()) {
            DB::table('security_classification')->insert(['code' => 'PUBLIC', 'level' => 0, 'name' => 'Public', 'requires_justification' => 0, 'requires_approval' => 0, 'requires_2fa' => 0, 'watermark_required' => 0, 'download_allowed' => 1, 'print_allowed' => 1, 'copy_allowed' => 1, 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
        }
        $this->io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $now, 'updated_at' => $now]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $this->io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => 'AR-T-1', 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Minute book of the harbour board']);
        $this->slug = 'ar-test-'.$this->io;
        DB::table('slug')->insert(['object_id' => $this->io, 'slug' => $this->slug]);
    }

    public function test_pending_queue_links_to_all_requests(): void
    {
        $this->get(route('accessRequest.pending'))->assertOk()
            ->assertSee(route('accessRequest.browse'), false);
        $this->get(route('accessRequest.browse'))->assertOk();
    }

    public function test_object_request_form_submits_and_records_the_object(): void
    {
        $this->get(route('accessRequest.requestObject', $this->slug))->assertOk()
            ->assertSee('Minute book of the harbour board')
            ->assertSee(route('accessRequest.storeObjectRequest'), false)
            ->assertSee('name="object_id" value="'.$this->io.'"', false);

        $this->post(route('accessRequest.storeObjectRequest'), ['object_id' => $this->io, 'reason' => 'Research on port history'])
            ->assertRedirect(route('accessRequest.myRequests'));

        $request = DB::table('access_request')->where('user_id', auth()->id())->orderByDesc('id')->first();
        $this->assertNotNull($request);
        $this->assertSame('object', $request->request_type);
        $this->assertSame('Research on port history', $request->reason);
        $this->assertSame('Minute book of the harbour board', DB::table('access_request_scope')->where('request_id', $request->id)->value('object_title'));
    }

    public function test_unknown_record_is_not_found(): void
    {
        $this->get(route('accessRequest.requestObject', 'no-such-record-'.$this->io))->assertNotFound();
        $this->post(route('accessRequest.storeObjectRequest'), ['object_id' => 999999999, 'reason' => 'x'])->assertSessionHasErrors('object_id');
    }
}
