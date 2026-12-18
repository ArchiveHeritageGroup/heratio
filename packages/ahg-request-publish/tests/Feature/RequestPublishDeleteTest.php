<?php

/**
 * The publication request edit page has a Delete Request button that really
 * deletes the request, and the old submit address sends the user to the
 * publish-request form instead of showing a "submitted" page that saved
 * nothing.
 */

namespace AhgRequestPublish\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RequestPublishDeleteTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private int $rtp;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('request_to_publish') || ! Schema::hasTable('request_to_publish_i18n')) {
            $this->markTestSkipped('Request to publish tables not installed');
        }
        $this->signInAsAdmin();

        $now = now();
        $this->rtp = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRequestToPublish', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('request_to_publish')->insert(['id' => $this->rtp, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('request_to_publish_i18n')->insert(['id' => $this->rtp, 'culture' => 'en', 'rtp_name' => 'Thandi', 'rtp_surname' => 'Mokoena', 'rtp_institution' => 'Harbour Press', 'status_id' => 220, 'created_at' => $now]);
        DB::table('slug')->insert(['object_id' => $this->rtp, 'slug' => 'rtp-test-'.$this->rtp]);
    }

    public function test_edit_page_has_a_working_delete_button(): void
    {
        $this->get(route('request-publish.edit', $this->rtp))->assertOk()
            ->assertSee('Harbour Press')
            ->assertSee(route('request-publish.destroy', $this->rtp), false)
            ->assertSee('form="rtp-delete-form"', false);

        $this->post(route('request-publish.destroy', $this->rtp))
            ->assertRedirect(route('request-publish.browse'));

        $this->assertFalse(DB::table('request_to_publish')->where('id', $this->rtp)->exists());
        $this->assertFalse(DB::table('request_to_publish_i18n')->where('id', $this->rtp)->exists());
        $this->assertFalse(DB::table('slug')->where('object_id', $this->rtp)->exists());
        $this->assertFalse(DB::table('object')->where('id', $this->rtp)->exists());
    }

    public function test_delete_of_unknown_request_is_404(): void
    {
        $this->post(route('request-publish.destroy', 999999999))->assertNotFound();
    }

    public function test_legacy_submit_redirects_to_the_publish_request_form(): void
    {
        $this->post(route('request-publish.submit', 'some-record'))
            ->assertRedirect(route('publish-request.form', 'some-record'));
    }
}
