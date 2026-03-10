<?php

declare(strict_types=1);

namespace Tests\Feature;

use MongoDB\Driver\Command;
use MongoDB\Driver\Manager;
use Tests\TestCase;

class MongoConnectivityTest extends TestCase
{
    public function test_mongodb_connection_resolves_and_driver_boots(): void
    {
        $connection = \Illuminate\Support\Facades\DB::connection('mongodb');

        $this->assertNotNull($connection);
    }

    /**
     * Real ping against MongoDB using native driver and env config (MONGO_DB_*).
     * Skips when MongoDB is not reachable (e.g. tests run outside Docker).
     */
    public function test_mongodb_native_ping_succeeds_when_reachable(): void
    {
        $dsn = $this->buildMongoDsn();
        $database = config('database.connections.mongodb.database', env('MONGO_DB_DATABASE', 'planner_history'));

        try {
            $manager = new Manager($dsn);
            $command = new Command(['ping' => 1]);
            $cursor = $manager->executeCommand($database, $command);
        } catch (\Throwable $e) {
            $this->markTestSkipped('MongoDB not reachable: ' . $e->getMessage());
        }

        $this->assertNotNull($cursor);
        $reply = current($cursor->toArray());
        $this->assertObjectHasProperty('ok', $reply);
        $this->assertEquals(1, $reply->ok);
    }

    private function buildMongoDsn(): string
    {
        $config = config('database.connections.mongodb', []);
        if (! empty($config['dsn'])) {
            return $config['dsn'];
        }

        $host = env('MONGO_DB_HOST', '127.0.0.1');
        $port = env('MONGO_DB_PORT', '27017');
        $database = env('MONGO_DB_DATABASE', 'planner_history');
        $username = env('MONGO_DB_USERNAME');
        $password = env('MONGO_DB_PASSWORD', '');

        if ($username !== null && $username !== '') {
            return sprintf(
                'mongodb://%s:%s@%s:%s/%s',
                $username,
                $password,
                $host,
                $port,
                $database
            );
        }

        return sprintf('mongodb://%s:%s/%s', $host, $port, $database);
    }
}
