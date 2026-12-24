<?php

/**
 * Heratio - PROV-O history supplied with deposited content (heratio#1790):
 * parsed and checked, kept unchanged, mapped to depositor-supplied events,
 * shown on the provenance page and carried into the PROV-O export.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Support\StatusRow;
use AhgRic\Services\SuppliedProvenanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SuppliedProvenance1790Test extends TestCase
{
    use DatabaseTransactions;

    /** A file-sharing service's version history: two versions, two people, one program. */
    private const TURTLE = <<<'TTL'
@prefix prov: <http://www.w3.org/ns/prov#> .
@prefix rdfs: <http://www.w3.org/2000/01/rdf-schema#> .
@prefix xsd:  <http://www.w3.org/2001/XMLSchema#> .
@prefix ex:   <https://files.example.org/item/42/> .

ex:v1 a prov:Entity ; rdfs:label "report.docx version 1" .
ex:v2 a prov:Entity ; rdfs:label "report.docx version 2" ; prov:wasRevisionOf ex:v1 .

ex:upload a prov:Activity, <http://id.loc.gov/vocabulary/preservation/eventType/creation> ;
    rdfs:label "First upload" ;
    prov:startedAtTime "2024-03-01T10:00:00Z"^^xsd:dateTime ;
    prov:generated ex:v1 ;
    prov:wasAssociatedWith ex:alice .

ex:edit a prov:Activity ;
    rdfs:label "Edited in the browser" ;
    prov:startedAtTime "2024-04-15T09:30:00Z"^^xsd:dateTime ;
    prov:used ex:v1 ;
    prov:wasAssociatedWith ex:bob, ex:editor .
ex:v2 prov:wasGeneratedBy ex:edit .

ex:alice a prov:Person ; rdfs:label "Alice Dlamini" .
ex:bob a prov:Person ; rdfs:label "Bob Smith" .
ex:editor a prov:SoftwareAgent ; rdfs:label "Online Editor 3.2" .
TTL;

    private int $io;

    private string $slug;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        \AhgCore\Services\AclService::forgetUser();
        $this->io = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $this->io, 'parent_id' => 1, 'identifier' => 'sp-'.$this->io, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Supplied history test']);
        StatusRow::set($this->io, 158, 160);
        $this->slug = 'supplied-history-'.$this->io;
        DB::table('slug')->insert(['object_id' => $this->io, 'slug' => $this->slug]);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'sp-'.$id, 'email' => uniqid('sp-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function events(): \Illuminate\Support\Collection
    {
        return DB::table('preservation_event')->where('information_object_id', $this->io)
            ->where('linking_object_type', SuppliedProvenanceService::LINK_TYPE)->orderBy('event_datetime')->get();
    }

    public function test_a_turtle_version_history_becomes_depositor_supplied_events_and_the_original_is_kept(): void
    {
        $r = app(SuppliedProvenanceService::class)->import($this->io, self::TURTLE, 'turtle', 'history.ttl');
        $this->assertSame(2, $r['events']);

        $doc = DB::table('provenance_document')->where('id', $r['document_id'])->first();
        $this->assertSame(SuppliedProvenanceService::DOCUMENT_TYPE, $doc->document_type);
        $this->assertSame(self::TURTLE, Storage::disk('local')->get($doc->file_path), 'the original is kept byte for byte');

        $e = $this->events();
        $this->assertCount(2, $e);
        $this->assertSame('creation', $e[0]->event_type, 'a PREMIS event type on the activity is used');
        $this->assertSame(SuppliedProvenanceService::FALLBACK_EVENT_TYPE, $e[1]->event_type);
        $this->assertStringStartsWith('2024-03-01', $e[0]->event_datetime);
        $this->assertSame('Alice Dlamini', $e[0]->linking_agent_value);
        $this->assertSame('person', $e[0]->linking_agent_type);
        $this->assertStringContainsString('Online Editor 3.2', $e[1]->linking_agent_value);
        $this->assertStringContainsString('report.docx version 2', $e[1]->event_detail);
        $this->assertStringContainsString('Used: report.docx version 1', $e[1]->event_detail);
        $this->assertSame('https://files.example.org/item/42/edit', $e[1]->linking_object_value);
        $this->assertSame('provenance_document:'.$doc->id, $e[1]->event_outcome_detail);

        // The same document again for the same record adds nothing.
        $again = app(SuppliedProvenanceService::class)->import($this->io, self::TURTLE, 'turtle', 'history.ttl');
        $this->assertSame(0, $again['events']);
        $this->assertCount(2, $this->events());

        // Re-export: the PROV-O export carries them, marked as supplied.
        $export = json_decode((new \AhgMetadataExport\Services\Exporters\ProvOSerializer())->serializeRecord($this->io), true);
        $supplied = array_filter($export['activity'] ?? [], fn ($a) => ($a['ahg:suppliedBy'] ?? null) === 'depositor');
        $this->assertCount(2, $supplied);
        $this->assertContains('https://files.example.org/item/42/upload', array_column($supplied, 'ahg:suppliedIri'));

        // Deleting the document takes its events along.
        app(\AhgInformationObjectManage\Services\ProvenanceService::class)->deleteDocument((int) $doc->id);
        $this->assertCount(0, $this->events());
    }

    public function test_a_json_ld_version_history_without_activities_maps_each_dated_version(): void
    {
        $json = json_encode([
            '@context' => [
                'prov' => 'http://www.w3.org/ns/prov#',
                'label' => 'http://www.w3.org/2000/01/rdf-schema#label',
                'generatedAtTime' => ['@id' => 'prov:generatedAtTime', '@type' => 'http://www.w3.org/2001/XMLSchema#dateTime'],
                'wasRevisionOf' => ['@id' => 'prov:wasRevisionOf', '@type' => '@id'],
                'wasAttributedTo' => ['@id' => 'prov:wasAttributedTo', '@type' => '@id'],
            ],
            '@graph' => [
                ['@id' => 'urn:x:v1', '@type' => 'prov:Entity', 'label' => 'Map draft', 'generatedAtTime' => '2023-05-02T08:00:00Z', 'wasAttributedTo' => 'urn:x:org'],
                ['@id' => 'urn:x:v2', '@type' => 'prov:Entity', 'label' => 'Map final', 'generatedAtTime' => '2023-06-10T08:00:00Z', 'wasRevisionOf' => 'urn:x:v1', 'colour' => 'red'],
                ['@id' => 'urn:x:org', '@type' => 'prov:Organization', 'label' => 'Survey Office'],
            ],
        ]);
        $r = app(SuppliedProvenanceService::class)->import($this->io, $json, 'jsonld', 'history.jsonld');
        $this->assertSame(2, $r['events']);
        $this->assertNotEmpty(array_filter($r['warnings'], fn ($w) => str_contains($w, 'colour')), 'undefined terms are reported');

        $e = $this->events();
        $this->assertSame(['creation', 'creation'], $e->pluck('event_type')->all());
        $this->assertSame('Survey Office', $e[0]->linking_agent_value);
        $this->assertSame('organization', $e[0]->linking_agent_type);
        $this->assertStringContainsString('Revision of: Map draft', $e[1]->event_detail);
    }

    public function test_broken_or_non_prov_documents_are_refused_with_a_clear_message_and_nothing_is_stored(): void
    {
        $svc = app(SuppliedProvenanceService::class);
        $cases = [
            ['turtle', "@prefix prov: <http://www.w3.org/ns/prov#> .\n<urn:a> prov:startedAtTime \"2024\" ", 'could not be read'],
            ['turtle', "<urn:a> <http://purl.org/dc/terms/title> \"No PROV here\" .", 'no PROV-O statements'],
            ['jsonld', '{"@context": "https://example.org/context.jsonld", "@id": "urn:a"}', 'remote @context'],
            ['jsonld', '{"@context": {"prov": "http://www.w3.org/ns/prov#"}, "@id": "urn:a", "@type": "prov:Entity"', 'not valid JSON'],
            ['jsonld', '{"@context": {"prov": "http://www.w3.org/ns/prov#"}, "@id": "urn:a", "@type": "prov:Entity"}', 'no history to import'],
        ];
        foreach ($cases as [$format, $body, $expect]) {
            try {
                $svc->import($this->io, $body, $format, 'bad.'.$format);
                $this->fail("accepted: {$expect}");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($expect, $e->getMessage());
            }
        }
        $this->assertSame(0, DB::table('provenance_document')->where('information_object_id', $this->io)->count());
        $this->assertCount(0, $this->events());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_staff_import_on_the_provenance_page_and_see_the_history(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)
            ->post(route('io.provenance.supplied.store', $this->slug), ['file' => UploadedFile::fake()->createWithContent('bad.ttl', '<urn:a> <urn:b> "unterminated .')])
            ->assertRedirect()->assertSessionHas('error');
        $this->assertCount(0, $this->events());

        $this->actingAs($admin)
            ->post(route('io.provenance.supplied.store', $this->slug), ['file' => UploadedFile::fake()->createWithContent('history.ttl', self::TURTLE)])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertCount(2, $this->events());

        $this->actingAs($admin)->get(route('io.provenance', $this->slug))->assertOk()
            ->assertSee('History supplied by the depositor')->assertSee('Depositor-supplied')
            ->assertSee('Alice Dlamini')->assertSee('history.ttl');
    }

    public function test_a_bag_carries_its_prov_document_and_a_broken_one_is_reported(): void
    {
        $dir = sys_get_temp_dir().'/sp-bag-'.uniqid();
        mkdir($dir.'/metadata', 0777, true);
        file_put_contents($dir.'/metadata/prov.ttl', self::TURTLE);
        $method = new \ReflectionMethod(\AhgScan\Services\BagItIngestService::class, 'suppliedProvenance');
        $warnings = [];
        $found = $method->invokeArgs(null, [$dir, &$warnings]);
        $this->assertSame('metadata/prov.ttl', $found['name']);
        $this->assertSame('turtle', $found['format']);
        $this->assertSame([], $warnings);

        file_put_contents($dir.'/metadata/prov.ttl', '<urn:a> <urn:b> "broken');
        $warnings = [];
        $this->assertNull($method->invokeArgs(null, [$dir, &$warnings]));
        $this->assertStringContainsString('metadata/prov.ttl not imported', $warnings[0] ?? '');
        array_map('unlink', glob($dir.'/metadata/*'));
        rmdir($dir.'/metadata');
        rmdir($dir);
    }

    /** The ingest hook moved out of ProcessScanFile (audit H-26) still imports once and never throws. */
    public function test_the_bag_hook_imports_the_sidecar_history_once_and_skips_files_without_one(): void
    {
        $file = (object) [
            'id' => 0, 'session_id' => 0,
            'sidecar_json' => json_encode(['supplied_provenance' => ['body' => self::TURTLE, 'format' => 'turtle', 'name' => 'metadata/prov.ttl']]),
        ];
        \AhgScan\Services\BagItIngestService::importSuppliedProvenance($file, ['io_id' => $this->io, 'do_id' => 0]);
        $count = $this->events()->count();
        $this->assertGreaterThan(0, $count);

        \AhgScan\Services\BagItIngestService::importSuppliedProvenance($file, ['io_id' => $this->io, 'do_id' => 0]);
        $this->assertSame($count, $this->events()->count(), 'a second run adds nothing');

        \AhgScan\Services\BagItIngestService::importSuppliedProvenance((object) ['id' => 0, 'session_id' => 0, 'sidecar_json' => null], ['io_id' => $this->io, 'do_id' => 0]);
        \AhgScan\Services\BagItIngestService::importSuppliedProvenance((object) ['id' => 0, 'session_id' => 0, 'sidecar_json' => json_encode(['supplied_provenance' => ['body' => 'not rdf', 'format' => 'turtle', 'name' => 'x.ttl']])], ['io_id' => $this->io, 'do_id' => 0]);
        $this->assertSame($count, $this->events()->count(), 'no sidecar or a broken one changes nothing');
    }
}
