<?php

namespace Tests\Feature;

use AhgStorageManage\Services\StorageLocationCsvService;
use AhgStorageManage\Services\StorageLocationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/** heratio#1819: storage locations from and to a CSV file. */
class StorageLocationCsvTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    private const GOOD = "legacyId,parentId,name,locationType,capacityValue,capacityUnit,notes,culture\n"
        ."3,2,QA Rack 1,Rack,40,Boxes,=SUM(A1),en\n"      // child before its parent, labels for codes
        ."1,,QA Centre,building,,,,en\n"
        ."2,1,QA Floor,floor,,,,en\n";

    private function file(string $text): string
    {
        $path = tempnam(sys_get_temp_dir(), 'slcsv');
        file_put_contents($path, $text);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return $path;
    }

    private function import(string $text, bool $save = true): array
    {
        return (new StorageLocationCsvService)->import($this->file($text), $save);
    }

    private function total(): int
    {
        return DB::table('ahg_storage_location')->count();
    }

    public function test_rows_in_any_order_become_a_tree_and_a_second_load_adds_only_what_is_new(): void
    {
        $before = $this->total();
        $check = $this->import(self::GOOD, false);
        $this->assertSame([[], 3, false, $before], [$check['errors'], count($check['created']), $check['saved'], $this->total()]);

        $report = $this->import(self::GOOD);
        $this->assertSame([[], [], true], [$report['errors'], $report['ignored'], $report['saved']]);
        $rack = DB::table('ahg_storage_location')->where('name', 'QA Rack 1')->first();
        $this->assertSame(['QA Centre', 'QA Floor', 'QA Rack 1'], array_column((new StorageLocationService)->getPath((int) $rack->id), 'name'));
        $this->assertSame(['rack', '40.00', 'boxes', '=SUM(A1)', 2], [$rack->location_type, $rack->capacity_value, $rack->capacity_unit, $rack->notes, (int) $rack->level]);

        $closure = fn () => DB::table('ahg_storage_location_closure')->orderBy('ancestor')->orderBy('descendant')->get()->toArray();
        $kept = $closure();
        Artisan::call('ahg:build-closure', ['--table' => 'ahg_storage_location']);
        $this->assertEquals($kept, $closure());

        $again = $this->import(self::GOOD."4,2,QA Rack 2,rack,,,,\n");
        $this->assertSame([['QA Rack 2'], 3], [$again['created'], $again['existing']]);
        // Semicolons, a byte order mark and a parent that is already in the system.
        $more = $this->import("\xEF\xBB\xBFname;location_type;parentName\nQA Rack 3;rack;qa floor\n");
        $this->assertSame([[], ['QA Rack 3']], [$more['errors'], $more['created']]);
    }

    public function test_any_fault_is_named_by_row_and_nothing_is_saved(): void
    {
        $before = $this->total();
        $cases = [
            "legacyId,name\n1,QA\n" => 'locationType',
            "name,locationType\nQA ok,room\nQA,cupboard\n" => 'Row 3: "cupboard" is not a location type',
            "name,locationType\n,room\n" => 'Row 2: The name is missing',
            "name,locationType,capacityValue\nQA,room,plenty\n" => '"plenty" is not a number',
            "name,locationType,capacityUnit\nQA,room,barrels\n" => '"barrels" is not a capacity unit',
            "legacyId,name,locationType\n1,QA a,room\n1,QA b,room\n" => 'already used in row 2',
            "legacyId,parentId,name,locationType\n1,99,QA,room\n" => 'No row in this file has the legacyId "99"',
            "name,locationType,parentName\nQA,room,QA nowhere at all\n" => 'There is no location called',
            "name,locationType,parentName\nQA two,room,\nQA two,floor,\nQA,room,QA two\n" => 'More than one location is called',
            "legacyId,parentId,name,locationType\n1,2,QA a,room\n2,1,QA b,room\n" => 'inside itself',
            "name,locationType\n" => 'no rows',
            "name,locationType\nQA \xE9t\xE9,room\n" => 'UTF-8',
        ];
        foreach ($cases as $text => $expected) {
            $report = $this->import($text);
            $this->assertStringContainsString($expected, implode("\n", $report['errors']), $text);
            $this->assertFalse($report['saved']);
        }
        $this->assertSame($before, $this->total());
        $this->assertStringContainsString('more than 1 rows', (new StorageLocationCsvService)->import($this->file(self::GOOD), true, 1)['errors'][0]);
    }

    public function test_an_export_loads_back_as_the_same_tree(): void
    {
        $this->import(self::GOOD);
        $this->signInAsAdmin();
        $csv = $this->get(route('storagelocation.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=SUM(A1)", $csv);

        $same = $this->import($csv);
        $this->assertSame([[], [], $this->total()], [$same['errors'], $same['created'], $same['existing']]);

        $shape = fn () => array_map(fn ($l) => [implode('/', array_column((new StorageLocationService)->getPath((int) $l->id), 'name')), $l->location_type, $l->capacity_value, $l->capacity_unit, $l->notes],
            DB::table('ahg_storage_location')->where('name', 'like', 'QA %')->orderBy('name')->get()->all());
        $before = $shape();
        DB::table('ahg_storage_location_closure')->delete();
        DB::table('ahg_storage_location')->orderByDesc('level')->delete();
        $this->assertSame([], $this->import($csv)['errors']);
        $this->assertSame($before, $shape());
    }

    public function test_the_page_checks_first_then_saves_and_is_for_staff(): void
    {
        $upload = fn () => UploadedFile::fake()->createWithContent('places.csv', self::GOOD);
        foreach (['storagelocation.import', 'storagelocation.export'] as $r) {
            $this->get(route($r))->assertRedirect();
        }
        $this->signInAsAdmin();
        $this->get(route('storagelocation.browse'))->assertOk()->assertSee(route('storagelocation.import'))->assertSee(route('storagelocation.export'));
        $this->get(route('storagelocation.import'))->assertOk()->assertSee('locationType');
        $before = $this->total();
        $this->post(route('storagelocation.import.process'), ['file' => $upload(), 'check_only' => '1'])->assertOk()->assertSee('Nothing was saved yet');
        $this->assertSame($before, $this->total());
        $this->post(route('storagelocation.import.process'), ['file' => $upload(), 'check_only' => '0'])->assertOk()->assertSee('The locations were saved');
        $this->assertSame($before + 3, $this->total());
        $this->post(route('storagelocation.import.process'), [])->assertSessionHasErrors('file');

        // A location whose name starts like one of the page addresses still opens.
        $id = (new StorageLocationService)->create(['name' => 'Export room QA', 'location_type' => 'room']);
        $this->get(route('storagelocation.show', (new StorageLocationService)->getById($id)->slug))->assertOk();

        DB::table('acl_user_group')->where('user_id', auth()->id())->update(['group_id' => 99]);
        \AhgCore\Services\AclService::forgetUserCaches((int) auth()->id());
        \AhgCore\Services\AclService::forgetUser();
        $this->get(route('storagelocation.export'))->assertForbidden();
        $this->post(route('storagelocation.import.process'), ['file' => $upload()])->assertForbidden();
    }

    public function test_the_sample_file_can_be_downloaded_and_loads_without_a_fault(): void
    {
        $this->signInAsAdmin();
        $this->get(route('storagelocation.import'))->assertSee(route('storagelocation.import.sample'));
        $file = $this->get(route('storagelocation.import.sample'))->assertOk()->assertDownload('storage-locations-sample.csv')->baseResponse->getFile();

        $report = (new StorageLocationCsvService)->import($file->getPathname(), true);
        $this->assertSame([[], [], 18, true], [$report['errors'], $report['ignored'], count($report['created']), $report['saved']]);
        $cabinet = (int) DB::table('ahg_storage_location')->where('name', 'Map Cabinet 2')->value('id');
        $this->assertSame(['Sample Records Centre', 'Floor 2', 'Room 201', 'Map Cabinet 2'], array_column((new StorageLocationService)->getPath($cabinet), 'name'));
    }

    public function test_shelves_and_cubic_meters_are_capacity_units(): void
    {
        DB::table('ahg_dropdown')->where('taxonomy', 'storage_capacity_unit')->whereIn('code', ['shelves', 'cubic_meters'])->delete();
        (require database_path('migrations/2026_12_21_170000_add_shelves_and_cubic_meters_storage_units.php'))->up();
        \Illuminate\Support\Facades\Cache::flush();

        $path = $this->file("name,locationType,capacityValue,capacityUnit\nQA unit bay,room,40,shelves\nQA unit store,room,12,cubic_meters\n");
        $report = (new StorageLocationCsvService)->import($path, true);
        $this->assertSame([], $report['errors']);
        $this->assertSame(['cubic_meters', 'shelves'], DB::table('ahg_storage_location')->whereIn('name', ['QA unit bay', 'QA unit store'])->orderBy('capacity_unit')->pluck('capacity_unit')->all());
    }

    public function test_the_command_checks_unless_told_to_save(): void
    {
        $path = $this->file(self::GOOD);
        $before = $this->total();
        $this->artisan('ahg:storage-location-import', ['file' => $path])->expectsOutputToContain('3 location(s) would be added')->assertExitCode(0);
        $this->assertSame($before, $this->total());
        $this->artisan('ahg:storage-location-import', ['file' => $path, '--apply' => true])->assertExitCode(0);
        $this->assertSame($before + 3, $this->total());
    }
}
