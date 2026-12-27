<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Records with 3D digital objects for the presentation tests (heratio#1856,
 * #1858, #1860). Everything is made inside the test's transaction: the CI
 * database starts empty.
 */
trait BuildsThreeDFixtures
{
    protected function threeDRecord(string $title, bool $published = true): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'three-d-'.$id]);
        $sid = (int) DB::table('object')->insertGetId(['class_name' => 'QubitStatus', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('status')->insert(['id' => $sid, 'object_id' => $id, 'type_id' => 158, 'status_id' => $published ? 160 : 159]);

        return $id;
    }

    protected function threeDFile(int $ioId, string $name, string $mime = 'model/gltf-binary'): int
    {
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert([
            'id' => $id, 'object_id' => $ioId, 'usage_id' => 140, 'mime_type' => $mime,
            'name' => $name, 'path' => '/uploads/r/'.$ioId.'/', 'byte_size' => 1,
        ]);

        return $id;
    }

    protected function threeDModel(int $ioId, array $extra = []): int
    {
        return (int) DB::table('object_3d_model')->insertGetId($extra + [
            'object_id' => $ioId, 'filename' => 'm.glb', 'file_path' => 'r/'.$ioId.'/m.glb', 'format' => 'glb',
            'is_public' => 1, 'is_primary' => 1, 'ar_enabled' => 1, 'format_version' => 'glTF 2.0',
        ]);
    }

    protected function threeDSetting(string $key, string $value): void
    {
        DB::table('viewer_3d_settings')->updateOrInsert(['setting_key' => $key], ['setting_value' => $value]);
    }
}
