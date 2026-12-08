<?php

namespace Tests\Unit;

use AhgCore\Pagination\SimplePager;
use PHPUnit\Framework\TestCase;

/** Services return rows as 'results' or 'hits'; the pager must list either (gallery browse and artists were always empty). */
class SimplePagerResultsKeyTest extends TestCase
{
    public function test_rows_under_results_or_hits_are_listed(): void
    {
        $this->assertCount(2, (new SimplePager(['results' => [['id' => 1], ['id' => 2]], 'total' => 2]))->getResults());
        $this->assertCount(1, (new SimplePager(['hits' => [['id' => 1]], 'total' => 1]))->getResults());
        $this->assertCount(0, (new SimplePager(['total' => 0]))->getResults());
    }
}
