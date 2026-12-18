<?php

/**
 * Initiate Disposal is reachable by clicking: from a record's disposal class
 * page and from each row of the records-due list (not for records on legal
 * hold). The initiate page opens for the record.
 */

namespace AhgRecordsManage\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DisposalInitiateLinkTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private int $io;

    protected function setUp(): void
    {
        parent::setUp();
        if (! Schema::hasTable('rm_disposal_class') || ! Schema::hasTable('rm_record_disposal_class')) {
            $this->markTestSkipped('Records management tables not installed');
        }
        $admin = $this->signInAsAdmin();

        $schedule = (int) DB::table('rm_retention_schedule')->insertGetId(['schedule_ref' => 'DIL-'.uniqid(), 'title' => 'Schedule', 'created_by' => $admin->id]);
        $class = (int) DB::table('rm_disposal_class')->insertGetId(['retention_schedule_id' => $schedule, 'class_ref' => 'B7', 'title' => 'Board minutes', 'disposal_action' => 'destroy', 'created_by' => $admin->id]);

        $this->io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $this->io, 'parent_id' => null, 'identifier' => 'DIL-'.$this->io, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Zz board minutes 1998']);
        DB::table('rm_record_disposal_class')->insert(['information_object_id' => $this->io, 'disposal_class_id' => $class, 'assigned_by' => $admin->id, 'calculated_disposal_date' => '2020-01-01']);
    }

    public function test_record_class_page_and_due_list_link_to_initiate_disposal(): void
    {
        $initiate = route('records.disposal.initiate', $this->io);

        $this->get(route('records.record-class', $this->io))->assertOk()->assertSee($initiate, false);
        $this->get(route('records.manifests.due', ['action' => 'destroy']))->assertOk()
            ->assertSee('Zz board minutes 1998')->assertSee($initiate, false);

        $this->get($initiate)->assertOk()->assertSee('Zz board minutes 1998')->assertSee('Initiate Disposal');
    }
}
