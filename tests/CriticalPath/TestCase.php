<?php

namespace Tests\CriticalPath;

use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase as BaseTestCase;

/**
 * Base test case for critical path tests.
 */
#[Group('critical')]
abstract class TestCase extends BaseTestCase
{
    /**
     * Assert that this is a critical path test.
     */
    protected function assertCritical(): void
    {
        $this->assertTrue(true, 'This is a critical path test');
    }
}
