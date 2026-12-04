<?php

/**
 * GraphExplorerLinkTest - the "Open in Graph Explorer" button on RiC panels
 * opens the graph explorer on the page's own node (it linked to /explorer,
 * which does not exist), or its landing page for kinds with no node type.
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

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class GraphExplorerLinkTest extends TestCase
{
    use DatabaseTransactions;

    private function render(array $data, string $path = '/'): string
    {
        $this->app->instance('request', Request::create($path));

        return view('ahg-ric::_graph-explorer-link', $data)->render();
    }

    public function test_the_button_opens_the_graph_explorer_on_the_right_node(): void
    {
        $html = $this->render(['gxType' => 'record'], '/library/a-defence-of-philosophic-doubt');
        $this->assertStringContainsString('href="'.url('/graph-explorer/record/a-defence-of-philosophic-doubt').'"', $html);

        $actor = (int) DB::table('object')->insertGetId(['class_name' => 'QubitDonor', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('slug')->insert(['object_id' => $actor, 'slug' => 'gxl-donor-'.$actor]);
        $this->assertStringContainsString('/graph-explorer/actor/gxl-donor-'.$actor.'"', $this->render(['resourceId' => $actor]));

        // Kinds the explorer has no node for open its landing page.
        $this->assertStringContainsString('href="'.url('/graph-explorer').'"', $this->render(['gxType' => null], '/loan/some-loan'));

        foreach (glob(base_path('packages/*/resources/views/**/*.blade.php')) ?: [] as $f) {
            $this->assertStringNotContainsString('href="/explorer"', file_get_contents($f), $f);
        }
        foreach (glob(base_path('packages/*/resources/views/*.blade.php')) as $f) {
            $this->assertStringNotContainsString('href="/explorer"', file_get_contents($f), $f);
        }
    }
}
