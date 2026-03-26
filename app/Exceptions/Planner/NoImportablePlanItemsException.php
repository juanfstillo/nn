<?php

declare(strict_types=1);

namespace App\Exceptions\Planner;

use Exception;

final class NoImportablePlanItemsException extends Exception
{
    public function __construct(
        public readonly int $skippedItemsCount,
    ) {
        parent::__construct('No importable plan items after normalization.');
    }
}
