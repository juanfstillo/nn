<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MySqlConnectivityTest extends TestCase
{
    public function test_mysql_connection_select_one(): void
    {
        $result = DB::connection('mysql')->select('SELECT 1 as one');

        $this->assertCount(1, $result);
        $this->assertEquals(1, $result[0]->one);
    }
}
