<?php

/**
 * SkosImportTest - an RDF/XML SKOS file uploaded at /term/import/skos
 * creates a term per skos:Concept, keeps skos:altLabel as use-for labels,
 * places each concept under its skos:broader concept in the term tree
 * (parent, nested set and closure), skips a concept whose label already
 * exists, and is refused to a visitor who is not signed in.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SkosImportTest extends TestCase
{
    use DatabaseTransactions;

    private int $taxonomy;

    /** Child listed before its parent, so import order cannot rely on file order. */
    private const SKOS = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:skos="http://www.w3.org/2004/02/skos/core#">
  <skos:Concept rdf:about="http://example.test/voc/sloops">
    <skos:prefLabel xml:lang="en">Sloops</skos:prefLabel>
    <skos:broader rdf:resource="http://example.test/voc/sailing-vessels"/>
  </skos:Concept>
  <skos:Concept rdf:about="http://example.test/voc/vessels">
    <skos:prefLabel xml:lang="en">Vessels</skos:prefLabel>
    <skos:altLabel xml:lang="en">Ships</skos:altLabel>
    <skos:altLabel xml:lang="en">Boats</skos:altLabel>
  </skos:Concept>
  <skos:Concept rdf:about="http://example.test/voc/sailing-vessels">
    <skos:prefLabel xml:lang="en">Sailing vessels</skos:prefLabel>
    <skos:broader rdf:resource="http://example.test/voc/vessels"/>
  </skos:Concept>
</rdf:RDF>
XML;

    protected function setUp(): void
    {
        parent::setUp();
        $this->taxonomy = DB::table('object')->insertGetId(['class_name' => 'QubitTaxonomy', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('taxonomy')->insert(['id' => $this->taxonomy, 'source_culture' => 'en']);
        DB::table('taxonomy_i18n')->insert(['id' => $this->taxonomy, 'culture' => 'en', 'name' => 'SKOS import fixture']);
    }

    private function signInAdmin(): void
    {
        $user = app(UserService::class)->create(['username' => 'skos'.bin2hex(random_bytes(4)), 'email' => 'skos'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'SKOS test user', 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$user}");
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($user));
    }

    private function upload(): \Illuminate\Testing\TestResponse
    {
        return $this->post('/term/import/skos', [
            'taxonomy_id' => $this->taxonomy,
            'skos_file' => UploadedFile::fake()->createWithContent('vessels.rdf', self::SKOS),
        ]);
    }

    private function term(string $name): ?object
    {
        return DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')
            ->where('term.taxonomy_id', $this->taxonomy)->where('term_i18n.culture', 'en')->where('term_i18n.name', $name)
            ->first(['term.id', 'term.parent_id', 'term.lft', 'term.rgt']);
    }

    public function test_concepts_become_terms_with_alt_labels_and_hierarchy(): void
    {
        $this->signInAdmin();
        $this->upload()->assertRedirect(route('taxonomy.show', $this->taxonomy));

        $vessels = $this->term('Vessels');
        $sailing = $this->term('Sailing vessels');
        $sloops = $this->term('Sloops');
        $this->assertNotNull($vessels);
        $this->assertNotNull($sailing);
        $this->assertNotNull($sloops);

        // Hierarchy from skos:broader.
        $this->assertSame(110, (int) $vessels->parent_id, 'a top concept hangs off the term root');
        $this->assertSame((int) $vessels->id, (int) $sailing->parent_id);
        $this->assertSame((int) $sailing->id, (int) $sloops->parent_id);

        // Nested set: each child sits inside its parent's range.
        $this->assertGreaterThan(0, (int) $sloops->lft);
        $this->assertTrue($vessels->lft < $sailing->lft && $sailing->rgt < $vessels->rgt);
        $this->assertTrue($sailing->lft < $sloops->lft && $sloops->rgt < $sailing->rgt);

        // Alternative labels become use-for names on the term.
        $alt = DB::table('other_name')->join('other_name_i18n', 'other_name_i18n.id', '=', 'other_name.id')
            ->where('other_name.object_id', $vessels->id)->pluck('other_name_i18n.name')->all();
        $this->assertEqualsCanonicalizing(['Ships', 'Boats'], $alt);

        // Every term is addressable.
        foreach ([$vessels, $sailing, $sloops] as $t) {
            $this->assertTrue(DB::table('slug')->where('object_id', $t->id)->exists());
        }
    }

    public function test_a_second_import_of_the_same_file_adds_nothing(): void
    {
        $this->signInAdmin();
        $this->upload();
        $count = DB::table('term')->where('taxonomy_id', $this->taxonomy)->count();
        $this->assertSame(3, $count);
        $this->upload();
        $this->assertSame($count, DB::table('term')->where('taxonomy_id', $this->taxonomy)->count());
    }

    public function test_a_visitor_cannot_import(): void
    {
        $this->upload()->assertRedirect();
        $this->assertSame(0, DB::table('term')->where('taxonomy_id', $this->taxonomy)->count());
    }
}
