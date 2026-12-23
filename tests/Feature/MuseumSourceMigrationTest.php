<?php

/**
 * Heratio - museum objects from Dublin Core and LIDO through ahg:source-migrate,
 * and the LIDO export (heratio#1829).
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\AclGroup;
use AhgDataMigration\SourceMigration\MuseumSourceReader;
use AhgDataMigration\SourceMigration\SourceMigrationPreflight;
use AhgDataMigration\SourceMigration\SourceMigrationRunner;
use AhgInformationObjectManage\Services\InformationObjectService;
use AhgMuseum\Services\LidoExportService;
use AhgUserManage\Services\UserService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MuseumSourceMigrationTest extends TestCase
{
    use DatabaseTransactions;

    private string $tag;

    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->tag = 'M'.strtoupper(bin2hex(random_bytes(4)));
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    private function xml(string $content): string
    {
        $file = tempnam(sys_get_temp_dir(), 'museum').'.xml';
        $this->files[] = $file;
        file_put_contents($file, $content);

        return $file;
    }

    private function admin(): int
    {
        $id = app(UserService::class)->create(['username' => 'mm'.bin2hex(random_bytes(4)), 'email' => 'mm'.bin2hex(random_bytes(4)).'@test.invalid',
            'password' => 'x'.bin2hex(random_bytes(8)), 'authorized_form_of_name' => 'Museum migration tester', 'active' => 1, 'groups' => []]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => AclGroup::ADMINISTRATOR_ID]);
        Cache::forget("acl_groups_{$id}");

        return $id;
    }

    private function migrate(string $file, string $mapping): array
    {
        $run = (new SourceMigrationPreflight)->run($file, $mapping);
        $register = json_decode(DB::table('ahg_source_migration_run')->where('id', $run)->value('register_json'), true);
        $this->assertSame([], $register['blockers'], json_encode($register['blockers']));
        $runner = new SourceMigrationRunner;
        $runner->acknowledge($run, $this->admin(), []);

        return [$runner->commit($run), $register, $run];
    }

    private function object(string $identifier): object
    {
        return DB::table('information_object as io')
            ->join('information_object_i18n as i', 'i.id', '=', 'io.id')
            ->join('museum_metadata as m', 'm.object_id', '=', 'io.id')
            ->where('io.identifier', $identifier)
            ->first(['m.*', 'io.id', 'io.parent_id', 'i.title', 'i.alternate_title', 'i.scope_and_content', 'i.extent_and_medium']);
    }

    private function creators(int $id): array
    {
        return DB::table('event')->join('actor_i18n', 'actor_i18n.id', '=', 'event.actor_id')
            ->where('event.object_id', $id)->where('event.type_id', TermId::EVENT_TYPE_CREATION)
            ->orderBy('event.id')->pluck('actor_i18n.authorized_form_of_name')->all();
    }

    private function terms(int $id, int $taxonomy): array
    {
        return DB::table('object_term_relation as r')->join('term as t', 't.id', '=', 'r.term_id')
            ->join('term_i18n as ti', 'ti.id', '=', 't.id')
            ->where('r.object_id', $id)->where('t.taxonomy_id', $taxonomy)->orderBy('r.id')->pluck('ti.name')->all();
    }

    private function notes(int $id): array
    {
        return DB::table('note')->join('note_i18n', 'note_i18n.id', '=', 'note.id')
            ->where('note.object_id', $id)->orderBy('note.id')->pluck('note_i18n.content')->all();
    }

    private function lido(string $inner): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><lido:lidoWrap xmlns:lido="http://www.lido-schema.org">'.$inner.'</lido:lidoWrap>';
    }

    public function test_dublin_core_records_become_draft_museum_objects(): void
    {
        $t = $this->tag;
        $file = $this->xml(<<<XML
<?xml version="1.0" encoding="UTF-8"?>
<OAI-PMH xmlns="http://www.openarchives.org/OAI/2.0/"><ListRecords>
 <record><metadata><oai_dc:dc xmlns:oai_dc="http://www.openarchives.org/OAI/2.0/oai_dc/" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <dc:identifier>{$t}-1</dc:identifier><dc:title>Carved stool {$t}</dc:title><dc:creator>Maker {$t}</dc:creator>
  <dc:subject>Furniture {$t}</dc:subject><dc:subject>Seating {$t}</dc:subject><dc:description>A three-legged stool.</dc:description>
  <dc:date>c. 1890</dc:date><dc:type>Stool</dc:type><dc:format>wood, 40 cm</dc:format><dc:publisher>Old museum {$t}</dc:publisher>
  <dc:coverage>Limpopo</dc:coverage><dc:rights>In copyright</dc:rights>
 </oai_dc:dc></metadata></record>
 <record><metadata><oai_dc:dc xmlns:oai_dc="http://www.openarchives.org/OAI/2.0/oai_dc/" xmlns:dc="http://purl.org/dc/elements/1.1/">
  <dc:identifier>{$t}-2</dc:identifier><dc:title>Beaded apron {$t}</dc:title><dc:creator>Maker {$t}</dc:creator><dc:contributor>Donor {$t}</dc:contributor>
 </oai_dc:dc></metadata></record>
</ListRecords></OAI-PMH>
XML);
        $this->assertSame('dublin_core', MuseumSourceReader::detect($file));

        [$count, $register] = $this->migrate($file, 'dublin_core');
        $this->assertSame(2, $count);
        $this->assertSame(2, $register['records_to_create']);
        $actions = array_column($register['fields'], 'action', 'field');
        $this->assertSame('mapped', $actions['dc:title']);
        $this->assertSame('flattened', $actions['dc:publisher']);
        $this->assertSame('flattened', $actions['dc:coverage']);

        $stool = $this->object("{$t}-1");
        $this->assertSame("Carved stool {$t}", $stool->title);
        $this->assertSame('A three-legged stool.', $stool->scope_and_content);
        $this->assertSame('wood, 40 cm', $stool->extent_and_medium);
        $this->assertSame('Stool', $stool->object_type);
        $this->assertSame('c. 1890', $stool->creation_date_display);
        $this->assertSame('1890-01-01', $stool->creation_date_earliest);
        $this->assertSame(InformationObjectService::ROOT_ID, (int) $stool->parent_id);
        $this->assertSame(["Maker {$t}"], $this->creators($stool->id));
        $this->assertSame(["Furniture {$t}", "Seating {$t}"], $this->terms($stool->id, InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS));
        $this->assertSame(["dc:publisher: Old museum {$t}", 'dc:coverage: Limpopo'], $this->notes($stool->id));
        $this->assertSame(InformationObjectService::STATUS_DRAFT, (int) DB::table('status')->where('object_id', $stool->id)->where('type_id', 158)->value('status_id'));

        // One authority record for the maker of both objects; the contributor is a name access point.
        $apron = $this->object("{$t}-2");
        $this->assertSame(["Maker {$t}"], $this->creators($apron->id));
        $this->assertSame(1, DB::table('actor_i18n')->where('authorized_form_of_name', "Maker {$t}")->count());
        $this->assertTrue(DB::table('relation')->join('actor_i18n', 'actor_i18n.id', '=', 'relation.object_id')
            ->where('relation.subject_id', $apron->id)->where('relation.type_id', TermId::RELATION_NAME_ACCESS_POINT)
            ->where('actor_i18n.authorized_form_of_name', "Donor {$t}")->exists());

        // The same file again is refused: the identifiers are taken.
        $again = json_decode(DB::table('ahg_source_migration_run')->where('id', (new SourceMigrationPreflight)->run($file, 'dublin_core'))->value('register_json'), true);
        $this->assertContains('identifier_in_use', array_column($again['blockers'], 'code'));
    }

    public function test_lido_import_names_what_it_drops_and_exports_back_to_lido(): void
    {
        $t = $this->tag;
        $file = $this->xml($this->lido(<<<XML
<lido:lido>
 <lido:lidoRecID lido:type="local">rec-{$t}</lido:lidoRecID>
 <lido:descriptiveMetadata xml:lang="en">
  <lido:objectClassificationWrap>
   <lido:objectWorkTypeWrap><lido:objectWorkType><lido:term>painting</lido:term></lido:objectWorkType></lido:objectWorkTypeWrap>
   <lido:classificationWrap><lido:classification><lido:term>Fine art</lido:term></lido:classification></lido:classificationWrap>
  </lido:objectClassificationWrap>
  <lido:objectIdentificationWrap>
   <lido:titleWrap><lido:titleSet><lido:appellationValue>Harbour at dusk {$t}</lido:appellationValue></lido:titleSet>
    <lido:titleSet><lido:appellationValue>Hawe teen skemer</lido:appellationValue></lido:titleSet></lido:titleWrap>
   <lido:repositoryWrap><lido:repositorySet><lido:repositoryName><lido:legalBodyName><lido:appellationValue>Test Gallery</lido:appellationValue></lido:legalBodyName></lido:repositoryName>
    <lido:workID>{$t}.1</lido:workID></lido:repositorySet></lido:repositoryWrap>
   <lido:objectDescriptionWrap><lido:objectDescriptionSet><lido:descriptiveNoteValue>Oil sketch of the harbour.</lido:descriptiveNoteValue></lido:objectDescriptionSet></lido:objectDescriptionWrap>
   <lido:objectMeasurementsWrap><lido:objectMeasurementsSet><lido:displayObjectMeasurements>30 x 40 cm</lido:displayObjectMeasurements></lido:objectMeasurementsSet></lido:objectMeasurementsWrap>
  </lido:objectIdentificationWrap>
  <lido:eventWrap>
   <lido:eventSet><lido:event><lido:eventType><lido:term>production</lido:term></lido:eventType>
    <lido:eventActor><lido:actorInRole><lido:actor><lido:nameActorSet><lido:appellationValue>Painter {$t}</lido:appellationValue></lido:nameActorSet></lido:actor>
     <lido:roleActor><lido:term>painter</lido:term></lido:roleActor></lido:actorInRole></lido:eventActor>
    <lido:eventDate><lido:displayDate>1923</lido:displayDate><lido:date><lido:earliestDate>1923</lido:earliestDate><lido:latestDate>1923</lido:latestDate></lido:date></lido:eventDate>
    <lido:eventPlace><lido:displayPlace>Cape Town</lido:displayPlace></lido:eventPlace>
    <lido:eventMaterialsTech><lido:displayMaterialsTech>oil on board</lido:displayMaterialsTech></lido:eventMaterialsTech>
   </lido:event></lido:eventSet>
   <lido:eventSet><lido:event><lido:eventType><lido:term>use</lido:term></lido:eventType><lido:eventName><lido:appellationValue>Hung in the office</lido:appellationValue></lido:eventName></lido:event></lido:eventSet>
  </lido:eventWrap>
  <lido:objectRelationWrap>
   <lido:subjectWrap><lido:subjectSet><lido:subject><lido:subjectConcept><lido:term>Harbours {$t}</lido:term></lido:subjectConcept></lido:subject>
    <lido:subject><lido:subjectPlace><lido:place><lido:namePlaceSet><lido:appellationValue>Table Bay {$t}</lido:appellationValue></lido:namePlaceSet></lido:place></lido:subjectPlace></lido:subject></lido:subjectSet></lido:subjectWrap>
   <lido:relatedWorksWrap><lido:relatedWorkSet><lido:relatedWork><lido:displayObject>Study for the same view</lido:displayObject></lido:relatedWork></lido:relatedWorkSet></lido:relatedWorksWrap>
  </lido:objectRelationWrap>
 </lido:descriptiveMetadata>
 <lido:administrativeMetadata xml:lang="en">
  <lido:rightsWorkWrap><lido:rightsWorkSet><lido:rightsType><lido:term>copyright</lido:term></lido:rightsType>
   <lido:creditLine>Gift of the artist</lido:creditLine></lido:rightsWorkSet></lido:rightsWorkWrap>
  <lido:recordWrap><lido:recordID lido:type="local">{$t}.1</lido:recordID><lido:recordType><lido:term>item</lido:term></lido:recordType>
   <lido:recordSource><lido:legalBodyName><lido:appellationValue>Test Gallery</lido:appellationValue></lido:legalBodyName></lido:recordSource></lido:recordWrap>
  <lido:resourceWrap><lido:resourceSet><lido:resourceRepresentation><lido:linkResource>https://images.example.test/{$t}.jpg</lido:linkResource></lido:resourceRepresentation></lido:resourceSet>
   <lido:resourceSet><lido:resourceRepresentation><lido:linkResource>javascript:alert(1)</lido:linkResource></lido:resourceRepresentation></lido:resourceSet></lido:resourceWrap>
 </lido:administrativeMetadata>
</lido:lido>
XML));
        $this->assertSame('lido', MuseumSourceReader::detect($file));

        [$count, $register] = $this->migrate($file, 'lido');
        $this->assertSame(1, $count);
        $dropped = array_column(array_filter($register['fields'], fn ($f) => $f['action'] === 'dropped'), 'reason', 'field');
        $this->assertSame('Not read by the LIDO reader.', $dropped['descriptiveMetadata/objectRelationWrap/relatedWorksWrap/relatedWorkSet/relatedWork/displayObject'] ?? null, json_encode($dropped));
        $this->assertArrayHasKey('administrativeMetadata/recordWrap/recordID', $dropped);
        $this->assertSame(['LIDO use event' => 1], $register['excluded_record_types']);

        $o = $this->object("{$t}.1");
        $this->assertSame("Harbour at dusk {$t}", $o->title);
        $this->assertSame('Hawe teen skemer', $o->alternate_title);
        $this->assertSame('painting', $o->object_type);
        $this->assertSame('Fine art', $o->classification);
        $this->assertSame('30 x 40 cm', $o->dimensions);
        $this->assertSame('Test Gallery', $o->current_location_repository);
        $this->assertSame('painter', $o->creator_role);
        $this->assertSame('Cape Town', $o->creation_place);
        $this->assertSame('oil on board', $o->materials);
        $this->assertSame('1923-01-01', $o->creation_date_earliest);
        $this->assertSame('1923-12-31', $o->creation_date_latest);
        $this->assertSame('Gift of the artist', $o->rights_remarks);
        $this->assertSame(["Painter {$t}"], $this->creators($o->id));
        $this->assertSame(["Harbours {$t}"], $this->terms($o->id, InformationObjectService::TAXONOMY_SUBJECT_ACCESS_POINTS));
        $this->assertSame(["Table Bay {$t}"], $this->terms($o->id, InformationObjectService::TAXONOMY_PLACE_ACCESS_POINTS));
        $this->assertSame(["lidoRecID: rec-{$t}"], $this->notes($o->id));
        $media = DB::table('property')->join('property_i18n', 'property_i18n.id', '=', 'property.id')
            ->where('property.object_id', $o->id)->where('property.name', 'sourceMediaUrl')->pluck('property_i18n.value')->all();
        $this->assertSame(["https://images.example.test/{$t}.jpg"], $media, 'only http(s) links are kept');

        // Export the object and read it back with the import reader.
        $xml = (new LidoExportService('en'))->export($o->id);
        $back = $this->xml($xml);
        $record = (new MuseumSourceReader)->read($back, 'lido')['records'][0];
        foreach (['workID' => "{$t}.1", 'title' => "Harbour at dusk {$t}", 'alternateTitle' => 'Hawe teen skemer', 'objectWorkType' => 'painting',
            'classification' => 'Fine art', 'measurements' => '30 x 40 cm', 'repositoryName' => 'Test Gallery', 'production.actor' => "Painter {$t}",
            'production.role' => 'painter', 'production.displayPlace' => 'Cape Town', 'production.materialsTech' => 'oil on board',
            'production.earliestDate' => '1923-01-01', 'subject' => "Harbours {$t}", 'subjectPlace' => "Table Bay {$t}",
            'creditLine' => 'Gift of the artist', 'resourceLink' => "https://images.example.test/{$t}.jpg"] as $field => $value) {
            $this->assertSame($value, $record[$field] ?? null, $field);
        }

        // Signed-in staff download it from the object page.
        $user = \AhgCore\Models\User::findOrFail($this->admin());
        $slug = DB::table('slug')->where('object_id', $o->id)->value('slug');
        $this->actingAs($user)->get("/museum/{$slug}")->assertOk()->assertSee(route('museum.lido', $slug), false);
        $response = $this->actingAs($user)->get(route('museum.lido', $slug))->assertOk();
        $this->assertStringContainsString('<lido:workID lido:type="inventory number">'.$t.'.1</lido:workID>', $response->getContent());
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_bad_files_are_refused_before_anything_is_written(): void
    {
        $t = $this->tag;
        $duplicate = $this->xml($this->lido(str_repeat("<lido:lido><lido:descriptiveMetadata><lido:objectIdentificationWrap><lido:repositoryWrap><lido:repositorySet><lido:workID>{$t}</lido:workID></lido:repositorySet></lido:repositoryWrap></lido:objectIdentificationWrap></lido:descriptiveMetadata></lido:lido>", 2)
            .'<lido:lido><lido:lidoRecID>no-number</lido:lidoRecID></lido:lido>'));
        $register = json_decode(DB::table('ahg_source_migration_run')->where('id', (new SourceMigrationPreflight)->run($duplicate, 'lido'))->value('register_json'), true);
        $codes = array_column($register['blockers'], 'code');
        $this->assertContains('duplicate_reference', $codes);
        $this->assertContains('missing_reference', $codes);
        $this->assertSame(0, DB::table('information_object')->where('identifier', $t)->count());

        $broken = $this->xml('<?xml version="1.0"?><lido:lidoWrap xmlns:lido="http://www.lido-schema.org"><lido:lido><lido:lidoRecID>x</lido:lido>');
        $this->expectException(\InvalidArgumentException::class);
        (new SourceMigrationPreflight)->run($broken, 'lido');
    }
}
