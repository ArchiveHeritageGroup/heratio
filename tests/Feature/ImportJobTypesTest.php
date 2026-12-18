<?php

/**
 * ImportJobTypesTest - the background import job (heratio#1807): a SKOS
 * file queued from /sfSkosPlugin/import and a Terms CSV build the term tree
 * with codes and scope notes; numbered EAD components (<c01>) are imported
 * under their parent; a type with no importer creates nothing instead of
 * writing the rows as archival descriptions.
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

use App\Jobs\ImportJob;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportJobTypesTest extends TestCase
{
    use DatabaseTransactions;

    private int $taxonomy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->taxonomy = DB::table('object')->insertGetId(['class_name' => 'QubitTaxonomy', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('taxonomy')->insert(['id' => $this->taxonomy, 'source_culture' => 'en']);
        DB::table('taxonomy_i18n')->insert(['id' => $this->taxonomy, 'culture' => 'en', 'name' => 'Import job fixture '.$this->taxonomy]);
    }

    /** Runs the job on the given content; returns the job's log. */
    private function runImport(string $content, string $type, string $object, array $options = []): string
    {
        $path = 'imports/test_'.bin2hex(random_bytes(4));
        Storage::disk('local')->put($path, $content);
        $job = new class($path, $type, $object, 'import-as-new', null, $options) extends ImportJob
        {
            protected function reindexImported(): void {}
        };
        $job->handle();
        Storage::disk('local')->delete($path);

        return (string) DB::table('job')->orderByDesc('id')->value('output');
    }

    private function term(string $name): ?object
    {
        return DB::table('term as t')->join('term_i18n as i', 'i.id', '=', 't.id')
            ->leftJoin('term_i18n as p', 'p.id', '=', 't.parent_id')
            ->leftJoin('note as n', fn ($j) => $j->on('n.object_id', '=', 't.id')->where('n.type_id', 122))
            ->leftJoin('note_i18n as ni', 'ni.id', '=', 'n.id')
            ->where('t.taxonomy_id', $this->taxonomy)->where('i.name', $name)
            ->select('t.id', 't.code', 'p.name as parent', 'ni.content as scope')->first();
    }

    public function test_skos_job_builds_the_tree_with_notation_and_scope_note(): void
    {
        $rdf = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#" xmlns:skos="http://www.w3.org/2004/02/skos/core#">
  <skos:Concept rdf:about="http://example.test/sloops"><skos:prefLabel xml:lang="en">Sloops</skos:prefLabel></skos:Concept>
  <skos:Concept rdf:about="http://example.test/vessels">
    <skos:prefLabel xml:lang="fr">Navires</skos:prefLabel><skos:prefLabel xml:lang="en">Vessels</skos:prefLabel>
    <skos:notation>V1</skos:notation><skos:scopeNote xml:lang="en">Anything that floats</skos:scopeNote>
    <skos:narrower rdf:resource="http://example.test/sloops"/>
  </skos:Concept>
</rdf:RDF>
XML;
        $log = $this->runImport($rdf, 'skos', 'taxonomy', ['taxonomyId' => $this->taxonomy]);

        $this->assertStringContainsString('2 record(s) imported', $log);
        $vessels = $this->term('Vessels');
        $this->assertSame('V1', $vessels->code);
        $this->assertSame('Anything that floats', $vessels->scope);
        $this->assertSame('Vessels', $this->term('Sloops')->parent);
        $this->assertNull($this->term('Navires'));
    }

    public function test_terms_csv_places_children_listed_before_their_parent(): void
    {
        $name = DB::table('taxonomy_i18n')->where('id', $this->taxonomy)->value('name');
        $csv = "taxonomy,name,parent,code,scopeNote\n"
            ."\"{$name}\",Sloops,Sailing vessels,T3,Single-masted\n"
            ."{$this->taxonomy},Vessels,,T1,\n"
            ."\"{$name}\",Sailing vessels,Vessels,T2,\n"
            ."No such taxonomy,Orphan,,,\n";

        $log = $this->runImport($csv, 'csv', 'term');

        $this->assertStringContainsString('3 record(s) imported', $log);
        $this->assertStringContainsString("unknown taxonomy 'No such taxonomy'", $log);
        $this->assertSame('Sailing vessels', $this->term('Sloops')->parent);
        $this->assertSame('Single-masted', $this->term('Sloops')->scope);
        $this->assertSame('Vessels', $this->term('Sailing vessels')->parent);
        $this->assertSame('T1', $this->term('Vessels')->code);
    }

    public function test_numbered_ead_components_are_imported_under_their_parent(): void
    {
        $id = 'EADC-'.bin2hex(random_bytes(3));
        $ead = '<?xml version="1.0"?><ead xmlns="urn:isbn:1-931666-22-9"><archdesc level="fonds"><did><unitid>'.$id.'</unitid><unittitle>Fonds</unittitle></did>'
            .'<dsc><c01 level="series"><did><unitid>'.$id.'-1</unitid><unittitle>Series</unittitle></did>'
            .'<c02 level="file"><did><unitid>'.$id.'-1-1</unitid><unittitle>File</unittitle></did></c02></c01></dsc></archdesc></ead>';

        $this->runImport($ead, 'xml', 'ead');

        $ids = DB::table('information_object')->where('identifier', 'like', $id.'%')->pluck('parent_id', 'identifier');
        $this->assertCount(3, $ids);
        $series = DB::table('information_object')->where('identifier', $id.'-1')->value('id');
        $this->assertSame(DB::table('information_object')->where('identifier', $id)->value('id'), $ids[$id.'-1']);
        $this->assertSame($series, $ids[$id.'-1-1']);
    }

    public function test_type_without_an_importer_creates_nothing(): void
    {
        $before = (int) DB::table('object')->max('id');

        $log = $this->runImport("accessionNumber,title\nACC-1,Should not become a description\n", 'csv', 'bogus');

        $this->assertStringContainsString("type 'bogus' is not available", $log);
        $this->assertSame(0, DB::table('object')->where('id', '>', $before)->where('class_name', '!=', 'QubitJob')->count());
    }

    public function test_forms_offer_terms_and_queue_skos_as_a_file(): void
    {
        $user = app(\AhgUserManage\Services\UserService::class)->create(['username' => 'imp'.bin2hex(random_bytes(4)), 'email' => 'imp'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'Import test user', 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $user, 'group_id' => \AhgCore\Models\AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$user}");
        $this->actingAs(\AhgCore\Models\User::query()->findOrFail($user));
        Queue::fake();

        $this->get(route('informationobject.import.csv'))->assertOk()->assertSee('value="term"', false)->assertSee('value="accession"', false);
        $this->get(route('informationobject.import.xml'))->assertOk()->assertSee('value="eac-cpf"', false)->assertSee('value="mods"', false);

        $this->post(route('informationobject.import.process'), ['importType' => 'csv', 'objectType' => 'bogus', 'updateType' => 'import-as-new',
            'file' => UploadedFile::fake()->createWithContent('r.csv', "authorizedFormOfName\nX\n")])->assertSessionHasErrors('objectType');

        $this->post(route('sfSkosPlugin.import'), ['taxonomy' => $this->taxonomy,
            'file' => UploadedFile::fake()->createWithContent('v.rdf', '<rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"/>')])->assertSessionHasNoErrors();
        Queue::assertPushed(ImportJob::class, function ($job) {
            $p = (new \ReflectionProperty($job, 'filePath'))->getValue($job);
            Storage::disk('local')->delete($p);

            return (new \ReflectionProperty($job, 'options'))->getValue($job) === ['taxonomyId' => $this->taxonomy] && str_starts_with($p, 'imports/skos/');
        });
    }

    public function test_description_csv_update_modes_match_on_identifier(): void
    {
        $id = 'UPD-'.bin2hex(random_bytes(3));
        $this->runImport("identifier,title,scopeAndContent,subjectAccessPoints\n{$id},First title,First scope,Sloops\n", 'csv', 'informationObject');
        $this->runImportMode("identifier,title,scopeAndContent\n{$id},Second title,\n", 'match-and-update');
        $row = fn () => DB::table('information_object as io')->join('information_object_i18n as i', 'i.id', '=', 'io.id')->where('io.identifier', $id)->get(['io.id', 'i.title', 'i.scope_and_content']);

        $this->assertCount(1, $row());
        $this->assertSame('Second title', $row()[0]->title);
        $this->assertSame('First scope', $row()[0]->scope_and_content, 'a blank cell leaves the field when updating');

        $this->runImportMode("identifier,title,scopeAndContent\n{$id},Third title,\n", 'delete-and-replace');
        $this->assertCount(1, $row());
        $this->assertSame('Third title', $row()[0]->title);
        $this->assertNull($row()[0]->scope_and_content, 'a blank cell clears the field when replacing');
    }

    private function runImportMode(string $content, string $mode): void
    {
        $path = 'imports/test_'.bin2hex(random_bytes(4));
        Storage::disk('local')->put($path, $content);
        (new class($path, 'csv', 'informationObject', $mode) extends ImportJob
        {
            protected function reindexImported(): void {}
        })->handle();
        Storage::disk('local')->delete($path);
    }

    public function test_search_update_covers_only_what_the_import_changed(): void
    {
        $calls = [];
        \Illuminate\Support\Facades\Artisan::partialMock()->shouldReceive('call')->andReturnUsing(function ($command, $args = []) use (&$calls) {
            $calls[] = [$command, $args];

            return 0;
        });
        $path = 'imports/test_'.bin2hex(random_bytes(4));
        Storage::disk('local')->put($path, "identifier,title\nIDX-".bin2hex(random_bytes(3)).",Indexed alone\n");
        (new ImportJob($path, 'csv', 'informationObject', 'import-as-new'))->handle();
        Storage::disk('local')->delete($path);

        $this->assertCount(1, $calls);
        [$command, $args] = $calls[0];
        $this->assertSame('ahg:search-update', $command, 'a small import must not rebuild the whole index');
        $this->assertSame('informationobject', $args['--type']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $args['--since']);
    }

    public function test_digital_objects_named_in_a_file_are_attached_or_refused(): void
    {
        $src = storage_path('app/test-import-src-'.bin2hex(random_bytes(3)));
        mkdir($src, 0775, true);
        file_put_contents($src.'/letter.txt', 'scanned letter');
        $uploads = $src.'-uploads';
        config(['heratio.ingest.source_dirs' => [$src], 'heratio.uploads_path' => $uploads]);
        $id = fn () => 'DO-'.bin2hex(random_bytes(3));
        [$a, $b, $c, $d] = [$id(), $id(), $id(), $id()];

        $log = $this->runImport("identifier,title,digitalObjectURI,digitalObjectPath\n"
            ."{$a},Linked,https://example.org/scan.jpg,\n"
            ."{$b},From folder,,{$src}/letter.txt\n"
            ."{$c},Outside,,/etc/hostname\n", 'csv', 'informationObject');
        $do = fn ($ident) => DB::table('digital_object')->join('information_object', 'information_object.id', '=', 'digital_object.object_id')
            ->where('information_object.identifier', $ident)->first(['digital_object.id', 'digital_object.path', 'digital_object.name']);

        $this->assertSame('https://example.org/scan.jpg', $do($a)?->path);
        $stored = $do($b);
        $this->assertNotNull($stored, $log);
        $this->assertSame('master_letter.txt', $stored->name);
        $this->assertFileExists($src.'/letter.txt', 'the original stays where it was');
        $this->assertNull($do($c), 'a file outside the allowed folders is not attached');
        $this->assertStringContainsString('hostname was not found in a folder this import may read', $log);
        $this->assertSame(3, DB::table('information_object')->whereIn('identifier', [$a, $b, $c])->count(), 'every record is created');

        $ead = '<ead><archdesc level="fonds"><did><unittitle>Dao fonds</unittitle><unitid>'.$d.'</unitid>'
            .'<dao xmlns:xlink="http://www.w3.org/1999/xlink" xlink:href="https://example.org/fonds.pdf"/></did></archdesc></ead>';
        $this->runImport($ead, 'xml', 'ead');
        $this->assertSame('https://example.org/fonds.pdf', $do($d)?->path);

        $this->assertFileExists($uploads.'/r/'.DB::table('information_object')->where('identifier', $b)->value('id').'/master_letter.txt');

        // The database rolls back; the test folders are removed here.
        \Illuminate\Support\Facades\File::deleteDirectory($src);
        \Illuminate\Support\Facades\File::deleteDirectory($uploads);
    }
}
