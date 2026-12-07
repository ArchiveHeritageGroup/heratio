<?php

/**
 * BagItExportTest - a preservation bag built for a record is a BagIt 1.0
 * (RFC 8493) bag: bagit.txt declares the version and encoding, bag-info.txt
 * carries Payload-Oxum and the external identifier, every manifest line
 * checksums the payload file it names, the tag manifest checksums the tag
 * files, and validatePackage() spots a payload file changed after bagging.
 *
 * Copyright (C) 2026 Johan Pieterse
 * Plain Sailing Information Systems
 * Email: johan@plainsailingisystems.co.za
 *
 * This file is part of Heratio.
 *
 * Heratio is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Heratio is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Heratio. If not, see <https://www.gnu.org/licenses/>.
 */

namespace Tests\Feature;

use AhgPreservation\Services\BagItService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BagItExportTest extends TestCase
{
    use DatabaseTransactions;

    private string $tmp;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tmp = sys_get_temp_dir().'/heratio-bagit-test-'.bin2hex(random_bytes(4));
        mkdir($this->tmp.'/uploads', 0775, true);
        config(['heratio.uploads_path' => $this->tmp.'/uploads', 'heratio.storage_path' => $this->tmp]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->tmp);
        parent::tearDown();
    }

    private function record(string $title): int
    {
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('information_object')->insert(['id' => $id, 'lft' => 1, 'rgt' => 2, 'source_culture' => 'en']);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => $title]);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'bagit-test-'.$id]);

        return $id;
    }

    /** A digital object whose file really exists under the uploads path. */
    private function file(int $ioId, string $name, string $content): void
    {
        $dir = $this->tmp.'/uploads/r/bagit-'.$ioId;
        @mkdir($dir, 0775, true);
        file_put_contents($dir.'/'.$name, $content);
        $id = DB::table('object')->insertGetId(['class_name' => 'QubitDigitalObject', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('digital_object')->insert([
            'id' => $id, 'object_id' => $ioId, 'usage_id' => 140, 'mime_type' => 'text/plain',
            'name' => $name, 'path' => '/uploads/r/bagit-'.$ioId.'/', 'byte_size' => strlen($content),
        ]);
    }

    private function tagLines(string $file): array
    {
        $out = [];
        foreach (array_filter(explode("\n", file_get_contents($file))) as $line) {
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            $out[$k] = $v;
        }

        return $out;
    }

    public function test_a_built_bag_has_valid_tag_files_and_manifests_that_match_the_payload(): void
    {
        $io = $this->record('BagIt fixture');
        $this->file($io, 'letter.txt', "Dear Sir,\nThe survey is done.\n");
        $this->file($io, 'notes.txt', 'Field notes, page 1');

        $result = app(BagItService::class)->buildPackage($io, [
            'zip' => false, 'bag_root' => $this->tmp.'/bags', 'name' => 'bag-'.$io, 'source_organization' => 'Test Archive',
        ], 'tester');

        $this->assertSame('built', $result['status']);
        $this->assertSame(2, $result['payload_files']);
        $bag = $result['bag_path'];

        // bagit.txt: exactly the two required lines, in order (RFC 8493 2.1.1).
        $this->assertSame("BagIt-Version: 1.0\nTag-File-Character-Encoding: UTF-8\n", file_get_contents($bag.'/bagit.txt'));

        // bag-info.txt: Payload-Oxum = octets.files of the payload.
        $info = $this->tagLines($bag.'/bag-info.txt');
        $octets = strlen("Dear Sir,\nThe survey is done.\n") + strlen('Field notes, page 1');
        $this->assertSame($octets.'.2', $info['Payload-Oxum']);
        $this->assertSame('heratio:io:'.$io, $info['External-Identifier']);
        $this->assertSame('Test Archive', $info['Source-Organization']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}$/', $info['Bagging-Date']);

        // manifest-sha256.txt: one line per payload file, each checksum right.
        $manifest = array_filter(explode("\n", file_get_contents($bag.'/manifest-sha256.txt')));
        $this->assertCount(2, $manifest);
        $listed = [];
        foreach ($manifest as $line) {
            $this->assertMatchesRegularExpression('/^[0-9a-f]{64}  data\/\S+$/', $line);
            [$sum, $path] = explode('  ', $line, 2);
            $this->assertFileExists($bag.'/'.$path);
            $this->assertSame(hash_file('sha256', $bag.'/'.$path), $sum, $path);
            $listed[] = $path;
        }

        // Every file under data/ is in the manifest (no unlisted payload).
        $onDisk = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($bag.'/data', \FilesystemIterator::SKIP_DOTS)) as $f) {
            $onDisk[] = substr($f->getPathname(), strlen($bag) + 1);
        }
        sort($onDisk);
        sort($listed);
        $this->assertSame($onDisk, $listed);

        // tagmanifest-sha256.txt covers bagit.txt, bag-info.txt and the manifest.
        $tags = [];
        foreach (array_filter(explode("\n", file_get_contents($bag.'/tagmanifest-sha256.txt'))) as $line) {
            [$sum, $path] = explode('  ', $line, 2);
            $this->assertSame(hash_file('sha256', $bag.'/'.$path), $sum, $path);
            $tags[] = $path;
        }
        $this->assertEqualsCanonicalizing(['bagit.txt', 'bag-info.txt', 'manifest-sha256.txt'], $tags);

        // The package rows agree, and validation passes on the untouched bag.
        $this->assertSame('built', DB::table('preservation_package')->where('id', $result['package_id'])->value('status'));
        $check = app(BagItService::class)->validatePackage($result['package_id']);
        $this->assertSame(0, $check['mismatched']);
        $this->assertSame(0, $check['missing']);
    }

    public function test_validation_catches_a_payload_file_changed_after_bagging(): void
    {
        $io = $this->record('BagIt tamper fixture');
        $this->file($io, 'a.txt', 'original');

        $result = app(BagItService::class)->buildPackage($io, ['zip' => false, 'bag_root' => $this->tmp.'/bags', 'name' => 'bag-t-'.$io]);
        [, $path] = explode('  ', trim(file_get_contents($result['bag_path'].'/manifest-sha256.txt')), 2);
        file_put_contents($result['bag_path'].'/'.$path, 'altered');

        $check = app(BagItService::class)->validatePackage($result['package_id']);
        $this->assertSame(1, $check['mismatched']);
    }

    public function test_validation_catches_a_payload_file_not_in_the_manifest(): void
    {
        $io = $this->record('BagIt extra-file fixture');
        $this->file($io, 'b.txt', 'listed');

        $result = app(BagItService::class)->buildPackage($io, ['zip' => false, 'bag_root' => $this->tmp.'/bags', 'name' => 'bag-x-'.$io]);
        file_put_contents($result['bag_path'].'/data/smuggled.txt', 'not in the manifest');

        $check = app(BagItService::class)->validatePackage($result['package_id']);
        $this->assertSame(0, $check['mismatched']);
        $this->assertSame(1, $check['unlisted']);
        $this->assertNotSame('validated', DB::table('preservation_package')->where('id', $result['package_id'])->value('status'));
    }

    public function test_a_zipped_bag_holds_the_same_tag_files(): void
    {
        $io = $this->record('BagIt zip fixture');
        $this->file($io, 'z.txt', 'zipped payload');

        $result = app(BagItService::class)->buildPackage($io, ['bag_root' => $this->tmp.'/bags', 'name' => 'bag-z-'.$io]);
        $this->assertFileExists($result['export_path']);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($result['export_path']) === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }
        $zip->close();
        foreach (['bagit.txt', 'bag-info.txt', 'manifest-sha256.txt', 'tagmanifest-sha256.txt'] as $tag) {
            $this->assertNotEmpty(preg_grep('#(^|/)'.preg_quote($tag, '#').'$#', $names), $tag.' in the zip');
        }
    }
}
