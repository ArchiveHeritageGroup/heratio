<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\CcoTemplateService as T;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Object Templates on the museum add/edit form.
 *
 * The sidebar listed five templates that did nothing. It now offers the
 * fourteen CCO templates of the earlier implementation, each giving every
 * field a level; required fields are checked on save ("Save anyway" still
 * saves), and the chosen template is kept on the record and reloaded.
 */
class MuseumObjectTemplateTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'mot-'.$id, 'email' => uniqid('mot-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    /** An authority record to pick as the creator. */
    private function actor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'actor-'.$id]);

        return $id;
    }

    private function repositoryId(): int
    {
        $id = (int) DB::table('repository')->value('id');
        if (! $id) {
            $this->markTestSkipped('no repository in the test database');
        }

        return $id;
    }

    /** Every field the painting template requires and Heratio stores. */
    private function completePainting(string $title): array
    {
        return [
            'template' => 'painting',
            'title' => $title,
            'work_type' => 'oil painting',
            'object_number' => 'MOT-'.uniqid(),
            'title_type' => 'repository',
            'creator_display' => 'Gerard Sekoto',
            'creator' => $this->actor('Sekoto, Gerard'),
            'creator_role' => 'painter',
            'creation_date_display' => 'ca. 1947',
            'dimensions_display' => '50 x 60 cm',
            'materials_display' => 'oil on canvas',
            'support' => 'canvas',
            'repository' => $this->repositoryId(),
        ];
    }

    private function idForTitle(string $title): ?int
    {
        $id = DB::table('information_object_i18n')->where('title', $title)->value('id');

        return $id === null ? null : (int) $id;
    }

    public function test_levels_match_the_earlier_templates(): void
    {
        $this->assertSame(
            ['painting', 'sculpture', 'photograph', 'print', 'drawing', 'textile', 'ceramic', 'furniture',
                'decorative_art', 'archival_object', 'book_manuscript', 'numismatic', 'natural_specimen', 'generic'],
            array_keys(T::templates())
        );

        // Painting: the base set.
        $this->assertSame(T::REQUIRED, T::fieldLevel('painting', 'support'));
        $this->assertSame(T::REQUIRED, T::fieldLevel('painting', 'repository'));
        $this->assertSame(T::RECOMMENDED, T::fieldLevel('painting', 'signature'));
        $this->assertSame(T::OPTIONAL, T::fieldLevel('painting', 'culture'));
        $this->assertSame(T::HIDDEN, T::fieldLevel('painting', 'edition_number'));
        // Sculpture: depth required, support hidden.
        $this->assertSame(T::REQUIRED, T::fieldLevel('sculpture', 'depth_value'));
        $this->assertSame(T::RECOMMENDED, T::fieldLevel('sculpture', 'weight_value'));
        $this->assertFalse(T::isFieldVisible('sculpture', 'support'));
        // Print: edition fields required, state recommended.
        $this->assertSame(T::REQUIRED, T::fieldLevel('print', 'edition_number'));
        $this->assertSame(T::REQUIRED, T::fieldLevel('print', 'edition_size'));
        $this->assertSame(T::RECOMMENDED, T::fieldLevel('print', 'impression_quality'));
        // Textile: culture required, creator only recommended.
        $this->assertSame(T::REQUIRED, T::fieldLevel('textile', 'culture'));
        $this->assertSame(T::RECOMMENDED, T::fieldLevel('textile', 'creator'));
        // Numismatic: weight and inscriptions required, depth hidden.
        $this->assertSame(T::REQUIRED, T::fieldLevel('numismatic', 'weight_value'));
        $this->assertSame(T::REQUIRED, T::fieldLevel('numismatic', 'inscriptions'));
        $this->assertFalse(T::isFieldVisible('numismatic', 'depth_value'));
        // Natural specimen: no creator fields; place and date required.
        foreach (['creator', 'creator_display', 'creator_role', 'attribution_qualifier', 'style', 'signature'] as $f) {
            $this->assertFalse(T::isFieldVisible('natural_specimen', $f), $f);
        }
        $this->assertSame(T::REQUIRED, T::fieldLevel('natural_specimen', 'creation_place'));
        // Archival object: subject display required, style hidden.
        $this->assertSame(T::REQUIRED, T::fieldLevel('archival_object', 'subject_display'));
        $this->assertFalse(T::isFieldVisible('archival_object', 'style'));
        // Unknown ids fall back to generic, which is the painting set.
        $this->assertSame(T::template('generic')['fields'], T::template('no-such-template')['fields']);
        $this->assertSame(T::paintingFields(), T::template('generic')['fields']);
        // The gallery set adds exhibition history.
        $this->assertSame(T::OPTIONAL, T::fieldLevel('print', 'exhibition_history', 'gallery'));
        $this->assertArrayNotHasKey('exhibition_history', T::template('print')['fields']);
    }

    public function test_completeness_counts_visible_fields(): void
    {
        $visible = count(array_filter(T::template('sculpture')['fields'], fn ($l) => $l !== T::HIDDEN));
        $this->assertSame((int) round(2 / $visible * 100), T::calculateCompleteness('sculpture', ['title' => 'x', 'work_type' => 'y', 'support' => 'hidden, not counted']));
    }

    public function test_add_page_lists_the_fourteen_templates(): void
    {
        $html = $this->actingAs($this->admin())->get('/museum/add')->assertOk()->getContent();

        foreach (array_keys(T::templates()) as $id) {
            $this->assertStringContainsString('data-template="'.$id.'"', $html);
        }
        $this->assertSame(14, substr_count($html, 'class="template-option'));
        $this->assertStringContainsString('Natural Specimen', $html);
        $this->assertMatchesRegularExpression('/<input type="hidden" name="template" value="generic">/', $html);
        // The fields some templates require are on the form.
        foreach (['edition_number', 'edition_size', 'weight_value', 'components_count', 'related_works'] as $f) {
            $this->assertStringContainsString('data-field="'.$f.'"', $html);
        }
    }

    public function test_store_refuses_a_painting_without_its_required_fields(): void
    {
        $title = 'MOT refused '.uniqid();

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->from('/museum/add')
            ->post('/museum/store', ['template' => 'painting', 'title' => $title])
            ->assertRedirect('/museum/add')
            ->assertSessionHasErrorsIn('template', ['work_type', 'support', 'dimensions_display', 'materials_display', 'repository'])
            ->assertSessionHas('template_warnings');

        $this->assertNull($this->idForTitle($title), 'a refused record must not be created');
    }

    public function test_save_anyway_saves_an_incomplete_record(): void
    {
        $title = 'MOT anyway '.uniqid();

        $this->actingAs($this->admin())->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/museum/store', ['template' => 'painting', 'title' => $title, 'saveAnyway' => '1'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $id = $this->idForTitle($title);
        $this->assertNotNull($id);
        $this->assertSame('painting', T::storedTemplate($id));
    }

    public function test_template_and_fields_are_saved_and_reloaded(): void
    {
        $admin = $this->admin();
        $title = 'MOT saved '.uniqid();
        $data = $this->completePainting($title);

        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->post('/museum/store', $data)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $id = $this->idForTitle($title);
        $this->assertNotNull($id);
        $this->assertSame('painting', T::storedTemplate($id));
        $this->assertSame($data['object_number'], DB::table('information_object')->where('id', $id)->value('identifier'));
        $this->assertSame($data['repository'], (int) DB::table('information_object')->where('id', $id)->value('repository_id'));
        $this->assertSame('canvas', DB::table('museum_metadata')->where('object_id', $id)->value('physical_appearance'));

        $slug = DB::table('slug')->where('object_id', $id)->value('slug');
        $html = $this->actingAs($admin)->get('/museum/'.$slug.'/edit')->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="template" value="painting">', $html);
        $this->assertMatchesRegularExpression('/data-template="painting"\s+class="template-option active"/', $html);
        $this->assertStringContainsString('value="'.$data['object_number'].'"', $html);
        $this->assertStringContainsString('value="canvas"', $html);

        // An update under another template keeps a field that template hides:
        // the hidden input is still submitted, so the value is not wiped.
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/museum/'.$slug, array_merge($data, ['template' => 'sculpture', 'depth_value' => '12 cm']))
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->assertSame('sculpture', T::storedTemplate($id));
        $this->assertSame('canvas', DB::table('museum_metadata')->where('object_id', $id)->value('physical_appearance'));
        $this->assertSame($data['object_number'], DB::table('information_object')->where('id', $id)->value('identifier'));
    }

    public function test_update_refuses_a_required_field_of_the_new_template(): void
    {
        $admin = $this->admin();
        $title = 'MOT update '.uniqid();
        $data = $this->completePainting($title);
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)->post('/museum/store', $data)->assertRedirect();
        $slug = DB::table('slug')->where('object_id', $this->idForTitle($title))->value('slug');

        // Sculpture requires a depth.
        $this->actingAs($admin)->withoutMiddleware(VerifyCsrfToken::class)
            ->put('/museum/'.$slug, array_merge($data, ['template' => 'sculpture']))
            ->assertSessionHasErrorsIn('template', ['depth_value']);
        $this->assertSame('painting', T::storedTemplate($this->idForTitle($title)));
    }
}
