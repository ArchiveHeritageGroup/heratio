<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use App\Jobs\FindingAidJob;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\FillsRenderedForms;
use Tests\TestCase;

/**
 * The gallery record page's own tools: translation dialogs, attachments,
 * calculate dates, finding aid, and the form fields the round-trip test skips.
 */
class GalleryRecordTickTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;

    protected string $sector = 'gallery';

    protected function user(int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'grt-'.$id, 'email' => uniqid('grt-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    protected function as(User $u): static
    {
        return $this->actingAs($u)->withoutMiddleware(VerifyCsrfToken::class);
    }

    /** @return array{0:int,1:string} id and slug of an artwork made through the form */
    protected function artwork(User $u, array $extra = []): array
    {
        $title = 'GRT '.uniqid();
        $this->as($u)->post('/'.$this->sector.'/store', $extra + ['title' => $title, 'saveAnyway' => '1', 'materials_display' => 'Oil on canvas'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $id = (int) DB::table('information_object_i18n')->where('title', $title)->value('id');
        $this->assertGreaterThan(0, $id);

        return [$id, (string) DB::table('slug')->where('object_id', $id)->value('slug')];
    }

    protected function visible(string $html): string
    {
        return (string) preg_replace('#<(script|template)\b.*?</\1>#is', '', $html);
    }

    public function test_field_values_and_object_data_save_review_and_show_in_the_target_language(): void
    {
        \AhgCore\Support\InterfaceLanguages::enable('af'); // off on a new site
        $admin = $this->user(100);
        [$id, $slug] = $this->artwork($admin);
        $save = fn (array $d) => $this->as($admin)->postJson(route('ahgtranslation.save'), $d + ['object_id' => $id, 'culture' => 'af', 'confirmed' => 1]);

        $save(['field' => 'title', 'value' => 'GRT Afrikaanse titel'])->assertOk()->assertJson(['ok' => true, 'state' => 'approved']);
        $save(['field' => 'materials', 'value' => 'GRT olie op doek', 'class_name' => 'QubitMuseumMetadata'])->assertOk()->assertJson(['ok' => true, 'state' => 'approved']);
        $mm = (int) DB::table('museum_metadata')->where('object_id', $id)->value('id');
        $this->assertSame('GRT olie op doek', DB::table('museum_metadata_i18n')->where(['id' => $mm, 'culture' => 'af'])->value('materials'));
        $page = $this->visible($this->as($admin)->get('/'.$this->sector.'/'.$slug.'?sf_culture=af')->assertOk()->getContent());
        $this->assertStringContainsString('GRT Afrikaanse titel', $page);
        $this->assertStringContainsString('GRT olie op doek', $page);

        // Second review: nothing changes until the draft is approved.
        foreach ([['title', null, 'information_object_i18n', $id], ['materials', 'QubitMuseumMetadata', 'museum_metadata_i18n', $mm]] as [$field, $class, $table, $rowId]) {
            $save(array_filter(['field' => $field, 'value' => 'GRT tweede '.$field, 'class_name' => $class]) + ['review' => 1])
                ->assertOk()->assertJson(['ok' => true, 'state' => 'pending']);
            $read = fn () => DB::table($table)->where(['id' => $rowId, 'culture' => 'af'])->value($field);
            $this->assertNotSame('GRT tweede '.$field, $read());
            $draft = DB::table('ahg_translation_draft')->where(['object_id' => $id, 'field_name' => $field, 'translated_text' => 'GRT tweede '.$field])->orderByDesc('id')->first();
            $this->assertNotNull($draft);
            $this->as($admin)->post(route('ahgtranslation.draft-approve', $draft->id))->assertRedirect()->assertSessionHas('success');
            $this->assertSame('GRT tweede '.$field, $read());
        }
        $page = $this->visible($this->as($admin)->get('/'.$this->sector.'/'.$slug.'?sf_culture=af')->getContent());
        $this->assertStringContainsString('GRT tweede title', $page);
        $this->assertStringContainsString('GRT tweede materials', $page);
    }

    public function test_label_saves_and_every_dialog_control_has_a_name(): void
    {
        $admin = $this->user(100);
        [, $slug] = $this->artwork($admin);
        $this->as($admin)->postJson(route('ahgtranslation.strings.save'), ['locale' => 'af', 'key' => 'Scope and content', 'value' => 'GRT omvang'])
            ->assertOk()->assertJson(['ok' => true]);
        $this->assertSame('GRT omvang', app(\AhgTranslation\Services\UiStringService::class)->localeMap('af')['Scope and content'] ?? null);

        $html = $this->as($admin)->get('/'.$this->sector.'/'.$slug)->assertOk()->getContent();
        $doc = new \DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        libxml_clear_errors();
        $xp = new \DOMXPath($doc);
        $controls = $xp->query('//tr[contains(@class,"sbs-") or contains(@class,"cco-row")]//*[self::input or self::textarea or self::button]');
        $this->assertGreaterThan(100, $controls->length);
        $bare = [];
        foreach ($controls as $c) {
            if (trim($c->getAttribute('aria-label')) === '') {
                $bare[] = $c->getAttribute('class');
            }
        }
        $this->assertSame([], $bare);
    }

    public function test_ai_suggestion_is_asked_for_in_the_chosen_source_language(): void
    {
        $seen = new class extends \AhgTranslation\Controllers\TranslationController
        {
            public array $calls = [];

            protected function translateText(string $text, string $sourceCulture, string $targetCulture, ?int $maxLength = null): array
            {
                $this->calls[] = [$text, $sourceCulture, $targetCulture];

                return ['ok' => true, 'translation' => 'x'];
            }
        };
        $admin = $this->user(100);
        $this->app->instance(\AhgTranslation\Controllers\TranslationController::class, $seen);
        $this->as($admin)->getJson(route('ahgtranslation.strings.mt-suggest', ['locale' => 'af', 'source' => 'fr', 'text' => 'Bonjour']))->assertOk();
        $this->as($admin)->getJson(route('ahgtranslation.strings.mt-suggest', ['locale' => 'af', 'text' => 'Title']))->assertOk();
        $this->assertSame([['Bonjour', 'fr', 'af'], ['Title', 'en', 'af']], $seen->calls);
    }

    public function test_attachments_keep_role_and_caption_and_can_be_reordered_and_removed(): void
    {
        $dir = sys_get_temp_dir().'/grt-'.uniqid();
        config(['heratio.uploads_path' => $dir, 'heratio.storage_path' => $dir]);
        $admin = $this->user(100);
        [$id, $slug] = $this->artwork($admin);
        $form = $this->formFromHtml($this->as($admin)->get('/'.$this->sector.'/'.$slug)->getContent(), '/attachments', 'GRT');
        $this->assertArrayHasKey('role', $form['fields']);
        $this->assertArrayHasKey('caption', $form['fields']);
        $this->as($admin)->post($form['action'], ['role' => 'recto', 'caption' => 'GRT front',
            'attachments' => [UploadedFile::fake()->image('one.png', 20, 20), UploadedFile::fake()->image('two.png', 20, 20)]])->assertRedirect()->assertSessionHasNoErrors();
        $links = DB::table('information_object_digital_object')->where('information_object_id', $id)->orderBy('sort_order')->get();
        $this->assertCount(2, $links);
        $this->assertSame(['recto', 'GRT front'], [$links[0]->role, $links[0]->caption]);

        $page = $this->as($admin)->get('/'.$this->sector.'/'.$slug)->assertSee('GRT front')->assertSee('recto')->getContent();
        $want = $links[1]->id.','.$links[0]->id;
        $this->assertStringContainsString('name="order" value="'.$want.'"', $page);
        $this->as($admin)->post(route('io.attachments.reorder', $slug), ['order' => $want])->assertRedirect();
        $this->assertSame([$links[1]->id, $links[0]->id], DB::table('information_object_digital_object')->where('information_object_id', $id)->orderBy('sort_order')->pluck('id')->all());

        $this->as($admin)->delete(route('io.attachments.delete', $links[0]->id))->assertRedirect();
        $this->assertSame([$links[1]->id], DB::table('information_object_digital_object')->where('information_object_id', $id)->pluck('id')->all());
        \Illuminate\Support\Facades\File::deleteDirectory($dir);
    }

    public function test_finding_aid_is_a_post_for_people_who_may_edit(): void
    {
        Bus::fake();
        $admin = $this->user(100);
        [, $slug] = $this->artwork($admin);
        $form = $this->formFromHtml($this->as($admin)->get('/'.$this->sector.'/'.$slug)->getContent(), '/findingaid/generate', 'GRT', true);
        $this->assertSame('POST', $form['method']);
        $this->as($admin)->get($form['action'])->assertNotFound();
        Bus::assertNotDispatched(FindingAidJob::class);
        $this->as($this->user(99))->post($form['action'])->assertForbidden();
        Bus::assertNotDispatched(FindingAidJob::class);
        $this->as($admin)->post($form['action'])->assertRedirect()->assertSessionHas('success');
        Bus::assertDispatched(FindingAidJob::class);
    }

    public function test_form_fields_creator_parent_and_standard_for_children(): void
    {
        $admin = $this->user(100);
        [$parent, $slug] = $this->artwork($admin);
        $this->as($admin)->get('/gallery/'.$slug)->assertSee(route('gallery.create', ['parent' => $slug]), false);
        $add = $this->formFromHtml($this->as($admin)->get('/gallery/add?parent='.$slug)->assertOk()->getContent(), '/gallery/store', 'GRT', true);
        $sent = $add['fields']['parent'] ?? null;
        $this->assertNotEmpty($sent, 'the add form carries the parent');
        $artist = 'GRT Artist '.uniqid();
        $actor = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $actor, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $actor, 'culture' => 'en', 'authorized_form_of_name' => $artist]);
        DB::table('slug')->insert(['object_id' => $actor, 'slug' => 'grt-actor-'.$actor]);
        [$child, $childSlug] = $this->artwork($admin, ['parent' => $sent, 'creator' => $actor, 'displayStandardUpdateDescendants' => '1']);
        $this->assertSame($parent, (int) DB::table('information_object')->where('id', $child)->value('parent_id'));
        $read = fn () => (int) DB::table('event')->where(['object_id' => $child, 'type_id' => 111])->value('actor_id');
        $this->assertSame($actor, $read());
        $childForm = $this->formFromHtml($this->as($admin)->get('/gallery/'.$childSlug.'/edit')->getContent(), '/gallery/'.$childSlug, 'GRT', true)['fields'];
        $this->assertSame((string) $actor, $childForm['creator'] ?? null);
        $this->as($admin)->put('/gallery/'.$childSlug, ['title' => 'GRT child renamed', 'saveAnyway' => '1'] + $childForm)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($actor, $read(), 'another field changed, the creator stays');
        $this->as($admin)->get('/gallery/'.$childSlug)->assertSee($artist);

        // Dates worked out from the records below.
        $event = (int) DB::table('object')->insertGetId(['class_name' => 'QubitEvent', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('event')->insert(['id' => $event, 'object_id' => $child, 'type_id' => 111, 'start_date' => '1901-02-03', 'end_date' => '1905-06-07', 'source_culture' => 'en']);
        $this->as($admin)->post(route('informationobject.calculateDates', $slug))->assertRedirect();
        $e = DB::table('event')->where(['object_id' => $parent, 'type_id' => 111])->first();
        $this->assertSame(['1901-02-03', '1905-06-07'], [$e->start_date ?? null, $e->end_date ?? null]);

        // "New default for existing children".
        $std = (int) DB::table('term')->where('taxonomy_id', 70)->orderByDesc('id')->value('id');
        $this->assertGreaterThan(0, $std);
        $edit = $this->formFromHtml($this->as($admin)->get('/gallery/'.$slug.'/edit')->assertOk()->getContent(), '/gallery/'.$slug, 'GRT', true)['fields'];
        $this->assertSame((string) $parent, (string) ($edit['id'] ?? ''));
        DB::table('information_object')->where('id', $child)->update(['display_standard_id' => null]);
        $put = fn (array $d) => $this->as($admin)->put('/gallery/'.$slug, $d + ['displayStandard' => $std, 'saveAnyway' => '1'] + $edit)->assertRedirect()->assertSessionHasNoErrors();
        $read = fn () => DB::table('information_object')->where('id', $child)->value('display_standard_id');
        unset($edit['displayStandardUpdateDescendants']);
        $put([]);
        $this->assertNull($read());
        $put(['displayStandardUpdateDescendants' => '1']);
        $this->assertSame($std, (int) $read());
    }

    public function test_venue_boxes_left_unticked_are_saved_as_no(): void
    {
        $admin = $this->user(100);
        $form = $this->formFromHtml($this->as($admin)->get(route('gallery.venues.create'))->getContent(), '/venues', 'GRT', true);
        $this->as($admin)->post($form['action'], ['name' => 'GRT venue', 'climate_controlled' => '0', 'is_active' => '0'] + $form['fields'])->assertRedirect()->assertSessionHasNoErrors();
        $v = DB::table('gallery_venue')->where('name', 'GRT venue')->first();
        $this->assertSame([0, 0], [(int) $v->climate_controlled, (int) $v->is_active]);
    }

    public function test_view_switch_keeps_the_gallery_record_in_the_chosen_view(): void
    {
        $admin = $this->user(100);
        [$id, $slug] = $this->artwork($admin);
        foreach (['ric', 'heratio'] as $mode) {
            $found = null;
            $doc = new \DOMDocument();
            libxml_use_internal_errors(true);
            $doc->loadHTML('<?xml encoding="utf-8"?>'.$this->as($admin)->get('/'.$this->sector.'/'.$slug)->assertOk()->getContent());
            $xp = new \DOMXPath($doc);
            foreach ($xp->query('//form[contains(@action,"/ric-api/view-mode")]') as $f) {
                $d = [];
                foreach ($xp->query('.//input[@name!="_token"]', $f) as $i) {
                    $d[$i->getAttribute('name')] = $i->getAttribute('value');
                }
                if (($d['mode'] ?? '') === $mode) {
                    $found = $d;
                }
            }
            $this->assertSame(['mode' => $mode, 'entity_type' => $this->sector, 'object_id' => (string) $id], $found);
            $this->as($admin)->from('/'.$this->sector.'/'.$slug)->post(route('ric.set-view-mode'), $found)->assertRedirect();
            $this->assertSame($mode, \AhgRic\Services\RicViewModeService::mode($this->sector, $id));
            $this->as($admin)->get('/'.$this->sector.'/'.$slug)->assertOk();
        }
    }
}
