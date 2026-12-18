<?php

/**
 * The 3D-model splat partial embeds the photoreal splat viewer (heratio#1193)
 * in an iframe. It used to load gaussian-splats-3d.umd.js, which was never
 * shipped, so every splat model showed "library not loaded".
 */

namespace Tests\Feature;

use Tests\TestCase;

class SplatViewerPartialTest extends TestCase
{
    public function test_partial_embeds_the_working_viewer(): void
    {
        $html = view('ahg-3d-model::_splat-viewer', ['splatUrl' => '/uploads/r/1/master_scene.ply', 'height' => '400px', 'title' => 'Scene'])->render();

        $this->assertStringNotContainsString('gaussian-splats-3d.umd.js', $html);
        $this->assertMatchesRegularExpression('/<iframe[^>]+srcdoc="/', $html);
        $srcdoc = html_entity_decode((string) preg_replace('/.*srcdoc="([^"]*)".*/s', '$1', $html), ENT_QUOTES);
        $this->assertStringContainsString('type="importmap"', $srcdoc);
        $this->assertStringContainsString('/vendor/gaussian-splats-3d/0.4.7/gaussian-splats-3d.module.js', $srcdoc);
        $this->assertStringContainsString('master_scene.ply', str_replace('\/', '/', $srcdoc));
        $this->assertFileExists(public_path('vendor/gaussian-splats-3d/0.4.7/gaussian-splats-3d.module.js'));
        $this->assertFileExists(public_path('vendor/three/0.169.0/three.module.min.js'));
    }

    public function test_only_splat_files_go_to_the_splat_viewer(): void
    {
        $dir = storage_path('app/test-3d-'.bin2hex(random_bytes(3)));
        mkdir($dir, 0775, true);
        file_put_contents($dir.'/splat.ply', "ply\nformat binary_little_endian 1.0\nelement vertex 1\nproperty float f_dc_0\nend_header\n");
        file_put_contents($dir.'/mesh.ply', "ply\nformat ascii 1.0\nelement vertex 3\nelement face 1\nend_header\n");
        config(['heratio.uploads_path' => $dir]);
        $render = fn (string $file, string $format) => view('ahg-3d-model::_model3d-viewer', [
            'models' => collect([(object) ['id' => 1, 'format' => $format, 'file_path' => $file, 'original_filename' => $file]]),
        ])->render();

        try {
            $this->assertStringContainsString('srcdoc=', $render('splat.ply', 'ply'), 'a splat .ply opens in the splat viewer');
            $this->assertStringNotContainsString('srcdoc=', $render('mesh.ply', 'ply'), 'a mesh .ply opens in the model viewer');
            $this->assertStringContainsString('srcdoc=', $render('scene.ksplat', 'ksplat'), 'a .ksplat opens in the splat viewer');
        } finally {
            \Illuminate\Support\Facades\File::deleteDirectory($dir);
        }
    }
}
