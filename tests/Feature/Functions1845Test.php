<?php

namespace Tests\Feature;

use AhgFunctionManage\Services\FunctionHubService;
use AhgFunctionManage\Services\FunctionService;
use AhgRecordsManage\Services\FilePlanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * heratio#1845: a file plan class, an ISDF function and a RiC Activity type
 * are one entity. Records filed under a class sit under its function; the
 * function page shows file plan, retention, records and agents; agents come
 * from both stores; the mapping step dry-runs and logs.
 */
class Functions1845Test extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function record(string $identifier): array
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'identifier' => $identifier, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA record '.$identifier]);
        $slug = 'qa-fn-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $slug]);

        return [$id, $slug];
    }

    private function node(string $code, string $title, ?int $disposalClass = null): int
    {
        return (int) DB::table('rm_fileplan_node')->insertGetId([
            'node_type' => 'series', 'code' => $code, 'title' => $title, 'description' => 'QA class',
            'disposal_class_id' => $disposalClass, 'status' => 'active', 'lft' => 0, 'rgt' => 0, 'depth' => 0,
            'created_by' => 1, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_one_function_ties_file_plan_retention_records_agents_and_ric(): void
    {
        $this->signInAsAdmin();
        $schedule = (int) DB::table('rm_retention_schedule')->insertGetId(['schedule_ref' => 'QA-RS-1845', 'title' => 'QA schedule', 'disposal_authority_number' => 'DA 1845', 'status' => 'active', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $class = (int) DB::table('rm_disposal_class')->insertGetId(['retention_schedule_id' => $schedule, 'class_ref' => 'QA-DC-1845', 'title' => 'QA staff files', 'retention_period_years' => 7, 'disposal_action' => 'destroy', 'created_by' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $node = $this->node('QA.1845', 'QA Human resources', $class);
        $fid = (new FunctionService('en'))->create(['authorized_form_of_name' => 'QA Managing staff 1845']);
        $fslug = DB::table('slug')->where('object_id', $fid)->value('slug');

        // The mapping step: a dry run changes nothing; applying links and logs.
        $this->post(route('records.fileplan.functions.apply'), ['map' => [$node => 'f:'.$fid], 'dry_run' => 1])->assertOk()->assertSee('Preview');
        $this->assertNull(DB::table('rm_fileplan_node')->where('id', $node)->value('function_object_id'));
        $this->post(route('records.fileplan.functions.apply'), ['map' => [$node => 'f:'.$fid]])->assertRedirect(route('records.fileplan.functions'));
        $this->assertSame($fid, (int) DB::table('rm_fileplan_node')->where('id', $node)->value('function_object_id'));
        $this->assertTrue(DB::table('rm_function_mapping_log')->where('fileplan_node_id', $node)->where('action', 'linked')->exists());

        // File a record under the class: it gets the class's disposal class.
        [$io, $ioSlug] = $this->record('QA-REC-1845');
        $this->post(route('records.fileplan.records.assign', $node), ['record' => 'QA-REC-1845'])->assertRedirect(route('records.fileplan.show', $node));
        $this->assertTrue(DB::table('rm_record_disposal_class')->where('information_object_id', $io)->where('disposal_class_id', $class)->exists());
        $this->get(route('records.fileplan.show', $node))->assertOk()->assertSee('QA Managing staff 1845')->assertSee('QA-REC-1845');

        // Agents from both stores: an ISAAR relation (function as object) and a dated link.
        $a1 = $this->actor('QA Agent Relation 1845');
        $a2 = $this->actor('QA Agent Link 1845');
        $relId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRelation', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('relation')->insert(['id' => $relId, 'subject_id' => $a1, 'object_id' => $fid, 'type_id' => null, 'source_culture' => 'en']);
        DB::table('ahg_actor_function_link')->insert(['actor_id' => $a2, 'function_id' => $fid, 'relation_type' => 'performs', 'date_from' => '1990', 'date_to' => '2005', 'sort_order' => 0, 'created_at' => now()]);

        $hub = new FunctionHubService('en');
        $this->assertEqualsCanonicalizing(['QA Agent Relation 1845', 'QA Agent Link 1845'], array_column($hub->agents($fid), 'name'));
        $this->assertSame([$fid], array_column($hub->functionsForAgent($a2), 'id'), 'an agent sees the function from the dated link');
        $this->assertSame([$fid], array_column($hub->functionsForAgent($a1), 'id'), 'and from the ISAAR relation');

        // Function page: file plan, retention, agents, records.
        $this->get(route('function.show', $fslug))->assertOk()
            ->assertSee('QA.1845')->assertSee('QA staff files')->assertSee('DA 1845')
            ->assertSee('QA Agent Link 1845')->assertSee('QA Agent Relation 1845')->assertSee('QA-REC-1845');

        // Description page names the function.
        $this->get(url('/'.$ioSlug))->assertOk()->assertSee('QA Managing staff 1845');

        // RiC: record -> activity typed by the function; function is an ActivityType with its rule.
        $ric = app(\AhgRic\Services\RicSerializationService::class);
        $rec = $ric->serializeRecord($io);
        $this->assertStringEndsWith('/function/'.$fid, $rec['rico:resultsOrResultedFrom']['rico:hasActivityType']['@id']);
        $fn = $ric->serializeFunction($fid);
        $this->assertContains('https://www.ica.org/standards/RiC/ontology#ActivityType', (array) $fn['@type']);
        $this->assertSame('DA 1845', collect($fn['rico:isOrWasRegulatedBy'])->firstWhere('rico:identifier', 'DA 1845')['rico:identifier']);
        $this->assertCount(2, $fn['rico:isOrWasPerformedBy']);
    }

    public function test_mapping_can_make_a_function_from_a_class_and_rules_file_records(): void
    {
        $this->signInAsAdmin();
        $node = $this->node('QA.1845B', 'QA Procurement 1845');
        $this->post(route('records.fileplan.functions.apply'), ['map' => [$node => 'create']])->assertRedirect();
        $fid = (int) DB::table('rm_fileplan_node')->where('id', $node)->value('function_object_id');
        $this->assertGreaterThan(0, $fid);
        $this->assertSame('QA Procurement 1845', DB::table('function_object_i18n')->where('id', $fid)->value('authorized_form_of_name'));
        $this->assertSame('QA.1845B', DB::table('function_object')->where('id', $fid)->value('description_identifier'));

        $this->post(route('records.fileplan.functions.apply'), ['map' => [$node => 'bogus']])->assertSessionHasErrors();

        [$io] = $this->record('QA-REC-1845B');
        (new FilePlanService())->assignRecord($io, $node, 1);
        $this->assertSame($fid, (int) (new FunctionHubService('en'))->functionForRecord($io)->function_object_id);
        $this->assertSame([$io], array_column((new FunctionHubService('en'))->records($fid), 'id'));
    }

    private function actor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-actor-'.$id]);

        return $id;
    }
}
