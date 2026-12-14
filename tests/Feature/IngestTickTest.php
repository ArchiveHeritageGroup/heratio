<?php

namespace Tests\Feature;

use AhgCore\Models\User;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Concerns\FillsRenderedForms;
use Tests\TestCase;

/**
 * Data ingest, every step as the screens post it (QA tick list 12): what is
 * chosen on Configure, uploaded, mapped, checked and committed ends up on the
 * records, for CSV, Excel, ZIP, folder, server folder, EAD and accessions.
 */
class IngestTickTest extends TestCase
{
    use DatabaseTransactions, FillsRenderedForms;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(VerifyCsrfToken::class);
        Queue::fake();
        $this->root = sys_get_temp_dir().'/ingest-tick-'.uniqid();
        foreach (['uploads/r', 'uploads/batch', 'storage/backups', 'staging', 'elsewhere'] as $d) {
            mkdir($this->root.'/'.$d, 0775, true);
        }
        config(['heratio.uploads_path' => $this->root.'/uploads', 'heratio.storage_path' => $this->root.'/storage',
            'heratio.backups_path' => $this->root.'/storage/backups', 'heratio.packages_path' => $this->root.'/storage/packages',
            'ahg-ingest.upload_dir' => $this->root.'/staging', 'heratio.ingest.source_dirs' => []]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    private function user(int $group): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'ing-'.$id, 'email' => uniqid('ing-', true).'@example.test', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function admin(): User
    {
        return $this->user(100);
    }

    /** An editor: may import, is not an administrator. */
    private function editor(): User
    {
        return $this->user(101);
    }

    private function repository(): int
    {
        $repo = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $repo, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $repo, 'culture' => 'en', 'authorized_form_of_name' => 'Tick repository']);
        DB::table('repository')->insert(['id' => $repo, 'identifier' => 'TR', 'source_culture' => 'en']);
        DB::table('slug')->insert(['object_id' => $repo, 'slug' => 'tick-repository-'.$repo]);

        return $repo;
    }

    /** Neither administrator nor editor, but allowed to import. */
    private function importer(): User
    {
        $user = $this->user(102);
        foreach (['import', 'create', 'read', 'update'] as $action) {
            DB::table('acl_permission')->insert(['user_id' => $user->id, 'action' => $action, 'grant_deny' => 1, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $user;
    }

    /** Post the Configure form as rendered, with $with changed; unticked boxes are left out, as a browser does. */
    private function configure(User $user, array $with = [], ?int $id = null): int
    {
        $html = $this->actingAs($user)->get('/ingest/configure'.($id ? '/'.$id : ''))->assertOk()->getContent();
        $form = $this->formFromHtml($html, 'ingest/configure', 'QA', true);
        $fields = array_filter($form['fields'], fn ($v, $k) => ! ($form['types'][$k] === 'checkbox' && $v === ''), ARRAY_FILTER_USE_BOTH);
        foreach (['output_generate_sip', 'output_generate_aip', 'output_generate_dip', 'process_virus_scan'] as $off) {
            unset($fields[$off]);
        }
        $r = $this->post($form['action'], array_filter($with + $fields, fn ($v) => $v !== false))->assertSessionHasNoErrors();
        $this->assertMatchesRegularExpression('#/ingest/(\d+)/upload$#', $r->headers->get('Location'));

        return (int) preg_replace('#.*/ingest/(\d+)/upload$#', '$1', $r->headers->get('Location'));
    }

    private function csv(array $rows, string $name = 'rows.csv'): UploadedFile
    {
        $h = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($h, $row);
        }
        rewind($h);

        return UploadedFile::fake()->createWithContent($name, stream_get_contents($h));
    }

    /** Upload, then save the Map step as it was suggested, with $map changed (column => field). */
    private function uploadAndMap(int $id, array $upload, array $map = [], array $extra = []): void
    {
        $this->post("/ingest/$id/upload", $upload)->assertRedirect("/ingest/$id/map")->assertSessionMissing('error');
        $html = $this->get("/ingest/$id/map")->assertOk()->getContent();
        $form = $this->formFromHtml($html, "ingest/$id/map", 'QA', true);
        $fields = $form['fields'];
        if (($fields['form_action'] ?? '') === 'load_profile') { // the saved-profile form comes first on the page
            $fields = ['form_action' => 'save', 'do_match_strategy' => 'filename'];
            foreach (DB::table('ingest_mapping')->where('session_id', $id)->get() as $m) {
                $fields["target_field[$m->id]"] = (string) $m->target_field;
            }
        }
        foreach ($map as $column => $field) {
            $fields['target_field['.DB::table('ingest_mapping')->where('session_id', $id)->where('source_column', $column)->value('id').']'] = $field;
        }
        $this->post("/ingest/$id/map", $this->nested($extra + array_filter($fields, fn ($v, $k) => ! (str_starts_with($k, 'is_ignored') && $v === ''), ARRAY_FILTER_USE_BOTH)))
            ->assertRedirect("/ingest/$id/validate");
    }

    private function nested(array $flat): array
    {
        $out = [];
        foreach ($flat as $k => $v) {
            if (preg_match('/^(\w+)\[(.+)\]$/', $k, $m)) {
                $out[$m[1]][$m[2]] = $v;
            } else {
                $out[$k] = $v;
            }
        }

        return $out;
    }

    /** Validate, preview, approve and commit; returns the rows. */
    private function commit(int $id)
    {
        $this->get("/ingest/$id/validate")->assertOk();
        $this->post("/ingest/$id/validate", ['form_action' => 'proceed'])->assertRedirect("/ingest/$id/preview");
        $this->get("/ingest/$id/preview")->assertOk();
        $this->post("/ingest/$id/preview", ['form_action' => 'approve'])->assertRedirect("/ingest/$id/commit");
        $this->get("/ingest/$id/commit")->assertOk()->assertSee('Ready to commit');
        $this->post("/ingest/$id/commit")->assertRedirect("/ingest/$id/commit")->assertSessionMissing('error');

        return $this->rows($id);
    }

    private function rows(int $id)
    {
        return DB::table('ingest_row')->where('session_id', $id)->orderBy('row_number')->get();
    }

    private function jobErrors(int $id): string
    {
        return (string) DB::table('ingest_job')->where('session_id', $id)->orderByDesc('id')->value('error_log');
    }

    private function i18n(int $id): object
    {
        return DB::table('information_object_i18n')->where('id', $id)->where('culture', 'en')->first();
    }

    private function parentOf(int $id): int
    {
        return (int) DB::table('information_object')->where('id', $id)->value('parent_id');
    }

    private function png(string $path): void
    {
        $im = imagecreatetruecolor(900, 600);
        imagefilledrectangle($im, 0, 0, 450, 600, imagecolorallocate($im, 200, 30, 30));
        imagepng($im, $path);
    }

    public function test_every_configure_field_is_saved_and_shown_again(): void
    {
        $admin = $this->admin();
        $repo = $this->repository();
        $id = $this->configure($admin, ['title' => 'Tick session', 'sector' => 'library', 'standard' => 'mods', 'repository_id' => $repo,
            'publication_status' => 'published', 'parent_placement' => 'new', 'new_parent_title' => 'Tick parent', 'new_parent_level' => 'Series',
            'output_generate_sip' => '1', 'output_generate_aip' => '1', 'output_generate_dip' => '1', 'derivative_thumbnails' => false, 'process_normalize' => '1']);
        $s = DB::table('ingest_session')->find($id);
        foreach (['title' => 'Tick session', 'sector' => 'library', 'standard' => 'mods', 'parent_placement' => 'new', 'new_parent_title' => 'Tick parent',
            'new_parent_level' => 'Series', 'output_create_records' => 1, 'output_generate_sip' => 1, 'output_generate_aip' => 1, 'output_generate_dip' => 1,
            'derivative_thumbnails' => 0, 'derivative_reference' => 1, 'process_normalize' => 1, 'entity_type' => 'description'] as $col => $want) {
            $this->assertEquals($want, $s->$col, $col);
        }
        $this->assertSame($repo, (int) $s->repository_id);

        $form = $this->formFromHtml($this->get("/ingest/configure/$id")->assertOk()->assertSee('Edit Ingest Configuration')->getContent(), 'ingest/configure', 'QA', true)['fields'];
        foreach (['repository_id' => (string) $repo, 'title' => 'Tick session', 'sector' => 'library', 'standard' => 'mods', 'publication_status' => 'published', 'parent_placement' => 'new',
            'new_parent_title' => 'Tick parent', 'new_parent_level' => 'Series', 'derivative_thumbnails' => '', 'derivative_reference' => '1', 'process_normalize' => '1'] as $k => $want) {
            $this->assertSame($want, $form[$k], $k);
        }
        $this->get('/ingest/configure')->assertOk()->assertSee('<h1>New Ingest</h1>', false);
    }

    public function test_every_processing_option_is_offered_when_enabled_and_saved(): void
    {
        $boxes = ['ocr', 'ner', 'summarize', 'spellcheck', 'format_id', 'face_detect', 'translate', 'virus_scan'];
        foreach ($boxes as $b) {
            DB::table('ahg_settings')->updateOrInsert(['setting_key' => 'ingest_'.$b], ['setting_value' => 'true', 'setting_group' => 'ingest']);
        }
        \AhgCore\Services\AhgSettingsService::clearCache();
        $admin = $this->admin();
        $html = $this->actingAs($admin)->get('/ingest/configure')->getContent();
        foreach ([...$boxes, 'normalize'] as $b) {
            $this->assertStringContainsString('name="process_'.$b.'"', $html);
        }
        $id = $this->configure($admin, ['process_virus_scan' => '1']);
        foreach ($boxes as $b) {
            $this->assertEquals(1, DB::table('ingest_session')->where('id', $id)->value('process_'.$b), $b);
        }
        $off = array_fill_keys(array_map(fn ($b) => 'process_'.$b, $boxes), false);
        $this->configure($admin, $off, $id);
        foreach ($boxes as $b) {
            $this->assertEquals(0, DB::table('ingest_session')->where('id', $id)->value('process_'.$b), $b);
        }
    }

    public function test_existing_parent_must_be_picked_and_holds_the_records(): void
    {
        $admin = $this->admin();
        $parent = \AhgInformationObjectManage\Services\InformationObjectService::create(['title' => 'Tick fonds'], 'en');
        $this->actingAs($admin)->post('/ingest/configure', ['title' => 'x', 'parent_placement' => 'existing', 'parent_id' => ''])->assertSessionHasErrors('parent_id');

        $id = $this->configure($admin, ['parent_placement' => 'existing', 'parent_id' => $parent]);
        $this->get("/ingest/configure/$id")->assertSee('value="Tick fonds"', false);
        $this->uploadAndMap($id, ['ingest_file' => $this->csv([['title'], ['Child one']])]);
        $row = $this->commit($id)[0];
        $this->assertSame($parent, $this->parentOf($row->created_atom_id));
    }

    public function test_csv_columns_all_reach_the_record(): void
    {
        $admin = $this->admin();
        $repo = $this->repository();

        $row = ['identifier' => 'TK-1', 'title' => 'Tick letters', 'alternateTitle' => 'Letters', 'levelOfDescription' => 'series', 'creationDates' => 'c. 1950',
            'creationDatesStart' => '1949', 'creationDatesEnd' => '1951-06', 'extentAndMedium' => '3 boxes', 'creators' => 'Tick Author|Tick Second',
            'biographicalHistory' => 'Born in 1900.', 'repository' => 'Tick repository', 'archivalHistory' => 'Kept at home', 'acquisition' => 'Gift',
            'scopeAndContent' => 'Letters home', 'appraisal' => 'Keep', 'accruals' => 'None', 'arrangement' => 'By date', 'accessConditions' => 'Open',
            'reproductionConditions' => 'Ask', 'language' => 'en|af', 'languageNote' => 'Mostly English', 'physicalCharacteristics' => 'Fragile',
            'findingAids' => 'List', 'locationOfOriginals' => 'Here', 'locationOfCopies' => 'There', 'relatedUnitsOfDescription' => 'TK-2',
            'publicationNote' => 'In a book', 'generalNote' => 'A note', 'subjects' => 'Tick subject A|Tick subject B', 'places' => 'Tick place',
            'names' => 'Tick Name', 'genres' => 'Tick genre', 'descriptionIdentifier' => 'DI-1', 'rules' => 'ISAD', 'sources' => 'S', 'revisionHistory' => 'R',
            'alternativeIdentifiers' => 'OLD-1', 'alternativeIdentifierLabels' => 'Old number', 'physicalObjectName' => 'Tick box 7', 'physicalObjectLocation' => 'Shelf 2',
            'publicationStatus' => 'Published'];
        $id = $this->configure($admin);
        $this->uploadAndMap($id, ['ingest_file' => $this->csv([array_keys($row), array_values($row)])]);
        $this->assertSame(0, DB::table('ingest_mapping')->where('session_id', $id)->whereNull('target_field')->count(), 'every template heading maps itself');
        $io = (int) $this->commit($id)[0]->created_atom_id;
        $this->assertSame('[]', $this->jobErrors($id));

        $rec = DB::table('information_object')->find($io);
        $this->assertSame('TK-1', $rec->identifier);
        $this->assertSame('DI-1', $rec->description_identifier);
        $this->assertSame($repo, (int) $rec->repository_id);
        $this->assertSame('Series', DB::table('term_i18n')->where('id', $rec->level_of_description_id)->where('culture', 'en')->value('name'));
        $i18n = $this->i18n($io);
        foreach (['title' => 'Tick letters', 'alternate_title' => 'Letters', 'extent_and_medium' => '3 boxes', 'archival_history' => 'Kept at home', 'acquisition' => 'Gift',
            'scope_and_content' => 'Letters home', 'appraisal' => 'Keep', 'accruals' => 'None', 'arrangement' => 'By date', 'access_conditions' => 'Open',
            'reproduction_conditions' => 'Ask', 'physical_characteristics' => 'Fragile', 'finding_aids' => 'List', 'location_of_originals' => 'Here',
            'location_of_copies' => 'There', 'related_units_of_description' => 'TK-2', 'rules' => 'ISAD', 'sources' => 'S', 'revision_history' => 'R'] as $col => $want) {
            $this->assertSame($want, $i18n->$col, $col);
        }
        $terms = DB::table('object_term_relation as r')->join('term_i18n as t', 't.id', '=', 'r.term_id')->where('r.object_id', $io)->where('t.culture', 'en')->pluck('t.name')->sort()->values()->all();
        $this->assertSame(['Tick genre', 'Tick place', 'Tick subject A', 'Tick subject B'], $terms);
        $this->assertSame('Tick Name', DB::table('relation as r')->join('actor_i18n as a', 'a.id', '=', 'r.object_id')->where('r.subject_id', $io)->where('r.type_id', 161)->value('a.authorized_form_of_name'));
        $events = DB::table('event as e')->leftJoin('actor_i18n as a', 'a.id', '=', 'e.actor_id')->where('e.object_id', $io)->orderBy('e.id')->get(['e.start_date', 'e.end_date', 'a.authorized_form_of_name as n', 'a.history']);
        $this->assertSame(['Tick Author', 'Tick Second'], $events->pluck('n')->all());
        $this->assertSame(['1949-01-01', '1951-06-30', 'Born in 1900.'], [$events[0]->start_date, $events[0]->end_date, $events[0]->history]);
        $notes = DB::table('note as n')->join('note_i18n as i', 'i.id', '=', 'n.id')->where('n.object_id', $io)->pluck('i.content')->sort()->values()->all();
        $this->assertSame(['A note', 'In a book', 'Mostly English'], $notes);
        $this->assertSame(['en', 'af'], unserialize(DB::table('property as p')->join('property_i18n as i', 'i.id', '=', 'p.id')->where('p.object_id', $io)->where('p.name', 'language')->value('i.value')));
        $this->assertSame('OLD-1', DB::table('property as p')->join('property_i18n as i', 'i.id', '=', 'p.id')->where('p.object_id', $io)->where('p.name', 'alternativeIdentifiers')->where('p.scope', 'Old number')->value('i.value'));
        $this->assertSame('Tick box 7', DB::table('relation as r')->join('physical_object_i18n as b', 'b.id', '=', 'r.subject_id')->where('r.object_id', $io)->where('r.type_id', 147)->value('b.name'));
        $this->assertSame(160, (int) DB::table('status')->where('object_id', $io)->where('type_id', 158)->value('status_id'));
        // the record page shows them
        $slug = DB::table('slug')->where('object_id', $io)->value('slug');
        $this->get('/'.$slug)->assertOk()->assertSee('Tick subject A')->assertSee('Tick box 7')->assertSee('OLD-1')->assertSee('Tick repository');
        $this->get("/ingest/$id/commit")->assertOk()->assertSee('Ingest Completed')->assertSee('/'.$slug, false);
    }

    public function test_map_step_saves_target_default_transform_and_ignore(): void
    {
        $id = $this->configure($this->admin());
        $this->post("/ingest/$id/upload", ['ingest_file' => $this->csv([['Heading X', 'Remarks', 'Secret', 'Place'], [' quiet river ', '', 'do not import', 'Paarl']])]);
        $m = DB::table('ingest_mapping')->where('session_id', $id)->pluck('id', 'source_column');
        $this->get("/ingest/$id/map")->assertOk()->assertSee('Target field for Heading X')->assertSee('Title Case');
        $this->post("/ingest/$id/map", ['form_action' => 'save', 'do_match_strategy' => 'title',
            'target_field' => [$m['Heading X'] => 'title', $m['Remarks'] => 'generalNote', $m['Secret'] => 'scopeAndContent', $m['Place'] => 'places'],
            'default_value' => [$m['Remarks'] => 'No remarks'], 'transform' => [$m['Heading X'] => 'titlecase'], 'is_ignored' => [$m['Secret'] => '1']])
            ->assertRedirect("/ingest/$id/validate");
        $form = $this->formFromHtml(str_replace('load_profile', 'x', $this->get("/ingest/$id/map")->getContent()), "ingest/$id/map", 'QA', true);
        $html = $this->get("/ingest/$id/map")->getContent();
        $this->assertStringContainsString('value="No remarks"', $html);
        $this->assertMatchesRegularExpression('#name="is_ignored\['.$m['Secret'].'\]"[^>]*checked#s', $html);
        $this->assertMatchesRegularExpression('#value="title" selected>#', $html);
        $io = (int) $this->commit($id)[0]->created_atom_id;
        $this->assertSame('Quiet River', trim($this->i18n($io)->title));
        $this->assertNull($this->i18n($io)->scope_and_content);
        $this->assertSame('No remarks', DB::table('note as n')->join('note_i18n as i', 'i.id', '=', 'n.id')->where('n.object_id', $io)->value('i.content'));
        $this->assertNotEmpty($form['fields']);
    }

    public function test_saved_mapping_profile_is_loaded(): void
    {
        $profile = DB::table('atom_data_mapping')->insertGetId(['name' => 'Tick profile', 'target_type' => 'archives', 'created_at' => now(), 'updated_at' => now(),
            'field_mappings' => json_encode(['fields' => [['source_field' => 'WERKTITEL', 'atom_field' => 'title', 'include' => true, 'constant_value' => ''],
                ['source_field' => 'PLEK', 'atom_field' => 'placeAccessPoints', 'include' => true, 'constant_value' => 'Onbekend'],
                ['source_field' => 'XX', 'atom_field' => 'title', 'include' => false]]])]);
        $id = $this->configure($this->admin());
        $this->post("/ingest/$id/upload", ['ingest_file' => $this->csv([['WERKTITEL', 'PLEK', 'XX'], ['Die Oewer', '', 'z']])]);
        $this->get("/ingest/$id/map")->assertSee('Tick profile');
        $this->post("/ingest/$id/map", ['form_action' => 'load_profile', 'mapping_profile_id' => $profile])->assertRedirect("/ingest/$id/map")->assertSessionHas('success');
        $got = DB::table('ingest_mapping')->where('session_id', $id)->get()->keyBy('source_column');
        $this->assertSame(['title', 'places', null], [$got['WERKTITEL']->target_field, $got['PLEK']->target_field, $got['XX']->target_field]);
        $this->assertSame('Onbekend', $got['PLEK']->default_value);
    }

    public function test_hierarchy_from_the_file_works_in_any_row_order_and_a_loop_is_refused(): void
    {
        $id = $this->configure($this->admin(), ['parent_placement' => 'csv_hierarchy']);
        $this->uploadAndMap($id, ['ingest_file' => $this->csv([['legacyId', 'parentId', 'title', 'levelOfDescription'],
            ['3', '2', 'Letter', 'Item'], ['2', '1', 'Correspondence', 'Series'], ['1', '', 'Papers', 'Fonds'], ['8', '9', 'Loop A', 'Item'], ['9', '8', 'Loop B', 'Item']])]);
        $this->get("/ingest/$id/validate")->assertOk()->assertSee('lead back to the row itself');
        $this->get("/ingest/$id/preview")->assertOk()->assertSee('Show or hide what is under Papers')->assertSee('tree-toggle', false);
        $rows = $this->commit($id);
        $this->assertSame((int) $rows[1]->created_atom_id, $this->parentOf($rows[0]->created_atom_id));
        $this->assertSame((int) $rows[2]->created_atom_id, $this->parentOf($rows[1]->created_atom_id));
        $this->assertSame(1, $this->parentOf($rows[2]->created_atom_id));
        $this->assertNull($rows[3]->created_atom_id);
    }

    public function test_validate_fix_exclude_include_and_second_commit(): void
    {
        $id = $this->configure($this->admin());
        $this->uploadAndMap($id, ['ingest_file' => $this->csv([['title', 'levelOfDescription', 'creationDatesStart'],
            ['Good', 'Item', '1900'], ['Bad level', 'Nonsense', '1900'], ['Bad date', 'Item', 'last week'], ['Skip me', 'Item', '']])]);
        $html = $this->get("/ingest/$id/validate")->assertOk()->assertSee('Unknown level of description')->getContent();
        $this->assertStringContainsString('data-field="levelOfDescription" data-label="Level of description" data-value="Nonsense"', $html);
        $this->assertStringContainsString('Commit (2 rows)', $html);

        $this->post("/ingest/$id/validate", ['form_action' => 'exclude', 'row_number' => 4])->assertRedirect();
        $this->get("/ingest/$id/validate")->assertSee('Rows left out')->assertSee('Commit (1 rows)');
        $this->post("/ingest/$id/validate", ['form_action' => 'include', 'row_number' => 4])->assertRedirect();
        $this->get("/ingest/$id/validate")->assertDontSee('Rows left out')->assertSee('Commit (2 rows)');
        $this->post("/ingest/$id/validate", ['form_action' => 'exclude', 'row_number' => 4]);

        // commit the good row first, then fix the others and commit again
        $this->post("/ingest/$id/validate", ['form_action' => 'commit'])->assertRedirect("/ingest/$id/commit");
        $this->post("/ingest/$id/commit")->assertRedirect("/ingest/$id/commit");
        $this->get("/ingest/$id/commit")->assertSee('2 rows have a problem and were not imported.');
        $this->post("/ingest/$id/validate", ['form_action' => 'fix', 'row_number' => 2, 'field_name' => 'levelOfDescription', 'field_value' => 'File'])->assertSessionHas('success');
        $this->post("/ingest/$id/validate", ['form_action' => 'fix', 'row_number' => 3, 'field_name' => 'creationDatesStart', 'field_value' => '1931-04'])->assertSessionHas('success');
        $this->get("/ingest/$id/validate")->assertSee('All rows passed validation.');
        $this->get("/ingest/$id/commit")->assertSee('Start Commit');
        $this->post("/ingest/$id/commit");
        $rows = $this->rows($id);
        $this->assertNotNull($rows[0]->created_atom_id);
        $this->assertNotNull($rows[1]->created_atom_id);
        $this->assertSame('1931-04-01', DB::table('event')->where('object_id', $rows[2]->created_atom_id)->value('start_date'));
        $this->assertNull($rows[3]->created_atom_id);
        $this->assertSame(3, $rows->pluck('created_atom_id')->filter()->unique()->count());

        // finished: a report that cannot be changed
        $this->post("/ingest/$id/commit")->assertSessionHas('error');
        $this->post("/ingest/$id/map", ['form_action' => 'save'])->assertRedirect("/ingest/$id/commit");
        $this->assertSame(3, $this->rows($id)->pluck('created_atom_id')->filter()->unique()->count());
    }

    public function test_create_records_off_only_checks(): void
    {
        $id = $this->configure($this->admin(), ['output_create_records' => false]);
        $this->uploadAndMap($id, ['ingest_file' => $this->csv([['title'], ['Only checked']])]);
        $this->get("/ingest/$id/validate");
        $this->get("/ingest/$id/preview")->assertSee('this import is only checked');
        $this->post("/ingest/$id/commit")->assertSessionHas('success');
        $this->assertNull($this->rows($id)[0]->created_atom_id);
        $this->assertSame(0, DB::table('information_object_i18n')->where('title', 'Only checked')->count());
        $this->configure($this->actingAsUser($id), ['output_create_records' => '1'], $id);
        $this->post("/ingest/$id/commit");
        $this->assertNotNull($this->rows($id)[0]->created_atom_id);
    }

    private function actingAsUser(int $sessionId): User
    {
        return User::findOrFail((int) DB::table('ingest_session')->where('id', $sessionId)->value('user_id'));
    }

    public function test_zip_with_files_makes_records_with_images_packages_and_publication(): void
    {
        $this->png($this->root.'/pic.png');
        $zip = new \ZipArchive;
        $zip->open($this->root.'/batch.zip', \ZipArchive::CREATE);
        $zip->addFromString('list.csv', "title,file\nWith picture,photos/pic.png\nMissing picture,photos/none.png\n");
        $zip->addFile($this->root.'/pic.png', 'photos/pic.png');
        $zip->close();
        $id = $this->configure($this->admin(), ['publication_status' => 'published', 'output_generate_sip' => '1', 'output_generate_aip' => '1', 'output_generate_dip' => '1']);
        $this->uploadAndMap($id, ['ingest_file' => new UploadedFile($this->root.'/batch.zip', 'batch.zip', null, null, true)]);
        $this->get("/ingest/$id/validate")->assertSee('none.png')->assertSee('Warning');
        $this->get("/ingest/$id/preview")->assertSee('SIP Package')->assertSee('AIP Package')->assertSee('DIP Package')->assertSee('1 objects');
        $rows = $this->commit($id);
        $io = (int) $rows[0]->created_atom_id;
        $this->assertSame(160, (int) DB::table('status')->where('object_id', $io)->where('type_id', 158)->value('status_id'));
        $master = DB::table('digital_object')->where('object_id', $io)->whereNull('parent_id')->first();
        $this->assertFileExists($this->root.'/uploads/r/'.$io.'/'.$master->name);
        $usages = DB::table('digital_object')->where('parent_id', $master->id)->pluck('usage_id')->map(fn ($v) => (int) $v)->sort()->values()->all();
        $this->assertSame([141, 142], $usages, 'reference image and thumbnail');
        $this->assertNotNull($rows[1]->created_atom_id);
        $this->assertNull($rows[1]->created_do_id);
        $this->assertStringContainsString('none.png', $this->jobErrors($id));
        $job = DB::table('ingest_job')->where('session_id', $id)->first();
        $this->assertNotNull($job->sip_package_id, $this->jobErrors($id));
        $this->assertNotNull($job->aip_package_id);
        $this->assertNotNull($job->dip_package_id);
        $this->get("/ingest/$id/commit")->assertOk()->assertSee('Ingest Completed with Errors')->assertSee('none.png')->assertSee('AIP (Archival Information Package) generated');
    }

    public function test_derivative_boxes_off_make_none(): void
    {
        $this->png($this->root.'/uploads/batch/one.png');
        $id = $this->configure($this->admin(), ['derivative_thumbnails' => false, 'derivative_reference' => false]);
        $this->post("/ingest/$id/upload", ['directory_path' => $this->root.'/uploads/batch'])->assertRedirect("/ingest/$id/map");
        $this->post("/ingest/$id/map", ['metadata' => ['title' => '']]);
        $row = $this->commit($id)[0];
        $this->assertSame(0, DB::table('digital_object')->where('parent_id', $row->created_do_id)->count());
        $this->assertFileExists($this->root.'/uploads/batch/one.png', 'a server folder keeps its files');
    }

    public function test_folder_upload_with_shared_details_counter_and_source(): void
    {
        $this->png($this->root.'/a_first.png');
        $this->png($this->root.'/b_second.png');
        $id = $this->configure($this->admin());
        $this->post("/ingest/$id/upload", ['folder_provenance' => 'Given by the Tick family', 'folder_files' => [
            new UploadedFile($this->root.'/a_first.png', 'a_first.png', null, null, true), new UploadedFile($this->root.'/b_second.png', 'b_second.png', null, null, true)]])
            ->assertRedirect("/ingest/$id/map");
        $html = $this->get("/ingest/$id/map")->assertOk()->assertSee('2 files found')->getContent();
        $form = $this->formFromHtml($html, "ingest/$id/map");
        foreach (['_enable_counter', '_counter_prefix', '_counter_start', '_counter_padding', 'title', 'levelOfDescription', 'subjects'] as $f) {
            $this->assertArrayHasKey("metadata[$f]", $form['fields']);
        }
        $post = ['_enable_counter' => '1', '_counter_prefix' => 'TF-', '_counter_start' => '7', '_counter_padding' => '3', 'title' => 'Album',
            'levelOfDescription' => 'File', 'subjects' => 'Tick family', 'scopeAndContent' => 'Family album'];
        $this->post("/ingest/$id/map", ['metadata' => $post])->assertRedirect("/ingest/$id/validate");
        $again = $this->formFromHtml($this->get("/ingest/$id/map")->getContent(), "ingest/$id/map", 'QA', true)['fields'];
        foreach ($post as $k => $v) {
            $this->assertSame($v, $again["metadata[$k]"], $k);
        }
        $this->post("/ingest/$id/map", ['metadata' => $post]); // saving twice does not double the title
        $rows = $this->commit($id);
        foreach ([['TF-007', 'Album - A first'], ['TF-008', 'Album - B second']] as $i => [$number, $title]) {
            $io = (int) $rows[$i]->created_atom_id;
            $this->assertSame($number, DB::table('information_object')->where('id', $io)->value('identifier'));
            $this->assertSame($title, $this->i18n($io)->title);
            $this->assertSame('Family album', $this->i18n($io)->scope_and_content);
            $this->assertNotNull($rows[$i]->created_do_id);
            $this->assertSame('Given by the Tick family', DB::table('provenance_entry')->where('information_object_id', $io)->value('owner_name'));
        }
    }

    public function test_server_folder_rules(): void
    {
        $admin = $this->admin();
        $id = $this->configure($admin);
        $this->get("/ingest/$id/upload")->assertSee('name="directory_path"', false);
        file_put_contents($this->root.'/elsewhere/secret.txt', 'x');
        foreach (['/etc', $this->root.'/elsewhere', $this->root.'/uploads/r', $this->root.'/uploads', $this->root.'/storage/backups', $this->root.'/uploads/batch/../../elsewhere'] as $no) {
            $this->from("/ingest/$id/upload")->post("/ingest/$id/upload", ['directory_path' => $no])->assertRedirect("/ingest/$id/upload")->assertSessionHas('error');
        }
        $this->assertSame(0, DB::table('ingest_file')->where('session_id', $id)->count());

        // an editor has no server folder until one is named in the configuration
        $editor = $this->editor();
        $mine = $this->configure($editor);
        $this->get("/ingest/$mine/upload")->assertOk()->assertDontSee('name="directory_path"', false);
        file_put_contents($this->root.'/uploads/batch/x.txt', 'hello');
        $this->post("/ingest/$mine/upload", ['directory_path' => $this->root.'/uploads/batch'])->assertSessionHas('error');
        config(['heratio.ingest.source_dirs' => [$this->root.'/elsewhere']]);
        $this->post("/ingest/$mine/upload", ['directory_path' => $this->root.'/elsewhere'])->assertRedirect("/ingest/$mine/map");
    }

    public function test_a_row_cannot_name_a_file_outside_the_allowed_folders(): void
    {
        mkdir($this->root.'/uploads/r/55');
        file_put_contents($this->root.'/uploads/r/55/master.txt', 'someone else');
        file_put_contents($this->root.'/uploads/batch/ok.txt', 'fine');
        $rows = [['title', 'digitalObjectPath'], ['Password', '/etc/passwd'], ['Other record', $this->root.'/uploads/r/55/master.txt'], ['Fine', $this->root.'/uploads/batch/ok.txt']];
        $id = $this->configure($this->admin());
        $this->uploadAndMap($id, ['ingest_file' => $this->csv($rows)]);
        $done = $this->commit($id);
        $this->assertNull($done[0]->created_do_id);
        $this->assertNull($done[1]->created_do_id);
        $this->assertNotNull($done[2]->created_do_id);
        $this->assertFileExists($this->root.'/uploads/r/55/master.txt');
        $this->assertFileExists($this->root.'/uploads/batch/ok.txt');
        $this->assertStringContainsString('passwd was not found in a folder', $this->jobErrors($id));

        $mine = $this->configure($this->editor());
        $this->uploadAndMap($mine, ['ingest_file' => $this->csv([$rows[0], $rows[3]])]);
        $this->assertNull($this->commit($mine)[0]->created_do_id, 'the uploads folder is for administrators');
    }

    public function test_another_users_session_is_closed(): void
    {
        $owner = $this->importer();
        $id = $this->configure($owner, ['title' => 'Private batch']);
        $other = $this->importer();
        $this->actingAs($other);
        foreach (["/ingest/configure/$id", "/ingest/$id/upload", "/ingest/$id/map", "/ingest/$id/validate", "/ingest/$id/preview", "/ingest/$id/commit", "/ingest/$id/chunk/status?upload_id=a", "/ingest/$id/sharepoint/browse?op=sites"] as $url) {
            $this->get($url)->assertNotFound();
        }
        foreach (["/ingest/configure/$id", "/ingest/$id/upload", "/ingest/$id/map", "/ingest/$id/validate", "/ingest/$id/preview", "/ingest/$id/commit", "/ingest/$id/cancel", "/ingest/$id/chunk", "/ingest/$id/chunk/complete", "/ingest/$id/chunk/abort", "/ingest/$id/sharepoint/import"] as $url) {
            $this->post($url)->assertNotFound();
        }
        $this->get('/ingest')->assertOk()->assertDontSee('Private batch');
        $this->get('/ingest/configure/99999999')->assertNotFound();
        $this->actingAs($owner)->get('/ingest')->assertSee('Private batch');
        $this->actingAs($this->admin())->get("/ingest/$id/upload")->assertOk();
    }

    public function test_cancel_and_resume_from_the_list(): void
    {
        $admin = $this->admin();
        $id = $this->configure($admin, ['title' => '']);
        DB::table('ingest_session')->where('id', $id)->update(['status' => 'commit']);
        $html = $this->get('/ingest')->assertOk()->assertSee('Untitled session')->getContent();
        $this->assertStringContainsString("/ingest/$id/commit", $html);
        $this->assertStringContainsString("/ingest/$id/cancel", $html);
        $this->post("/ingest/$id/cancel")->assertRedirect('/ingest')->assertSessionHas('success');
        $this->assertSame('cancelled', DB::table('ingest_session')->where('id', $id)->value('status'));
        $this->assertStringNotContainsString("/ingest/$id/cancel", $this->get('/ingest')->getContent());
    }

    public function test_accessions_become_accessions(): void
    {
        $this->png($this->root.'/uploads/batch/form.png');
        $id = $this->configure($this->admin(), ['entity_type' => 'accession']);
        $term = fn (int $tax) => (string) DB::table('term')->join('term_i18n', 'term_i18n.id', '=', 'term.id')->where('taxonomy_id', $tax)->where('culture', 'en')->orderBy('term.id')->value('name');
        $n = 'TA-'.uniqid();
        $row = ['Accession number' => $n, 'Title' => 'Tick gift', 'Date received' => '2024-03', 'Acquisition type' => $term(63), 'Source' => 'A friend', 'Location' => 'Room 1',
            'Resource type' => $term(62), 'archivalHistory' => 'At home', 'scopeAndContent' => 'Papers', 'appraisal' => 'Keep', 'physicalCharacteristics' => 'Good',
            'receivedExtentUnits' => '2 boxes', 'processingStatus' => $term(65), 'processingPriority' => $term(64), 'processingNotes' => 'Soon',
            'Donor name' => 'Tick Donor', 'donorEmail' => 'donor@example.test', 'donorCity' => 'Paarl', 'alternativeIdentifiers' => 'ALT-9',
            'physicalObjectName' => 'Tick accession box', 'File' => $this->root.'/uploads/batch/form.png'];
        $this->uploadAndMap($id, ['ingest_file' => $this->csv([array_keys($row), array_values($row), [$n, 'Same number'], ['', 'No number']])]);
        $this->assertSame(0, DB::table('ingest_mapping')->where('session_id', $id)->whereNull('target_field')->count());
        $this->get("/ingest/$id/validate")->assertSee('is also on row 1');
        $rows = $this->commit($id);
        $a = DB::table('accession')->find($rows[0]->created_accession_id);
        $this->assertSame([$n, '2024-03-01'], [$a->identifier, $a->date]);
        foreach (['acquisition_type_id', 'resource_type_id', 'processing_status_id', 'processing_priority_id'] as $c) {
            $this->assertNotNull($a->$c, $c);
        }
        $i = DB::table('accession_i18n')->where('id', $a->id)->first();
        $this->assertSame(['Tick gift', 'A friend', 'Room 1', 'At home', 'Papers', 'Keep', 'Good', '2 boxes', 'Soon'], [$i->title, $i->source_of_acquisition, $i->location_information,
            $i->archival_history, $i->scope_and_content, $i->appraisal, $i->physical_characteristics, $i->received_extent_units, $i->processing_notes]);
        $this->assertNull($rows[0]->created_atom_id);
        $this->assertSame(0, DB::table('information_object_i18n')->where('title', 'Tick gift')->count());
        $this->assertNull($rows[1]->created_accession_id);
        $this->assertNotEmpty(DB::table('accession')->where('id', $rows[2]->created_accession_id)->value('identifier'));
        $this->assertSame(1, DB::table('accession_attachment')->where('accession_id', $a->id)->count());
        $slug = DB::table('slug')->where('object_id', $a->id)->value('slug');
        $this->get(route('accession.show', $slug))->assertOk()->assertSee('Tick Donor')->assertSee('ALT-9')->assertSee('Tick accession box');
        $this->get("/ingest/$id/commit")->assertSee(route('accession.show', $slug), false);
    }

    public function test_ead_in_an_xml_file_keeps_its_levels_and_nesting(): void
    {
        $ead = '<?xml version="1.0"?><ead xmlns="urn:isbn:1-931666-22-9"><eadheader/><archdesc level="fonds"><did><unitid>E1</unitid><unittitle>Tick <emph>papers</emph></unittitle><unitdate>1901-1910</unitdate><physdesc><extent>4 boxes</extent></physdesc></did>'
            .'<scopecontent><head>Scope</head><p>First.</p><p>Second.</p></scopecontent><dsc><c01 level="series"><did><unittitle>Letters</unittitle></did><c02 level="item"><did><unittitle>One letter</unittitle></did></c02></c01></dsc></archdesc></ead>';
        $id = $this->configure($this->admin(), ['parent_placement' => 'csv_hierarchy']);
        $this->uploadAndMap($id, ['ingest_file' => UploadedFile::fake()->createWithContent('finding-aid.xml', $ead)]);
        $rows = $this->commit($id);
        $this->assertSame(['Tick papers', 'Letters', 'One letter'], $rows->pluck('title')->all());
        $top = (int) $rows[0]->created_atom_id;
        $this->assertSame("First.\nSecond.", $this->i18n($top)->scope_and_content);
        $this->assertSame('4 boxes', $this->i18n($top)->extent_and_medium);
        $this->assertSame('E1', DB::table('information_object')->where('id', $top)->value('identifier'));
        $this->assertSame($top, $this->parentOf($rows[1]->created_atom_id));
        $this->assertSame((int) $rows[1]->created_atom_id, $this->parentOf($rows[2]->created_atom_id));
    }

    public function test_a_file_that_cannot_be_read_is_said_on_the_upload_step(): void
    {
        $id = $this->configure($this->admin());
        $from = fn () => $this->from("/ingest/$id/upload");
        $from()->post("/ingest/$id/upload", ['ingest_file' => UploadedFile::fake()->createWithContent('bad.xml', '<a><b>')])->assertRedirect("/ingest/$id/upload")->assertSessionHas('error', 'Nothing was imported: The file is not valid XML.');
        $from()->post("/ingest/$id/upload", ['ingest_file' => UploadedFile::fake()->createWithContent('bad.zip', 'not a zip')])->assertSessionHas('error', 'Nothing was imported: The file is not a valid ZIP file.');
        $from()->post("/ingest/$id/upload", ['ingest_file' => UploadedFile::fake()->createWithContent('x.pdf', 'pdf')])->assertSessionHas('error');
        $from()->post("/ingest/$id/upload", ['ingest_file' => $this->csv([['title']])])->assertSessionHas('error');
        $from()->post("/ingest/$id/upload", [])->assertSessionHas('error');
        $html = $this->get("/ingest/$id/upload")->assertOk()->assertSee('The file is not valid XML.')->getContent();
        $this->assertStringNotContainsString($this->root, $html);
    }

    public function test_spreadsheet_and_sector_rows_still_become_objects(): void
    {
        $file = $this->actingAs($this->admin())->get('/ingest/template/museum?format=xlsx')->assertOk()->baseResponse->getFile()->getPathname();
        $book = \PhpOffice\PhpSpreadsheet\IOFactory::load($file);
        $heads = $book->getSheet(0)->rangeToArray('A1:Z1')[0];
        $n = 'TM-'.uniqid();
        foreach (['Object number' => $n, 'Title' => 'Tick bowl', 'Object name' => 'Bowl', 'Artist / creator' => 'Tick Potter', 'Medium' => 'Clay'] as $h => $v) {
            $book->getSheet(0)->setCellValue([array_search($h, $heads, true) + 1, 2], $v);
        }
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($this->root.'/m.xlsx');
        $id = $this->configure($this->admin(), ['sector' => 'museum', 'standard' => 'spectrum', 'parent_placement' => 'new', 'new_parent_title' => 'Tick collection', 'new_parent_level' => 'Collection']);
        $this->uploadAndMap($id, ['ingest_file' => new UploadedFile($this->root.'/m.xlsx', 'm.xlsx', null, null, true)]);
        $io = (int) $this->commit($id)[0]->created_atom_id;
        $this->assertSame('museum', DB::table('display_object_config')->where('object_id', $io)->value('object_type'));
        $this->assertSame('Tick collection', $this->i18n($this->parentOf($io))->title);
    }

    public function test_resumable_upload(): void
    {
        $this->png($this->root.'/big.png');
        $bytes = file_get_contents($this->root.'/big.png');
        $id = $this->configure($this->admin());
        $half = intdiv(strlen($bytes), 2);
        foreach ([substr($bytes, 0, $half), substr($bytes, $half)] as $i => $part) {
            if ($i === 1) {
                $this->getJson("/ingest/$id/chunk/status?upload_id=abc")->assertOk()->assertJson(['ok' => true, 'received' => [0]]);
                $this->postJson("/ingest/$id/chunk/complete", ['upload_id' => 'abc', 'file_name' => 'big.png', 'total_chunks' => 2])->assertStatus(409);
            }
            $this->post("/ingest/$id/chunk", ['upload_id' => 'abc', 'chunk_index' => $i, 'total_chunks' => 2, 'chunk' => UploadedFile::fake()->createWithContent('p', $part)])->assertOk()->assertJson(['received' => $i]);
        }
        $r = $this->postJson("/ingest/$id/chunk/complete", ['upload_id' => 'abc', 'file_name' => 'big.png', 'total_chunks' => 2])->assertOk()->json();
        $do = DB::table('digital_object')->find($r['do_id']);
        $this->assertSame(hash('sha256', $bytes), $do->checksum);
        $this->assertSame(2, DB::table('digital_object')->where('parent_id', $do->id)->count());
        $this->assertSame('big', $this->i18n($r['io_id'])->title);
        $this->assertNotEmpty($r['url']);
        $this->assertStringContainsString(hash('sha256', $bytes), (string) DB::table('preservation_event')->where('information_object_id', $r['io_id'])->where('event_type', 'like', '%resumable%')->value('event_outcome_detail'));
        $this->post("/ingest/$id/chunk", ['upload_id' => 'zzz', 'chunk_index' => 0, 'total_chunks' => 2, 'chunk' => UploadedFile::fake()->createWithContent('p', 'x')]);
        $this->postJson("/ingest/$id/chunk/abort", ['upload_id' => 'zzz'])->assertOk();
        $this->getJson("/ingest/$id/chunk/status?upload_id=zzz")->assertJson(['received' => []]);
    }

    public function test_sharepoint_files_reach_the_records_and_the_settings_stay(): void
    {
        $browser = new class {
            public function listSites($t, $s = null) { return [['id' => 's1', 'displayName' => 'Tick site']]; }
            public function listDrives($t, $s) { return [['id' => 'drv', 'name' => 'Docs']]; }
            public function listChildren($t, $d, $i) { return [['id' => 'ITEM1', 'name' => 'plan.txt', 'isFolder' => false, 'size' => 4]]; }
            public function getMetadata($t, $d, $i, $f) { return ['name' => 'plan.txt', 'size' => 4, 'mimeType' => 'text/plain', '_raw' => ['listItem' => ['fields' => ['Title' => 'Site plan', 'Unit' => 'Works']]]]; }
            public function downloadItem($t, $d, $i, $dest) { file_put_contents($dest, 'plan'); }
        };
        $this->app->instance(\AhgSharePoint\Services\SharePointBrowserService::class, $browser);
        $tenant = DB::table('sharepoint_tenant')->insertGetId(['name' => 'Tick tenant', 'tenant_id' => 'tick-'.uniqid(), 'client_id' => 'x', 'client_secret_ref' => 'x', 'webhook_client_state' => 'x', 'status' => 'active']);
        $id = $this->configure($this->admin(), ['title' => 'From SharePoint', 'publication_status' => 'published']);
        $html = $this->get("/ingest/$id/upload")->assertOk()->assertSee('Tick tenant')->getContent();
        foreach (['sp_tenant_id', 'sp_drive_id', 'sp_drive_name', 'sp_site_id'] as $f) {
            $this->assertStringContainsString('name="'.$f.'"', $html);
        }
        $this->getJson("/ingest/$id/sharepoint/browse?op=sites&tenant_id=$tenant")->assertOk()->assertJsonPath('sites.0.displayName', 'Tick site');
        $this->getJson("/ingest/$id/sharepoint/browse?op=children&tenant_id=$tenant&drive_id=drv")->assertOk()->assertJsonPath('items.0.name', 'plan.txt');
        $this->getJson("/ingest/$id/sharepoint/browse")->assertStatus(400);
        $this->post("/ingest/$id/sharepoint/import", ['sp_tenant_id' => $tenant, 'sp_drive_id' => 'drv', 'sp_drive_name' => 'Docs', 'sp_site_id' => 's1', 'sp_item_ids' => ['ITEM1', '../../x']])->assertRedirect("/ingest/$id/map");
        $s = DB::table('ingest_session')->find($id);
        $this->assertSame(['From SharePoint', 'sharepoint_manual'], [$s->title, $s->source]);
        $this->assertSame('published', json_decode($s->config, true)['publication_status']);
        $this->assertSame(1, $this->rows($id)->count());
        $m = DB::table('ingest_mapping')->where('session_id', $id)->pluck('id', 'source_column');
        $this->get("/ingest/$id/map")->assertOk()->assertSee('name="save_as_template"', false)->assertSee('Docs');
        $this->post("/ingest/$id/map", ['form_action' => 'save', 'save_as_template' => '1', 'target_field' => [$m['Title'] => 'title', $m['Unit'] => 'generalNote']]);
        $this->assertSame(['generalNote', 'title'], DB::table('sharepoint_mapping')->where('drive_id', $s->source_id)->whereNotNull('target_field')->pluck('target_field')->sort()->values()->all());
        $row = $this->commit($id)[0];
        $this->assertNotNull($row->created_do_id, $this->jobErrors($id));
        $this->assertSame('Site plan', $this->i18n($row->created_atom_id)->title);
    }

    public function test_templates_list_only_columns_the_import_reads(): void
    {
        $this->actingAs($this->admin());
        foreach (['archive' => [], 'accession' => ['entity_type' => 'accession'], 'gallery' => ['sector' => 'gallery', 'standard' => 'cco'], 'museum' => ['sector' => 'museum', 'standard' => 'spectrum']] as $kind => $session) {
            $r = $this->get('/ingest/template/'.$kind)->assertOk();
            $this->assertStringContainsString('ingest_template_'.$kind.'.csv', $r->headers->get('Content-Disposition'));
            $heads = str_getcsv(explode("\n", trim($r->getContent()))[0]);
            foreach ($heads as $h) {
                $this->assertNotNull(\AhgIngest\Services\IngestFields::autoMap($h, (object) $session), "$kind: $h");
            }
        }
        $html = $this->get('/ingest')->getContent();
        foreach (['archive', 'gallery', 'museum', 'accession'] as $kind) {
            $this->assertStringContainsString('/ingest/template/'.$kind, $html);
        }
    }

    public function test_progress_is_json_for_the_page_script_and_a_second_click_does_nothing(): void
    {
        $id = $this->configure($this->admin());
        $this->uploadAndMap($id, ['ingest_file' => $this->csv([['title'], ['One']])]);
        $this->get("/ingest/$id/validate");
        DB::table('ingest_job')->insert(['session_id' => $id, 'status' => 'running', 'total_rows' => 1, 'processed_rows' => 0, 'created_at' => now()]);
        $this->get("/ingest/$id/commit", ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json'])->assertOk()->assertJson(['status' => 'running', 'total_rows' => 1]);
        $this->get("/ingest/$id/commit")->assertOk()->assertSee('progress-card', false);
        $this->post("/ingest/$id/commit")->assertRedirect();
        $this->assertNull($this->rows($id)[0]->created_atom_id);
    }

    public function test_repository_list_has_one_named_entry_each(): void
    {
        $names = array_map(fn ($r) => [$r->id, $r->name], (new \AhgIngest\Services\IngestService)->getRepositories());
        $this->assertSame(count($names), count(array_unique(array_column($names, 0))));
        $this->assertNotContains(6, array_column($names, 0));
    }
}
