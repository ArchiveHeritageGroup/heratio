<?php

/**
 * OtpServiceTest - email / SMS OTP MFA service unit tests (issue #722).
 *
 * Exercises the four contract guarantees:
 *   - enrolment round-trip (enrol -> verifyEnrolment marks verified_at)
 *   - send + verify happy path
 *   - rate limit (60-second cooldown between sendChallenge calls)
 *   - attempt cap (5 wrong codes inside 15 min triggers lockout)
 *
 * Tests run against the same heratio_test DB used by every other package.
 * Each test cleans the OTP tables for the synthetic user_id used here so
 * the suite stays idempotent.
 *
 * @copyright 2026 Johan Pieterse / Plain Sailing Information Systems
 * @license   AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace Tests\Unit;

use AhgCore\Services\AhgSettingsService;
use AhgSecurityClearance\Services\HttpSmsGateway;
use AhgSecurityClearance\Services\NullSmsGateway;
use AhgSecurityClearance\Services\OtpNotSentException;
use AhgSecurityClearance\Services\OtpService;
use AhgSecurityClearance\Services\SmsGatewayInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    private const SYNTHETIC_USER_ID = 999000722;

    private OtpService $svc;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('ahg_otp_factor') || ! Schema::hasTable('ahg_otp_challenge')) {
            $this->markTestSkipped('OTP tables not present in test DB; run ServiceProvider boot to install.');
        }

        Mail::fake();

        $this->cleanupForUser(self::SYNTHETIC_USER_ID);
        Cache::flush();

        $this->svc = new OtpService();
    }

    protected function tearDown(): void
    {
        $this->cleanupForUser(self::SYNTHETIC_USER_ID);
        DB::table('ahg_settings')->where('setting_key', 'sms_http_endpoint')->delete();
        Cache::flush();
        parent::tearDown();
    }

    private function cleanupForUser(int $userId): void
    {
        DB::table('ahg_otp_challenge')->where('user_id', $userId)->delete();
        DB::table('ahg_otp_factor')->where('user_id', $userId)->delete();
    }

    // ─── enrolment ──────────────────────────────────────────────────────────

    public function test_enrolment_creates_factor_and_sends_first_code(): void
    {
        $factor = $this->svc->enrol(self::SYNTHETIC_USER_ID, OtpService::TYPE_EMAIL, 'Alice@Example.COM', 'Work');

        $this->assertIsObject($factor);
        $this->assertSame('alice@example.com', $factor->destination, 'email destinations are lowercased');
        $this->assertNull($factor->verified_at, 'verified_at must remain null until the user types the code');

        $challenges = DB::table('ahg_otp_challenge')
            ->where('user_id', self::SYNTHETIC_USER_ID)
            ->where('factor_id', $factor->id)
            ->get();
        $this->assertCount(1, $challenges, 'enrol must dispatch exactly one challenge');
        $this->assertNotEmpty($challenges->first()->code_hash, 'challenge stores a SHA-256 hash');
    }

    public function test_verify_enrolment_promotes_factor_with_correct_code(): void
    {
        $factor = $this->svc->enrol(self::SYNTHETIC_USER_ID, OtpService::TYPE_EMAIL, 'bob@example.com', 'Bob');
        $plain = $this->forceKnownCode($factor->id, '123456');

        $ok = $this->svc->verifyEnrolment(self::SYNTHETIC_USER_ID, $factor->id, $plain);

        $this->assertTrue($ok, 'verifyEnrolment must accept the matching code');
        $row = DB::table('ahg_otp_factor')->where('id', $factor->id)->first();
        $this->assertNotNull($row->verified_at, 'verified_at must be set after verifyEnrolment');
    }

    public function test_verify_enrolment_rejects_wrong_code(): void
    {
        $factor = $this->svc->enrol(self::SYNTHETIC_USER_ID, OtpService::TYPE_EMAIL, 'carol@example.com', 'Carol');
        $this->forceKnownCode($factor->id, '654321');

        $ok = $this->svc->verifyEnrolment(self::SYNTHETIC_USER_ID, $factor->id, '111111');

        $this->assertFalse($ok);
        $row = DB::table('ahg_otp_factor')->where('id', $factor->id)->first();
        $this->assertNull($row->verified_at, 'verified_at must stay null on bad code');
    }

    // ─── delivery ───────────────────────────────────────────────────────────

    /** An OtpService whose SMS gateway answers $result. */
    private function withGateway(bool $result): OtpService
    {
        return new class($result) extends OtpService
        {
            public function __construct(private bool $result) {}

            public function smsGateway(): SmsGatewayInterface
            {
                return new class($this->result) implements SmsGatewayInterface
                {
                    public function __construct(private bool $result) {}

                    public function send(string $to, string $body): bool
                    {
                        return $this->result;
                    }
                };
            }
        };
    }

    public function test_the_null_gateway_sends_nothing_and_logs_neither_number_nor_code(): void
    {
        $logged = [];
        Log::listen(function ($m) use (&$logged) {
            $logged[] = $m->message.json_encode($m->context);
        });

        $this->assertFalse((new NullSmsGateway)->send('+27821234567', 'Your code is 123456.'));
        $this->assertNotEmpty($logged);
        $this->assertStringNotContainsString('27821234567', implode($logged));
        $this->assertStringNotContainsString('123456', implode($logged));
    }

    public function test_the_http_gateway_logs_neither_number_nor_provider_reply(): void
    {
        $logged = [];
        Log::listen(function ($m) use (&$logged) {
            $logged[] = $m->message.json_encode($m->context);
        });
        AhgSettingsService::set('sms_http_endpoint', 'https://example.com/sms', 'security');
        foreach ([200, 500] as $status) {
            Http::swap(new \Illuminate\Http\Client\Factory);
            Http::fake(['*' => Http::response('sent 123456 to +27821234567', $status)]);
            $this->assertSame($status === 200, (new HttpSmsGateway)->send('+27821234567', 'Your code is 123456.'));
        }
        $this->assertNotEmpty($logged);
        $this->assertStringNotContainsString('27821234567', implode($logged));
        $this->assertStringNotContainsString('123456', implode($logged));
    }

    public function test_sms_is_not_enrolled_when_no_code_can_be_sent(): void
    {
        $this->assertFalse($this->svc->smsAvailable(), 'no gateway configured');
        foreach ([$this->svc, $this->withGateway(false)] as $svc) {
            try {
                $svc->enrol(self::SYNTHETIC_USER_ID, OtpService::TYPE_SMS, '+27821234567', 'Phone');
                $this->fail('enrolment must fail');
            } catch (OtpNotSentException) {
                $this->assertSame(0, DB::table('ahg_otp_factor')->where('user_id', self::SYNTHETIC_USER_ID)->count());
                $this->assertSame(0, DB::table('ahg_otp_challenge')->where('user_id', self::SYNTHETIC_USER_ID)->count());
            }
        }

        $factor = $this->withGateway(true)->enrol(self::SYNTHETIC_USER_ID, OtpService::TYPE_SMS, '+27821234567', 'Phone');
        $this->assertSame('+27821234567', $factor->destination);
    }

    public function test_a_code_that_was_not_sent_is_closed_and_does_not_block_a_retry(): void
    {
        $factor = $this->withGateway(true)->enrol(self::SYNTHETIC_USER_ID, OtpService::TYPE_SMS, '+27821234567', 'Phone');
        DB::table('ahg_otp_challenge')->where('factor_id', $factor->id)->update(['created_at' => now()->subMinutes(5)]);

        $this->assertFalse($this->withGateway(false)->sendChallenge(self::SYNTHETIC_USER_ID, $factor)->sent);
        $failed = DB::table('ahg_otp_challenge')->where('factor_id', $factor->id)->orderByDesc('id')->first();
        $this->assertNotNull($failed->consumed_at);

        $retry = $this->withGateway(true)->sendChallenge(self::SYNTHETIC_USER_ID, $factor);
        $this->assertTrue($retry->sent);
        $this->assertGreaterThan($failed->id, $retry->id, 'the retry sends a new code at once');
    }

    // ─── verify (post-enrol) ───────────────────────────────────────────────

    public function test_verify_round_trip_for_already_enrolled_factor(): void
    {
        $factor = $this->makeVerifiedFactor('dave@example.com');

        // sendChallenge() is called inside enrol() initially, but for an
        // already-verified factor we need a fresh code; rotate to a known
        // plaintext.
        $plain = $this->forceKnownCode($factor->id, '424242');

        $this->assertTrue($this->svc->verify(self::SYNTHETIC_USER_ID, $factor->id, $plain));
    }

    public function test_verify_marks_challenge_consumed_so_replay_fails(): void
    {
        $factor = $this->makeVerifiedFactor('erin@example.com');
        $plain = $this->forceKnownCode($factor->id, '777777');

        $this->assertTrue($this->svc->verify(self::SYNTHETIC_USER_ID, $factor->id, $plain));
        $this->assertFalse($this->svc->verify(self::SYNTHETIC_USER_ID, $factor->id, $plain),
            'a consumed code must not be replayable');
    }

    // ─── rate limit ────────────────────────────────────────────────────────

    public function test_send_challenge_is_throttled_to_one_per_60s(): void
    {
        $factor = $this->makeVerifiedFactor('frank@example.com');

        // Refresh handle to a plain object that the service can pass around.
        $row = DB::table('ahg_otp_factor')->where('id', $factor->id)->first();

        $this->svc->sendChallenge(self::SYNTHETIC_USER_ID, $row);
        $countAfterFirst = DB::table('ahg_otp_challenge')->where('factor_id', $factor->id)->count();

        // Second send within the throttle window must NOT produce a new row.
        $this->svc->sendChallenge(self::SYNTHETIC_USER_ID, $row);
        $countAfterSecond = DB::table('ahg_otp_challenge')->where('factor_id', $factor->id)->count();

        $this->assertSame($countAfterFirst, $countAfterSecond,
            'throttle must suppress a second sendChallenge inside 60s');
    }

    // ─── attempt cap ───────────────────────────────────────────────────────

    public function test_verify_locks_factor_after_max_attempts(): void
    {
        $factor = $this->makeVerifiedFactor('gabby@example.com');
        $plain = $this->forceKnownCode($factor->id, '888888');

        for ($i = 0; $i < OtpService::MAX_ATTEMPTS; $i++) {
            $this->assertFalse($this->svc->verify(self::SYNTHETIC_USER_ID, $factor->id, '000001'));
        }

        // The correct code must now also be rejected because the factor is
        // locked out.
        $this->assertFalse($this->svc->verify(self::SYNTHETIC_USER_ID, $factor->id, $plain),
            'factor must lock out after MAX_ATTEMPTS failed verifies');
    }

    public function test_delete_factor_clears_lockout_state(): void
    {
        $factor = $this->makeVerifiedFactor('hugh@example.com');

        for ($i = 0; $i < OtpService::MAX_ATTEMPTS; $i++) {
            $this->svc->verify(self::SYNTHETIC_USER_ID, $factor->id, '000001');
        }

        $this->assertTrue($this->svc->deleteFactor(self::SYNTHETIC_USER_ID, $factor->id));
        $this->assertFalse($this->svc->userHasOtp(self::SYNTHETIC_USER_ID));
    }

    // ─── helpers ────────────────────────────────────────────────────────────

    /**
     * Insert a row + matching consumed-stub so the test path can pretend
     * the factor was set up earlier (skipping the enrol() send so we can
     * mint a code with a known plaintext).
     */
    private function makeVerifiedFactor(string $email): object
    {
        $id = DB::table('ahg_otp_factor')->insertGetId([
            'user_id' => self::SYNTHETIC_USER_ID,
            'factor_type' => OtpService::TYPE_EMAIL,
            'destination' => strtolower($email),
            'label' => 'Test',
            'verified_at' => now(),
            'last_used_at' => null,
            'created_at' => now(),
        ]);

        return (object) [
            'id' => $id,
            'user_id' => self::SYNTHETIC_USER_ID,
            'factor_type' => OtpService::TYPE_EMAIL,
            'destination' => strtolower($email),
            'label' => 'Test',
            'verified_at' => now(),
        ];
    }

    /**
     * Force a challenge row to a known plaintext so we can drive verify()
     * deterministically. Wipes any existing challenges for the factor
     * first so the matchCode() lookup grabs ours.
     */
    private function forceKnownCode(int $factorId, string $plain): string
    {
        DB::table('ahg_otp_challenge')->where('factor_id', $factorId)->delete();
        DB::table('ahg_otp_challenge')->insert([
            'user_id' => self::SYNTHETIC_USER_ID,
            'factor_id' => $factorId,
            'code_hash' => hash('sha256', $plain),
            'expires_at' => now()->addMinutes(OtpService::CHALLENGE_TTL_MINUTES),
            'attempts' => 0,
            'consumed_at' => null,
            'created_at' => now(),
        ]);

        return $plain;
    }
}
