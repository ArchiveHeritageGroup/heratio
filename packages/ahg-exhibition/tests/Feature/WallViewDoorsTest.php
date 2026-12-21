<?php

namespace Tests\Feature;

use Tests\TestCase;

/** heratio#1794: Wall view of a plain room shows doors stored by edge. Runs the page's own function in node. */
class WallViewDoorsTest extends TestCase
{
    public function test_edge_doors_show_on_their_named_wall(): void
    {
        if (! trim((string) shell_exec('command -v node'))) {
            $this->markTestSkipped('node is not installed');
        }
        $view = file_get_contents(base_path('packages/ahg-exhibition/resources/views/exhibition-space/builder.blade.php'));
        $this->assertSame(1, preg_match('/    function doorEdge\(d\) \{.*?\n    \}\n    function wvDoorsForWall\(\) \{.*?\n    \}\n/s', $view, $m));
        $js = 'var SHAPE = null, wvWall; function allDoors() { return ['
            .'{edge:3,pos:0.75,width:1},{edge:2,pos:0.25,width:1},{edge:0,pos:0.25,width:1},{wall:"south",pos:0.5,width:1},{edge:1,width:1}]; }'
            .$m[0]
            .'var out = {}; ["north","east","south","west","edge:2"].forEach(function (w) { wvWall = w; out[w] = wvDoorsForWall().map(function (d) { return d.pos; }); });'
            .'console.log(JSON.stringify(out));';
        $out = json_decode((string) shell_exec('node -e '.escapeshellarg($js)), true);

        $this->assertEquals(['north' => [0.25], 'east' => [0.5], 'south' => [0.75, 0.5], 'west' => [0.25], 'edge:2' => [0.25]], $out);
    }
}
