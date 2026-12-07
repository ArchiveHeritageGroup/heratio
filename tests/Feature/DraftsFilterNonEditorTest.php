<?php
namespace Tests\Feature;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class DraftsFilterNonEditorTest extends TestCase
{
    use DatabaseTransactions;
    public function test_a_non_editor_user_gets_published_records_without_an_sql_error(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'drafts-'.$id, 'email' => uniqid('d', true).'@example.test', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 99]);
        $this->actingAs(\AhgCore\Models\User::findOrFail($id));
        AclService::forgetUser();
        $q = DB::table('information_object as i')->select('i.id')->limit(5);
        AclService::addFilterDraftsCriteria($q);
        $this->assertIsArray($q->get()->all());
    }
}
