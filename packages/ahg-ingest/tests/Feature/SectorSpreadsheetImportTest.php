<?php

/**
 * SectorSpreadsheetImportTest - a gallery or museum spreadsheet imported
 * through the ingest wizard becomes real gallery artworks / museum objects
 * (audit I1-I4, 7 Dec 2026). Before, the commit wrote a plain description
 * with a title and identifier only: no gallery marker, no artist, medium,
 * dimensions or dates; Excel files were refused; the museum field list had
 * no title or identifier; the template's date columns never imported.
 *
 * Copyright (C) 2026 Johan Pieterse / Plain Sailing Information Systems
 * License: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Constants\TermId;
use AhgCore\Models\User;
use AhgIngest\Services\IngestCommitRunner;
use AhgIngest\Services\IngestService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class SectorSpreadsheetImportTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Staged uploads go to a temp dir, not the instance's storage/app/ingest.
        config(['ahg-ingest.upload_dir' => sys_get_temp_dir().'/zzsi-staging']);
    }

    private function admin(): User
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'zzsi-'.$id, 'email' => uniqid('zzsi-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => 100]);
        Cache::forget("acl_groups_{$id}");

        return User::findOrFail($id);
    }

    private function existingActor(string $name): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitActor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'parent_id' => 3, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => $name]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'zq-actor-'.$id]);

        return $id;
    }

    /** A spreadsheet file (xlsx or csv) in a fresh temp dir, wrapped as an upload. */
    private function upload(array $rows, string $ext): UploadedFile
    {
        $dir = sys_get_temp_dir().'/zzsi-'.uniqid();
        mkdir($dir);
        $path = $dir.'/collection.'.$ext;
        if ($ext === 'xlsx') {
            $book = new Spreadsheet;
            $book->getActiveSheet()->fromArray($rows, null, 'A1', true);
            (new Xlsx($book))->save($path);
        } else {
            $fh = fopen($path, 'w');
            fwrite($fh, "\xEF\xBB\xBF"); // as Excel saves a CSV
            foreach ($rows as $r) {
                fputcsv($fh, $r);
            }
            fclose($fh);
        }

        return new UploadedFile($path, basename($path), null, null, true);
    }

    /** Configure, upload and map through the web wizard; returns the session id. */
    private function wizard(User $user, string $sector, string $standard, UploadedFile $file, string $status = 'draft'): int
    {
        $r = $this->actingAs($user)->post('/ingest/configure', [
            'title' => 'ZZ '.$sector.' import', 'entity_type' => 'description', 'sector' => $sector, 'standard' => $standard,
            'parent_placement' => 'top_level', 'output_create_records' => 1, 'publication_status' => $status,
        ]);
        $id = (int) DB::table('ingest_session')->where('title', 'ZZ '.$sector.' import')->orderByDesc('id')->value('id');
        $r->assertRedirect(route('ingest.upload', $id));

        $this->actingAs($user)->post("/ingest/{$id}/upload", ['ingest_file' => $file])
            ->assertRedirect(route('ingest.map', ['id' => $id]));

        $maps = DB::table('ingest_mapping')->where('session_id', $id)->get();
        $this->actingAs($user)->post("/ingest/{$id}/map", [
            'form_action' => 'save',
            'target_field' => $maps->pluck('target_field', 'id')->map(fn ($v) => (string) $v)->all(),
        ])->assertRedirect(route('ingest.validate', ['id' => $id]));

        return $id;
    }

    private function commit(User $user, int $id): void
    {
        $this->actingAs($user)->post("/ingest/{$id}/commit")->assertRedirect(route('ingest.commit', $id));
    }

    private function headings(): array
    {
        return ['Accession No.', 'Title', 'Artist', 'Date', 'Earliest date', 'Latest date', 'Medium', 'Support',
            'Dimensions', 'Object type', 'Credit line', 'Location', 'Description', 'Insurance value', 'Currency'];
    }

    public function test_gallery_xlsx_of_three_artworks_becomes_gallery_records_with_every_field(): void
    {
        $user = $this->admin();
        $known = $this->existingActor('Zq Existing Painter');
        $file = $this->upload([
            $this->headings(),
            ['ZZG-001', 'Zq Harbour at Dusk', 'zq existing painter ', 'c. 1965', 1964, 1966, 'Oil on canvas', 'Canvas', '60 x 90 cm', 'Painting', 'Gift of a donor, 1990', 'Store A, rack 3', 'A harbour scene at dusk.', '150,000.00', 'USD'],
            ['ZZG-002', 'Zq Two Figures', 'Zq New Sculptor', '1972', '1972', '1972', 'Bronze', '', '40 x 20 x 15 cm', 'Sculpture', 'Purchased 2001', 'Gallery 2', 'Two standing figures.', '', ''],
            ['ZZG-003', 'Zq Study in Blue', 'Zq New Sculptor', '1975-06', '1975-06', '1975-06', 'Watercolour on paper', 'Paper', '30 x 21 cm', 'Drawing', 'Bequest, 2010', 'Print room', 'A study.', '2500', ''],
        ], 'xlsx');
        $id = $this->wizard($user, 'gallery', 'cco', $file, 'published');

        // Every heading was recognised on upload.
        $map = DB::table('ingest_mapping')->where('session_id', $id)->pluck('target_field', 'source_column')->all();
        $this->assertSame([
            'Accession No.' => 'object_number', 'Title' => 'title', 'Artist' => 'creator', 'Date' => 'creation_date_display',
            'Earliest date' => 'creation_date_earliest', 'Latest date' => 'creation_date_latest', 'Medium' => 'materials_display',
            'Support' => 'support', 'Dimensions' => 'dimensions_display', 'Object type' => 'work_type', 'Credit line' => 'credit_line',
            'Location' => 'location_within_repository', 'Description' => 'description', 'Insurance value' => 'valuation_amount',
            'Currency' => 'valuation_currency',
        ], $map);

        $this->actingAs($user)->get("/ingest/{$id}/validate")->assertOk();
        $this->assertSame(3, DB::table('ingest_row')->where('session_id', $id)->where('is_valid', 1)->count());
        $this->actingAs($user)->get("/ingest/{$id}/preview")->assertOk()->assertSee('Zq Harbour at Dusk')->assertSee('Ready');
        $this->commit($user, $id);

        $io = DB::table('information_object as io')->join('information_object_i18n as i', 'i.id', '=', 'io.id')
            ->where('io.identifier', 'ZZG-001')->first();
        $this->assertNotNull($io, 'the first row is a record');
        $this->assertSame('Zq Harbour at Dusk', $io->title);
        $this->assertSame('A harbour scene at dusk.', $io->scope_and_content);
        $this->assertSame('gallery', DB::table('display_object_config')->where('object_id', $io->id)->value('object_type'));
        $mm = DB::table('museum_metadata')->where('object_id', $io->id)->first();
        $this->assertSame('zq existing painter', $mm->creator_identity);
        $this->assertSame('zq existing painter', $mm->creator_display);
        $this->assertSame('c. 1965', $mm->creation_date_display);
        $this->assertSame('1964-01-01', $mm->creation_date_earliest);
        $this->assertSame('1966-12-31', $mm->creation_date_latest);
        $this->assertSame('Oil on canvas', $mm->materials_display);
        $this->assertSame('Oil on canvas', $mm->materials);
        $this->assertSame('Canvas', $mm->physical_appearance, 'support is kept where the editor keeps it');
        $this->assertSame('60 x 90 cm', $mm->dimensions_display);
        $this->assertSame('60 x 90 cm', $mm->dimensions);
        $this->assertSame('Painting', $mm->work_type);
        $this->assertSame('Gift of a donor, 1990', $mm->credit_line);
        $this->assertSame('Store A, rack 3', $mm->location_within_repository);
        $this->assertSame('Store A, rack 3', $mm->current_location);
        $this->assertSame('painting', DB::table('property as p')->join('property_i18n as pi', 'pi.id', '=', 'p.id')
            ->where('p.object_id', $io->id)->where('p.name', 'ccoTemplate')->value('pi.value'));

        // Dates and creator: one Creation event, linked to the existing authority (case and spaces ignored).
        $events = DB::table('event as e')->leftJoin('event_i18n as ei', 'ei.id', '=', 'e.id')
            ->where('e.object_id', $io->id)->where('e.type_id', TermId::EVENT_TYPE_CREATION)->get();
        $this->assertCount(1, $events);
        $this->assertSame($known, (int) $events[0]->actor_id);
        $this->assertSame('1964-01-01', $events[0]->start_date);
        $this->assertSame('1966-12-31', $events[0]->end_date);
        $this->assertSame('c. 1965', $events[0]->date);

        $val = DB::table('gallery_valuation')->where('object_id', $io->id)->first();
        $this->assertSame('150000.00', (string) $val->value_amount);
        $this->assertSame('USD', $val->currency);
        $this->assertSame(1, (int) $val->is_current);
        $this->assertSame(TermId::PUBLICATION_STATUS_PUBLISHED, (int) DB::table('status')->where('object_id', $io->id)
            ->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->value('status_id'));

        // The new artist is created once, as an authority, and linked to both of their works.
        $newActors = DB::table('actor_i18n')->where('authorized_form_of_name', 'Zq New Sculptor')->pluck('id');
        $this->assertCount(1, $newActors);
        foreach (['ZZG-002', 'ZZG-003'] as $n) {
            $ioId = DB::table('information_object')->where('identifier', $n)->value('id');
            $this->assertSame((int) $newActors[0], (int) DB::table('event')->where('object_id', $ioId)->where('type_id', TermId::EVENT_TYPE_CREATION)->value('actor_id'));
        }
        $third = DB::table('information_object')->where('identifier', 'ZZG-003')->value('id');
        $this->assertSame('1975-06-01', DB::table('museum_metadata')->where('object_id', $third)->value('creation_date_earliest'));
        $this->assertSame('1975-06-30', DB::table('museum_metadata')->where('object_id', $third)->value('creation_date_latest'));
        $this->assertSame((float) 2500, (float) DB::table('gallery_valuation')->where('object_id', $third)->value('value_amount'));
        $this->assertSame(0, DB::table('gallery_valuation')->where('object_id', DB::table('information_object')->where('identifier', 'ZZG-002')->value('id'))->count(), 'no value, no valuation');

        // The gallery show page shows the imported fields.
        $slug = DB::table('slug')->where('object_id', $io->id)->value('slug');
        $this->actingAs($user)->get('/gallery/'.$slug)->assertOk()
            ->assertSee('Zq Harbour at Dusk')->assertSee('ZZG-001')->assertSee('zq existing painter')
            ->assertSee('Zq Existing Painter')->assertSee('c. 1965')->assertSee('Oil on canvas')
            ->assertSee('60 x 90 cm')->assertSee('Painting')->assertSee('Gift of a donor, 1990')
            ->assertSee('Store A, rack 3')->assertSee('A harbour scene at dusk.');
    }

    public function test_rows_with_problems_are_reported_per_row_and_not_imported(): void
    {
        $user = $this->admin();
        $existing = $this->wizardOneExisting($user);
        $file = $this->upload([
            ['Object number', 'Title', 'Earliest date', 'Latest date', 'Value', 'Currency'],
            ['ZZV-1', 'Zq Fine row', '1950', '1955', '1000', 'EUR'],
            ['', '', '1950', '', '', ''],
            ['', '', '', '', '', ''],
            ['ZZV-1', 'Zq Duplicate in file', '', '', '', ''],
            [$existing, 'Zq Already in the collection', '', '', '', ''],
            ['ZZV-5', 'Zq Bad dates', '19-5-1950', '1940', '', ''],
            ['ZZV-6', 'Zq Backwards', '1960', '1950', '', ''],
            ['ZZV-7', 'Zq Bad value', '', '', 'about a million', 'XYZ'],
        ], 'csv');
        $id = $this->wizard($user, 'gallery', 'cco', $file);
        $this->actingAs($user)->get("/ingest/{$id}/validate")->assertOk()->assertSee('Object number is required.')->assertDontSee('Object number: Object number is required.');

        $errs = DB::table('ingest_validation')->where('session_id', $id)->get()->groupBy('row_number');
        $this->assertArrayNotHasKey(1, $errs->all(), 'row 1 is fine');
        $this->assertSame(['Title', 'Object number'], $errs[2]->pluck('field_name')->all());
        $this->assertSame(7, DB::table('ingest_row')->where('session_id', $id)->count(), 'the blank row is skipped');
        $this->assertArrayNotHasKey(3, $errs->all(), 'and keeps its number: row N is the Nth row under the headings');
        $this->assertStringContainsString('also on row 1', $errs[4][0]->message);
        $this->assertStringContainsString('already exists', $errs[5][0]->message);
        $this->assertSame('Earliest date', $errs[6][0]->field_name);
        $this->assertStringContainsString('before the earliest date', $errs[7][0]->message);
        $this->assertSame(['Value', 'Value currency'], $errs[8]->pluck('field_name')->all());

        $this->actingAs($user)->get("/ingest/{$id}/preview")->assertOk()
            ->assertSee('Not imported')->assertSee('Title: Title is required.');
        $this->commit($user, $id);
        $this->assertSame(1, (int) DB::table('ingest_job')->where('session_id', $id)->value('created_records'), 'only the valid row is imported');
        $this->assertSame(1, DB::table('information_object')->where('identifier', 'ZZV-1')->count());
    }

    /** A gallery record already holding an object number, created through the wizard; returns that number. */
    private function wizardOneExisting(User $user): string
    {
        $id = $this->wizard($user, 'gallery', 'cco', $this->upload([['Object number', 'Title'], ['ZZV-4', 'Zq First import']], 'csv'));
        app(IngestService::class)->validateSession($id);
        $this->commit($user, $id);
        DB::table('ingest_session')->where('id', $id)->update(['title' => 'ZZ done']);

        return 'ZZV-4';
    }

    public function test_museum_csv_becomes_museum_objects(): void
    {
        $user = $this->admin();
        $file = $this->upload([
            ['Object number', 'Object name', 'Title', 'Maker', 'Date made', 'Materials', 'Measurements', 'Current location', 'Number of objects'],
            ['ZZM-001', 'Bowl', 'Zq Glazed bowl', 'Zq Potter Workshop', '1890', 'Earthenware', '12 x 30 cm', 'Store B', '1'],
        ], 'csv');
        $id = $this->wizard($user, 'museum', 'spectrum', $file);
        $this->actingAs($user)->get("/ingest/{$id}/validate")->assertOk();
        $this->commit($user, $id);

        $io = DB::table('information_object')->where('identifier', 'ZZM-001')->first();
        $this->assertNotNull($io);
        $this->assertSame('museum', DB::table('display_object_config')->where('object_id', $io->id)->value('object_type'));
        $this->assertSame('Zq Glazed bowl', DB::table('information_object_i18n')->where('id', $io->id)->value('title'));
        $mm = DB::table('museum_metadata')->where('object_id', $io->id)->first();
        $this->assertSame('Bowl', $mm->object_type);
        $this->assertSame('Earthenware', $mm->materials);
        $this->assertSame('12 x 30 cm', $mm->dimensions);
        $this->assertSame('Store B', $mm->current_location);
        $this->assertSame('Zq Potter Workshop', $mm->creator_identity);
        $this->assertSame('1890', $mm->creation_date_display);
        $this->assertSame(TermId::PUBLICATION_STATUS_DRAFT, (int) DB::table('status')->where('object_id', $io->id)->where('type_id', TermId::STATUS_TYPE_PUBLICATION)->value('status_id'));
        $actor = DB::table('event')->where('object_id', $io->id)->where('type_id', TermId::EVENT_TYPE_CREATION)->value('actor_id');
        $this->assertSame('Zq Potter Workshop', DB::table('actor_i18n')->where('id', $actor)->value('authorized_form_of_name'));

        $slug = DB::table('slug')->where('object_id', $io->id)->value('slug');
        $this->actingAs($user)->get('/museum/'.$slug)->assertOk()
            ->assertSee('Zq Glazed bowl')->assertSee('Earthenware')->assertSee('12 x 30 cm')->assertSee('Zq Potter Workshop');
    }

    public function test_archival_rows_import_their_dates_text_fields_and_creator(): void
    {
        $user = $this->admin();
        $file = $this->upload([
            ['identifier', 'title', 'levelOfDescription', 'archivalHistory', 'accessConditions', 'eventDates', 'eventStartDates', 'eventEndDates', 'creators'],
            ['ZZA-1', 'Zq Letters', 'File', 'Kept by the family.', 'Open', 'c. 1900-1905', '1900', '1905', 'Zq Letter Writer'],
        ], 'csv');
        $id = $this->wizard($user, 'archive', 'isadg', $file);
        $map = DB::table('ingest_mapping')->where('session_id', $id)->pluck('target_field', 'source_column')->all();
        $this->assertSame('creationDates', $map['eventDates']);
        $this->assertSame('creationDatesStart', $map['eventStartDates']);
        $this->assertSame('creationDatesEnd', $map['eventEndDates']);
        $this->actingAs($user)->get("/ingest/{$id}/validate")->assertOk();
        $this->commit($user, $id);

        $ioId = DB::table('information_object')->where('identifier', 'ZZA-1')->value('id');
        $i18n = DB::table('information_object_i18n')->where('id', $ioId)->first();
        $this->assertSame('Kept by the family.', $i18n->archival_history);
        $event = DB::table('event as e')->join('event_i18n as ei', 'ei.id', '=', 'e.id')->where('e.object_id', $ioId)->first();
        $this->assertSame('1900-01-01', $event->start_date);
        $this->assertSame('1905-12-31', $event->end_date);
        $this->assertSame('c. 1900-1905', $event->date);
        $this->assertSame('Zq Letter Writer', DB::table('actor_i18n')->where('id', $event->actor_id)->value('authorized_form_of_name'));
    }

    public function test_gallery_and_museum_templates_have_their_own_columns_in_csv_and_excel(): void
    {
        $user = $this->admin();
        $gallery = str_getcsv(strtok($this->actingAs($user)->get('/ingest/template/gallery')->assertOk()->getContent(), "\n"));
        $museum = str_getcsv(strtok($this->actingAs($user)->get('/ingest/template/museum')->assertOk()->getContent(), "\n"));
        foreach (['Object number', 'Title', 'Artist / creator', 'Date', 'Medium', 'Support', 'Dimensions', 'Work type', 'Credit line', 'Location', 'Description', 'Value'] as $h) {
            $this->assertContains($h, $gallery);
        }
        $this->assertContains('Object name', $museum);
        $this->assertNotContains('Value', $museum);
        $this->assertNotEquals($gallery, $museum);
        $this->actingAs($user)->get('/ingest')->assertOk()->assertSee('Gallery template (Excel)')->assertSee('Museum template (CSV)');
        $this->actingAs($user)->get('/ingest/configure')->assertOk()->assertSee('Publication status of the imported records')->assertSee('Published (visible to the public)');

        $r = $this->actingAs($user)->get('/ingest/template/gallery?format=xlsx')->assertOk();
        $path = sys_get_temp_dir().'/zzsi-template-'.uniqid().'.xlsx';
        copy($r->baseResponse->getFile()->getPathname(), $path);
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getSheet(0)->toArray();
        $this->assertSame($gallery, array_values(array_filter($sheet[0], fn ($v) => $v !== null)));

        // Every template heading maps back to its field.
        $sid = (int) DB::table('ingest_session')->insertGetId(['user_id' => $user->id, 'title' => 'ZZ map', 'sector' => 'gallery', 'standard' => 'cco', 'status' => 'map', 'created_at' => now()]);
        $m = new \ReflectionMethod(IngestService::class, 'ensureMappingsForColumns');
        $m->invoke(app(IngestService::class), $sid, $gallery);
        $this->assertSame(0, DB::table('ingest_mapping')->where('session_id', $sid)->whereNull('target_field')->count());
    }

    public function test_gallery_command_line_importer_keeps_medium_support_and_style_apart(): void
    {
        $path = sys_get_temp_dir().'/zzsi-cli-'.uniqid().'.csv';
        file_put_contents($path, "identifier,title,artist,medium,support,dimensions,creation_date,style\nZZC-1,Zq CLI artwork,Zq Cli Artist,Oil,Canvas,60 x 50 cm,1945,Expressionist\n");
        \Illuminate\Support\Facades\Artisan::call('sector:gallery-csv-import', ['filename' => $path]);
        $ioId = DB::table('information_object')->where('identifier', 'ZZC-1')->value('id');
        $mm = DB::table('museum_metadata')->where('object_id', $ioId)->first();
        $this->assertSame('Oil', $mm->materials);
        $this->assertNull($mm->work_type, 'medium is not a work type');
        $this->assertSame('Canvas', $mm->physical_appearance);
        $this->assertSame('Expressionist', $mm->style);
    }

    public function test_an_image_on_a_gallery_row_is_attached_to_the_gallery_record(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        $root = sys_get_temp_dir().'/zzsi-uploads-'.uniqid();
        mkdir($root.'/staging', 0777, true);
        config(['heratio.uploads_path' => $root, 'heratio.ingest.source_dirs' => [$root.'/staging']]);
        $img = imagecreatetruecolor(4, 4);
        imagepng($img, $root.'/staging/zq.png');

        $id = (int) DB::table('ingest_session')->insertGetId([
            'user_id' => 1, 'title' => 'ZZ gallery image', 'sector' => 'gallery', 'standard' => 'cco', 'parent_placement' => 'top_level',
            'output_create_records' => 1, 'output_generate_sip' => 0, 'output_generate_aip' => 0, 'output_generate_dip' => 0,
            'derivative_thumbnails' => 0, 'derivative_reference' => 0, 'process_virus_scan' => 0, 'status' => 'validate', 'created_at' => now(),
        ]);
        $r = ['object_number' => 'ZZI-1', 'title' => 'Zq Imaged work', 'digitalObjectPath' => $root.'/staging/zq.png'];
        DB::table('ingest_row')->insert(['session_id' => $id, 'row_number' => 1, 'title' => $r['title'], 'data' => json_encode($r),
            'enriched_data' => json_encode($r), 'is_valid' => 0, 'is_excluded' => 0, 'created_at' => now()]);
        app(IngestService::class)->validateSession($id);
        $res = app(IngestCommitRunner::class)->run($id);
        shell_exec('rm -rf '.escapeshellarg($root));

        $this->assertSame(1, $res['created']);
        $ioIds = DB::table('information_object')->where('identifier', 'ZZI-1')->pluck('id');
        $this->assertCount(1, $ioIds, 'the file is attached to the gallery record, not to a second record');
        $this->assertSame('gallery', DB::table('display_object_config')->where('object_id', $ioIds[0])->value('object_type'));
        $this->assertSame(1, DB::table('digital_object')->where('object_id', $ioIds[0])->count());
    }
}
