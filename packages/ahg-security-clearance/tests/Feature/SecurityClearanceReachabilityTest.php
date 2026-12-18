<?php

/**
 * The compliance page is reachable from the security dashboard, and the
 * declassification form downgrades to the level chosen. The handler read a
 * field the form never sent, so every declassification went to Public.
 */

namespace AhgSecurityClearance\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SecurityClearanceReachabilityTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    public function test_dashboard_links_to_compliance(): void
    {
        $this->signInAsAdmin();

        $this->get(route('security-clearance.dashboard'))->assertOk()
            ->assertSee(route('security-clearance.compliance'), false);
        $this->get(route('security-clearance.compliance'))->assertOk();
    }

    public function test_declassification_downgrades_to_the_chosen_level(): void
    {
        $this->signInAsAdmin();
        $now = now();
        $base = (int) DB::table('security_classification')->max('level');
        $row = fn (string $code, int $level) => ['code' => $code, 'level' => $level, 'name' => 'Test '.$code, 'requires_justification' => 0, 'requires_approval' => 0, 'requires_2fa' => 0, 'watermark_required' => 0, 'download_allowed' => 1, 'print_allowed' => 1, 'copy_allowed' => 1, 'active' => 1, 'created_at' => $now, 'updated_at' => $now];
        $lower = (int) DB::table('security_classification')->insertGetId($row('TL'.random_int(1000, 9999), $base + 1));
        $higher = (int) DB::table('security_classification')->insertGetId($row('TH'.random_int(1000, 9999), $base + 2));

        $io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $now, 'updated_at' => $now]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $io, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => 'SC-T-1', 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $io, 'culture' => 'en', 'title' => 'Border survey field notes']);
        DB::table('object_security_classification')->insert(['object_id' => $io, 'classification_id' => $higher, 'classified_by' => auth()->id(), 'assigned_by' => auth()->id(), 'classified_at' => $now, 'assigned_at' => $now, 'active' => 1]);

        $this->get(route('security-clearance.declassification', ['id' => $io]))->assertOk()
            ->assertSee('Border survey field notes')->assertSee('name="target_classification_id"', false)
            ->assertDontSee('name="schedule_type"', false);

        $this->post(route('security-clearance.declassify-store'), ['object_id' => $io, 'target_classification_id' => $lower, 'reason' => 'Thirty-year review'])
            ->assertRedirect(route('security-clearance.dashboard'));

        $this->assertSame($lower, (int) DB::table('object_security_classification')->where('object_id', $io)->where('active', 1)->value('classification_id'));
    }
}
