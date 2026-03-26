<?php

declare(strict_types=1);

namespace App\Exceptions\Planner;

use Exception;

final class CompanyNameRequiredException extends Exception
{
    public function __construct()
    {
        parent::__construct('companyName is required and cannot be blank.');
    }
}
