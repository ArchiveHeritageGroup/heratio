<?php

/**
 * Heratio - ISDIAH repository form: repeatable names and term fields (heratio#1801).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Before 1.172.55 the form kept only the first parallel and other name, and
 * Type, Thematic area and Geographic subregion were never saved at all.
 */
class RepositoryFormTermsAndNamesTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert([
            'id' => $id, 'username' => 'isdiah-test-'.$id, 'email' => uniqid('isdiah-', true).'@example.test',
            'password_hash' => Hash::make('secret'), 'active' => 1,
        ]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function term(int $taxonomyId, string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitTerm', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('term')->insert(['id' => $id, 'taxonomy_id' => $taxonomyId, 'source_culture' => 'en']);
        DB::table('term_i18n')->insert(['id' => $id, 'culture' => 'en', 'name' => $name]);

        return $id;
    }

    private function names(int $repoId, int $typeId): array
    {
        return DB::table('other_name')->join('other_name_i18n', 'other_name_i18n.id', '=', 'other_name.id')
            ->where('other_name.object_id', $repoId)->where('other_name.type_id', $typeId)
            ->orderBy('other_name.id')->pluck('other_name_i18n.name')->all();
    }

    private function terms(int $repoId, int $taxonomyId): array
    {
        return DB::table('object_term_relation')->join('term', 'term.id', '=', 'object_term_relation.term_id')
            ->where('object_term_relation.object_id', $repoId)->where('term.taxonomy_id', $taxonomyId)
            ->orderBy('term.id')->pluck('term.id')->all();
    }

    public function test_names_and_terms_round_trip_through_the_form(): void
    {
        $this->actingAs($this->admin());
        $type1 = $this->term(38, 'Test type one');
        $type2 = $this->term(38, 'Test type two');
        $theme = $this->term(72, 'Test thematic area');
        $region = $this->term(73, 'Depok, West Java');
        $wrongTaxonomy = $this->term(42, 'Test place, not a subregion');

        $this->post('/repository/add', [
            'authorized_form_of_name' => 'ISDIAH form test repository',
            'parallel_name' => ['Arsip Uji', 'Archives de test', ''],
            'other_name' => ['Test Archive'],
            'repository_type_ids' => ['', $type1, $type2],
            'thematic_area_ids' => ['', $theme],
            'geographic_subregion_ids' => ['', $region, $wrongTaxonomy],
        ])->assertRedirect();

        $repo = (int) DB::table('actor_i18n')->where('authorized_form_of_name', 'ISDIAH form test repository')->value('id');
        $slug = DB::table('slug')->where('object_id', $repo)->value('slug');
        $this->assertSame(['Arsip Uji', 'Archives de test'], $this->names($repo, 148));
        $this->assertSame(['Test Archive'], $this->names($repo, 149));
        $this->assertSame([$type1, $type2], $this->terms($repo, 38));
        $this->assertSame([$theme], $this->terms($repo, 72));
        $this->assertSame([$region], $this->terms($repo, 73), 'a term of another taxonomy is ignored');

        // The edit form shows every name and the chosen terms.
        $html = $this->get("/repository/{$slug}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('value="Arsip Uji"', $html);
        $this->assertStringContainsString('value="Archives de test"', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$type2.'"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/<option value="'.$region.'"\s+selected/', $html);

        // Edit: change one name, drop one, clear the types, keep the rest.
        $this->post("/repository/{$slug}/edit", [
            'authorized_form_of_name' => 'ISDIAH form test repository',
            'parallel_name' => ['Arsip Uji Baru'],
            'other_name' => ['Test Archive'],
            'repository_type_ids' => [''],
            'thematic_area_ids' => ['', $theme],
            'geographic_subregion_ids' => ['', $region],
        ])->assertRedirect();

        $this->assertSame(['Arsip Uji Baru'], $this->names($repo, 148));
        $this->assertSame(['Test Archive'], $this->names($repo, 149));
        $this->assertSame([], $this->terms($repo, 38));
        $this->assertSame([$theme], $this->terms($repo, 72));
        $this->assertSame([$region], $this->terms($repo, 73));

        // The public page shows the subregion and thematic area that were saved.
        $show = $this->get("/repository/{$slug}")->getContent();
        $this->assertStringContainsString('Depok, West Java', $show);
        $this->assertStringContainsString('Test thematic area', $show);
    }

    /** heratio#1802: terms typed in a field's New terms box are created once and linked. */
    public function test_new_terms_typed_on_the_form_are_created_and_reused(): void
    {
        $this->actingAs($this->admin());
        $existing = $this->term(72, 'Maritime history');
        $tag = bin2hex(random_bytes(3));

        $this->post('/repository/add', [
            'authorized_form_of_name' => 'New terms test repository '.$tag,
            'geographic_subregion_ids' => [''],
            'thematic_area_ids' => [''],
            'new_terms' => [
                'geographic_subregion_ids' => "Depok,   West Java {$tag}; ;Bogor {$tag}",
                'thematic_area_ids' => 'maritime HISTORY',
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $repo = (int) DB::table('actor_i18n')->where('authorized_form_of_name', 'New terms test repository '.$tag)->value('id');
        $regions = DB::table('term_i18n')->whereIn('id', $this->terms($repo, 73))->orderBy('id')->pluck('name')->all();
        $this->assertSame(["Depok, West Java {$tag}", "Bogor {$tag}"], $regions, 'spaces tidied, empty entries skipped');
        $this->assertSame([$existing], $this->terms($repo, 72), 'an existing term is reused whatever its case');
        $this->assertSame(1, DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')->where('term.taxonomy_id', 72)->whereRaw('LOWER(term_i18n.name) = ?', ['maritime history'])->count());

        // The new terms are now ordinary choices on the edit form, and a second
        // save that types the same name again adds no duplicate.
        $slug = DB::table('slug')->where('object_id', $repo)->value('slug');
        $html = $this->get("/repository/{$slug}/edit")->assertOk()->getContent();
        $this->assertStringContainsString("Bogor {$tag}</option>", $html);
        $this->assertStringContainsString('name="new_terms[geographic_subregion_ids]"', $html);
        $bogor = (int) DB::table('term_i18n')->where('name', "Bogor {$tag}")->value('id');
        $this->post("/repository/{$slug}/edit", [
            'authorized_form_of_name' => 'New terms test repository '.$tag,
            'geographic_subregion_ids' => ['', $bogor],
            'new_terms' => ['geographic_subregion_ids' => "bogor {$tag}"],
        ])->assertRedirect();
        $this->assertSame([$bogor], $this->terms($repo, 73));
        $this->assertSame(1, DB::table('term_i18n')->whereRaw('LOWER(name) = ?', ["bogor {$tag}"])->count());

        // Only the three fields may receive new terms.
        $this->post("/repository/{$slug}/edit", [
            'authorized_form_of_name' => 'New terms test repository '.$tag,
            'new_terms' => ['subject_ids' => 'Something'],
        ])->assertSessionHasErrors('new_terms');
    }
}
