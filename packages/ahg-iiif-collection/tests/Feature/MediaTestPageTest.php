<?php

/**
 * The media test page reports the real state of a record's digital object.
 */

namespace AhgIiifCollection\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class MediaTestPageTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private string $uploads;

    protected function setUp(): void
    {
        parent::setUp();
        $this->uploads = sys_get_temp_dir().'/media-test-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->uploads);
        config(['heratio.uploads_path' => $this->uploads, 'heratio.storage_path' => $this->uploads]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->uploads);
        parent::tearDown();
    }

    private function record(): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 0, 'rgt' => 0, 'source_culture' => 'en']);

        return $id;
    }

    private function digitalObject(int $record, string $name, int $usage = 140, ?int $parent = null): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert(['id' => $id, 'object_id' => $parent ? null : $record, 'parent_id' => $parent, 'usage_id' => $usage, 'mime_type' => 'image/png', 'media_type_id' => 136, 'name' => $name, 'path' => "/uploads/r/{$record}/"]);

        return $id;
    }

    private function runTestOn(int $record): \Illuminate\Testing\TestResponse
    {
        $form = $this->formFromHtml($this->get(route('iiif.media-settings.test'))->assertOk()->getContent(), 'iiif-media/test');

        return $this->post($form['action'], ['object_id' => $record] + $form['fields']);
    }

    public function test_it_reports_what_is_really_there(): void
    {
        $this->signInAsAdmin();
        $record = $this->record();
        $this->runTestOn($record)->assertOk()->assertSee('This record has no digital object.')->assertSee('alert alert-danger" role="status"', false);

        $master = $this->digitalObject($record, 'zq-master.png');
        $this->runTestOn($record)->assertOk()->assertSee('The file is missing from storage.')->assertDontSee($this->uploads);

        $dir = "{$this->uploads}/r/{$record}";
        File::makeDirectory($dir, 0755, true);
        File::put("{$dir}/zq-master.png", 'not a picture');
        $this->runTestOn($record)->assertOk()->assertSee('The file is not a valid image.');

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        File::put("{$dir}/zq-master.png", $png);
        $this->runTestOn($record)->assertOk()->assertSee('no derivatives have been made yet')->assertSee('1 x 1')->assertSee('Reference image and thumbnail');

        $this->digitalObject($record, 'zq-ref.png', 141, $master);
        $this->runTestOn($record)->assertOk()->assertSee('1 derivative file(s) are missing');

        File::put("{$dir}/zq-ref.png", $png);
        $this->runTestOn($record)->assertOk()->assertSee('The file and its derivatives are present and readable.')->assertSee('zq-ref.png')->assertSee('alert alert-success" role="status"', false);
    }

    public function test_unknown_records_and_users_without_permission_are_refused(): void
    {
        $record = $this->record();
        $url = route('iiif.media-settings.test.run');
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'zq'.$id, 'email' => $id.'@example.test', 'password_hash' => 'x', 'active' => 1]);
        $this->actingAs(\AhgCore\Models\User::findOrFail($id))->post($url, ['object_id' => $record])->assertForbidden();

        $this->signInAsAdmin();
        $this->post($url, ['object_id' => 999999999])->assertSessionHasErrors('object_id');
        $this->post($url, [])->assertSessionHasErrors('object_id');
    }
}
