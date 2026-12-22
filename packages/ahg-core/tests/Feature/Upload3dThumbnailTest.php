<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\CallQueuedClosure;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** An uploaded 3D model gets its picture rendered once the upload has been answered. */
class Upload3dThumbnailTest extends TestCase
{
    use DatabaseTransactions;

    private function upload(string $name): void
    {
        $dir = sys_get_temp_dir().'/u3d-'.uniqid();
        mkdir($dir, 0777, true);
        config(['heratio.uploads_path' => $dir, 'heratio.storage_path' => $dir]);
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'lft' => 990000000 + $id, 'rgt' => 990000001 + $id]);
        \AhgCore\Services\DigitalObjectService::upload($id, UploadedFile::fake()->createWithContent($name, 'glTF fake'));
    }

    public function test_glb_upload_queues_a_render(): void
    {
        Bus::fake();
        $this->upload('desk.glb');
        Bus::assertDispatchedAfterResponse(CallQueuedClosure::class);
    }
}
