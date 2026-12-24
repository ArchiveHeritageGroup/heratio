<?php

/**
 * DocumentCopies1834Test - heratio#1834, issued copies.
 *  - a redacted PDF copy has the text under the regions removed, not covered;
 *  - watermarked copies of an image and of a PDF carry the text;
 *  - a watermark on a file with redactions goes on the redacted copy;
 *  - each copy records its row, the version it came from, a lineage row and an audit row;
 *  - a copy of an earlier version shows as out of date;
 *  - no regions or no reason refuses a redacted copy;
 *  - only editors download a copy, and each download is logged.
 *
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace Tests\Feature;

use AhgCore\Models\User;
use AhgCore\Services\AclService;
use AhgCore\Services\FileVersionService;
use AhgMediaProcessing\Services\DocumentCopyService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DocumentCopies1834Test extends TestCase
{
    use DatabaseTransactions;

    private string $root;

    private int $io;

    protected function setUp(): void
    {
        parent::setUp();
        if (! DocumentCopyService::available() || ! Schema::hasTable('privacy_visual_redaction')) {
            $this->markTestSkipped('Document copy or redaction tables not migrated in this database.');
        }
        if (trim((string) shell_exec('python3 -c "import fitz" 2>&1; echo $?')) !== '0' || ! class_exists(\Imagick::class)) {
            $this->markTestSkipped('PyMuPDF or Imagick not installed.');
        }
        $this->root = sys_get_temp_dir().'/ahg-copies-'.uniqid();
        mkdir($this->root.'/archive/r/dc', 0777, true);
        config(['heratio.uploads_path' => $this->root.'/archive', 'heratio.storage_path' => $this->root]);

        $this->io = $this->objectRow('QubitInformationObject');
        DB::table('information_object')->insert(['id' => $this->io, 'identifier' => 'DC-001', 'source_culture' => 'en', 'lft' => 5000200, 'rgt' => 5000201]);
        DB::table('information_object_i18n')->insert(['id' => $this->io, 'culture' => 'en', 'title' => 'Board minutes']);
        DB::table('slug')->insert(['object_id' => $this->io, 'slug' => 'dc-'.$this->io]);
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            shell_exec('rm -rf '.escapeshellarg($this->root));
        }
        AclService::forgetUser();
        parent::tearDown();
    }

    private function objectRow(string $class): int
    {
        return (int) DB::table('object')->insertGetId(['class_name' => $class, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function user(int $group): User
    {
        $id = $this->objectRow('QubitUser');
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('user')->insert(['id' => $id, 'username' => 'dc-'.$id, 'email' => uniqid('dc-', true).'@example.test', 'password_hash' => Hash::make('x'), 'active' => 1]);
        DB::table('acl_user_group')->insert(['user_id' => $id, 'group_id' => $group]);
        Cache::forget("acl_groups_{$id}");
        AclService::forgetUser();

        return User::findOrFail($id);
    }

    private function as(User $u): static
    {
        AclService::forgetUser();

        return $this->actingAs($u);
    }

    /** A one-page PDF with a secret line near the top and a visible heading lower down. */
    private function pdfMaster(): int
    {
        $file = $this->root.'/archive/r/dc/minutes.pdf';
        $py = 'import fitz,sys;d=fitz.open();p=d.new_page(width=595,height=842);'
            .'p.insert_text((72,100),"Jane Doe secret",fontsize=12);'
            .'p.insert_text((72,400),"Visible heading",fontsize=12);d.save(sys.argv[1])';
        shell_exec('python3 -I -c '.escapeshellarg($py).' '.escapeshellarg($file));
        $this->assertFileExists($file);

        return $this->master('minutes.pdf', 'application/pdf');
    }

    private function imageMaster(): int
    {
        $img = new \Imagick;
        $img->newImage(400, 300, new \ImagickPixel('white'));
        $img->setImageFormat('png');
        $img->writeImage($this->root.'/archive/r/dc/photo.png');

        return $this->master('photo.png', 'image/png');
    }

    private function master(string $name, string $mime): int
    {
        $id = $this->objectRow('QubitDigitalObject');
        DB::table('digital_object')->insert(['id' => $id, 'object_id' => $this->io, 'usage_id' => 140, 'name' => $name,
            'path' => '/uploads/r/dc/', 'mime_type' => $mime, 'byte_size' => filesize($this->root.'/archive/r/dc/'.$name)]);

        return $id;
    }

    /** A region over the secret line (normalised to the 595 x 842 page). */
    private function region(int $master): void
    {
        DB::table('privacy_visual_redaction')->insert([
            'object_id' => $this->io, 'digital_object_id' => $master, 'page_number' => 1,
            'coordinates' => json_encode(['left' => 60 / 595, 'top' => 80 / 842, 'width' => 200 / 595, 'height' => 30 / 842]),
            'normalized' => 1, 'status' => 'applied', 'color' => '#000000',
        ]);
    }

    private function text(string $pdf): string
    {
        return (string) shell_exec('pdftotext '.escapeshellarg($pdf).' -');
    }

    private function audit(string $action): int
    {
        return DB::table('security_audit_log')->where('object_id', $this->io)->where('action', $action)->count();
    }

    public function test_redacted_pdf_copy_removes_the_text_and_records_the_copy(): void
    {
        $master = $this->pdfMaster();
        $this->region($master);
        $editor = $this->user(101);

        $this->as($editor)->post(route('io.digitalobject.copies.redacted', $master), ['reason' => 'Personal information (privacy law)', 'recipient' => 'Records request 42'])
            ->assertRedirect()->assertSessionHas('success');

        $copy = DB::table('ahg_document_copy')->where('master_do_id', $master)->first();
        $this->assertNotNull($copy);
        $this->assertSame('redacted', $copy->kind);
        $this->assertSame('1.0', $copy->source_version);
        $this->assertSame('Records request 42', $copy->recipient);
        $this->assertSame((int) $editor->id, (int) $copy->created_by);
        $this->assertFileExists($copy->path);
        $this->assertStringStartsWith($this->root.'/document-copies/'.$master.'/', $copy->path, 'kept in the private copies folder');
        $this->assertStringStartsNotWith($this->root.'/archive', $copy->path);
        $this->assertSame(hash_file('sha256', $copy->path), $copy->checksum);

        $text = $this->text($copy->path);
        $this->assertStringNotContainsString('Jane Doe', $text, 'redacted text is removed, not only covered');
        $this->assertStringContainsString('Visible heading', $text);
        $this->assertStringContainsString('Jane Doe', $this->text($this->root.'/archive/r/dc/minutes.pdf'), 'the master is unchanged');

        if (Schema::hasTable('ahg_derivative_lineage')) {
            $this->assertSame(1, DB::table('ahg_derivative_lineage')->where('master_do_id', $master)->where('kind', 'redacted')->where('source_version', '1.0')->count());
        }
        $this->assertSame(1, $this->audit('document_copy_issue'));
    }

    public function test_watermarked_pdf_and_image_copies_carry_the_text(): void
    {
        $pdf = $this->pdfMaster();
        $img = $this->imageMaster();
        $editor = $this->user(101);

        $this->as($editor)->post(route('io.digitalobject.copies.watermarked', $pdf), ['watermark_text' => 'Issued to {recipient} by {user} on {date}', 'recipient' => 'Dr Example'])
            ->assertSessionHas('success');
        $this->as($editor)->post(route('io.digitalobject.copies.watermarked', $img), ['watermark_text' => 'Review copy {date}'])
            ->assertSessionHas('success');

        $p = DB::table('ahg_document_copy')->where('master_do_id', $pdf)->first();
        $expected = 'Issued to Dr Example by '.$editor->username.' on '.now()->format('Y-m-d');
        $this->assertSame('watermarked', $p->kind);
        $this->assertSame($expected, $p->watermark_text);
        $this->assertStringContainsString($expected, $this->text($p->path), 'the footer line is on the page');
        $this->assertStringContainsString('Jane Doe', $this->text($p->path), 'no regions: the watermark goes on the whole file');

        $i = DB::table('ahg_document_copy')->where('master_do_id', $img)->first();
        $this->assertSame('Review copy '.now()->format('Y-m-d'), $i->watermark_text);
        $before = new \Imagick($this->root.'/archive/r/dc/photo.png');
        $after = new \Imagick($i->path);
        $this->assertSame([400, 300], [$after->getImageWidth(), $after->getImageHeight()]);
        $this->assertGreaterThan(0, $before->compareImages($after, \Imagick::METRIC_ABSOLUTEERRORMETRIC)[1], 'pixels changed');

        if (Schema::hasTable('ahg_derivative_lineage')) {
            $this->assertSame(2, DB::table('ahg_derivative_lineage')->whereIn('master_do_id', [$pdf, $img])->where('kind', 'watermarked')->count());
        }
        $this->assertSame(2, $this->audit('document_copy_issue'));
    }

    public function test_watermark_on_a_redacted_file_goes_on_the_redacted_copy(): void
    {
        $master = $this->pdfMaster();
        $this->region($master);

        $this->as($this->user(101))->post(route('io.digitalobject.copies.watermarked', $master), ['watermark_text' => 'Press copy'])
            ->assertSessionHas('success');

        $copy = DB::table('ahg_document_copy')->where('master_do_id', $master)->first();
        $text = $this->text($copy->path);
        $this->assertStringNotContainsString('Jane Doe', $text);
        $this->assertStringContainsString('Press copy', $text);
    }

    public function test_refuses_without_regions_or_reason(): void
    {
        $master = $this->pdfMaster();
        $editor = $this->user(101);

        $this->as($editor)->post(route('io.digitalobject.copies.redacted', $master), ['reason' => 'Privacy'])
            ->assertSessionHas('error');
        $this->region($master);
        $this->as($editor)->post(route('io.digitalobject.copies.redacted', $master), ['reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->as($editor)->post(route('io.digitalobject.copies.watermarked', $master), ['watermark_text' => ''])
            ->assertSessionHasErrors('watermark_text');
        $this->assertSame(0, DB::table('ahg_document_copy')->where('master_do_id', $master)->count());
    }

    public function test_copy_of_an_earlier_version_is_out_of_date(): void
    {
        $master = $this->pdfMaster();
        $this->region($master);
        $this->as($this->user(101))->post(route('io.digitalobject.copies.redacted', $master), ['reason' => 'Privacy'])->assertSessionHas('success');
        $this->assertFalse(DocumentCopyService::copiesFor($master)->first()->out_of_date);

        // A new current version of the master, as check-in writes it.
        if (! FileVersionService::available()) {
            $this->markTestSkipped('File versions not migrated.');
        }
        DB::table(FileVersionService::TABLE)->where('digital_object_id', $master)->update(['is_current' => 0]);
        DB::table(FileVersionService::TABLE)->insert($this->versionRow($master));

        $c = DocumentCopyService::copiesFor($master)->first();
        $this->assertTrue($c->out_of_date);
        $this->assertSame('1.0', $c->source_version);
    }

    private function versionRow(int $master): array
    {
        $cols = Schema::getColumnListing(FileVersionService::TABLE);
        $row = ['digital_object_id' => $master, 'version_major' => 2, 'version_minor' => 0, 'is_current' => 1];
        $fill = ['path' => $this->root.'/v2.pdf', 'name' => 'minutes.pdf', 'checksum' => str_repeat('a', 64), 'byte_size' => 1,
            'created_at' => now(), 'updated_at' => now(), 'created_by' => null, 'note' => null, 'mime_type' => 'application/pdf'];
        foreach ($fill as $k => $v) {
            if (in_array($k, $cols, true)) {
                $row[$k] = $v;
            }
        }

        return $row;
    }

    public function test_only_editors_download_and_each_download_is_logged(): void
    {
        $master = $this->pdfMaster();
        $this->region($master);
        $editor = $this->user(101);
        $this->as($editor)->post(route('io.digitalobject.copies.redacted', $master), ['reason' => 'Privacy'])->assertSessionHas('success');
        $copy = DB::table('ahg_document_copy')->where('master_do_id', $master)->first();
        $url = route('io.digitalobject.copies.download', ['id' => $master, 'copy' => $copy->id]);

        $this->as($this->user(99))->get($url)->assertStatus(403);
        $this->assertSame(0, $this->audit('document_copy_download'));
        auth()->logout();
        $this->get($url)->assertRedirect();

        $res = $this->as($editor)->get($url);
        $res->assertOk();
        $this->assertStringContainsString('minutes-redacted-v1.0.pdf', (string) $res->headers->get('content-disposition'));
        $this->assertSame(1, $this->audit('document_copy_download'));

        $other = $this->pdfMaster();
        $this->as($editor)->get(route('io.digitalobject.copies.download', ['id' => $other, 'copy' => $copy->id]))->assertNotFound();
    }
}
