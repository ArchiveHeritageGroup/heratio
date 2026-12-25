<?php

/**
 * Settings > DAM tools saves the TIFF/PDF merge defaults, and a new merge
 * job uses them: resolution, quality, PDF standard and the upload limits.
 */

namespace AhgSettings\Tests\Feature;

use AhgCore\Services\AhgSettingsService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\FillsRenderedForms;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

class DamToolsMergeSettingsTest extends TestCase
{
    use DatabaseTransactions;
    use FillsRenderedForms;
    use SignsInAsAdmin;

    private string $workDir;

    protected function setUp(): void
    {
        parent::setUp();
        AhgSettingsService::clearCache();
        $this->workDir = sys_get_temp_dir().'/dam-tools-test-'.getmypid();
        config(['heratio.uploads_path' => $this->workDir]);
    }

    protected function tearDown(): void
    {
        AhgSettingsService::clearCache();
        if (is_dir($this->workDir)) {
            exec('rm -rf '.escapeshellarg($this->workDir));
        }
        parent::tearDown();
    }

    private function settingsForm(): array
    {
        $html = $this->get(route('settings.dam-tools'))->assertOk()->getContent();
        preg_match('~<form\b[^>]*dam-tools[^>]*>.*?</form>~s', $html, $m);
        $this->assertNotEmpty($m, 'no merge settings form on the page');

        return $this->formFromHtml($m[0], 'settings/dam-tools', asRendered: true)['fields'];
    }

    private function value(string $key): ?string
    {
        return DB::table('ahg_settings')->where('setting_key', $key)->value('setting_value');
    }

    private function png(string $name): UploadedFile
    {
        $img = imagecreatetruecolor(40, 30);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 50, 50));
        $path = tempnam(sys_get_temp_dir(), 'dtm').'.png';
        imagepng($img, $path);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    public function test_the_form_saves_and_shows_the_saved_values(): void
    {
        $this->signInAsAdmin();
        $fields = $this->settingsForm();
        $this->assertSame(['pdf', '200', '90'], [$fields['tiff_pdf_standard'], $fields['tiff_pdf_dpi'], $fields['tiff_pdf_quality']]);

        $this->post(route('settings.dam-tools.update'), ['tiff_pdf_standard' => 'pdfa-2b', 'tiff_pdf_dpi' => '300', 'tiff_pdf_quality' => '85', 'tiff_pdf_max_files' => '20', 'tiff_pdf_max_file_mb' => '50'] + $fields)
            ->assertSessionHasNoErrors()->assertRedirect(route('settings.dam-tools'));

        $this->assertSame(['pdfa-2b', '300', '85', '20', '50'], array_map(fn ($k) => $this->value($k), ['tiff_pdf_standard', 'tiff_pdf_dpi', 'tiff_pdf_quality', 'tiff_pdf_max_files', 'tiff_pdf_max_file_mb']));
        $again = $this->settingsForm();
        $this->assertSame(['pdfa-2b', '300', '85', '20', '50'], [$again['tiff_pdf_standard'], $again['tiff_pdf_dpi'], $again['tiff_pdf_quality'], $again['tiff_pdf_max_files'], $again['tiff_pdf_max_file_mb']]);
    }

    public function test_bad_values_are_refused_and_nothing_is_saved(): void
    {
        $this->signInAsAdmin();
        $fields = $this->settingsForm();

        $this->post(route('settings.dam-tools.update'), ['tiff_pdf_dpi' => '9999', 'tiff_pdf_standard' => 'pdfa-9z'] + $fields)
            ->assertSessionHasErrors(['tiff_pdf_dpi', 'tiff_pdf_standard']);
        $this->assertNull($this->value('tiff_pdf_dpi'));
    }

    public function test_only_an_administrator_can_save(): void
    {
        $this->post(route('settings.dam-tools.update'), ['tiff_pdf_standard' => 'pdf', 'tiff_pdf_dpi' => '100', 'tiff_pdf_quality' => '50', 'tiff_pdf_max_files' => '5', 'tiff_pdf_max_file_mb' => '5']);
        $this->assertNull($this->value('tiff_pdf_dpi'));
    }

    public function test_a_merge_uses_the_saved_settings(): void
    {
        $this->signInAsAdmin();
        AhgSettingsService::set('tiff_pdf_dpi', '100', 'dam_tools');
        AhgSettingsService::set('tiff_pdf_quality', '60', 'dam_tools');
        AhgSettingsService::set('tiff_pdf_standard', 'pdfa-2b', 'dam_tools');

        $this->get(route('preservation.tiffpdfmerge.index'))->assertOk()->assertSee('100 DPI');

        $this->post(route('preservation.tiffpdfmerge.store'), ['output_format' => 'pdf', 'output_filename' => 'zq-merge', 'files' => [$this->png('a.png'), $this->png('b.png')]])
            ->assertSessionHasNoErrors();

        $job = DB::table('tiff_pdf_merge_job')->where('job_name', 'zq-merge')->first();
        $this->assertSame(['completed', 100, 60, 'pdfa-2b'], [$job->status, (int) $job->dpi, (int) $job->compression_quality, $job->pdf_standard], (string) $job->error_message);
        $this->assertStringContainsString('pdfaid:part', file_get_contents($job->output_path), 'output is not PDF/A');
    }

    public function test_the_file_limit_applies(): void
    {
        $this->signInAsAdmin();
        AhgSettingsService::set('tiff_pdf_max_files', '1', 'dam_tools');

        $this->post(route('preservation.tiffpdfmerge.store'), ['output_format' => 'pdf', 'output_filename' => 'zq-limit', 'files' => [$this->png('a.png'), $this->png('b.png')]])
            ->assertSessionHasErrors('files');
        $this->assertFalse(DB::table('tiff_pdf_merge_job')->where('job_name', 'zq-limit')->exists());
    }
}
