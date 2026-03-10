<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class SanityTest extends TestCase
{
    public function test_unit_suite_is_operational(): void
    {
        $this->assertTrue(true === true);
    }
}
