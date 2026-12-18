<?php

/**
 * The metadata export preview shows the chosen record in the chosen format
 * and offers it as a download. It used to be a placeholder, although the
 * export page form and the reports dashboard both link to it.
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExportPreviewPageTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    private string $slug;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signInAsAdmin();

        $now = now();
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitInformationObject', 'created_at' => $now, 'updated_at' => $now]);
        $lft = (int) DB::table('information_object')->max('rgt') + 10;
        DB::table('information_object')->insert(['id' => $id, 'parent_id' => 1, 'source_culture' => 'en', 'identifier' => 'EXP-PV-12', 'lft' => $lft, 'rgt' => $lft + 1]);
        DB::table('information_object_i18n')->insert(['id' => $id, 'culture' => 'en', 'title' => 'Harbour board minutes & letters']);
        $this->slug = 'export-preview-'.$id;
        DB::table('slug')->insert(['object_id' => $id, 'slug' => $this->slug]);
    }

    public function test_record_is_previewed_and_downloaded(): void
    {
        foreach (['mods', 'ead'] as $format) {
            $this->get(route('ahgmetadataexport.preview', ['format' => $format, 'slug' => $this->slug]))->assertOk()
                ->assertSee('Record Information')->assertSee('EXP-PV-12')
                ->assertSee('Harbour board minutes &amp;amp; letters', false)
                ->assertSee('&lt;?xml', false)
                ->assertDontSee('Content for');
        }

        $file = $this->get(route('ahgmetadataexport.preview', ['format' => 'mods', 'slug' => $this->slug, 'download' => 1]));
        $file->assertOk()->assertHeader('Content-Disposition');
        $this->assertStringContainsString('attachment', $file->headers->get('Content-Disposition'));
        $this->assertStringContainsString('Harbour board minutes', $file->getContent());
    }

    public function test_repository_is_previewed_in_eag(): void
    {
        $now = now();
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('repository')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Port Records Office']);
        DB::table('slug')->insert(['object_id' => $id, 'slug' => 'export-preview-repo-'.$id]);

        $this->get(route('ahgmetadataexport.preview', ['format' => 'eag', 'slug' => 'export-preview-repo-'.$id]))->assertOk()
            ->assertSee('Port Records Office')->assertSee('&lt;?xml', false);

        // A record slug is not a repository.
        $this->get(route('ahgmetadataexport.preview', ['format' => 'eag', 'slug' => $this->slug]))->assertOk()
            ->assertSee('Nothing with that slug can be exported in this format.')->assertDontSee('Record Information');
    }

    public function test_choosing_a_record_and_unsupported_formats(): void
    {
        // The reports dashboard links with a format only.
        $this->get(route('ahgmetadataexport.preview', ['format' => 'eac2']))->assertOk()
            ->assertSee('Choose the record to export')->assertDontSee('Content for');

        $this->get(route('ahgmetadataexport.preview', ['format' => 'mods', 'slug' => 'no-such-slug-xyz']))->assertOk()
            ->assertSee('Nothing with that slug can be exported in this format.');

        $this->get(route('ahgmetadataexport.preview', ['format' => 'dc', 'slug' => $this->slug]))->assertOk()
            ->assertSee('A single-record preview is not available')->assertDontSee('Record Information');
    }
}
