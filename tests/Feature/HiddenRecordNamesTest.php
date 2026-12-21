<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\ClipboardService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/** Side pages must not name a draft record to someone who cannot open it. */
class HiddenRecordNamesTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private function record(string $class, bool $published, string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now(), 'serial_number' => 0]);
        if ($class === 'QubitInformationObject') {
            DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);
            DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $name]);
        } else {
            DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
            DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        }
        if ($class === 'QubitRepository') {
            DB::table('repository')->insert(['id' => $id, 'source_culture' => 'en']);
        } else {
            \AhgCore\Support\StatusRow::put($id, 158, $published ? 160 : 159);
        }
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'qa-hidden-'.$id]);

        return $id;
    }

    private function reader(): void
    {
        $user = $this->signInAsAdmin();
        DB::table('acl_user_group')->where('user_id', $user->id)->update(['group_id' => 99]);
        AclService::forgetUserCaches((int) $user->id);
        AclService::forgetUser();
        $this->actingAs(User::findOrFail($user->id));
    }

    public function test_the_clipboard_names_only_what_the_user_may_open(): void
    {
        $ids = [
            'informationObject' => [$this->record('QubitInformationObject', false, 'QA draft item'), $this->record('QubitInformationObject', true, 'QA open item')],
            'actor' => [$this->record('QubitActor', false, 'QA draft person'), $this->record('QubitActor', true, 'QA open person')],
            'repository' => [$this->record('QubitRepository', true, 'QA archive')],
        ];
        $clipboard = array_map(fn ($list) => array_map(fn ($id) => 'qa-hidden-'.$id, $list), $ids);
        // A draft person passed off as a repository must not get through either.
        $clipboard['repository'][] = 'qa-hidden-'.$ids['actor'][0];
        $service = new ClipboardService;

        $names = fn () => array_column($service->getItemDetails($clipboard), 'name');
        $this->assertEqualsCanonicalizing(['QA open item', 'QA open person', 'QA archive'], $names(), 'guest');
        $this->assertStringNotContainsString('QA draft', $service->exportCsv($clipboard));

        $this->reader();
        $this->assertEqualsCanonicalizing(['QA open item', 'QA open person', 'QA archive'], $names(), 'signed-in reader');

        AclService::forgetUser();
        $this->signInAsAdmin();
        $this->assertCount(5, $names(), 'staff still see drafts');
    }

    public function test_authority_side_pages_follow_the_record_page(): void
    {
        $draft = $this->record('QubitActor', false, 'QA draft person');
        $open = $this->record('QubitActor', true, 'QA open person');
        $this->reader();
        foreach (['actor.contact', 'actor.identifiers', 'actor.occupations', 'actor.functions'] as $route) {
            $response = $this->get(route($route, $draft));
            $this->assertSame(404, $response->getStatusCode(), $route);
            $response->assertDontSee('QA draft person');
        }
        $this->get(route('actor.contact', $open))->assertOk()->assertSee('QA open person');

        AclService::forgetUser();
        $this->signInAsAdmin();
        $this->get(route('actor.contact', $draft))->assertOk()->assertSee('QA draft person');
    }
}
