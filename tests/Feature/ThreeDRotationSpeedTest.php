<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** rotation_speed holds degrees per second: an upload writes 30 and the edit form allows up to 360. */
class ThreeDRotationSpeedTest extends TestCase
{
    public function test_rotation_speed_holds_degrees_per_second_after_the_migration(): void
    {
        if (! Schema::hasTable('object_3d_model')) {
            $this->markTestSkipped('3D tables not installed');
        }
        (require base_path('database/migrations/2026_12_27_500000_widen_3d_rotation_speed.php'))->up();

        $type = DB::selectOne("SELECT column_type AS t FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'object_3d_model' AND column_name = 'rotation_speed'")->t;
        $this->assertSame('decimal(5,2)', strtolower($type));
        $this->assertStringContainsString("decimal(5,2) DEFAULT '30.00'", file_get_contents(base_path('packages/ahg-3d-model/database/install.sql')));
        $this->assertStringNotContainsString('`rotation_speed` decimal(3,2)', file_get_contents(base_path('packages/ahg-3d-model/database/install.sql')));
    }
}
