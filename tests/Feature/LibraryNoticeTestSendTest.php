<?php

/**
 * LibraryNoticeTestSendTest - #1474 item 2: "Send a test" on a notice template
 * pushes it down its own channel, keeps the outcome, and shows it on reload.
 */

namespace Tests\Feature;

use AhgSecurityClearance\Services\OtpService;
use AhgSecurityClearance\Services\SmsGatewayInterface;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LibraryNoticeTestSendTest extends TestCase
{
    use DatabaseTransactions;

    private string $tag;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['library_notice_template', 'library_notice_test', 'library_overdue_notice_log'] as $table) {
            if (!Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} not present in this install.");
            }
        }
        $this->tag = 'nt' . substr(uniqid('', true), -8);
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->actingAs($this->admin());
    }

    private function admin(): \AhgCore\Models\User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'notice-' . $id, 'email' => $this->tag . '@example.test', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        \Illuminate\Support\Facades\Cache::forget("acl_groups_{$id}");

        return \AhgCore\Models\User::findOrFail($id);
    }

    private function template(string $channel): int
    {
        return (int) DB::table('library_notice_template')->insertGetId([
            'notice_type' => 'test_' . $this->tag, 'channel' => $channel,
            'subject' => 'Overdue {{title}} ' . $this->tag, 'body' => 'Dear {{patron_name}}, {{title}} is {{days_overdue}} days late.',
            'trigger_days_overdue' => 1, 'is_active' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_an_email_test_is_sent_rendered_and_listed_on_reload(): void
    {
        $id = $this->template('email');
        $logBefore = DB::table('library_overdue_notice_log')->count();
        $sent = [];
        Event::listen(MessageSent::class, function (MessageSent $e) use (&$sent) {
            $sent[] = $e->message;
        });

        $this->post("/library-manage/notice-templates/{$id}/test", ['recipient' => 'desk-' . $this->tag . '@example.test'])
            ->assertRedirect("/library-manage/notice-templates/{$id}/edit");

        $this->assertCount(1, $sent);
        $this->assertSame('[Test] Overdue The Art of Cataloguing ' . $this->tag, $sent[0]->getSubject());
        $this->assertStringContainsString('Dear Jane Doe, The Art of Cataloguing is 9 days late.', $sent[0]->getTextBody());

        $row = DB::table('library_notice_test')->where('template_id', $id)->first();
        $this->assertSame('sent', $row->status);
        $this->assertSame('desk-' . $this->tag . '@example.test', $row->recipient);
        $this->assertSame($logBefore, DB::table('library_overdue_notice_log')->count(), 'a test must never count as a patron notice');

        $this->get("/library-manage/notice-templates/{$id}/edit")
            ->assertOk()
            ->assertSee('desk-' . $this->tag . '@example.test')
            ->assertSee('notice-' . auth()->id());
    }

    public function test_a_bad_email_address_is_refused_and_nothing_is_recorded(): void
    {
        $id = $this->template('email');

        $this->post("/library-manage/notice-templates/{$id}/test", ['recipient' => 'not-an-address'])
            ->assertSessionHasErrors('recipient');

        $this->assertSame(0, DB::table('library_notice_test')->where('template_id', $id)->count());
    }

    public function test_an_sms_test_without_a_gateway_is_recorded_as_failed_with_the_reason(): void
    {
        $id = $this->template('sms');

        $this->post("/library-manage/notice-templates/{$id}/test", ['recipient' => '+27 82 555 0100'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $row = DB::table('library_notice_test')->where('template_id', $id)->first();
        $this->assertSame('failed', $row->status);
        $this->assertSame('+27825550100', $row->recipient);
        $this->assertStringContainsString('No SMS gateway', (string) $row->error);

        $this->get("/library-manage/notice-templates/{$id}/edit")->assertOk()->assertSee('No SMS gateway is configured, so nothing was sent.');
    }

    public function test_an_sms_test_goes_through_a_configured_gateway(): void
    {
        $id = $this->template('sms');
        $gateway = new class implements SmsGatewayInterface {
            public array $sent = [];

            public function send(string $to, string $body): bool
            {
                $this->sent[] = [$to, $body];

                return true;
            }
        };
        $otp = $this->getMockBuilder(OtpService::class)->disableOriginalConstructor()->onlyMethods(['smsGateway'])->getMock();
        $otp->method('smsGateway')->willReturn($gateway);
        $this->app->instance(OtpService::class, $otp);

        $this->post("/library-manage/notice-templates/{$id}/test", ['recipient' => '082-555-0101'])->assertSessionHas('success');

        $this->assertSame('0825550101', $gateway->sent[0][0]);
        $this->assertStringContainsString('Dear Jane Doe', $gateway->sent[0][1]);
        $this->assertSame('sent', DB::table('library_notice_test')->where('template_id', $id)->value('status'));
    }

    public function test_an_sms_number_that_is_not_a_phone_number_is_refused(): void
    {
        $id = $this->template('sms');

        $this->post("/library-manage/notice-templates/{$id}/test", ['recipient' => 'call me'])->assertSessionHasErrors('recipient');

        $this->assertSame(0, DB::table('library_notice_test')->where('template_id', $id)->count());
    }

    public function test_a_print_test_downloads_a_pdf_and_is_recorded(): void
    {
        $id = $this->template('print');

        $response = $this->post("/library-manage/notice-templates/{$id}/test");

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame('sent', DB::table('library_notice_test')->where('template_id', $id)->value('status'));
    }
}
