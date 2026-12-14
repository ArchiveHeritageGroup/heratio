<?php

namespace Tests\Feature;

use Tests\TestCase;

/** The header may not switch off a browser feature that Heratio's own pages use. */
class PermissionsPolicyTest extends TestCase
{
    public function test_features_we_use_are_on_for_our_own_pages_only(): void
    {
        $policy = explode(', ', (string) $this->get('/login')->headers->get('Permissions-Policy'));
        foreach (['camera', 'microphone', 'picture-in-picture', 'fullscreen', 'clipboard-write', 'xr-spatial-tracking'] as $used) {
            $this->assertContains($used.'=(self)', $policy);
        }
        foreach (['geolocation', 'usb', 'midi'] as $unused) {
            $this->assertContains($unused.'=()', $policy);
        }
    }
}
