<?php

/**
 * The DAM tools and Preservation settings pages are reachable from the
 * settings side menu, and the DAM tools page links its 3D settings and
 * TIFF-to-PDF merge tools instead of dead "#" buttons.
 */

namespace AhgSettings\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SettingsLinksTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    public function test_dam_tools_and_preservation_are_in_the_settings_menu(): void
    {
        $this->signInAsAdmin();

        $this->get(route('settings.global'))->assertOk()
            ->assertSee(route('settings.dam-tools'), false)
            ->assertSee(route('settings.preservation'), false);

        $this->get(route('settings.dam-tools'))->assertOk()
            ->assertSee(route('admin.3d-models.settings'), false)
            ->assertSee(route('preservation.tiffpdfmerge.index'), false);
        $this->get(route('admin.3d-models.settings'))->assertOk();
        $this->get(route('preservation.tiffpdfmerge.index'))->assertOk();

        $this->get(route('settings.preservation'))->assertOk()->assertSee('Replication Targets');
    }
}
