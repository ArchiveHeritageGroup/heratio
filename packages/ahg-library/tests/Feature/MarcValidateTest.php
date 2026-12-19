<?php

namespace AhgLibrary\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\SignsInAsAdmin;
use Tests\TestCase;

/**
 * The MARC editor page offers Validate MARC, and the report renders.
 * The report used to give a 500 error: it overwrote the page's $errors bag.
 */
class MarcValidateTest extends TestCase
{
    use DatabaseTransactions;
    use SignsInAsAdmin;

    public function test_marc_file_is_validated_from_the_editor_page(): void
    {
        $this->signInAsAdmin();

        $this->get(route('library.marc-index'))->assertOk()
            ->assertSee('action="'.route('library.marc-validate').'"', false);

        $xml = '<?xml version="1.0"?><collection xmlns="http://www.loc.gov/MARC21/slim">'
            .'<record><controlfield tag="001">zq-no-leader</controlfield></record></collection>';
        $file = UploadedFile::fake()->createWithContent('records.xml', $xml);

        $this->post(route('library.marc-validate'), ['marc_file' => $file])
            ->assertOk()
            ->assertSee('missing &lt;leader&gt; element', false);
    }
}
