<?php

/**
 * An audit entry links to the full change history of the thing it is about
 * (Change history, as on the record context menu in PSIS).
 */

namespace AhgAuditTrail\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class AuditEntityHistoryLinkTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    public function test_entry_links_to_its_entity_history(): void
    {
        if (! Schema::hasTable('ahg_audit_log')) {
            $this->markTestSkipped('ahg_audit_log not installed');
        }
        $this->signInAsAdmin();

        $row = fn (string $title) => ['uuid' => (string) Str::uuid(), 'action' => 'update', 'entity_type' => 'information_object', 'entity_id' => 987654321, 'entity_title' => $title, 'username' => 'auditor', 'created_at' => now()];
        $first = (int) DB::table('ahg_audit_log')->insertGetId($row('Ledger of the salt works'));
        DB::table('ahg_audit_log')->insert($row('Ledger of the salt works, renamed'));
        DB::table('ahg_audit_log')->insert(['entity_type' => 'actor'] + $row('Someone else entirely'));

        $history = route('audit.entity-history-by-type', ['entity_type' => 'information_object', 'entity_id' => 987654321]);
        $this->get(route('audit.show', $first))->assertOk()->assertSee($history, false);
        $this->get($history)->assertOk()
            ->assertSee('Ledger of the salt works, renamed')
            ->assertDontSee('Someone else entirely');
    }
}
