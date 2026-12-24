<?php

/**
 * Heratio - import external OCFL 1.1 objects (heratio#1789): a checked object
 * becomes a record with digital objects for its head version, every version's
 * files and digests, its Dublin Core metadata.md record (unmapped terms kept)
 * and its PROV-O history (through heratio#1790). A broken object is refused
 * and nothing is stored; a second import is skipped.
 *
 * The fixtures are tiny OCFL objects written into a temporary folder, laid
 * out the way FileSquid writes them: original/<uuid>.<ext> with
 * original/<uuid>.metadata.md beside it and provenance/<version>.jsonld.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgOcfl\Import\OcflImportService;
use AhgRic\Services\SuppliedProvenanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OcflImport1789Test extends TestCase
{
    use DatabaseTransactions;

    private const UUID = '3f2b8c1e-5d4a-4e6f-9a7b-1c2d3e4f5a6b';

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        \AhgCore\Services\AclService::forgetUser();
        $this->tmp = sys_get_temp_dir().'/ocfl-1789-'.bin2hex(random_bytes(6));
        mkdir($this->tmp.'/uploads', 0775, true);
        mkdir($this->tmp.'/inbox', 0775, true);
        config(['heratio.uploads_path' => $this->tmp.'/uploads', 'ocfl.import_inbox' => $this->tmp.'/inbox']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    // ---- fixtures ------------------------------------------------------

    /**
     * Write an OCFL 1.1 object. $versions is a list of full logical states
     * (logical path => bytes), v1 first. Returns the object root.
     */
    private function makeObject(string $dir, string $id, array $versions): string
    {
        $manifest = $out = [];
        foreach ($versions as $i => $state) {
            $v = 'v'.($i + 1);
            $vState = [];
            foreach ($state as $logical => $bytes) {
                $d = hash('sha512', $bytes);
                if (! isset($manifest[$d])) {
                    $manifest[$d] = [$v.'/content/'.$logical];
                    File::ensureDirectoryExists(dirname($dir.'/'.$v.'/content/'.$logical));
                    file_put_contents($dir.'/'.$v.'/content/'.$logical, $bytes);
                }
                $vState[$d][] = $logical;
            }
            $out[$v] = ['created' => sprintf('2024-0%d-01T10:00:00Z', $i + 3), 'message' => 'Version '.($i + 1),
                'state' => $vState, 'user' => ['name' => 'FileSquid', 'address' => 'urn:uuid:aaaa-bbbb']];
        }
        File::ensureDirectoryExists($dir);
        file_put_contents($dir.'/0=ocfl_object_1.1', "ocfl_object_1.1\n");
        $inv = json_encode(['digestAlgorithm' => 'sha512', 'head' => 'v'.count($versions), 'id' => $id, 'manifest' => $manifest,
            'type' => 'https://ocfl.io/1.1/spec/#inventory', 'versions' => $out], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        file_put_contents($dir.'/inventory.json', $inv);
        file_put_contents($dir.'/inventory.json.sha512', hash('sha512', $inv)." inventory.json\n");

        return $dir;
    }

    private function metadata(string $title): string
    {
        return <<<MD
---
schema: filesquid.original.v2
original_name: Annual report.txt
display_name: {$title}
dcterms:
  title: {$title}
  description: The board's report for the year.
  creator: Survey Office
  created: 2024-03-01
  rights: Open to the public
  subject:
    - reports
    - finance
schemaorg:
  keywords: board
---
Notes written in FileSquid.
MD;
    }

    private function prov(string $version, string $time): string
    {
        return json_encode([
            '@context' => [
                'prov' => 'http://www.w3.org/ns/prov#',
                'label' => 'http://www.w3.org/2000/01/rdf-schema#label',
                'startedAtTime' => ['@id' => 'prov:startedAtTime', '@type' => 'http://www.w3.org/2001/XMLSchema#dateTime'],
                'wasAssociatedWith' => ['@id' => 'prov:wasAssociatedWith', '@type' => '@id'],
            ],
            '@graph' => [
                ['@id' => 'urn:fs:op:'.$version, '@type' => 'prov:Activity', 'label' => 'FileSquid '.$version, 'startedAtTime' => $time, 'wasAssociatedWith' => 'urn:uuid:aaaa-bbbb'],
                ['@id' => 'urn:uuid:aaaa-bbbb', '@type' => 'prov:SoftwareAgent', 'label' => 'FileSquid 1.0'],
            ],
        ]);
    }

    /** A FileSquid-shaped file object with two versions: the file and its record change in v2. */
    private function fileSquidObject(string $dir, string $id = 'urn:uuid:'.self::UUID): string
    {
        $u = self::UUID;

        return $this->makeObject($dir, $id, [
            ["original/{$u}.txt" => 'first text', "original/{$u}.metadata.md" => $this->metadata('Annual report draft'),
                'provenance/v1.jsonld' => $this->prov('v1', '2024-03-01T10:00:00Z')],
            ["original/{$u}.txt" => 'second text', "original/{$u}.metadata.md" => $this->metadata('Annual report 2024'),
                'provenance/v1.jsonld' => $this->prov('v1', '2024-03-01T10:00:00Z'), 'provenance/v2.jsonld' => $this->prov('v2', '2024-04-01T10:00:00Z'),
                'provenance/v2.journal.jsonl' => '{"entry":1}'],
        ]);
    }

    private function counts(): array
    {
        return array_map(fn ($t) => DB::table($t)->count(), ['object' => 'object', 'information_object' => 'information_object',
            'digital_object' => 'digital_object', 'ahg_ocfl_import' => 'ahg_ocfl_import', 'ahg_ocfl_import_file' => 'ahg_ocfl_import_file',
            'provenance_document' => 'provenance_document', 'preservation_event' => 'preservation_event']);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'oi-'.$id, 'email' => uniqid('oi-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    // ---- tests ---------------------------------------------------------

    public function test_a_filesquid_object_becomes_a_record_with_its_file_versions_metadata_and_history(): void
    {
        $root = $this->fileSquidObject($this->tmp.'/deposit/obj1');

        $code = Artisan::call('ocfl:import', ['path' => $this->tmp.'/deposit', '--accession' => 'OCFL-T-1789']);
        $this->assertSame(0, $code, Artisan::output());

        $imp = DB::table('ahg_ocfl_import')->where('ocfl_object_id', 'urn:uuid:'.self::UUID)->first();
        $this->assertNotNull($imp);
        $this->assertSame('v2', $imp->head_version);
        $this->assertSame(2, (int) $imp->version_count);
        $this->assertSame(hash_file('sha512', $root.'/inventory.json'), $imp->inventory_digest);
        $versions = json_decode($imp->versions, true);
        $this->assertSame(['v1', 'v2'], array_keys($versions));
        $this->assertSame('urn:uuid:aaaa-bbbb', $versions['v1']['user']['address']);

        // Description fields from the head version's metadata.md.
        $io = (int) $imp->information_object_id;
        $i18n = DB::table('information_object_i18n')->where('id', $io)->where('culture', 'en')->first();
        $this->assertSame('Annual report 2024', $i18n->title);
        $this->assertSame("The board's report for the year.", $i18n->scope_and_content);
        $this->assertNotEmpty($i18n->access_conditions, 'dcterms:rights is mapped');
        $event = DB::table('event')->join('event_i18n', 'event_i18n.id', '=', 'event.id')->where('event.object_id', $io)->first();
        $this->assertSame('2024-03-01', $event->date);
        $this->assertStringStartsWith('2024-03-01', (string) $event->start_date);

        // Unmapped terms are kept, not dropped.
        $meta = json_decode($imp->metadata, true)['original/'.self::UUID.'.metadata.md'];
        $this->assertSame('Survey Office', $meta['unmapped']['dcterms:creator']);
        $this->assertSame(['reports', 'finance'], $meta['unmapped']['dcterms:subject']);
        $this->assertSame(['keywords' => 'board'], $meta['unmapped']['schemaorg']);
        $this->assertSame('Notes written in FileSquid.', $meta['body']);

        // One master digital object: the head version's bytes, original file name.
        $do = DB::table('digital_object')->where('object_id', $io)->get();
        $this->assertCount(1, $do);
        $this->assertSame(hash('sha256', 'second text'), $do[0]->checksum);
        $this->assertStringContainsString('Annual_report', $do[0]->name);
        $this->assertFileExists(rtrim(config('heratio.uploads_path'), '/').'/r/'.$io.'/'.$do[0]->name);
        $this->assertFileExists($root.'/v2/content/original/'.self::UUID.'.txt', 'the deposited object is left as it was');

        // Every version's files and digests are recorded.
        $files = DB::table('ahg_ocfl_import_file')->where('import_id', $imp->id)->get();
        $this->assertCount(3, $files->where('version', 'v1'));
        $this->assertCount(5, $files->where('version', 'v2'));
        $v1Text = $files->first(fn ($f) => $f->version === 'v1' && $f->role === 'content');
        $this->assertSame(hash('sha512', 'first text'), $v1Text->digest);
        $this->assertNull($v1Text->digital_object_id);
        $headText = $files->first(fn ($f) => $f->version === 'v2' && $f->role === 'content');
        $this->assertSame((int) $do[0]->id, (int) $headText->digital_object_id);
        $this->assertSame('other', $files->first(fn ($f) => str_ends_with($f->logical_path, '.jsonl'))->role);
        $this->assertTrue(DB::table('ahg_dropdown')->where('taxonomy', 'ocfl_import_file_role')->where('code', 'provenance')->exists());

        // PROV-O history from both versions, as depositor-supplied events.
        $this->assertSame(2, (int) $imp->provenance_documents);
        $this->assertSame(2, DB::table('provenance_document')->where('information_object_id', $io)->where('document_type', SuppliedProvenanceService::DOCUMENT_TYPE)->count());
        $ev = DB::table('preservation_event')->where('information_object_id', $io)->where('linking_object_type', SuppliedProvenanceService::LINK_TYPE)->orderBy('event_datetime')->get();
        $this->assertCount(2, $ev);
        $this->assertStringStartsWith('2024-03-01', $ev[0]->event_datetime);
        $this->assertStringContainsString('FileSquid 1.0', $ev[0]->linking_agent_value);

        // Accession created and linked.
        $acc = DB::table('accession')->where('identifier', 'OCFL-T-1789')->value('id');
        $this->assertNotNull($acc);
        $this->assertSame((int) $acc, (int) $imp->accession_id);
        $this->assertTrue(DB::table('relation')->where('subject_id', $io)->where('object_id', $acc)->where('type_id', TermId::RELATION_ACCESSION)->exists());
    }

    public function test_a_corrupted_file_is_refused_with_a_clear_message_and_nothing_is_stored(): void
    {
        $root = $this->fileSquidObject($this->tmp.'/deposit/obj1');
        file_put_contents($root.'/v2/content/original/'.self::UUID.'.txt', 'tampered text');
        $before = $this->counts();

        $code = Artisan::call('ocfl:import', ['path' => $root]);
        $this->assertSame(1, $code);
        $this->assertStringContainsString('does not match the inventory', Artisan::output());
        $this->assertSame($before, $this->counts());
        $this->assertSame([], glob(config('heratio.uploads_path').'/r/*') ?: []);
    }

    public function test_a_changed_inventory_and_a_gap_in_versions_are_refused(): void
    {
        $svc = app(OcflImportService::class);
        $root = $this->fileSquidObject($this->tmp.'/a');
        file_put_contents($root.'/inventory.json', str_replace('Version 1', 'Version one', file_get_contents($root.'/inventory.json')));
        $r = $svc->importObject($root);
        $this->assertSame('refused', $r['status']);
        $this->assertStringContainsString('does not match its digest file', implode(' ', $r['errors']));

        $root = $this->makeObject($this->tmp.'/b', 'urn:x:gap', [['a.txt' => 'a']]);
        $inv = json_decode(file_get_contents($root.'/inventory.json'), true);
        $inv['versions'] = ['v2' => $inv['versions']['v1']];
        $inv['head'] = 'v2';
        $json = json_encode($inv);
        file_put_contents($root.'/inventory.json', $json);
        file_put_contents($root.'/inventory.json.sha512', hash('sha512', $json));
        $r = $svc->importObject($root);
        $this->assertSame('refused', $r['status']);
        $this->assertStringContainsString('without gaps', implode(' ', $r['errors']));
    }

    public function test_a_content_path_outside_the_object_is_refused(): void
    {
        file_put_contents($this->tmp.'/secret.txt', 'outside');
        $root = $this->makeObject($this->tmp.'/c', 'urn:x:escape', [['a.txt' => 'outside']]);
        $inv = json_decode(file_get_contents($root.'/inventory.json'), true);
        $inv['manifest'] = [hash('sha512', 'outside') => ['../secret.txt']];
        $json = json_encode($inv);
        file_put_contents($root.'/inventory.json', $json);
        file_put_contents($root.'/inventory.json.sha512', hash('sha512', $json));

        $r = app(OcflImportService::class)->importObject($root);
        $this->assertSame('refused', $r['status']);
        $this->assertStringContainsString('outside the object', implode(' ', $r['errors']));
    }

    public function test_a_broken_prov_o_history_refuses_the_object_and_stores_nothing(): void
    {
        $root = $this->makeObject($this->tmp.'/d', 'urn:x:badprov', [[
            'file.txt' => 'x', 'provenance/v1.jsonld' => '{"@context": {"prov": "http://www.w3.org/ns/prov#"}, "@id": "urn:a", "@type": "prov:Entity"}',
        ]]);
        $before = $this->counts();
        $r = app(OcflImportService::class)->importObject($root);
        $this->assertSame('refused', $r['status']);
        $this->assertStringContainsString('provenance/v1.jsonld', $r['errors'][0]);
        $this->assertSame($before, $this->counts());
    }

    public function test_a_second_import_of_the_same_object_is_skipped_and_changes_nothing(): void
    {
        $root = $this->fileSquidObject($this->tmp.'/deposit/obj1');
        $svc = app(OcflImportService::class);
        $first = $svc->importObject($root);
        $this->assertSame('imported', $first['status']);
        $before = $this->counts();

        $second = $svc->importObject($root);
        $this->assertSame('skipped', $second['status']);
        $this->assertSame($first['io_id'], $second['io_id']);
        $this->assertStringContainsString('already imported', $second['errors'][0]);
        $this->assertSame($before, $this->counts());
    }

    public function test_dry_run_checks_and_stores_nothing(): void
    {
        $this->fileSquidObject($this->tmp.'/deposit/obj1');
        $before = $this->counts();
        $this->assertSame(0, Artisan::call('ocfl:import', ['path' => $this->tmp.'/deposit', '--dry-run' => true]));
        $this->assertStringContainsString('nothing stored', Artisan::output());
        $this->assertSame($before, $this->counts());
    }

    public function test_a_storage_root_imports_the_good_objects_and_reports_the_broken_one(): void
    {
        file_put_contents($this->tmp.'/inbox/0=ocfl_1.1', "ocfl_1.1\n");
        $this->makeObject($this->tmp.'/inbox/ab/multi', 'urn:x:multi', [['one.txt' => 'one', 'two.txt' => 'two', 'two.metadata.md' => "---\ndcterms:\n  title: Second file\n---\n"]]);
        $bad = $this->makeObject($this->tmp.'/inbox/cd/bad', 'urn:x:bad', [['a.txt' => 'a']]);
        file_put_contents($bad.'/v1/content/a.txt', 'b');

        $results = app(OcflImportService::class)->importPath($this->tmp.'/inbox');
        $this->assertSame(['imported', 'refused'], array_column($results, 'status'));

        // Several head files: one parent record with a child per file.
        $parent = $results[0]['io_id'];
        $this->assertSame('urn:x:multi', DB::table('information_object_i18n')->where('id', $parent)->value('title'));
        $children = DB::table('information_object as io')->join('information_object_i18n as t', 't.id', '=', 'io.id')
            ->where('io.parent_id', $parent)->pluck('t.title', 'io.id');
        $this->assertEqualsCanonicalizing(['Second file', 'one.txt'], $children->values()->all());
        $this->assertSame(2, DB::table('digital_object')->whereIn('object_id', $children->keys())->count());
        $this->assertFalse(DB::table('ahg_ocfl_import')->where('ocfl_object_id', 'urn:x:bad')->exists());
    }

    public function test_staff_see_the_drop_folder_and_import_from_the_screen(): void
    {
        $this->fileSquidObject($this->tmp.'/inbox/deposit-1');
        $admin = $this->admin();

        $this->get(route('ingest.ocfl'))->assertRedirect();
        $this->actingAs($admin)->get(route('ingest.ocfl'))->assertOk()
            ->assertSee('deposit-1')->assertSee('urn:uuid:'.self::UUID);

        $this->actingAs($admin)->post(route('ingest.ocfl.import'), ['object' => '../elsewhere'])->assertSessionHasErrors('object');
        $this->actingAs($admin)->post(route('ingest.ocfl.import'), ['object' => 'deposit-1'])
            ->assertRedirect(route('ingest.ocfl'))->assertSessionHas('success');
        $imp = DB::table('ahg_ocfl_import')->where('ocfl_object_id', 'urn:uuid:'.self::UUID)->first();
        $this->assertSame($admin->id, (int) $imp->imported_by);
        $this->actingAs($admin)->get(route('ingest.ocfl'))->assertOk()->assertSee('Annual report 2024');
    }
}
