<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Assignment;
use PHPUnit\Framework\TestCase;

class AssignmentNormalizedPeriodicityTest extends TestCase
{
    public function test_normalizes_null_and_empty_to_weekly(): void
    {
        $this->assertSame(Assignment::PERIODICITY_WEEKLY, Assignment::normalizedPeriodicityForApi(null));
        $this->assertSame(Assignment::PERIODICITY_WEEKLY, Assignment::normalizedPeriodicityForApi(''));
    }

    public function test_preserves_known_values(): void
    {
        $this->assertSame(Assignment::PERIODICITY_BIWEEKLY, Assignment::normalizedPeriodicityForApi(Assignment::PERIODICITY_BIWEEKLY));
        $this->assertSame(Assignment::PERIODICITY_MONTHLY, Assignment::normalizedPeriodicityForApi(Assignment::PERIODICITY_MONTHLY));
    }

    public function test_normalizes_unknown_to_weekly(): void
    {
        $this->assertSame(Assignment::PERIODICITY_WEEKLY, Assignment::normalizedPeriodicityForApi('daily'));
        $this->assertSame(Assignment::PERIODICITY_WEEKLY, Assignment::normalizedPeriodicityForApi('weekly '));
    }
}
