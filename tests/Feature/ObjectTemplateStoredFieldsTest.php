<?php

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgCore\Services\CcoTemplateService as T;
use AhgCore\Support\EventRow;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * The Object Template fields that used to have nowhere to go are now kept:
 * title type, credit line, marks and (gallery) exhibition history in
 * museum_metadata, and the creator authority as a Creation event with the
 * actor, as the archival description editor stores creators. The museum form
 * has its own Dropdown Manager lists for its three template dropdowns.
 */
class ObjectTemplateStoredFieldsTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'otsf-'.$id, 'email' => uniqid('otsf-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function actor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'actor-'.$id]);

        return $id;
    }

    private function needColumns(): void
    {
        foreach (['title_type', 'credit_line', 'marks', 'exhibition_history'] as $c) {
            if (! \Illuminate\Support\Facades\Schema::hasColumn('museum_metadata', $c)) {
                $this->markTestSkipped("museum_metadata.{$c} missing: load database/core/09_museum_template_fields.sql");
            }
        }
    }

    private function creationActors(int $objectId): array
    {
        return DB::table('event')->where('object_id', $objectId)->where('type_id', TermId::EVENT_TYPE_CREATION)
            ->whereNotNull('actor_id')->pluck('actor_id')->map(fn ($v) => (int) $v)->all();
    }

    public function test_museum_has_its_own_dropdown_lists_with_the_gallery_values(): void
    {
        $this->actingAs($this->admin())->get('/museum/add')->assertOk()
            ->assertSee('Formerly classified as')
            ->assertSee('Pendant to');

        foreach (['work_type_qualifier', 'impression_quality', 'relationship_type'] as $list) {
            $museum = DB::table('ahg_dropdown')->where('taxonomy', 'museum_'.$list)->orderBy('sort_order')->get(['code', 'label', 'sort_order'])->map(fn ($r) => (array) $r)->all();
            $gallery = DB::table('ahg_dropdown')->where('taxonomy', 'gallery_'.$list)->orderBy('sort_order')->get(['code', 'label', 'sort_order'])->map(fn ($r) => (array) $r)->all();
            $this->assertNotEmpty($museum, "museum_{$list} not seeded");
            $this->assertSame($gallery, $museum, "museum_{$list} should start with the gallery values");
        }
    }

    public function test_templates_now_check_the_formerly_unstored_fields(): void
    {
        $this->assertSame([], T::UNSTORED);
        $check = T::validateRecord('painting', ['title' => 'x']);
        $this->assertArrayHasKey('creator', $check['errors']);
        $this->assertArrayHasKey('title_type', $check['errors']);
        $this->assertArrayHasKey('credit_line', $check['warnings']);
        $this->assertArrayHasKey('marks', T::validateRecord('furniture', [])['warnings']);
    }

    public function test_museum_saves_reloads_and_shows_the_new_fields_and_creator(): void
    {
        $this->needColumns();
        $admin = $this->admin();
        $sekoto = $this->actor('Sekoto, Gerard');
        $stern = $this->actor('Stern, Irma');
        $title = 'OTSF museum '.uniqid();

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/museum/store', [
                'title' => $title, 'title_type' => 'creator', 'credit_line' => 'Gift of the artist, 1960',
                'marks' => 'Dealer stamp on the stretcher', 'creator' => $sekoto,
            ])
            ->assertRedirect()->assertSessionHasNoErrors();

        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $mm = DB::table('museum_metadata')->where('object_id', $id)->first();
        $this->assertSame('creator', $mm->title_type);
        $this->assertSame('Gift of the artist, 1960', $mm->credit_line);
        $this->assertSame('Dealer stamp on the stretcher', $mm->marks);
        $this->assertSame([$sekoto], $this->creationActors($id));

        $slug = DB::table('slug')->where('object_id', $id)->value('slug');
        $this->actingAs($admin)->get('/museum/'.$slug.'/edit')->assertOk()
            ->assertSee('Sekoto, Gerard')
            ->assertSee('value="'.$sekoto.'"', false)
            ->assertSee('Dealer stamp on the stretcher');

        $this->actingAs($admin)->get('/museum/'.$slug)->assertOk()
            ->assertSee('Creator (given by artist)')
            ->assertSee('Gift of the artist, 1960')
            ->assertSee('Dealer stamp on the stretcher')
            ->assertSee('/actor/actor-'.$sekoto, false);

        // Another creator replaces the link on the same event.
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/museum/'.$slug, ['title' => $title, 'creator' => $stern])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([$stern], $this->creationActors($id));

        // Clearing it removes the bare creator event.
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/museum/'.$slug, ['title' => $title, 'creator' => ''])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([], $this->creationActors($id));
        $this->assertSame(0, DB::table('event')->where('object_id', $id)->count());
    }

    public function test_clearing_the_creator_keeps_a_dated_creation_event(): void
    {
        $actor = $this->actor('Pierneef, J.H.');
        $objectId = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        EventRow::replaceFor($objectId, [['type' => 'Creation', 'start_date' => '1930-01-01', 'date_display' => 'ca. 1930']]);

        EventRow::setCreator($objectId, $actor);
        $this->assertSame(1, DB::table('event')->where('object_id', $objectId)->count(), 'the dated event takes the actor');
        $this->assertSame(['id' => $actor, 'name' => 'Pierneef, J.H.'], EventRow::creator($objectId));

        EventRow::setCreator($objectId, null);
        $event = DB::table('event')->where('object_id', $objectId)->first();
        $this->assertNotNull($event, 'the dates stay');
        $this->assertNull($event->actor_id);
    }

    public function test_gallery_saves_and_shows_exhibition_history_and_creator(): void
    {
        $this->needColumns();
        $admin = $this->admin();
        $artist = $this->actor('Mancoba, Ernest');
        $title = 'OTSF gallery '.uniqid();

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/gallery/store', [
                'title' => $title, 'credit_line' => 'Purchased 1999', 'marks' => 'Gallery label verso',
                'exhibition_history' => 'Retrospective, Johannesburg Art Gallery, 1994', 'creator' => $artist,
            ])
            ->assertRedirect()->assertSessionHasNoErrors();

        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $mm = DB::table('museum_metadata')->where('object_id', $id)->first();
        $this->assertSame('Retrospective, Johannesburg Art Gallery, 1994', $mm->exhibition_history);
        $this->assertSame('Purchased 1999', $mm->credit_line);
        $this->assertSame([$artist], $this->creationActors($id));

        $slug = DB::table('slug')->where('object_id', $id)->value('slug');
        $this->actingAs($admin)->get('/gallery/'.$slug.'/edit')->assertOk()
            ->assertSee('Mancoba, Ernest')
            ->assertSee('Retrospective, Johannesburg Art Gallery, 1994');
        $this->actingAs($admin)->get('/gallery/'.$slug)->assertOk()
            ->assertSee('Retrospective, Johannesburg Art Gallery, 1994')
            ->assertSee('Purchased 1999')
            ->assertSee('Gallery label verso')
            ->assertSee('Mancoba, Ernest');
    }
}
