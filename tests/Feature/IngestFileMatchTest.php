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
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** "Digital Object Matching" on the Map step decides which row gets a file from the ZIP. */
class IngestFileMatchTest extends TestCase
{
    use DatabaseTransactions;

    private string $root;

    protected function tearDown(): void
    {
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    public static function strategies(): array
    {
        return ['legacy ID' => ['legacyId', 'L-1.txt', ''], 'title' => ['title', 'Harbour.txt', ''], 'file name' => ['filename', 'scan 9.txt', 'scan 9.txt']];
    }

    #[DataProvider('strategies')]
    public function test_the_chosen_matching_attaches_the_file_to_the_right_row(string $strategy, string $file, string $named): void
    {
        $this->withoutMiddleware(VerifyCsrfToken::class);
        Queue::fake();
        $this->root = sys_get_temp_dir().'/ingest-match-'.uniqid();
        mkdir($this->root.'/uploads', 0775, true);
        config(['heratio.uploads_path' => $this->root.'/uploads', 'ahg-ingest.upload_dir' => $this->root.'/staging']);
        $uid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitUser', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $uid, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $uid, 'username' => 'im-'.$uid, 'email' => uniqid('im-').'@example.test', 'password_hash' => 'x', 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $uid, 'group_id' => 100]);
        Cache::forget("acl_groups_{$uid}");
        $this->actingAs(User::findOrFail($uid));

        $zip = new \ZipArchive;
        $zip->open($this->root.'/b.zip', \ZipArchive::CREATE);
        $zip->addFromString('list.csv', "legacyId,title,digitalObjectPath\nL-2,River,\nL-1,Harbour,$named\n");
        $zip->addFromString($file, 'content');
        $zip->close();

        $to = $this->post('/ingest/configure', ['title' => 'Match', 'entity_type' => 'description', 'sector' => 'archive', 'standard' => 'isadg',
            'parent_placement' => 'top_level', 'output_create_records' => '1', 'publication_status' => 'published'])->headers->get('Location');
        $id = (int) preg_replace('#.*/ingest/(\d+)/upload$#', '$1', $to);
        $this->post("/ingest/$id/upload", ['ingest_file' => new UploadedFile($this->root.'/b.zip', 'b.zip', null, null, true)])->assertRedirect("/ingest/$id/map");
        $targets = DB::table('ingest_mapping')->where('session_id', $id)->pluck('target_field', 'id')->all();
        $this->post("/ingest/$id/map", ['form_action' => 'save', 'target_field' => $targets, 'do_match_strategy' => $strategy])->assertRedirect("/ingest/$id/validate");
        $this->assertMatchesRegularExpression('#value="'.$strategy.'"\s+selected#', $this->get("/ingest/$id/map")->getContent());
        $this->get("/ingest/$id/validate")->assertOk();
        $this->post("/ingest/$id/commit")->assertRedirect("/ingest/$id/commit");

        $rows = DB::table('ingest_row')->where('session_id', $id)->get()->keyBy('title');
        $this->assertNotNull($rows['Harbour']->created_do_id);
        $this->assertNotNull($rows['River']->created_atom_id);
        $this->assertNull($rows['River']->created_do_id);
        $this->assertSame(160, (int) DB::table('status')->where('object_id', $rows['Harbour']->created_atom_id)->where('type_id', 158)->value('status_id'), 'the Map step keeps the Configure choices');
    }
}
