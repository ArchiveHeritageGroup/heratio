<?php

/**
 * The statistics dashboard has a "By institution" picker that opens each
 * repository's statistics, as in PSIS.
 */

namespace AhgStatistics\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StatisticsRepositoryLinkTest extends TestCase
{
    use DatabaseTransactions;
    use \Tests\Concerns\SignsInAsAdmin;

    public function test_dashboard_links_to_repository_statistics(): void
    {
        $this->signInAsAdmin();
        $id = (int) DB::table('object')->insertGetId(['class_name' => 'QubitRepository', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('actor')->insert(['id' => $id, 'source_culture' => 'en']);
        DB::table('actor_i18n')->insert(['id' => $id, 'culture' => 'en', 'authorized_form_of_name' => 'Lowveld Mission Archive']);
        DB::table('repository')->insert(['id' => $id, 'source_culture' => 'en']);

        $this->get(route('statistics.dashboard', ['start' => '2026-11-01', 'end' => '2026-11-30']))->assertOk()
            ->assertSee('Lowveld Mission Archive')
            ->assertSee(e(route('statistics.repository', ['id' => $id, 'start' => '2026-11-01', 'end' => '2026-11-30'])), false);
        // The address reaches the statistics page, not the RiC identifier resolver.
        $this->get(route('statistics.repository', ['id' => $id]))->assertOk()->assertSee('Lowveld Mission Archive');
    }
}
