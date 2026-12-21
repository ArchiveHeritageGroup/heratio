<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/** "Modification history" opens the history of that one record, whichever editor saved it. */
class RecordModificationsPageTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    public function test_it_lists_every_editor_of_this_record_and_nothing_else(): void
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'QA history item']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-history-'.$id]);
        \AhgCore\Support\StatusRow::put($id, 158, 160);
        foreach ([['information_object', $id, 'QA archivist'], ['museum_object', $id, 'QA curator'], ['information_object', $id + 1, 'QA stranger'], ['actor', $id, 'QA namesake']] as [$type, $entity, $name]) {
            DB::table('ahg_audit_log')->insert(['uuid' => (string) \Illuminate\Support\Str::uuid(), 'username' => $name, 'action' => 'update', 'entity_type' => $type, 'entity_id' => $entity, 'created_at' => now()]);
        }
        $url = route('informationobject.modifications', 'qa-history-'.$id);

        $user = $this->signInAsAdmin();
        $this->get($url)->assertOk()->assertSee('QA archivist')->assertSee('QA curator')
            ->assertDontSee('QA stranger')->assertDontSee('QA namesake');

        // A signed-in reader may open the record, but not the names of staff.
        DB::table('acl_user_group')->where('user_id', $user->id)->update(['group_id' => 99]);
        AclService::forgetUserCaches((int) $user->id);
        AclService::forgetUser();
        $this->actingAs(User::findOrFail($user->id));
        $this->get('/qa-history-'.$id)->assertOk()->assertDontSee($url, false);
        $this->get($url)->assertForbidden();
    }
}
